<?php

session_start();
require_once __DIR__ . '/../config/auth_check.php';
require_role(['dosen', 'guru']);
require_once __DIR__ . '/../config/koneksi.php';

$classId = filter_input(INPUT_GET, 'id_kelas', FILTER_VALIDATE_INT);
$userId = (int) $_SESSION['id_user'];
if (!$classId || $classId < 1) {
    header('Location: dashboard.php');
    exit;
}

$classStmt = mysqli_prepare(
    $conn,
    'SELECT k.id_kelas, k.nama_kelas, mk.nama_matkul, mk.sks, d.id_dosen, d.nama_dosen,
            ta.tahun_ajaran, ta.semester
     FROM kelas k
     INNER JOIN mata_kuliah mk ON mk.kode_matkul = k.kode_matkul
     INNER JOIN dosen d ON d.id_dosen = k.id_dosen
     INNER JOIN tahun_akademik ta ON ta.id_tahun_akademik = k.id_tahun_akademik
     WHERE k.id_kelas = ? AND d.id_user = ? LIMIT 1'
);
mysqli_stmt_bind_param($classStmt, 'ii', $classId, $userId);
mysqli_stmt_execute($classStmt);
$class = mysqli_fetch_assoc(mysqli_stmt_get_result($classStmt));
mysqli_stmt_close($classStmt);

if (!$class) {
    http_response_code(404);
    exit('Kelas tidak ditemukan atau Anda tidak memiliki akses.');
}

$silabusStmt = mysqli_prepare($conn, 'SELECT deskripsi_mk, capaian_pembelajaran FROM silabus WHERE id_kelas = ?');
mysqli_stmt_bind_param($silabusStmt, 'i', $classId);
mysqli_stmt_execute($silabusStmt);
$silabus = mysqli_fetch_assoc(mysqli_stmt_get_result($silabusStmt)) ?: ['deskripsi_mk' => '', 'capaian_pembelajaran' => ''];
mysqli_stmt_close($silabusStmt);

$meetingStmt = mysqli_prepare(
    $conn,
    'SELECT id_pertemuan, pertemuan_ke, topik_bahasan, tanggal_pertemuan
     FROM pertemuan WHERE id_kelas = ? ORDER BY pertemuan_ke'
);
mysqli_stmt_bind_param($meetingStmt, 'i', $classId);
mysqli_stmt_execute($meetingStmt);
$meetingResult = mysqli_stmt_get_result($meetingStmt);
$meetings = [];
while ($row = mysqli_fetch_assoc($meetingResult)) {
    $meetings[] = $row;
}
mysqli_stmt_close($meetingStmt);

$participantStmt = mysqli_prepare(
    $conn,
    'SELECT m.nim, m.nama_mahasiswa
     FROM peserta_kelas pk
     INNER JOIN mahasiswa m ON m.nim = pk.nim
     WHERE pk.id_kelas = ?
     ORDER BY m.nama_mahasiswa'
);
mysqli_stmt_bind_param($participantStmt, 'i', $classId);
mysqli_stmt_execute($participantStmt);
$participantResult = mysqli_stmt_get_result($participantStmt);
$participants = [];
while ($row = mysqli_fetch_assoc($participantResult)) {
    $participants[] = $row;
}
mysqli_stmt_close($participantStmt);

