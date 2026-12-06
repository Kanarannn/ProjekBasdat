<?php

session_start();
require_once __DIR__ . '/../config/auth_check.php';
require_role(['mahasiswa', 'siswa']);
require_once __DIR__ . '/../config/koneksi.php';

$userId = (int) $_SESSION['id_user'];
$studentStmt = mysqli_prepare($conn, 'SELECT nim, nama_mahasiswa, kode_jurusan FROM mahasiswa WHERE id_user = ? LIMIT 1');
mysqli_stmt_bind_param($studentStmt, 'i', $userId);
mysqli_stmt_execute($studentStmt);
$student = mysqli_fetch_assoc(mysqli_stmt_get_result($studentStmt));
mysqli_stmt_close($studentStmt);

if (!$student) {
    http_response_code(404);
    exit('Profil mahasiswa belum tersedia.');
}

$nim = (string) $student['nim'];
$studentJurusan = (string) ($student['kode_jurusan'] ?? $_SESSION['kode_jurusan'] ?? '');

$activeTermLabel = 'TA 2026/2027 • Semester Ganjil';
$termStmt = mysqli_prepare($conn, "SELECT tahun_ajaran, semester FROM tahun_akademik WHERE status_aktif = 'Aktif' LIMIT 1");
if ($termStmt && mysqli_stmt_execute($termStmt)) {
    $termRow = mysqli_fetch_assoc(mysqli_stmt_get_result($termStmt));
    if ($termRow) {
        $activeTermLabel = 'TA ' . $termRow['tahun_ajaran'] . ' • Semester ' . $termRow['semester'];
    }
    mysqli_stmt_close($termStmt);
}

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

