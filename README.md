# EduSpace - Sistem Pembelajaran Daring Terpadu (LMS)

**EduSpace** adalah aplikasi manajemen pembelajaran daring (*Learning Management System*) berbasis **PHP Native** dan **MySQL/MariaDB** yang dirancang dengan arsitektur basis data relasional ternormalisasi (**3NF**). Sistem ini menerapkan konsep *View Schema* dengan satu basis data terpusat untuk melayani dua peran (*role*) pengguna, yaitu **Dosen** dan **Mahasiswa**.

---

## Daftar Isi
1. [Fitur Utama](#fitur-utama)
2. [Teknologi & Komponen](#teknologi--komponen)
3. [Arsitektur & Struktur Database (3NF)](#arsitektur--struktur-database-3nf)
4. [Struktur Direktori Proyek](#struktur-direktori-proyek)
5. [Screenshot & Penjelasan Fitur](#screenshot--penjelasan-fitur)

---

## Fitur Utama

### POV Mahasiswa
- **Autentikasi & Registrasi:** Pendaftaran akun baru yang terhubung otomatis dengan profil mahasiswa dan program studi/jurusan.
- **Manajemen Kelas:** Melihat daftar kelas yang diikuti dan bergabung ke kelas mata kuliah yang tersedia.
- **Akses Bahan Ajar:** Melihat informasi silabus/RPS (deskripsi mata kuliah, capaian pembelajaran, dan unduh file RPS) serta mengunduh materi per pertemuan.
- **Presensi Mandiri:** Mengisi status kehadiran (`Hadir`, `Izin`, `Sakit`, `Alpha`) pada setiap sesi pertemuan.
- **Pengumpulan Tugas & Nilai:** Mengunggah file jawaban tugas (mendukung kirim ulang sebelum tenggat/penilaian) serta melihat nilai dan catatan evaluasi dari dosen.

### POV Dosen (Admin / Pengampu)
- **Dashboard Pengampu:** Melihat ringkasan kelas yang diampu beserta informasi mata kuliah, SKS, tahun akademik, dan jumlah mahasiswa terdaftar.
- **Kelola Pertemuan & Silabus:** Mengatur dokumen silabus/RPS kelas (relasi 1:1) serta membuat sesi pertemuan mingguan.
- **Distribusi Materi & Penugasan:** Mengunggah file modul pembelajaran (`PDF`, `PPT`, `DOCX`, `ZIP`) dan membuat tugas lengkap dengan instruksi serta tenggat waktu.
- **Evaluasi & Penilaian:** Mengunduh jawaban tugas mahasiswa, memberikan skor nilai, dan menambahkan catatan umpan balik.
- **Rekap Presensi:** Memantau daftar kehadiran seluruh mahasiswa pada tiap pertemuan.

---

## Teknologi & Komponen

| Komponen | Keterangan |
|---|---|
| **Bahasa Pemrograman** | PHP 8 (Native, tanpa framework) |
| **Basis Data** | MySQL / MariaDB (Skema 3NF, 14 Tabel) |
| **Driver Database** | MySQLi (*Prepared Statements* untuk keamanan dari SQL Injection) |
| **Antarmuka (Frontend)** | HTML5, CSS3 |
| **Server Lokal** | Laragon / XAMPP / PHP Built-in Web Server |

---

## Arsitektur & Struktur Database (3NF)

![ERD](screenshots/erd.png)

Perancangan konseptual menggunakan **ERD Notasi Chen** dengan total **14 Entitas** (11 entitas utama dan 3 *associative entity*), hierarki spesialisasi **ISA** pada entitas `USERS` untuk memisahkan profil `DOSEN` dan `MAHASISWA`, serta penerapan kardinalitas eksplisit (**1:1**, **1:N**, dan **M:N**).

![Struktur Database](screenshots/Struktur-Database.png)

### Daftar Tabel (14 Entitas)

| No | Nama Tabel | Jenis Entitas | Keterangan & Relasi |
|---|---|---|---|
| 1 | `users` | Superclass (ISA) | Autentikasi terpusat (`username`, `email`, `password`, `role`) |
| 2 | `dosen` | Subclass (ISA) | Profil dosen pengampu (1:1 ke `users`) |
| 3 | `jurusan` | Strong Entity | Master data jurusan / program studi |
| 4 | `mahasiswa` | Subclass (ISA) | Profil mahasiswa (1:1 ke `users`, N:1 ke `jurusan`) |
| 5 | `mata_kuliah` | Strong Entity | Master data kode mata kuliah, nama, dan jumlah SKS |
| 6 | `tahun_akademik` | Strong Entity | Master periode tahun ajaran, semester, dan status aktif |
| 7 | `kelas` | Strong Entity | Kelas perkuliahan (FK ke `mata_kuliah`, `dosen`, `tahun_akademik`) |
| 8 | `silabus` | Strong Entity | Rencana Pembelajaran Semester / RPS (1:1 ke `kelas` dengan `UNIQUE FK`) |
| 9 | `peserta_kelas` | Associative (M:N) | Mencatat keanggotaan `mahasiswa` pada `kelas` beserta `tanggal_gabung` |
| 10 | `pertemuan` | Strong Entity | Sesi pertemuan mingguan dalam suatu `kelas` |
| 11 | `presensi` | Associative (M:N) | Mencatat kehadiran `mahasiswa` pada tiap `pertemuan` |
| 12 | `materi` | Strong Entity | Bahan ajar/modul yang diunggah pada tiap `pertemuan` |
| 13 | `tugas` | Strong Entity | Daftar penugasan dan tenggat waktu pada tiap `pertemuan` |
| 14 | `pengumpulan_tugas` | Associative (M:N) | Mencatat `file_jawaban`, `waktu_kumpul`, `nilai`, dan `catatan_dosen` |

---

## Struktur Direktori Proyek

```text
ProjekBasdat/
├── config/
│   ├── koneksi.php            # Konfigurasi koneksi MySQLi
│   └── auth_check.php         # Middleware pengecekan sesi & hak akses role
├── auth/
│   ├── login_proses.php       # Proses autentikasi 2 POV (Dosen & Mahasiswa)
│   ├── register_proses.php    # Proses registrasi transaksi multi-tabel
│   └── logout.php             # Penghancuran sesi pengguna
├── dosen/
│   ├── dashboard.php          # Halaman utama POV Dosen
│   ├── kelas_detail.php       # Kelola pertemuan, materi, dan tugas
│   ├── pertemuan_proses.php   # Handler CRUD pertemuan, upload materi & tugas
│   └── nilai_proses.php       # Handler input nilai & catatan evaluasi
├── mahasiswa/
│   ├── dashboard.php          # Halaman utama POV Mahasiswa
│   ├── gabung_kelas.php       # Pendaftaran mahasiswa ke kelas
│   ├── presensi_proses.php    # Handler pengisian presensi mandiri
│   └── kumpul_tugas.php       # Handler upload file jawaban tugas
├── uploads/
│   ├── rps/                   # Penyimpanan file dokumen RPS/Silabus
│   ├── materi/                # Penyimpanan file modul materi dosen
│   └── jawaban/               # Penyimpanan file jawaban tugas mahasiswa
├── screenshots/               # Dokumentasi tangkapan layar aplikasi & ERD
├── database.sql               # Skrip DDL 14 tabel & data dummy awal
├── index.php                  # Halaman landing / login utama
└── README.md