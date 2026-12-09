<?php

declare(strict_types=1);

final class UsersController extends Controller
{
    public function index(User $user, array $errors = []): void
    {
        $users = (new UserRepository(
            Database::getConnection()
        ))->findAll();

        $this->render('admin/users/index', [
            'user' => $user,
            'users' => $users,
            'errors' => $errors,
        ]);
    }

    public function store(User $user): void
    {
        if (
            !isset($_POST['_token'])
            || !is_string($_POST['_token'])
            || !Csrf::verify($_POST['_token'])
        ) {
            $this->index($user, ['Token CSRF tidak valid.']);
            return;
        }

        try {
            $repository = new UserRepository(
                Database::getConnection()
            );

            $repository->create([
                'name' => $_POST['name'] ?? '',
                'username' => $_POST['username'] ?? '',
                'email' => $_POST['email'] ?? '',
                'password' => $_POST['password'] ?? '',
                'role' => $_POST['role'] ?? '',
                'is_active' => true,
            ]);

            header('Location: ' . url('admin/users'), true, 303);
            exit;
        } catch (Throwable $exception) {
            error_log('[UsersController] ' . $exception->getMessage());

            $message = $exception instanceof PDOException
                && $exception->getCode() === '23000'
                ? 'Username atau email sudah digunakan.'
                : $exception->getMessage();

            $this->index($user, [$message]);
        }
    }

    public function updateStatus(User $user): void
    {
        if (
            !isset($_POST['_token'])
            || !is_string($_POST['_token'])
            || !Csrf::verify($_POST['_token'])
        ) {
            $this->index($user, ['Token CSRF tidak valid.']);
            return;
        }

        try {
            $id = filter_var(
                $_POST['id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$id || $id === $user->id) {
                throw new DomainException(
                    'ID tidak valid atau akun sendiri tidak boleh dinonaktifkan.'
                );
            }

            $active = ($_POST['is_active'] ?? '') === '1';

            (new UserRepository(
                Database::getConnection()
            ))->updateStatus($id, $active);

            header('Location: ' . url('admin/users'), true, 303);
            exit;
        } catch (Throwable $exception) {
            error_log('[UsersController] ' . $exception->getMessage());
            $this->index($user, [$exception->getMessage()]);
        }
    }
}
