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
require_once __DIR__ . '/../config/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token();

    $action = (string) ($_POST['aksi'] ?? '');

    if ($action === 'tambah_ta') {
        $tahunAjaran = trim((string) ($_POST['tahun_ajaran'] ?? ''));
        $semester = (string) ($_POST['semester'] ?? '');
        $statusAktif = isset($_POST['status_aktif']) ? 'Aktif' : 'Nonaktif';

        if (
            !preg_match('/^\d{4}\/\d{4}$/', $tahunAjaran)
            || !in_array($semester, ['Ganjil', 'Genap'], true)
        ) {
            header('Location: dashboard.php?status=data_tidak_valid');
            exit;
        }

        $duplicateStmt = mysqli_prepare(
            $conn,
            'SELECT id_tahun_akademik FROM tahun_akademik
             WHERE tahun_ajaran = ? AND semester = ? LIMIT 1'
        );
        mysqli_stmt_bind_param($duplicateStmt, 'ss', $tahunAjaran, $semester);
        mysqli_stmt_execute($duplicateStmt);
        $duplicate = mysqli_fetch_assoc(mysqli_stmt_get_result($duplicateStmt));
        mysqli_stmt_close($duplicateStmt);

        if ($duplicate) {
            header('Location: dashboard.php?status=duplikat');
            exit;
        }

        if ($statusAktif === 'Aktif') {
            mysqli_begin_transaction($conn);
            try {
                $deactivateStmt = mysqli_prepare(
                    $conn,
                    "UPDATE tahun_akademik SET status_aktif = 'Nonaktif'"
                );
                mysqli_stmt_execute($deactivateStmt);
                mysqli_stmt_close($deactivateStmt);

                $insertStmt = mysqli_prepare(
                    $conn,
                    'INSERT INTO tahun_akademik (tahun_ajaran, semester, status_aktif)
                     VALUES (?, ?, ?)'
                );
                mysqli_stmt_bind_param($insertStmt, 'sss', $tahunAjaran, $semester, $statusAktif);
                mysqli_stmt_execute($insertStmt);
                mysqli_stmt_close($insertStmt);
                mysqli_commit($conn);
                header('Location: dashboard.php?status=tambah_sukses');
                exit;
            } catch (Throwable $exception) {
                mysqli_rollback($conn);
                error_log($exception->getMessage());
                header('Location: dashboard.php?status=gagal');
                exit;
            }
        }

        try {
            $insertStmt = mysqli_prepare(
                $conn,
                'INSERT INTO tahun_akademik (tahun_ajaran, semester, status_aktif)
                 VALUES (?, ?, ?)'
            );
            mysqli_stmt_bind_param($insertStmt, 'sss', $tahunAjaran, $semester, $statusAktif);
            mysqli_stmt_execute($insertStmt);
            mysqli_stmt_close($insertStmt);
            header('Location: dashboard.php?status=tambah_sukses');
            exit;
        } catch (Throwable $exception) {
            error_log($exception->getMessage());
            header('Location: dashboard.php?status=gagal');
            exit;
        }
    }

    if ($action === 'aktifkan_ta') {
        $termId = filter_var($_POST['id_tahun_akademik'] ?? null, FILTER_VALIDATE_INT);
        if (!$termId || $termId < 1) {
            header('Location: dashboard.php?status=data_tidak_valid');
            exit;
        }

        mysqli_begin_transaction($conn);
        try {
            $targetStmt = mysqli_prepare(
                $conn,
                'SELECT id_tahun_akademik FROM tahun_akademik
                 WHERE id_tahun_akademik = ? LIMIT 1'
            );
            mysqli_stmt_bind_param($targetStmt, 'i', $termId);
            mysqli_stmt_execute($targetStmt);
            $target = mysqli_fetch_assoc(mysqli_stmt_get_result($targetStmt));
            mysqli_stmt_close($targetStmt);

            if (!$target) {
                mysqli_rollback($conn);
                header('Location: dashboard.php?status=data_tidak_valid');
                exit;
            }

            $deactivateStmt = mysqli_prepare(
                $conn,
                "UPDATE tahun_akademik SET status_aktif = 'Nonaktif'"
            );
            mysqli_stmt_execute($deactivateStmt);
            mysqli_stmt_close($deactivateStmt);

            $activateStmt = mysqli_prepare(
                $conn,
                "UPDATE tahun_akademik SET status_aktif = 'Aktif'
                 WHERE id_tahun_akademik = ?"
            );
            mysqli_stmt_bind_param($activateStmt, 'i', $termId);
            mysqli_stmt_execute($activateStmt);
            mysqli_stmt_close($activateStmt);

            mysqli_commit($conn);
            header('Location: dashboard.php?status=aktif_sukses');
            exit;
        } catch (Throwable $exception) {
            mysqli_rollback($conn);
            error_log($exception->getMessage());
            header('Location: dashboard.php?status=gagal');
            exit;
        }
    }

    if ($action === 'hapus_ta') {
        $termId = filter_var($_POST['id_tahun_akademik'] ?? null, FILTER_VALIDATE_INT);
        if (!$termId || $termId < 1) {
            header('Location: dashboard.php?status=data_tidak_valid');
            exit;
        }

        mysqli_begin_transaction($conn);
        try {
            $usageStmt = mysqli_prepare(
                $conn,
                'SELECT COUNT(*) AS jumlah_kelas FROM kelas
                 WHERE id_tahun_akademik = ?'
            );
            mysqli_stmt_bind_param($usageStmt, 'i', $termId);
            mysqli_stmt_execute($usageStmt);
            $usage = mysqli_fetch_assoc(mysqli_stmt_get_result($usageStmt));
            mysqli_stmt_close($usageStmt);

            if ((int) ($usage['jumlah_kelas'] ?? 0) > 0) {
                mysqli_rollback($conn);
                header('Location: dashboard.php?status=dipakai');
                exit;
            }

            $deleteStmt = mysqli_prepare(
                $conn,
                'DELETE FROM tahun_akademik WHERE id_tahun_akademik = ?'
            );
            mysqli_stmt_bind_param($deleteStmt, 'i', $termId);
            mysqli_stmt_execute($deleteStmt);
            mysqli_stmt_close($deleteStmt);
            mysqli_commit($conn);
            header('Location: dashboard.php?status=hapus_sukses');
            exit;
        } catch (Throwable $exception) {
            mysqli_rollback($conn);
            error_log($exception->getMessage());
            header('Location: dashboard.php?status=gagal');
            exit;
        }
    }

    header('Location: dashboard.php?status=data_tidak_valid');
    exit;
}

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

