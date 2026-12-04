<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Kelas - EduSpace</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f6f7f9;
            color: #1f2937;
            min-height: 100vh;
            display: flex;
        }

        /* ===== Sidebar Kiri ===== */
        .sidebar {
            width: 240px;
            min-width: 240px;
            background: #ffffff;
            border-right: 1px solid #eef0f4;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 28px 16px 24px;
            position: sticky;
            top: 0;
            height: 100vh;
        }

        .nav-menu {
            margin-top: 56px;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 18px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            color: #2554e8;
            background-color: #e4ebff;
            transition: .2s;
        }

        .sidebar-footer {
            border-top: 1px solid #e5e7eb;
            padding-top: 16px;
            padding-left: 6px;
        }

        .portal-badge {
            display: inline-block;
            background-color: #e4ebff;
            color: #2554e8;
            font-size: 9.5px;
            font-weight: 700;
            padding: 4px 8px;
            border-radius: 5px;
            letter-spacing: .3px;
            margin-bottom: 8px;
        }

        .user-name {
            font-size: 13px;
            font-weight: 700;
            color: #1e3a8a;
            margin-bottom: 3px;
        }

        .user-meta {
            font-size: 11px;
            font-weight: 500;
            color: #3b5998;
        }

        .logout-link {
            display: inline-block;
            margin-top: 10px;
            font-size: 11.5px;
            color: #dc2626;
            text-decoration: none;
            font-weight: 500;
        }
        .logout-link:hover { text-decoration: underline; }

        /* ===== Area Konten Kanan ===== */
        .main-wrapper {
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .topbar {
            background: #ffffff;
            height: 76px;
            padding: 0 36px;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            border-bottom: 1px solid #f0f1f5;
        }

        .semester-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background-color: #dcfce7;
            border: 1px solid #86efac;
            color: #15803d;
            font-size: 13px;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 8px;
        }

        .semester-dot {
            width: 8px;
            height: 8px;
            background-color: #22c55e;
            border-radius: 50%;
        }

        .content {
            padding: 42px 48px;
            max-width: 1120px;
        }

        .page-title {
            font-size: 28px;
            font-weight: 700;
            color: #1e3a8a;
            margin-bottom: 8px;
            letter-spacing: -.4px;
        }

        .page-subtitle {
            font-size: 14px;
            color: #6b7280;
            margin-bottom: 32px;
        }

        /* ===== Grid Kartu Kelas ===== */
        .class-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 24px;
        }

        .class-card {
            background: #ffffff;
            border-radius: 16px;
            padding: 26px 28px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.05);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: transform .2s, box-shadow .2s;
        }

        .class-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 34px rgba(15, 23, 42, 0.08);
        }

        .card-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }

        .join-badge {
            background-color: #e0e7ff;
            color: #2554e8;
            font-size: 11px;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 6px;
        }

        .sks-text {
            font-size: 11.5px;
            font-weight: 600;
            color: #9ca3af;
        }

        .class-title {
            font-size: 20px;
            font-weight: 700;
            color: #1e3a8a;
            line-height: 1.35;
            padding-bottom: 14px;
            border-bottom: 1px solid #f1f5f9;
            margin-bottom: 14px;
        }

        .lecturer-name {
            font-size: 13.5px;
            color: #9ca3af;
            font-weight: 500;
            margin-bottom: 20px;
        }

        .btn-open {
            display: block;
            width: 100%;
            text-align: center;
            background-color: #2554e8;
            color: #ffffff;
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 600;
            padding: 12px;
            border-radius: 8px;
            transition: background-color .2s;
        }

        .btn-open:hover {
            background-color: #1d4ed8;
        }

        @media (max-width: 900px) {
            body { flex-direction: column; }
            .sidebar {
                width: 100%;
                height: auto;
                position: static;
                flex-direction: row;
                align-items: center;
                padding: 14px 20px;
            }
            .nav-menu { margin-top: 0; }
            .sidebar-footer { border-top: none; padding-top: 0; text-align: right; }
            .class-grid { grid-template-columns: 1fr; }
            .content { padding: 28px 20px; }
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
            <div class="semester-badge">
                <span class="semester-dot"></span>
                <span>TA 2026/2027 &bull; Semester Ganjil</span>
            </div>
        </header>

        <main class="content">
            <h1 class="page-title">Daftar Kelas Anda</h1>
            <p class="page-subtitle">Pilih kelas untuk mengakses Silabus (RPS), mengunduh materi, mengumpulkan tugas, dan melihat status presensi.</p>

            <div class="class-grid">
                <article class="class-card">
                    <div>
                        <div class="card-top">
                            <span class="join-badge">Bergabung: 2026-07-15</span>
                            <span class="sks-text">4 SKS</span>
                        </div>
                        <h2 class="class-title">WEB01 - Pemrograman Web</h2>
                    </div>
                    <div>
                        <p class="lecturer-name">Yogi Prasetyo, M.Kom.</p>
                        <a href="gabung_kelas.php" class="btn-open">Buka Kelas</a>
                    </div>
                </article>

                <article class="class-card">
                    <div>
                        <div class="card-top">
                            <span class="join-badge">Bergabung: 2026-07-15</span>
                            <span class="sks-text">4 SKS</span>
                        </div>
                        <h2 class="class-title">DB02 - Sistem Basis Data</h2>
                    </div>
                    <div>
                        <p class="lecturer-name">Yuli Sopianti, S.Pd., M.Kom.</p>
                        <a href="gabung_kelas.php" class="btn-open">Buka Kelas</a>
                    </div>
                </article>

                <article class="class-card">
                    <div>
                        <div class="card-top">
                            <span class="join-badge">Bergabung: 2026-07-15</span>
                            <span class="sks-text">4 SKS</span>
                        </div>
                        <h2 class="class-title">WEB02 - Pemrograman Berorientasi Objek</h2>
                    </div>
                    <div>
                        <p class="lecturer-name">Yogi Prasetyo, M.Kom.</p>
                        <a href="gabung_kelas.php" class="btn-open">Buka Kelas</a>
                    </div>
                </article>
            </div>
        </main>
    </div>

</body>
</html>