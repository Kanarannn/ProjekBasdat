<?php

session_start();
require_once __DIR__ . '/../config/auth_check.php';
require_role(['dosen', 'guru']);
require_once __DIR__ . '/../config/koneksi.php';

$classId = filter_input(INPUT_GET, 'id_kelas', FILTER_VALIDATE_INT);
$userId = (int) $_SESSION['id_user'];
if (!$classId || $classId < 1) {
    header('Location: dashboard.php');
    exit;
}

$classStmt = mysqli_prepare(
    $conn,
    'SELECT k.id_kelas, k.nama_kelas, mk.kode_matkul, mk.nama_matkul, mk.sks,
            d.id_dosen, d.nama_dosen, d.jabatan,
            ta.tahun_ajaran, ta.semester
     FROM kelas k
     INNER JOIN mata_kuliah mk ON mk.kode_matkul = k.kode_matkul
     INNER JOIN dosen d ON d.id_dosen = k.id_dosen
     INNER JOIN tahun_akademik ta ON ta.id_tahun_akademik = k.id_tahun_akademik
     WHERE k.id_kelas = ? AND d.id_user = ? LIMIT 1'
);
mysqli_stmt_bind_param($classStmt, 'ii', $classId, $userId);
mysqli_stmt_execute($classStmt);
$class = mysqli_fetch_assoc(mysqli_stmt_get_result($classStmt));
mysqli_stmt_close($classStmt);

if (!$class) {
    http_response_code(404);
    exit('Kelas tidak ditemukan atau Anda tidak memiliki akses.');
}

$silabusStmt = mysqli_prepare($conn, 'SELECT deskripsi_mk, capaian_pembelajaran, file_rps FROM silabus WHERE id_kelas = ?');
mysqli_stmt_bind_param($silabusStmt, 'i', $classId);
mysqli_stmt_execute($silabusStmt);
$silabus = mysqli_fetch_assoc(mysqli_stmt_get_result($silabusStmt)) ?: ['deskripsi_mk' => '', 'capaian_pembelajaran' => '', 'file_rps' => null];
mysqli_stmt_close($silabusStmt);
$rpsFile = basename((string) ($silabus['file_rps'] ?? ''));
$rpsAvailable = $rpsFile !== '' && is_file(__DIR__ . '/../uploads/rps/' . $rpsFile);

$meetingStmt = mysqli_prepare(
    $conn,
    'SELECT id_pertemuan, pertemuan_ke, topik_bahasan, tanggal_pertemuan
     FROM pertemuan WHERE id_kelas = ? ORDER BY pertemuan_ke'
);
mysqli_stmt_bind_param($meetingStmt, 'i', $classId);
mysqli_stmt_execute($meetingStmt);
$meetingResult = mysqli_stmt_get_result($meetingStmt);
$meetings = [];
while ($row = mysqli_fetch_assoc($meetingResult)) {
    $meetings[] = $row;
}
mysqli_stmt_close($meetingStmt);

$participantStmt = mysqli_prepare(
    $conn,
    'SELECT m.nim, m.nama_mahasiswa
     FROM peserta_kelas pk
     INNER JOIN mahasiswa m ON m.nim = pk.nim
     WHERE pk.id_kelas = ?
     ORDER BY m.nama_mahasiswa'
);
mysqli_stmt_bind_param($participantStmt, 'i', $classId);
mysqli_stmt_execute($participantStmt);
$participantResult = mysqli_stmt_get_result($participantStmt);
$participants = [];
while ($row = mysqli_fetch_assoc($participantResult)) {
    $participants[] = $row;
}
mysqli_stmt_close($participantStmt);

$dataStmt = mysqli_prepare(
    $conn,
    'SELECT p.id_pertemuan, p.pertemuan_ke, p.topik_bahasan, p.tanggal_pertemuan,
            m.id_materi, m.judul_materi, m.file_materi,
            t.id_tugas, t.judul_tugas, t.instruksi, t.tenggat_waktu,
            pt.id_pengumpulan, pt.nim, pt.file_jawaban, pt.waktu_kumpul, pt.nilai, pt.catatan_dosen,
            sm.nama_mahasiswa
     FROM pertemuan p
     LEFT JOIN materi m ON m.id_pertemuan = p.id_pertemuan
     LEFT JOIN tugas t ON t.id_pertemuan = p.id_pertemuan
     LEFT JOIN pengumpulan_tugas pt ON pt.id_tugas = t.id_tugas
     LEFT JOIN mahasiswa sm ON sm.nim = pt.nim
     WHERE p.id_kelas = ?
     ORDER BY p.pertemuan_ke, m.id_materi, t.id_tugas, pt.waktu_kumpul'
);
mysqli_stmt_bind_param($dataStmt, 'i', $classId);
mysqli_stmt_execute($dataStmt);
$dataResult = mysqli_stmt_get_result($dataStmt);
$records = [];
while ($row = mysqli_fetch_assoc($dataResult)) {
    $records[] = $row;
}
mysqli_stmt_close($dataStmt);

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

