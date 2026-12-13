<?php

session_start();

// Proteksi sesi admin
if (!isset($_SESSION["admin_logged_in"]) || $_SESSION["admin_logged_in"] !== true) {
    header("Location: admin-login.php");
    exit;
}

require_once "config/database.php";
require_once "config/admin_setup.php";

// Ambil flash message
$flash = $_SESSION["admin_flash"] ?? null;
$flashType = $_SESSION["admin_flash_type"] ?? "success";
unset($_SESSION["admin_flash"], $_SESSION["admin_flash_type"]);

// ======================================
// AMBIL DATA STATISTIK
// ======================================

// Total Siswa
$stmtCountStudents = $pdo->query("SELECT COUNT(*) FROM users WHERE role != 'admin'");
$totalStudents = $stmtCountStudents->fetchColumn();

// Total Pesan WA
$stmtCountLogs = $pdo->query("SELECT COUNT(*) FROM log_whatsapp");
$totalLogs = $stmtCountLogs->fetchColumn();

// WA Sukses
$stmtCountSuccess = $pdo->query("SELECT COUNT(*) FROM log_whatsapp WHERE status = 'success'");
$totalSuccess = $stmtCountSuccess->fetchColumn();

// WA Gagal
$stmtCountFailed = $pdo->query("SELECT COUNT(*) FROM log_whatsapp WHERE status != 'success'");
$totalFailed = $stmtCountFailed->fetchColumn();

// ======================================
// AMBIL DATA SISWA (DENGAN PENCARIAN)
// ======================================

$search = trim($_GET["search"] ?? "");

if ($search !== "") {
    $stmtStudents = $pdo->prepare(
        "SELECT * FROM users 
         WHERE role != 'admin' AND (nama LIKE ? OR email LIKE ? OR no_hp LIKE ?) 
         ORDER BY id DESC"
    );
    $searchTerm = "%$search%";
    $stmtStudents->execute([$searchTerm, $searchTerm, $searchTerm]);
} else {
    $stmtStudents = $pdo->query("SELECT * FROM users WHERE role != 'admin' ORDER BY id DESC");
}
$students = $stmtStudents->fetchAll();

// ======================================
// AMBIL LOG WHATSAPP TERBARU (20 LOG)
// ======================================

