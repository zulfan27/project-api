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

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Siswa - <?= htmlspecialchars($user["nama"]) ?></title>
    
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

        .app-layout {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }

        /* =========================================
           SIDEBAR FIXED (TIDAK IKUT GESER)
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
           MAIN CONTENT AREA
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

        .dashboard-content {
            padding: 28px 32px 50px;
        }

        .glass-card {
            background: #ffffff;
            border-radius: 18px;
            border: 1px solid #e2e8f0;
            padding: 26px 30px;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.03);
            margin-bottom: 26px;
        }

        .card-header-clean {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 22px;
            padding-bottom: 16px;
            border-bottom: 1px solid #f1f5f9;
        }

        .card-header-clean h3 {
            font-size: 18px;
            font-weight: 800;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Profile Banner Inside Data Siswa */
        .data-showcase {
            display: flex;
            align-items: center;
            gap: 22px;
            padding: 24px;
            background: linear-gradient(135deg, #f0fdf4 0%, #ecfdf5 100%);
            border: 1.5px solid #a7f3d0;
            border-radius: 16px;
            margin-bottom: 26px;
        }

        .data-avatar {
            width: 76px;
            height: 76px;
            border-radius: 20px;
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            font-size: 28px;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 22px rgba(16, 185, 129, 0.35);
            flex-shrink: 0;
        }

        .data-title h2 {
            font-size: 20px;
            font-weight: 800;
            color: #064e3b;
            margin-bottom: 4px;
        }

        .data-title p {
            font-size: 13.5px;
            color: #047857;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .badge-verified {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 10px;
            background: #d1fae5;
            color: #065f46;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
        }

        /* Detail List Grid */
        .details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px 24px;
            margin-bottom: 26px;
        }

        .detail-item-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px 20px;
        }

        .detail-item-card .label {
            font-size: 12px;
            color: #64748b;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }

        .detail-item-card .value {
            font-size: 15px;
            font-weight: 800;
            color: #0f172a;
        }

        /* Action Buttons Cluster */
        .actions-toolbar {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            padding-top: 10px;
            border-top: 1px solid #f1f5f9;
        }

        .btn-action-custom {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 20px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.2s ease;
            color: white;
        }

        .btn-edit-act {
            background: #0d9488;
        }
        .btn-edit-act:hover {
            background: #0f766e;
            transform: translateY(-2px);
        }

        .btn-test-act {
            background: #10b981;
        }
        .btn-test-act:hover {
            background: #059669;
            transform: translateY(-2px);
        }

        .btn-back-act {
            background: #475569;
        }
        .btn-back-act:hover {
            background: #334155;
            transform: translateY(-2px);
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
            .details-grid {
                grid-template-columns: 1fr;
            }
            .data-showcase {
                flex-direction: column;
                align-items: flex-start;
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
                        <a href="dashboard.php">
                            <span class="nav-icon">📊</span>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li>
                        <a href="data-siswa.php" class="active">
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
                        <a href="dashboard.php#history-section">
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
             AREA KONTEN: HALAMAN DATA SISWA
        ========================================= -->
        <div class="app-main">

            <!-- Navbar Atas -->
            <header class="top-navbar">
                <div>
                    <div style="font-size: 15px; font-weight: 800; color: #0f172a;">Data Lengkap Siswa</div>
                    <div style="font-size: 13px; color: #64748b;">Informasi Identitas & Status WhatsApp Siswa</div>
                </div>

                <div style="display: flex; align-items: center; gap: 10px;">
                    <span style="font-size: 13.5px; font-weight: 700; color: #0f172a;">
                        <?= htmlspecialchars($user["nama"]) ?>
                    </span>
                    <span style="font-size: 11px; background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; padding: 4px 10px; border-radius: 999px; font-weight: 700;">
                        Siswa Aktif
                    </span>
                </div>
            </header>

            <main class="dashboard-content">

                <!-- Kartu Identitas Siswa -->
                <div class="glass-card">
                    <div class="card-header-clean">
                        <h3>
                            <span>👤</span>
                            <span>Detail Profil Siswa</span>
                        </h3>
                        <span style="font-size: 12.5px; color: #64748b; font-weight: 600;">
                            ID: #SISWA-<?= str_pad($user["id"], 4, "0", STR_PAD_LEFT) ?>
                        </span>
                    </div>

                    <!-- Showcase Banner -->
                    <div class="data-showcase">
                        <div class="data-avatar">
                            <?= htmlspecialchars($initials) ?>
                        </div>
                        <div class="data-title">
                            <h2><?= htmlspecialchars($user["nama"]) ?></h2>
                            <p>
                                <span>📱 +<?= htmlspecialchars($user["no_hp"]) ?></span>
                                <span class="badge-verified">✓ WhatsApp Terverifikasi</span>
                            </p>
                        </div>
                    </div>

                    <!-- Details Grid -->
                    <div class="details-grid">
                        <div class="detail-item-card">
                            <div class="label">Nama Lengkap Siswa</div>
                            <div class="value"><?= htmlspecialchars($user["nama"]) ?></div>
                        </div>

                        <div class="detail-item-card">
                            <div class="label">Nomor WhatsApp</div>
                            <div class="value" style="color: #0d9488;">+<?= htmlspecialchars($user["no_hp"]) ?></div>
                        </div>

                        <div class="detail-item-card">
                            <div class="label">Alamat Email</div>
                            <div class="value"><?= htmlspecialchars($user["email"]) ?></div>
                        </div>

                        <div class="detail-item-card">
                            <div class="label">Tanggal Registrasi Akun</div>
                            <div class="value"><?= date("d F Y, H:i", strtotime($user["created_at"])) ?> WIB</div>
                        </div>

                        <div class="detail-item-card">
                            <div class="label">Layanan WhatsApp Gateway</div>
                            <div class="value" style="color: #10b981;">Fonnte API (Online)</div>
                        </div>

                        <div class="detail-item-card">
                            <div class="label">Total Notifikasi Diterima</div>
                            <div class="value"><?= number_format($totalUserWA) ?> Pesan Terkirim</div>
                        </div>
                    </div>

                    <!-- Action Toolbar -->
                    <div class="actions-toolbar">
                        <a href="update-profile.php" class="btn-action-custom btn-edit-act">
                            <span>✏️</span>
                            <span>Edit Profil Saya</span>
                        </a>

                        <a 
                            href="api/test-wa-siswa.php" 
                            class="btn-action-custom btn-test-act"
                            onclick="return confirm('Kirimkan pesan uji coba WhatsApp sekarang ke nomor +<?= htmlspecialchars($user['no_hp']) ?>?');"
                        >
                            <span>🧪</span>
                            <span>Uji Koneksi WhatsApp</span>
                        </a>

                        <a href="dashboard.php" class="btn-action-custom btn-back-act">
                            <span>←</span>
                            <span>Kembali ke Dashboard</span>
                        </a>
                    </div>
                </div>

            </main>

        </div>

    </div>

</body>
</html>

