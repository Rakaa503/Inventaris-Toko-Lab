<?php

declare(strict_types=1);

final class OAuthRepository
{
    public function __construct(
        private PDO $pdo,
        private UserRepository $users
    ) {
    }

    public function findUser(string $provider, string $providerId): ?User
    {
        $stmt = $this->pdo->prepare(
            'SELECT u.id, u.name, u.username, u.email, u.password,
                    u.role, u.is_active, u.created_at, u.updated_at
             FROM oauth_accounts oa
             INNER JOIN users u ON u.id = oa.user_id
             WHERE oa.provider = :provider
               AND oa.provider_user_id = :provider_id
             LIMIT 1'
        );

        $stmt->execute([
            'provider' => $provider,
            'provider_id' => $providerId,
        ]);

        $row = $stmt->fetch();

        return $row === false ? null : User::fromArray($row);
    }

    public function link(User $user, string $provider, string $providerId): void
    {
        if ($user->role !== Role::VIEWER || !$user->isActive) {
            throw new RuntimeException(
                'OAuth hanya diizinkan untuk akun viewer yang aktif.'
            );
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO oauth_accounts (user_id, provider, provider_user_id)
             VALUES (:user_id, :provider, :provider_id)'
        );

        $stmt->execute([
            'user_id' => $user->id,
            'provider' => $provider,
            'provider_id' => $providerId,
        ]);
    }

    public function findOrCreate(
        string $provider,
        string $providerId,
        string $name,
        string $email,
        string $username
    ): User {
        if (!in_array($provider, ['google', 'github'], true)) {
            throw new InvalidArgumentException('Provider OAuth tidak valid.');
        }

        if (
            $providerId === ''
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            throw new InvalidArgumentException('Identitas OAuth tidak valid.');
        }

        $this->pdo->beginTransaction();

        try {
            $existing = $this->findUser($provider, $providerId);

            if ($existing !== null) {
                if (!$existing->isActive) {
                    throw new RuntimeException('Akun pengguna tidak aktif.');
                }

                if ($existing->role !== Role::VIEWER) {
                    throw new RuntimeException(
                        'OAuth hanya diizinkan untuk akun viewer.'
                    );
                }

                $this->pdo->commit();

                return $existing;
            }

            // Jangan menautkan akun lokal hanya berdasarkan email.
            $existingEmail = $this->users->findByEmail($email);

            if ($existingEmail !== null) {
                throw new RuntimeException(
                    'Email sudah terdaftar. Silakan gunakan login biasa.'
                );
            }

            $base = strtolower(trim($username));
            $base = preg_replace('/[^a-z0-9._-]/', '', $base) ?? '';
            $base = trim($base, '._-');

            if (strlen($base) < 3) {
                $base = 'user';
            }

            $base = substr($base, 0, 40);
            $candidate = $base;

            while ($this->users->findByUsername($candidate) !== null) {
                $candidate = substr($base, 0, 40)
                    . bin2hex(random_bytes(3));
            }

            $newId = $this->users->create([
                'name' => trim($name) !== '' ? trim($name) : $candidate,
                'username' => $candidate,
                'email' => strtolower(trim($email)),
                'password' => bin2hex(random_bytes(32)),
                'role' => Role::VIEWER,
                'is_active' => true,
            ]);

            $user = $this->users->findById($newId);

            if ($user === null) {
                throw new RuntimeException('Akun OAuth gagal dibuat.');
            }

            $this->link($user, $provider, $providerId);

            $this->pdo->commit();

            return $user;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }
}