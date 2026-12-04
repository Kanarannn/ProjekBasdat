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
            <a class="teacher-brand" href="dashboard.php" aria-label="EduSpace, halaman utama guru">
                <svg class="brand-mark" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle cx="12" cy="12" r="3.2" stroke="currentColor" stroke-width="2"/>
                    <path d="M12 2v3.5M12 18.5V22M2 12h3.5M18.5 12H22M4.93 4.93l2.47 2.47m9.2 9.2 2.47 2.47m0-14.14-2.47 2.47m-9.2 9.2-2.47 2.47" stroke="currentColor" stroke-width="2.1" stroke-linecap="round"/>
                </svg>
                <span>EduSpace</span>
            </a>

            <nav class="teacher-navigation" aria-label="Navigasi guru">
                <a class="navigation-link is-active" href="dashboard.php" aria-current="page">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M3 5.5c3.1-.9 6.1-.4 9 1.4v13c-2.9-1.8-5.9-2.3-9-1.4v-13Zm18 0c-3.1-.9-6.1-.4-9 1.4v13c2.9-1.8 5.9-2.3 9-1.4v-13Z" fill="currentColor"/>
                    </svg>
                    <span>Daftar Kelas</span>
                </a>
            </nav>

            <div class="teacher-profile">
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

        <main class="teacher-main">
            <div class="teacher-topbar" aria-hidden="true"></div>
            <section class="page-content" aria-labelledby="page-title">
                <header class="page-heading">
                    <h1 id="page-title">Daftar Kelas</h1>
                    <p>Pilih kelas untuk mengelola Silabus (RPS), pertemuan, bahan ajar, tugas, dan mengisi presensi siswa.</p>
                </header>

                <?php if (!$teacher): ?>
                    <p class="notice notice-error" role="alert">Profil guru belum ditemukan. Hubungi administrator untuk melengkapi data akun Anda.</p>
                <?php elseif (!$classes): ?>
                    <p class="notice notice-empty">Belum ada kelas yang ditugaskan kepada Anda.</p>
                <?php else: ?>
                    <div class="class-grid">
                        <?php foreach ($classes as $class): ?>
                            <article class="class-card">
                                <span class="class-credits"><?= (int) $class['sks'] ?> SKS</span>
                                <h2><?= h($class['nama_kelas']) ?> - <?= h($class['nama_matkul']) ?></h2>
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
    </div>
</body>
</html>
