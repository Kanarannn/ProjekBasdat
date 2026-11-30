<?php
session_start();

// Hubungkan ke database (mendukung posisi di config/koneksi.php maupun sejajar di koneksi.php)
if (file_exists(__DIR__ . '/config/koneksi.php')) {
    require_once __DIR__ . '/config/koneksi.php';
} else {
    require_once __DIR__ . '/koneksi.php';
}

// 1. Jika user sudah login, langsung arahkan ke dashboard sesuai role
if (isset($_SESSION['id_user']) && isset($_SESSION['role'])) {
    if (in_array($_SESSION['role'], ['guru', 'dosen'])) {
        header("Location: dosen/dashboard.php");
        exit;
    } else {
        header("Location: mahasiswa/dashboard.php");
        exit;
    }
}

$error_msg     = '';
$success_msg   = '';
$selected_role = $_POST['role'] ?? 'guru';
$username_val  = $_POST['username_email'] ?? '';

// 2. Tangkap notifikasi dari parameter URL (?pesan=...)
if (isset($_GET['pesan'])) {
    switch ($_GET['pesan']) {
        case 'gagal':
            $error_msg = 'Email, username, password, atau role tidak sesuai!';
            break;
        case 'belum_login':
            $error_msg = 'Silakan masuk terlebih dahulu untuk mengakses halaman tersebut.';
            break;
        case 'akses_ditolak':
            $error_msg = 'Anda tidak memiliki hak akses ke halaman tersebut.';
            break;
        case 'logout':
            $success_msg = 'Anda telah berhasil keluar dari akun.';
            break;
        case 'register_sukses':
            $success_msg = 'Registrasi berhasil! Silakan masuk menggunakan akun Anda.';
            break;
    }
}

