<?php

session_start();
require_once __DIR__ . '/../config/auth_check.php';
require_role(['mahasiswa', 'siswa']);
require_once __DIR__ . '/../config/koneksi.php';

$student = null;
$classes = [];
$availableClasses = [];
$activeTermLabel = 'TA 2026/2027 • Semester Ganjil';
$dataError = false;

try {
    $termStmt = mysqli_prepare($conn, "SELECT tahun_ajaran, semester FROM tahun_akademik WHERE status_aktif = 'Aktif' LIMIT 1");
    if ($termStmt && mysqli_stmt_execute($termStmt)) {
        $termRow = mysqli_fetch_assoc(mysqli_stmt_get_result($termStmt));
        if ($termRow) {
            $activeTermLabel = 'TA ' . $termRow['tahun_ajaran'] . ' • Semester ' . $termRow['semester'];
        }
        mysqli_stmt_close($termStmt);
    }

    $studentStmt = mysqli_prepare($conn, 'SELECT nim, nama_mahasiswa, kode_jurusan FROM mahasiswa WHERE id_user = ? LIMIT 1');
    mysqli_stmt_bind_param($studentStmt, 'i', $_SESSION['id_user']);
    mysqli_stmt_execute($studentStmt);
    $student = mysqli_fetch_assoc(mysqli_stmt_get_result($studentStmt));
    mysqli_stmt_close($studentStmt);

    if ($student) {
        $nim = (string) $student['nim'];
        $classesStmt = mysqli_prepare(
            $conn,
            'SELECT k.id_kelas, k.nama_kelas, mk.kode_matkul, mk.nama_matkul, mk.sks,
                    d.nama_dosen, pk.tanggal_gabung
             FROM peserta_kelas pk
             INNER JOIN kelas k ON k.id_kelas = pk.id_kelas
             INNER JOIN mata_kuliah mk ON mk.kode_matkul = k.kode_matkul
             INNER JOIN dosen d ON d.id_dosen = k.id_dosen
             WHERE pk.nim = ?
             ORDER BY mk.nama_matkul, k.nama_kelas'
        );
        mysqli_stmt_bind_param($classesStmt, 's', $nim);
        mysqli_stmt_execute($classesStmt);
        $classesResult = mysqli_stmt_get_result($classesStmt);
        while ($row = mysqli_fetch_assoc($classesResult)) {
            $classes[] = $row;
        }
        mysqli_stmt_close($classesStmt);

        $availableStmt = mysqli_prepare(
            $conn,
            'SELECT k.id_kelas, k.nama_kelas, mk.kode_matkul, mk.nama_matkul, mk.sks, d.nama_dosen
             FROM kelas k
             INNER JOIN mata_kuliah mk ON mk.kode_matkul = k.kode_matkul
             INNER JOIN dosen d ON d.id_dosen = k.id_dosen
             WHERE NOT EXISTS (
                 SELECT 1 FROM peserta_kelas pk WHERE pk.id_kelas = k.id_kelas AND pk.nim = ?
             )
             ORDER BY mk.nama_matkul, k.nama_kelas'
        );
        mysqli_stmt_bind_param($availableStmt, 's', $nim);
        mysqli_stmt_execute($availableStmt);
        $availableResult = mysqli_stmt_get_result($availableStmt);
        while ($row = mysqli_fetch_assoc($availableResult)) {
            $availableClasses[] = $row;
        }
        mysqli_stmt_close($availableStmt);
    }
} catch (mysqli_sql_exception $exception) {
    error_log('Student dashboard query failed: ' . $exception->getMessage());
    http_response_code(500);
    $dataError = true;
}

if (!$student && !$dataError) {
    http_response_code(404);
    exit('Profil mahasiswa belum tersedia.');
}

