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

            header('Location: ' . url('admin/items/create'), true, 303);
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
        ]);
    }
}