$dataStmt = mysqli_prepare(
    $conn,
    'SELECT p.id_pertemuan, p.pertemuan_ke, p.topik_bahasan, p.tanggal_pertemuan,
            m.id_materi, m.judul_materi, m.file_materi,
            t.id_tugas, t.judul_tugas, t.instruksi, t.tenggat_waktu,
            pt.id_pengumpulan, pt.nim, pt.file_jawaban, pt.waktu_kumpul, pt.nilai, pt.catatan_dosen,
            sm.nama_mahasiswa
     FROM pertemuan p
     LEFT JOIN materi m ON m.id_pertemuan = p.id_pertemuan
     LEFT JOIN tugas t ON t.id_pertemuan = p.id_pertemuan
     LEFT JOIN pengumpulan_tugas pt ON pt.id_tugas = t.id_tugas
     LEFT JOIN mahasiswa sm ON sm.nim = pt.nim
     WHERE p.id_kelas = ?
     ORDER BY p.pertemuan_ke, m.id_materi, t.id_tugas, pt.waktu_kumpul'
);
mysqli_stmt_bind_param($dataStmt, 'i', $classId);
mysqli_stmt_execute($dataStmt);
$dataResult = mysqli_stmt_get_result($dataStmt);
$records = [];
while ($row = mysqli_fetch_assoc($dataResult)) {
    $records[] = $row;
}
mysqli_stmt_close($dataStmt);

