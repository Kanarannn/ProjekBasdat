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

$submissionId = filter_input(INPUT_POST, 'id_pengumpulan', FILTER_VALIDATE_INT);
$scoreInput = trim((string) ($_POST['nilai'] ?? ''));
$note = trim((string) ($_POST['catatan_dosen'] ?? ''));
$classId = filter_input(INPUT_POST, 'id_kelas', FILTER_VALIDATE_INT);
$userId = (int) $_SESSION['id_user'];

if (!$submissionId || !$classId || !is_numeric($scoreInput) || (float) $scoreInput < 0 || (float) $scoreInput > 100) {
    header('Location: kelas_detail.php?id_kelas=' . (int) $classId . '&pesan=gagal');
    exit;
}

$ownerStmt = mysqli_prepare(
    $conn,
    'SELECT pt.id_pengumpulan FROM pengumpulan_tugas pt
     INNER JOIN tugas t ON t.id_tugas = pt.id_tugas
     INNER JOIN pertemuan p ON p.id_pertemuan = t.id_pertemuan
     INNER JOIN kelas k ON k.id_kelas = p.id_kelas
     INNER JOIN dosen d ON d.id_dosen = k.id_dosen
     WHERE pt.id_pengumpulan = ? AND k.id_kelas = ? AND d.id_user = ?'
);
mysqli_stmt_bind_param($ownerStmt, 'iii', $submissionId, $classId, $userId);
mysqli_stmt_execute($ownerStmt);
$ownsSubmission = mysqli_fetch_assoc(mysqli_stmt_get_result($ownerStmt));
mysqli_stmt_close($ownerStmt);
if (!$ownsSubmission) {
    http_response_code(403);
    exit('Pengumpulan tugas tidak ditemukan atau Anda tidak memiliki akses.');
}

$stmt = mysqli_prepare(
    $conn,
    'UPDATE pengumpulan_tugas pt
     INNER JOIN tugas t ON t.id_tugas = pt.id_tugas
     INNER JOIN pertemuan p ON p.id_pertemuan = t.id_pertemuan
     INNER JOIN kelas k ON k.id_kelas = p.id_kelas
     INNER JOIN dosen d ON d.id_dosen = k.id_dosen
     SET pt.nilai = ?, pt.catatan_dosen = ?
     WHERE pt.id_pengumpulan = ? AND k.id_kelas = ? AND d.id_user = ?'
);
$score = (float) $scoreInput;
mysqli_stmt_bind_param($stmt, 'dsiii', $score, $note, $submissionId, $classId, $userId);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

header('Location: kelas_detail.php?id_kelas=' . $classId . '&pesan=sukses');
exit;