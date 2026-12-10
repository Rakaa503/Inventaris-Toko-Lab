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
        $existing = $this->findUser($provider, $providerId);

        if ($existing !== null) {
            return $existing;
        }

        $user = $this->users->findByEmail($email);

        $this->pdo->beginTransaction();

        try {
            if ($user === null) {
                $base = strtolower($username);
                $base = preg_replace('/[^a-z0-9._-]/', '', $base) ?? '';
                $base = trim($base, '._-');

                if (strlen($base) < 3) {
                    $base = 'user';
                }

                $base = substr($base, 0, 40);
                $candidate = $base;

                while ($this->users->findByUsername($candidate) !== null) {
                    $candidate = $base . bin2hex(random_bytes(3));
                }

                $newId = $this->users->create([
                    'name' => $name !== '' ? $name : $candidate,
                    'username' => $candidate,
                    'email' => $email,
                    'password' => bin2hex(random_bytes(32)),
                    'role' => 'viewer',
                    'is_active' => true,
                ]);

                $user = $this->users->findById($newId);

                if ($user === null) {
                    throw new RuntimeException('Akun OAuth gagal dibuat.');
                }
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