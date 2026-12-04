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

$action = (string) ($_POST['action'] ?? '');
$classId = filter_input(INPUT_POST, 'id_kelas', FILTER_VALIDATE_INT);
$userId = (int) $_SESSION['id_user'];

if (!$classId || $classId < 1) {
    header('Location: dashboard.php?pesan=data_tidak_valid');
    exit;
}

$teacherStmt = mysqli_prepare($conn, 'SELECT id_dosen FROM dosen WHERE id_user = ? LIMIT 1');
mysqli_stmt_bind_param($teacherStmt, 'i', $userId);
mysqli_stmt_execute($teacherStmt);
$teacher = mysqli_fetch_assoc(mysqli_stmt_get_result($teacherStmt));
mysqli_stmt_close($teacherStmt);

if (!$teacher) {
    header('Location: dashboard.php?pesan=profil_tidak_ditemukan');
    exit;
}

$teacherId = (string) $teacher['id_dosen'];
$classStmt = mysqli_prepare($conn, 'SELECT id_kelas FROM kelas WHERE id_kelas = ? AND id_dosen = ? LIMIT 1');
mysqli_stmt_bind_param($classStmt, 'is', $classId, $teacherId);
mysqli_stmt_execute($classStmt);
$ownsClass = mysqli_fetch_assoc(mysqli_stmt_get_result($classStmt));
mysqli_stmt_close($classStmt);

if (!$ownsClass) {
    http_response_code(403);
    exit('Anda tidak memiliki akses ke kelas ini.');
}

$redirect = 'kelas_detail.php?id_kelas=' . $classId;
$status = 'sukses';
$cleanupPaths = [];
$cleanupDirectory = '';
$pendingUploadPath = null;

function remove_uploaded_files(array $paths, string $directory): bool
{
    $success = true;
    foreach (array_unique($paths) as $path) {
        $parts = explode('/', (string) $path, 2);
        if (count($parts) !== 2 || !in_array($parts[0], ['materi', 'jawaban'], true)) {
            $success = false;
            continue;
        }
        $file = $directory . '/' . $parts[0] . '/' . basename($parts[1]);
        if (is_file($file) && !unlink($file)) {
            $success = false;
        }
    }

    return $success;
}

