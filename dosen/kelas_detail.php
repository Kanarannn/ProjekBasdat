<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kelas - Portal Guru</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f6f7f9; color: #1f2937; min-height: 100vh; display: flex; }

        /* ===== Sidebar & Topbar ===== */
        .sidebar { width: 240px; min-width: 240px; background: #fff; border-right: 1px solid #eef0f4; display: flex; flex-direction: column; justify-content: space-between; padding: 28px 16px 24px; position: sticky; top: 0; height: 100vh; }
        .nav-menu { margin-top: 56px; }
        .nav-item { display: flex; align-items: center; gap: 12px; padding: 12px 18px; border-radius: 10px; text-decoration: none; font-size: 14px; font-weight: 600; color: #2554e8; background: #e4ebff; }
        .sidebar-footer { border-top: 1px solid #e5e7eb; padding-top: 16px; padding-left: 6px; }
        .portal-badge { display: inline-block; background: #e4ebff; color: #2554e8; font-size: 9.5px; font-weight: 700; padding: 4px 8px; border-radius: 5px; margin-bottom: 8px; }
        .user-name { font-size: 13px; font-weight: 700; color: #1e3a8a; margin-bottom: 3px; }
        .user-meta { font-size: 11px; color: #3b5998; }
        .logout-link { display: inline-block; margin-top: 10px; font-size: 11.5px; color: #dc2626; text-decoration: none; font-weight: 500; }

        .main-wrapper { flex: 1; display: flex; flex-direction: column; }
        .topbar { background: #fff; height: 76px; padding: 0 36px; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #f0f1f5; }
        .semester-badge { display: inline-flex; align-items: center; gap: 8px; background: #dcfce7; border: 1px solid #86efac; color: #15803d; font-size: 13px; font-weight: 600; padding: 8px 16px; border-radius: 8px; }
        .semester-dot { width: 8px; height: 8px; background: #22c55e; border-radius: 50%; }

        /* Switcher bantu untuk pratinjau View Kelas vs View Pertemuan */
        .preview-switcher { display: flex; gap: 8px; }
        .preview-btn { background: #f1f5f9; border: 1px solid #cbd5e1; color: #334155; padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer; }
        .preview-btn.active { background: #1e293b; color: #fff; border-color: #1e293b; }

        .content { padding: 32px 48px 60px; max-width: 1040px; width: 100%; }

        /* Breadcrumb */
        .breadcrumb { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; color: #6b7280; text-decoration: none; margin-bottom: 18px; cursor: pointer; }
        .breadcrumb:hover { color: #1e3a8a; }
        .breadcrumb span.active { color: #2554e8; font-weight: 600; }

        /* Banner Navy */
        .hero-banner { background: #222e42; color: #fff; border-radius: 16px; padding: 28px 32px; margin-bottom: 20px; position: relative; }
        .code-pill { display: inline-block; background: rgba(255,255,255,0.14); color: #cbd5e1; font-size: 11px; font-weight: 600; padding: 4px 10px; border-radius: 6px; margin-bottom: 12px; }
        .hero-banner h1 { font-size: 28px; font-weight: 700; margin-bottom: 6px; letter-spacing: -.4px; }
        .hero-banner p { font-size: 13.5px; color: #cbd5e1; }
        .hero-bottom-row { display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; }

        /* Buttons */
        .btn-blue { display: inline-flex; align-items: center; gap: 7px; background: #2554e8; color: #fff; border: none; border-radius: 8px; padding: 10px 16px; font-family: inherit; font-size: 13px; font-weight: 600; text-decoration: none; cursor: pointer; transition: .2s; }
        .btn-blue:hover { background: #1d4ed8; }
        .btn-sm { padding: 8px 14px; font-size: 12px; }
        .btn-green { display: inline-flex; align-items: center; gap: 7px; background: #65a30d; color: #fff; border: none; border-radius: 8px; padding: 9px 18px; font-family: inherit; font-size: 13px; font-weight: 600; cursor: pointer; transition: .2s; }
        .btn-green:hover { background: #4d7c0f; }
        .btn-danger-icon { width: 32px; height: 32px; border-radius: 8px; background: #fee2e2; color: #dc2626; border: none; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; transition: .2s; }
        .btn-danger-icon:hover { background: #fecaca; }

        /* Card Putih & RPS */
        .white-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; padding: 22px 26px; margin-bottom: 24px; }
        .card-section-label { font-size: 11.5px; font-weight: 700; color: #9ca3af; letter-spacing: .4px; text-transform: uppercase; padding-bottom: 12px; border-bottom: 1px solid #f1f5f9; margin-bottom: 14px; }
        .desc-text { font-size: 13.5px; line-height: 1.65; color: #374151; }
        .card-actions-right { display: flex; justify-content: flex-end; margin-top: 16px; }

        .rps-box { display: none; background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; overflow: hidden; margin-bottom: 28px; box-shadow: 0 8px 24px rgba(0,0,0,0.04); }
        .rps-box.show { display: block; }
        .rps-header { background: #222e42; color: #fff; padding: 14px 24px; font-size: 13.5px; font-weight: 600; }
        .rps-table { width: 100%; border-collapse: collapse; }
        .rps-table td { padding: 18px 24px; border-bottom: 1px solid #f1f5f9; font-size: 13.5px; line-height: 1.6; vertical-align: top; }
        .rps-table tr:last-child td { border-bottom: none; }
        .rps-table td:first-child { width: 240px; font-weight: 700; color: #1f2937; border-right: 1px solid #f1f5f9; }
        .file-row-flex { display: flex; align-items: center; justify-content: space-between; gap: 16px; }

        /* Daftar Pertemuan */
        .section-header-row { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 16px; }
        .section-heading { font-size: 18px; font-weight: 700; color: #1e3a8a; margin-bottom: 4px; }
        .section-sub { font-size: 13px; color: #6b7280; }
        .meeting-list { display: flex; flex-direction: column; gap: 12px; }
        .meeting-item { display: flex; align-items: center; justify-content: space-between; background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 16px 22px; color: #1f2937; cursor: pointer; transition: .2s; }
        .meeting-item:hover { border-color: #93c5fd; transform: translateX(3px); }
        .meeting-left { display: flex; align-items: center; gap: 16px; }
        .meeting-pill { display: inline-flex; align-items: center; gap: 6px; background: #f1f5f9; color: #475569; font-size: 11.5px; font-weight: 700; padding: 6px 12px; border-radius: 6px; }
        .meeting-title { font-size: 15px; font-weight: 700; color: #1e293b; }

        /* Halaman Pertemuan & Tab */
        .meeting-switcher { display: flex; justify-content: flex-end; margin-bottom: 16px; }
        .meeting-select { background: #2554e8; color: #fff; border: none; border-radius: 8px; padding: 10px 16px; font-family: inherit; font-size: 13px; font-weight: 600; cursor: pointer; outline: none; }

        .tab-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 16px; padding: 24px 28px; }
        .tabs-nav { display: flex; align-items: center; gap: 28px; border-bottom: 1px solid #e5e7eb; margin-bottom: 24px; }
        .tab-btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 4px 12px; background: none; border: none; border-bottom: 2.5px solid transparent; font-family: inherit; font-size: 13.5px; font-weight: 600; color: #9ca3af; cursor: pointer; transition: .2s; margin-bottom: -1px; }
        .tab-btn.active { color: #2554e8; border-bottom-color: #2554e8; }
        .tab-pane { display: none; }
        .tab-pane.active { display: block; }

        /* Tab Topik & Bahan Ajar */
        .topic-banner { background: #e5e7eb; color: #1f2937; font-size: 14px; font-weight: 700; padding: 14px 20px; border-radius: 10px; margin-bottom: 18px; }
        .file-box { display: flex; align-items: center; justify-content: space-between; border: 1px solid #e5e7eb; border-radius: 12px; padding: 16px 20px; margin-top: 14px; }
        .file-info { display: flex; align-items: center; gap: 14px; }
        .file-icon { width: 42px; height: 42px; background: #f1f5f9; color: #64748b; border-radius: 8px; display: flex; align-items: center; justify-content: center; }
        .file-name { font-size: 14.5px; font-weight: 700; color: #1f2937; margin-bottom: 3px; }
        .file-meta { font-size: 12px; color: #9ca3af; }
        .file-actions { display: flex; align-items: center; gap: 8px; }

        /* Tab Tugas Guru (Empty State + Tabel Penilaian) */
        .task-container { border: 1px solid #e5e7eb; border-radius: 14px; overflow: hidden; margin-top: 14px; }
        .task-header { background: #222e42; color: #fff; padding: 14px 22px; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .task-header h3 { font-size: 14.5px; font-weight: 700; }
        .task-body { padding: 22px; }

        .empty-task { background: #f3f4f6; border: 1.5px dashed #cbd5e1; border-radius: 12px; padding: 36px 20px; text-align: center; }
        .empty-task h4 { font-size: 15px; font-weight: 700; color: #4b5563; margin: 10px 0 6px; }
        .empty-task p { font-size: 12.5px; color: #6b7280; max-width: 420px; margin: 0 auto 16px; line-height: 1.5; }
        .btn-gray { background: #9ca3af; color: #fff; border: none; border-radius: 8px; padding: 9px 18px; font-size: 12.5px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; }

        .table-card { border: 1px solid #e5e7eb; border-radius: 12px; overflow: hidden; margin-top: 18px; }
        .table-card-title { padding: 12px 18px; font-size: 12.5px; font-weight: 700; color: #374151; border-bottom: 1px solid #e5e7eb; background: #f9fafb; }
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th { text-align: left; font-size: 11px; font-weight: 700; color: #1f2937; text-transform: uppercase; padding: 12px 18px; border-bottom: 1px solid #e5e7eb; background: #fff; }
        .data-table td { padding: 14px 18px; border-bottom: 1px solid #f1f5f9; font-size: 13px; color: #374151; vertical-align: middle; }
        .data-table tr:last-child td { border-bottom: none; }
        .sub-nis { display: block; font-size: 11px; color: #9ca3af; margin-top: 2px; }
        .link-file { color: #2554e8; text-decoration: none; font-weight: 500; font-size: 12.5px; }
        .link-file:hover { text-decoration: underline; }

        /* Tab Presensi Guru (Radio Buttons) */
        .radio-group { display: flex; align-items: center; gap: 18px; flex-wrap: wrap; }
        .radio-label { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; color: #374151; cursor: pointer; }
        .radio-label input[type="radio"] { accent-color: #2554e8; width: 15px; height: 15px; cursor: pointer; }

        /* ===== MODAL POPUP (Edit RPS, Tambah Pertemuan, Tambah Materi, Buat Tugas, Penilaian) ===== */
        .modal-backdrop { display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.65); z-index: 999; align-items: center; justify-content: center; padding: 20px; }
        .modal-backdrop.show { display: flex; }
        .modal-card { background: #fff; border-radius: 18px; width: 100%; max-width: 620px; padding: 28px 30px; box-shadow: 0 24px 48px rgba(0,0,0,0.2); animation: popIn .18s ease-out; }
        @keyframes popIn { from { opacity: 0; transform: scale(.96); } to { opacity: 1; transform: scale(1); } }
        .modal-title { font-size: 17px; font-weight: 700; color: #1e293b; padding-bottom: 14px; border-bottom: 1px solid #e5e7eb; margin-bottom: 18px; }
        .form-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .form-group { margin-bottom: 16px; }
        .form-label { display: block; font-size: 12.5px; font-weight: 700; color: #64748b; margin-bottom: 7px; }
        .form-input, .form-textarea { width: 100%; border: 1px solid #cbd5e1; border-radius: 10px; padding: 11px 14px; font-family: inherit; font-size: 13px; color: #1f2937; outline: none; transition: .2s; }
        .form-input:focus, .form-textarea:focus { border-color: #2554e8; }
        .form-textarea { min-height: 95px; resize: vertical; line-height: 1.5; }

        .dropzone { background: #fff; border: 1.5px dashed #94a3b8; border-radius: 10px; padding: 22px; text-align: center; cursor: pointer; display: block; transition: .2s; }
        .dropzone:hover { border-color: #2554e8; background: #f8fafc; }
        .dropzone p { font-size: 13px; color: #4b5563; margin-top: 6px; }
        .dropzone span.hint { display: block; font-size: 11px; color: #9ca3af; margin-top: 4px; }

        .info-box-gray { background: #e5e7eb; border-radius: 10px; padding: 14px 16px; margin-bottom: 16px; font-size: 12.5px; color: #4b5563; line-height: 1.6; }
        .modal-footer { display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; }
        .btn-cancel { background: #e5e7eb; color: #6b7280; border: none; border-radius: 8px; padding: 10px 20px; font-family: inherit; font-size: 13px; font-weight: 600; cursor: pointer; }
        .btn-cancel:hover { background: #d1d5db; }

        @media (max-width: 900px) {
            body { flex-direction: column; }
            .sidebar { width: 100%; height: auto; position: static; flex-direction: row; padding: 14px 20px; }
            .nav-menu { margin-top: 0; }
            .sidebar-footer { border-top: none; padding-top: 0; text-align: right; }
            .content { padding: 24px 18px; }
            .form-grid-2 { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

    <aside class="sidebar">
        <nav class="nav-menu">
            <a href="dashboard.php" class="nav-item">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M21 5c-1.11-.35-2.33-.5-3.5-.5-1.95 0-4.05.4-5.5 1.5-1.45-1.1-3.55-1.5-5.5-1.5S2.45 4.9 1 6v14.65c0 .25.25.5.5.5.1 0 .15-.05.25-.05C3.1 20.45 5.05 20 6.5 20c1.95 0 4.05.4 5.5 1.5 1.35-.85 3.8-1.5 5.5-1.5 1.65 0 3.35.3 4.75 1.05.1.05.15.05.25.05.25 0 .5-.25.5-.5V6c-.6-.45-1.25-.75-2-1zm0 13.5c-1.1-.35-2.3-.5-3.5-.5-1.7 0-4.15.65-5.5 1.5V8c1.35-.85 3.8-1.5 5.5-1.5 1.2 0 2.4.15 3.5.5v11.5z"/>
                </svg>
                <span>Daftar Kelas</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <span class="portal-badge">PORTAL GURU</span>
            <div class="user-name">Yogi Prasetyo, M.Kom.</div>
            <div class="user-meta">NIP: 198804122015041002</div>
            <a href="../index.php" class="logout-link">Keluar</a>
        </div>
    </aside>

    <div class="main-wrapper">
        <header class="topbar">
            <!-- Switcher Pratinjau UI (Hapus nanti saat tahap PHP) -->
            <div class="preview-switcher">
                <button type="button" class="preview-btn active" id="btnViewKelas" onclick="showView('kelas')">View: Kelola Kelas</button>
                <button type="button" class="preview-btn" id="btnViewPertemuan" onclick="showView('pertemuan')">View: Dalam Pertemuan</button>
            </div>

            <div class="semester-badge">
                <span class="semester-dot"></span>
                <span>TA 2026/2027 &bull; Semester Ganjil</span>
            </div>
        </header>

        <main class="content">
            <!-- =========================================================
                 VIEW 1: KELOLA KELAS & RPS
                 ========================================================= -->
            <div id="viewKelas">
                <a href="dashboard.php" class="breadcrumb">
                    &larr; Kembali ke Daftar Kelas / <span class="active">WEB01 - Pemrograman Web</span>
                </a>

                <div class="hero-banner">
                    <span class="code-pill">MP-WEB01</span>
                    <h1>WEB01 - Pemrograman Web</h1>
                    <div class="hero-bottom-row">
                        <p>Guru Pengampu: Yogi Prasetyo, M.Kom.</p>
                        <button type="button" class="btn-blue btn-sm" onclick="openModal('modalEditRps')">
                            &#9998; Edit RPS / Silabus
                        </button>
                    </div>
                </div>

                <div class="white-card">
                    <div class="card-section-label">Deskripsi Mata Pelajaran & Silabus</div>
                    <p class="desc-text">Mata pelajaran Pemrograman Web membekali peserta didik dengan konsep dan keterampilan dalam merancang serta membangun aplikasi berbasis web yang dinamis dan interaktif. Materi pembelajaran mencakup struktur dasar HTML5, pemformatan tata letak responsif dengan CSS, logika pemrograman sisi klien (client-side) menggunakan JavaScript, serta pemrograman sisi server (server-side) menggunakan PHP Native yang terintegrasi dengan basis data MySQL untuk mengelola operasi CRUD secara terstruktur.</p>
                    <div class="card-actions-right">
                        <button type="button" class="btn-blue" id="toggleRpsBtn" onclick="toggleRps()">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                            <span id="rpsBtnText">RPS / Silabus</span>
                        </button>
                    </div>
                </div>

                <div class="rps-box" id="rpsBox">
                    <div class="rps-header">Rencana Pembelajaran Semester (SILABUS)</div>
                    <table class="rps-table">
                        <tr>
                            <td>Deskripsi Mata Pelajaran</td>
                            <td>Mata pelajaran Pemrograman Web membekali peserta didik dengan konsep dan keterampilan dalam merancang serta membangun aplikasi berbasis web yang dinamis dan interaktif.</td>
                        </tr>
                        <tr>
                            <td>Capaian Pembelajaran</td>
                            <td>
                                1. Menerapkan struktur HTML5 semantik, tata letak CSS responsif, dan logika dasar JavaScript.<br>
                                2. Mengembangkan aplikasi web dinamis dengan PHP Native dan manajemen sesi pengguna.<br>
                                3. Menghubungkan aplikasi web dengan MySQL untuk mengimplementasikan operasi CRUD secara aman.
                            </td>
                        </tr>
                        <tr>
                            <td>Dokumen File RPS</td>
                            <td>
                                <div class="file-row-flex">
                                    <strong>RPS_Pemrograman_Web_XIRPL1.pdf</strong>
                                    <a href="#" class="btn-blue btn-sm">&darr; Unduh PDF</a>
                                </div>
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="section-header-row">
                    <div>
                        <h2 class="section-heading">Daftar Pertemuan</h2>
                        <p class="section-sub">Kelola topik bahasan, bahan ajar, tugas, dan presensi siswa per pertemuan.</p>
                    </div>
                    <button type="button" class="btn-blue btn-sm" onclick="openModal('modalTambahPertemuan')">
                        + Tambah Pertemuan
                    </button>
                </div>

                <div class="meeting-list">
                    <div class="meeting-item" onclick="showView('pertemuan')">
                        <div class="meeting-left">
                            <span class="meeting-pill">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                PERTEMUAN 1
                            </span>
                            <span class="meeting-title">Pengenalan Web, HTML5 Semantik, & CSS Dasar</span>
                        </div>
                        <span style="color:#6b7280; font-size:20px; font-weight:500;">+</span>
                    </div>
                </div>
            </div>

            <!-- =========================================================
                 VIEW 2: DETAIL PERTEMUAN GURU (4 TAB)
                 ========================================================= -->
            <div id="viewPertemuan" style="display: none;">
                <span class="breadcrumb" onclick="showView('kelas')">
                    &larr; Kembali ke WEB01 - Pemrograman Web
                </span>

                <div class="hero-banner">
                    <h1>PERTEMUAN 1</h1>
                    <p>Tanggal Pertemuan: 28-11-2026 13:00</p>
                </div>

                <div class="meeting-switcher">
                    <select class="meeting-select">
                        <option>Pertemuan 1</option>
                        <option>Pertemuan 2</option>
                    </select>
                </div>

                <div class="tab-card">
                    <div class="tabs-nav">
                        <button type="button" class="tab-btn active" onclick="switchTab('topik', this)">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>
                        </button>
                        <button type="button" class="tab-btn" onclick="switchTab('bahan', this)">
                            <span>Bahan Ajar</span>
                        </button>
                        <button type="button" class="tab-btn" onclick="switchTab('tugas', this)">
                            <span>Tugas</span>
                        </button>
                        <button type="button" class="tab-btn" onclick="switchTab('presensi', this)">
                            <span>Presensi</span>
                        </button>
                    </div>

                    <!-- TAB 1: TOPIK BAHASAN -->
                    <div id="tab-topik" class="tab-pane active">
                        <div class="topic-banner">TOPIK BAHASAN</div>
                        <p class="desc-text">Mengidentifikasi arsitektur aplikasi web (client-server), menerapkan struktur dokumen HTML5 semantik, mengatur tata letak antarmuka responsif menggunakan CSS dasar, serta menyiapkan lingkungan kerja pengembangan web lokal.</p>
                    </div>

                    <!-- TAB 2: BAHAN AJAR (GURU) -->
                    <div id="tab-bahan" class="tab-pane">
                        <div class="section-header-row">
                            <div>
                                <h3 class="section-heading">Daftar Bahan Ajar</h3>
                                <p class="section-sub">Modul dan slide pembelajaran untuk Pertemuan 1.</p>
                            </div>
                            <button type="button" class="btn-blue btn-sm" onclick="openModal('modalTambahMateri')">
                                + Tambah Materi
                            </button>
                        </div>

                        <div class="file-box">
                            <div class="file-info">
                                <div class="file-icon">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                </div>
                                <div>
                                    <div class="file-name">Modul 01 - Pengenalan Web, HTML5 Semantik & CSS Dasar</div>
                                    <div class="file-meta">Modul_01_HTML_CSS.pdf &bull; Diunggah: 27-11-2026 19:00</div>
                                </div>
                            </div>
                            <div class="file-actions">
                                <a href="#" class="btn-blue btn-sm">&darr; Unduh</a>
                                <button type="button" class="btn-danger-icon" title="Hapus Materi" onclick="confirm('Hapus materi ini?')">
                                    &#128465;
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 3: TUGAS & PENILAIAN (GURU) -->
                    <div id="tab-tugas" class="tab-pane">
                        <div class="section-header-row">
                            <div>
                                <h3 class="section-heading">Penugasan & Pengumpulan</h3>
                                <p class="section-sub">Buat tugas dan berikan nilai serta catatan untuk jawaban siswa.</p>
                            </div>
                            <button type="button" class="btn-blue btn-sm" onclick="openModal('modalBuatTugas')">
                                + Buat Tugas
                            </button>
                        </div>

                        <!-- State A: Tugas Sudah Ada & Daftar Jawaban Siswa -->
                        <div class="task-container">
                            <div class="task-header">
                                <h3>Tugas 1: Membuat Halaman Profil Responsif</h3>
                            </div>
                            <div class="task-body">
                                <p class="desc-text">Buat halaman profil portofolio sederhana menggunakan elemen semantik HTML5 (header, main, section, footer) dan CSS Flexbox/Grid. Tugas dikumpulkan dalam format pdf dengan nama file: LKM1_NIS_NAMA</p>

                                <div class="table-card">
                                    <div class="table-card-title">Penilaian Tugas Siswa</div>
                                    <table class="data-table">
                                        <thead>
                                            <tr>
                                                <th>SISWA</th>
                                                <th>FILE</th>
                                                <th>NILAI</th>
                                                <th>CATATAN</th>
                                                <th style="text-align:right;">AKSI</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td>
                                                    <strong>Muhammad Firdaus</strong>
                                                    <span class="sub-nis">NIS: 20241001</span>
                                                </td>
                                                <td>
                                                    <a href="#" class="link-file">LKM_20241001_FIRDAUS.pdf</a>
                                                    <span class="sub-nis">2026-12-01 18:41</span>
                                                </td>
                                                <td><strong>90</strong></td>
                                                <td>Pengerjaan sudah...</td>
                                                <td style="text-align:right;">
                                                    <button type="button" class="btn-blue btn-sm" onclick="openGradeModal('Muhammad Firdaus', 'LKM_20241001_FIRDAUS.pdf', '2026-12-01 18:41', '90', 'Pengerjaan sudah baik dan sesuai instruksi.')">
                                                        Edit Nilai
                                                    </button>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>
                                                    <strong>Sylvia Amanda Salsabila</strong>
                                                    <span class="sub-nis">NIS: 2506610204</span>
                                                </td>
                                                <td>
                                                    <a href="#" class="link-file">LKM1_2506610204_SYLVIA.pdf</a>
                                                    <span class="sub-nis">2026-12-01 19:15</span>
                                                </td>
                                                <td>&mdash;</td>
                                                <td>&mdash;</td>
                                                <td style="text-align:right;">
                                                    <button type="button" class="btn-blue btn-sm" onclick="openGradeModal('Sylvia Amanda Salsabila', 'LKM1_2506610204_SYLVIA.pdf', '2026-12-01 19:15', '', '')">
                                                        Beri Nilai
                                                    </button>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- State B: Empty State (jika belum ada tugas) -->
                        <div class="task-container" style="margin-top:24px;">
                            <div class="task-header">
                                <h3>Belum ada tugas (Pratinjau Empty State)</h3>
                            </div>
                            <div class="task-body">
                                <div class="empty-task">
                                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="2"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                                    <h4>Tidak ada tugas</h4>
                                    <p>Belum ada tugas untuk pertemuan ini. Klik tombol "+ Buat Tugas" di atas untuk menambahkan penugasan.</p>
                                    <button type="button" class="btn-gray" onclick="document.querySelectorAll('.tab-btn')[1].click()">
                                        Bahan Ajar
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 4: PRESENSI SISWA OLEH GURU -->
                    <div id="tab-presensi" class="tab-pane">
                        <div class="section-header-row">
                            <div>
                                <h3 class="section-heading">Pengisian Presensi Siswa oleh Guru</h3>
                                <p class="section-sub">Pilih status kehadiran untuk masing-masing peserta kelas, lalu klik Simpan Presensi.</p>
                            </div>
                            <button type="button" class="btn-green" onclick="alert('Presensi siswa berhasil disimpan!')">
                                Simpan Presensi
                            </button>
                        </div>

                        <div class="table-card">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th style="width:140px;">NIS</th>
                                        <th>NAMA SISWA</th>
                                        <th>STATUS KEHADIRAN</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>20241001</td>
                                        <td>Muhammad Firdaus</td>
                                        <td>
                                            <div class="radio-group">
                                                <label class="radio-label"><input type="radio" name="absen_1" value="hadir" checked> Hadir</label>
                                                <label class="radio-label"><input type="radio" name="absen_1" value="izin"> Izin</label>
                                                <label class="radio-label"><input type="radio" name="absen_1" value="sakit"> Sakit</label>
                                                <label class="radio-label"><input type="radio" name="absen_1" value="tidak_hadir"> Tidak Hadir</label>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>2506610204</td>
                                        <td>Sylvia Amanda Salsabila</td>
                                        <td>
                                            <div class="radio-group">
                                                <label class="radio-label"><input type="radio" name="absen_2" value="hadir" checked> Hadir</label>
                                                <label class="radio-label"><input type="radio" name="absen_2" value="izin"> Izin</label>
                                                <label class="radio-label"><input type="radio" name="absen_2" value="sakit"> Sakit</label>
                                                <label class="radio-label"><input type="radio" name="absen_2" value="tidak_hadir"> Tidak Hadir</label>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>20241003</td>
                                        <td>Rizky Ramadhan</td>
                                        <td>
                                            <div class="radio-group">
                                                <label class="radio-label"><input type="radio" name="absen_3" value="hadir" checked> Hadir</label>
                                                <label class="radio-label"><input type="radio" name="absen_3" value="izin"> Izin</label>
                                                <label class="radio-label"><input type="radio" name="absen_3" value="sakit"> Sakit</label>
                                                <label class="radio-label"><input type="radio" name="absen_3" value="tidak_hadir"> Tidak Hadir</label>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- =========================================================
         MODAL 1: EDIT SILABUS / RPS KELAS
         ========================================================= -->
    <div class="modal-backdrop" id="modalEditRps">
        <div class="modal-card">
            <h3 class="modal-title">Edit Silabus / RPS Kelas</h3>
            <div class="form-group">
                <label class="form-label">DESKRIPSI MATA PELAJARAN & SILABUS</label>
                <textarea class="form-textarea">Mata pelajaran Pemrograman Web membekali peserta didik dengan konsep dan keterampilan dalam merancang serta membangun aplikasi berbasis web yang dinamis dan interaktif. Materi pembelajaran mencakup struktur dasar HTML5, pemformatan tata letak responsif dengan CSS, logika pemrograman sisi klien (client-side) menggunakan JavaScript, serta pemrograman sisi server (server-side) menggunakan PHP Native yang terintegrasi dengan basis data MySQL untuk mengelola operasi CRUD secara terstruktur.</textarea>
            </div>
            <div class="form-group">
                <label class="form-label">CAPAIAN PEMBELAJARAN</label>
                <textarea class="form-textarea">1. Menerapkan struktur HTML5 semantik, tata letak CSS responsif, dan logika dasar JavaScript.
2. Mengembangkan aplikasi web dinamis dengan PHP Native dan manajemen sesi pengguna.
3. Menghubungkan aplikasi web dengan MySQL untuk mengimplementasikan operasi CRUD secara aman.</textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeModal('modalEditRps')">Batal</button>
                <button type="button" class="btn-blue" onclick="closeModal('modalEditRps')">Simpan Silabus</button>
            </div>
        </div>
    </div>

    <!-- =========================================================
         MODAL 2: TAMBAH PERTEMUAN BARU
         ========================================================= -->
    <div class="modal-backdrop" id="modalTambahPertemuan">
        <div class="modal-card">
            <h3 class="modal-title">Tambah Pertemuan Baru</h3>
            <div class="form-grid-2">
                <div class="form-group">
                    <label class="form-label">Pertemuan Ke-</label>
                    <input type="number" class="form-input" placeholder="Contoh: 2">
                </div>
                <div class="form-group">
                    <label class="form-label">Jadwal Pertemuan</label>
                    <input type="datetime-local" class="form-input">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Topik Bahasan</label>
                <textarea class="form-textarea" placeholder="Tuliskan deskripsi topik bahasan pertemuan..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeModal('modalTambahPertemuan')">Batal</button>
                <button type="button" class="btn-blue" onclick="closeModal('modalTambahPertemuan')">Simpan Pertemuan</button>
            </div>
        </div>
    </div>

    <!-- =========================================================
         MODAL 3: TAMBAH MATERI
         ========================================================= -->
    <div class="modal-backdrop" id="modalTambahMateri">
        <div class="modal-card">
            <h3 class="modal-title">Tambah Materi</h3>
            <div class="form-group">
                <label class="form-label">Judul Materi</label>
                <input type="text" class="form-input" placeholder="Contoh: Modul 02 - CSS Flexbox & Grid">
            </div>
            <div class="form-group">
                <label class="form-label">Nama File</label>
                <input type="text" class="form-input" placeholder="Contoh: Modul_02_Flexbox.pdf">
            </div>
            <div class="form-group">
                <label class="form-label">File</label>
                <label class="dropzone" for="fileMateriInput">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#4b5563" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                    <p id="materiPreview"><strong>Pilih file</strong> atau tarik file ke sini</p>
                    <span class="hint">PDF, Word, PowerPoint, Excel, ZIP/RAR, JPG/PNG</span>
                    <input type="file" id="fileMateriInput" style="display:none;" onchange="document.getElementById('materiPreview').innerHTML = '<strong>File dipilih:</strong> ' + this.files[0].name">
                </label>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeModal('modalTambahMateri')">Batal</button>
                <button type="button" class="btn-blue" onclick="closeModal('modalTambahMateri')">Unggah</button>
            </div>
        </div>
    </div>

    <!-- =========================================================
         MODAL 4: BUAT TUGAS BARU
         ========================================================= -->
    <div class="modal-backdrop" id="modalBuatTugas">
        <div class="modal-card">
            <h3 class="modal-title">Buat Tugas Baru</h3>
            <div class="form-grid-2">
                <div class="form-group">
                    <label class="form-label">Judul Tugas</label>
                    <input type="text" class="form-input" placeholder="Contoh: Tugas 2 - Layouting">
                </div>
                <div class="form-group">
                    <label class="form-label">Tenggat</label>
                    <input type="datetime-local" class="form-input">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Instruksi</label>
                <input type="text" class="form-input" placeholder="Tuliskan instruksi pengerjaan tugas...">
            </div>
            <div class="form-group">
                <label class="form-label">File</label>
                <label class="dropzone" for="fileTugasInput">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#4b5563" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                    <p id="tugasPreview"><strong>Pilih file</strong> atau tarik file ke sini</p>
                    <span class="hint">PDF, Word, PowerPoint, Excel, ZIP/RAR, JPG/PNG</span>
                    <input type="file" id="fileTugasInput" style="display:none;" onchange="document.getElementById('tugasPreview').innerHTML = '<strong>File dipilih:</strong> ' + this.files[0].name">
                </label>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeModal('modalBuatTugas')">Batal</button>
                <button type="button" class="btn-blue" onclick="closeModal('modalBuatTugas')">Unggah</button>
            </div>
        </div>
    </div>

    <!-- =========================================================
         MODAL 5: PENILAIAN TUGAS SISWA
         ========================================================= -->
    <div class="modal-backdrop" id="modalPenilaian">
        <div class="modal-card">
            <h3 class="modal-title" id="gradeModalTitle">Penilaian Tugas — Siswa</h3>
            <div class="info-box-gray">
                <div>File Jawaban: <strong id="gradeFileName">file.pdf</strong></div>
                <div>Waktu Pengumpulan: <span id="gradeTime">2026-12-01</span></div>
            </div>
            <div class="form-group">
                <label class="form-label">Nilai ( 0 - 100 )</label>
                <input type="number" id="gradeScoreInput" class="form-input" min="0" max="100" placeholder="Masukkan nilai 0 - 100">
            </div>
            <div class="form-group">
                <label class="form-label">Catatan Guru</label>
                <textarea id="gradeNoteInput" class="form-textarea" placeholder="Tuliskan catatan atau masukan untuk siswa..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeModal('modalPenilaian')">Batal</button>
                <button type="button" class="btn-blue" onclick="closeModal('modalPenilaian')">Simpan</button>
            </div>
        </div>
    </div>

    <script>
        function showView(view) {
            document.getElementById('viewKelas').style.display = view === 'kelas' ? 'block' : 'none';
            document.getElementById('viewPertemuan').style.display = view === 'pertemuan' ? 'block' : 'none';
            document.getElementById('btnViewKelas').classList.toggle('active', view === 'kelas');
            document.getElementById('btnViewPertemuan').classList.toggle('active', view === 'pertemuan');
        }

        function toggleRps() {
            const box = document.getElementById('rpsBox');
            const txt = document.getElementById('rpsBtnText');
            box.classList.toggle('show');
            txt.textContent = box.classList.contains('show') ? 'Tutup RPS' : 'RPS / Silabus';
        }

        function switchTab(tabName, btnEl) {
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
            btnEl.classList.add('active');
            document.getElementById('tab-' + tabName).classList.add('active');
        }

        function openModal(id) {
            document.getElementById(id).classList.add('show');
        }

        function closeModal(id) {
            document.getElementById(id).classList.remove('show');
        }

        function openGradeModal(namaSiswa, fileName, waktu, nilai, catatan) {
            document.getElementById('gradeModalTitle').textContent = 'Penilaian Tugas — ' + namaSiswa;
            document.getElementById('gradeFileName').textContent = fileName;
            document.getElementById('gradeTime').textContent = waktu;
            document.getElementById('gradeScoreInput').value = nilai;
            document.getElementById('gradeNoteInput').value = catatan;
            openModal('modalPenilaian');
        }

        // Tutup modal saat klik area gelap di luar kartu modal
        document.querySelectorAll('.modal-backdrop').forEach(backdrop => {
            backdrop.addEventListener('click', function(e) {
                if (e.target === this) this.classList.remove('show');
            });
        });
    </script>
</body>
</html>