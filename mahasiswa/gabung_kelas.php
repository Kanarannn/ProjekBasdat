<?php

session_start();
require_once __DIR__ . '/../config/auth_check.php';
require_role(['mahasiswa', 'siswa']);
require_once __DIR__ . '/../config/koneksi.php';

$userId = (int) $_SESSION['id_user'];
$studentStmt = mysqli_prepare($conn, 'SELECT nim, nama_mahasiswa FROM mahasiswa WHERE id_user = ? LIMIT 1');
mysqli_stmt_bind_param($studentStmt, 'i', $userId);
mysqli_stmt_execute($studentStmt);
$student = mysqli_fetch_assoc(mysqli_stmt_get_result($studentStmt));
mysqli_stmt_close($studentStmt);

if (!$student) {
    http_response_code(404);
    exit('Profil mahasiswa belum tersedia.');
}

$nim = (string) $student['nim'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token();
    $action = (string) ($_POST['action'] ?? '');
    $requestedClassId = filter_input(INPUT_POST, 'id_kelas', FILTER_VALIDATE_INT);
    if ($action !== 'join' || !$requestedClassId || $requestedClassId < 1) {
        header('Location: dashboard.php?pesan=gagal');
        exit;
    }

    $existsStmt = mysqli_prepare($conn, 'SELECT id_kelas FROM kelas WHERE id_kelas = ?');
    mysqli_stmt_bind_param($existsStmt, 'i', $requestedClassId);
    mysqli_stmt_execute($existsStmt);
    $exists = mysqli_fetch_assoc(mysqli_stmt_get_result($existsStmt));
    mysqli_stmt_close($existsStmt);
    if (!$exists) {
        header('Location: dashboard.php?pesan=gagal');
        exit;
    }

    try {
        $joinStmt = mysqli_prepare(
            $conn,
            'INSERT INTO peserta_kelas (nim, id_kelas, tanggal_gabung) VALUES (?, ?, CURDATE())'
        );
        mysqli_stmt_bind_param($joinStmt, 'si', $nim, $requestedClassId);
        mysqli_stmt_execute($joinStmt);
        mysqli_stmt_close($joinStmt);
        header('Location: dashboard.php?pesan=sukses');
    } catch (mysqli_sql_exception $exception) {
        if ((int) $exception->getCode() === 1062) {
            header('Location: dashboard.php?pesan=sudah_terdaftar');
        } else {
            error_log('Student class enrollment failed: ' . $exception->getMessage());
            header('Location: dashboard.php?pesan=gagal');
        }
    }
    exit;
}

$classId = filter_input(INPUT_GET, 'id_kelas', FILTER_VALIDATE_INT);
if (!$classId || $classId < 1) {
    header('Location: dashboard.php');
    exit;
}

$classStmt = mysqli_prepare(
    $conn,
    'SELECT k.id_kelas, k.nama_kelas, mk.kode_matkul, mk.nama_matkul, mk.sks, d.nama_dosen
     FROM kelas k
     INNER JOIN mata_kuliah mk ON mk.kode_matkul = k.kode_matkul
     INNER JOIN dosen d ON d.id_dosen = k.id_dosen
     WHERE k.id_kelas = ? LIMIT 1'
);
mysqli_stmt_bind_param($classStmt, 'i', $classId);
mysqli_stmt_execute($classStmt);
$class = mysqli_fetch_assoc(mysqli_stmt_get_result($classStmt));
mysqli_stmt_close($classStmt);

if (!$class) {
    http_response_code(404);
    exit('Kelas tidak ditemukan.');
}

$membershipStmt = mysqli_prepare(
    $conn,
    'SELECT id_peserta FROM peserta_kelas WHERE nim = ? AND id_kelas = ?'
);
mysqli_stmt_bind_param($membershipStmt, 'si', $nim, $classId);
mysqli_stmt_execute($membershipStmt);
$membership = mysqli_fetch_assoc(mysqli_stmt_get_result($membershipStmt));
mysqli_stmt_close($membershipStmt);

$silabus = null;
$meetings = [];
$materialsByMeeting = [];
$tasksByMeeting = [];
$attendanceByMeeting = [];
$dataError = false;