$stmtAllLogs = $pdo->query(
    "SELECT lw.*, u.nama as user_nama 
     FROM log_whatsapp lw 
     LEFT JOIN users u ON lw.user_id = u.id 
     ORDER BY lw.created_at DESC 
     LIMIT 20"
);
$allLogs = $stmtAllLogs->fetchAll();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Administrator - Manajemen Siswa & Fonnte WhatsApp</title>
    <link rel="stylesheet" href="style.css?v=<?= time() ?>">
    <style>
        body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
            background: #f8fafc;
            display: block;
            overflow: hidden;
        }

        .admin-wrapper {
            display: flex;
            min-height: 100vh;
            height: 100vh;
            width: 100%;
        }

        /* Sidebar */
        .admin-sidebar {
            width: 260px;
            background: #0f172a;
            color: #94a3b8;
            display: flex;
            flex-direction: column;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            z-index: 100;
        }

        .admin-brand {
            padding: 24px 22px;
            display: flex;
            align-items: center;
            gap: 12px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.07);
        }

        .admin-brand-logo {
            width: 42px;
            height: 42px;
            background: linear-gradient(135deg, #10b981, #34d399);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            color: white;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.35);
        }

        .admin-brand-text h2 {
            color: #ffffff;
            font-size: 18px;
            font-weight: 800;
            margin: 0;
            line-height: 1.2;
        }

        .admin-brand-text span {
            color: #6ee7b7;
            font-size: 11px;
            font-weight: 600;
        }

        .sidebar-menu-wrapper {
            flex: 1;
            overflow-y: auto;
            padding: 18px 12px;
        }

        .sidebar-heading {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #475569;
            padding: 10px 14px;
            margin-top: 6px;
        }

        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .sidebar-menu li {
            margin-bottom: 4px;
        }

        .sidebar-menu li a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 16px;
            color: #94a3b8;
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 600;
            border-radius: 10px;
            transition: all 0.2s ease;
        }

        .sidebar-menu li a .menu-icon {
            font-size: 17px;
            width: 20px;
            text-align: center;
        }

        .sidebar-menu li a:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.06);
        }

        .sidebar-menu li a.active {
            color: #ffffff;
            background: #10b981;
            font-weight: 700;
            box-shadow: 0 4px 14px rgba(16, 185, 129, 0.35);
        }

        .admin-sidebar-footer {
            padding: 16px 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.07);
            display: flex;
            align-items: center;
            gap: 12px;
            background: rgba(0, 0, 0, 0.15);
        }

        .sidebar-user-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: linear-gradient(135deg, #10b981, #34d399);
            color: white;
            font-weight: 700;
            font-size: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .sidebar-user-info {
            overflow: hidden;
            flex: 1;
        }

        .sidebar-user-name {
            color: #ffffff;
            font-size: 13px;
            font-weight: 700;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sidebar-user-status {
            display: flex;
            align-items: center;
            gap: 5px;
            color: #10b981;
            font-size: 11px;
            font-weight: 600;
        }

        .sidebar-user-status::before {
            content: "";
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #10b981;
        }

        /* Main Content */
        .admin-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
            background: #f8fafc;
            height: 100vh;
            overflow: hidden;
        }

        .admin-topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 14px 26px;
            background: white;
            border-bottom: 1px solid #e2e8f0;
        }

        .admin-topbar-left h1 {
            font-size: 20px;
            font-weight: 800;
            color: #0f172a;
            margin: 0;
        }

        .admin-topbar-left p {
            font-size: 12.5px;
            color: #64748b;
            margin: 2px 0 0;
        }

        .admin-topbar-right {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .logout-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            background: #fee2e2;
            color: #dc2626;
            border-radius: 10px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            transition: all 0.2s ease;
            border: none;
            cursor: pointer;
        }

        .logout-btn:hover {
            background: #fecaca;
            transform: translateY(-1px);
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(4px);
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 0;
            border-radius: 16px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .modal-header {
            padding: 24px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            margin: 0;
            font-size: 20px;
            color: #0f172a;
            font-weight: 800;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #94a3b8;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            transition: all 0.2s;
        }

        .modal-close:hover {
            background: #f1f5f9;
            color: #0f172a;
        }

        .modal-body {
            padding: 24px;
        }

        .modal-body .form-group {
            margin-bottom: 18px;
        }

        .modal-body .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #1e293b;
            font-size: 14px;
            font-weight: 600;
        }

        .modal-body .form-group input,
        .modal-body .form-group select {
            width: 100%;
            padding: 11px 14px;
            border: 1px solid #d1fae5;
            border-radius: 10px;
            font-size: 14px;
            font-family: inherit;
            background: #ecfdf5;
            outline: none;
            transition: 0.2s;
        }

        .modal-body .form-group input:focus,
        .modal-body .form-group select:focus {
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }

        .modal-footer {
            padding: 16px 24px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }

        .modal-footer button {
            width: auto;
            padding: 10px 20px;
            border-radius: 8px;
            border: none;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-modal-cancel {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
        }

        .btn-modal-cancel:hover {
            background: #e2e8f0;
        }

        .btn-modal-save {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }

        .btn-modal-save:hover {
            box-shadow: 0 6px 16px rgba(16, 185, 129, 0.4);
            transform: translateY(-1px);
        }

        /* Alert/Toast Notification */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 16px 20px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15);
            animation: slideInRight 0.3s ease;
            z-index: 2000;
            max-width: 400px;
        }

        @keyframes slideInRight {
            from { transform: translateX(400px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        .notification.success {
            background: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .notification.error {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .notification.info {
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
        }

        .admin-main {
            padding: 24px 26px 40px;
            flex: 1;
            overflow-y: auto;
            overflow-x: hidden;
            -webkit-overflow-scrolling: touch;
        }

        .admin-main::-webkit-scrollbar {
            width: 8px;
        }

        .admin-main::-webkit-scrollbar-track {
            background: transparent;
        }

        .admin-main::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }

        .admin-main::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        /* Welcome Banner */
        .welcome-banner {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            padding: 24px 28px;
            border-radius: 16px;
            margin-bottom: 24px;
            box-shadow: 0 4px 20px rgba(16, 185, 129, 0.15);
        }

        .welcome-banner h2 {
            font-size: 24px;
            font-weight: 800;
            margin: 0 0 8px;
        }

        .welcome-banner p {
            font-size: 14px;
            line-height: 1.6;
            margin: 0;
            opacity: 0.95;
        }

        /* Stats Row */
        .admin-stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .admin-stat-card {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 16px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
            transition: transform 0.2s;
        }

        .admin-stat-card:hover {
            transform: translateY(-2px);
        }

        .admin-stat-icon {
            width: 50px;
            height: 50px;
            background: #d1fae5;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .admin-stat-content h4 {
            font-size: 12px;
            color: #64748b;
            font-weight: 600;
            margin: 0 0 4px;
            text-transform: uppercase;
        }

        .admin-stat-content .stat-value {
            font-size: 24px;
            font-weight: 800;
            color: #0f172a;
            margin: 0;
        }
    </style>
</head>
<body>

    <div class="admin-wrapper">
        <!-- Sidebar -->
        <div class="admin-sidebar">
            <div class="admin-brand">
                <div class="admin-brand-logo">⚙️</div>
                <div class="admin-brand-text">
                    <h2>Panel Admin</h2>
                    <span>Fonnte Gateway</span>
                </div>
            </div>

            <div class="sidebar-menu-wrapper">
                <div class="sidebar-heading">Menu Utama</div>
                <ul class="sidebar-menu">
                    <li><a href="#" class="active"><span class="menu-icon">📊</span> Dashboard</a></li>
                    <li><a href="#"><span class="menu-icon">👥</span> Manajemen Siswa</a></li>
                    <li><a href="#"><span class="menu-icon">💬</span> Kirim Pesan WA</a></li>
                    <li><a href="#"><span class="menu-icon">📡</span> Log Aktivitas</a></li>
                </ul>

                <div class="sidebar-heading" style="margin-top: 20px;">Pengaturan</div>
                <ul class="sidebar-menu">
                    <li><a href="#"><span class="menu-icon">⚡</span> Konfigurasi API</a></li>
                    <li><a href="#"><span class="menu-icon">📋</span> Template Pesan</a></li>
                </ul>
            </div>

            <div class="admin-sidebar-footer">
                <div class="sidebar-user-avatar"><?= substr(htmlspecialchars($_SESSION["admin_nama"] ?? "A"), 0, 1) ?></div>
                <div class="sidebar-user-info">
                    <div class="sidebar-user-name"><?= htmlspecialchars($_SESSION["admin_nama"] ?? "Admin") ?></div>
                    <div class="sidebar-user-status">Aktif</div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="admin-content">
            <div class="admin-topbar">
                <div class="admin-topbar-left">
                    <h1>Panel Administrator</h1>
                    <p>Manajemen Siswa & Fonnte WhatsApp API</p>
                </div>
                <div class="admin-topbar-right">
                    <a href="admin-logout.php" class="logout-btn">🚪 Logout</a>
                </div>
            </div>

            <div class="admin-main">
                <!-- Flash Message -->
                <?php if ($flash): ?>
                    <div class="alert alert-<?= htmlspecialchars($flashType) ?>" style="margin-bottom: 20px;">
                        <?= $flash ?>
                    </div>
                <?php endif; ?>

                <!-- Welcome Banner -->
                <div class="welcome-banner">
                    <h2>Selamat datang, <?= htmlspecialchars($_SESSION["admin_nama"] ?? "Admin") ?>! 👋</h2>
                    <p>Kelola seluruh sistem siswa, kirim pesan WhatsApp, dan pantau aktivitas Fonnte API dari dashboard ini.</p>
                </div>

                <!-- Stats -->
                <div class="admin-stats-row">
                    <div class="admin-stat-card">
                        <div class="admin-stat-icon">👥</div>
                        <div class="admin-stat-content">
                            <h4>Total Siswa</h4>
                            <p class="stat-value"><?= number_format($totalStudents) ?></p>
                        </div>
                    </div>

                    <div class="admin-stat-card">
                        <div class="admin-stat-icon">💬</div>
                        <div class="admin-stat-content">
                            <h4>Total Pesan WA</h4>
                            <p class="stat-value"><?= number_format($totalLogs) ?></p>
                        </div>
                    </div>

                    <div class="admin-stat-card">
                        <div class="admin-stat-icon">✓</div>
                        <div class="admin-stat-content">
                            <h4>Pesan Berhasil</h4>
                            <p class="stat-value"><?= number_format($totalSuccess) ?></p>
                        </div>
                    </div>

                    <div class="admin-stat-card">
                        <div class="admin-stat-icon">×</div>
                        <div class="admin-stat-content">
                            <h4>Pesan Gagal</h4>
                            <p class="stat-value"><?= number_format($totalFailed) ?></p>
                        </div>
                    </div>
                </div>

                <!-- Form Kirim Pesan WhatsApp -->
                <div class="admin-card" id="send-wa-section">
                    <div class="admin-card-header">
                        <div class="admin-card-title">
                            <span>📱</span>
                            <span>Kirim Pesan WhatsApp Langsung (Fonnte API)</span>
                        </div>
                        <span class="badge badge-primary">Fonnte Live Gateway</span>
                    </div>

                    <form action="api/admin-send-wa.php" method="POST">
                        <div class="admin-form-row">
                            <div class="form-group" style="margin-bottom: 0;">
                                <label for="pilih_siswa">Pilih Dari Siswa Terdaftar (Opsional)</label>
                                <select 
                                    id="pilih_siswa" 
                                    style="width: 100%; padding: 13px 15px; border: 1px solid #a7f3d0; border-radius: 10px; font-size: 14px; background: #ecfdf5;"
                                    onchange="isiDataSiswa(this)"
                                >
                                    <option value="">-- Ketik Nomor Baru Secara Manual --</option>
                                    <?php foreach ($students as $s): ?>
                                        <option 
                                            value="<?= htmlspecialchars($s["no_hp"]) ?>" 
                                            data-id="<?= $s["id"] ?>"
                                            data-nama="<?= htmlspecialchars($s["nama"]) ?>"
                                        >
                                            <?= htmlspecialchars($s["nama"]) ?> (+<?= htmlspecialchars($s["no_hp"]) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group" style="margin-bottom: 0;">
                                <label for="target">Nomor WhatsApp Tujuan <span style="color:red;">*</span></label>
                                <input 
                                    type="text" 
                                    id="target" 
                                    name="target" 
                                    placeholder="Contoh: 081234567890" 
                                    style="width: 100%; padding: 13px 15px; border: 1px solid #a7f3d0; border-radius: 10px; font-size: 14px; background: #ecfdf5; outline: none; transition: 0.2s;"
                                    required
                                >
                                <input type="hidden" id="user_id" name="user_id" value="">
                            </div>
                        </div>

                        <div class="form-group" style="margin-top: 15px; margin-bottom: 20px;">
                            <label for="pesan">Isi Pesan WhatsApp <span style="color:red;">*</span></label>
                            <textarea 
                                id="pesan" 
                                name="pesan" 
                                rows="3" 
                                placeholder="Ketik pesan pengumuman atau informasi untuk siswa..." 
                                required
                                style="width: 100%; padding: 13px 15px; border: 1px solid #a7f3d0; border-radius: 10px; font-size: 14px; font-family: inherit; background: #ecfdf5; outline: none; transition: 0.2s;"
                            ></textarea>
                        </div>

                        <button type="submit" style="background: linear-gradient(135deg, #10b981, #059669); max-width: 250px;">
                            🚀 Kirim Pesan via Fonnte
                        </button>
                    </form>
                </div>

                <!-- Tabel Manajemen Siswa -->
                <div class="admin-card">
                    <div class="admin-card-header">
                        <div class="admin-card-title">
                            <span>👥</span>
                            <span>Daftar Siswa Terdaftar</span>
                            <span class="badge badge-secondary" style="margin-left: 6px;"><?= count($students) ?> Siswa</span>
                        </div>

                        <!-- Form Pencarian -->
                        <form action="admin-dashboard.php" method="GET" style="display: flex; gap: 8px; width: auto;">
                            <input 
                                type="text" 
                                name="search" 
                                placeholder="Cari nama / email / HP..." 
                                value="<?= htmlspecialchars($search) ?>"
                                style="padding: 9px 14px; border: 1px solid #a7f3d0; border-radius: 10px; font-size: 13px; outline: none; background: #ecfdf5; transition: 0.2s;"
                            >
                            <button type="submit" style="width: auto; padding: 9px 16px; font-size: 13px;">
                                Cari
                            </button>
                            <?php if ($search !== ""): ?>
                                <a href="admin-dashboard.php" class="btn-sm btn-sm-danger" style="display: flex; align-items: center; text-decoration: none;">
                                    Reset
                                </a>
                            <?php endif; ?>
                        </form>
                    </div>

                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nama Siswa</th>
                                    <th>Email</th>
                                    <th>Nomor WhatsApp</th>
                                    <th>Terdaftar</th>
                                    <th style="text-align: right;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($students)): ?>
                                    <tr>
                                        <td colspan="6" style="text-align: center; color: #94a3b8; padding: 25px;">
                                            Tidak ada data siswa yang ditemukan.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($students as $s): ?>
                                        <tr>
                                            <td>
                                                <span style="font-weight: 700; color: #10b981;">
                                                    #<?= str_pad($s["id"], 4, "0", STR_PAD_LEFT) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <strong style="color: #1e293b;"><?= htmlspecialchars($s["nama"]) ?></strong>
                                            </td>
                                            <td><?= htmlspecialchars($s["email"]) ?></td>
                                            <td>
                                                <a 
                                                    href="https://wa.me/<?= htmlspecialchars($s["no_hp"]) ?>" 
                                                    target="_blank" 
                                                    style="color: #10b981; font-weight: 600; text-decoration: none;"
                                                >
                                                    +<?= htmlspecialchars($s["no_hp"]) ?> ↗
                                                </a>
                                            </td>
                                            <td><?= date("d/m/Y H:i", strtotime($s["created_at"])) ?></td>
                                            <td style="text-align: right;">
                                                <div style="display: inline-flex; gap: 6px;">
                                                    <button 
                                                        type="button" 
                                                        class="btn-sm btn-sm-primary"
                                                        onclick="openEditModal(<?= $s['id'] ?>, '<?= htmlspecialchars(addslashes($s['nama'])) ?>', '<?= htmlspecialchars(addslashes($s['email'])) ?>', '<?= htmlspecialchars($s['no_hp']) ?>')"
                                                        title="Edit Data Siswa"
                                                    >
                                                        ✏️ Edit
                                                    </button>

                                                    <button 
                                                        type="button" 
                                                        class="btn-sm btn-sm-primary"
                                                        onclick="setKirimWA('<?= htmlspecialchars($s["no_hp"]) ?>', <?= $s["id"] ?>, '<?= htmlspecialchars(addslashes($s["nama"])) ?>')"
                                                        title="Kirim WhatsApp"
                                                    >
                                                        💬 Kirim WA
                                                    </button>

                                                    <button 
                                                        type="button"
                                                        class="btn-sm btn-sm-danger"
                                                        onclick="confirmDelete(<?= $s['id'] ?>, '<?= htmlspecialchars(addslashes($s['nama'])) ?>')"
                                                        title="Hapus Akun Siswa"
                                                    >
                                                        🗑️ Hapus
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tabel Monitoring Log WhatsApp Fonnte -->
                <div class="admin-card">
                    <div class="admin-card-header">
                        <div class="admin-card-title">
                            <span>📡</span>
                            <span>Monitoring Seluruh Log WhatsApp (Fonnte)</span>
                        </div>
                        <span style="font-size: 12px; color: #64748b;">Menampilkan 20 transaksi terakhir</span>
                    </div>

                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>ID Log</th>
                                    <th>Tujuan</th>
                                    <th>Akun Terkait</th>
                                    <th>Isi Pesan</th>
                                    <th>Status Fonnte</th>
                                    <th>Waktu Transaksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($allLogs)): ?>
                                    <tr>
                                        <td colspan="6" style="text-align: center; color: #94a3b8; padding: 25px;">
                                            Belum ada catatan aktivitas pengiriman WhatsApp.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($allLogs as $log): ?>
                                        <tr>
                                            <td>#<?= $log["id"] ?></td>
                                            <td>
                                                <strong>+<?= htmlspecialchars($log["no_tujuan"]) ?></strong>
                                            </td>
                                            <td>
                                                <?= !empty($log["user_nama"]) ? htmlspecialchars($log["user_nama"]) : '<span style="color:#94a3b8;">- (Umum / Terhapus)</span>' ?>
                                            </td>
                                            <td>
                                                <span title="<?= htmlspecialchars($log["pesan"]) ?>">
                                                    <?= htmlspecialchars(mb_strimwidth($log["pesan"], 0, 50, "...")) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($log["status"] === "success"): ?>
                                                    <span class="badge badge-success">✓ Success</span>
                                                <?php else: ?>
                                                    <span class="badge badge-danger">× Failed</span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="color: #64748b; font-size: 12px;">
                                                <?= date("d M Y, H:i:s", strtotime($log["created_at"])) ?> WIB
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Edit Siswa -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Edit Data Siswa</h2>
                <button class="modal-close" onclick="closeEditModal()">&times;</button>
            </div>
            <form id="editForm" method="POST" action="api/update-profile.php">
                <div class="modal-body">
                    <input type="hidden" id="edit_user_id" name="user_id" value="">
                    
                    <div class="form-group">
                        <label for="edit_nama">Nama Lengkap</label>
                        <input type="text" id="edit_nama" name="nama" required>
                    </div>

                    <div class="form-group">
                        <label for="edit_email">Email</label>
                        <input type="email" id="edit_email" name="email" required>
                    </div>

                    <div class="form-group">
                        <label for="edit_no_hp">Nomor WhatsApp</label>
                        <input type="text" id="edit_no_hp" name="no_hp" placeholder="Contoh: 081234567890" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-modal-cancel" onclick="closeEditModal()">Batal</button>
                    <button type="submit" class="btn-modal-save">💾 Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Notification System
        function showNotification(message, type = 'success') {
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.textContent = message;
            document.body.appendChild(notification);

            setTimeout(() => {
                notification.style.animation = 'slideInRight 0.3s ease reverse';
                setTimeout(() => {
                    notification.remove();
                }, 300);
            }, 3000);
        }

        // Edit Modal Functions
        function openEditModal(id, nama, email, no_hp) {
            document.getElementById('edit_user_id').value = id;
            document.getElementById('edit_nama').value = nama;
            document.getElementById('edit_email').value = email;
            document.getElementById('edit_no_hp').value = no_hp;
            document.getElementById('editModal').style.display = 'block';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('editModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }

        // Handle Edit Form Submission
        document.getElementById('editForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const userId = formData.get('user_id');
            const nama = formData.get('nama');

            fetch('api/admin-update-siswa.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('✓ Data siswa berhasil diperbarui!', 'success');
                    closeEditModal();
                    setTimeout(() => {
                        location.reload();
                    }, 1500);
                } else {
                    showNotification('✗ ' + (data.message || 'Gagal memperbarui data'), 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('✗ Terjadi kesalahan saat memperbarui data', 'error');
            });
        });

        // Delete Confirmation
        function confirmDelete(id, nama) {
            // Create custom confirmation modal
            const confirmed = confirm(`Apakah Anda yakin ingin menghapus akun siswa "${nama}"?\n\nNotifikasi WA pembatalan akun akan otomatis dikirimkan.`);
            
            if (confirmed) {
                deleteSiswa(id, nama);
            }
        }

        function deleteSiswa(id, nama) {
            const formData = new FormData();
            formData.append('user_id', id);

            fetch('api/admin-delete-user.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('✓ Akun siswa berhasil dihapus! Notifikasi WA telah dikirim.', 'success');
                    setTimeout(() => {
                        location.reload();
                    }, 1500);
                } else {
                    showNotification('✗ ' + (data.message || 'Gagal menghapus akun siswa'), 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('✗ Terjadi kesalahan saat menghapus akun', 'error');
            });
        }
        
        function isiDataSiswa(selectEl) {
            const opt = selectEl.options[selectEl.selectedIndex];
            const targetInput = document.getElementById('target');
            const userIdInput = document.getElementById('user_id');
            const pesanInput = document.getElementById('pesan');

            if (opt.value) {
                targetInput.value = opt.value;
                userIdInput.value = opt.getAttribute('data-id') || '';
                pesanInput.value = 'Halo ' + opt.getAttribute('data-nama') + ',\n\n';
            } else {
                targetInput.value = '';
                userIdInput.value = '';
                pesanInput.value = '';
            }
        }

        function setKirimWA(noHp, id, nama) {
            document.getElementById('target').value = noHp;
            document.getElementById('user_id').value = id;
            document.getElementById('pesan').value = 'Halo ' + nama + ',\n\n';
            document.getElementById('send-wa-section').scrollIntoView({ behavior: 'smooth' });
            document.getElementById('pesan').focus();
        }
    </script>

    <style>
        /* Responsive Mobile */
        @media (max-width: 768px) {
            .admin-wrapper {
                flex-direction: column;
            }

            .admin-sidebar {
                width: 100%;
                height: auto;
                max-height: 60px;
                flex-direction: row;
                position: relative;
                overflow-x: auto;
            }

            .sidebar-menu-wrapper {
                display: none;
            }

            .admin-sidebar-footer {
                display: none;
            }

            .admin-stats-row {
                grid-template-columns: repeat(2, 1fr);
            }

            .admin-form-row {
                grid-template-columns: 1fr !important;
            }

            .admin-main {
                padding: 16px 14px 30px;
            }
        }
    </style>

</body>
</html>

