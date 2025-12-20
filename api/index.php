<?php

require './vendor/autoload.php';
use GuzzleHttp\Client;
use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__);
$dotenv->load();

$apiUrl = $_ENV['API_URL'] ?? null;
$client = new Client([
    'base_uri' => $apiUrl,
    'timeout'  => 5.0,
]);

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET");
header("Access-Control-Allow-Headers: Content-Type");

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$segments = explode('/', trim($path, '/'));
$resource = end($segments);

if ($resource === 'link') {
    require 'link.php';
    handleLink($client);
} elseif ($resource === 'download') {
    require 'download.php';
} else {
    http_response_code(404);
    echo json_encode(["error" => "Resource not found"]);
}
