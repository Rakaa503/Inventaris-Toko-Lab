<?php

declare(strict_types=1);

final class EmailOtpService
{
    private const PURPOSE = 'registration';
    private const EXPIRY_SECONDS = 300;
    private const RESEND_SECONDS = 60;
    private const MAX_ATTEMPTS = 5;

    private string $pepper;

    public function __construct(
        private PDO $pdo,
        private EmailService $emailService
    ) {
        $pepper = Env::get('OTP_PEPPER');

        if (!is_string($pepper) || strlen($pepper) < 32) {
            throw new RuntimeException(
                'OTP_PEPPER harus diatur dan minimal 32 karakter.'
            );
        }

        $this->pepper = $pepper;
    }

    public function requestCode(string $email): array
    {
        $this->ensureSession();

        $email = $this->normalizeEmail($email);
        $sessionHash = $this->sessionHash();

        $now = new DateTimeImmutable('now');
        $nowSql = $now->format('Y-m-d H:i:s');

        $this->pdo->beginTransaction();

        try {
            $statement = $this->pdo->prepare(
                'SELECT id, last_sent_at
                 FROM email_otps
                 WHERE email = :email
                   AND purpose = :purpose
                   AND session_hash = :session_hash
                 LIMIT 1
                 FOR UPDATE'
            );

            $statement->execute([
                'email' => $email,
                'purpose' => self::PURPOSE,
                'session_hash' => $sessionHash,
            ]);

            $existing = $statement->fetch();

            if ($existing !== false) {
                $lastSent = strtotime((string) $existing['last_sent_at']);

                if ($lastSent !== false) {
                    $elapsed = time() - $lastSent;

                    if ($elapsed < self::RESEND_SECONDS) {
                        $this->pdo->commit();

                        return [
                            'sent' => false,
                            'reason' => 'cooldown',
                            'retry_after' => self::RESEND_SECONDS - max(0, $elapsed),
                        ];
                    }
                }
            }

            $code = str_pad(
                (string) random_int(0, 999999),
                6,
                '0',
                STR_PAD_LEFT
            );

            $codeHash = $this->codeHash(
                $email,
                $sessionHash,
                $code
            );

            $expiresAt = $now
                ->modify('+' . self::EXPIRY_SECONDS . ' seconds')
                ->format('Y-m-d H:i:s');

            if ($existing !== false) {
                $update = $this->pdo->prepare(
                    'UPDATE email_otps
                     SET code_hash = :code_hash,
                         attempts = 0,
                         expires_at = :expires_at,
                         last_sent_at = :last_sent_at,
                         verified_at = NULL,
                         consumed_at = NULL
                     WHERE id = :id'
                );

                $update->execute([
                    'code_hash' => $codeHash,
                    'expires_at' => $expiresAt,
                    'last_sent_at' => $nowSql,
                    'id' => $existing['id'],
                ]);
            } else {
                $insert = $this->pdo->prepare(
                    'INSERT INTO email_otps (
                        email,
                        session_hash,
                        purpose,
                        code_hash,
                        attempts,
                        expires_at,
                        last_sent_at
                    ) VALUES (
                        :email,
                        :session_hash,
                        :purpose,
                        :code_hash,
                        0,
                        :expires_at,
                        :last_sent_at
                    )'
                );

                $insert->execute([
                    'email' => $email,
                    'session_hash' => $sessionHash,
                    'purpose' => self::PURPOSE,
                    'code_hash' => $codeHash,
                    'expires_at' => $expiresAt,
                    'last_sent_at' => $nowSql,
                ]);
            }

            $this->pdo->commit();

            try {
                $this->emailService->sendRegistrationOtp(
                    $email,
                    $code
                );
            } catch (Throwable $exception) {
                error_log(
                    '[LabStock][EmailOTP] '
                    . get_class($exception)
                    . ': '
                    . $exception->getMessage()
                );

                $this->invalidateCurrentCode($email, $sessionHash);

                throw new RuntimeException(
                    'Email verifikasi gagal dikirim. Periksa konfigurasi SMTP.'
                );
            }

            return [
                'sent' => true,
                'retry_after' => self::RESEND_SECONDS,
            ];
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    public function verifyCode(string $email, string $code): array
    {
        $this->ensureSession();

        $email = $this->normalizeEmail($email);
        $sessionHash = $this->sessionHash();

        if (!preg_match('/^\d{6}$/', $code)) {
            return [
                'verified' => false,
                'reason' => 'invalid',
            ];
        }

        $this->pdo->beginTransaction();

        try {
            $statement = $this->pdo->prepare(
                'SELECT id, code_hash, attempts, expires_at,
                        verified_at, consumed_at
                 FROM email_otps
                 WHERE email = :email
                   AND purpose = :purpose
                   AND session_hash = :session_hash
                 LIMIT 1
                 FOR UPDATE'
            );

            $statement->execute([
                'email' => $email,
                'purpose' => self::PURPOSE,
                'session_hash' => $sessionHash,
            ]);

            $record = $statement->fetch();

            if (
                $record === false
                || $record['consumed_at'] !== null
                || strtotime((string) $record['expires_at']) <= time()
            ) {
                $this->pdo->commit();

                return [
                    'verified' => false,
                    'reason' => 'expired',
                ];
            }

            if ($record['verified_at'] !== null) {
                $this->pdo->commit();

                return [
                    'verified' => true,
                    'reason' => 'already_verified',
                ];
            }

            $attempts = (int) $record['attempts'];

            if ($attempts >= self::MAX_ATTEMPTS) {
                $this->pdo->commit();

                return [
                    'verified' => false,
                    'reason' => 'locked',
                ];
            }

            $expectedHash = $this->codeHash(
                $email,
                $sessionHash,
                $code
            );

            if (!hash_equals((string) $record['code_hash'], $expectedHash)) {
                $update = $this->pdo->prepare(
                    'UPDATE email_otps
                     SET attempts = attempts + 1
                     WHERE id = :id'
                );

                $update->execute(['id' => $record['id']]);

                $this->pdo->commit();

                return [
                    'verified' => false,
                    'reason' => ($attempts + 1) >= self::MAX_ATTEMPTS
                        ? 'locked'
                        : 'invalid',
                    'attempts_remaining' => max(
                        0,
                        self::MAX_ATTEMPTS - ($attempts + 1)
                    ),
                ];
            }

            $update = $this->pdo->prepare(
                'UPDATE email_otps
                 SET verified_at = NOW()
                 WHERE id = :id
                   AND consumed_at IS NULL'
            );

            $update->execute(['id' => $record['id']]);

            $this->pdo->commit();

            return [
                'verified' => true,
                'reason' => 'verified',
            ];
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    public function consumeVerifiedCodeWithinTransaction(string $email): bool
    {
        $this->ensureSession();

        if (!$this->pdo->inTransaction()) {
            throw new LogicException(
                'Konsumsi OTP registrasi harus berada dalam transaksi.'
            );
        }

        $email = $this->normalizeEmail($email);
        $sessionHash = $this->sessionHash();

        $statement = $this->pdo->prepare(
            'SELECT id
             FROM email_otps
             WHERE email = :email
               AND purpose = :purpose
               AND session_hash = :session_hash
               AND verified_at IS NOT NULL
               AND consumed_at IS NULL
               AND expires_at > NOW()
             LIMIT 1
             FOR UPDATE'
        );

        $statement->execute([
            'email' => $email,
            'purpose' => self::PURPOSE,
            'session_hash' => $sessionHash,
        ]);

        $record = $statement->fetch();

        if ($record === false) {
            return false;
        }

        $update = $this->pdo->prepare(
            'UPDATE email_otps
             SET consumed_at = NOW()
             WHERE id = :id
               AND consumed_at IS NULL'
        );

        $update->execute(['id' => $record['id']]);

        return $update->rowCount() === 1;
    }
    public function consumeVerifiedCode(string $email): bool
    {
        $this->ensureSession();

        $email = $this->normalizeEmail($email);
        $sessionHash = $this->sessionHash();

        $this->pdo->beginTransaction();

        try {
            $statement = $this->pdo->prepare(
                'SELECT id
                 FROM email_otps
                 WHERE email = :email
                   AND purpose = :purpose
                   AND session_hash = :session_hash
                   AND verified_at IS NOT NULL
                   AND consumed_at IS NULL
                   AND expires_at > NOW()
                 LIMIT 1
                 FOR UPDATE'
            );

            $statement->execute([
                'email' => $email,
                'purpose' => self::PURPOSE,
                'session_hash' => $sessionHash,
            ]);

            $record = $statement->fetch();

            if ($record === false) {
                $this->pdo->commit();
                return false;
            }

            $update = $this->pdo->prepare(
                'UPDATE email_otps
                 SET consumed_at = NOW()
                 WHERE id = :id
                   AND consumed_at IS NULL'
            );

            $update->execute(['id' => $record['id']]);

            $success = $update->rowCount() === 1;

            $this->pdo->commit();

            return $success;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    private function invalidateCurrentCode(
        string $email,
        string $sessionHash
    ): void {
        $statement = $this->pdo->prepare(
            'UPDATE email_otps
             SET consumed_at = NOW()
             WHERE email = :email
               AND purpose = :purpose
               AND session_hash = :session_hash
               AND consumed_at IS NULL'
        );

        $statement->execute([
            'email' => $email,
            'purpose' => self::PURPOSE,
            'session_hash' => $sessionHash,
        ]);
    }

    private function codeHash(
        string $email,
        string $sessionHash,
        string $code
    ): string {
        return hash_hmac(
            'sha256',
            self::PURPOSE . '|' . $email . '|' . $sessionHash . '|' . $code,
            $this->pepper
        );
    }

    private function sessionHash(): string
    {
        $sessionId = session_id();

        if ($sessionId === '') {
            throw new RuntimeException('Session ID tidak tersedia.');
        }

        return hash_hmac(
            'sha256',
            'registration|' . $sessionId,
            $this->pepper
        );
    }

    private function normalizeEmail(string $email): string
    {
        $email = strtolower(trim($email));

        if (
            strlen($email) > 150
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            throw new InvalidArgumentException('Format email tidak valid.');
        }

        return $email;
    }

    private function ensureSession(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new RuntimeException(
                'Session harus aktif untuk verifikasi OTP.'
            );
        }
    }
}