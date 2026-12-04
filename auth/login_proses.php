<?php
session_start();

$error = '';
$role = 'mahasiswa';
$identity = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = ($_POST['role'] ?? 'mahasiswa') === 'dosen' ? 'dosen' : 'mahasiswa';
    $identity = trim($_POST['identity'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($identity === '' || $password === '') {
        $error = 'Email/username dan password wajib diisi.';
    } else {
        //contoh akun demo
        $demo = [
            'mahasiswa' => ['user' => 'mahasiswa', 'pass' => '12345'],
            'dosen'  => ['user' => 'dosen',  'pass' => '12345'],
        ];

        if ($identity === $demo[$role]['user'] && $password === $demo[$role]['pass']) {
            session_regenerate_id(true);
            $_SESSION['user'] = $identity;
            $_SESSION['role'] = $role;
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Email/username atau password salah.';
        }
    }
}

function e($v) { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduSpace - Login</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            color: #fff;
            background: linear-gradient(120deg, #26303f 0%, #232d3e 55%, #2a3a78 100%);
            position: relative;
        }

        .brand {
            position: absolute;
            top: 28px;
            left: 36px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 700;
            font-size: 18px;
        }

        .page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 75px;
            padding: 90px 40px 40px;
        }

        .card {
            background: #fff;
            color: #1f1f1f;
            width: 100%;
            max-width: 390px;
            border-radius: 24px;
            padding: 42px 34px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, .3);
        }

        .card h1 { font-size: 25px; font-weight: 700; letter-spacing: -.3px; }
        .card .subtitle { font-size: 13px; color: #7a7a7a; margin: 6px 0 22px; }

        .label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 8px; }

        .role-switch { display: flex; gap: 12px; margin-bottom: 18px; }
        .role-btn {
            flex: 1;
            padding: 10px 0;
            border: none;
            border-radius: 8px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            background: #ececec;
            color: #7a7a7a;
            transition: .2s;
        }
        .role-btn.active { background: #dfe6ff; color: #2f54ff; }

        .field { margin-bottom: 16px; }
        .input-wrap { position: relative; }
        .input-wrap input {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #dcdcdc;
            border-radius: 8px;
            font-family: inherit;
            font-size: 13px;
            outline: none;
            transition: .2s;
        }
        .input-wrap input:focus { border-color: #2f54ff; box-shadow: 0 0 0 3px rgba(47, 84, 255, .12); }
        .input-wrap input::placeholder { color: #9a9a9a; }

        .toggle-pass {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            display: flex;
            padding: 4px;
        }

        .btn-primary {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 8px;
            background: #2f54ff;
            color: #fff;
            font-family: inherit;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 6px;
            transition: .2s;
        }
        .btn-primary:hover { background: #2142e0; }

        .divider { border: none; border-top: 1px solid #ececec; margin: 24px 0 16px; }
        .help-text { text-align: center; font-size: 12.5px; color: #666; margin-bottom: 14px; }

        .btn-outline {
            display: block;
            width: 100%;
            padding: 11px;
            text-align: center;
            text-decoration: none;
            border: 1px solid #dcdcdc;
            border-radius: 8px;
            background: #fff;
            color: #2f54ff;
            font-size: 13px;
            font-weight: 600;
            transition: .2s;
        }
        .btn-outline:hover { background: #f5f7ff; }

        .error {
            background: #ffeaea;
            color: #c62828;
            font-size: 12.5px;
            padding: 10px 12px;
            border-radius: 8px;
            margin-bottom: 16px;
        }

        .hero { max-width: 440px; }
        .hero h2 {
            font-size: 42px;
            line-height: 1.2;
            font-weight: 700;
            color: #8fb0ff;
            letter-spacing: -.5px;
            margin-bottom: 16px;
        }
        .hero p { font-size: 19px; line-height: 1.55; color: #e5e7eb; }

        @media (max-width: 850px) {
            .page { flex-direction: column; gap: 36px; padding-top: 90px; }
            .hero { text-align: center; }
            .hero h2 { font-size: 32px; }
            .hero p { font-size: 16px; }
        }
    </style>
</head>
<body>

    <div class="brand">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="#3b6cff" aria-hidden="true">
            <path d="M12 3 1 9l11 6 9-4.9V17h2V9L12 3Z"/>
            <path d="M5 13.2V17c0 1.7 3.1 3 7 3s7-1.3 7-3v-3.8l-7 3.8-7-3.8Z"/>
        </svg>
        EduSpace
    </div>

    <main class="page">
        <section class="card">
            <h1>Welcome Back!</h1>
            <p class="subtitle">Silakan masuk ke akun EduSpace kamu.</p>

            <?php if ($error): ?>
                <div class="error"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <span class="label">Masuk Sebagai</span>
                <div class="role-switch">
                    <button type="button" class="role-btn <?= $role === 'mahasiswa' ? 'active' : '' ?>" data-role="mahasiswa">Mahasiswa</button>
                    <button type="button" class="role-btn <?= $role === 'dosen' ? 'active' : '' ?>" data-role="dosen">Dosen</button>
                </div>
                <input type="hidden" name="role" id="role" value="<?= e($role) ?>">

                <div class="field">
                    <label class="label" for="identity">Email / Username</label>
                    <div class="input-wrap">
                        <input type="text" id="identity" name="identity"
                               placeholder="Masukkan email atau username"
                               value="<?= e($identity) ?>" required>
                    </div>
                </div>

                <div class="field">
                    <label class="label" for="password">Password</label>
                    <div class="input-wrap">
                        <input type="password" id="password" name="password"
                               placeholder="Masukkan password" required>
                        <button type="button" class="toggle-pass" id="togglePass" aria-label="Tampilkan password">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#8a8a8a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8Z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-primary">Masuk</button>
            </form>

            <hr class="divider">
            <p class="help-text">Mengalami kendala atau lupa kata sandi?</p>
            <a href="#" class="btn-outline">Hubungi .....</a>
        </section>

        <section class="hero">
            <h2>A Space to Learn,<br>A Future to Build.</h2>
            <p>Satu ruang terpadu untuk mengelola pembelajaran, materi, dan progres akademikmu.</p>
        </section>
    </main>

    <script>
        const roleBtns = document.querySelectorAll('.role-btn');
        const roleInput = document.getElementById('role');
        roleBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                roleBtns.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                roleInput.value = btn.dataset.role;
            });
        });

        const passInput = document.getElementById('password');
        document.getElementById('togglePass').addEventListener('click', () => {
            passInput.type = passInput.type === 'password' ? 'text' : 'password';
        });
    </script>
</body>
</html>