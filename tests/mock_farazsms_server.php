<?php

$recordFile = sys_get_temp_dir() . '/puzzley_farazsms_mock_last.json';
$headers = function_exists('getallheaders') ? getallheaders() : [];
$normalizedHeaders = [];
foreach ($headers as $name => $value) {
    $normalizedHeaders[$name] = $value;
}

$body = file_get_contents('php://input');
$decodedBody = json_decode($body, true);

file_put_contents($recordFile, json_encode([
    'method'  => $_SERVER['REQUEST_METHOD'] ?? '',
    'uri'     => $_SERVER['REQUEST_URI'] ?? '',
    'headers' => $normalizedHeaders,
    'body'    => $decodedBody,
    'raw'     => $body,
]));

$apiKey = $normalizedHeaders['Api-Key'] ?? '';
if ($apiKey === '') {
    foreach ($normalizedHeaders as $name => $value) {
        if (strtolower($name) === 'api-key') {
            $apiKey = $value;
            break;
        }
    }
}

header('Content-Type: application/json');

if ($apiKey !== 'test-api-key') {
    http_response_code(401);
    echo json_encode([
        'status'  => 'error',
        'data'    => null,
        'message' => 'unauthorized',
    ]);
    return;
}

$path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
if (!in_array($path, ['/ws/v1/sms/simple', '/ws/v1/sms/pattern'], true)) {
    http_response_code(404);
    echo json_encode([
        'status'  => 'error',
        'data'    => null,
        'message' => 'not found',
    ]);
    return;
}

http_response_code(200);
echo json_encode([
    'status'  => 'success',
    'data'    => ['id' => 12345],
    'message' => '',
]);
