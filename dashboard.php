<?php

session_start();

require_once "config/database.php";

// Proteksi halaman: Wajib login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit;
}

// Ambil data terbaru pengguna dari database
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION["user_id"]]);
$user = $stmt->fetch();

if (!$user) {
    session_unset();
    session_destroy();
    header("Location: login.html?error=invalid");
    exit;
}

// Hitung total notifikasi WhatsApp yang pernah dikirim ke siswa ini
$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM log_whatsapp WHERE user_id = ?");
$stmtCount->execute([$user["id"]]);
$totalUserWA = (int)$stmtCount->fetchColumn();

// Ambil riwayat log notifikasi WhatsApp siswa
$stmtLogs = $pdo->prepare(
    "SELECT * FROM log_whatsapp WHERE user_id = ? ORDER BY created_at DESC LIMIT 15"
);
$stmtLogs->execute([$user["id"]]);
$logs = $stmtLogs->fetchAll();

// Inisial nama untuk avatar
$words = explode(" ", trim($user["nama"]));
$initials = "";
foreach ($words as $w) {
    if (!empty($w)) {
        $initials .= strtoupper(substr($w, 0, 1));
    }
    if (strlen($initials) >= 2) break;
}
if (empty($initials)) $initials = "S";

// Ambil flash message jika ada
$flashMessage = $_SESSION["flash_message"] ?? null;
$flashType = $_SESSION["flash_type"] ?? "success";
unset($_SESSION["flash_message"], $_SESSION["flash_type"]);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Siswa - <?= htmlspecialchars($user["nama"]) ?></title>
    
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box !important;
            margin: 0;
            padding: 0;
        }

        html, body {
            margin: 0 !important;
            padding: 0 !important;
            background: #f8fafc !important;
            color: #0f172a !important;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important;
            min-height: 100vh !important;
            display: block !important;
            position: static !important;
            overflow-x: hidden !important;
        }

        body::before,
        body::after {
            display: none !important;
        }

        /* App Layout */
        .app-layout {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }

        /* =========================================
           SIDEBAR FIXED (TIDAK IKUT GESER SAAT SCROLL)
        ========================================= */
        .app-sidebar {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            bottom: 0 !important;
            width: 260px !important;
            height: 100vh !important;
            background: #042f2e !important;
            color: #ccfbf1 !important;
            display: flex !important;
            flex-direction: column !important;
            z-index: 999 !important;
            overflow-y: auto !important;
            border-right: 1px solid rgba(255, 255, 255, 0.08) !important;
            box-shadow: 4px 0 24px rgba(4, 47, 46, 0.15) !important;
        }

        .app-sidebar::-webkit-scrollbar {
            width: 4px;
        }
        .app-sidebar::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 4px;
        }

        .sidebar-brand-box {
            padding: 24px 22px 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        .brand-icon {
            width: 42px;
            height: 42px;
            background: linear-gradient(135deg, #10b981, #059669);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            color: white;
            box-shadow: 0 4px 14px rgba(16, 185, 129, 0.4);
            flex-shrink: 0;
        }

        .brand-text h2 {
            font-size: 17px;
            font-weight: 800;
            color: #ffffff;
            letter-spacing: -0.3px;
            line-height: 1.2;
        }

        .brand-text span {
            font-size: 11px;
            color: #2dd4bf;
            font-weight: 600;
        }

        .sidebar-nav-wrap {
            padding: 18px 12px;
            flex: 1;
        }

        .nav-category {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #5eead4;
            opacity: 0.6;
            padding: 10px 14px 6px;
        }

        .nav-list {
            list-style: none;
            padding: 0;
            margin: 0 0 16px;
        }

        .nav-list li {
            margin-bottom: 4px;
        }

        .nav-list li a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 14px;
            color: #99f6e4;
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 600;
            border-radius: 10px;
            transition: all 0.2s ease;
        }

        .nav-list li a .nav-icon {
            font-size: 18px;
            width: 22px;
            text-align: center;
        }

        .nav-list li a:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.08);
            transform: translateX(3px);
        }

        .nav-list li a.active {
            color: #ffffff;
            background: linear-gradient(135deg, #0d9488, #0f766e);
            font-weight: 700;
            box-shadow: 0 4px 14px rgba(13, 148, 136, 0.4);
        }

        .sidebar-footer-box {
            padding: 16px 18px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            background: #022c22;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .avatar-circle-sm {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: #10b981;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 14px;
            flex-shrink: 0;
        }

        /* =========================================
           MAIN CONTENT AREA (SCROLL INDEPENDENT)
        ========================================= */
        .app-main {
            margin-left: 260px !important;
            flex: 1 !important;
            min-width: 0 !important;
            display: flex !important;
            flex-direction: column !important;
            background: #f8fafc !important;
            min-height: 100vh !important;
        }

        .top-navbar {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 16px 32px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 90;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.02);
        }

        .navbar-user-chip {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .chip-wa-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            background: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
        }

        .chip-wa-badge::before {
            content: "";
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2);
        }

        .dashboard-content {
            padding: 28px 32px 50px;
        }

        /* Hero Welcome Banner */
        .hero-banner {
            background: linear-gradient(135deg, #065f46 0%, #0d9488 50%, #059669 100%);
            border-radius: 20px;
            padding: 28px 32px;
            color: #ffffff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 28px;
            box-shadow: 0 10px 30px rgba(13, 148, 136, 0.25);
            position: relative;
            overflow: hidden;
        }

        .hero-banner::after {
            content: "💬";
            position: absolute;
            right: 20px;
            bottom: -15px;
            font-size: 130px;
            opacity: 0.1;
            pointer-events: none;
        }

        .hero-text h1 {
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -0.5px;
            margin-bottom: 6px;
        }

        .hero-text p {
            font-size: 14px;
            color: #ccfbf1;
            max-width: 520px;
            line-height: 1.5;
        }

        .hero-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            position: relative;
            z-index: 2;
        }

        .hero-btn-white {
            background: #ffffff;
            color: #065f46;
            padding: 11px 20px;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.1);
            transition: all 0.2s ease;
        }

        .hero-btn-white:hover {
            transform: translateY(-2px);
            background: #f0fdf4;
        }

        .hero-btn-trans {
            background: rgba(255, 255, 255, 0.18);
            backdrop-filter: blur(10px);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 11px 20px;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
        }

        .hero-btn-trans:hover {
            background: rgba(255, 255, 255, 0.28);
            transform: translateY(-2px);
        }

        /* 3 Metric Cards */
        .metric-cards-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 26px;
        }

        .metric-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 22px 24px;
            display: flex;
            align-items: center;
            gap: 18px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.03);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .metric-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
        }

        .metric-icon-square {
            width: 54px;
            height: 54px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            flex-shrink: 0;
        }

        .icon-emerald {
            background: #ecfdf5;
            color: #10b981;
        }

        .icon-teal {
            background: #ccfbf1;
            color: #0f766e;
        }

        .icon-blue {
            background: #eff6ff;
            color: #2563eb;
        }

        .metric-label {
            font-size: 12.5px;
            color: #64748b;
            font-weight: 600;
            margin-bottom: 2px;
        }

        .metric-val {
            font-size: 26px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1;
        }

        .metric-note {
            font-size: 11.5px;
            color: #94a3b8;
            margin-top: 4px;
        }

        /* Dashboard Bottom Grid */
        .dashboard-bottom-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 26px;
        }

        .glass-card {
            background: #ffffff;
            border-radius: 18px;
            border: 1px solid #e2e8f0;
            padding: 24px 26px;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.03);
            margin-bottom: 26px;
        }

        .card-header-clean {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 18px;
            padding-bottom: 14px;
            border-bottom: 1px solid #f1f5f9;
        }

        .card-header-clean h3 {
            font-size: 17px;
            font-weight: 800;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Quick Action Vertical Stack */
        .action-vertical-stack {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .action-link-pill {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 13px 16px;
            border-radius: 12px;
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 700;
            transition: all 0.2s ease;
            border: 1px solid transparent;
        }

        .pill-student {
            background: #f0fdf4;
            color: #15803d;
            border-color: #bbf7d0;
        }
        .pill-student:hover {
            background: #dcfce7;
            transform: translateX(3px);
        }

        .pill-edit {
            background: #ecfeff;
            color: #0891b2;
            border-color: #cffafe;
        }
        .pill-edit:hover {
            background: #cffafe;
            transform: translateX(3px);
        }

        .pill-test {
            background: #fdf4ff;
            color: #a21caf;
            border-color: #f5d0fe;
        }
        .pill-test:hover {
            background: #fae8ff;
            transform: translateX(3px);
        }

        .pill-delete {
            background: #fff1f2;
            color: #e11d48;
            border-color: #fecdd3;
        }
        .pill-delete:hover {
            background: #ffe4e6;
            transform: translateX(3px);
        }

        .pill-logout {
            background: #f1f5f9;
            color: #475569;
            border-color: #e2e8f0;
        }
        .pill-logout:hover {
            background: #e2e8f0;
            transform: translateX(3px);
        }

        /* Table */
        .table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .table-custom {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 13px;
        }

        .table-custom th {
            background: #f8fafc;
            color: #475569;
            font-weight: 700;
            padding: 12px 14px;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
            white-space: nowrap;
        }

        .table-custom td {
            padding: 12px 14px;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
            vertical-align: middle;
        }

        .table-custom tr:hover td {
            background: #f8fafc;
        }

        .badge-pill-success {
            padding: 4px 10px;
            background: #dcfce7;
            color: #15803d;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
        }

        .badge-pill-failed {
            padding: 4px 10px;
            background: #fee2e2;
            color: #b91c1c;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
        }

        @media (max-width: 1024px) {
            .metric-cards-row {
                grid-template-columns: 1fr;
            }
            .dashboard-bottom-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .app-sidebar {
                display: none !important;
            }
            .app-main {
                margin-left: 0 !important;
            }
            .dashboard-content {
                padding: 18px 16px 40px;
            }
            .top-navbar {
                padding: 14px 16px;
            }
        }
    </style>
</head>
<body>

    <div class="app-layout">

        <!-- =========================================
             SIDEBAR NAVIGASI (FIXED)
        ========================================= -->
        <aside class="app-sidebar">
            <div class="sidebar-brand-box">
                <div class="brand-icon">🎓</div>
                <div class="brand-text">
                    <h2>Portal Siswa</h2>
                    <span>Fonnte WhatsApp</span>
                </div>
            </div>

            <div class="sidebar-nav-wrap">
                <div class="nav-category">Navigasi Utama</div>
                <ul class="nav-list">
                    <li>
                        <a href="dashboard.php" class="active">
                            <span class="nav-icon">📊</span>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li>
                        <a href="data-siswa.php">
                            <span class="nav-icon">👤</span>
                            <span>Data Siswa</span>
                        </a>
                    </li>
                    <li>
                        <a href="update-profile.php">
                            <span class="nav-icon">✏️</span>
                            <span>Edit Profil</span>
                        </a>
                    </li>
                    <li>
                        <a href="#riwayat-notifikasi">
                            <span class="nav-icon">💬</span>
                            <span>Notifikasi WA</span>
                        </a>
                    </li>
                    <li>
                        <a href="api/test-wa-siswa.php" onclick="return confirm('Kirim pesan uji coba WhatsApp sekarang ke nomor +<?= htmlspecialchars($user['no_hp']) ?>?');">
                            <span class="nav-icon">🧪</span>
                            <span>Uji Pesan WA</span>
                        </a>
                    </li>
                </ul>

                <div class="nav-category">Keamanan Akun</div>
                <ul class="nav-list">
                    <li>
                        <a href="hapus-akun.php" style="color: #fca5a5;">
                            <span class="nav-icon">🗑️</span>
                            <span>Hapus Akun</span>
                        </a>
                    </li>
                    <li>
                        <a href="logout.php">
                            <span class="nav-icon">🚪</span>
                            <span>Keluar (Logout)</span>
                        </a>
                    </li>
                </ul>
            </div>

            <div class="sidebar-footer-box">
                <div class="avatar-circle-sm">
                    <?= htmlspecialchars($initials) ?>
                </div>
                <div style="overflow: hidden;">
                    <div style="font-size: 13px; font-weight: 700; color: #ffffff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                        <?= htmlspecialchars($user["nama"]) ?>
                    </div>
                    <div style="font-size: 11px; color: #34d399; font-weight: 600;">
                        ● Siswa Terverifikasi
                    </div>
                </div>
            </div>
        </aside>

        <!-- =========================================
             AREA KONTEN: HALAMAN DASHBOARD RINGKASAN
        ========================================= -->
        <div class="app-main">

            <!-- Navbar Atas -->
            <header class="top-navbar">
                <div>
                    <div style="font-size: 15px; font-weight: 800; color: #0f172a;">Dashboard Siswa</div>
                    <div style="font-size: 13px; color: #64748b;">Ringkasan Sistem & Layanan WhatsApp Gateway Fonnte</div>
                </div>

                <div class="navbar-user-chip">
                    <div class="chip-wa-badge">
                        WhatsApp Gateway Aktif
                    </div>

                    <div style="font-size: 13.5px; font-weight: 700; color: #0f172a;">
                        <?= htmlspecialchars($user["nama"]) ?>
                    </div>
                </div>
            </header>

            <main class="dashboard-content">

                <?php if ($flashMessage): ?>
                    <div style="background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; padding: 13px 18px; border-radius: 12px; margin-bottom: 22px; font-size: 13.5px; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                        <span>✅</span>
                        <span><?= htmlspecialchars($flashMessage) ?></span>
                    </div>
                <?php endif; ?>

                <!-- Hero Welcome Banner -->
                <div class="hero-banner">
                    <div class="hero-text">
                        <h1>Selamat Datang, <?= htmlspecialchars(explode(' ', trim($user["nama"]))[0]) ?>! 👋</h1>
                        <p>
                            Portal akademik siswa aktif terintegrasi notifikasi otomatis WhatsApp. Pantau pesan masuk dan kelola akun Anda dengan mudah.
                        </p>
                    </div>

                    <div class="hero-actions">
                        <a href="data-siswa.php" class="hero-btn-white">
                            <span>👤</span>
                            <span>Buka Data Siswa</span>
                        </a>

                        <a 
                            href="api/test-wa-siswa.php" 
                            class="hero-btn-trans"
                            onclick="return confirm('Kirim pesan uji coba WhatsApp sekarang ke +<?= htmlspecialchars($user['no_hp']) ?>?');"
                        >
                            <span>🧪</span>
                            <span>Uji Pesan WA</span>
                        </a>
                    </div>
                </div>

                <!-- Row 3 Metrik Stat Cards -->
                <div class="metric-cards-row">
                    <!-- Metrik 1 -->
                    <div class="metric-card">
                        <div class="metric-icon-square icon-emerald">
                            📱
                        </div>
                        <div>
                            <div class="metric-label">WhatsApp Siswa</div>
                            <div class="metric-val" style="color: #059669;">+<?= htmlspecialchars($user["no_hp"]) ?></div>
                            <div class="metric-note">● Terhubung & Aktif</div>
                        </div>
                    </div>

                    <!-- Metrik 2 -->
                    <div class="metric-card">
                        <div class="metric-icon-square icon-teal">
                            💬
                        </div>
                        <div>
                            <div class="metric-label">Notifikasi Diterima</div>
                            <div class="metric-val" style="color: #0f766e;"><?= number_format($totalUserWA) ?></div>
                            <div class="metric-note">Total Pesan WhatsApp</div>
                        </div>
                    </div>

                    <!-- Metrik 3 -->
                    <div class="metric-card">
                        <div class="metric-icon-square icon-blue">
                            📅
                        </div>
                        <div>
                            <div class="metric-label">Terdaftar Sejak</div>
                            <div class="metric-val" style="color: #0284c7; font-size: 20px;"><?= date("d M Y", strtotime($user["created_at"])) ?></div>
                            <div class="metric-note">ID: #SISWA-<?= str_pad($user["id"], 4, "0", STR_PAD_LEFT) ?></div>
                        </div>
                    </div>
                </div>

                <!-- Dashboard Bottom Layout (Riwayat WA + Menu Cepat) -->
                <div class="dashboard-bottom-grid">

                    <!-- Riwayat Pesan WhatsApp -->
                    <div class="glass-card" id="riwayat-notifikasi">
                        <div class="card-header-clean">
                            <h3>
                                <span>💬</span>
                                <span>Riwayat Notifikasi WhatsApp Terbaru</span>
                            </h3>
                            <span style="font-size: 12.5px; color: #64748b; font-weight: 600;">
                                <?= count($logs) ?> Pesan Terakhir
                            </span>
                        </div>

                        <div class="table-wrap">
                            <table class="table-custom">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Pesan WhatsApp</th>
                                        <th>Status</th>
                                        <th>Waktu</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($logs)): ?>
                                        <tr>
                                            <td colspan="4" style="text-align: center; color: #94a3b8; padding: 28px;">
                                                Belum ada catatan riwayat pesan WhatsApp.
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($logs as $l): ?>
                                            <tr>
                                                <td style="color: #64748b; font-weight: 600;">#<?= $l["id"] ?></td>
                                                <td style="max-width: 320px;">
                                                    <span title="<?= htmlspecialchars($l["pesan"]) ?>" style="color: #1e293b; font-weight: 500;">
                                                        <?= htmlspecialchars(mb_strimwidth($l["pesan"], 0, 50, "...")) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($l["status"] === "success"): ?>
                                                        <span class="badge-pill-success">✓ Berhasil</span>
                                                    <?php else: ?>
                                                        <span class="badge-pill-failed">× Gagal</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td style="color: #64748b; font-size: 12px; white-space: nowrap;">
                                                    <?= date("d/m/Y H:i", strtotime($l["created_at"])) ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Menu Pintasan Cepat -->
                    <div class="glass-card">
                        <div class="card-header-clean">
                            <h3>
                                <span>⚡</span>
                                <span>Pintasan Menu</span>
                            </h3>
                        </div>

                        <div class="action-vertical-stack">
                            <a href="data-siswa.php" class="action-link-pill pill-student">
                                <span>👤 Buka Data Siswa</span>
                                <span>→</span>
                            </a>

                            <a href="update-profile.php" class="action-link-pill pill-edit">
                                <span>✏️ Edit Profil Siswa</span>
                                <span>→</span>
                            </a>

                            <a 
                                href="api/test-wa-siswa.php" 
                                class="action-link-pill pill-test"
                                onclick="return confirm('Kirim pesan uji coba WhatsApp sekarang ke +<?= htmlspecialchars($user['no_hp']) ?>?');"
                            >
                                <span>🧪 Uji Pesan WhatsApp</span>
                                <span>→</span>
                            </a>

                            <a href="hapus-akun.php" class="action-link-pill pill-delete">
                                <span>🗑️ Hapus Akun</span>
                                <span>→</span>
                            </a>

                            <a href="logout.php" class="action-link-pill pill-logout">
                                <span>🚪 Logout</span>
                                <span>→</span>
                            </a>
                        </div>
                    </div>

                </div>

            </main>

        </div>

    </div>

</body>
</html>