$selectedMeetingId = filter_input(INPUT_GET, 'id_pertemuan', FILTER_VALIDATE_INT);
$selectedMeeting = null;
if ($selectedMeetingId && $selectedMeetingId > 0) {
    foreach ($meetings as $m) {
        if ((int) $m['id_pertemuan'] === (int) $selectedMeetingId) {
            $selectedMeeting = $m;
            break;
        }
    }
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
            <a class="student-brand" href="dashboard.php">
                <img src="../assets/images/login/eduspace-logo.svg" alt="" width="30" height="30">
                <span>EduSpace</span>
            </a>
            <nav class="student-navigation" aria-label="Navigasi mahasiswa">
                <a class="navigation-link is-active" href="dashboard.php" aria-current="location">
                    <img src="../assets/images/student/book.svg" alt="" width="26" height="23">
                    <span>Kelas</span>
                </a>
            </nav>
            <div class="student-profile">
                <img class="profile-divider" src="../assets/images/student/sidebar-divider.svg" alt="" width="201" height="1">
                <span class="profile-label">PORTAL MAHASISWA</span>
                <strong class="profile-name"><?= h($student['nama_mahasiswa']) ?></strong>
                <span class="profile-role">NIM: <?= h($nim) ?><?= $studentJurusan !== '' ? ' • ' . h($studentJurusan) : '' ?></span>
            </div>
            <form class="logout-form" action="../auth/logout.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= h($logoutToken) ?>">
                <button class="logout-button" type="submit">Keluar</button>
            </form>
        </aside>

        <main class="student-main" id="main-content">
            <div class="student-topbar">
                <div class="status-pill" aria-label="Tahun akademik aktif">
                    <span class="status-dot" aria-hidden="true"></span>
                    <span><?= h($activeTermLabel) ?></span>
                </div>
            </div>
            <div class="student-content">
                <p id="loading-status" class="notice notice-info" role="status" aria-live="polite" hidden></p>
                <?php if ($message !== ''): ?>
                    <p class="notice notice-info" role="status"><?= h($message) ?></p>
                <?php endif; ?>
                <?php if ($dataError): ?>
                    <p class="notice notice-error" role="alert">Informasi kelas gagal dimuat. Muat ulang halaman, lalu hubungi dosen jika masalah berlanjut.</p>
                <?php endif; ?>

                <?php if (!$membership): ?>
                    <nav class="breadcrumb" aria-label="Lokasi halaman">
                        <a class="breadcrumb-back" href="dashboard.php">
                            <img src="../assets/images/student/back.svg" alt="" width="24" height="18">
                            <span>Kembali ke Daftar Kelas</span>
                        </a>
                        <span aria-hidden="true">/</span>
                        <span class="breadcrumb-current" aria-current="page"><?= h($class['kode_matkul']) ?> - <?= h($class['nama_matkul']) ?></span>
                    </nav>

                    <header class="course-banner">
                        <span class="course-code"><?= h($class['kode_matkul']) ?></span>
                        <h1><?= h($class['kode_matkul']) ?> - <?= h($class['nama_matkul']) ?></h1>
                        <p class="course-instructor"><?= (int) $class['sks'] ?> SKS · Kelas <?= h($class['nama_kelas']) ?> · Dosen Pengampu: <?= h($class['nama_dosen']) ?></p>
                    </header>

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
                <?php elseif (!$dataError && $selectedMeeting === null): ?>
                    <nav class="breadcrumb" aria-label="Lokasi halaman">
                        <a class="breadcrumb-back" href="dashboard.php">
                            <img src="../assets/images/student/back.svg" alt="" width="24" height="18">
                            <span>Kembali ke Daftar Kelas</span>
                        </a>
                        <span aria-hidden="true">/</span>
                        <span class="breadcrumb-current" aria-current="page"><?= h($class['kode_matkul']) ?> - <?= h($class['nama_matkul']) ?></span>
                    </nav>

                    <header class="course-banner">
                        <span class="course-code"><?= h($class['kode_matkul']) ?></span>
                        <h1><?= h($class['kode_matkul']) ?> - <?= h($class['nama_matkul']) ?></h1>
                        <p class="course-instructor"><?= (int) $class['sks'] ?> SKS · Kelas <?= h($class['nama_kelas']) ?> · Dosen Pengampu: <?= h($class['nama_dosen']) ?></p>
                    </header>

                    <section class="course-section" aria-labelledby="syllabus-title">
                        <h2 class="section-label" id="syllabus-title">DESKRIPSI MATA PELAJARAN &amp; SILABUS</h2>
                        <hr class="class-divider">
                        <?php if (!$silabus): ?>
                            <p class="empty-state">Dosen belum mengisi silabus untuk kelas ini.</p>
                        <?php else: ?>
                            <?php if (!empty($silabus['deskripsi_mk'])): ?>
                                <p class="syllabus-copy"><?= nl2br(h((string) $silabus['deskripsi_mk'])) ?></p>
                            <?php endif; ?>
                            <div class="syllabus-action-row">
                                <button type="button" class="rps-toggle-btn" id="toggleRpsBtn" aria-expanded="false" aria-controls="rpsDetailPanel">
                                    <img src="../assets/images/student/document.svg" alt="" width="14" height="16">
                                    <span id="toggleRpsLabel">RPS / Silabus</span>
                                </button>
                            </div>
                            <div class="rps-detail-panel" id="rpsDetailPanel" hidden>
                                <div class="rps-detail-header">Rencana Pembelajaran Semester (SILABUS)</div>
                                <div class="rps-detail-grid">
                                    <div class="rps-detail-row">
                                        <div class="rps-detail-key">Deskripsi Mata Pelajaran</div>
                                        <div class="rps-detail-val"><?= !empty($silabus['deskripsi_mk']) ? nl2br(h((string) $silabus['deskripsi_mk'])) : '-' ?></div>
                                    </div>
                                    <div class="rps-detail-row">
                                        <div class="rps-detail-key">Capaian Pembelajaran</div>
                                        <div class="rps-detail-val"><?= !empty($silabus['capaian_pembelajaran']) ? nl2br(h((string) $silabus['capaian_pembelajaran'])) : '-' ?></div>
                                    </div>
                                </div>
                                <?php if (!empty($silabus['file_rps']) && local_upload_available('rps', (string) $silabus['file_rps'])): ?>
                                    <div class="rps-detail-footer">
                                        <a class="primary-link" href="../uploads/rps/<?= rawurlencode(basename($silabus['file_rps'])) ?>" download>
                                            <span>Unduh PDF</span>
                                        </a>
                                    </div>
                                <?php elseif (!empty($silabus['file_rps'])): ?>
                                    <p class="task-status task-status-error">File RPS tidak tersedia di server. Hubungi dosen pengampu.</p>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </section>

                    <section class="meeting-section" aria-labelledby="meetings-title">
                        <div class="section-heading">
                            <div>
                                <h2 id="meetings-title">Daftar Pertemuan Perkuliahan / Pembelajaran</h2>
                                <p class="section-subtitle">Klik baris pertemuan untuk membuka presensi, materi ajar, dan penugasan.</p>
                            </div>
                            <?php if ($meetings !== []): ?>
                                <label class="visually-hidden" for="meetingFilter">Pilih pertemuan</label>
                                <select id="meetingFilter" class="meeting-filter-select" onchange="if(this.value !== 'all') window.location.href='gabung_kelas.php?id_kelas=<?= (int) $classId ?>&id_pertemuan=' + this.value;">
                                    <option value="all">-- Pilih Pertemuan --</option>
                                    <?php foreach ($meetings as $m): ?>
                                        <option value="<?= (int) $m['id_pertemuan'] ?>">Pertemuan <?= (int) $m['pertemuan_ke'] ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                        </div>
                        <?php if ($meetings === []): ?>
                            <div class="figma-empty-box">
                                <strong>Belum ada pertemuan</strong>
                                <p>Pertemuan yang dibuat dosen akan muncul di sini.</p>
                            </div>
                        <?php else: ?>
                            <div class="meeting-list">
                                <?php foreach ($meetings as $meeting): ?>
                                    <a class="meeting-link-card" href="gabung_kelas.php?id_kelas=<?= (int) $classId ?>&amp;id_pertemuan=<?= (int) $meeting['id_pertemuan'] ?>">
                                        <span class="meeting-tag">
                                            <img src="../assets/images/student/meeting-eye.svg" alt="" width="20" height="14">
                                            <span>PERTEMUAN <?= (int) $meeting['pertemuan_ke'] ?></span>
                                        </span>
                                        <h3><?= h($meeting['topik_bahasan']) ?></h3>
                                        <span class="meeting-chevron" aria-hidden="true">›</span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>
                <?php elseif (!$dataError && $selectedMeeting !== null): ?>
                    <?php
                    $meeting = $selectedMeeting;
                    $meetingId = (int) $meeting['id_pertemuan'];
                    ?>
                    <div class="meeting-topbar-row">
                        <nav class="breadcrumb" aria-label="Lokasi halaman">
                            <a class="breadcrumb-back" href="gabung_kelas.php?id_kelas=<?= (int) $classId ?>">
                                <img src="../assets/images/student/back.svg" alt="" width="24" height="18">
                                <span>Kembali ke <?= h($class['kode_matkul']) ?> - <?= h($class['nama_matkul']) ?></span>
                            </a>
                        </nav>
                        <select class="meeting-filter-select" aria-label="Pilih pertemuan" onchange="if(this.value) window.location.href='gabung_kelas.php?id_kelas=<?= (int) $classId ?>&id_pertemuan=' + this.value;">
                            <?php foreach ($meetings as $m): ?>
                                <option value="<?= (int) $m['id_pertemuan'] ?>" <?= (int) $m['id_pertemuan'] === $meetingId ? 'selected' : '' ?>>
                                    Pertemuan <?= (int) $m['pertemuan_ke'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <header class="course-banner meeting-hero">
                        <h1>PERTEMUAN <?= (int) $meeting['pertemuan_ke'] ?></h1>
                        <p class="course-instructor">Tanggal Pertemuan: <?= h($meeting['tanggal_pertemuan']) ?></p>
                    </header>

                    <section class="meeting-tabs-card" aria-label="Konten pertemuan">
                        <div class="meeting-tablist" role="tablist" aria-label="Bagian pertemuan">
                            <button class="meeting-tab is-active" type="button" role="tab" aria-selected="true" data-tab-target="tab-topik">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18" aria-hidden="true"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                                <span>Topik</span>
                            </button>
                            <button class="meeting-tab" type="button" role="tab" aria-selected="false" data-tab-target="tab-materi">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                <span>Bahan Ajar</span>
                            </button>
                            <button class="meeting-tab" type="button" role="tab" aria-selected="false" data-tab-target="tab-tugas">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18" aria-hidden="true"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                                <span>Tugas</span>
                            </button>
                            <button class="meeting-tab" type="button" role="tab" aria-selected="false" data-tab-target="tab-presensi">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9 12l2 2 4-4"/></svg>
                                <span>Presensi</span>
                            </button>
                        </div>

                        <div class="meeting-tab-panel" id="tab-topik" role="tabpanel">
                            <div class="topic-pill-bar">TOPIK BAHASAN</div>
                            <p class="topic-body-text"><?= h($meeting['topik_bahasan']) ?></p>
                        </div>

                        <div class="meeting-tab-panel" id="tab-materi" role="tabpanel" hidden>
                            <div class="tab-section-head">
                                <div>
                                    <h3>Daftar Bahan Ajar</h3>
                                    <p>Modul dan slide pembelajaran untuk Pertemuan <?= (int) $meeting['pertemuan_ke'] ?>.</p>
                                </div>
                            </div>
                            <?php if (empty($materialsByMeeting[$meetingId])): ?>
                                <div class="figma-empty-box">
                                    <strong>Belum ada bahan ajar</strong>
                                    <p>Dosen belum mengunggah materi untuk pertemuan ini.</p>
                                </div>
                            <?php else: ?>
                                <div class="material-card-list">
                                    <?php foreach ($materialsByMeeting[$meetingId] as $material): ?>
                                        <div class="material-card">
                                            <div class="material-icon-box" aria-hidden="true">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="26" height="26"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                            </div>
                                            <div class="material-info">
                                                <strong><?= h($material['judul_materi']) ?></strong>
                                                <span><?= h(basename((string) $material['file_materi'])) ?></span>
                                            </div>
                                            <div class="material-actions">
                                                <?php if (local_upload_available('materi', (string) $material['file_materi'])): ?>
                                                    <a class="primary-link" href="../uploads/materi/<?= rawurlencode(basename($material['file_materi'])) ?>" download>Unduh</a>
                                                <?php else: ?>
                                                    <span class="task-status task-status-error">File tidak tersedia</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="meeting-tab-panel" id="tab-tugas" role="tabpanel" hidden>
                            <div class="tab-section-head">
                                <div>
                                    <h3>Daftar Tugas</h3>
                                    <p>Lihat instruksi, kumpulkan jawaban, dan pantau nilai dari dosen.</p>
                                </div>
                            </div>
                            <?php if (empty($tasksByMeeting[$meetingId])): ?>
                                <div class="figma-empty-box">
                                    <strong>Belum ada tugas</strong>
                                    <p>Dosen belum memberikan tugas untuk pertemuan ini. Sementara itu pelajari bahan ajar.</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($tasksByMeeting[$meetingId] as $task): ?>
                                    <?php $deadlinePassed = strtotime($task['tenggat_waktu']) < time(); ?>
                                    <article class="figma-task-box">
                                        <div class="figma-task-header">
                                            <span><?= h($task['judul_tugas']) ?></span>
                                            <span class="figma-task-deadline-badge">Tenggat: <?= h($task['tenggat_waktu']) ?></span>
                                        </div>
                                        <div class="figma-task-body">
                                            <?php if (!empty($task['instruksi'])): ?>
                                                <p class="figma-task-instruction"><?= nl2br(h((string) $task['instruksi'])) ?></p>
                                            <?php endif; ?>

                                            <div class="task-eval-grid">
                                                <div class="task-eval-cell">
                                                    <span class="task-eval-label">Diperiksa Dosen</span>
                                                    <strong class="task-eval-value">
                                                        <?php if ($task['nilai'] !== null): ?>
                                                            Sudah Dinilai
                                                        <?php elseif (!empty($task['file_jawaban'])): ?>
                                                            Menunggu Pemeriksaan
                                                        <?php else: ?>
                                                            Belum Dikumpulkan
                                                        <?php endif; ?>
                                                    </strong>
                                                </div>
                                                <div class="task-eval-cell">
                                                    <span class="task-eval-label">Nilai</span>
                                                    <strong class="task-eval-score"><?= $task['nilai'] !== null ? h((string) $task['nilai']) : '___' ?></strong>
                                                </div>
                                                <div class="task-eval-cell">
                                                    <span class="task-eval-label">Catatan Dosen</span>
                                                    <span class="task-eval-note"><?= ($task['catatan_dosen'] !== null && $task['catatan_dosen'] !== '') ? nl2br(h((string) $task['catatan_dosen'])) : 'Tidak ada catatan.' ?></span>
                                                </div>
                                            </div>

                                            <?php if (!empty($task['file_jawaban'])): ?>
                                                <?php if (local_upload_available('jawaban', (string) $task['file_jawaban'])): ?>
                                                    <p class="task-status">File Jawaban: <a href="../uploads/jawaban/<?= rawurlencode(basename($task['file_jawaban'])) ?>">Unduh file</a></p>
                                                <?php else: ?>
                                                    <p class="task-status task-status-error">File jawaban tidak tersedia di server. Hubungi dosen.</p>
                                                <?php endif; ?>
                                            <?php endif; ?>

                                            <?php if ($task['nilai'] === null && !$deadlinePassed): ?>
                                                <form class="task-form" action="kumpul_tugas.php" method="post" enctype="multipart/form-data" data-loading="true">
                                                    <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                                                    <input type="hidden" name="id_tugas" value="<?= (int) $task['id_tugas'] ?>">
                                                    <label class="task-upload-label" for="jawaban-<?= (int) $task['id_tugas'] ?>">
                                                        <?= !empty($task['file_jawaban']) ? 'Ganti File Jawaban' : 'Kumpulkan Tugas' ?>
                                                    </label>
                                                    <div class="file-dropzone">
                                                        <input class="file-dropzone-input" id="jawaban-<?= (int) $task['id_tugas'] ?>" type="file" name="file_jawaban" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.jpg,.jpeg,.png" required>
                                                        <p class="file-dropzone-title"><strong>Pilih file</strong> atau tarik file ke sini</p>
                                                        <p class="file-dropzone-hint">PDF, Word, PowerPoint, Excel, ZIP/RAR, JPG/PNG (maks. 10 MB)</p>
                                                        <p class="file-dropzone-name" hidden></p>
                                                    </div>
                                                    <button class="primary-button" type="submit"><?= !empty($task['file_jawaban']) ? 'Kirim Ulang Tugas' : 'Kirim Tugas' ?></button>
                                                </form>
                                            <?php elseif ($task['nilai'] === null && $deadlinePassed && empty($task['file_jawaban'])): ?>
                                                <p class="task-status task-status-error">Tenggat tugas sudah lewat.</p>
                                            <?php endif; ?>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <div class="meeting-tab-panel" id="tab-presensi" role="tabpanel" hidden>
                            <div class="tab-section-head">
                                <div>
                                    <h3>Status Presensi</h3>
                                    <p>Rekap kehadiran Anda pada Pertemuan <?= (int) $meeting['pertemuan_ke'] ?>.</p>
                                </div>
                            </div>
                            <div class="student-presensi-card">
                                <?php if (isset($attendanceByMeeting[$meetingId])): ?>
                                    <?php
                                    $statusVal = (string) $attendanceByMeeting[$meetingId];
                                    $statusClass = match (strtolower($statusVal)) {
                                        'hadir' => 'is-hadir',
                                        'alpha' => 'is-alpha',
                                        'sakit' => 'is-sakit',
                                        'izin' => 'is-izin',
                                        default => 'is-unknown',
                                    };
                                    ?>
                                    <span class="presensi-status-badge <?= $statusClass ?>"><?= h($statusVal) ?></span>
                                    <p>Kehadiran Anda pada pertemuan ini tercatat sebagai <strong><?= h($statusVal) ?></strong>.</p>
                                <?php else: ?>
                                    <p class="empty-state">Dosen belum mengisi presensi untuk pertemuan ini.</p>
                                <?php endif; ?>
                            </div>
                        </div>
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

        const toggleRpsBtn = document.getElementById('toggleRpsBtn');
        const toggleRpsLabel = document.getElementById('toggleRpsLabel');
        const rpsDetailPanel = document.getElementById('rpsDetailPanel');
        if (toggleRpsBtn && rpsDetailPanel) {
            toggleRpsBtn.addEventListener('click', () => {
                const isOpen = !rpsDetailPanel.hidden;
                rpsDetailPanel.hidden = isOpen;
                toggleRpsBtn.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
                toggleRpsLabel.textContent = isOpen ? 'RPS / Silabus' : 'Tutup RPS';
            });
        }

        const meetingFilter = document.getElementById('meetingFilter');
        if (meetingFilter) {
            meetingFilter.addEventListener('change', () => {
                const val = meetingFilter.value;
                document.querySelectorAll('.meeting-disclosure').forEach((item) => {
                    const match = val === 'all' || item.dataset.meetingId === val;
                    item.hidden = !match;
                    if (val !== 'all' && match) {
                        item.open = true;
                    }
                });
            });
        }

        document.querySelectorAll('.meeting-tab').forEach((tab) => {
            tab.addEventListener('click', () => {
                const targetId = tab.dataset.tabTarget;
                document.querySelectorAll('.meeting-tab').forEach((t) => {
                    t.classList.remove('is-active');
                    t.setAttribute('aria-selected', 'false');
                });
                document.querySelectorAll('.meeting-tab-panel').forEach((panel) => {
                    panel.hidden = true;
                });
                tab.classList.add('is-active');
                tab.setAttribute('aria-selected', 'true');
                const targetPanel = document.getElementById(targetId);
                if (targetPanel) targetPanel.hidden = false;
            });
        });

        document.querySelectorAll('.file-dropzone-input').forEach((input) => {
            input.addEventListener('change', () => {
                const nameEl = input.closest('.file-dropzone')?.querySelector('.file-dropzone-name');
                if (!nameEl) return;
                if (input.files && input.files.length > 0) {
                    nameEl.textContent = 'File dipilih: ' + input.files[0].name;
                    nameEl.hidden = false;
                } else {
                    nameEl.hidden = true;
                }
            });
        });
    </script>
</body>
</html>
