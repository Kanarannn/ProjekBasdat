<?php

session_start();
require_once __DIR__ . '/../config/auth_check.php';
require_once __DIR__ . '/../config/koneksi.php';

$departments = [];
$result = mysqli_query($conn, 'SELECT kode_jurusan, nama_jurusan FROM jurusan ORDER BY nama_jurusan');
while ($row = mysqli_fetch_assoc($result)) {
    $departments[] = $row;
}

$messages = [
    'data_tidak_valid' => 'Periksa kembali NIM, nama, email, program studi, dan kata sandi minimal 8 karakter.',
    'sudah_terdaftar' => 'NIM atau email tersebut sudah terdaftar.',
    'gagal' => 'Akun gagal dibuat. Coba kembali.',
];
$message = $messages[$_GET['pesan'] ?? ''] ?? '';
$token = csrf_token();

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
    <title>Daftar mahasiswa | EduSpace</title>
    <style>
        :root { color-scheme: light; font-family: Inter, Arial, sans-serif; color: #263449; background: #f3f6fc; font-synthesis: none; }
        * { box-sizing: border-box; }
        body { min-height: 100vh; margin: 0; display: flex; flex-direction: column; }
        a { color: inherit; }
        a, button, label[for], select { cursor: pointer; }
        .site-header, footer { width: min(100% - 48px, 1080px); margin-inline: auto; }
        .site-header { min-height: 76px; display: flex; align-items: center; justify-content: space-between; gap: 20px; }
        .brand { color: #263449; font-size: 19px; font-weight: 700; letter-spacing: -.5px; text-decoration: none; }
        .back-link { color: #244b8f; font-size: 14px; font-weight: 600; text-decoration-thickness: 1px; text-underline-offset: 4px; }
        .back-link:hover { color: #2348e5; }
        .page-main { flex: 1; display: grid; place-items: center; padding: 24px; }
        .register-card { width: min(100%, 520px); padding: 36px; border: 1px solid #dfe4ed; border-radius: 16px; background: #fff; box-shadow: 0 16px 40px -30px rgba(38, 52, 73, .45); }
        h1 { margin: 0; color: #244b8f; font-size: 30px; line-height: 1.2; letter-spacing: -.7px; }
        .intro { margin: 10px 0 26px; color: #566477; font-size: 14px; line-height: 1.55; }
        form { display: grid; gap: 15px; }
        label { display: block; margin-bottom: 7px; color: #263449; font-size: 14px; font-weight: 600; }
        input, select, button { width: 100%; min-height: 46px; padding: 11px 13px; font: inherit; font-size: 15px; }
        input, select { border: 1px solid #aab4c2; border-radius: 8px; background: #fff; color: #1f2937; }
        /* shortcut: native option menus vary by browser, use a custom listbox only if exact popup styling is required. */
        option { padding: 8px 12px; background: #fff; color: #263449; }
        option:checked { background: #dfe5ff; color: #1f3fc9; }
        option:disabled { color: #68778b; }
        input::placeholder { color: #68778b; }
        input:focus, select:focus { border-color: #2d55fb; outline: 3px solid rgba(45, 85, 251, .16); outline-offset: 1px; }
        button { min-height: 48px; margin-top: 4px; border: 0; border-radius: 8px; background: #2d55fb; color: #fff; font-weight: 600; transition: background-color 140ms ease; }
        button:hover { background: #2348e5; }
        button:active { background: #1f3fc9; }
        button:disabled { background: #68778b; cursor: not-allowed; }
        a:focus-visible, button:focus-visible { outline: 3px solid #244b8f; outline-offset: 3px; }
        .message { margin: 0 0 18px; padding: 12px 14px; border: 1px solid #bfd0f4; border-radius: 8px; background: #f1f5ff; color: #263449; font-size: 14px; line-height: 1.5; }
        .message[role="alert"] { border-color: #e7b8b8; background: #fff5f5; color: #8a2525; }
        .message[hidden] { display: none; }
        footer { padding: 0 0 22px; color: #566477; font-size: 13px; text-align: center; }
        footer p { margin: 0; }
        ::selection { background: #dfe5ff; color: #263449; }
        @media (max-width: 560px) {
            .site-header, footer { width: min(100% - 32px, 1080px); }
            .site-header { min-height: 68px; }
            .page-main { place-items: start center; padding: 14px 16px 28px; }
            .register-card { padding: 26px 22px; }
            h1 { font-size: 26px; }
        }
        @media (prefers-reduced-motion: reduce) { button { transition: none; } }
    </style>
</head>
<body>
    <header class="site-header">
        <a class="brand" href="../index.php">EduSpace</a>
        <nav aria-label="Navigasi akun"><a class="back-link" href="../index.php">Kembali ke masuk</a></nav>
    </header>
    <div class="page-main">
      <main class="register-card">
        <h1>Daftar akun mahasiswa</h1>
        <p class="intro">Gunakan NIM dan email yang belum terdaftar.</p>
        <p id="loading-status" class="message" role="status" aria-live="polite" hidden></p>
        <?php if ($message !== ''): ?><p class="message" role="alert"><?= h($message) ?></p><?php endif; ?>
        <form action="register_proses.php" method="post">
            <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
            <div class="field">
                <label for="nim">NIM</label>
                <input id="nim" name="nim" maxlength="20" autocomplete="username" required>
            </div>
            <div class="field">
                <label for="nama">Nama lengkap</label>
                <input id="nama" name="nama_mahasiswa" maxlength="100" autocomplete="name" required>
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" maxlength="100" autocomplete="email" required>
            </div>
            <div class="field">
                <label for="jurusan">Program studi</label>
                <select id="jurusan" name="kode_jurusan" required>
                    <option value="" disabled selected>Pilih program studi</option>
                    <?php foreach ($departments as $department): ?>
                        <option value="<?= h($department['kode_jurusan']) ?>"><?= h($department['nama_jurusan']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="password">Kata sandi, minimal 8 karakter</label>
                <input id="password" type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required>
            </div>
            <button type="submit">Buat akun</button>
        </form>
      </main>
    </div>
    <footer><p>EduSpace · Portal akademik</p></footer>
    <script>
        document.addEventListener('submit', () => {
            const status = document.getElementById('loading-status');
            status.textContent = 'Membuat akun...';
            status.hidden = false;
        });
    </script>
</body>
</html>
