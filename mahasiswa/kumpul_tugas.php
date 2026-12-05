<?php

session_start();
require_once __DIR__ . '/../config/auth_check.php';
require_role(['mahasiswa', 'siswa']);
require_once __DIR__ . '/../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}

verify_csrf_token();

$taskId = filter_input(INPUT_POST, 'id_tugas', FILTER_VALIDATE_INT);
$userId = (int) $_SESSION['id_user'];
$upload = $_FILES['file_jawaban'] ?? null;

if (!$taskId || $taskId < 1) {
    header('Location: dashboard.php?pesan=gagal');
    exit;
}

$studentStmt = mysqli_prepare($conn, 'SELECT nim FROM mahasiswa WHERE id_user = ? LIMIT 1');
mysqli_stmt_bind_param($studentStmt, 'i', $userId);
mysqli_stmt_execute($studentStmt);
$student = mysqli_fetch_assoc(mysqli_stmt_get_result($studentStmt));
mysqli_stmt_close($studentStmt);

if (!$student) {
    header('Location: ../index.php?pesan=profil_tidak_ditemukan');
    exit;
}

$nim = (string) $student['nim'];
$taskStmt = mysqli_prepare(
    $conn,
    'SELECT t.id_tugas, t.tenggat_waktu, p.id_kelas
     FROM tugas t
     INNER JOIN pertemuan p ON p.id_pertemuan = t.id_pertemuan
     INNER JOIN peserta_kelas pk ON pk.id_kelas = p.id_kelas
     WHERE t.id_tugas = ? AND pk.nim = ? AND t.tenggat_waktu >= NOW()'
);
mysqli_stmt_bind_param($taskStmt, 'is', $taskId, $nim);
mysqli_stmt_execute($taskStmt);
$task = mysqli_fetch_assoc(mysqli_stmt_get_result($taskStmt));
mysqli_stmt_close($taskStmt);

if (!$task) {
    header('Location: dashboard.php?pesan=gagal');
    exit;
}

if (!is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    header('Location: gabung_kelas.php?id_kelas=' . (int) $task['id_kelas'] . '&pesan=gagal');
    exit;
}

$extension = strtolower(pathinfo((string) $upload['name'], PATHINFO_EXTENSION));
if (!in_array($extension, ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'zip', 'jpg', 'jpeg', 'png'], true) || (int) $upload['size'] > 10 * 1024 * 1024) {
    header('Location: gabung_kelas.php?id_kelas=' . (int) $task['id_kelas'] . '&pesan=file_tidak_valid');
    exit;
}

$existingStmt = mysqli_prepare(
    $conn,
    'SELECT id_pengumpulan, file_jawaban, nilai FROM pengumpulan_tugas WHERE id_tugas = ? AND nim = ?'
);
mysqli_stmt_bind_param($existingStmt, 'is', $taskId, $nim);
mysqli_stmt_execute($existingStmt);
$existing = mysqli_fetch_assoc(mysqli_stmt_get_result($existingStmt));
mysqli_stmt_close($existingStmt);

if ($existing && $existing['nilai'] !== null) {
    header('Location: gabung_kelas.php?id_kelas=' . (int) $task['id_kelas'] . '&pesan=sudah_dinilai');
    exit;
}

$directory = __DIR__ . '/../uploads/jawaban';
if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
    throw new RuntimeException('Folder penyimpanan jawaban tidak dapat dibuat.');
}

$fileName = bin2hex(random_bytes(16)) . '.' . $extension;
$filePath = $directory . '/' . $fileName;
if (!move_uploaded_file((string) $upload['tmp_name'], $filePath)) {
    throw new RuntimeException('File jawaban gagal disimpan.');
}

try {
    if ($existing) {
        $updateStmt = mysqli_prepare(
            $conn,
            'UPDATE pengumpulan_tugas SET file_jawaban = ?, waktu_kumpul = NOW() WHERE id_pengumpulan = ?'
        );
        mysqli_stmt_bind_param($updateStmt, 'si', $fileName, $existing['id_pengumpulan']);
        mysqli_stmt_execute($updateStmt);
        mysqli_stmt_close($updateStmt);
    } else {
        $insertStmt = mysqli_prepare(
            $conn,
            'INSERT INTO pengumpulan_tugas (id_tugas, nim, file_jawaban) VALUES (?, ?, ?)'
        );
        mysqli_stmt_bind_param($insertStmt, 'iss', $taskId, $nim, $fileName);
        mysqli_stmt_execute($insertStmt);
        mysqli_stmt_close($insertStmt);
    }
} catch (Throwable $exception) {
    if (is_file($filePath) && !unlink($filePath)) {
        error_log('Failed to remove a student upload after its database save failed.');
    }
    error_log($exception->getMessage());
    header('Location: gabung_kelas.php?id_kelas=' . (int) $task['id_kelas'] . '&pesan=gagal');
    exit;
}

$cleanupFailed = false;
if ($existing) {
    $oldPath = $directory . '/' . basename((string) $existing['file_jawaban']);
    if (is_file($oldPath) && !unlink($oldPath)) {
        $cleanupFailed = true;
        error_log('Student submission updated but its previous file could not be removed.');
    }
}

$status = $cleanupFailed ? 'file_cleanup' : 'sukses';
header('Location: gabung_kelas.php?id_kelas=' . (int) $task['id_kelas'] . '&pesan=' . $status);
exit;