$message = match ($_GET['pesan'] ?? '') {
    'sukses' => 'Perubahan berhasil disimpan.',
    'gagal' => 'Perubahan gagal. Periksa isian dan coba lagi.',
    'file_cleanup' => 'Data dihapus, tetapi ada file lama yang gagal dibersihkan. Hubungi administrator.',
    default => '',
};
$token = csrf_token();
$logoutToken = $_SESSION['logout_token'] ?? bin2hex(random_bytes(32));
$_SESSION['logout_token'] = $logoutToken;

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($class['nama_kelas']) ?> | EduSpace</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/teacher.css">
    <link rel="stylesheet" href="../assets/css/teacher-detail.css">
</head>
<body>
    <a class="skip-link" href="#main-content">Lewati ke konten</a>
    <div class="teacher-shell">
        <aside class="teacher-sidebar teacher-detail-sidebar">
            <a class="teacher-brand" href="dashboard.php">
                <img src="../assets/images/login/eduspace-logo.svg" alt="" width="30" height="30">
                <span>EduSpace</span>
            </a>
            <nav class="teacher-navigation" aria-label="Navigasi dosen">
                <a class="navigation-link is-active" href="dashboard.php">
                    <img src="../assets/images/teacher/detail/book.svg" alt="" width="26" height="23">
                    <span>Daftar Kelas</span>
                </a>
            </nav>
            <div class="teacher-profile">
                <img class="sidebar-divider" src="../assets/images/teacher/detail/profile-divider.svg" alt="" width="201" height="1">
                <span class="profile-label">PORTAL GURU</span>
                <span class="profile-name"><?= h($class['nama_dosen']) ?></span>
                <span class="profile-role"><?= h($class['jabatan'] ?: 'Dosen') ?></span>
            </div>
            <form class="logout-form" action="../auth/logout.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= h($logoutToken) ?>">
                <button class="logout-button" type="submit">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M10 4H5.5A1.5 1.5 0 0 0 4 5.5v13A1.5 1.5 0 0 0 5.5 20H10m5-3 4-5-4-5m4 5H9" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span>Keluar</span>
                </button>
            </form>
        </aside>

        <header class="teacher-topbar">
            <span class="visually-hidden">EduSpace, portal guru</span>
            <div class="status-pill" aria-label="Tahun akademik aktif">
                <span class="status-dot" aria-hidden="true"></span>
                <span>TA <?= h($class['tahun_ajaran']) ?> • Semester <?= h($class['semester']) ?></span>
            </div>
        </header>

        <main class="teacher-detail-main" id="main-content">
            <div class="teacher-detail-content">
                <p id="loading-status" class="detail-notice detail-notice-loading" role="status" aria-live="polite" hidden></p>
                <?php if ($message !== ''): ?><p class="detail-notice" role="status"><?= h($message) ?></p><?php endif; ?>

                <?php if ($selectedMeeting === null): ?>
                    <nav class="detail-breadcrumb" aria-label="Breadcrumb">
                        <a href="dashboard.php">
                            <img class="back-icon" src="../assets/images/teacher/detail/back.svg" alt="" width="31" height="24">
                            <span>Kembali ke Daftar Kelas</span>
                        </a>
                        <span aria-hidden="true">/</span>
                        <span><?= h($class['kode_matkul']) ?> - <?= h($class['nama_matkul']) ?></span>
                    </nav>

                    <section class="class-hero" aria-labelledby="page-title">
                        <span class="course-code"><?= h($class['kode_matkul']) ?></span>
                        <h1 id="page-title"><?= h($class['nama_kelas']) ?> - <?= h($class['nama_matkul']) ?></h1>
                        <p>Guru Pengampu: <?= h($class['nama_dosen']) ?></p>
                        <button class="detail-button hero-edit-button" type="button" data-dialog-open="silabus-edit-dialog">
                            <img src="../assets/images/teacher/detail/edit-icon.svg" alt="" width="16.1665" height="16.1665">
                            <span>Edit RPS / Silabus</span>
                        </button>
                    </section>

                    <section class="syllabus-card" aria-labelledby="syllabus-title">
                        <h2 id="syllabus-title">Deskripsi mata pelajaran &amp; silabus</h2>
                        <img class="description-divider" src="../assets/images/teacher/detail/description-divider.svg" alt="" width="969.004" height="1">
                        <?php if (trim((string) $silabus['deskripsi_mk']) !== ''): ?>
                            <p class="syllabus-description"><?= nl2br(h((string) $silabus['deskripsi_mk'])) ?></p>
                        <?php else: ?>
                            <p class="syllabus-description syllabus-empty">Deskripsi mata kuliah belum diisi.</p>
                        <?php endif; ?>
                        <div class="syllabus-actions">
                            <?php if ($rpsAvailable): ?>
                                <a class="detail-button" href="../uploads/rps/<?= rawurlencode($rpsFile) ?>" download>
                                    <img src="../assets/images/teacher/detail/syllabus-icon.svg" alt="" width="11.75" height="14.5357">
                                    <span>RPS / Silabus</span>
                                </a>
                            <?php else: ?>
                                <button class="detail-button" type="button" data-dialog-open="silabus-view-dialog">
                                    <img src="../assets/images/teacher/detail/syllabus-icon.svg" alt="" width="11.75" height="14.5357">
                                    <span>RPS / Silabus</span>
                                </button>
                            <?php endif; ?>
                        </div>
                    </section>

                    <section class="meetings-section" aria-labelledby="meetings-title">
                        <header class="section-heading">
                            <h2 id="meetings-title">Daftar Pertemuan</h2>
                            <button class="detail-button add-meeting-button" type="button" data-dialog-open="meeting-add-dialog">
                                <img src="../assets/images/teacher/detail/plus.svg" alt="" width="13" height="13">
                                <span>Tambah Pertemuan</span>
                            </button>
                        </header>

                        <?php if ($meetings === []): ?>
                            <div class="figma-empty-box">
                                <strong>Belum ada pertemuan</strong>
                                <p>Tambahkan pertemuan untuk mulai mengisi materi, tugas, dan presensi.</p>
                            </div>
                        <?php else: ?>
                            <div class="meeting-list">
                                <?php foreach ($meetings as $meeting): ?>
                                    <a class="meeting-link-card" href="kelas_detail.php?id_kelas=<?= (int) $classId ?>&amp;id_pertemuan=<?= (int) $meeting['id_pertemuan'] ?>">
                                        <span class="meeting-badge">
                                            <img src="../assets/images/teacher/detail/meeting-icon.svg" alt="" width="19.5" height="13.5">
                                            <span>Pertemuan <?= (int) $meeting['pertemuan_ke'] ?></span>
                                        </span>
                                        <strong class="meeting-topic"><?= h($meeting['topik_bahasan']) ?></strong>
                                        <span class="meeting-chevron" aria-hidden="true">›</span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>
                <?php else: ?>
                    <?php
                    $meeting = $selectedMeeting;
                    $meetingId = (int) $meeting['id_pertemuan'];
                    $meetingRecords = array_values(array_filter(
                        $records,
                        static fn (array $record): bool => (int) $record['id_pertemuan'] === $meetingId
                    ));
                    $materials = [];
                    $tasks = [];
                    foreach ($meetingRecords as $record) {
                        if ($record['id_materi'] !== null) {
                            $materials[(int) $record['id_materi']] = $record;
                        }
                        if ($record['id_tugas'] !== null) {
                            $tasks[(int) $record['id_tugas']][(int) ($record['id_pengumpulan'] ?? 0)] = $record;
                        }
                    }
                    ?>
                    <div class="meeting-topbar-row">
                        <nav class="detail-breadcrumb" aria-label="Breadcrumb">
                            <a href="kelas_detail.php?id_kelas=<?= (int) $classId ?>">
                                <img class="back-icon" src="../assets/images/teacher/detail/back.svg" alt="" width="31" height="24">
                                <span>Kembali ke <?= h($class['kode_matkul']) ?> - <?= h($class['nama_matkul']) ?></span>
                            </a>
                        </nav>
                        <select class="meeting-switcher-select" aria-label="Pilih pertemuan" onchange="if(this.value) window.location.href='kelas_detail.php?id_kelas=<?= (int) $classId ?>&id_pertemuan=' + this.value;">
                            <?php foreach ($meetings as $m): ?>
                                <option value="<?= (int) $m['id_pertemuan'] ?>" <?= (int) $m['id_pertemuan'] === $meetingId ? 'selected' : '' ?>>
                                    Pertemuan <?= (int) $m['pertemuan_ke'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <section class="class-hero meeting-hero" aria-labelledby="page-title">
                        <h1 id="page-title">PERTEMUAN <?= (int) $meeting['pertemuan_ke'] ?></h1>
                        <p>Tanggal Pertemuan: <?= h($meeting['tanggal_pertemuan']) ?></p>
                        <button class="detail-button hero-edit-button" type="button" data-dialog-open="meeting-edit-dialog">
                            <img src="../assets/images/teacher/detail/edit-icon.svg" alt="" width="16.1665" height="16.1665">
                            <span>Edit Pertemuan</span>
                        </button>
                    </section>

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
                                <button class="detail-button" type="button" data-dialog-open="material-add-dialog">
                                    <img src="../assets/images/teacher/detail/plus.svg" alt="" width="13" height="13">
                                    <span>Tambah Materi</span>
                                </button>
                            </div>
                            <?php if ($materials === []): ?>
                                <div class="figma-empty-box">
                                    <strong>Belum ada bahan ajar</strong>
                                    <p>Klik Tambah Materi untuk mengunggah modul atau slide pembelajaran.</p>
                                </div>
                            <?php else: ?>
                                <div class="material-card-list">
                                    <?php foreach ($materials as $material): ?>
                                        <div class="material-card">
                                            <div class="material-icon-box" aria-hidden="true">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="26" height="26"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                            </div>
                                            <div class="material-info">
                                                <strong><?= h($material['judul_materi']) ?></strong>
                                                <span><?= h(basename($material['file_materi'])) ?></span>
                                            </div>
                                            <div class="material-actions">
                                                <a class="detail-button" href="../uploads/materi/<?= rawurlencode(basename($material['file_materi'])) ?>" download>Unduh</a>
                                                <button class="detail-button secondary-button" type="button" data-dialog-open="material-edit-dialog-<?= (int) $material['id_materi'] ?>">Edit</button>
                                                <form action="pertemuan_proses.php" method="post" onsubmit="return confirm('Hapus materi ini?')">
                                                    <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                                                    <input type="hidden" name="action" value="delete_material">
                                                    <input type="hidden" name="id_kelas" value="<?= (int) $classId ?>">
                                                    <input type="hidden" name="id_materi" value="<?= (int) $material['id_materi'] ?>">
                                                    <button class="detail-button danger-button" type="submit" aria-label="Hapus materi">Hapus</button>
                                                </form>
                                            </div>
                                        </div>

                                        <dialog class="detail-dialog" id="material-edit-dialog-<?= (int) $material['id_materi'] ?>" aria-labelledby="material-edit-title-<?= (int) $material['id_materi'] ?>">
                                            <form action="pertemuan_proses.php" method="post">
                                                <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                                                <input type="hidden" name="action" value="update_material">
                                                <input type="hidden" name="id_kelas" value="<?= (int) $classId ?>">
                                                <input type="hidden" name="id_materi" value="<?= (int) $material['id_materi'] ?>">
                                                <h2 id="material-edit-title-<?= (int) $material['id_materi'] ?>">Edit Judul Materi</h2>
                                                <label for="edit-materi-<?= (int) $material['id_materi'] ?>">Judul materi</label>
                                                <input id="edit-materi-<?= (int) $material['id_materi'] ?>" type="text" name="judul_materi" value="<?= h($material['judul_materi']) ?>" maxlength="150" required>
                                                <div class="dialog-actions">
                                                    <button class="detail-button secondary-button" type="button" data-dialog-close="material-edit-dialog-<?= (int) $material['id_materi'] ?>">Batal</button>
                                                    <button class="detail-button" type="submit">Simpan</button>
                                                </div>
                                            </form>
                                        </dialog>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="meeting-tab-panel" id="tab-tugas" role="tabpanel" hidden>
                            <div class="tab-section-head">
                                <div>
                                    <h3>Daftar Tugas</h3>
                                    <p>Kelola penugasan dan penilaian siswa untuk Pertemuan <?= (int) $meeting['pertemuan_ke'] ?>.</p>
                                </div>
                                <button class="detail-button" type="button" data-dialog-open="task-add-dialog">
                                    <img src="../assets/images/teacher/detail/plus.svg" alt="" width="13" height="13">
                                    <span>Tambah Tugas</span>
                                </button>
                            </div>
                            <?php if ($tasks === []): ?>
                                <div class="figma-empty-box">
                                    <strong>Tidak ada tugas</strong>
                                    <p>Belum ada tugas untuk pertemuan ini. Klik Tambah Tugas untuk membuat penugasan baru.</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($tasks as $taskRecords): ?>
                                    <?php
                                    $task = reset($taskRecords);
                                    $submissions = array_filter(
                                        $taskRecords,
                                        static fn (array $submission): bool => !empty($submission['id_pengumpulan'])
                                    );
                                    ?>
                                    <div class="figma-task-box">
                                        <div class="figma-task-header">
                                            <span><?= h($task['judul_tugas']) ?></span>
                                            <div class="figma-task-header-actions">
                                                <button class="detail-button secondary-button" type="button" data-dialog-open="task-edit-dialog-<?= (int) $task['id_tugas'] ?>">Edit</button>
                                                <form action="pertemuan_proses.php" method="post" onsubmit="return confirm('Hapus tugas beserta pengumpulan dan nilai?')">
                                                    <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                                                    <input type="hidden" name="action" value="delete_task">
                                                    <input type="hidden" name="id_kelas" value="<?= (int) $classId ?>">
                                                    <input type="hidden" name="id_tugas" value="<?= (int) $task['id_tugas'] ?>">
                                                    <button class="detail-button danger-button" type="submit">Hapus</button>
                                                </form>
                                            </div>
                                        </div>
                                        <div class="figma-task-body">
                                            <?php if (trim((string) $task['instruksi']) !== ''): ?>
                                                <p class="figma-task-instruction"><?= nl2br(h((string) $task['instruksi'])) ?></p>
                                            <?php endif; ?>
                                            <p class="figma-task-deadline">Tenggat: <?= h($task['tenggat_waktu']) ?></p>

                                            <div class="submission-card-wrap">
                                                <h4 class="submission-list-title">Penilaian Tugas Siswa</h4>
                                                <?php if ($submissions === []): ?>
                                                    <p class="detail-empty">Belum ada jawaban yang dikumpulkan.</p>
                                                <?php else: ?>
                                                    <div class="table-scroll submission-table-scroll">
                                                        <table class="submission-table">
                                                            <thead>
                                                                <tr>
                                                                    <th scope="col">SISWA</th>
                                                                    <th scope="col">FILE</th>
                                                                    <th scope="col">NILAI</th>
                                                                    <th scope="col">CATATAN</th>
                                                                    <th scope="col"><span class="visually-hidden">Aksi</span></th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                <?php foreach ($submissions as $submission): ?>
                                                                    <tr>
                                                                        <td class="submission-student">
                                                                            <strong><?= h($submission['nama_mahasiswa']) ?></strong>
                                                                            <span>NIM <?= h($submission['nim']) ?></span>
                                                                        </td>
                                                                        <td><a class="file-link" href="../uploads/jawaban/<?= rawurlencode(basename($submission['file_jawaban'])) ?>">Unduh PDF</a></td>
                                                                        <td><?= $submission['nilai'] === null ? '__' : h((string) $submission['nilai']) ?></td>
                                                                        <td class="submission-note"><?= trim((string) $submission['catatan_dosen']) !== '' ? h((string) $submission['catatan_dosen']) : '__' ?></td>
                                                                        <td>
                                                                            <button class="detail-button grade-open-button" type="button" data-dialog-open="nilai-dialog-<?= (int) $submission['id_pengumpulan'] ?>">
                                                                                <?= $submission['nilai'] === null ? 'Beri Nilai' : 'Edit Nilai' ?>
                                                                            </button>
                                                                        </td>
                                                                    </tr>
                                                                <?php endforeach; ?>
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                    <?php foreach ($submissions as $submission): ?>
                                                        <dialog class="detail-dialog" id="nilai-dialog-<?= (int) $submission['id_pengumpulan'] ?>" aria-labelledby="nilai-title-<?= (int) $submission['id_pengumpulan'] ?>">
                                                            <form action="nilai_proses.php" method="post">
                                                                <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                                                                <input type="hidden" name="id_kelas" value="<?= (int) $classId ?>">
                                                                <input type="hidden" name="id_pengumpulan" value="<?= (int) $submission['id_pengumpulan'] ?>">
                                                                <h2 id="nilai-title-<?= (int) $submission['id_pengumpulan'] ?>">Nilai <?= h($submission['nama_mahasiswa']) ?></h2>
                                                                <label for="nilai-<?= (int) $submission['id_pengumpulan'] ?>">Nilai 0 sampai 100</label>
                                                                <input id="nilai-<?= (int) $submission['id_pengumpulan'] ?>" type="number" name="nilai" min="0" max="100" step="0.01" value="<?= $submission['nilai'] === null ? '' : h((string) $submission['nilai']) ?>" required>
                                                                <label for="catatan-<?= (int) $submission['id_pengumpulan'] ?>">Catatan dosen</label>
                                                                <textarea id="catatan-<?= (int) $submission['id_pengumpulan'] ?>" name="catatan_dosen"><?= h((string) $submission['catatan_dosen']) ?></textarea>
                                                                <div class="dialog-actions">
                                                                    <button class="detail-button secondary-button" type="button" data-dialog-close="nilai-dialog-<?= (int) $submission['id_pengumpulan'] ?>">Batal</button>
                                                                    <button class="detail-button" type="submit">Simpan nilai</button>
                                                                </div>
                                                            </form>
                                                        </dialog>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>

                                    <dialog class="detail-dialog" id="task-edit-dialog-<?= (int) $task['id_tugas'] ?>" aria-labelledby="task-edit-title-<?= (int) $task['id_tugas'] ?>">
                                        <form action="pertemuan_proses.php" method="post">
                                            <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                                            <input type="hidden" name="action" value="update_task">
                                            <input type="hidden" name="id_kelas" value="<?= (int) $classId ?>">
                                            <input type="hidden" name="id_tugas" value="<?= (int) $task['id_tugas'] ?>">
                                            <h2 id="task-edit-title-<?= (int) $task['id_tugas'] ?>">Edit Tugas</h2>
                                            <label for="edit-judul-tugas-<?= (int) $task['id_tugas'] ?>">Judul tugas</label>
                                            <input id="edit-judul-tugas-<?= (int) $task['id_tugas'] ?>" type="text" name="judul_tugas" value="<?= h($task['judul_tugas']) ?>" maxlength="150" required>
                                            <label for="edit-instruksi-<?= (int) $task['id_tugas'] ?>">Instruksi</label>
                                            <textarea id="edit-instruksi-<?= (int) $task['id_tugas'] ?>" name="instruksi"><?= h((string) $task['instruksi']) ?></textarea>
                                            <label for="edit-tenggat-<?= (int) $task['id_tugas'] ?>">Tenggat waktu</label>
                                            <input id="edit-tenggat-<?= (int) $task['id_tugas'] ?>" type="datetime-local" name="tenggat_waktu" value="<?= h(date('Y-m-d\TH:i', strtotime($task['tenggat_waktu']))) ?>" required>
                                            <div class="dialog-actions">
                                                <button class="detail-button secondary-button" type="button" data-dialog-close="task-edit-dialog-<?= (int) $task['id_tugas'] ?>">Batal</button>
                                                <button class="detail-button" type="submit">Simpan Tugas</button>
                                            </div>
                                        </form>
                                    </dialog>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <div class="meeting-tab-panel" id="tab-presensi" role="tabpanel" hidden>
                            <div class="tab-section-head">
                                <div>
                                    <h3>Presensi Pertemuan <?= (int) $meeting['pertemuan_ke'] ?></h3>
                                    <p>Catat status kehadiran seluruh siswa pada pertemuan ini.</p>
                                </div>
                            </div>
                            <?php if ($participants === []): ?>
                                <div class="figma-empty-box">
                                    <strong>Belum ada siswa terdaftar</strong>
                                    <p>Siswa yang bergabung ke kelas ini akan muncul di daftar presensi.</p>
                                </div>
                            <?php else: ?>
                                <form action="../mahasiswa/presensi_proses.php" method="post">
                                    <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                                    <input type="hidden" name="id_kelas" value="<?= (int) $classId ?>">
                                    <input type="hidden" name="id_pertemuan" value="<?= (int) $meetingId ?>">
                                    <div class="table-scroll">
                                        <table class="submission-table attendance-table">
                                            <thead><tr><th>NIM</th><th>Nama Siswa</th><th>Status Kehadiran</th></tr></thead>
                                            <tbody>
                                            <?php foreach ($participants as $participant): ?>
                                                <?php
                                                $attendanceStmt = mysqli_prepare($conn, 'SELECT status_kehadiran FROM presensi WHERE id_pertemuan = ? AND nim = ?');
                                                mysqli_stmt_bind_param($attendanceStmt, 'is', $meetingId, $participant['nim']);
                                                mysqli_stmt_execute($attendanceStmt);
                                                $attendance = mysqli_fetch_assoc(mysqli_stmt_get_result($attendanceStmt));
                                                mysqli_stmt_close($attendanceStmt);
                                                $currentStatus = $attendance['status_kehadiran'] ?? '';
                                                ?>
                                                <tr>
                                                    <td><?= h($participant['nim']) ?></td>
                                                    <td><strong><?= h($participant['nama_mahasiswa']) ?></strong></td>
                                                    <td>
                                                        <div class="radio-row">
                                                            <?php foreach (['Hadir', 'Izin', 'Sakit', 'Alpha'] as $status): ?>
                                                                <label><input type="radio" name="status[<?= h($participant['nim']) ?>]" value="<?= h($status) ?>" <?= $currentStatus === $status ? 'checked' : '' ?> required> <?= h($status) ?></label>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="presensi-submit-row">
                                        <button class="detail-button" type="submit">Simpan Presensi</button>
                                    </div>
                                </form>
                            <?php endif; ?>
                        </div>
                    </section>

                    <dialog class="detail-dialog" id="meeting-edit-dialog" aria-labelledby="meeting-edit-title">
                        <form action="pertemuan_proses.php" method="post">
                            <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                            <input type="hidden" name="action" value="update_meeting">
                            <input type="hidden" name="id_kelas" value="<?= (int) $classId ?>">
                            <input type="hidden" name="id_pertemuan" value="<?= (int) $meetingId ?>">
                            <h2 id="meeting-edit-title">Edit Pertemuan</h2>
                            <div class="form-grid">
                                <div>
                                    <label for="edit-nomor-<?= (int) $meetingId ?>">Nomor pertemuan</label>
                                    <input id="edit-nomor-<?= (int) $meetingId ?>" type="number" name="pertemuan_ke" min="1" value="<?= (int) $meeting['pertemuan_ke'] ?>" required>
                                </div>
                                <div>
                                    <label for="edit-tanggal-<?= (int) $meetingId ?>">Tanggal</label>
                                    <input id="edit-tanggal-<?= (int) $meetingId ?>" type="date" name="tanggal_pertemuan" value="<?= h($meeting['tanggal_pertemuan']) ?>" required>
                                </div>
                            </div>
                            <label for="edit-topik-<?= (int) $meetingId ?>">Topik bahasan</label>
                            <input id="edit-topik-<?= (int) $meetingId ?>" type="text" name="topik_bahasan" value="<?= h($meeting['topik_bahasan']) ?>" maxlength="150" required>
                            <div class="dialog-actions">
                                <button class="detail-button secondary-button" type="button" data-dialog-close="meeting-edit-dialog">Batal</button>
                                <button class="detail-button" type="submit">Simpan</button>
                            </div>
                        </form>
                        <form action="pertemuan_proses.php" method="post" onsubmit="return confirm('Hapus pertemuan dan seluruh data terkait?')" style="margin-top: 12px;">
                            <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                            <input type="hidden" name="action" value="delete_meeting">
                            <input type="hidden" name="id_kelas" value="<?= (int) $classId ?>">
                            <input type="hidden" name="id_pertemuan" value="<?= (int) $meetingId ?>">
                            <button class="detail-button danger-button" type="submit">Hapus Pertemuan</button>
                        </form>
                    </dialog>

                    <dialog class="detail-dialog" id="material-add-dialog" aria-labelledby="material-add-title">
                        <form action="pertemuan_proses.php" method="post" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                            <input type="hidden" name="action" value="add_material">
                            <input type="hidden" name="id_kelas" value="<?= (int) $classId ?>">
                            <input type="hidden" name="id_pertemuan" value="<?= (int) $meetingId ?>">
                            <h2 id="material-add-title">Tambah Bahan Ajar</h2>
                            <label for="judul-materi-<?= (int) $meetingId ?>">Judul materi</label>
                            <input id="judul-materi-<?= (int) $meetingId ?>" type="text" name="judul_materi" maxlength="150" required>
                            <label for="file-materi-<?= (int) $meetingId ?>">File materi (maksimal 10 MB)</label>
                            <input id="file-materi-<?= (int) $meetingId ?>" type="file" name="file_materi" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip" required>
                            <div class="dialog-actions">
                                <button class="detail-button secondary-button" type="button" data-dialog-close="material-add-dialog">Batal</button>
                                <button class="detail-button" type="submit">Unggah Materi</button>
                            </div>
                        </form>
                    </dialog>

                    <dialog class="detail-dialog" id="task-add-dialog" aria-labelledby="task-add-title">
                        <form action="pertemuan_proses.php" method="post">
                            <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                            <input type="hidden" name="action" value="add_task">
                            <input type="hidden" name="id_kelas" value="<?= (int) $classId ?>">
                            <input type="hidden" name="id_pertemuan" value="<?= (int) $meetingId ?>">
                            <h2 id="task-add-title">Tambah Tugas Baru</h2>
                            <label for="judul-tugas-<?= (int) $meetingId ?>">Judul tugas</label>
                            <input id="judul-tugas-<?= (int) $meetingId ?>" type="text" name="judul_tugas" maxlength="150" required>
                            <label for="instruksi-<?= (int) $meetingId ?>">Instruksi</label>
                            <textarea id="instruksi-<?= (int) $meetingId ?>" name="instruksi"></textarea>
                            <label for="tenggat-<?= (int) $meetingId ?>">Tenggat waktu</label>
                            <input id="tenggat-<?= (int) $meetingId ?>" type="datetime-local" name="tenggat_waktu" required>
                            <div class="dialog-actions">
                                <button class="detail-button secondary-button" type="button" data-dialog-close="task-add-dialog">Batal</button>
                                <button class="detail-button" type="submit">Buat Tugas</button>
                            </div>
                        </form>
                    </dialog>
                <?php endif; ?>
            </div>
        </main>

        <footer class="visually-hidden">EduSpace, Portal akademik</footer>
    </div>

    <dialog class="detail-dialog" id="silabus-edit-dialog" aria-labelledby="silabus-edit-title">
        <form action="pertemuan_proses.php" method="post">
            <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
            <input type="hidden" name="action" value="save_silabus">
            <input type="hidden" name="id_kelas" value="<?= (int) $classId ?>">
            <h2 id="silabus-edit-title">Edit RPS / Silabus</h2>
            <label for="deskripsi">Deskripsi mata kuliah</label>
            <textarea id="deskripsi" name="deskripsi_mk"><?= h((string) $silabus['deskripsi_mk']) ?></textarea>
            <label for="capaian">Capaian pembelajaran</label>
            <textarea id="capaian" name="capaian_pembelajaran"><?= h((string) $silabus['capaian_pembelajaran']) ?></textarea>
            <div class="dialog-actions">
                <button class="detail-button secondary-button" type="button" data-dialog-close="silabus-edit-dialog">Batal</button>
                <button class="detail-button" type="submit">Simpan silabus</button>
            </div>
        </form>
    </dialog>

    <dialog class="detail-dialog" id="silabus-view-dialog" aria-labelledby="silabus-view-title">
        <form method="dialog">
            <h2 id="silabus-view-title">RPS / Silabus</h2>
            <h3>Deskripsi mata kuliah</h3>
            <p><?= trim((string) $silabus['deskripsi_mk']) !== '' ? nl2br(h((string) $silabus['deskripsi_mk'])) : 'Deskripsi mata kuliah belum diisi.' ?></p>
            <h3>Capaian pembelajaran</h3>
            <p><?= trim((string) $silabus['capaian_pembelajaran']) !== '' ? nl2br(h((string) $silabus['capaian_pembelajaran'])) : 'Capaian pembelajaran belum diisi.' ?></p>
            <div class="dialog-actions">
                <button class="detail-button" type="submit">Tutup</button>
            </div>
        </form>
    </dialog>

    <dialog class="detail-dialog" id="meeting-add-dialog" aria-labelledby="meeting-add-title">
        <form action="pertemuan_proses.php" method="post">
            <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
            <input type="hidden" name="action" value="add_meeting">
            <input type="hidden" name="id_kelas" value="<?= (int) $classId ?>">
            <h2 id="meeting-add-title">Tambah Pertemuan</h2>
            <div class="form-grid">
                <div>
                    <label for="pertemuan-ke">Nomor pertemuan</label>
                    <input id="pertemuan-ke" type="number" name="pertemuan_ke" min="1" required>
                </div>
                <div>
                    <label for="tanggal">Tanggal</label>
                    <input id="tanggal" type="date" name="tanggal_pertemuan" required>
                </div>
            </div>
            <label for="topik">Topik bahasan</label>
            <input id="topik" type="text" name="topik_bahasan" maxlength="150" required>
            <div class="dialog-actions">
                <button class="detail-button secondary-button" type="button" data-dialog-close="meeting-add-dialog">Batal</button>
                <button class="detail-button" type="submit">Tambah pertemuan</button>
            </div>
        </form>
    </dialog>

    <script>
        document.querySelectorAll('[data-dialog-open]').forEach((button) => {
            button.addEventListener('click', () => {
                document.getElementById(button.dataset.dialogOpen).showModal();
            });
        });

        document.querySelectorAll('[data-dialog-close]').forEach((button) => {
            button.addEventListener('click', () => {
                document.getElementById(button.dataset.dialogClose).close();
            });
        });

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

        document.addEventListener('submit', (event) => {
            if (event.target instanceof HTMLFormElement && event.target.method === 'dialog') return;
            const status = document.getElementById('loading-status');
            status.textContent = 'Memproses perubahan...';
            status.hidden = false;
        });
    </script>
</body>
</html>
