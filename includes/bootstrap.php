<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

function api_request(string $method, string $path, ?array $payload = null): array
{
    $baseUrl = rtrim(getenv('DIYV_API_URL') ?: 'http://127.0.0.1:8000', '/');
    $ch = curl_init($baseUrl . '/' . ltrim($path, '/'));
    $headers = ['Accept: application/json'];
    if (!empty($_SESSION['api_token']) && is_string($_SESSION['api_token'])) {
        $headers[] = 'Authorization: Bearer ' . $_SESSION['api_token'];
    }
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    if ($payload !== null) {
        $headers[] = 'Content-Type: application/json';
        $encoded = json_encode($payload, JSON_UNESCAPED_SLASHES);
        if ($encoded === false) {
            curl_close($ch);
            throw new RuntimeException('The request could not be encoded.');
        }
        curl_setopt($ch, CURLOPT_POSTFIELDS, $encoded);
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($body === false || $curlError !== '') {
        throw new RuntimeException('The API is unavailable. Please try again later.', 503);
    }
    $decoded = json_decode((string) $body, true);
    if (!is_array($decoded)) {
        throw new RuntimeException('The API returned an invalid response.', 502);
    }
    if ($status < 200 || $status >= 300) {
        $detail = $decoded['detail'] ?? $decoded['error'] ?? null;
        if (is_array($detail)) {
            $messages = [];
            foreach ($detail as $item) {
                if (is_array($item) && isset($item['msg'])) {
                    $messages[] = (string) $item['msg'];
                }
            }
            $detail = $messages ? implode(' ', $messages) : null;
        }
        if (!is_string($detail) || $detail === '') {
            $detail = match ($status) {
                401 => 'Please sign in again to continue.',
                403 => 'You do not have permission to perform that action.',
                404 => 'The requested record could not be found.',
                409 => 'That record conflicts with existing data.',
                422 => 'Check the submitted information and try again.',
                503 => 'The database service is unavailable. Please try again later.',
                default => 'The API request failed.',
            };
        }
        throw new RuntimeException($detail, $status);
    }
    return $decoded;
}

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function request_string(array $values, string $key): string
{
    $value = $values[$key] ?? '';
    return is_string($value) ? $value : '';
}

function current_user(): ?array
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}

function site_logo_path(): string
{
    static $logoPath = null;
    if ($logoPath !== null) {
        return $logoPath;
    }
    try {
        $response = api_request('GET', '/public/logo');
        $logoPath = is_string($response['path'] ?? null) && $response['path'] !== ''
            ? $response['path']
            : '../images/logo_Diyv%20Photography.jpeg';
    } catch (RuntimeException $error) {
        $logoPath = '../images/logo_Diyv%20Photography.jpeg';
    }
    return $logoPath;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $provided = request_string($_POST, 'csrf_token');
    if ($provided === '' || !hash_equals(csrf_token(), $provided)) {
        http_response_code(400);
        throw new RuntimeException('The form expired. Reload the page and try again.');
    }
}

function redirect(string $location): void
{
    header('Location: ' . $location, true, 303);
    exit;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return is_array($flash) ? $flash : null;
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        set_flash('error', 'Please sign in to continue.');
        redirect('login.php');
    }
    try {
        $user = api_request('GET', '/auth/me');
        $_SESSION['user'] = $user;
    } catch (RuntimeException $error) {
        if ($error->getCode() === 401) {
            unset($_SESSION['user'], $_SESSION['api_token']);
            set_flash('error', 'Your session has expired. Please sign in again.');
            redirect('login.php');
        }
        throw $error;
    }
    return $user;
}

function require_admin(): array
{
    $user = require_login();
    if (($user['role'] ?? '') !== 'admin' || ($user['auth_source'] ?? '') !== 'admins') {
        http_response_code(403);
        exit('You do not have permission to access this page.');
    }
    return $user;
}

set_exception_handler(static function (Throwable $error): void {
    error_log('Unhandled application exception: ' . get_class($error) . ' (' . $error->getCode() . ')');
    if (!headers_sent()) {
        $currentStatus = http_response_code();
        $errorStatus = $error->getCode();
        $responseStatus = $currentStatus >= 400
            ? $currentStatus
            : ($errorStatus >= 400 && $errorStatus <= 599 ? $errorStatus : 500);
        http_response_code($responseStatus);
        header('Content-Type: text/html; charset=UTF-8');
    }
    $message = $error instanceof RuntimeException
        ? $error->getMessage()
        : 'Please try again. If the problem continues, check the application and database configuration.';
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Request error</title>'
        . '<body><main><h1>We could not complete that request</h1>'
        . '<p>' . h($message) . '</p>'
        . '</main></body></html>';
});
