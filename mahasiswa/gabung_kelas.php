<?php

session_start();
require_once __DIR__ . '/../config/auth_check.php';
require_role(['mahasiswa', 'siswa']);
require_once __DIR__ . '/../config/koneksi.php';

$userId = (int) $_SESSION['id_user'];
$studentStmt = mysqli_prepare($conn, 'SELECT nim, nama_mahasiswa FROM mahasiswa WHERE id_user = ? LIMIT 1');
mysqli_stmt_bind_param($studentStmt, 'i', $userId);
mysqli_stmt_execute($studentStmt);
$student = mysqli_fetch_assoc(mysqli_stmt_get_result($studentStmt));
mysqli_stmt_close($studentStmt);

if (!$student) {
    http_response_code(404);
    exit('Profil mahasiswa belum tersedia.');
}

$nim = (string) $student['nim'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token();
    $action = (string) ($_POST['action'] ?? '');
    $classId = filter_input(INPUT_POST, 'id_kelas', FILTER_VALIDATE_INT);
    if ($action !== 'join' || !$classId || $classId < 1) {
        header('Location: dashboard.php?pesan=gagal');
        exit;
    }

    $existsStmt = mysqli_prepare($conn, 'SELECT id_kelas FROM kelas WHERE id_kelas = ?');
    mysqli_stmt_bind_param($existsStmt, 'i', $classId);
    mysqli_stmt_execute($existsStmt);
    $exists = mysqli_fetch_assoc(mysqli_stmt_get_result($existsStmt));
    mysqli_stmt_close($existsStmt);
    if (!$exists) {
        header('Location: dashboard.php?pesan=gagal');
        exit;
    }

    try {
        $joinStmt = mysqli_prepare(
            $conn,
            'INSERT INTO peserta_kelas (nim, id_kelas, tanggal_gabung) VALUES (?, ?, CURDATE())'
        );
        mysqli_stmt_bind_param($joinStmt, 'si', $nim, $classId);
        mysqli_stmt_execute($joinStmt);
        mysqli_stmt_close($joinStmt);
        header('Location: dashboard.php?pesan=sukses');
    } catch (mysqli_sql_exception $exception) {
        if ((int) $exception->getCode() === 1062) {
            header('Location: dashboard.php?pesan=sudah_terdaftar');
        } else {
            error_log($exception->getMessage());
            header('Location: dashboard.php?pesan=gagal');
        }
    }
    exit;
}

$classId = filter_input(INPUT_GET, 'id_kelas', FILTER_VALIDATE_INT);
if (!$classId || $classId < 1) {
    header('Location: dashboard.php');
    exit;
}

$classStmt = mysqli_prepare(
    $conn,
    'SELECT k.id_kelas, k.nama_kelas, mk.nama_matkul, mk.sks, d.nama_dosen
     FROM kelas k
     INNER JOIN mata_kuliah mk ON mk.kode_matkul = k.kode_matkul
     INNER JOIN dosen d ON d.id_dosen = k.id_dosen
     WHERE k.id_kelas = ? LIMIT 1'
);
mysqli_stmt_bind_param($classStmt, 'i', $classId);
mysqli_stmt_execute($classStmt);
$class = mysqli_fetch_assoc(mysqli_stmt_get_result($classStmt));
mysqli_stmt_close($classStmt);

if (!$class) {
    http_response_code(404);
    exit('Kelas tidak ditemukan.');
}

$membershipStmt = mysqli_prepare($conn, 'SELECT id_peserta FROM peserta_kelas WHERE nim = ? AND id_kelas = ?');
mysqli_stmt_bind_param($membershipStmt, 'si', $nim, $classId);
mysqli_stmt_execute($membershipStmt);
$membership = mysqli_fetch_assoc(mysqli_stmt_get_result($membershipStmt));
mysqli_stmt_close($membershipStmt);