$message = match ($_GET['pesan'] ?? '') {
    'sukses' => 'Perubahan berhasil disimpan.',
    'gagal' => 'Perubahan gagal. Periksa isian dan coba lagi.',
    'file_cleanup' => 'Data dihapus, tetapi ada file lama yang gagal dibersihkan. Hubungi administrator.',
    default => '',
};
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
    <title><?= h($class['nama_kelas']) ?> | EduSpace</title>
    <style>
        :root { color-scheme: light; font-family: Arial, sans-serif; color: #1f2937; background: #f6f7f9; }
        * { box-sizing: border-box; }
        body { margin: 0; }
        header { padding: 18px max(20px, calc((100% - 1120px) / 2)); background: #fff; border-bottom: 1px solid #d1d5db; display: flex; justify-content: space-between; gap: 16px; }
        header a, .file-link { color: #1d4ed8; }
        main { max-width: 1120px; margin: 32px auto; padding: 0 20px 36px; }
        h1, h2 { color: #1e3a8a; }
        section { background: #fff; border: 1px solid #d1d5db; border-radius: 10px; padding: 20px; margin-top: 18px; }
        .meeting { border-top: 1px solid #d1d5db; padding: 18px 0; }
        .columns { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 340px), 1fr)); gap: 16px; }
        label { display: block; margin: 12px 0 5px; font-weight: 600; }
        input, textarea, select, button { font: inherit; }
        input:not([type="hidden"]):not([type="radio"]), textarea, select { width: 100%; max-width: 100%; padding: 10px; border: 1px solid #6b7280; border-radius: 5px; background: #fff; color: #111827; }
        textarea { min-height: 100px; resize: vertical; }
        a, button, label[for], select, input[type="radio"], input[type="checkbox"] { cursor: pointer; }
        button, .button { display: inline-flex; min-height: 44px; align-items: center; justify-content: center; border: 0; border-radius: 7px; background: #2554e8; color: #fff; padding: 10px 16px; text-decoration: none; margin-top: 10px; }
        button:hover, .button:hover { background: #1d4ed8; }
        button:active, .button:active { background: #1e40af; }
        button:disabled { background: #6b7280; cursor: not-allowed; }
        button.danger { background: #7f1d1d; }
        button.danger:hover { background: #991b1b; }
        a:focus-visible, button:focus-visible, input:focus-visible, textarea:focus-visible, select:focus-visible { outline: 3px solid #111827; outline-offset: 3px; }
        .message { padding: 12px 14px; border: 1px solid #6b7280; border-radius: 7px; }
        .empty { color: #374151; }
        .record { padding: 14px 0; border-top: 1px solid #d1d5db; }
        .record:first-child { border-top: 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; border-bottom: 1px solid #d1d5db; text-align: left; vertical-align: top; }
        .radio-row { display: flex; gap: 12px; flex-wrap: wrap; }
        .radio-row label { display: inline-flex; gap: 5px; align-items: center; margin: 8px 0; font-weight: 400; }
        @media (max-width: 600px) { header { flex-wrap: wrap; } main { margin-top: 20px; } section { padding: 15px; } table { display: block; overflow-x: auto; } }
    </style>
</head>
<body>
    <header>
        <strong>EduSpace / Pengelolaan kelas</strong>
        <nav aria-label="Navigasi dosen"><a href="dashboard.php">Daftar kelas</a></nav>
    </header>
    <main>
        <h1><?= h($class['nama_kelas']) ?> · <?= h($class['nama_matkul']) ?></h1>
        <p><?= (int) $class['sks'] ?> SKS · <?= h($class['nama_dosen']) ?> · TA <?= h($class['tahun_ajaran']) ?>, <?= h($class['semester']) ?></p>
        <p id="loading-status" class="message" role="status" aria-live="polite" hidden></p>
        <?php if ($message !== ''): ?><p class="message" role="status"><?= h($message) ?></p><?php endif; ?>

        <section>
            <h2>Silabus / RPS</h2>
            <form action="pertemuan_proses.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                <input type="hidden" name="action" value="save_silabus">
                <input type="hidden" name="id_kelas" value="<?= (int) $classId ?>">
                <label for="deskripsi">Deskripsi mata kuliah</label>
                <textarea id="deskripsi" name="deskripsi_mk"><?= h((string) $silabus['deskripsi_mk']) ?></textarea>
                <label for="capaian">Capaian pembelajaran</label>
                <textarea id="capaian" name="capaian_pembelajaran"><?= h((string) $silabus['capaian_pembelajaran']) ?></textarea>
                <button type="submit">Simpan silabus</button>
            </form>
        </section>

        <section>
            <h2>Daftar pertemuan</h2>
            <?php if ($meetings === []): ?><p class="empty">Belum ada pertemuan. Tambahkan pertemuan untuk mulai mengisi materi atau tugas.</p><?php endif; ?>
            <?php foreach ($meetings as $meeting): ?>
                <div class="record">
                    <strong>Pertemuan <?= (int) $meeting['pertemuan_ke'] ?> · <?= h($meeting['topik_bahasan']) ?></strong>
                    <p><?= h($meeting['tanggal_pertemuan']) ?></p>
                    <form action="pertemuan_proses.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                        <input type="hidden" name="action" value="update_meeting">
                        <input type="hidden" name="id_kelas" value="<?= (int) $classId ?>">
                        <input type="hidden" name="id_pertemuan" value="<?= (int) $meeting['id_pertemuan'] ?>">
                        <div class="columns">
                            <div><label for="edit-nomor-<?= (int) $meeting['id_pertemuan'] ?>">Nomor</label><input id="edit-nomor-<?= (int) $meeting['id_pertemuan'] ?>" type="number" name="pertemuan_ke" min="1" value="<?= (int) $meeting['pertemuan_ke'] ?>" required></div>
                            <div><label for="edit-tanggal-<?= (int) $meeting['id_pertemuan'] ?>">Tanggal</label><input id="edit-tanggal-<?= (int) $meeting['id_pertemuan'] ?>" type="date" name="tanggal_pertemuan" value="<?= h($meeting['tanggal_pertemuan']) ?>" required></div>
                        </div>
                        <label for="edit-topik-<?= (int) $meeting['id_pertemuan'] ?>">Topik</label>
                        <input id="edit-topik-<?= (int) $meeting['id_pertemuan'] ?>" type="text" name="topik_bahasan" value="<?= h($meeting['topik_bahasan']) ?>" maxlength="150" required>
                        <button type="submit">Perbarui pertemuan</button>
                    </form>
                    <form class="inline" action="pertemuan_proses.php" method="post" onsubmit="return confirm('Hapus pertemuan dan seluruh data terkait?')">
                        <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                        <input type="hidden" name="action" value="delete_meeting">
                        <input type="hidden" name="id_kelas" value="<?= (int) $classId ?>">
                        <input type="hidden" name="id_pertemuan" value="<?= (int) $meeting['id_pertemuan'] ?>">
                        <button class="danger" type="submit">Hapus pertemuan</button>
                    </form>
                </div>
            <?php endforeach; ?>
            <form action="pertemuan_proses.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                <input type="hidden" name="action" value="add_meeting">
                <input type="hidden" name="id_kelas" value="<?= (int) $classId ?>">
                <div class="columns">
                    <div><label for="pertemuan-ke">Nomor pertemuan</label><input id="pertemuan-ke" type="number" name="pertemuan_ke" min="1" required></div>
                    <div><label for="tanggal">Tanggal</label><input id="tanggal" type="date" name="tanggal_pertemuan" required></div>
                </div>
                <label for="topik">Topik bahasan</label>
                <input id="topik" type="text" name="topik_bahasan" maxlength="150" required>
                <button type="submit">Tambah pertemuan</button>
            </form>
        </section>

        <section>
            <h2>Materi, tugas, penilaian, dan presensi</h2>
            <?php if ($meetings === []): ?><p class="empty">Tambahkan pertemuan terlebih dahulu.</p><?php endif; ?>
            <?php foreach ($meetings as $meeting): ?>
                <article class="meeting">
                    <h3>Pertemuan <?= (int) $meeting['pertemuan_ke'] ?> · <?= h($meeting['topik_bahasan']) ?></h3>
                    <?php
                    $meetingRecords = array_values(array_filter(
                        $records,
                        static fn (array $record): bool => (int) $record['id_pertemuan'] === (int) $meeting['id_pertemuan']
                    ));
                    $materials = [];
                    $tasks = [];
                    foreach ($meetingRecords as $record) {
                        if ($record['id_materi'] !== null) {
                            $materials[(int) $record['id_materi']] = $record;
                        }
                        if ($record['id_tugas'] !== null) {
                            $tasks[(int) $record['id_tugas']][(int) ($record['id_pengumpulan'] ?? 0)] = $record;
                        }
                    }
                    ?>
                    <div class="columns">
                        <div>
                            <h4>Materi</h4>
                            <?php if ($materials === []): ?><p class="empty">Belum ada materi.</p><?php endif; ?>
                            <?php foreach ($materials as $material): ?>
                                <div class="record">
                                    <a class="file-link" href="../uploads/materi/<?= rawurlencode(basename($material['file_materi'])) ?>"><?= h($material['judul_materi']) ?></a>
                                    <form action="pertemuan_proses.php" method="post">
                                        <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                                        <input type="hidden" name="action" value="update_material">
                                        <input type="hidden" name="id_kelas" value="<?= (int) $classId ?>">
                                        <input type="hidden" name="id_materi" value="<?= (int) $material['id_materi'] ?>">
                                        <label for="edit-materi-<?= (int) $material['id_materi'] ?>">Ubah judul materi</label>
                                        <input id="edit-materi-<?= (int) $material['id_materi'] ?>" type="text" name="judul_materi" value="<?= h($material['judul_materi']) ?>" maxlength="150" required>
                                        <button type="submit">Perbarui materi</button>
                                    </form>
                                    <form action="pertemuan_proses.php" method="post" onsubmit="return confirm('Hapus materi ini?')">
                                        <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                                        <input type="hidden" name="action" value="delete_material">
                                        <input type="hidden" name="id_kelas" value="<?= (int) $classId ?>">
                                        <input type="hidden" name="id_materi" value="<?= (int) $material['id_materi'] ?>">
                                        <button class="danger" type="submit">Hapus materi</button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                            <form action="pertemuan_proses.php" method="post" enctype="multipart/form-data">
                                <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                                <input type="hidden" name="action" value="add_material">
                                <input type="hidden" name="id_kelas" value="<?= (int) $classId ?>">
                                <input type="hidden" name="id_pertemuan" value="<?= (int) $meeting['id_pertemuan'] ?>">
                                <label for="judul-materi-<?= (int) $meeting['id_pertemuan'] ?>">Judul materi</label>
                                <input id="judul-materi-<?= (int) $meeting['id_pertemuan'] ?>" type="text" name="judul_materi" maxlength="150" required>
                                <label for="file-materi-<?= (int) $meeting['id_pertemuan'] ?>">File materi, maksimal 10 MB</label>
                                <input id="file-materi-<?= (int) $meeting['id_pertemuan'] ?>" type="file" name="file_materi" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip" required>
                                <button type="submit">Unggah materi</button>
                            </form>
                        </div>
                        <div>
                            <h4>Tugas</h4>
                            <?php if ($tasks === []): ?><p class="empty">Belum ada tugas.</p><?php endif; ?>
                            <?php foreach ($tasks as $taskRecords): ?>
                                <?php $task = reset($taskRecords); ?>
                                <div class="record">
                                    <h5><?= h($task['judul_tugas']) ?></h5>
                                    <p><?= nl2br(h((string) $task['instruksi'])) ?></p>
                                    <p>Tenggat: <?= h($task['tenggat_waktu']) ?></p>
                                    <?php foreach ($taskRecords as $submission): ?>
                                        <?php if (empty($submission['id_pengumpulan'])) { continue; } ?>
                                        <form action="nilai_proses.php" method="post">
                                            <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                                            <input type="hidden" name="id_kelas" value="<?= (int) $classId ?>">
                                            <input type="hidden" name="id_pengumpulan" value="<?= (int) $submission['id_pengumpulan'] ?>">
                                            <p><?= h($submission['nama_mahasiswa']) ?> (<?= h($submission['nim']) ?>) · <a class="file-link" href="../uploads/jawaban/<?= rawurlencode(basename($submission['file_jawaban'])) ?>">Unduh jawaban</a></p>
                                            <label for="nilai-<?= (int) $submission['id_pengumpulan'] ?>">Nilai 0 sampai 100</label>
                                            <input id="nilai-<?= (int) $submission['id_pengumpulan'] ?>" type="number" name="nilai" min="0" max="100" step="0.01" value="<?= $submission['nilai'] === null ? '' : h((string) $submission['nilai']) ?>" required>
                                            <label for="catatan-<?= (int) $submission['id_pengumpulan'] ?>">Catatan dosen</label>
                                            <textarea id="catatan-<?= (int) $submission['id_pengumpulan'] ?>" name="catatan_dosen"><?= h((string) $submission['catatan_dosen']) ?></textarea>
                                            <button type="submit">Simpan nilai</button>
                                        </form>
                                    <?php endforeach; ?>
                                    <form action="pertemuan_proses.php" method="post">
                                        <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                                        <input type="hidden" name="action" value="update_task">
                                        <input type="hidden" name="id_kelas" value="<?= (int) $classId ?>">
                                        <input type="hidden" name="id_tugas" value="<?= (int) $task['id_tugas'] ?>">
                                        <label for="edit-judul-tugas-<?= (int) $task['id_tugas'] ?>">Ubah judul tugas</label>
                                        <input id="edit-judul-tugas-<?= (int) $task['id_tugas'] ?>" type="text" name="judul_tugas" value="<?= h($task['judul_tugas']) ?>" maxlength="150" required>
                                        <label for="edit-instruksi-<?= (int) $task['id_tugas'] ?>">Ubah instruksi</label>
                                        <textarea id="edit-instruksi-<?= (int) $task['id_tugas'] ?>" name="instruksi"><?= h((string) $task['instruksi']) ?></textarea>
                                        <label for="edit-tenggat-<?= (int) $task['id_tugas'] ?>">Ubah tenggat waktu</label>
                                        <input id="edit-tenggat-<?= (int) $task['id_tugas'] ?>" type="datetime-local" name="tenggat_waktu" value="<?= h(date('Y-m-d\TH:i', strtotime($task['tenggat_waktu']))) ?>" required>
                                        <button type="submit">Perbarui tugas</button>
                                    </form>
                                    <form action="pertemuan_proses.php" method="post" onsubmit="return confirm('Hapus tugas beserta pengumpulan dan nilai?')">
                                        <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                                        <input type="hidden" name="action" value="delete_task">
                                        <input type="hidden" name="id_kelas" value="<?= (int) $classId ?>">
                                        <input type="hidden" name="id_tugas" value="<?= (int) $task['id_tugas'] ?>">
                                        <button class="danger" type="submit">Hapus tugas</button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                            <form action="pertemuan_proses.php" method="post">
                                <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                                <input type="hidden" name="action" value="add_task">
                                <input type="hidden" name="id_kelas" value="<?= (int) $classId ?>">
                                <input type="hidden" name="id_pertemuan" value="<?= (int) $meeting['id_pertemuan'] ?>">
                                <label for="judul-tugas-<?= (int) $meeting['id_pertemuan'] ?>">Judul tugas</label>
                                <input id="judul-tugas-<?= (int) $meeting['id_pertemuan'] ?>" type="text" name="judul_tugas" maxlength="150" required>
                                <label for="instruksi-<?= (int) $meeting['id_pertemuan'] ?>">Instruksi</label>
                                <textarea id="instruksi-<?= (int) $meeting['id_pertemuan'] ?>" name="instruksi"></textarea>
                                <label for="tenggat-<?= (int) $meeting['id_pertemuan'] ?>">Tenggat waktu</label>
                                <input id="tenggat-<?= (int) $meeting['id_pertemuan'] ?>" type="datetime-local" name="tenggat_waktu" required>
                                <button type="submit">Buat tugas</button>
                            </form>
                        </div>
                    </div>
                    <h4>Presensi peserta</h4>
                    <?php if ($participants === []): ?>
                        <p class="empty">Belum ada mahasiswa yang bergabung.</p>
                    <?php else: ?>
                        <form action="../mahasiswa/presensi_proses.php" method="post">
                            <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                            <input type="hidden" name="id_kelas" value="<?= (int) $classId ?>">
                            <input type="hidden" name="id_pertemuan" value="<?= (int) $meeting['id_pertemuan'] ?>">
                            <table>
                                <thead><tr><th>NIM</th><th>Nama</th><th>Status</th></tr></thead>
                                <tbody>
                                <?php foreach ($participants as $participant): ?>
                                    <?php
                                    $attendanceStmt = mysqli_prepare($conn, 'SELECT status_kehadiran FROM presensi WHERE id_pertemuan = ? AND nim = ?');
                                    mysqli_stmt_bind_param($attendanceStmt, 'is', $meeting['id_pertemuan'], $participant['nim']);
                                    mysqli_stmt_execute($attendanceStmt);
                                    $attendance = mysqli_fetch_assoc(mysqli_stmt_get_result($attendanceStmt));
                                    mysqli_stmt_close($attendanceStmt);
                                    $currentStatus = $attendance['status_kehadiran'] ?? '';
                                    ?>
                                    <tr>
                                        <td><?= h($participant['nim']) ?></td>
                                        <td><?= h($participant['nama_mahasiswa']) ?></td>
                                        <td><div class="radio-row">
                                            <?php foreach (['Hadir', 'Izin', 'Sakit', 'Alpha'] as $status): ?>
                                                <label><input type="radio" name="status[<?= h($participant['nim']) ?>]" value="<?= h($status) ?>" <?= $currentStatus === $status ? 'checked' : '' ?> required> <?= h($status) ?></label>
                                            <?php endforeach; ?>
                                        </div></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                            <button type="submit">Simpan presensi</button>
                        </form>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </section>
    </main>
    <footer><p>EduSpace · Portal akademik</p></footer>
    <script>
        document.addEventListener('submit', () => {
            const status = document.getElementById('loading-status');
            status.textContent = 'Memproses perubahan...';
            status.hidden = false;
        });
    </script>
</body>
</html>
