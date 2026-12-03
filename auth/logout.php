<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}

$sessionToken = $_SESSION['logout_token'] ?? null;
$requestToken = $_POST['csrf_token'] ?? null;
if (
    !is_string($sessionToken)
    || !is_string($requestToken)
    || !hash_equals($sessionToken, $requestToken)
) {
    http_response_code(403);
    exit('Permintaan logout tidak valid.');
}

$_SESSION = [];
$cookie = session_get_cookie_params();
if (ini_get('session.use_cookies')) {
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $cookie['path'],
        'domain' => $cookie['domain'],
        'secure' => $cookie['secure'],
        'httponly' => $cookie['httponly'],
        'samesite' => $cookie['samesite'] ?? 'Lax',
    ]);
}

session_destroy();
header('Location: ../index.php?pesan=logout');
exit;