try {
    if ($action === 'save_silabus') {
        $description = trim((string) ($_POST['deskripsi_mk'] ?? ''));
        $outcomes = trim((string) ($_POST['capaian_pembelajaran'] ?? ''));
        $stmt = mysqli_prepare(
            $conn,
            'INSERT INTO silabus (id_kelas, deskripsi_mk, capaian_pembelajaran)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE deskripsi_mk = VALUES(deskripsi_mk), capaian_pembelajaran = VALUES(capaian_pembelajaran)'
        );
        mysqli_stmt_bind_param($stmt, 'iss', $classId, $description, $outcomes);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    } elseif ($action === 'add_meeting') {
        $number = filter_input(INPUT_POST, 'pertemuan_ke', FILTER_VALIDATE_INT);
        $topic = trim((string) ($_POST['topik_bahasan'] ?? ''));
        $date = trim((string) ($_POST['tanggal_pertemuan'] ?? ''));
        $parsedDate = DateTime::createFromFormat('!Y-m-d', $date);
        if (!$number || $number < 1 || $topic === '' || mb_strlen($topic) > 150 || !$parsedDate || $parsedDate->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException('Lengkapi nomor, topik, dan tanggal pertemuan dengan benar.');
        }
        $stmt = mysqli_prepare(
            $conn,
            'INSERT INTO pertemuan (id_kelas, pertemuan_ke, topik_bahasan, tanggal_pertemuan) VALUES (?, ?, ?, ?)'
        );
        mysqli_stmt_bind_param($stmt, 'iiss', $classId, $number, $topic, $date);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    } elseif ($action === 'delete_meeting') {
        $meetingId = filter_input(INPUT_POST, 'id_pertemuan', FILTER_VALIDATE_INT);
        $filesStmt = mysqli_prepare(
            $conn,
            'SELECT m.file_materi, pt.file_jawaban
             FROM pertemuan p
             INNER JOIN kelas k ON k.id_kelas = p.id_kelas
             LEFT JOIN materi m ON m.id_pertemuan = p.id_pertemuan
             LEFT JOIN tugas t ON t.id_pertemuan = p.id_pertemuan
             LEFT JOIN pengumpulan_tugas pt ON pt.id_tugas = t.id_tugas
             WHERE p.id_pertemuan = ? AND k.id_dosen = ? AND k.id_kelas = ?'
        );
        mysqli_stmt_bind_param($filesStmt, 'isi', $meetingId, $teacherId, $classId);
        mysqli_stmt_execute($filesStmt);
        $filesResult = mysqli_stmt_get_result($filesStmt);
        while ($files = mysqli_fetch_assoc($filesResult)) {
            foreach (['file_materi', 'file_jawaban'] as $field) {
                if ($files[$field] !== null) {
                    $folder = $field === 'file_materi' ? 'materi' : 'jawaban';
                    $cleanupPaths[] = $folder . '/' . basename($files[$field]);
                }
            }
        }
        mysqli_stmt_close($filesStmt);
        $stmt = mysqli_prepare(
            $conn,
            'DELETE p FROM pertemuan p
             INNER JOIN kelas k ON k.id_kelas = p.id_kelas
             WHERE p.id_pertemuan = ? AND k.id_dosen = ? AND k.id_kelas = ?'
        );
        mysqli_stmt_bind_param($stmt, 'isi', $meetingId, $teacherId, $classId);
        mysqli_stmt_execute($stmt);
        $deleted = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);
        if ($deleted !== 1) {
            throw new RuntimeException('Pertemuan tidak ditemukan atau sudah dihapus.');
        }
        $cleanupDirectory = __DIR__ . '/../uploads';
    } elseif ($action === 'update_meeting') {
        $meetingId = filter_input(INPUT_POST, 'id_pertemuan', FILTER_VALIDATE_INT);
        $number = filter_input(INPUT_POST, 'pertemuan_ke', FILTER_VALIDATE_INT);
        $topic = trim((string) ($_POST['topik_bahasan'] ?? ''));
        $date = trim((string) ($_POST['tanggal_pertemuan'] ?? ''));
        $parsedDate = DateTime::createFromFormat('!Y-m-d', $date);
        if (!$meetingId || !$number || $number < 1 || $topic === '' || mb_strlen($topic) > 150 || !$parsedDate || $parsedDate->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException('Lengkapi nomor, topik, dan tanggal pertemuan dengan benar.');
        }
        $existsStmt = mysqli_prepare($conn, 'SELECT id_pertemuan FROM pertemuan WHERE id_pertemuan = ? AND id_kelas = ?');
        mysqli_stmt_bind_param($existsStmt, 'ii', $meetingId, $classId);
        mysqli_stmt_execute($existsStmt);
        $meetingExists = mysqli_fetch_assoc(mysqli_stmt_get_result($existsStmt));
        mysqli_stmt_close($existsStmt);
        if (!$meetingExists) {
            throw new RuntimeException('Pertemuan tidak ditemukan.');
        }
        $stmt = mysqli_prepare(
            $conn,
            'UPDATE pertemuan p
             INNER JOIN kelas k ON k.id_kelas = p.id_kelas
             SET p.pertemuan_ke = ?, p.topik_bahasan = ?, p.tanggal_pertemuan = ?
             WHERE p.id_pertemuan = ? AND k.id_dosen = ? AND k.id_kelas = ?'
        );
        mysqli_stmt_bind_param($stmt, 'issisi', $number, $topic, $date, $meetingId, $teacherId, $classId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    } elseif ($action === 'add_material') {
        $meetingId = filter_input(INPUT_POST, 'id_pertemuan', FILTER_VALIDATE_INT);
        $title = trim((string) ($_POST['judul_materi'] ?? ''));
        $upload = $_FILES['file_materi'] ?? null;
        if (!$meetingId || $title === '' || mb_strlen($title) > 150 || !is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Pilih pertemuan, isi judul, dan unggah file materi.');
        }
        $meetingStmt = mysqli_prepare(
            $conn,
            'SELECT p.id_pertemuan FROM pertemuan p
             INNER JOIN kelas k ON k.id_kelas = p.id_kelas
             WHERE p.id_pertemuan = ? AND k.id_dosen = ? AND k.id_kelas = ?'
        );
        mysqli_stmt_bind_param($meetingStmt, 'isi', $meetingId, $teacherId, $classId);
        mysqli_stmt_execute($meetingStmt);
        $meeting = mysqli_fetch_assoc(mysqli_stmt_get_result($meetingStmt));
        mysqli_stmt_close($meetingStmt);
        if (!$meeting) {
            throw new RuntimeException('Pertemuan tidak ditemukan.');
        }
        $extension = strtolower(pathinfo((string) $upload['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'zip'], true) || (int) $upload['size'] > 10 * 1024 * 1024) {
            throw new InvalidArgumentException('File materi harus bertipe PDF, Office, atau ZIP dan berukuran maksimal 10 MB.');
        }
        $directory = __DIR__ . '/../uploads/materi';
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Folder penyimpanan materi tidak dapat dibuat.');
        }
        $fileName = bin2hex(random_bytes(16)) . '.' . $extension;
        $pendingUploadPath = $directory . '/' . $fileName;
        if (!move_uploaded_file((string) $upload['tmp_name'], $pendingUploadPath)) {
            throw new RuntimeException('File materi gagal disimpan.');
        }
        $stmt = mysqli_prepare(
            $conn,
            'INSERT INTO materi (id_pertemuan, judul_materi, file_materi) VALUES (?, ?, ?)'
        );
        mysqli_stmt_bind_param($stmt, 'iss', $meetingId, $title, $fileName);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $pendingUploadPath = null;
    } elseif ($action === 'delete_material') {
        $materialId = filter_input(INPUT_POST, 'id_materi', FILTER_VALIDATE_INT);
        $stmt = mysqli_prepare(
            $conn,
            'SELECT m.file_materi FROM materi m
             INNER JOIN pertemuan p ON p.id_pertemuan = m.id_pertemuan
             INNER JOIN kelas k ON k.id_kelas = p.id_kelas
             WHERE m.id_materi = ? AND k.id_dosen = ? AND k.id_kelas = ?'
        );
        mysqli_stmt_bind_param($stmt, 'isi', $materialId, $teacherId, $classId);
        mysqli_stmt_execute($stmt);
        $material = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        if (!$material) {
            throw new RuntimeException('Materi tidak ditemukan.');
        }
        $deleteStmt = mysqli_prepare($conn, 'DELETE FROM materi WHERE id_materi = ?');
        mysqli_stmt_bind_param($deleteStmt, 'i', $materialId);
        mysqli_stmt_execute($deleteStmt);
        mysqli_stmt_close($deleteStmt);
        $storedName = basename((string) $material['file_materi']);
        $storedPath = __DIR__ . '/../uploads/materi/' . $storedName;
        if (is_file($storedPath) && !unlink($storedPath)) {
            error_log('Material row deleted but the uploaded file could not be removed.');
            $status = 'file_cleanup';
        }
    } elseif ($action === 'update_material') {
        $materialId = filter_input(INPUT_POST, 'id_materi', FILTER_VALIDATE_INT);
        $title = trim((string) ($_POST['judul_materi'] ?? ''));
        if (!$materialId || $title === '' || mb_strlen($title) > 150) {
            throw new InvalidArgumentException('Judul materi wajib diisi.');
        }
        $existsStmt = mysqli_prepare(
            $conn,
            'SELECT m.id_materi FROM materi m
             INNER JOIN pertemuan p ON p.id_pertemuan = m.id_pertemuan
             WHERE m.id_materi = ? AND p.id_kelas = ?'
        );
        mysqli_stmt_bind_param($existsStmt, 'ii', $materialId, $classId);
        mysqli_stmt_execute($existsStmt);
        $materialExists = mysqli_fetch_assoc(mysqli_stmt_get_result($existsStmt));
        mysqli_stmt_close($existsStmt);
        if (!$materialExists) {
            throw new RuntimeException('Materi tidak ditemukan.');
        }
        $stmt = mysqli_prepare(
            $conn,
            'UPDATE materi m
             INNER JOIN pertemuan p ON p.id_pertemuan = m.id_pertemuan
             INNER JOIN kelas k ON k.id_kelas = p.id_kelas
             SET m.judul_materi = ?
             WHERE m.id_materi = ? AND k.id_dosen = ? AND k.id_kelas = ?'
        );
        mysqli_stmt_bind_param($stmt, 'sisi', $title, $materialId, $teacherId, $classId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    } elseif ($action === 'add_task') {
        $meetingId = filter_input(INPUT_POST, 'id_pertemuan', FILTER_VALIDATE_INT);
        $title = trim((string) ($_POST['judul_tugas'] ?? ''));
        $instructions = trim((string) ($_POST['instruksi'] ?? ''));
        $deadlineInput = trim((string) ($_POST['tenggat_waktu'] ?? ''));
        $deadline = DateTime::createFromFormat('!Y-m-d\TH:i', $deadlineInput);
        if (!$meetingId || $title === '' || mb_strlen($title) > 150 || !$deadline) {
            throw new InvalidArgumentException('Lengkapi pertemuan, judul, dan tenggat tugas.');
        }
        $meetingStmt = mysqli_prepare(
            $conn,
            'SELECT p.id_pertemuan FROM pertemuan p
             INNER JOIN kelas k ON k.id_kelas = p.id_kelas
             WHERE p.id_pertemuan = ? AND k.id_dosen = ? AND k.id_kelas = ?'
        );
        mysqli_stmt_bind_param($meetingStmt, 'isi', $meetingId, $teacherId, $classId);
        mysqli_stmt_execute($meetingStmt);
        $meeting = mysqli_fetch_assoc(mysqli_stmt_get_result($meetingStmt));
        mysqli_stmt_close($meetingStmt);
        if (!$meeting) {
            throw new RuntimeException('Pertemuan tidak ditemukan.');
        }
        $deadlineValue = $deadline->format('Y-m-d H:i:s');
        $stmt = mysqli_prepare(
            $conn,
            'INSERT INTO tugas (id_pertemuan, judul_tugas, instruksi, tenggat_waktu) VALUES (?, ?, ?, ?)'
        );
        mysqli_stmt_bind_param($stmt, 'isss', $meetingId, $title, $instructions, $deadlineValue);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    } elseif ($action === 'delete_task') {
        $taskId = filter_input(INPUT_POST, 'id_tugas', FILTER_VALIDATE_INT);
        $filesStmt = mysqli_prepare(
            $conn,
            'SELECT pt.file_jawaban
             FROM pengumpulan_tugas pt
             INNER JOIN tugas t ON t.id_tugas = pt.id_tugas
             INNER JOIN pertemuan p ON p.id_pertemuan = t.id_pertemuan
             INNER JOIN kelas k ON k.id_kelas = p.id_kelas
             WHERE t.id_tugas = ? AND k.id_dosen = ? AND k.id_kelas = ?'
        );
        mysqli_stmt_bind_param($filesStmt, 'isi', $taskId, $teacherId, $classId);
        mysqli_stmt_execute($filesStmt);
        $filesResult = mysqli_stmt_get_result($filesStmt);
        while ($file = mysqli_fetch_assoc($filesResult)) {
            $cleanupPaths[] = 'jawaban/' . basename($file['file_jawaban']);
        }
        mysqli_stmt_close($filesStmt);
        $stmt = mysqli_prepare(
            $conn,
            'DELETE t FROM tugas t
             INNER JOIN pertemuan p ON p.id_pertemuan = t.id_pertemuan
             INNER JOIN kelas k ON k.id_kelas = p.id_kelas
             WHERE t.id_tugas = ? AND k.id_dosen = ? AND k.id_kelas = ?'
        );
        mysqli_stmt_bind_param($stmt, 'isi', $taskId, $teacherId, $classId);
        mysqli_stmt_execute($stmt);
        $deleted = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);
        if ($deleted !== 1) {
            throw new RuntimeException('Tugas tidak ditemukan atau sudah dihapus.');
        }
        $cleanupDirectory = __DIR__ . '/../uploads';
    } elseif ($action === 'update_task') {
        $taskId = filter_input(INPUT_POST, 'id_tugas', FILTER_VALIDATE_INT);
        $title = trim((string) ($_POST['judul_tugas'] ?? ''));
        $instructions = trim((string) ($_POST['instruksi'] ?? ''));
        $deadlineInput = trim((string) ($_POST['tenggat_waktu'] ?? ''));
        $deadline = DateTime::createFromFormat('!Y-m-d\TH:i', $deadlineInput);
        if (!$taskId || $title === '' || mb_strlen($title) > 150 || !$deadline) {
            throw new InvalidArgumentException('Lengkapi judul dan tenggat tugas.');
        }
        $existsStmt = mysqli_prepare(
            $conn,
            'SELECT t.id_tugas FROM tugas t
             INNER JOIN pertemuan p ON p.id_pertemuan = t.id_pertemuan
             WHERE t.id_tugas = ? AND p.id_kelas = ?'
        );
        mysqli_stmt_bind_param($existsStmt, 'ii', $taskId, $classId);
        mysqli_stmt_execute($existsStmt);
        $taskExists = mysqli_fetch_assoc(mysqli_stmt_get_result($existsStmt));
        mysqli_stmt_close($existsStmt);
        if (!$taskExists) {
            throw new RuntimeException('Tugas tidak ditemukan.');
        }
        $deadlineValue = $deadline->format('Y-m-d H:i:s');
        $stmt = mysqli_prepare(
            $conn,
            'UPDATE tugas t
             INNER JOIN pertemuan p ON p.id_pertemuan = t.id_pertemuan
             INNER JOIN kelas k ON k.id_kelas = p.id_kelas
             SET t.judul_tugas = ?, t.instruksi = ?, t.tenggat_waktu = ?
             WHERE t.id_tugas = ? AND k.id_dosen = ? AND k.id_kelas = ?'
        );
        mysqli_stmt_bind_param($stmt, 'sssisi', $title, $instructions, $deadlineValue, $taskId, $teacherId, $classId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    } else {
        throw new InvalidArgumentException('Aksi tidak dikenali.');
    }
    if ($cleanupDirectory !== '' && !remove_uploaded_files($cleanupPaths, $cleanupDirectory)) {
        $status = 'file_cleanup';
        error_log('Database records deleted but one or more uploaded files could not be removed.');
    }
} catch (Throwable $exception) {
    if ($pendingUploadPath !== null && is_file($pendingUploadPath) && !unlink($pendingUploadPath)) {
        error_log('Failed to remove an unlinked material upload after its database insert failed.');
    }
    error_log($exception->getMessage());
    $status = 'gagal';
}

header('Location: ' . $redirect . '&pesan=' . $status);
exit;