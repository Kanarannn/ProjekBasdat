<?php

session_start();
require_once __DIR__ . '/../config/auth_check.php';
require_role(['mahasiswa', 'siswa']);
require_once __DIR__ . '/../config/koneksi.php';

$studentStmt = mysqli_prepare($conn, 'SELECT nim, nama_mahasiswa FROM mahasiswa WHERE id_user = ? LIMIT 1');
mysqli_stmt_bind_param($studentStmt, 'i', $_SESSION['id_user']);
mysqli_stmt_execute($studentStmt);
$student = mysqli_fetch_assoc(mysqli_stmt_get_result($studentStmt));
mysqli_stmt_close($studentStmt);

if (!$student) {
    http_response_code(404);
    exit('Profil mahasiswa belum tersedia.');
}

$nim = (string) $student['nim'];
$classesStmt = mysqli_prepare(
    $conn,
    'SELECT k.id_kelas, k.nama_kelas, mk.nama_matkul, mk.sks, d.nama_dosen, pk.tanggal_gabung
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
$classes = [];
while ($row = mysqli_fetch_assoc($classesResult)) {
    $classes[] = $row;
}
mysqli_stmt_close($classesStmt);

$availableStmt = mysqli_prepare(
    $conn,
    'SELECT k.id_kelas, k.nama_kelas, mk.nama_matkul, mk.sks, d.nama_dosen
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
$availableClasses = [];
while ($row = mysqli_fetch_assoc($availableResult)) {
    $availableClasses[] = $row;
}
mysqli_stmt_close($availableStmt);

$messages = [
    'sukses' => 'Perubahan berhasil disimpan.',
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
    <title>Kelas mahasiswa | EduSpace</title>
    <style>
        :root { color-scheme: light; font-family: Arial, sans-serif; color: #1f2937; background: #f6f7f9; }
        * { box-sizing: border-box; }
        body { margin: 0; }
        header { padding: 18px max(20px, calc((100% - 1080px) / 2)); background: #fff; border-bottom: 1px solid #d1d5db; display: flex; justify-content: space-between; gap: 16px; }
        header a { color: #1d4ed8; }
        main { max-width: 1080px; margin: 36px auto; padding: 0 20px; }
        h1 { color: #1e3a8a; }
        h2 { margin-top: 36px; color: #1e3a8a; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 290px), 1fr)); gap: 16px; }
        article { background: #fff; border: 1px solid #d1d5db; border-radius: 12px; padding: 20px; }
        article p { margin: 8px 0; line-height: 1.5; }
        a, button, label[for], select, input[type="radio"], input[type="checkbox"] { cursor: pointer; }
        a.button, button { display: inline-flex; min-height: 44px; align-items: center; justify-content: center; border: 0; border-radius: 7px; background: #2554e8; color: #fff; padding: 10px 16px; font: inherit; text-decoration: none; }
        a.button:hover, button:hover { background: #1d4ed8; }
        a.button:active, button:active { background: #1e40af; }
        button:disabled { background: #6b7280; cursor: not-allowed; }
        a:focus-visible, button:focus-visible { outline: 3px solid #111827; outline-offset: 3px; }
        form { margin-top: 14px; }
        .message { padding: 12px 14px; border: 1px solid #6b7280; background: #fff; border-radius: 7px; }
        .empty { color: #374151; padding: 16px 0; }
        @media (max-width: 540px) { header { flex-wrap: wrap; } main { margin-top: 24px; } }
    </style>
</head>
<body>
    <header>
        <strong>EduSpace / Kelas mahasiswa</strong>
        <nav aria-label="Navigasi mahasiswa"><a href="dashboard.php">Kelas</a></nav>
        <div>
            <?= h((string) $student['nama_mahasiswa']) ?> · <?= h($nim) ?>
            <form action="../auth/logout.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= h($logoutToken) ?>">
                <button type="submit">Keluar</button>
            </form>
        </div>
    </header>
    <main>
        <h1>Kelas Anda</h1>
        <p>Pilih kelas untuk membuka materi dan tugas, atau bergabung ke kelas yang tersedia.</p>
        <p id="loading-status" class="message" role="status" aria-live="polite" hidden></p>
        <?php if ($message !== ''): ?><p class="message" role="status"><?= h($message) ?></p><?php endif; ?>

        <section aria-labelledby="enrolled-title">
            <h2 id="enrolled-title">Kelas yang diikuti</h2>
            <?php if ($classes === []): ?>
                <p class="empty">Belum ada kelas yang diikuti. Pilih kelas yang tersedia di bawah.</p>
            <?php else: ?>
                <div class="grid">
                    <?php foreach ($classes as $class): ?>
                        <article>
                            <h3><?= h($class['nama_kelas']) ?> · <?= h($class['nama_matkul']) ?></h3>
                            <p><?= (int) $class['sks'] ?> SKS · Dosen: <?= h($class['nama_dosen']) ?></p>
                            <p>Bergabung: <?= h($class['tanggal_gabung']) ?></p>
                            <a class="button" href="gabung_kelas.php?id_kelas=<?= (int) $class['id_kelas'] ?>">Buka kelas</a>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section aria-labelledby="available-title">
            <h2 id="available-title">Kelas yang tersedia</h2>
            <?php if ($availableClasses === []): ?>
                <p class="empty">Tidak ada kelas lain yang tersedia untuk diikuti.</p>
            <?php else: ?>
                <div class="grid">
                    <?php foreach ($availableClasses as $class): ?>
                        <article>
                            <h3><?= h($class['nama_kelas']) ?> · <?= h($class['nama_matkul']) ?></h3>
                            <p><?= (int) $class['sks'] ?> SKS · Dosen: <?= h($class['nama_dosen']) ?></p>
                            <form action="gabung_kelas.php" method="post">
                                <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                                <input type="hidden" name="action" value="join">
                                <input type="hidden" name="id_kelas" value="<?= (int) $class['id_kelas'] ?>">
                                <button type="submit">Gabung kelas</button>
                            </form>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>
    <footer><p>EduSpace · Portal akademik</p></footer>
    <script>
        document.addEventListener('submit', () => {
            const status = document.getElementById('loading-status');
            status.textContent = 'Memproses permintaan...';
            status.hidden = false;
        });
    </script>
</body>
</html>
