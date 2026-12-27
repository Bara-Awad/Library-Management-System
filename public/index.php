<?php
/**
 * Entry point of the Library Management System (web application).
 * Start it with:  php -S localhost:8000 -t public
 */
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use Lms\App;
use Lms\Router;

session_start();
App::create(getenv('LMS_DB') ?: null);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$response = (new Router())->handle($_SERVER['REQUEST_METHOD'] ?? 'GET', $path, $_POST, $_SESSION);

http_response_code($response->status);
if ($response->location !== null) {
    header('Location: ' . $response->location);
}
echo $response->body;
