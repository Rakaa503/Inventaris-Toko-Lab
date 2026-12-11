<?php

declare(strict_types=1);

final class ItemsController extends Controller
{
    private function uploadProductImage(): ?string
    {
        if (!isset($_FILES['image']) || !is_array($_FILES['image'])) {
            return null;
        }

        $file = $_FILES['image'];
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;

        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Upload foto gagal. Silakan coba kembali.');
        }

        if (
            !isset($file['tmp_name'], $file['size'])
            || !is_uploaded_file($file['tmp_name'])
        ) {
            throw new RuntimeException('File foto tidak valid.');
        }

        if ((int) $file['size'] < 1 || (int) $file['size'] > 3 * 1024 * 1024) {
            throw new RuntimeException('Ukuran foto maksimal 3 MB.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);

        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        if (!isset($allowed[$mime])) {
            throw new RuntimeException(
                'Format foto harus JPG, PNG, atau WebP.'
            );
        }

        $imageInfo = getimagesize($file['tmp_name']);

        if (
            $imageInfo === false
            || ($imageInfo['mime'] ?? '') !== $mime
        ) {
            throw new RuntimeException('Isi file bukan gambar yang valid.');
        }

        $projectRoot = dirname(__DIR__, 2);
        $uploadDirectory = $projectRoot
            . DIRECTORY_SEPARATOR . 'public'
            . DIRECTORY_SEPARATOR . 'assets'
            . DIRECTORY_SEPARATOR . 'images'
            . DIRECTORY_SEPARATOR . 'products';

        if (
            !is_dir($uploadDirectory)
            && !mkdir($uploadDirectory, 0755, true)
            && !is_dir($uploadDirectory)
        ) {
            throw new RuntimeException('Folder penyimpanan foto tidak dapat dibuat.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        $destination = $uploadDirectory . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new RuntimeException('Foto gagal disimpan ke server.');
        }

        return 'assets/images/products/' . $filename;
    }

    private function removeUploadedImage(?string $relativePath): void
    {
        if (
            $relativePath === null
            || !preg_match(
                '#^assets/images/products/[a-f0-9]{32}\.(jpg|png|webp)$#',
                $relativePath
            )
        ) {
            return;
        }

        $fullPath = dirname(__DIR__, 2)
            . DIRECTORY_SEPARATOR . 'public'
            . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);

        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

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
        $uploadedPath = null;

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
                'item' => null,
            ]);
            return;
        }

        try {
            $data = ItemValidator::validate($_POST);

            $category = (new CategoryRepository($pdo))
                ->findById($data['category_id']);

            if ($category === null) {
                throw new InvalidArgumentException('Kategori tidak ditemukan.');
            }

            $uploadedPath = $this->uploadProductImage();

            if ($pdo->inTransaction()) {
                throw new LogicException('Transaksi database sedang aktif.');
            }

            $pdo->beginTransaction();

            try {
                $itemRepository = new ItemRepository($pdo);

                $itemId = $itemRepository->create([
                    'category_id' => $data['category_id'],
                    'item_code' => $data['item_code'],
                    'name' => $data['name'],
                    'description' => $data['description'],
                    'price' => $data['price'],
                    'image_path' => $uploadedPath,
                    'quantity' => 0,
                    'minimum_stock' => $data['minimum_stock'],
                    'location' => $data['location'],
                    'condition_status' => $data['condition_status'],
                    'is_available' => $data['is_available'],
                ]);

                if ($data['initial_stock'] > 0) {
                    (new TransactionRepository($pdo))->recordStockChange(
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
            header(
                'Location: ' . url() . '?item=' . $itemId . '#inventory',
                true,
                303
            );
            exit;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $this->removeUploadedImage($uploadedPath);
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

        $pdo = Database::getConnection();
        $item = (new ItemRepository($pdo))->findById($id);

        if ($item === null) {
            http_response_code(404);
            echo 'Barang tidak ditemukan.';
            return;
        }

        $this->render('admin/items/create', [
            'user' => $user,
            'categories' => (new CategoryRepository($pdo))->findAll(),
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
        $uploadedPath = null;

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

            if (
                (new CategoryRepository($pdo))
                    ->findById($data['category_id']) === null
            ) {
                throw new InvalidArgumentException('Kategori tidak ditemukan.');
            }

            $uploadedPath = $this->uploadProductImage();
            $imagePath = $uploadedPath ?? $item['image_path'];

            $itemRepository->update($id, [
                'category_id' => $data['category_id'],
                'item_code' => $data['item_code'],
                'name' => $data['name'],
                'description' => $data['description'],
                'price' => $data['price'],
                'image_path' => $imagePath,
                'quantity' => (int) $item['quantity'],
                'minimum_stock' => $data['minimum_stock'],
                'location' => $data['location'],
                'condition_status' => $data['condition_status'],
                'is_available' => $data['is_available'],
            ]);

            $_SESSION['flash_success'] = 'Data barang berhasil diperbarui.';
            header(
                'Location: ' . url() . '?item=' . $id . '#inventory',
                true,
                303
            );
            exit;
        } catch (Throwable $exception) {
            $this->removeUploadedImage($uploadedPath);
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