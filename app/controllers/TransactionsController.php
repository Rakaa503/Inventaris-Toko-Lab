<?php

declare(strict_types=1);

final class TransactionsController extends Controller
{
    public function create(User $user, array $errors = [], array $old = []): void
    {
        $items = (new ItemRepository(Database::getConnection()))->findAll();

        $this->render('transactions/create', [
            'user' => $user,
            'items' => $items,
            'errors' => $errors,
            'old' => $old,
        ]);
    }

    public function store(User $user): void
    {
        $old = $_POST;
        $errors = [];

        if (
            !isset($_POST['_token'])
            || !is_string($_POST['_token'])
            || !Csrf::verify($_POST['_token'])
        ) {
            $this->create($user, ['Token CSRF tidak valid.'], $old);
            return;
        }

        try {
            $data = TransactionValidator::validate($_POST);

            if (
                $data['type'] === 'adjustment'
                && $user->role !== 'admin'
            ) {
                throw new DomainException(
                    'Hanya admin yang boleh melakukan penyesuaian stok.'
                );
            }

            if (!in_array($user->role, ['admin', 'petugas'], true)) {
                throw new DomainException(
                    'Akun ini tidak memiliki izin mencatat transaksi.'
                );
            }

            $pdo = Database::getConnection();

            if ($pdo->inTransaction()) {
                throw new LogicException('Transaksi database sedang aktif.');
            }

            $pdo->beginTransaction();

            try {
                (new TransactionRepository($pdo))->recordStockChange(
                    $data['item_id'],
                    $user->id,
                    $data['type'],
                    $data['quantity'],
                    $data['notes']
                );

                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                throw $exception;
            }

            header('Location: ' . url('transactions'), true, 303);
            exit;
        } catch (Throwable $exception) {
            error_log('[TransactionsController] ' . $exception->getMessage());

            $errors[] = $exception instanceof PDOException
                ? 'Transaksi gagal disimpan. Periksa data dan koneksi database.'
                : $exception->getMessage();
        }

        $this->create($user, $errors, $old);
    }

    public function index(User $user): void
    {
        $repository = new TransactionRepository(
            Database::getConnection()
        );

        $transactions = $repository->findAll(
            $user->role === 'admin' ? null : $user->id
        );

        $this->render('transactions/index', [
            'user' => $user,
            'transactions' => $transactions,
        ]);
    }

    public function export(User $user): void
    {
        $transactions = (new TransactionRepository(
            Database::getConnection()
        ))->findAll($user->role === 'admin' ? null : $user->id);

        $this->render('transactions/export', [
            'user' => $user,
            'transactions' => $transactions,
            'exportedAt' => date('d M Y, H:i'),
        ]);
    }
}