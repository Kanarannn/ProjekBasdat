<?php
session_start();

if (!isset($_SESSION['id_user'], $_SESSION['role'])) {
    header('Location: ../index.php?pesan=belum_login');
    exit;
}

$role = strtolower((string) $_SESSION['role']);
if (!in_array($role, ['guru', 'dosen'], true)) {
    header('Location: ../index.php?pesan=akses_ditolak');
    exit;
}

if (!isset($_SESSION['logout_token']) || !is_string($_SESSION['logout_token'])) {
    $_SESSION['logout_token'] = bin2hex(random_bytes(32));
}
$logoutToken = (string) $_SESSION['logout_token'];

require_once __DIR__ . '/../config/koneksi.php';

$userId = (int) $_SESSION['id_user'];
$profileStmt = mysqli_prepare(
    $conn,
    'SELECT id_dosen, nama_dosen, jabatan FROM dosen WHERE id_user = ? LIMIT 1'
);
mysqli_stmt_bind_param($profileStmt, 'i', $userId);
mysqli_stmt_execute($profileStmt);
$teacher = mysqli_fetch_assoc(mysqli_stmt_get_result($profileStmt));
mysqli_stmt_close($profileStmt);

$classes = [];
if ($teacher) {
    $teacherId = (string) $teacher['id_dosen'];
    $classesStmt = mysqli_prepare(
        $conn,
        "SELECT
            k.id_kelas,
            k.nama_kelas,
            m.nama_matkul,
            m.sks
        FROM kelas k
        INNER JOIN mata_kuliah m ON m.kode_matkul = k.kode_matkul
        WHERE k.id_dosen = ?
        ORDER BY m.nama_matkul ASC, k.nama_kelas ASC"
    );
    mysqli_stmt_bind_param($classesStmt, 's', $teacherId);
    mysqli_stmt_execute($classesStmt);
    $classesResult = mysqli_stmt_get_result($classesStmt);
    while ($class = mysqli_fetch_assoc($classesResult)) {
        $classes[] = $class;
    }
    mysqli_stmt_close($classesStmt);
}

$teacherName = $teacher['nama_dosen']
    ?? $_SESSION['nama_lengkap']
    ?? $_SESSION['username']
    ?? 'Guru';
$teacherRole = $teacher['jabatan'] ?? 'Guru';

$activeTermLabel = 'TA 2026/2027 • Semester Ganjil';
$termStmt = mysqli_prepare($conn, "SELECT tahun_ajaran, semester FROM tahun_akademik WHERE status_aktif = 'Aktif' LIMIT 1");
if ($termStmt && mysqli_stmt_execute($termStmt)) {
    $termRow = mysqli_fetch_assoc(mysqli_stmt_get_result($termStmt));
    if ($termRow) {
        $activeTermLabel = 'TA ' . $termRow['tahun_ajaran'] . ' • Semester ' . $termRow['semester'];
    }
    mysqli_stmt_close($termStmt);
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Kelas - EduSpace</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/teacher.css">
</head>
<body>
    <div class="teacher-shell">
        <aside class="teacher-sidebar">
            <a class="teacher-brand" href="dashboard.php">
                <img src="../assets/images/login/eduspace-logo.svg" alt="" width="30" height="30">
                <span>EduSpace</span>
            </a>
            <nav class="teacher-navigation" aria-label="Navigasi guru">
                <a class="navigation-link is-active" href="dashboard.php" aria-current="page">
                    <img src="../assets/images/teacher/book.svg" alt="" width="26" height="23">
                    <span>Daftar Kelas</span>
                </a>
            </nav>

            <div class="teacher-profile">
                <img class="sidebar-divider" src="../assets/images/teacher/sidebar-divider.svg" alt="" width="201" height="1">
                <span class="profile-label">PORTAL GURU</span>
                <span class="profile-name"><?= h($teacherName) ?></span>
                <span class="profile-role"><?= h($teacherRole) ?></span>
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
                <span><?= h($activeTermLabel) ?></span>
            </div>
        </header>

        <main class="teacher-main">
            <section class="page-content" aria-labelledby="page-title">
                <header class="page-heading">
                    <h1 id="page-title">Daftar Kelas</h1>
                    <p>Pilih kelas untuk mengelola Silabus (RPS), pertemuan, bahan ajar, tugas, dan mengisi presensi siswa.</p>
                </header>
                <p id="loading-status" class="notice notice-loading" role="status" aria-live="polite" hidden></p>

                <?php if (!$teacher): ?>
                    <p class="notice notice-error" role="alert">Profil guru belum ditemukan. Hubungi administrator untuk melengkapi data akun Anda.</p>
                <?php elseif (!$classes): ?>
                    <p class="notice notice-empty">Belum ada kelas yang ditugaskan kepada Anda. Hubungi administrator untuk mendapatkan kelas.</p>
                <?php else: ?>
                    <div class="class-grid">
                        <?php foreach ($classes as $class): ?>
                            <article class="class-card">
                                <span class="class-credits"><?= (int) $class['sks'] ?> SKS</span>
                                <h2><?= h($class['nama_kelas']) ?> - <?= h($class['nama_matkul']) ?></h2>
                                <img class="class-card-divider" src="../assets/images/teacher/card-divider.svg" alt="" width="416" height="1">
                                <p class="class-instructor"><?= h($teacherName) ?></p>
                                <a class="class-action" href="kelas_detail.php?id_kelas=<?= urlencode((string) $class['id_kelas']) ?>">
                                    Buka Kelas
                                </a>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </main>
        <footer class="visually-hidden">EduSpace · Portal akademik</footer>
    </div>
    <script>
        const loadingStatus = document.getElementById('loading-status');
        document.querySelectorAll('.class-action').forEach((link) => {
            link.addEventListener('click', () => {
                loadingStatus.textContent = 'Membuka kelas...';
                loadingStatus.hidden = false;
            });
        });
    </script>
</body>
</html>
