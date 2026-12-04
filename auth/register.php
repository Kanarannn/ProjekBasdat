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
        :root { color-scheme: light; font-family: Arial, sans-serif; color: #1f2937; background: #f6f7f9; }
        * { box-sizing: border-box; }
        body { margin: 0; }
        main { width: min(100% - 32px, 520px); margin: 40px auto; padding: 28px; background: #fff; border: 1px solid #d1d5db; border-radius: 12px; }
        h1 { margin-top: 0; color: #1e3a8a; }
        label { display: block; margin: 16px 0 6px; font-weight: 600; }
        input, select, button { width: 100%; min-height: 44px; padding: 10px 12px; font: inherit; }
        input, select { border: 1px solid #6b7280; border-radius: 5px; background: #fff; color: #111827; }
        a, button, label[for], select { cursor: pointer; }
        button { margin-top: 20px; border: 0; border-radius: 7px; background: #2554e8; color: #fff; }
        button:hover { background: #1d4ed8; }
        button:active { background: #1e40af; }
        button:disabled { background: #6b7280; cursor: not-allowed; }
        a:focus-visible, button:focus-visible, input:focus-visible, select:focus-visible { outline: 3px solid #111827; outline-offset: 3px; }
        .message { padding: 12px; border: 1px solid #6b7280; border-radius: 6px; }
        @media (max-width: 480px) { main { padding: 20px; margin: 20px auto; } }
    </style>
</head>
<body>
    <header><nav aria-label="Navigasi akun"><a href="../index.php">Kembali ke masuk</a></nav></header>
    <main>
        <h1>Daftar akun mahasiswa</h1>
        <p>Gunakan NIM dan email yang belum terdaftar.</p>
        <p id="loading-status" class="message" role="status" aria-live="polite" hidden></p>
        <?php if ($message !== ''): ?><p class="message" role="alert"><?= h($message) ?></p><?php endif; ?>
        <form action="register_proses.php" method="post">
            <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
            <label for="nim">NIM</label>
            <input id="nim" name="nim" maxlength="20" autocomplete="username" required>
            <label for="nama">Nama lengkap</label>
            <input id="nama" name="nama_mahasiswa" maxlength="100" autocomplete="name" required>
            <label for="email">Email</label>
            <input id="email" type="email" name="email" maxlength="100" autocomplete="email" required>
            <label for="jurusan">Program studi</label>
            <select id="jurusan" name="kode_jurusan" required>
                <option value="">Pilih program studi</option>
                <?php foreach ($departments as $department): ?>
                    <option value="<?= h($department['kode_jurusan']) ?>"><?= h($department['nama_jurusan']) ?></option>
                <?php endforeach; ?>
            </select>
            <label for="password">Kata sandi, minimal 8 karakter</label>
            <input id="password" type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required>
            <button type="submit">Buat akun</button>
        </form>
    </main>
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