$activeTermLabel = 'Belum ada tahun akademik aktif';
$activeTermFound = false;
$termStmt = mysqli_prepare($conn, "SELECT tahun_ajaran, semester FROM tahun_akademik WHERE status_aktif = 'Aktif' LIMIT 1");
if ($termStmt && mysqli_stmt_execute($termStmt)) {
    $termRow = mysqli_fetch_assoc(mysqli_stmt_get_result($termStmt));
    if ($termRow) {
        $activeTermLabel = 'TA ' . $termRow['tahun_ajaran'] . ' • Semester ' . $termRow['semester'];
        $activeTermFound = true;
    }
    mysqli_stmt_close($termStmt);
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$academicTerms = [];
$termsStmt = mysqli_prepare(
    $conn,
    'SELECT id_tahun_akademik, tahun_ajaran, semester, status_aktif
     FROM tahun_akademik
     ORDER BY id_tahun_akademik DESC'
);
if ($termsStmt && mysqli_stmt_execute($termsStmt)) {
    $termsResult = mysqli_stmt_get_result($termsStmt);
    while ($term = mysqli_fetch_assoc($termsResult)) {
        $academicTerms[] = $term;
    }
    mysqli_stmt_close($termsStmt);
}

$csrfToken = csrf_token();

$notice = match ($_GET['status'] ?? '') {
    'tambah_sukses' => ['success', 'Tahun akademik berhasil ditambahkan.'],
    'aktif_sukses' => ['success', 'Periode aktif berhasil diperbarui.'],
    'hapus_sukses' => ['success', 'Tahun akademik berhasil dihapus.'],
    'duplikat' => ['error', 'Kombinasi tahun ajaran dan semester sudah ada.'],
    'dipakai' => ['warning', 'Tahun akademik tidak dapat dihapus karena masih memiliki kelas terdaftar.'],
    'data_tidak_valid' => ['error', 'Data tahun akademik tidak valid. Gunakan format 2026/2027.'],
    'gagal' => ['error', 'Operasi tahun akademik gagal. Periksa data dan coba lagi.'],
    default => null,
};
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
            <div class="dashboard-toolbar">
                <div class="status-pill<?= $activeTermFound ? '' : ' status-pill-empty' ?>" aria-label="Tahun akademik aktif">
                    <span class="status-dot" aria-hidden="true"></span>
                    <span><?= h($activeTermLabel) ?></span>
                </div>
                <button class="academic-manager-button" id="open-academic-modal" type="button" aria-haspopup="dialog" aria-controls="academic-modal">
                    Kelola Tahun Akademik
                </button>
            </div>
        </header>

        <main class="teacher-main">
            <section class="page-content" aria-labelledby="page-title">
                <header class="page-heading">
                    <h1 id="page-title">Daftar Kelas</h1>
                    <p>Pilih kelas untuk mengelola Silabus (RPS), pertemuan, bahan ajar, tugas, dan mengisi presensi siswa.</p>
                </header>
                <p id="loading-status" class="notice notice-loading" role="status" aria-live="polite" hidden></p>
                <?php if ($notice): ?>
                    <p class="notice notice-<?= h($notice[0]) ?>" role="status" aria-live="polite">
                        <?= h($notice[1]) ?>
                    </p>
                <?php endif; ?>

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

    <div class="academic-modal-backdrop" id="academic-modal" hidden>
        <section class="academic-modal" role="dialog" aria-modal="true" aria-labelledby="academic-modal-title" tabindex="-1">
            <header class="academic-modal-header">
                <div>
                    <p class="academic-modal-kicker">Pengaturan periode</p>
                    <h2 id="academic-modal-title">Kelola Tahun Akademik</h2>
                </div>
                <button class="academic-modal-close" id="close-academic-modal" type="button" aria-label="Tutup modal">
                    <span aria-hidden="true">×</span>
                </button>
            </header>

            <div class="academic-modal-body">
                <section class="academic-add-panel" aria-labelledby="academic-add-title">
                    <h3 id="academic-add-title">Tambah tahun akademik</h3>
                    <form class="academic-add-form" action="dashboard.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                        <input type="hidden" name="aksi" value="tambah_ta">
                        <div class="academic-field">
                            <label for="tahun_ajaran">Tahun ajaran</label>
                            <input id="tahun_ajaran" name="tahun_ajaran" type="text" placeholder="2026/2027" pattern="[0-9]{4}/[0-9]{4}" required>
                        </div>
                        <div class="academic-field">
                            <label for="semester">Semester</label>
                            <select id="semester" name="semester" required>
                                <option value="Ganjil">Ganjil</option>
                                <option value="Genap">Genap</option>
                            </select>
                        </div>
                        <label class="academic-active-check" for="status_aktif">
                            <input id="status_aktif" name="status_aktif" type="checkbox">
                            <span>Jadikan periode aktif</span>
                        </label>
                        <button class="academic-submit" type="submit">Tambah Tahun Akademik</button>
                    </form>
                </section>

                <section class="academic-list-panel" aria-labelledby="academic-list-title">
                    <h3 id="academic-list-title">Daftar tahun akademik</h3>
                    <?php if (!$academicTerms): ?>
                        <p class="academic-empty">Belum ada tahun akademik.</p>
                    <?php else: ?>
                        <div class="academic-table-wrap">
                            <table class="academic-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Tahun Ajaran</th>
                                        <th scope="col">Semester</th>
                                        <th scope="col">Status</th>
                                        <th scope="col">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($academicTerms as $term): ?>
                                        <tr>
                                            <td data-label="Tahun Ajaran"><?= h($term['tahun_ajaran']) ?></td>
                                            <td data-label="Semester"><?= h($term['semester']) ?></td>
                                            <td data-label="Status">
                                                <span class="term-status term-status-<?= $term['status_aktif'] === 'Aktif' ? 'active' : 'inactive' ?>">
                                                    <?= h($term['status_aktif']) ?>
                                                </span>
                                            </td>
                                            <td data-label="Aksi">
                                                <div class="academic-row-actions">
                                                    <?php if ($term['status_aktif'] !== 'Aktif'): ?>
                                                        <form action="dashboard.php" method="post">
                                                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                                            <input type="hidden" name="aksi" value="aktifkan_ta">
                                                            <input type="hidden" name="id_tahun_akademik" value="<?= (int) $term['id_tahun_akademik'] ?>">
                                                            <button class="term-action term-action-activate" type="submit">Aktifkan</button>
                                                        </form>
                                                    <?php endif; ?>
                                                    <form action="dashboard.php" method="post" class="academic-delete-form">
                                                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                                        <input type="hidden" name="aksi" value="hapus_ta">
                                                        <input type="hidden" name="id_tahun_akademik" value="<?= (int) $term['id_tahun_akademik'] ?>">
                                                        <button class="term-action term-action-delete" type="submit" data-confirm="Hapus tahun akademik ini?">Hapus</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </section>
            </div>
        </section>
    </div>

    <script>
        const loadingStatus = document.getElementById('loading-status');
        document.querySelectorAll('.class-action').forEach((link) => {
            link.addEventListener('click', () => {
                loadingStatus.textContent = 'Membuka kelas...';
                loadingStatus.hidden = false;
            });
        });

        const modal = document.getElementById('academic-modal');
        const modalPanel = modal.querySelector('.academic-modal');
        const openModalButton = document.getElementById('open-academic-modal');
        const closeModalButton = document.getElementById('close-academic-modal');
        let previouslyFocused = null;

        function openAcademicModal() {
            previouslyFocused = document.activeElement;
            modal.hidden = false;
            document.body.classList.add('academic-modal-open');
            modalPanel.focus();
        }

        function closeAcademicModal() {
            modal.hidden = true;
            document.body.classList.remove('academic-modal-open');
            if (previouslyFocused) {
                previouslyFocused.focus();
            }
        }

        openModalButton.addEventListener('click', openAcademicModal);
        closeModalButton.addEventListener('click', closeAcademicModal);
        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                closeAcademicModal();
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.hidden) {
                closeAcademicModal();
            }
            if (event.key === 'Tab' && !modal.hidden) {
                const focusable = modalPanel.querySelectorAll('button:not([disabled]), input:not([disabled]), select:not([disabled]), [href]');
                if (!focusable.length) {
                    return;
                }
                const first = focusable[0];
                const last = focusable[focusable.length - 1];
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            }
        });
        document.querySelectorAll('.academic-delete-form').forEach((form) => {
            form.addEventListener('submit', (event) => {
                const button = form.querySelector('[data-confirm]');
                if (!window.confirm(button.dataset.confirm)) {
                    event.preventDefault();
                }
            });
        });
    </script>
</body>
</html>