try {
    $silabusStmt = mysqli_prepare(
        $conn,
        'SELECT deskripsi_mk, capaian_pembelajaran, file_rps FROM silabus WHERE id_kelas = ?'
    );
    mysqli_stmt_bind_param($silabusStmt, 'i', $classId);
    mysqli_stmt_execute($silabusStmt);
    $silabus = mysqli_fetch_assoc(mysqli_stmt_get_result($silabusStmt));
    mysqli_stmt_close($silabusStmt);

    $meetingsStmt = mysqli_prepare(
        $conn,
        'SELECT id_pertemuan, pertemuan_ke, topik_bahasan, tanggal_pertemuan
         FROM pertemuan WHERE id_kelas = ? ORDER BY pertemuan_ke'
    );
    mysqli_stmt_bind_param($meetingsStmt, 'i', $classId);
    mysqli_stmt_execute($meetingsStmt);
    $meetingsResult = mysqli_stmt_get_result($meetingsStmt);
    while ($meeting = mysqli_fetch_assoc($meetingsResult)) {
        $meetings[] = $meeting;
    }
    mysqli_stmt_close($meetingsStmt);

    if ($membership) {
        $materialsStmt = mysqli_prepare(
            $conn,
            'SELECT m.id_pertemuan, m.id_materi, m.judul_materi, m.file_materi
             FROM materi m
             INNER JOIN pertemuan p ON p.id_pertemuan = m.id_pertemuan
             WHERE p.id_kelas = ?
             ORDER BY p.pertemuan_ke, m.id_materi'
        );
        mysqli_stmt_bind_param($materialsStmt, 'i', $classId);
        mysqli_stmt_execute($materialsStmt);
        $materialsResult = mysqli_stmt_get_result($materialsStmt);
        while ($row = mysqli_fetch_assoc($materialsResult)) {
            $materialsByMeeting[(int) $row['id_pertemuan']][] = $row;
        }
        mysqli_stmt_close($materialsStmt);

        $tasksStmt = mysqli_prepare(
            $conn,
            'SELECT p.id_pertemuan, t.id_tugas, t.judul_tugas, t.instruksi, t.tenggat_waktu,
                    pt.file_jawaban, pt.nilai, pt.catatan_dosen
             FROM tugas t
             INNER JOIN pertemuan p ON p.id_pertemuan = t.id_pertemuan
             LEFT JOIN pengumpulan_tugas pt ON pt.id_tugas = t.id_tugas AND pt.nim = ?
             WHERE p.id_kelas = ?
             ORDER BY p.pertemuan_ke, t.id_tugas'
        );
        mysqli_stmt_bind_param($tasksStmt, 'si', $nim, $classId);
        mysqli_stmt_execute($tasksStmt);
        $tasksResult = mysqli_stmt_get_result($tasksStmt);
        while ($row = mysqli_fetch_assoc($tasksResult)) {
            $tasksByMeeting[(int) $row['id_pertemuan']][] = $row;
        }
        mysqli_stmt_close($tasksStmt);

        $attendanceStmt = mysqli_prepare(
            $conn,
            'SELECT pr.id_pertemuan, pr.status_kehadiran
             FROM presensi pr
             INNER JOIN pertemuan p ON p.id_pertemuan = pr.id_pertemuan
             WHERE pr.nim = ? AND p.id_kelas = ?'
        );
        mysqli_stmt_bind_param($attendanceStmt, 'si', $nim, $classId);
        mysqli_stmt_execute($attendanceStmt);
        $attendanceResult = mysqli_stmt_get_result($attendanceStmt);
        while ($row = mysqli_fetch_assoc($attendanceResult)) {
            $attendanceByMeeting[(int) $row['id_pertemuan']] = $row['status_kehadiran'];
        }
        mysqli_stmt_close($attendanceStmt);
    }
} catch (mysqli_sql_exception $exception) {
    error_log('Student class detail query failed: ' . $exception->getMessage());
    http_response_code(500);
    $dataError = true;
}

