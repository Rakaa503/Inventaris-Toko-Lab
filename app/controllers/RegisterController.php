<?php

declare(strict_types=1);

final class RegisterController extends Controller
{
    public function __construct(
        private UserRepository $users,
        private AuthService $auth,
        private EmailOtpService $otp,
        private RateLimiter $rateLimiter
    ) {
    }

    public function show(): void
    {
        if ($this->auth->isAuthenticated()) {
            $this->redirect('/');
        }

        $verifiedEmail = $_SESSION['registration_verified_email'] ?? '';

        $this->render('auth/register', [
            'error' => null,
            'verifiedEmail' => is_string($verifiedEmail)
                ? $verifiedEmail
                : '',
            'old' => [
                'name' => '',
                'username' => '',
                'email' => $verifiedEmail,
            ],
        ]);
    }

    public function sendOtp(): void
    {
        $this->ensureGuestJson();

        if (!$this->verifyCsrfRequest()) {
            $this->json(419, [
                'success' => false,
                'message' => 'Sesi formulir tidak valid. Muat ulang halaman.',
            ]);
        }

        $email = $this->postString('email');

        if (
            $email === null
            || strlen($email) > 150
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            $this->json(422, [
                'success' => false,
                'message' => 'Masukkan alamat email yang valid.',
            ]);
        }

        $email = strtolower(trim($email));

        $rateKey = $this->rateKey('send');

        if (!$this->rateLimiter->attempt($rateKey, 5, 900)) {
            $this->json(429, [
                'success' => false,
                'message' => 'Batas pengiriman kode tercapai. Coba lagi nanti.',
            ]);
        }

        try {
            $result = $this->otp->requestCode($email);

            if (($result['reason'] ?? null) === 'cooldown') {
                $this->json(429, [
                    'success' => false,
                    'message' => 'Tunggu sebelum meminta kode baru.',
                    'retry_after' => $result['retry_after'] ?? 60,
                ]);
            }

            unset($_SESSION['registration_verified_email']);

            $this->json(200, [
                'success' => true,
                'message' => 'Kode verifikasi telah dikirim. Periksa kotak masuk email Anda.',
                'retry_after' => 60,
            ]);
        } catch (Throwable $exception) {
            $this->json(500, [
                'success' => false,
                'message' => 'Kode verifikasi gagal dikirim. Periksa konfigurasi email atau coba lagi nanti.',
            ]);
        }
    }

    public function verifyOtp(): void
    {
        $this->ensureGuestJson();

        if (!$this->verifyCsrfRequest()) {
            $this->json(419, [
                'success' => false,
                'message' => 'Sesi formulir tidak valid. Muat ulang halaman.',
            ]);
        }

        $email = $this->postString('email');
        $code = $this->postString('code');

        if (
            $email === null
            || strlen($email) > 150
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || $code === null
            || !preg_match('/^\d{6}$/', $code)
        ) {
            $this->json(422, [
                'success' => false,
                'message' => 'Email atau kode verifikasi tidak valid.',
            ]);
        }

        if (!$this->rateLimiter->attempt(
            $this->rateKey('verify'),
            10,
            900
        )) {
            $this->json(429, [
                'success' => false,
                'message' => 'Terlalu banyak permintaan verifikasi. Coba lagi nanti.',
            ]);
        }

        try {
            $email = strtolower(trim($email));
            $result = $this->otp->verifyCode($email, $code);

            if (($result['verified'] ?? false) !== true) {
                $reason = $result['reason'] ?? 'invalid';

                $message = match ($reason) {
                    'expired' => 'Kode tidak ditemukan atau sudah kedaluwarsa. Minta kode baru.',
                    'locked' => 'Batas percobaan tercapai. Minta kode baru setelah cooldown.',
                    default => 'Kode verifikasi salah.',
                };

                $this->json(422, [
                    'success' => false,
                    'message' => $message,
                    'attempts_remaining' => $result['attempts_remaining'] ?? null,
                ]);
            }

            $_SESSION['registration_verified_email'] = $email;

            $this->json(200, [
                'success' => true,
                'message' => 'Email berhasil diverifikasi.',
                'verified_email' => $email,
            ]);
        } catch (Throwable $exception) {
            $this->json(500, [
                'success' => false,
                'message' => 'Verifikasi belum dapat diproses. Coba lagi.',
            ]);
        }
    }

