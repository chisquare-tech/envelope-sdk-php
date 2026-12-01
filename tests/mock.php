<?php
// A stand-in API for tests/run.php (php -S).
header('Content-Type: application/json');
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $path === '/messages') {
    $ok = ($_SERVER['HTTP_AUTHORIZATION'] ?? '') === 'Bearer env_test_x' && ($_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? '') === 'k1';
    $body = json_decode(file_get_contents('php://input'), true);
    http_response_code($ok ? 202 : 400);
    echo json_encode(['success' => true, 'data' => ['id' => 'msg_1', 'echo' => $body]]);
} elseif ($path === '/inboxes') {
    echo json_encode(['data' => [['id' => 'in_1', 'q' => $_GET]], 'meta' => ['nextCursor' => 'c2']]);
} else {
    http_response_code(429);
    header('Retry-After: 7');
    echo json_encode(['success' => false, 'message' => 'slow down', 'data' => ['code' => 'rate_limited']]);
}
