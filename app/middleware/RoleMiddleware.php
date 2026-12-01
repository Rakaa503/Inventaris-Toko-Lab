<?php

declare(strict_types=1);

final class RoleMiddleware
{
    public function __construct(
        private array $roles
    ) {
    }

    public function handle(User $user, callable $next): void
    {
        if (!in_array($user->role, $this->roles, true)) {
            http_response_code(403);
            echo '403 Forbidden';
            return;
        }

        $next($user);
    }
}