$silabusStmt = mysqli_prepare($conn, 'SELECT deskripsi_mk, capaian_pembelajaran, file_rps FROM silabus WHERE id_kelas = ?');
mysqli_stmt_bind_param($silabusStmt, 'i', $classId);
mysqli_stmt_execute($silabusStmt);
$silabus = mysqli_fetch_assoc(mysqli_stmt_get_result($silabusStmt));
mysqli_stmt_close($silabusStmt);

$meetingsStmt = mysqli_prepare($conn, 'SELECT id_pertemuan, pertemuan_ke, topik_bahasan, tanggal_pertemuan FROM pertemuan WHERE id_kelas = ? ORDER BY pertemuan_ke');
mysqli_stmt_bind_param($meetingsStmt, 'i', $classId);
mysqli_stmt_execute($meetingsStmt);
$meetingsResult = mysqli_stmt_get_result($meetingsStmt);
$meetings = [];
while ($meeting = mysqli_fetch_assoc($meetingsResult)) {
    $meetings[] = $meeting;
}
mysqli_stmt_close($meetingsStmt);

$materialsByMeeting = [];
$tasksByMeeting = [];
$attendanceByMeeting = [];
if ($membership) {
    $materialsStmt = mysqli_prepare(
        $conn,
        'SELECT m.id_pertemuan, m.id_materi, m.judul_materi, m.file_materi
         FROM materi m
         INNER JOIN pertemuan p ON p.id_pertemuan = m.id_pertemuan
         WHERE p.id_kelas = ?
         ORDER BY p.pertemuan_ke, m.id_materi'
    );
    mysqli_stmt_bind_param($materialsStmt, 'i', $classId);
    mysqli_stmt_execute($materialsStmt);
    $materialsResult = mysqli_stmt_get_result($materialsStmt);
    while ($row = mysqli_fetch_assoc($materialsResult)) {
        $materialsByMeeting[(int) $row['id_pertemuan']][] = $row;
    }
    mysqli_stmt_close($materialsStmt);

    $tasksStmt = mysqli_prepare(
        $conn,
        'SELECT p.id_pertemuan, t.id_tugas, t.judul_tugas, t.instruksi, t.tenggat_waktu,
                pt.file_jawaban, pt.nilai, pt.catatan_dosen
         FROM tugas t
         INNER JOIN pertemuan p ON p.id_pertemuan = t.id_pertemuan
         LEFT JOIN pengumpulan_tugas pt ON pt.id_tugas = t.id_tugas AND pt.nim = ?
         WHERE p.id_kelas = ?
         ORDER BY p.pertemuan_ke, t.id_tugas'
    );
    mysqli_stmt_bind_param($tasksStmt, 'si', $nim, $classId);
    mysqli_stmt_execute($tasksStmt);
    $tasksResult = mysqli_stmt_get_result($tasksStmt);
    while ($row = mysqli_fetch_assoc($tasksResult)) {
        $tasksByMeeting[(int) $row['id_pertemuan']][] = $row;
    }
    mysqli_stmt_close($tasksStmt);

    $attendanceStmt = mysqli_prepare(
        $conn,
        'SELECT pr.id_pertemuan, pr.status_kehadiran
         FROM presensi pr
         INNER JOIN pertemuan p ON p.id_pertemuan = pr.id_pertemuan
         WHERE pr.nim = ? AND p.id_kelas = ?'
    );
    mysqli_stmt_bind_param($attendanceStmt, 'si', $nim, $classId);
    mysqli_stmt_execute($attendanceStmt);
    $attendanceResult = mysqli_stmt_get_result($attendanceStmt);
    while ($row = mysqli_fetch_assoc($attendanceResult)) {
        $attendanceByMeeting[(int) $row['id_pertemuan']] = $row['status_kehadiran'];
    }
    mysqli_stmt_close($attendanceStmt);
}

