<?php

function require_role(array $allowedRoles): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $role = strtolower((string) ($_SESSION['role'] ?? ''));
    if (!isset($_SESSION['id_user'])) {
        header('Location: ../index.php?pesan=belum_login');
        exit;
    }

    if (!in_array($role, $allowedRoles, true)) {
        header('Location: ../index.php?pesan=akses_ditolak');
        exit;
    }
}

function csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf_token(): void
{
    $provided = $_POST['csrf_token'] ?? '';
    $expected = $_SESSION['csrf_token'] ?? '';

    if (!is_string($provided) || !is_string($expected) || !hash_equals($expected, $provided)) {
        http_response_code(403);
        exit('Permintaan tidak valid. Muat ulang halaman, lalu coba lagi.');
    }
}