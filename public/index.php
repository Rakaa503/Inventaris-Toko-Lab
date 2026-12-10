<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';

require_once ROOT_PATH . '/vendor/autoload.php';
require_once ROOT_PATH . '/app/middleware/RoleMiddleware.php';
require_once ROOT_PATH . '/app/controllers/ItemsController.php';
require_once ROOT_PATH . '/app/controllers/TransactionsController.php';
require_once ROOT_PATH . '/app/controllers/PublicController.php';
require_once ROOT_PATH . '/app/controllers/RegisterController.php';

SecurityHeaders::send();

$app = new App();

require_once ROOT_PATH . '/routes/web.php';

$app->run();
