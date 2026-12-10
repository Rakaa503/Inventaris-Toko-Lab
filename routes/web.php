<?php

declare(strict_types=1);

$makeAuthController = static function (): AuthController {
    $pdo = Database::getConnection();

    $users = new UserRepository($pdo);
    $authService = new AuthService($users);
    $rateLimiter = new RateLimiter();

    return new AuthController(
        $authService,
        $rateLimiter
    );
};

$app->get('/login', static function () use ($makeAuthController): void {
    $makeAuthController()->showLogin();
});

$app->post('/login', static function () use ($makeAuthController): void {
    $makeAuthController()->login();
});

$app->post('/logout', static function () use ($makeAuthController): void {
    $makeAuthController()->logout();
});

$app->get('/', static function (): void {
    $pdo = Database::getConnection();

    $authService = new AuthService(
        new UserRepository($pdo)
    );

    $user = $authService->currentUser();

    if ($user === null) {
        (new PublicController())->home();
        return;
    }

    if ($user->role === 'viewer') {
        (new PublicController())->home();
        return;
    }

    $roleMiddleware = new RoleMiddleware(['admin', 'petugas']);

    $roleMiddleware->handle(
        $user,
        static function (User $user): void {
            (new DashboardController())->index($user);
        }
    );
});

/* ADMIN ITEM CREATE ROUTES */

$app->get('/admin/items/create', static function (): void {
    $pdo = Database::getConnection();

    $authService = new AuthService(
        new UserRepository($pdo)
    );

    $authMiddleware = new AuthMiddleware($authService);
    $roleMiddleware = new RoleMiddleware(['admin']);

    $authMiddleware->handle(
        static function (User $user) use ($roleMiddleware): void {
            $roleMiddleware->handle(
                $user,
                static function (User $user): void {
                    (new ItemsController())->create($user);
                }
            );
        }
    );
});

$app->post('/admin/items/create', static function (): void {
    $pdo = Database::getConnection();

    $authService = new AuthService(
        new UserRepository($pdo)
    );

    $authMiddleware = new AuthMiddleware($authService);
    $roleMiddleware = new RoleMiddleware(['admin']);

    $authMiddleware->handle(
        static function (User $user) use ($roleMiddleware): void {
            $roleMiddleware->handle(
                $user,
                static function (User $user): void {
                    (new ItemsController())->store($user);
                }
            );
        }
    );
});

$app->get('/admin/items/edit', static function (): void {
    $pdo = Database::getConnection();
    $authService = new AuthService(new UserRepository($pdo));
    $authMiddleware = new AuthMiddleware($authService);
    $roleMiddleware = new RoleMiddleware(['admin']);

    $authMiddleware->handle(
        static function (User $user) use ($roleMiddleware): void {
            $roleMiddleware->handle(
                $user,
                static function (User $user): void {
                    (new ItemsController())->edit($user);
                }
            );
        }
    );
});

$app->post('/admin/items/update', static function (): void {
    $pdo = Database::getConnection();
    $authService = new AuthService(new UserRepository($pdo));
    $authMiddleware = new AuthMiddleware($authService);
    $roleMiddleware = new RoleMiddleware(['admin']);

    $authMiddleware->handle(
        static function (User $user) use ($roleMiddleware): void {
            $roleMiddleware->handle(
                $user,
                static function (User $user): void {
                    (new ItemsController())->update($user);
                }
            );
        }
    );
});

$app->post('/admin/items/delete', static function (): void {
    $pdo = Database::getConnection();
    $authService = new AuthService(new UserRepository($pdo));
    $authMiddleware = new AuthMiddleware($authService);
    $roleMiddleware = new RoleMiddleware(['admin']);

    $authMiddleware->handle(
        static function (User $user) use ($roleMiddleware): void {
            $roleMiddleware->handle(
                $user,
                static function (User $user): void {
                    (new ItemsController())->delete($user);
                }
            );
        }
    );
});

/* ADMIN USER MANAGEMENT ROUTES */

