<?php

session_start();

// Jika admin sudah login, langsung alihkan ke dashboard admin
if (isset($_SESSION["admin_logged_in"]) && $_SESSION["admin_logged_in"] === true) {
    header("Location: admin-dashboard.php");
    exit;
}

// Jalankan auto setup database untuk admin
require_once "config/admin_setup.php";

$error = $_GET["error"] ?? null;
$status = $_GET["status"] ?? null;

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Administrator - Panel Manajemen Siswa</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <div class="container">

        <div class="card">

            <div class="header">
                <div class="logo" style="background: #ede9fe; border-color: #ddd6fe;">🛡️</div>
                <h1>Portal Admin</h1>
                <p>
                    Masuk ke panel manajemen untuk memantau data siswa dan riwayat WhatsApp Fonnte.
                </p>
                <div class="profile-badge" style="background: #f3e8ff; color: #7e22ce;">
                    ● Area Terbatas Administrator
                </div>
            </div>

            <?php if ($error === "empty"): ?>
                <div class="alert alert-danger">⚠️ Email dan password wajib diisi.</div>
            <?php elseif ($error === "invalid"): ?>
                <div class="alert alert-danger">⚠️ Akun tidak ditemukan atau bukan akun Administrator.</div>
            <?php elseif ($status === "logout"): ?>
                <div class="alert alert-success">✅ Berhasil logout dari panel admin.</div>
            <?php endif; ?>

            <form action="api/admin-login.php" method="POST">

                <div class="form-group">
                    <label for="email">
                        Email Administrator
                    </label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="admin@sekolah.id"
                        value="admin@sekolah.id"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password">
                        Password
                    </label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Masukkan password admin"
                        required
                    >
                </div>

                <div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 12px; padding: 12px 14px; margin-bottom: 20px; font-size: 12px; color: #64748b; line-height: 1.5;">
                    💡 <strong>Info Akun Default:</strong><br>
                    Email: <code style="color: #4338ca; font-weight: bold;">admin@sekolah.id</code> | Password: <code style="color: #4338ca; font-weight: bold;">admin123</code>
                </div>

                <button type="submit" style="background: linear-gradient(135deg, #4f46e5, #7c3aed);">
                    Masuk ke Panel Admin →
                </button>

                <div class="auth-link" style="margin-top: 22px;">
                    <a href="login.html">← Kembali ke Halaman Login Siswa</a>
                </div>

            </form>

            <div class="footer">
                🔒 Akses dilindungi sistem otentikasi administrator
            </div>

        </div>

    </div>

</body>
</html>

