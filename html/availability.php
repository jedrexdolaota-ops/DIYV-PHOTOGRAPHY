<?php
require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

$date = request_string($_GET, 'date');
$month = request_string($_GET, 'month');

if ($month !== '') {
    $parsedMonth = DateTimeImmutable::createFromFormat('!Y-m', $month);
    if (!$parsedMonth || $parsedMonth->format('Y-m') !== $month) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid month.']);
        exit;
    }

    $start = $parsedMonth->format('Y-m-01');
    $end = $parsedMonth->modify('+1 month')->format('Y-m-01');
    try {
        echo json_encode(api_request('GET', '/availability?month=' . rawurlencode($month)));
    } catch (RuntimeException $error) {
        http_response_code(502);
        echo json_encode(['error' => $error->getMessage()]);
    }
    exit;
}

$parsed = DateTime::createFromFormat('!Y-m-d', $date);
if (!$parsed || $parsed->format('Y-m-d') !== $date) {
    http_response_code(400);
    echo json_encode(['available' => false, 'error' => 'Invalid date.']);
    exit;
}

try {
    echo json_encode(api_request('GET', '/availability?date=' . rawurlencode($date)));
} catch (RuntimeException $error) {
    http_response_code(502);
    echo json_encode(['available' => false, 'error' => $error->getMessage()]);
}
