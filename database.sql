CREATE TABLE users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('dosen', 'mahasiswa') NOT NULL
);

CREATE TABLE dosen (
    id_dosen VARCHAR(20) PRIMARY KEY,
    id_user INT NOT NULL UNIQUE,
    nama_dosen VARCHAR(100) NOT NULL,
    jabatan VARCHAR(50),
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE jurusan (
    kode_jurusan VARCHAR(10) PRIMARY KEY,
    nama_jurusan VARCHAR(100) NOT NULL
);

CREATE TABLE mahasiswa (
    nim VARCHAR(20) PRIMARY KEY,
    id_user INT NOT NULL UNIQUE,
    kode_jurusan VARCHAR(10) NOT NULL,
    nama_mahasiswa VARCHAR(100) NOT NULL,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (kode_jurusan) REFERENCES jurusan(kode_jurusan) ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE TABLE mata_kuliah (
    kode_matkul VARCHAR(15) PRIMARY KEY,
    nama_matkul VARCHAR(100) NOT NULL,
    sks INT NOT NULL
);

CREATE TABLE tahun_akademik (
    id_tahun_akademik INT AUTO_INCREMENT PRIMARY KEY,
    tahun_ajaran VARCHAR(20) NOT NULL,
    semester ENUM('Ganjil', 'Genap') NOT NULL,
    status_aktif ENUM('Aktif', 'Nonaktif') DEFAULT 'Aktif'
);

CREATE TABLE kelas (
    id_kelas INT AUTO_INCREMENT PRIMARY KEY,
    kode_matkul VARCHAR(15) NOT NULL,
    id_dosen VARCHAR(20) NOT NULL,
    id_tahun_akademik INT NOT NULL,
    nama_kelas VARCHAR(50) NOT NULL,
    FOREIGN KEY (kode_matkul) REFERENCES mata_kuliah(kode_matkul) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (id_dosen) REFERENCES dosen(id_dosen) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (id_tahun_akademik) REFERENCES tahun_akademik(id_tahun_akademik) ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE TABLE silabus (
    id_silabus INT AUTO_INCREMENT PRIMARY KEY,
    id_kelas INT NOT NULL UNIQUE,
    deskripsi_mk TEXT,
    capaian_pembelajaran TEXT,
    file_rps VARCHAR(255),
    FOREIGN KEY (id_kelas) REFERENCES kelas(id_kelas) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE peserta_kelas (
    id_peserta INT AUTO_INCREMENT PRIMARY KEY,
    nim VARCHAR(20) NOT NULL,
    id_kelas INT NOT NULL,
    tanggal_gabung DATE NOT NULL,
    UNIQUE (nim, id_kelas),
    FOREIGN KEY (nim) REFERENCES mahasiswa(nim) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_kelas) REFERENCES kelas(id_kelas) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE pertemuan (
    id_pertemuan INT AUTO_INCREMENT PRIMARY KEY,
    id_kelas INT NOT NULL,
    pertemuan_ke INT NOT NULL,
    topik_bahasan VARCHAR(150) NOT NULL,
    tanggal_pertemuan DATE NOT NULL,
    FOREIGN KEY (id_kelas) REFERENCES kelas(id_kelas) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE presensi (
    id_presensi INT AUTO_INCREMENT PRIMARY KEY,
    id_pertemuan INT NOT NULL,
    nim VARCHAR(20) NOT NULL,
    status_kehadiran ENUM('Hadir', 'Izin', 'Sakit', 'Alpha') NOT NULL,
    UNIQUE (id_pertemuan, nim),
    FOREIGN KEY (id_pertemuan) REFERENCES pertemuan(id_pertemuan) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (nim) REFERENCES mahasiswa(nim) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE materi (
    id_materi INT AUTO_INCREMENT PRIMARY KEY,
    id_pertemuan INT NOT NULL,
    judul_materi VARCHAR(150) NOT NULL,
    file_materi VARCHAR(255) NOT NULL,
    waktu_unggah DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pertemuan) REFERENCES pertemuan(id_pertemuan) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE tugas (
    id_tugas INT AUTO_INCREMENT PRIMARY KEY,
    id_pertemuan INT NOT NULL,
    judul_tugas VARCHAR(150) NOT NULL,
    instruksi TEXT,
    tenggat_waktu DATETIME NOT NULL,
    FOREIGN KEY (id_pertemuan) REFERENCES pertemuan(id_pertemuan) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE pengumpulan_tugas (
    id_pengumpulan INT AUTO_INCREMENT PRIMARY KEY,
    id_tugas INT NOT NULL,
    nim VARCHAR(20) NOT NULL,
    file_jawaban VARCHAR(255) NOT NULL,
    waktu_kumpul DATETIME DEFAULT CURRENT_TIMESTAMP,
    nilai DECIMAL(5,2) DEFAULT NULL,
    catatan_dosen TEXT DEFAULT NULL,
    UNIQUE (id_tugas, nim),
    FOREIGN KEY (id_tugas) REFERENCES tugas(id_tugas) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (nim) REFERENCES mahasiswa(nim) ON DELETE CASCADE ON UPDATE CASCADE
);

INSERT INTO jurusan VALUES ('ILKOM', 'Ilmu Komputer'), ('PILKOM', 'Pendidikan Ilmu Komputer');
INSERT INTO mata_kuliah VALUES ('IK210', 'Sistem Basis Data', 4), ('IK220', 'Pemrograman Web', 3);
INSERT INTO tahun_akademik (tahun_ajaran, semester, status_aktif) VALUES ('2026/2027', 'Ganjil', 'Aktif');

INSERT INTO users (username, email, password, role) VALUES 
('dosen_yuli', 'yuli@upi.edu', '123456', 'dosen'),
('2511615', 'firdaus@upi.edu', '123456', 'mahasiswa');

INSERT INTO dosen VALUES ('199001012020', 1, 'Yuli Sopianti, S.Pd., M.Kom.', 'Dosen Pengampu');
INSERT INTO mahasiswa VALUES ('2511615', 2, 'PILKOM', 'Muhammad Firdaus');

INSERT INTO kelas (kode_matkul, id_dosen, id_tahun_akademik, nama_kelas) VALUES ('IK210', '199001012020', 1, 'PILKOM C');
INSERT INTO silabus (id_kelas, deskripsi_mk, capaian_pembelajaran, file_rps) VALUES (1, 'Mempelajari perancangan ERD, Normalisasi, dan SQL.', 'Mahasiswa mampu merancang basis data relasional 3NF.', 'rps_basdat.pdf');
INSERT INTO peserta_kelas (nim, id_kelas, tanggal_gabung) VALUES ('2511615', 1, '2026-09-01');
INSERT INTO pertemuan (id_kelas, pertemuan_ke, topik_bahasan, tanggal_pertemuan) VALUES (1, 1, 'Konsep Basis Data & ERD Chen', '2026-09-07');