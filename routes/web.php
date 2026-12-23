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
    header('Location: ' . url('catalog'), true, 302);
    exit;
});
$makePublicController = static function (): PublicController {
    return new PublicController(
        new AuthService(
            new UserRepository(Database::getConnection())
        )
    );
};

$app->get('/tentang', static function () use ($makePublicController): void {
    $makePublicController()->home();
});

$app->get('/cara-order', static function () use ($makePublicController): void {
    $makePublicController()->home();
});

$app->get('/paylab', static function (): void {
    $pdo = Database::getConnection();
    $authService = new AuthService(new UserRepository($pdo));
    $user = $authService->currentUser();

    if ($user === null) {
        header('Location: ' . url('login'));
        exit;
    }

    (new PayLabController())->index($user);
});
$app->get('/dashboard', static function (): void {
    $pdo = Database::getConnection();

    $authService = new AuthService(
        new UserRepository($pdo)
    );

    $user = $authService->currentUser();

    // Dashboard hanya untuk pengguna yang sudah login.
    if ($user === null) {
        header('Location: ' . url('login'));
        exit;
    }

    // Dashboard khusus viewer.
    if ($user->role === 'viewer') {
        (new UserDashboardController())->index($user);
        return;
    }

    // Dashboard admin dan petugas.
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

/* ADMIN CUSTOMER ORDER ROUTES */

$app->get('/admin/orders', static function (): void {
    $pdo = Database::getConnection();
    $authService = new AuthService(new UserRepository($pdo));
    $authMiddleware = new AuthMiddleware($authService);
    $roleMiddleware = new RoleMiddleware(['admin']);

    $authMiddleware->handle(
        static function (User $user) use ($roleMiddleware): void {
            $roleMiddleware->handle(
                $user,
                static function (User $user): void {
                    (new AdminOrdersController())->index($user);
                }
            );
        }
    );
});

$app->post('/admin/orders/verify', static function (): void {
    $pdo = Database::getConnection();
    $authService = new AuthService(new UserRepository($pdo));
    $authMiddleware = new AuthMiddleware($authService);
    $roleMiddleware = new RoleMiddleware(['admin']);

    $authMiddleware->handle(
        static function (User $user) use ($roleMiddleware): void {
            $roleMiddleware->handle(
                $user,
                static function (User $user): void {
                    (new AdminOrdersController())->verify($user);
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

$makeRegisterController = static function (): RegisterController {
    $pdo = Database::getConnection();
    $users = new UserRepository($pdo);
    $authService = new AuthService($users);
    $emailService = new EmailService();
    $otpService = new EmailOtpService($pdo, $emailService);
    $rateLimiter = new RateLimiter();

    return new RegisterController(
        $users,
        $authService,
        $otpService,
        $rateLimiter
    );
};

$app->get('/register', static function () use ($makeRegisterController): void {
    $makeRegisterController()->show();
});

$app->post('/register', static function () use ($makeRegisterController): void {
    $makeRegisterController()->store();
});

$app->post('/register/send-otp', static function () use ($makeRegisterController): void {
    $makeRegisterController()->sendOtp();
});

$app->post('/register/verify-otp', static function () use ($makeRegisterController): void {
    $makeRegisterController()->verifyOtp();
});


// OAUTH GOOGLE DAN GITHUB

$makeOAuthController = static function (): OAuthController {
    $pdo = Database::getConnection();
    $users = new UserRepository($pdo);

    return new OAuthController(
        new AuthService($users),
        new OAuthRepository($pdo, $users)
    );
};

foreach (['google', 'github'] as $oauthProvider) {
    $app->get('/oauth/' . $oauthProvider, static function () use (
        $makeOAuthController,
        $oauthProvider
    ): void {
        $makeOAuthController()->redirect($oauthProvider);
    });

    $app->get('/oauth/' . $oauthProvider . '/callback', static function () use (
        $makeOAuthController,
        $oauthProvider
    ): void {
        $makeOAuthController()->callback($oauthProvider);
    });
}

// CUSTOMER CHECKOUT DAN INVOICE

$makeCheckoutController = static function (): CheckoutController {
    return new CheckoutController(Database::getConnection());
};

$app->get('/orders/thank-you', static function (): void {
    (new CheckoutController(Database::getConnection()))->thankYou();
});

$app->get('/orders/scan', static function (): void {
    (new CheckoutController(Database::getConnection()))->scan();
});

$app->get('/orders/scan-status', static function (): void {
    (new CheckoutController(Database::getConnection()))->scanStatus();
});
$app->post('/checkout', static function () use ($makeCheckoutController): void {
    $pdo = Database::getConnection();
    $authService = new AuthService(new UserRepository($pdo));
    $authMiddleware = new AuthMiddleware($authService);

    $authMiddleware->handle(
        static function (User $user) use ($makeCheckoutController): void {
            $makeCheckoutController()->store($user);
        }
    );
});

$app->get('/paylab/checkout', static function () use ($makeCheckoutController): void {
    $pdo = Database::getConnection();
    $authService = new AuthService(new UserRepository($pdo));
    $authMiddleware = new AuthMiddleware($authService);

    $authMiddleware->handle(
        static function (User $user) use ($makeCheckoutController): void {
            $makeCheckoutController()->payLabCheckout($user);
        }
    );
});

$app->post('/paylab/pay', static function () use ($makeCheckoutController): void {
    $pdo = Database::getConnection();
    $authService = new AuthService(new UserRepository($pdo));
    $authMiddleware = new AuthMiddleware($authService);

    $authMiddleware->handle(
        static function (User $user) use ($makeCheckoutController): void {
            $makeCheckoutController()->payLabPay($user);
        }
    );
});
$app->get('/orders/detail', static function () use ($makeCheckoutController): void {
    $pdo = Database::getConnection();
    $authService = new AuthService(new UserRepository($pdo));
    $authMiddleware = new AuthMiddleware($authService);

    $authMiddleware->handle(
        static function (User $user) use ($makeCheckoutController): void {
            $makeCheckoutController()->detail($user);
        }
    );
});

$app->post('/orders/notify-paid', static function () use ($makeCheckoutController): void {
    $pdo = Database::getConnection();
    $authService = new AuthService(new UserRepository($pdo));
    $authMiddleware = new AuthMiddleware($authService);

    $authMiddleware->handle(
        static function (User $user) use ($makeCheckoutController): void {
            $makeCheckoutController()->notifyPaid($user);
        }
    );
});
// PUBLIC USER STORE: KATALOG DAN KERANJANG

$app->get('/catalog', static function (): void {
    (new CatalogController(Database::getConnection()))->index();
});

$app->get('/cart', static function () use ($makeCheckoutController): void {
    $pdo = Database::getConnection();
    $authService = new AuthService(new UserRepository($pdo));
    $authMiddleware = new AuthMiddleware($authService);

    $authMiddleware->handle(
        static function (User $user) use ($pdo): void {
            (new CatalogController($pdo))->cart($user);
        }
    );
});


$app->post('/cart/select', static function (): void {
    (new CatalogController(Database::getConnection()))->selectCartItems();
});
$app->post('/cart/add', static function (): void {
    (new CatalogController(Database::getConnection()))->addToCart();
});

$app->post('/cart/update', static function (): void {
    (new CatalogController(Database::getConnection()))->updateCart();
});

// CUSTOMER SHIPMENT TRACKING
$app->get('/pesanan-saya', static function (): void {
    $pdo = Database::getConnection();
    $authService = new AuthService(new UserRepository($pdo));
    $authMiddleware = new AuthMiddleware($authService);

    $authMiddleware->handle(
        static function (User $user): void {
            (new ShipmentController())->customerIndex($user);
        }
    );
});

// ADMIN SHIPMENT MANAGEMENT
$app->get('/admin/orders/shipping', static function (): void {
    $pdo = Database::getConnection();
    $authService = new AuthService(new UserRepository($pdo));
    $authMiddleware = new AuthMiddleware($authService);
    $roleMiddleware = new RoleMiddleware(['admin']);

    $authMiddleware->handle(
        static function (User $user) use ($roleMiddleware): void {
            $roleMiddleware->handle(
                $user,
                static function (User $user): void {
                    (new ShipmentController())->adminIndex($user);
                }
            );
        }
    );
});

$app->post('/admin/orders/shipping/update', static function (): void {
    $pdo = Database::getConnection();
    $authService = new AuthService(new UserRepository($pdo));
    $authMiddleware = new AuthMiddleware($authService);
    $roleMiddleware = new RoleMiddleware(['admin']);

    $authMiddleware->handle(
        static function (User $user) use ($roleMiddleware): void {
            $roleMiddleware->handle(
                $user,
                static function (User $user): void {
                    (new ShipmentController())->update($user);
                }
            );
        }
    );
});