$studentName = (string) ($student['nama_mahasiswa'] ?? $_SESSION['nama_lengkap'] ?? $_SESSION['username'] ?? 'Mahasiswa');
$studentNim = (string) ($student['nim'] ?? $_SESSION['nim'] ?? '');
$studentJurusan = (string) ($student['kode_jurusan'] ?? $_SESSION['kode_jurusan'] ?? '');
$messages = [
    'sukses' => 'Anda sudah bergabung ke kelas.',
    'gagal' => 'Permintaan gagal. Periksa data lalu coba lagi.',
    'sudah_terdaftar' => 'Anda sudah terdaftar di kelas tersebut.',
];
$message = $messages[$_GET['pesan'] ?? ''] ?? '';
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
    <title>Daftar kelas mahasiswa | EduSpace</title>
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
                <a class="navigation-link is-active" href="dashboard.php" aria-current="page">
                    <img src="../assets/images/student/book.svg" alt="" width="26" height="23">
                    <span>Kelas</span>
                </a>
            </nav>
            <div class="student-profile">
                <img class="profile-divider" src="../assets/images/student/sidebar-divider.svg" alt="" width="201" height="1">
                <span class="profile-label">PORTAL MAHASISWA</span>
                <strong class="profile-name"><?= h($studentName) ?></strong>
                <?php if ($studentNim !== ''): ?>
                    <span class="profile-role">NIM: <?= h($studentNim) ?><?= $studentJurusan !== '' ? ' • ' . h($studentJurusan) : '' ?></span>
                <?php endif; ?>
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
                <header class="page-heading">
                    <h1 id="page-title">Daftar Kelas Anda</h1>
                    <p>Pilih kelas untuk mengakses Silabus (RPS), mengunduh materi, mengumpulkan tugas, dan melihat status presensi.</p>
                </header>

                <p id="loading-status" class="notice notice-info" role="status" aria-live="polite" hidden></p>
                <?php if ($message !== ''): ?>
                    <p class="notice notice-info" role="status"><?= h($message) ?></p>
                <?php endif; ?>
                <?php if ($dataError): ?>
                    <p class="notice notice-error" role="alert">Data kelas gagal dimuat. Muat ulang halaman, lalu hubungi pengelola jika masalah berlanjut.</p>
                <?php else: ?>
                    <section class="class-section" aria-labelledby="enrolled-title">
                        <div class="section-heading">
                            <h2 id="enrolled-title">Kelas yang Diikuti</h2>
                        </div>
                        <?php if ($classes === []): ?>
                            <p class="empty-state">Anda belum mengikuti kelas. Pilih kelas yang tersedia di bawah untuk melihat materi dan tugas.</p>
                        <?php else: ?>
                            <div class="class-grid">
                                <?php foreach ($classes as $class): ?>
                                    <article class="class-card">
                                        <div class="class-card-meta">
                                            <span class="class-code">Bergabung: <?= h($class['tanggal_gabung']) ?></span>
                                            <span class="class-sks"><?= (int) $class['sks'] ?> SKS</span>
                                        </div>
                                        <h3><?= h($class['kode_matkul']) ?> - <?= h($class['nama_matkul']) ?></h3>
                                        <p class="class-name">Kelas <?= h($class['nama_kelas']) ?></p>
                                        <hr class="class-divider">
                                        <p class="class-instructor"><?= h($class['nama_dosen']) ?></p>
                                        <a class="primary-link" href="gabung_kelas.php?id_kelas=<?= (int) $class['id_kelas'] ?>">Buka Kelas</a>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>

                    <section class="class-section available-section" aria-labelledby="available-title">
                        <div class="section-heading">
                            <h2 id="available-title">Kelas yang Tersedia</h2>
                        </div>
                        <?php if ($availableClasses === []): ?>
                            <p class="empty-state">Tidak ada kelas lain yang tersedia untuk diikuti.</p>
                        <?php else: ?>
                            <div class="class-grid">
                                <?php foreach ($availableClasses as $class): ?>
                                    <article class="class-card available-card">
                                        <div class="class-card-meta">
                                            <span class="class-code"><?= h($class['kode_matkul']) ?></span>
                                            <span class="class-sks"><?= (int) $class['sks'] ?> SKS</span>
                                        </div>
                                        <h3><?= h($class['kode_matkul']) ?> - <?= h($class['nama_matkul']) ?></h3>
                                        <p class="class-name">Kelas <?= h($class['nama_kelas']) ?></p>
                                        <hr class="class-divider">
                                        <p class="class-instructor"><?= h($class['nama_dosen']) ?></p>
                                        <form class="join-form" action="gabung_kelas.php" method="post" data-loading="true">
                                            <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                                            <input type="hidden" name="action" value="join">
                                            <input type="hidden" name="id_kelas" value="<?= (int) $class['id_kelas'] ?>">
                                            <button class="primary-button" type="submit">Gabung Kelas</button>
                                        </form>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>
                <?php endif; ?>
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