    public function store(): void
    {
        if ($this->auth->isAuthenticated()) {
            $this->redirect('/');
        }

        if (!$this->verifyCsrfRequest()) {
            http_response_code(419);

            $this->renderRegister(
                'Sesi formulir tidak valid. Silakan muat ulang halaman.'
            );

            return;
        }

        try {
            $input = $this->validateInput($_POST);
        } catch (InvalidArgumentException $exception) {
            http_response_code(422);
            $this->renderRegister($exception->getMessage());
            return;
        }

        $verifiedEmail = $_SESSION['registration_verified_email'] ?? null;

        if (
            !is_string($verifiedEmail)
            || !hash_equals(
                strtolower(trim($verifiedEmail)),
                $input['email']
            )
        ) {
            http_response_code(422);
            $this->renderRegister(
                'Verifikasi email diperlukan sebelum membuat akun.'
            );
            return;
        }

        if ($this->users->findByUsername($input['username']) !== null) {
            http_response_code(422);
            $this->renderRegister('Username sudah digunakan.');
            return;
        }

        if ($this->users->findByEmail($input['email']) !== null) {
            http_response_code(422);
            $this->renderRegister('Email sudah terdaftar.');
            return;
        }

        $pdo = Database::getConnection();

        try {
            $pdo->beginTransaction();

            $consumed = $this->otp->consumeVerifiedCodeWithinTransaction(
                $input['email']
            );

            if (!$consumed) {
                $pdo->rollBack();

                unset($_SESSION['registration_verified_email']);

                http_response_code(422);
                $this->renderRegister(
                    'Verifikasi email sudah kedaluwarsa atau telah digunakan. Silakan verifikasi ulang.'
                );

                return;
            }

            $this->users->create([
                'name' => $input['name'],
                'username' => $input['username'],
                'email' => $input['email'],
                'password' => $input['password'],
                'role' => 'viewer',
                'is_active' => true,
            ]);

            $pdo->commit();

            unset($_SESSION['registration_verified_email']);

            header('Location: ' . url('login?registered=1'), true, 303);
            exit;
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($exception->getCode() === '23000') {
                http_response_code(422);
                $this->renderRegister(
                    'Username atau email sudah digunakan.'
                );
                return;
            }

            throw $exception;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $exception;
        }
    }

    private function renderRegister(string $error): void
    {
        $verifiedEmail = $_SESSION['registration_verified_email'] ?? '';

        $this->render('auth/register', [
            'error' => $error,
            'verifiedEmail' => is_string($verifiedEmail)
                ? $verifiedEmail
                : '',
            'old' => $this->oldInput(),
        ]);
    }

    private function validateInput(array $input): array
    {
        $fields = [
            'name',
            'username',
            'email',
            'password',
            'password_confirmation',
        ];

        foreach ($fields as $field) {
            if (!isset($input[$field]) || !is_string($input[$field])) {
                throw new InvalidArgumentException(
                    'Semua kolom wajib diisi dengan benar.'
                );
            }
        }

        $name = trim($input['name']);
        $username = trim($input['username']);
        $email = strtolower(trim($input['email']));
        $password = $input['password'];
        $confirmation = $input['password_confirmation'];

        if ($name === '' || strlen($name) > 100) {
            throw new InvalidArgumentException(
                'Nama wajib diisi dan maksimal 100 karakter.'
            );
        }

        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
            throw new InvalidArgumentException(
                'Username harus 3-50 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.'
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
                ? strtolower(trim($_POST['email']))
                : '',
        ];
    }

    private function verifyCsrfRequest(): bool
    {
        $token = $_POST['_token'] ?? null;

        return is_string($token) && Csrf::verify($token);
    }

    private function postString(string $key): ?string
    {
        $value = $_POST[$key] ?? null;

        return is_string($value) ? trim($value) : null;
    }

    private function rateKey(string $purpose): string
    {
        $sessionId = session_id();
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

        return 'registration:' . $purpose . ':'
            . hash('sha256', $sessionId . '|' . $ipAddress);
    }

    private function ensureGuestJson(): void
    {
        if ($this->auth->isAuthenticated()) {
            $this->json(401, [
                'success' => false,
                'message' => 'Sesi pengguna sudah aktif.',
            ]);
        }
    }

    private function json(int $status, array $data): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');

        echo json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );

        exit;
    }

    private function redirect(string $path): never
    {
        header('Location: ' . url($path), true, 303);
        exit;
    }
}