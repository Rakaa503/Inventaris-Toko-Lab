<?php

declare(strict_types=1);

final class RegisterController extends Controller
{
    public function __construct(
        private UserRepository $users,
        private AuthService $auth
    ) {
    }

    public function show(): void
    {
        if ($this->auth->isAuthenticated()) {
            $this->redirect('/');
        }

        $this->render('auth/register', [
            'error' => null,
            'old' => [
                'name' => '',
                'username' => '',
                'email' => '',
            ],
        ]);
    }

    public function store(): void
    {
        if ($this->auth->isAuthenticated()) {
            $this->redirect('/');
        }

        $token = $_POST['_token'] ?? '';

        if (!is_string($token) || !Csrf::verify($token)) {
            http_response_code(419);

            $this->render('auth/register', [
                'error' => 'Sesi formulir tidak valid. Silakan muat ulang halaman.',
                'old' => $this->oldInput(),
            ]);

            return;
        }

        try {
            $input = $this->validateInput($_POST);
        } catch (InvalidArgumentException $exception) {
            http_response_code(422);

            $this->render('auth/register', [
                'error' => $exception->getMessage(),
                'old' => $this->oldInput(),
            ]);

            return;
        }

        if ($this->users->findByUsername($input['username']) !== null) {
            http_response_code(422);

            $this->render('auth/register', [
                'error' => 'Username sudah digunakan.',
                'old' => $this->oldInput(),
            ]);

            return;
        }

        if ($this->users->findByEmail($input['email']) !== null) {
            http_response_code(422);

            $this->render('auth/register', [
                'error' => 'Email sudah terdaftar.',
                'old' => $this->oldInput(),
            ]);

            return;
        }

        try {
            $this->users->create([
                'name' => $input['name'],
                'username' => $input['username'],
                'email' => $input['email'],
                'password' => $input['password'],
                'role' => 'viewer',
                'is_active' => true,
            ]);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                http_response_code(422);

                $this->render('auth/register', [
                    'error' => 'Username atau email sudah digunakan.',
                    'old' => $this->oldInput(),
                ]);

                return;
            }

            throw $exception;
        }

        header('Location: ' . url('login?registered=1'), true, 303);
        exit;
    }

    private function validateInput(array $input): array
    {
        $name = $input['name'] ?? null;
        $username = $input['username'] ?? null;
        $email = $input['email'] ?? null;
        $password = $input['password'] ?? null;
        $confirmation = $input['password_confirmation'] ?? null;

        foreach ([
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $confirmation,
        ] as $field => $value) {
            if (!is_string($value)) {
                throw new InvalidArgumentException(
                    'Semua kolom wajib diisi dengan benar.'
                );
            }
        }

        $name = trim($name);
        $username = trim($username);
        $email = trim($email);

        if ($name === '' || strlen($name) > 100) {
            throw new InvalidArgumentException(
                'Nama wajib diisi dan maksimal 100 karakter.'
            );
        }

        if (
            !preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)
        ) {
            throw new InvalidArgumentException(
                'Username harus 3–50 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.'
            );
        }

        if (
            strlen($email) > 150
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            throw new InvalidArgumentException(
                'Format email tidak valid atau terlalu panjang.'
            );
        }

        if (strlen($password) < 8 || strlen($password) > 4096) {
            throw new InvalidArgumentException(
                'Password harus minimal 8 karakter.'
            );
        }

        if ($password !== $confirmation) {
            throw new InvalidArgumentException(
                'Konfirmasi password tidak cocok.'
            );
        }

        return [
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'password' => $password,
        ];
    }

    private function oldInput(): array
    {
        return [
            'name' => is_string($_POST['name'] ?? null)
                ? trim($_POST['name'])
                : '',
            'username' => is_string($_POST['username'] ?? null)
                ? trim($_POST['username'])
                : '',
            'email' => is_string($_POST['email'] ?? null)
                ? trim($_POST['email'])
                : '',
        ];
    }

    private function redirect(string $path): never
    {
        header('Location: ' . url($path), true, 303);
        exit;
    }
}