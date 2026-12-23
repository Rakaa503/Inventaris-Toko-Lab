<?php
declare(strict_types=1);


if (PHP_SAPI === 'cli-server') {
    $uriPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    $publicRoot = realpath(__DIR__);
    $requestedFile = realpath(__DIR__ . DIRECTORY_SEPARATOR . ltrim($uriPath, '/\\'));

    if (
        $requestedFile !== false &&
        $publicRoot !== false &&
        str_starts_with($requestedFile, $publicRoot . DIRECTORY_SEPARATOR) &&
        is_file($requestedFile)
    ) {
        return false;
    }
}
require_once dirname(__DIR__) . '/config/bootstrap.php';

require_once ROOT_PATH . '/vendor/autoload.php';
require_once ROOT_PATH . '/app/middleware/RoleMiddleware.php';
require_once ROOT_PATH . '/app/controllers/ItemsController.php';
require_once ROOT_PATH . '/app/controllers/TransactionsController.php';
require_once ROOT_PATH . '/app/controllers/PublicController.php';
require_once ROOT_PATH . '/app/controllers/RegisterController.php';

SecurityHeaders::send();

$app = new App();

require_once ROOT_PATH . '/app/controllers/PayLabController.php';
require_once ROOT_PATH . '/app/controllers/ShipmentController.php';

require_once ROOT_PATH . '/routes/web.php';

$app->run();