$messages = [
    'sukses' => 'Perubahan berhasil disimpan.',
    'gagal' => 'Permintaan gagal. Pastikan Anda masih terdaftar dan file valid.',
    'file_tidak_valid' => 'File harus PDF, Office, ZIP, atau gambar, maksimal 10 MB.',
    'sudah_dinilai' => 'Tugas sudah dinilai dan tidak dapat dikirim ulang.',
    'file_cleanup' => 'Pengumpulan tersimpan, tetapi file sebelumnya gagal dibersihkan. Hubungi administrator.',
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
    <title><?= h($class['nama_kelas']) ?> | EduSpace</title>
    <style>
        :root { color-scheme: light; font-family: Arial, sans-serif; color: #1f2937; background: #f6f7f9; }
        * { box-sizing: border-box; }
        body { margin: 0; }
        header { padding: 18px max(20px, calc((100% - 1080px) / 2)); background: #fff; border-bottom: 1px solid #d1d5db; display: flex; justify-content: space-between; gap: 16px; }
        header a, .file-link { color: #1d4ed8; }
        main { max-width: 1080px; margin: 32px auto; padding: 0 20px 36px; }
        h1, h2 { color: #1e3a8a; }
        section { background: #fff; border: 1px solid #d1d5db; border-radius: 10px; padding: 20px; margin-top: 18px; }
        .message { padding: 12px 14px; border: 1px solid #6b7280; border-radius: 7px; }
        .meeting { border-top: 1px solid #d1d5db; padding: 14px 0; }
        form { margin: 12px 0; }
        label { display: block; margin: 12px 0 5px; font-weight: 600; }
        input, button { font: inherit; }
        input[type="file"] { display: block; max-width: 100%; }
        a, button, label[for], select, input[type="radio"], input[type="checkbox"] { cursor: pointer; }
        button, .button { display: inline-flex; min-height: 44px; align-items: center; justify-content: center; border: 0; border-radius: 7px; background: #2554e8; color: #fff; padding: 10px 16px; text-decoration: none; }
        button:hover, .button:hover { background: #1d4ed8; }
        button:active, .button:active { background: #1e40af; }
        button:disabled { background: #6b7280; cursor: not-allowed; }
        a:focus-visible, button:focus-visible, input:focus-visible { outline: 3px solid #111827; outline-offset: 3px; }
        .secondary { background: #374151; }
        .inline { display: inline-block; }
        .empty { color: #374151; }
        @media (max-width: 540px) { header { flex-wrap: wrap; } main { margin-top: 20px; } section { padding: 16px; } }
    </style>
</head>
<body>
    <header>
        <strong>EduSpace / <?= h($class['nama_matkul']) ?></strong>
        <nav aria-label="Navigasi mahasiswa"><a href="dashboard.php">Kelas</a></nav>
        <div>
            <a href="dashboard.php">Kembali ke kelas</a> · <?= h($student['nama_mahasiswa']) ?>
            <form action="../auth/logout.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= h($logoutToken) ?>">
                <button type="submit">Keluar</button>
            </form>
        </div>
    </header>
    <main>
        <h1><?= h($class['nama_kelas']) ?> · <?= h($class['nama_matkul']) ?></h1>
        <p><?= (int) $class['sks'] ?> SKS · Dosen: <?= h($class['nama_dosen']) ?></p>
        <p id="loading-status" class="message" role="status" aria-live="polite" hidden></p>
        <?php if ($message !== ''): ?><p class="message" role="status"><?= h($message) ?></p><?php endif; ?>

        <?php if (!$membership): ?>
            <section>
                <h2>Gabung kelas</h2>
                <p>Anda belum terdaftar sebagai peserta kelas ini.</p>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                    <input type="hidden" name="action" value="join">
                    <input type="hidden" name="id_kelas" value="<?= (int) $classId ?>">
                    <button type="submit">Gabung kelas</button>
                </form>
            </section>
        <?php else: ?>
            <section>
                <h2>Silabus / RPS</h2>
                <?php if (!$silabus): ?>
                    <p class="empty">Dosen belum mengisi silabus untuk kelas ini.</p>
                <?php else: ?>
                    <p><?= nl2br(h((string) $silabus['deskripsi_mk'])) ?></p>
                    <p><strong>Capaian pembelajaran:</strong><br><?= nl2br(h((string) $silabus['capaian_pembelajaran'])) ?></p>
                    <?php if (!empty($silabus['file_rps'])): ?>
                        <a class="file-link" href="../uploads/rps/<?= rawurlencode(basename($silabus['file_rps'])) ?>">Unduh RPS</a>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
            <section>
                <h2>Pertemuan, materi, tugas, dan presensi</h2>
                <?php if ($meetings === []): ?>
                    <p class="empty">Belum ada pertemuan di kelas ini.</p>
                <?php else: ?>
                    <?php foreach ($meetings as $meeting): ?>
                        <?php $meetingId = (int) $meeting['id_pertemuan']; ?>
                        <article class="meeting">
                            <h3>Pertemuan <?= (int) $meeting['pertemuan_ke'] ?> · <?= h($meeting['topik_bahasan']) ?></h3>
                            <p><?= h($meeting['tanggal_pertemuan']) ?></p>
                            <?php foreach ($materialsByMeeting[$meetingId] ?? [] as $material): ?>
                                <p>Materi: <?= h($material['judul_materi']) ?> · <a class="file-link" href="../uploads/materi/<?= rawurlencode(basename($material['file_materi'])) ?>">Unduh</a></p>
                            <?php endforeach; ?>
                            <?php foreach ($tasksByMeeting[$meetingId] ?? [] as $task): ?>
                                <h4><?= h($task['judul_tugas']) ?></h4>
                                <p><?= nl2br(h((string) $task['instruksi'])) ?></p>
                                <p>Tenggat: <?= h($task['tenggat_waktu']) ?></p>
                                <?php if (!empty($task['file_jawaban'])): ?>
                                    <p>Jawaban: <a class="file-link" href="../uploads/jawaban/<?= rawurlencode(basename($task['file_jawaban'])) ?>">Unduh file</a></p>
                                    <?php if ($task['nilai'] !== null): ?>
                                        <p>Nilai: <?= h((string) $task['nilai']) ?><?= $task['catatan_dosen'] !== null ? ' · Catatan: ' . h($task['catatan_dosen']) : '' ?></p>
                                    <?php elseif (strtotime($task['tenggat_waktu']) >= time()): ?>
                                        <form action="kumpul_tugas.php" method="post" enctype="multipart/form-data">
                                            <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                                            <input type="hidden" name="id_tugas" value="<?= (int) $task['id_tugas'] ?>">
                                            <label for="jawaban-<?= (int) $task['id_tugas'] ?>">Ganti file jawaban</label>
                                            <input id="jawaban-<?= (int) $task['id_tugas'] ?>" type="file" name="file_jawaban" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.jpg,.jpeg,.png" required>
                                            <button type="submit">Kirim ulang tugas</button>
                                        </form>
                                    <?php endif; ?>
                                <?php elseif (strtotime($task['tenggat_waktu']) >= time()): ?>
                                    <form action="kumpul_tugas.php" method="post" enctype="multipart/form-data">
                                        <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                                        <input type="hidden" name="id_tugas" value="<?= (int) $task['id_tugas'] ?>">
                                        <label for="jawaban-<?= (int) $task['id_tugas'] ?>">File jawaban</label>
                                        <input id="jawaban-<?= (int) $task['id_tugas'] ?>" type="file" name="file_jawaban" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.jpg,.jpeg,.png" required>
                                        <button type="submit">Kirim tugas</button>
                                    </form>
                                <?php else: ?>
                                    <p>Tenggat tugas sudah lewat.</p>
                                <?php endif; ?>
                            <?php endforeach; ?>
                            <?php if (isset($attendanceByMeeting[$meetingId])): ?>
                                <p>Presensi: <?= h($attendanceByMeeting[$meetingId]) ?></p>
                            <?php else: ?>
                                <p>Presensi belum diisi dosen.</p>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>
        <?php endif; ?>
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
