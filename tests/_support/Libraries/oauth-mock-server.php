<?php

header('Content-Type: application/json');

$path = trim((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$merchId = $_GET['merchId'] ?? '';
$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

switch ($path) {
    case 'reflect':
        echo json_encode([
            'access_token' => $merchId . '|' . $authHeader,
            'token_type' => 'Bearer',
            'expires_in' => 3600,
        ]);
        break;
    case 'bad-json':
        echo '{not-valid-json';
        break;
    case 'no-token':
        echo json_encode(['foo' => 'bar']);
        break;
    case 'http-error':
        http_response_code(500);
        echo 'Server Error';
        break;
    default:
        echo json_encode([
            'access_token' => 'abc123',
            'token_type' => 'Bearer',
            'expires_in' => 3600,
        ]);
}
