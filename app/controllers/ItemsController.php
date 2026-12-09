<?php


declare(strict_types=1);

final class ItemsController extends Controller
{
    public function create(User $user): void
    {
        $categories = (new CategoryRepository(
            Database::getConnection()
        ))->findAll();

        $this->render('admin/items/create', [
            'user' => $user,
            'categories' => $categories,
            'errors' => [],
            'old' => [],
            'item' => null,
        ]);
    }

    public function store(User $user): void
    {
        $pdo = Database::getConnection();

        $categories = (new CategoryRepository($pdo))->findAll();

        $old = $_POST;
        $errors = [];

        if (
            !isset($_POST['_token'])
            || !is_string($_POST['_token'])
            || !Csrf::verify($_POST['_token'])
        ) {
            $this->render('admin/items/create', [
                'user' => $user,
                'categories' => $categories,
                'errors' => ['Token CSRF tidak valid.'],
                'old' => $old,
            ]);

            return;
        }

        try {
            $data = ItemValidator::validate($_POST);

            $category = (new CategoryRepository($pdo))
                ->findById($data['category_id']);

            if ($category === null) {
                throw new InvalidArgumentException(
                    'Kategori tidak ditemukan.'
                );
            }

            if ($pdo->inTransaction()) {
                throw new LogicException(
                    'Transaksi database sedang aktif.'
                );
            }

            $pdo->beginTransaction();

            try {
                $itemRepository = new ItemRepository($pdo);

                $itemId = $itemRepository->create([
                    'category_id' => $data['category_id'],
                    'item_code' => $data['item_code'],
                    'name' => $data['name'],
                    'description' => $data['description'],
                    'quantity' => 0,
                    'minimum_stock' => $data['minimum_stock'],
                    'location' => $data['location'],
                    'condition_status' => $data['condition_status'],
                ]);

                if ($data['initial_stock'] > 0) {
                    $transactionRepository =
                        new TransactionRepository($pdo);

                    $transactionRepository->recordStockChange(
                        $itemId,
                        $user->id,
                        'stock_in',
                        $data['initial_stock'],
                        'Stok awal barang'
                    );
                }

                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                throw $exception;
            }

            $_SESSION['flash_success'] = 'Barang baru berhasil ditambahkan.';
            header('Location: ' . url() . '?item=' . $itemId . '#inventory', true, 303);
            exit;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('[ItemsController] ' . $exception->getMessage());

            $errors[] = $exception instanceof PDOException
                && $exception->getCode() === '23000'
                ? 'Kode barang sudah digunakan.'
                : $exception->getMessage();
        }

        $this->render('admin/items/create', [
            'user' => $user,
            'categories' => $categories,
            'errors' => $errors,
            'old' => $old,
            'item' => null,
        ]);
    }

    public function edit(User $user): void
    {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

        if ($id === false || $id < 1) {
            http_response_code(400);
            echo 'ID barang tidak valid.';
            return;
        }

        $item = (new ItemRepository(
            Database::getConnection()
        ))->findById($id);

        if ($item === null) {
            http_response_code(404);
            echo 'Barang tidak ditemukan.';
            return;
        }

        $this->render('admin/items/create', [
            'user' => $user,
            'categories' => (new CategoryRepository(
                Database::getConnection()
            ))->findAll(),
            'errors' => [],
            'old' => [],
            'item' => $item,
        ]);
    }

    public function update(User $user): void
    {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $pdo = Database::getConnection();
        $categories = (new CategoryRepository($pdo))->findAll();
        $old = $_POST;

        if ($id === false || $id < 1) {
            http_response_code(400);
            echo 'ID barang tidak valid.';
            return;
        }

        $itemRepository = new ItemRepository($pdo);
        $item = $itemRepository->findById($id);

        if ($item === null) {
            http_response_code(404);
            echo 'Barang tidak ditemukan.';
            return;
        }

        if (
            !isset($_POST['_token'])
            || !is_string($_POST['_token'])
            || !Csrf::verify($_POST['_token'])
        ) {
            $this->render('admin/items/create', [
                'user' => $user,
                'categories' => $categories,
                'errors' => ['Token CSRF tidak valid.'],
                'old' => $old,
                'item' => $item,
            ]);
            return;
        }

        try {
            $data = ItemValidator::validate($_POST);

            if ((new CategoryRepository($pdo))->findById($data['category_id']) === null) {
                throw new InvalidArgumentException('Kategori tidak ditemukan.');
            }

            $itemRepository->update($id, [
                'category_id' => $data['category_id'],
                'item_code' => $data['item_code'],
                'name' => $data['name'],
                'description' => $data['description'],
                'quantity' => (int) $item['quantity'],
                'minimum_stock' => $data['minimum_stock'],
                'location' => $data['location'],
                'condition_status' => $data['condition_status'],
            ]);

            $_SESSION['flash_success'] = 'Data barang berhasil diperbarui.';
            header('Location: ' . url() . '?item=' . $id . '#inventory', true, 303);
            exit;
        } catch (Throwable $exception) {
            error_log('[ItemsController] ' . $exception->getMessage());

            $errors = [
                $exception instanceof PDOException
                    && $exception->getCode() === '23000'
                    ? 'Kode barang sudah digunakan.'
                    : $exception->getMessage(),
            ];
        }

        $this->render('admin/items/create', [
            'user' => $user,
            'categories' => $categories,
            'errors' => $errors,
            'old' => $old,
            'item' => $item,
        ]);
    }

    public function delete(User $user): void
    {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

        if (
            !isset($_POST['_token'])
            || !is_string($_POST['_token'])
            || !Csrf::verify($_POST['_token'])
        ) {
            http_response_code(403);
            echo 'Token CSRF tidak valid.';
            return;
        }

        if ($id === false || $id < 1) {
            http_response_code(400);
            echo 'ID barang tidak valid.';
            return;
        }

        $pdo = Database::getConnection();
        $itemRepository = new ItemRepository($pdo);
        $item = $itemRepository->findById($id);

        if ($item === null) {
            http_response_code(404);
            echo 'Barang tidak ditemukan.';
            return;
        }

        try {
            $itemRepository->delete($id);
            $_SESSION['flash_success'] = 'Barang berhasil dihapus.';
            header('Location: ' . url() . '#inventory', true, 303);
            exit;
        } catch (Throwable $exception) {
            error_log('[ItemsController] ' . $exception->getMessage());
            $this->render('admin/items/create', [
                'user' => $user,
                'categories' => (new CategoryRepository($pdo))->findAll(),
                'errors' => [$exception->getMessage()],
                'old' => [],
                'item' => $item,
            ]);
        }
    }
}
