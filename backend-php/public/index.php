<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Application;
use App\Database;
use App\MlClient;
use App\Token;

$dbPath = getenv('DB_PATH') ?: __DIR__ . '/../storage/app.db';
if (!is_dir(dirname($dbPath))) {
    mkdir(dirname($dbPath), 0775, true);
}
$catalogRaw = file_get_contents(__DIR__ . '/../data/cities.json');
$catalog = json_decode($catalogRaw === false ? '{}' : $catalogRaw, true);

$app = new Application(
    Database::connect($dbPath),
    new MlClient(getenv('ML_SERVICE_URL') ?: 'http://ml-service:5000'),
    new Token(getenv('APP_SECRET') ?: 'change-me-dev-secret'),
    is_array($catalog) ? $catalog : [],
    getenv('CORS_ORIGIN') ?: '*',
);

$headers = [];
foreach ($_SERVER as $key => $value) {
    if (str_starts_with($key, 'HTTP_') && is_string($value)) {
        $headers[strtolower(str_replace('_', '-', substr($key, 5)))] = $value;
    }
}
if (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION']) && is_string($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
    $headers['authorization'] = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
}
$decoded = json_decode((string) file_get_contents('php://input'), true);
$uri = is_string($_SERVER['REQUEST_URI'] ?? null) ? $_SERVER['REQUEST_URI'] : '/';
$method = is_string($_SERVER['REQUEST_METHOD'] ?? null) ? $_SERVER['REQUEST_METHOD'] : 'GET';

$res = $app->handle($method, $uri, $headers, is_array($decoded) ? $decoded : null);

http_response_code($res['status']);
foreach ($res['headers'] as $name => $value) {
    header("$name: $value");
}
if ($res['status'] !== 204) {
    header('Content-Type: application/json');
    echo json_encode($res['body']);
}
