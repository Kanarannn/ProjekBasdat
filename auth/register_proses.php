<?php

session_start();
require_once __DIR__ . '/../config/auth_check.php';
require_once __DIR__ . '/../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}

verify_csrf_token();

$nim = trim((string) ($_POST['nim'] ?? ''));
$name = trim((string) ($_POST['nama_mahasiswa'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$department = trim((string) ($_POST['kode_jurusan'] ?? ''));
$password = (string) ($_POST['password'] ?? '');

if (
    !preg_match('/^[A-Za-z0-9._-]{3,20}$/', $nim)
    || $name === ''
    || mb_strlen($name) > 100
    || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || strlen($email) > 100
    || strlen($password) < 8
    || strlen($password) > 72
) {
    header('Location: register.php?pesan=data_tidak_valid');
    exit;
}

$departmentStmt = mysqli_prepare($conn, 'SELECT kode_jurusan FROM jurusan WHERE kode_jurusan = ?');
mysqli_stmt_bind_param($departmentStmt, 's', $department);
mysqli_stmt_execute($departmentStmt);
$departmentExists = mysqli_fetch_assoc(mysqli_stmt_get_result($departmentStmt));
mysqli_stmt_close($departmentStmt);

if (!$departmentExists) {
    header('Location: register.php?pesan=data_tidak_valid');
    exit;
}

mysqli_begin_transaction($conn);
try {
    $username = $nim;
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $userStmt = mysqli_prepare(
        $conn,
        'INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)'
    );
    $role = 'mahasiswa';
    mysqli_stmt_bind_param($userStmt, 'ssss', $username, $email, $passwordHash, $role);
    mysqli_stmt_execute($userStmt);
    $userId = mysqli_insert_id($conn);
    mysqli_stmt_close($userStmt);

    $studentStmt = mysqli_prepare(
        $conn,
        'INSERT INTO mahasiswa (nim, id_user, kode_jurusan, nama_mahasiswa) VALUES (?, ?, ?, ?)'
    );
    mysqli_stmt_bind_param($studentStmt, 'siss', $nim, $userId, $department, $name);
    mysqli_stmt_execute($studentStmt);
    mysqli_stmt_close($studentStmt);
    mysqli_commit($conn);
} catch (mysqli_sql_exception $exception) {
    mysqli_rollback($conn);
    if ((int) $exception->getCode() === 1062) {
        header('Location: register.php?pesan=sudah_terdaftar');
    } else {
        error_log($exception->getMessage());
        header('Location: register.php?pesan=gagal');
    }
    exit;
}

header('Location: ../index.php?pesan=register_sukses');
exit;
