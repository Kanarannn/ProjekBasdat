<?php

session_start();
require_once __DIR__ . '/../config/auth_check.php';
require_role(['dosen', 'guru']);
require_once __DIR__ . '/../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}

verify_csrf_token();

$classId = filter_input(INPUT_POST, 'id_kelas', FILTER_VALIDATE_INT);
$meetingId = filter_input(INPUT_POST, 'id_pertemuan', FILTER_VALIDATE_INT);
$statuses = $_POST['status'] ?? [];
$userId = (int) $_SESSION['id_user'];
$allowedStatuses = ['Hadir', 'Izin', 'Sakit', 'Alpha'];

if (!$classId || !$meetingId || !is_array($statuses)) {
    header('Location: ../dosen/dashboard.php?pesan=gagal');
    exit;
}

$ownerStmt = mysqli_prepare(
    $conn,
    'SELECT p.id_pertemuan FROM pertemuan p
     INNER JOIN kelas k ON k.id_kelas = p.id_kelas
     INNER JOIN dosen d ON d.id_dosen = k.id_dosen
     WHERE p.id_pertemuan = ? AND k.id_kelas = ? AND d.id_user = ?'
);
mysqli_stmt_bind_param($ownerStmt, 'iii', $meetingId, $classId, $userId);
mysqli_stmt_execute($ownerStmt);
$meeting = mysqli_fetch_assoc(mysqli_stmt_get_result($ownerStmt));
mysqli_stmt_close($ownerStmt);

if (!$meeting) {
    http_response_code(403);
    exit('Pertemuan tidak ditemukan atau Anda tidak memiliki akses.');
}

mysqli_begin_transaction($conn);
try {
    $upsert = mysqli_prepare(
        $conn,
        'INSERT INTO presensi (id_pertemuan, nim, status_kehadiran) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE status_kehadiran = VALUES(status_kehadiran)'
    );
    foreach ($statuses as $nim => $status) {
        $nim = (string) $nim;
        if ($nim === '' || !is_string($status) || !in_array($status, $allowedStatuses, true)) {
            throw new InvalidArgumentException('Status presensi tidak valid.');
        }
        $participantStmt = mysqli_prepare(
            $conn,
            'SELECT pk.nim FROM peserta_kelas pk
             INNER JOIN pertemuan p ON p.id_kelas = pk.id_kelas
             WHERE pk.nim = ? AND p.id_pertemuan = ?'
        );
        mysqli_stmt_bind_param($participantStmt, 'si', $nim, $meetingId);
        mysqli_stmt_execute($participantStmt);
        $participant = mysqli_fetch_assoc(mysqli_stmt_get_result($participantStmt));
        mysqli_stmt_close($participantStmt);
        if (!$participant) {
            throw new InvalidArgumentException('Mahasiswa bukan peserta kelas ini.');
        }
        mysqli_stmt_bind_param($upsert, 'iss', $meetingId, $nim, $status);
        mysqli_stmt_execute($upsert);
    }
    mysqli_stmt_close($upsert);
    mysqli_commit($conn);
    $status = 'sukses';
} catch (Throwable $exception) {
    mysqli_rollback($conn);
    error_log($exception->getMessage());
    $status = 'gagal';
}

header('Location: ../dosen/kelas_detail.php?id_kelas=' . $classId . '&pesan=' . $status);
exit;