$messages = [
    'sukses' => 'Perubahan berhasil disimpan.',
    'gagal' => 'Permintaan gagal. Pastikan Anda masih terdaftar dan file valid.',
    'file_tidak_valid' => 'File harus PDF, Office, ZIP, atau gambar, maksimal 10 MB.',
    'sudah_dinilai' => 'Tugas sudah dinilai dan tidak dapat dikirim ulang.',
    'file_cleanup' => 'Pengumpulan tersimpan, tetapi file sebelumnya gagal dibersihkan. Hubungi administrator.',
];
$message = $messages[$_GET['pesan'] ?? ''] ?? '';
$token = csrf_token();
$logoutToken = $_SESSION['logout_token'] ?? bin2hex(random_bytes(32));
$_SESSION['logout_token'] = $logoutToken;

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function local_upload_available(string $directory, string $fileName): bool
{
    $allowedDirectories = ['rps', 'materi', 'jawaban'];
    if (!in_array($directory, $allowedDirectories, true) || $fileName === '') {
        return false;
    }

    return is_file(__DIR__ . '/../uploads/' . $directory . '/' . basename($fileName));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($class['nama_matkul']) ?> | EduSpace</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>
    <a class="skip-link" href="#main-content">Lewati ke konten</a>
    <div class="student-shell">
        <aside class="student-sidebar">
            <a class="student-brand" href="dashboard.php">EduSpace</a>
            <nav class="student-navigation" aria-label="Navigasi mahasiswa">
                <a class="navigation-link is-active" href="dashboard.php" aria-current="location">
                    <img src="../assets/images/student/book.svg" alt="" width="26" height="23">
                    <span>Daftar Kelas</span>
                </a>
            </nav>
            <div class="student-profile">
                <img class="profile-divider" src="../assets/images/student/sidebar-divider.svg" alt="" width="201" height="1">
                <span class="profile-label">PORTAL MAHASISWA</span>
                <strong class="profile-name"><?= h($student['nama_mahasiswa']) ?></strong>
                <span class="profile-role">NIM <?= h($nim) ?></span>
            </div>
            <form class="logout-form" action="../auth/logout.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= h($logoutToken) ?>">
                <button class="logout-button" type="submit">Keluar</button>
            </form>
        </aside>

        <main class="student-main" id="main-content">
            <div class="student-topbar"></div>
            <div class="student-content">
                <nav class="breadcrumb" aria-label="Lokasi halaman">
                    <img src="../assets/images/student/back.svg" alt="" width="31" height="24">
                    <a href="dashboard.php">Kembali ke Daftar Kelas</a>
                    <span aria-hidden="true">/</span>
                    <span aria-current="page"><?= h($class['kode_matkul']) ?> · <?= h($class['nama_matkul']) ?></span>
                </nav>

                <header class="course-banner">
                    <span class="course-code"><?= h($class['kode_matkul']) ?></span>
                    <h1><?= h($class['nama_kelas']) ?> · <?= h($class['nama_matkul']) ?></h1>
                    <p class="course-instructor"><?= (int) $class['sks'] ?> SKS · Dosen pengampu: <?= h($class['nama_dosen']) ?></p>
                </header>

                <p id="loading-status" class="notice notice-info" role="status" aria-live="polite" hidden></p>
                <?php if ($message !== ''): ?>
                    <p class="notice notice-info" role="status"><?= h($message) ?></p>
                <?php endif; ?>
                <?php if ($dataError): ?>
                    <p class="notice notice-error" role="alert">Informasi kelas gagal dimuat. Muat ulang halaman, lalu hubungi dosen jika masalah berlanjut.</p>
                <?php endif; ?>

                <?php if (!$membership): ?>
                    <section class="join-panel" aria-labelledby="join-title">
                        <h2 id="join-title">Gabung kelas</h2>
                        <p>Anda belum terdaftar sebagai peserta kelas ini. Gabung untuk melihat silabus, materi, tugas, dan presensi.</p>
                        <form action="gabung_kelas.php" method="post" data-loading="true">
                            <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                            <input type="hidden" name="action" value="join">
                            <input type="hidden" name="id_kelas" value="<?= (int) $classId ?>">
                            <button class="primary-button" type="submit">Gabung kelas</button>
                        </form>
                    </section>
                <?php elseif (!$dataError): ?>
                    <section class="course-section" aria-labelledby="syllabus-title">
                        <h2 class="section-label" id="syllabus-title">Deskripsi mata pelajaran &amp; silabus</h2>
                        <img class="rps-divider" src="../assets/images/student/rps-divider.svg" alt="" width="969" height="1">
                        <?php if (!$silabus): ?>
                            <p class="empty-state">Dosen belum mengisi silabus untuk kelas ini.</p>
                        <?php else: ?>
                            <?php if (!empty($silabus['deskripsi_mk'])): ?>
                                <p class="syllabus-copy"><?= nl2br(h((string) $silabus['deskripsi_mk'])) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($silabus['capaian_pembelajaran'])): ?>
                                <p class="syllabus-outcome"><strong>Capaian pembelajaran:</strong><br><?= nl2br(h((string) $silabus['capaian_pembelajaran'])) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($silabus['file_rps']) && local_upload_available('rps', (string) $silabus['file_rps'])): ?>
                                <div class="syllabus-action-row">
                                    <a class="primary-link" href="../uploads/rps/<?= rawurlencode(basename($silabus['file_rps'])) ?>">
                                        <img src="../assets/images/student/document.svg" alt="" width="12" height="15">
                                        <span>RPS / Silabus</span>
                                    </a>
                                </div>
                            <?php elseif (!empty($silabus['file_rps'])): ?>
                                <p class="task-status task-status-error">File RPS tidak tersedia di server. Hubungi dosen pengampu.</p>
                            <?php endif; ?>
                        <?php endif; ?>
                    </section>

                    <section class="meeting-section" aria-labelledby="meetings-title">
                        <div class="section-heading">
                            <h2 id="meetings-title">Daftar pertemuan</h2>
                        </div>
                        <?php if ($meetings === []): ?>
                            <p class="empty-state">Belum ada pertemuan untuk kelas ini. Pertemuan yang dibuat dosen akan muncul di sini.</p>
                        <?php else: ?>
                            <div class="meeting-list">
                                <?php foreach ($meetings as $meeting): ?>
                                    <?php $meetingId = (int) $meeting['id_pertemuan']; ?>
                                    <details class="meeting-disclosure">
                                        <summary class="meeting-summary">
                                            <span class="meeting-tag">
                                                <img src="../assets/images/student/meeting-eye.svg" alt="" width="20" height="14">
                                                <span>Pertemuan <?= (int) $meeting['pertemuan_ke'] ?></span>
                                            </span>
                                            <h3><?= h($meeting['topik_bahasan']) ?></h3>
                                            <img class="meeting-toggle" src="../assets/images/student/meeting-toggle.svg" alt="" width="25" height="25">
                                        </summary>
                                        <div class="meeting-content">
                                            <p class="meeting-date">Tanggal: <?= h($meeting['tanggal_pertemuan']) ?></p>

                                            <section class="meeting-block" aria-label="Materi pertemuan <?= (int) $meeting['pertemuan_ke'] ?>">
                                                <h4>Materi</h4>
                                                <?php if (empty($materialsByMeeting[$meetingId])): ?>
                                                    <p>Dosen belum mengunggah materi untuk pertemuan ini.</p>
                                                <?php else: ?>
                                                    <ul class="resource-list">
                                                        <?php foreach ($materialsByMeeting[$meetingId] as $material): ?>
                                                            <li>
                                                                <?= h($material['judul_materi']) ?> ·
                                                                <?php if (local_upload_available('materi', (string) $material['file_materi'])): ?>
                                                                    <a href="../uploads/materi/<?= rawurlencode(basename($material['file_materi'])) ?>">Unduh materi</a>
                                                                <?php else: ?>
                                                                    <span>File materi tidak tersedia di server. Hubungi dosen.</span>
                                                                <?php endif; ?>
                                                            </li>
                                                        <?php endforeach; ?>
                                                    </ul>
                                                <?php endif; ?>
                                            </section>

                                            <section class="meeting-block" aria-label="Tugas pertemuan <?= (int) $meeting['pertemuan_ke'] ?>">
                                                <h4>Tugas</h4>
                                                <?php if (empty($tasksByMeeting[$meetingId])): ?>
                                                    <p>Belum ada tugas untuk pertemuan ini.</p>
                                                <?php else: ?>
                                                    <?php foreach ($tasksByMeeting[$meetingId] as $task): ?>
                                                        <?php $deadlinePassed = strtotime($task['tenggat_waktu']) < time(); ?>
                                                        <article class="task-card">
                                                            <h5><?= h($task['judul_tugas']) ?></h5>
                                                            <?php if (!empty($task['instruksi'])): ?>
                                                                <p><?= nl2br(h((string) $task['instruksi'])) ?></p>
                                                            <?php endif; ?>
                                                            <p>Tenggat: <?= h($task['tenggat_waktu']) ?></p>

                                                            <?php if (!empty($task['file_jawaban'])): ?>
                                                                <?php if (local_upload_available('jawaban', (string) $task['file_jawaban'])): ?>
                                                                    <p class="task-status">Jawaban: <a href="../uploads/jawaban/<?= rawurlencode(basename($task['file_jawaban'])) ?>">Unduh file</a></p>
                                                                <?php else: ?>
                                                                    <p class="task-status task-status-error">File jawaban tidak tersedia di server. Hubungi dosen.</p>
                                                                <?php endif; ?>
                                                                <?php if ($task['nilai'] !== null): ?>
                                                                    <p class="task-status">Nilai: <?= h((string) $task['nilai']) ?></p>
                                                                    <?php if ($task['catatan_dosen'] !== null && $task['catatan_dosen'] !== ''): ?>
                                                                        <p>Catatan dosen: <?= nl2br(h((string) $task['catatan_dosen'])) ?></p>
                                                                    <?php endif; ?>
                                                                <?php else: ?>
                                                                    <p class="task-status">Menunggu penilaian dosen.</p>
                                                                    <?php if (!$deadlinePassed): ?>
                                                                        <form class="task-form" action="kumpul_tugas.php" method="post" enctype="multipart/form-data" data-loading="true">
                                                                            <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                                                                            <input type="hidden" name="id_tugas" value="<?= (int) $task['id_tugas'] ?>">
                                                                            <label for="jawaban-<?= (int) $task['id_tugas'] ?>">Ganti file jawaban</label>
                                                                            <input id="jawaban-<?= (int) $task['id_tugas'] ?>" type="file" name="file_jawaban" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.jpg,.jpeg,.png" required>
                                                                            <button class="primary-button" type="submit">Kirim ulang tugas</button>
                                                                        </form>
                                                                    <?php endif; ?>
                                                                <?php endif; ?>
                                                            <?php elseif (!$deadlinePassed): ?>
                                                                <form class="task-form" action="kumpul_tugas.php" method="post" enctype="multipart/form-data" data-loading="true">
                                                                    <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                                                                    <input type="hidden" name="id_tugas" value="<?= (int) $task['id_tugas'] ?>">
                                                                    <label for="jawaban-<?= (int) $task['id_tugas'] ?>">File jawaban</label>
                                                                    <input id="jawaban-<?= (int) $task['id_tugas'] ?>" type="file" name="file_jawaban" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.jpg,.jpeg,.png" required>
                                                                    <button class="primary-button" type="submit">Kirim tugas</button>
                                                                </form>
                                                            <?php else: ?>
                                                                <p class="task-status task-status-error">Tenggat tugas sudah lewat.</p>
                                                            <?php endif; ?>
                                                        </article>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </section>

                                            <section class="meeting-block" aria-label="Presensi pertemuan <?= (int) $meeting['pertemuan_ke'] ?>">
                                                <h4>Presensi</h4>
                                                <?php if (isset($attendanceByMeeting[$meetingId])): ?>
                                                    <p>Status kehadiran: <strong><?= h($attendanceByMeeting[$meetingId]) ?></strong></p>
                                                <?php else: ?>
                                                    <p>Dosen belum mengisi presensi untuk pertemuan ini.</p>
                                                <?php endif; ?>
                                            </section>
                                        </div>
                                    </details>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>
                <?php endif; ?>

                <footer class="student-footer">EduSpace · Portal mahasiswa</footer>
            </div>
        </main>
    </div>
    <script>
        document.addEventListener('submit', (event) => {
            if (!event.target.matches('form[data-loading="true"]')) return;
            const status = document.getElementById('loading-status');
            status.textContent = 'Memproses permintaan...';
            status.hidden = false;
        });
    </script>
</body>
</html>