// 3. Proses Login Native PHP saat form dikirim (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_id = trim($_POST['username_email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role_tab = $_POST['role'] ?? 'guru'; // nilai dari switcher: 'guru' atau 'siswa'

    if ($login_id === '' || $password === '') {
        $error_msg = 'Email/Username dan Password wajib diisi.';
    } else {
        // Mapping role tombol UI ('guru'/'siswa') agar cocok dengan isi tabel users ('guru'/'dosen' atau 'siswa'/'mahasiswa')
        $allowed_roles = ($role_tab === 'guru') ? ['guru', 'dosen'] : ['siswa', 'mahasiswa'];

        $stmt = mysqli_prepare($conn, "SELECT id_user, username, email, password, role FROM users WHERE (username = ? OR email = ?) LIMIT 1");
        mysqli_stmt_bind_param($stmt, "ss", $login_id, $login_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user   = mysqli_fetch_assoc($result);

        if ($user && in_array(strtolower($user['role']), $allowed_roles)) {
            // Cek password hash maupun plain text (untuk akun dummy)
            if (password_verify($password, $user['password']) || $password === $user['password']) {
                session_regenerate_id(true);
                $_SESSION['id_user']  = $user['id_user'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email']    = $user['email'];
                $_SESSION['role']     = strtolower($user['role']);

                if ($role_tab === 'guru') {
                    // Ambil detail profil dari tabel dosen (atau guru)
                    try {
                        $qProfil = mysqli_prepare($conn, "SELECT id_dosen, nama_dosen, jabatan FROM dosen WHERE id_user = ? LIMIT 1");
                        mysqli_stmt_bind_param($qProfil, "i", $user['id_user']);
                        mysqli_stmt_execute($qProfil);
                        if ($profil = mysqli_fetch_assoc(mysqli_stmt_get_result($qProfil))) {
                            $_SESSION['id_dosen']     = $profil['id_dosen'];
                            $_SESSION['nama_lengkap'] = $profil['nama_dosen'];
                            $_SESSION['jabatan']      = $profil['jabatan'];
                        }
                    } catch (mysqli_sql_exception $e) {
                        $_SESSION['nama_lengkap'] = $user['username'];
                    }

                    header("Location: dosen/dashboard.php");
                    exit;
                } else {
                    // Ambil detail profil dari tabel mahasiswa (atau siswa)
                    try {
                        $qProfil = mysqli_prepare($conn, "SELECT nim, nama_mahasiswa, kode_jurusan FROM mahasiswa WHERE id_user = ? LIMIT 1");
                        mysqli_stmt_bind_param($qProfil, "i", $user['id_user']);
                        mysqli_stmt_execute($qProfil);
                        if ($profil = mysqli_fetch_assoc(mysqli_stmt_get_result($qProfil))) {
                            $_SESSION['nim']          = $profil['nim'];
                            $_SESSION['nama_lengkap'] = $profil['nama_mahasiswa'];
                            $_SESSION['kode_jurusan'] = $profil['kode_jurusan'];
                        }
                    } catch (mysqli_sql_exception $e) {
                        $_SESSION['nama_lengkap'] = $user['username'];
                    }

                    header("Location: mahasiswa/dashboard.php");
                    exit;
                }
            } else {
                $error_msg = 'Password yang Anda masukkan salah!';
            }
        } else {
            $error_msg = 'Akun tidak ditemukan untuk role ' . ucfirst(htmlspecialchars($role_tab)) . '!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduSpace - Masuk</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Header / Brand -->
    <header class="header">
        <a href="index.php" class="brand-logo" aria-label="EduSpace">
            <svg class="brand-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="12" cy="12" r="3.2" stroke="currentColor" stroke-width="2" />
                <line x1="12" y1="2" x2="12" y2="5.5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" />
                <line x1="12" y1="18.5" x2="12" y2="22" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" />
                <line x1="2" y1="12" x2="5.5" y2="12" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" />
                <line x1="18.5" y1="12" x2="22" y2="12" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" />
                <line x1="7" y1="3.34" x2="8.75" y2="6.37" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" />
                <line x1="15.25" y1="17.63" x2="17" y2="20.66" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" />
                <line x1="17" y1="3.34" x2="15.25" y2="6.37" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" />
                <line x1="8.75" y1="17.63" x2="7" y2="20.66" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" />
                <line x1="3.34" y1="7" x2="6.37" y2="8.75" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" />
                <line x1="17.63" y1="15.25" x2="20.66" y2="17" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" />
                <line x1="3.34" y1="17" x2="6.37" y2="15.25" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" />
                <line x1="17.63" y1="8.75" x2="20.66" y2="7" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" />
            </svg>
            <span class="brand-name">EduSpace</span>
        </a>
    </header>

    <!-- Main Container -->
    <main class="main-wrapper">
        <div class="auth-container">
            <!-- Left Card: Login Form -->
            <section class="auth-card" aria-labelledby="form-title">
                <h1 id="form-title" class="auth-title">Welcome Back!</h1>
                <p class="auth-subtitle">Silakan masuk ke akun EduSpace kamu.</p>

                <?php if ($error_msg !== ''): ?>
                    <div style="background-color: #fee2e2; border: 1px solid #fecaca; color: #b91c1c; padding: 10px 14px; border-radius: 10px; font-size: 13px; margin-bottom: 16px;">
                        <?= htmlspecialchars($error_msg) ?>
                    </div>
                <?php endif; ?>

                <?php if ($success_msg !== ''): ?>
                    <div style="background-color: #dcfce7; border: 1px solid #bbf7d0; color: #15803d; padding: 10px 14px; border-radius: 10px; font-size: 13px; margin-bottom: 16px;">
                        <?= htmlspecialchars($success_msg) ?>
                    </div>
                <?php endif; ?>

                <form action="" method="POST" id="loginForm">
                    <input type="hidden" name="role" id="roleInput" value="<?= htmlspecialchars($selected_role) ?>">

                    <div class="role-section">
                        <label class="field-label">Masuk Sebagai</label>
                        <div class="role-switcher" role="tablist" aria-label="Pilih Role">
                            <button type="button" 
                                    class="role-btn <?= $selected_role === 'siswa' ? 'active' : '' ?>" 
                                    id="btnSiswa" 
                                    role="tab" 
                                    aria-selected="<?= $selected_role === 'siswa' ? 'true' : 'false' ?>">
                                Siswa
                            </button>
                            <button type="button" 
                                    class="role-btn <?= $selected_role === 'guru' ? 'active' : '' ?>" 
                                    id="btnGuru" 
                                    role="tab" 
                                    aria-selected="<?= $selected_role === 'guru' ? 'true' : 'false' ?>">
                                Guru
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="username_email" class="field-label">Email / Username</label>
                        <input type="text" 
                               id="username_email" 
                               name="username_email" 
                               class="form-control" 
                               placeholder="Masukkan email atau username" 
                               value="<?= htmlspecialchars($username_val) ?>"
                               required 
                               autocomplete="username">
                    </div>

                    <div class="form-group">
                        <label for="password" class="field-label">Password</label>
                        <div class="input-wrapper">
                            <input type="password" 
                                   id="password" 
                                   name="password" 
                                   class="form-control" 
                                   placeholder="Masukkan password" 
                                   required 
                                   autocomplete="current-password">
                            <button type="button" 
                                    class="toggle-password" 
                                    id="togglePassword" 
                                    aria-label="Tampilkan atau sembunyikan password">
                                <svg id="eyeIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit">Masuk</button>

                    <div class="help-section">
                        <p class="help-text">Mengalami kendala atau lupa kata sandi?</p>
                        <a href="https://wa.me/" target="_blank" rel="noopener noreferrer" class="btn-contact">Hubungi Admin</a>
                    </div>
                </form>
            </section>

            <!-- Right Column: Hero Showcase -->
            <section class="hero-content">
                <h2 class="hero-title">
                    A Space to Learn,<br>
                    A Future to Build.
                </h2>
                <p class="hero-description">
                    Platform untuk mendukung perjalanan akademik, pembelajaran, dan perkembangan siswa.
                </p>
            </section>
        </div>
    </main>

    <script>
        // Segmented Switcher Role (Siswa / Guru)
        const btnSiswa = document.getElementById('btnSiswa');
        const btnGuru = document.getElementById('btnGuru');
        const roleInput = document.getElementById('roleInput');

        btnSiswa.addEventListener('click', () => {
            roleInput.value = 'siswa';
            btnSiswa.classList.add('active');
            btnSiswa.setAttribute('aria-selected', 'true');
            btnGuru.classList.remove('active');
            btnGuru.setAttribute('aria-selected', 'false');
        });

        btnGuru.addEventListener('click', () => {
            roleInput.value = 'guru';
            btnGuru.classList.add('active');
            btnGuru.setAttribute('aria-selected', 'true');
            btnSiswa.classList.remove('active');
            btnSiswa.setAttribute('aria-selected', 'false');
        });

        // Toggle Password Visibility
        const passwordInput = document.getElementById('password');
        const togglePasswordBtn = document.getElementById('togglePassword');
        const eyeIcon = document.getElementById('eyeIcon');

        togglePasswordBtn.addEventListener('click', () => {
            const isPassword = passwordInput.getAttribute('type') === 'password';
            passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
            
            if (isPassword) {
                eyeIcon.innerHTML = `
                    <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"></path>
                    <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"></path>
                    <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"></path>
                    <line x1="2" x2="22" y1="2" y2="22"></line>
                `;
            } else {
                eyeIcon.innerHTML = `
                    <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                `;
            }
        });
    </script>
</body>
</html>