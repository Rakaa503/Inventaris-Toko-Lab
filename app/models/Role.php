<?php

declare(strict_types=1);

final class Role
{
    public const ADMIN = 'admin';
    public const PETUGAS = 'petugas';
    public const VIEWER = 'viewer';

    public static function isValid(string $role): bool
    {
        return in_array($role, [
            self::ADMIN,
            self::PETUGAS,
            self::VIEWER,
        ], true);
    }
}