$app->get('/admin/users', static function (): void {
    $pdo = Database::getConnection();
    $authService = new AuthService(new UserRepository($pdo));
    $authMiddleware = new AuthMiddleware($authService);
    $roleMiddleware = new RoleMiddleware(['admin']);

    $authMiddleware->handle(
        static function (User $user) use ($roleMiddleware): void {
            $roleMiddleware->handle(
                $user,
                static function (User $user): void {
                    (new UsersController())->index($user);
                }
            );
        }
    );
});

$app->post('/admin/users/create', static function (): void {
    $pdo = Database::getConnection();
    $authService = new AuthService(new UserRepository($pdo));
    $authMiddleware = new AuthMiddleware($authService);
    $roleMiddleware = new RoleMiddleware(['admin']);

    $authMiddleware->handle(
        static function (User $user) use ($roleMiddleware): void {
            $roleMiddleware->handle(
                $user,
                static function (User $user): void {
                    (new UsersController())->store($user);
                }
            );
        }
    );
});

$app->post('/admin/users/status', static function (): void {
    $pdo = Database::getConnection();
    $authService = new AuthService(new UserRepository($pdo));
    $authMiddleware = new AuthMiddleware($authService);
    $roleMiddleware = new RoleMiddleware(['admin']);

    $authMiddleware->handle(
        static function (User $user) use ($roleMiddleware): void {
            $roleMiddleware->handle(
                $user,
                static function (User $user): void {
                    (new UsersController())->updateStatus($user);
                }
            );
        }
    );
});

// TRANSACTION ROUTES

$app->get('/transactions', static function (): void {
    $pdo = Database::getConnection();
    $authService = new AuthService(new UserRepository($pdo));
    $authMiddleware = new AuthMiddleware($authService);
    $roleMiddleware = new RoleMiddleware(['admin', 'petugas']);

    $authMiddleware->handle(
        static function (User $user) use ($roleMiddleware): void {
            $roleMiddleware->handle(
                $user,
                static function (User $user): void {
                    (new TransactionsController())->index($user);
                }
            );
        }
    );
});

$app->get('/transactions/export', static function (): void {
    $pdo = Database::getConnection();
    $authService = new AuthService(new UserRepository($pdo));
    $authMiddleware = new AuthMiddleware($authService);
    $roleMiddleware = new RoleMiddleware(['admin', 'petugas']);

    $authMiddleware->handle(
        static function (User $user) use ($roleMiddleware): void {
            $roleMiddleware->handle(
                $user,
                static function (User $user): void {
                    (new TransactionsController())->export($user);
                }
            );
        }
    );
});

$app->get('/transactions/create', static function (): void {
    $pdo = Database::getConnection();
    $authService = new AuthService(new UserRepository($pdo));
    $authMiddleware = new AuthMiddleware($authService);
    $roleMiddleware = new RoleMiddleware(['admin', 'petugas']);

    $authMiddleware->handle(
        static function (User $user) use ($roleMiddleware): void {
            $roleMiddleware->handle(
                $user,
                static function (User $user): void {
                    (new TransactionsController())->create($user);
                }
            );
        }
    );
});

$app->post('/transactions/create', static function (): void {
    $pdo = Database::getConnection();
    $authService = new AuthService(new UserRepository($pdo));
    $authMiddleware = new AuthMiddleware($authService);
    $roleMiddleware = new RoleMiddleware(['admin', 'petugas']);

    $authMiddleware->handle(
        static function (User $user) use ($roleMiddleware): void {
            $roleMiddleware->handle(
                $user,
                static function (User $user): void {
                    (new TransactionsController())->store($user);
                }
            );
        }
    );
});

// PUBLIC REGISTRATION ROUTES

$app->get('/register', static function (): void {
    $pdo = Database::getConnection();
    $users = new UserRepository($pdo);
    $authService = new AuthService($users);

    (new RegisterController($users, $authService))->show();
});

$app->post('/register', static function (): void {
    $pdo = Database::getConnection();
    $users = new UserRepository($pdo);
    $authService = new AuthService($users);

    (new RegisterController($users, $authService))->store();
});
