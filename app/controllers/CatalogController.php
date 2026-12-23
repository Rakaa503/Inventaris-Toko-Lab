<?php

declare(strict_types=1);

final class CatalogController extends Controller
{
    public function __construct(private PDO $pdo)
    {
    }

    public function index(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $categoryId = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT);

        $whereSql = " FROM items i
                      LEFT JOIN categories c ON c.id = i.category_id
                      WHERE i.is_available = 1
                        AND i.quantity > 0
                        AND i.condition_status = 'baik'";

        $params = [];

        if ($search !== '') {
            $keywords = preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY);

            foreach ($keywords as $index => $word) {
                $placeholderName = 'search_name_' . $index;
                $placeholderCode = 'search_code_' . $index;
                $placeholderDescription = 'search_description_' . $index;

                $whereSql .= " AND (
                    i.name LIKE :$placeholderName
                    OR i.item_code LIKE :$placeholderCode
                    OR i.description LIKE :$placeholderDescription
                )";

                $keyword = '%' . $word . '%';

                $params[$placeholderName] = $keyword;
                $params[$placeholderCode] = $keyword;
                $params[$placeholderDescription] = $keyword;
            }
        }

        if (is_int($categoryId) && $categoryId > 0) {
            $whereSql .= " AND i.category_id = :category_id";
            $params['category_id'] = $categoryId;
        }

        // Hitung total produk sesuai filter.
        $countStatement = $this->pdo->prepare(
            "SELECT COUNT(*)" . $whereSql
        );
        $countStatement->execute($params);
        $totalProducts = (int) $countStatement->fetchColumn();

        // Maksimal 10 produk per halaman.
        $perPage = 10;
        $pageInput = filter_var(
            $_GET['page'] ?? 1,
            FILTER_VALIDATE_INT
        );

        $currentPage = is_int($pageInput) && $pageInput > 0
            ? $pageInput
            : 1;

        $totalPages = max(1, (int) ceil($totalProducts / $perPage));
        $currentPage = min($currentPage, $totalPages);
        $offset = ($currentPage - 1) * $perPage;

        $sql = "SELECT i.id, i.item_code, i.name, i.description,
                       i.price, i.image_path, i.quantity,
                       i.condition_status, c.name AS category_name"
             . $whereSql
             . " ORDER BY i.name ASC
                 LIMIT :limit OFFSET :offset";

        $statement = $this->pdo->prepare($sql);

        foreach ($params as $key => $value) {
            $statement->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }

        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        $categories = $this->pdo->query(
            "SELECT id, name FROM categories ORDER BY name ASC"
        )->fetchAll();

        // Produk pending hanya boleh diproses setelah autentikasi berhasil.
        if (isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] > 0) {
            $pendingItemId = filter_var(
            $_SESSION['pending_catalog_item'] ?? null,
            FILTER_VALIDATE_INT
        );

        unset($_SESSION['pending_catalog_item']);

        if (is_int($pendingItemId) && $pendingItemId > 0) {
            $pendingStatement = $this->pdo->prepare(
                "SELECT id, quantity, price FROM items
                 WHERE id = :id
                   AND is_available = 1
                   AND condition_status = 'baik'
                 LIMIT 1"
            );
            $pendingStatement->execute(['id' => $pendingItemId]);
            $pendingItem = $pendingStatement->fetch();

            if ($pendingItem !== false && (int) $pendingItem['quantity'] > 0) {
                $cart = $_SESSION['cart'] ?? [];

                if (!is_array($cart)) {
                    $cart = [];
                }

                $currentQuantity = (int) ($cart[$pendingItemId] ?? 0);

                if ($currentQuantity < (int) $pendingItem['quantity']) {
                    if (!is_array($_SESSION['cart_prices'] ?? null)) {
                        $_SESSION['cart_prices'] = [];
                    }

                    if (
                        $currentQuantity === 0
                        || !is_numeric($_SESSION['cart_prices'][$pendingItemId] ?? null)
                    ) {
                        $_SESSION['cart_prices'][$pendingItemId] =
                            (string) $pendingItem['price'];
                    }

                    $cart[$pendingItemId] = $currentQuantity + 1;
                    $_SESSION['cart'] = $cart;

                    $_SESSION['catalog_message'] =
                        'Login berhasil. Produk pilihanmu sudah masuk keranjang.';

                    header('Location: ' . url('cart'), true, 303);
                    exit;
                }
            }

            $_SESSION['catalog_message'] =
                'Login berhasil, tetapi produk pilihan sudah tidak tersedia atau stok penuh.';
            }
        }

        $catalogLoginItemId = filter_var(
            $_SESSION['catalog_login_item'] ?? null,
            FILTER_VALIDATE_INT
        );

        $catalogLoginOpen = (
            !isset($_SESSION['user_id'])
            && (int) ($_SESSION['user_id'] ?? 0) < 1
            && !empty($_SESSION['catalog_login_open'])
            && !empty($_SESSION['catalog_login_error'])
        );

        $catalogLoginError = $_SESSION['catalog_login_error'] ?? null;

        unset($_SESSION['catalog_login_error']);

        $this->render('public/catalog', [
            'pageTitle' => 'Katalog Laboratorium - LabStock',
            'description' => 'Katalog perlengkapan laboratorium LabStock.',
            'products' => $statement->fetchAll(),
            'categories' => $categories,
            'search' => $search,
            'selectedCategory' => is_int($categoryId) ? $categoryId : 0,
            'totalProducts' => $totalProducts,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'cartCount' => array_sum($_SESSION['cart'] ?? []),
            'catalogLoginOpen' => $catalogLoginOpen,
            'catalogLoginItemId' => (
                is_int($catalogLoginItemId) && $catalogLoginItemId > 0
                    ? $catalogLoginItemId
                    : 0
            ),
            'catalogLoginError' => $catalogLoginError,
        ], 'layouts/public');
    }
    public function cart(?User $user = null): void
    {
        $cart = $_SESSION['cart'] ?? [];
        $products = [];
        $availableIds = [];
        $selectedTotal = 0.0;
        $selectedCount = 0;

        if (!is_array($_SESSION['cart_prices'] ?? null)) {
            $_SESSION['cart_prices'] = [];
        }

        if (is_array($cart) && $cart !== []) {
            $ids = array_values(array_filter(
                array_map('intval', array_keys($cart)),
                static fn (int $id): bool => $id > 0
            ));

            if ($ids !== []) {
                $placeholders = implode(',', array_fill(0, count($ids), '?'));

                $statement = $this->pdo->prepare(
                    "SELECT id, item_code, name, price, image_path,
                            quantity, is_available, condition_status
                     FROM items WHERE id IN ($placeholders)"
                );
                $statement->execute($ids);

                foreach ($statement->fetchAll() as $item) {
                    $id = (int) $item['id'];
                    $requested = max(1, (int) ($cart[$id] ?? 1));
                    $available = (int) $item['quantity'];

                    // Simpan harga katalog sebagai snapshot untuk
                    // produk lama yang belum memiliki harga tersimpan.
                    if (!is_numeric($_SESSION['cart_prices'][$id] ?? null)) {
                        $_SESSION['cart_prices'][$id] = (string) $item['price'];
                    }

                    // Gunakan harga saat pertama masuk keranjang.
                    $item['price'] = (float) $_SESSION['cart_prices'][$id];

                    $item['cart_quantity'] = min($requested, $available);
                    $item['line_total'] =
                        $item['price'] * $item['cart_quantity'];

                    $item['unavailable'] =
                        (int) $item['is_available'] !== 1
                        || $item['condition_status'] !== 'baik'
                        || $available < 1;

                    if (!$item['unavailable']) {
                        $availableIds[] = $id;
                    }

                    $products[] = $item;
                }
            }
        }

        if (!isset($_SESSION['cart_selected'])) {
            $_SESSION['cart_selected'] = $availableIds;
        }

        if (!is_array($_SESSION['cart_selected'])) {
            $_SESSION['cart_selected'] = [];
        }

        $_SESSION['cart_selected'] = array_values(array_unique(
            array_intersect(
                array_map('intval', $_SESSION['cart_selected']),
                $availableIds
            )
        ));

        foreach ($products as &$product) {
            $product['selected'] = in_array(
                (int) $product['id'],
                $_SESSION['cart_selected'],
                true
            );

            if ($product['selected'] && !$product['unavailable']) {
                $selectedTotal += $product['line_total'];
                $selectedCount++;
            }
        }
        unset($product);

        $pdo = Database::getConnection();

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS paylab_balances (
                user_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
                balance DECIMAL(15,2) NOT NULL DEFAULT 1000000.00,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB"
        );

        $seedStatement = $pdo->prepare(
            "INSERT INTO paylab_balances (user_id, balance)
             VALUES (:user_id, 1000000.00)
             ON DUPLICATE KEY UPDATE user_id = user_id"
        );
        $seedStatement->execute(['user_id' => $user->id]);

        $balanceStatement = $pdo->prepare(
            "SELECT balance FROM paylab_balances WHERE user_id = :user_id"
        );
        $balanceStatement->execute(['user_id' => $user->id]);
        $paylabBalance = (float) $balanceStatement->fetchColumn();
error_log('[PAYLAB DEBUG] user_id=' . $user->id . ' balance=' . $paylabBalance);

        $this->render('public/cart', [
            'pageTitle' => 'Keranjang - LabStock',
            'description' => 'Keranjang belanja perlengkapan laboratorium.',
            'products' => $products,
            'total' => $selectedTotal,
            'selectedCount' => $selectedCount,
            'paylabBalance' => $paylabBalance,
            'user' => $user,
        ], 'layouts/public');
    }
    public function selectCartItems(): void
    {
        $this->verifyCsrf();

        $cart = $_SESSION['cart'] ?? [];
        $submitted = $_POST['selected_ids'] ?? [];

        if (!is_array($submitted)) {
            $this->redirectWithMessage('cart', 'Pilihan produk tidak valid.');
        }

        $cartIds = array_map('intval', array_keys($cart));

        if ($cartIds !== []) {
            $placeholders = implode(',', array_fill(0, count($cartIds), '?'));
            $statement = $this->pdo->prepare(
                "SELECT id FROM items
                 WHERE id IN ($placeholders)
                   AND is_available = 1
                   AND condition_status = 'baik'
                   AND quantity > 0"
            );
            $statement->execute($cartIds);
            $availableIds = array_map(
                'intval',
                $statement->fetchAll(PDO::FETCH_COLUMN)
            );
        } else {
            $availableIds = [];
        }

        $selected = [];

        foreach ($submitted as $id) {
            $id = filter_var($id, FILTER_VALIDATE_INT);

            if (is_int($id) && in_array($id, $availableIds, true)) {
                $selected[] = $id;
            }
        }

        $_SESSION['cart_selected'] = array_values(array_unique($selected));

        header('Location: ' . url('cart'), true, 303);
        exit;
    }
    public function addToCart(): void
    {
        $this->verifyCsrf();

        $itemId = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT);
        $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

        if (!is_int($itemId) || $itemId < 1 || !is_int($quantity) || $quantity < 1) {
            $this->redirectWithMessage('catalog', 'Permintaan produk tidak valid.');
        }

        $statement = $this->pdo->prepare(
            "SELECT id, quantity, price FROM items
             WHERE id = :id
               AND is_available = 1
               AND condition_status = 'baik'
             LIMIT 1"
        );
        $statement->execute(['id' => $itemId]);
        $item = $statement->fetch();

        if ($item === false || (int) $item['quantity'] < 1) {
            $this->redirectWithMessage('catalog', 'Produk tidak tersedia.');
        }

        // Guest harus login sebelum produk masuk ke keranjang.
        if (!isset($_SESSION['user_id']) || (int) $_SESSION['user_id'] < 1) {
            $_SESSION['catalog_login_item'] = $itemId;
            $_SESSION['catalog_login_open'] = true;

            header('Location: ' . url('catalog?login=1'), true, 303);
            exit;
        }

        $cart = $_SESSION['cart'] ?? [];

        if (!is_array($cart)) {
            $cart = [];
        }

        if (!is_array($_SESSION['cart_prices'] ?? null)) {
            $_SESSION['cart_prices'] = [];
        }

        $current = (int) ($cart[$itemId] ?? 0);
        $newQuantity = $current + $quantity;

        if ($newQuantity > (int) $item['quantity']) {
            $this->redirectWithMessage('cart', 'Jumlah melebihi stok tersedia.');
        }

        // Harga hanya diambil dari database saat produk pertama masuk.
        if ($current === 0 || !is_numeric($_SESSION['cart_prices'][$itemId] ?? null)) {
            $_SESSION['cart_prices'][$itemId] = (string) $item['price'];
        }

        $cart[$itemId] = $newQuantity;
        $_SESSION['cart'] = $cart;

        header('Location: ' . url('catalog'), true, 303);
        exit;
    }
    public function updateCart(): void
    {
        $this->verifyCsrf();

        $itemId = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT);
        $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

        if (!is_int($itemId) || $itemId < 1 || !is_int($quantity)) {
            $this->redirectWithMessage('cart', 'Data keranjang tidak valid.');
        }

        if ($quantity < 1) {
            unset($_SESSION['cart'][$itemId]);
            unset($_SESSION['cart_prices'][$itemId]);

            if (isset($_SESSION['cart_selected']) && is_array($_SESSION['cart_selected'])) {
                $_SESSION['cart_selected'] = array_values(
                    array_diff(
                        array_map('intval', $_SESSION['cart_selected']),
                        [$itemId]
                    )
                );
            }
        } else {
            $statement = $this->pdo->prepare(
                "SELECT quantity, is_available, condition_status
                 FROM items WHERE id = :id LIMIT 1"
            );
            $statement->execute(['id' => $itemId]);
            $item = $statement->fetch();

            if (
                $item === false
                || (int) $item['is_available'] !== 1
                || $item['condition_status'] !== 'baik'
                || $quantity > (int) $item['quantity']
            ) {
                $this->redirectWithMessage('cart', 'Stok tidak mencukupi.');
            }

            $_SESSION['cart'][$itemId] = $quantity;
        }

        header('Location: ' . url('cart'), true, 303);
        exit;
    }
    private function verifyCsrf(): void
    {
        $token = $_POST['_token'] ?? '';

        if (!is_string($token) || !Csrf::verify($token)) {
            http_response_code(403);
            exit('Permintaan tidak valid. Silakan muat ulang halaman.');
        }
    }

    private function redirectWithMessage(string $path, string $message): never
    {
        $_SESSION['catalog_message'] = $message;
        header('Location: ' . url($path), true, 303);
        exit;
    }
}
