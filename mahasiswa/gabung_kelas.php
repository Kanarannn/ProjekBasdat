<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>XI RPL 1 - Pemrograman Web - EduSpace</title>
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

        /* Tombol Switcher Pratinjau UI (Hapus nanti saat masuk tahap PHP) */
        .preview-switcher { display: flex; gap: 8px; }
        .preview-btn { background: #f1f5f9; border: 1px solid #cbd5e1; color: #334155; padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer; }
        .preview-btn.active { background: #1e293b; color: #fff; border-color: #1e293b; }

        .content { padding: 32px 48px 60px; max-width: 1040px; width: 100%; }

        /* Breadcrumb */
        .breadcrumb { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; color: #6b7280; text-decoration: none; margin-bottom: 18px; cursor: pointer; }
        .breadcrumb:hover { color: #1e3a8a; }
        .breadcrumb span.active { color: #2554e8; font-weight: 600; }

        /* Banner Navy */
        .hero-banner { background: #222e42; color: #fff; border-radius: 16px; padding: 28px 32px; margin-bottom: 20px; }
        .code-pill { display: inline-block; background: rgba(255,255,255,0.14); color: #cbd5e1; font-size: 11px; font-weight: 600; padding: 4px 10px; border-radius: 6px; margin-bottom: 12px; }
        .hero-banner h1 { font-size: 28px; font-weight: 700; margin-bottom: 6px; letter-spacing: -.4px; }
        .hero-banner p { font-size: 13.5px; color: #cbd5e1; }

        /* Card Putih & Tombol */
        .white-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; padding: 22px 26px; margin-bottom: 24px; }
        .card-section-label { font-size: 11.5px; font-weight: 700; color: #9ca3af; letter-spacing: .4px; text-transform: uppercase; padding-bottom: 12px; border-bottom: 1px solid #f1f5f9; margin-bottom: 14px; }
        .desc-text { font-size: 13.5px; line-height: 1.65; color: #374151; }
        .card-actions-right { display: flex; justify-content: flex-end; margin-top: 16px; }

        .btn-blue { display: inline-flex; align-items: center; gap: 8px; background: #2554e8; color: #fff; border: none; border-radius: 8px; padding: 10px 18px; font-family: inherit; font-size: 13px; font-weight: 600; text-decoration: none; cursor: pointer; transition: .2s; }
        .btn-blue:hover { background: #1d4ed8; }
        .btn-sm { padding: 8px 14px; font-size: 12px; }

        /* Tabel RPS / Silabus */
        .rps-box { display: none; background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; overflow: hidden; margin-bottom: 28px; box-shadow: 0 8px 24px rgba(0,0,0,0.04); }
        .rps-box.show { display: block; }
        .rps-header { background: #222e42; color: #fff; padding: 14px 24px; font-size: 13.5px; font-weight: 600; }
        .rps-table { width: 100%; border-collapse: collapse; }
        .rps-table td { padding: 18px 24px; border-bottom: 1px solid #f1f5f9; font-size: 13.5px; line-height: 1.6; vertical-align: top; }
        .rps-table tr:last-child td { border-bottom: none; }
        .rps-table td:first-child { width: 240px; font-weight: 700; color: #1f2937; border-right: 1px solid #f1f5f9; }
        .file-row-flex { display: flex; align-items: center; justify-content: space-between; gap: 16px; }

        /* Daftar Pertemuan */
        .section-heading { font-size: 18px; font-weight: 700; color: #1e3a8a; margin-bottom: 4px; }
        .section-sub { font-size: 13px; color: #6b7280; margin-bottom: 16px; }
        .meeting-list { display: flex; flex-direction: column; gap: 12px; }
        .meeting-item { display: flex; align-items: center; justify-content: space-between; background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 16px 22px; text-decoration: none; color: #1f2937; cursor: pointer; transition: .2s; }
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
        .file-icon.blue { background: #2554e8; color: #fff; }
        .file-name { font-size: 14.5px; font-weight: 700; color: #1f2937; margin-bottom: 3px; }
        .file-meta { font-size: 12px; color: #9ca3af; }

        /* Tab Tugas */
        .task-container { border: 1px solid #e5e7eb; border-radius: 14px; overflow: hidden; margin-top: 14px; }
        .task-header { background: #222e42; color: #fff; padding: 14px 22px; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .task-header h3 { font-size: 14.5px; font-weight: 700; }
        .deadline-pill { background: #fecaca; color: #b91c1c; font-size: 11px; font-weight: 700; padding: 4px 10px; border-radius: 6px; }
        .task-body { padding: 22px; }
        .sub-label { font-size: 12px; font-weight: 700; color: #4b5563; margin: 18px 0 8px; }

        .status-alert-red { background: #fee2e2; border: 1px solid #fca5a5; border-radius: 12px; padding: 16px 20px; display: flex; align-items: center; justify-content: space-between; gap: 16px; }
        .status-red-left { display: flex; align-items: center; gap: 14px; color: #991b1b; }
        .status-red-left h4 { font-size: 14.5px; font-weight: 700; margin-bottom: 2px; }
        .status-red-left p { font-size: 12px; color: #b91c1c; }

        .upload-panel { display: none; background: #e5e7eb; border-radius: 12px; padding: 20px; margin-top: 16px; }
        .upload-panel.show { display: block; }
        .upload-panel h4 { font-size: 14.5px; font-weight: 700; color: #374151; margin-bottom: 14px; }
        .form-label { display: block; font-size: 13px; font-weight: 700; color: #1f2937; margin-bottom: 6px; }
        .textarea-box { width: 100%; min-height: 95px; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-family: inherit; font-size: 13px; margin-bottom: 14px; resize: vertical; }
        .dropzone { background: #fff; border: 1.5px dashed #94a3b8; border-radius: 10px; padding: 24px; text-align: center; cursor: pointer; display: block; transition: .2s; }
        .dropzone:hover { border-color: #2554e8; background: #f8fafc; }
        .dropzone p { font-size: 13px; color: #4b5563; margin-top: 6px; }
        .dropzone span.hint { display: block; font-size: 11px; color: #9ca3af; margin-top: 4px; }
        .form-footer-btns { display: flex; justify-content: flex-end; gap: 10px; margin-top: 16px; }
        .btn-cancel { background: #9ca3af; color: #fff; border: none; border-radius: 6px; padding: 8px 16px; font-size: 12.5px; font-weight: 600; cursor: pointer; }
        .btn-green { background: #65a30d; color: #fff; border: none; border-radius: 6px; padding: 8px 16px; font-size: 12.5px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; }

        .status-grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-bottom: 16px; }
        .status-box { background: #f1f5f9; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px 16px; display: flex; align-items: center; gap: 12px; }
        .status-circle { width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .status-circle.green { background: #84cc16; color: #fff; }
        .status-circle.gray { border: 1.5px solid #475569; color: #475569; }
        .status-box-title { font-size: 13px; font-weight: 700; color: #1e293b; }
        .status-box-sub { font-size: 11px; color: #64748b; margin-top: 2px; }

        .grade-banner { background: #dcfce7; border: 1px solid #86efac; border-radius: 10px; padding: 14px 20px; display: flex; align-items: center; gap: 20px; margin-bottom: 16px; }
        .grade-score { text-align: center; padding-right: 18px; border-right: 1px solid #86efac; }
        .grade-score span { display: block; font-size: 10px; font-weight: 700; color: #15803d; }
        .grade-score strong { font-size: 24px; color: #15803d; }
        .grade-note h5 { font-size: 11.5px; font-weight: 700; color: #166534; margin-bottom: 2px; }
        .grade-note p { font-size: 13px; color: #14532d; }

        /* Tab Presensi (3 State) */
        .presensi-box { border-radius: 12px; padding: 18px 22px; display: flex; align-items: center; gap: 16px; margin-top: 16px; }
        .presensi-icon { width: 34px; height: 34px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-weight: 700; }
        .presensi-meta { font-size: 11.5px; font-weight: 600; margin-bottom: 3px; }
        .presensi-status { font-size: 16px; font-weight: 700; }

        .presensi-hadir { background: #dcfce7; border: 1px solid #86efac; color: #15803d; }
        .presensi-hadir .presensi-icon { background: #65a30d; color: #fff; }
        .presensi-hadir .presensi-meta { color: #3f6212; }

        .presensi-belum { background: #e5e7eb; border: 1px solid #cbd5e1; color: #6b7280; }
        .presensi-belum .presensi-icon { border: 2px solid #6b7280; color: #6b7280; }
        .presensi-belum .presensi-meta { color: #4b5563; }

        .presensi-alpa { background: #fecaca; border: 1px solid #f87171; color: #dc2626; }
        .presensi-alpa .presensi-icon { background: transparent; color: #dc2626; font-size: 24px; }
        .presensi-alpa .presensi-meta { color: #7f1d1d; }

        @media (max-width: 900px) {
            body { flex-direction: column; }
            .sidebar { width: 100%; height: auto; position: static; flex-direction: row; padding: 14px 20px; }
            .nav-menu { margin-top: 0; }
            .sidebar-footer { border-top: none; padding-top: 0; text-align: right; }
            .content { padding: 24px 18px; }
            .status-grid-3 { grid-template-columns: 1fr; }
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
                <span>Kelas</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <span class="portal-badge">PORTAL SISWA</span>
            <div class="user-name">Sylvia Amanda Salsabila</div>
            <div class="user-meta">NIS: 2506610204 &bull; RPL</div>
            <a href="../index.php" class="logout-link">Keluar</a>
        </div>
    </aside>

    <div class="main-wrapper">
        <header class="topbar">
            <!-- Tombol bantu untuk cek tampilan Kelas vs Pertemuan -->
            <div class="preview-switcher">
                <button type="button" class="preview-btn active" id="btnViewKelas" onclick="showView('kelas')">View: Detail Kelas</button>
                <button type="button" class="preview-btn" id="btnViewPertemuan" onclick="showView('pertemuan')">View: Dalam Pertemuan</button>
            </div>

            <div class="semester-badge">
                <span class="semester-dot"></span>
                <span>TA 2026/2027 &bull; Semester Ganjil</span>
            </div>
        </header>

        <main class="content">
            <!-- =========================================================
                 VIEW 1: DETAIL KELAS & RPS
                 ========================================================= -->
            <div id="viewKelas">
                <a href="dashboard.php" class="breadcrumb">
                    &larr; Kembali ke Daftar Kelas / <span class="active">XI RPL 1 - Pemrograman Web</span>
                </a>

                <div class="hero-banner">
                    <span class="code-pill">MP-WEB01</span>
                    <h1>XI RPL 1 - Pemrograman Web</h1>
                    <p>Guru Pengampu: Yogi Prasetyo, M.Kom.</p>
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
                            <td>Mata pelajaran Pemrograman Web membekali peserta didik dengan konsep dan keterampilan dalam merancang serta membangun aplikasi berbasis web yang dinamis dan interaktif. Materi pembelajaran mencakup struktur dasar HTML5, pemformatan tata letak responsif dengan CSS, logika pemrograman sisi klien (client-side) menggunakan JavaScript, serta pemrograman sisi server (server-side) menggunakan PHP Native yang terintegrasi dengan basis data MySQL untuk mengelola operasi CRUD secara terstruktur.</td>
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

                <h2 class="section-heading">Daftar Pertemuan Perkuliahan / Pembelajaran</h2>
                <p class="section-sub">Klik baris pertemuan untuk membuka presensi, materi ajar, dan penugasan.</p>

                <div class="meeting-list">
                    <div class="meeting-item" onclick="showView('pertemuan')">
                        <div class="meeting-left">
                            <span class="meeting-pill">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                PERTEMUAN 1
                            </span>
                            <span class="meeting-title">Pengenalan Web, HTML5 Semantik, & CSS Dasar</span>
                        </div>
                        <span style="color:#6b7280; font-weight:700;">&rsaquo;</span>
                    </div>

                    <div class="meeting-item" onclick="showView('pertemuan')">
                        <div class="meeting-left">
                            <span class="meeting-pill">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                PERTEMUAN 2
                            </span>
                            <span class="meeting-title">Layouting Modern dengan Flexbox dan CSS Grid</span>
                        </div>
                        <span style="color:#6b7280; font-weight:700;">&rsaquo;</span>
                    </div>

                    <div class="meeting-item" onclick="showView('pertemuan')">
                        <div class="meeting-left">
                            <span class="meeting-pill">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                PERTEMUAN 3
                            </span>
                            <span class="meeting-title">Dasar Pemrograman PHP & Integrasi MySQL</span>
                        </div>
                        <span style="color:#6b7280; font-weight:700;">&rsaquo;</span>
                    </div>
                </div>
            </div>

            <!-- =========================================================
                 VIEW 2: DETAIL PERTEMUAN (4 TAB)
                 ========================================================= -->
            <div id="viewPertemuan" style="display: none;">
                <span class="breadcrumb" onclick="showView('kelas')">
                    &larr; Kembali ke XI RPL 1 - Pemrograman Web
                </span>

                <div class="hero-banner">
                    <h1>PERTEMUAN 1</h1>
                    <p>Tanggal Pertemuan: 28-11-2026 13:00</p>
                </div>

                <div class="meeting-switcher">
                    <select class="meeting-select">
                        <option>Pertemuan 1</option>
                        <option>Pertemuan 2</option>
                        <option>Pertemuan 3</option>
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

                    <!-- TAB 2: BAHAN AJAR -->
                    <div id="tab-bahan" class="tab-pane">
                        <h3 class="section-heading">Daftar Bahan Ajar</h3>
                        <p class="section-sub">Modul dan slide pembelajaran untuk Pertemuan 1.</p>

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
                            <a href="#" class="btn-blue btn-sm">&darr; Unduh PDF</a>
                        </div>
                    </div>

                    <!-- TAB 3: TUGAS -->
                    <div id="tab-tugas" class="tab-pane">
                        <h3 class="section-heading">Penugasan & Pengumpulan</h3>
                        <p class="section-sub">Lihat instruksi tugas, unggah jawaban, dan pantau hasil penilaian guru.</p>

                        <div class="task-container">
                            <div class="task-header">
                                <h3>Tugas 1: Membuat Halaman Profil Responsif</h3>
                                <span class="deadline-pill">Tenggat: 02-12-2026 23:59</span>
                            </div>
                            <div class="task-body">
                                <p class="desc-text">Buat halaman profil portofolio sederhana menggunakan elemen semantik HTML5 (header, main, section, footer) dan CSS Flexbox/Grid. Tugas dikumpulkan dalam format pdf dengan nama file: LKM1_NIS_NAMA</p>

                                <div class="sub-label">Lampiran dari Guru</div>
                                <div class="file-box" style="margin-top:0;">
                                    <div class="file-info">
                                        <div class="file-icon">
                                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                        </div>
                                        <div>
                                            <div class="file-name">LKM Pemrograman Web - Pertemuan 1.docx</div>
                                            <div class="file-meta">Modul_01_HTML_CSS.pdf &bull; Diunggah: 27-11-2026 19:00</div>
                                        </div>
                                    </div>
                                    <a href="#" class="btn-blue btn-sm">&darr; Unduh PDF</a>
                                </div>

                                <div class="sub-label">Tugas Anda</div>

                                <!-- Box Status Belum Mengumpulkan -->
                                <div class="status-alert-red">
                                    <div class="status-red-left">
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                        <div>
                                            <h4>Anda belum mengumpulkan tugas ini.</h4>
                                            <p>Tulis jawaban dan/atau lampirkan file sebelum Rab, 02 Des 2026 23:50 WIB</p>
                                        </div>
                                    </div>
                                    <button type="button" class="btn-blue btn-sm" onclick="document.getElementById('uploadPanel').classList.toggle('show')">
                                        &uarr; Kumpulkan tugas
                                    </button>
                                </div>

                                <!-- Form Upload Jawaban -->
                                <div class="upload-panel" id="uploadPanel">
                                    <h4>Kumpulkan Tugas</h4>
                                    <label class="form-label" for="jawaban_teks">Jawaban</label>
                                    <textarea id="jawaban_teks" class="textarea-box" placeholder="Tulis jawaban disini, dan/atau lampirkan file dibawah"></textarea>

                                    <label class="form-label">File</label>
                                    <label class="dropzone" for="file_jawaban">
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#4b5563" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                        <p id="fileNamePreview"><strong>Pilih file</strong> atau tarik file ke sini</p>
                                        <span class="hint">PDF, Word, PowerPoint, Excel, ZIP/RAR, JPG/PNG</span>
                                        <input type="file" id="file_jawaban" style="display:none;" onchange="document.getElementById('fileNamePreview').innerHTML = '<strong>File dipilih:</strong> ' + this.files[0].name">
                                    </label>

                                    <div class="form-footer-btns">
                                        <button type="button" class="btn-cancel" onclick="document.getElementById('uploadPanel').classList.remove('show')">Batal</button>
                                        <button type="button" class="btn-green">Kirim Tugas</button>
                                    </div>
                                </div>

                                <!-- Contoh Tampilan Setelah Dinilai (untuk cek CSS) -->
                                <div class="sub-label" style="margin-top:28px;">Pratinjau Tampilan Setelah Dinilai:</div>
                                <div class="status-grid-3">
                                    <div class="status-box">
                                        <div class="status-circle green">&#10003;</div>
                                        <div>
                                            <div class="status-box-title">Dikumpulkan</div>
                                            <div class="status-box-sub">Senin, 01-12-2026 10.22 WIB</div>
                                        </div>
                                    </div>
                                    <div class="status-box">
                                        <div class="status-circle green">&#10003;</div>
                                        <div>
                                            <div class="status-box-title">Diperiksa Guru</div>
                                            <div class="status-box-sub">Senin, 06-12-2026 15.05 WIB</div>
                                        </div>
                                    </div>
                                    <div class="status-box">
                                        <div class="status-circle green">&#9733;</div>
                                        <div>
                                            <div class="status-box-title">Nilai</div>
                                            <div class="status-box-sub">90</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="grade-banner">
                                    <div class="grade-score">
                                        <span>NILAI</span>
                                        <strong>90</strong>
                                    </div>
                                    <div class="grade-note">
                                        <h5>CATATAN GURU</h5>
                                        <p>Tidak ada catatan.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 4: PRESENSI (3 STATE) -->
                    <div id="tab-presensi" class="tab-pane">
                        <h3 class="section-heading">Status Kehadiran Anda</h3>
                        <p class="section-sub">Presensi kehadiran diisi dan diverifikasi langsung oleh Guru Pengampu pada setiap pertemuan.</p>

                        <div class="presensi-box presensi-hadir">
                            <div class="presensi-icon">&#10003;</div>
                            <div>
                                <div class="presensi-meta">Pertemuan 1 &bull; 28-11-2026 13:00</div>
                                <div class="presensi-status">Status Kehadiran: Hadir</div>
                            </div>
                        </div>

                        <div class="presensi-box presensi-belum">
                            <div class="presensi-icon">&#128337;</div>
                            <div>
                                <div class="presensi-meta">Pertemuan 1 &bull; 28-11-2026 13:00</div>
                                <div class="presensi-status">Status Kehadiran: Belum Diabsen oleh Guru</div>
                            </div>
                        </div>

                        <div class="presensi-box presensi-alpa">
                            <div class="presensi-icon">&#10005;</div>
                            <div>
                                <div class="presensi-meta">Pertemuan 1 &bull; 28-11-2026 13:00</div>
                                <div class="presensi-status">Status Kehadiran: Tidak Hadir</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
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
    </script>
</body>
</html>