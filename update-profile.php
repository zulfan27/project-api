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
    header("Location: login.html");
    exit;
}

// Ambil error jika ada dari parameter URL
$error = $_GET["error"] ?? null;

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profil Siswa</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <div class="container">

        <div class="card">

            <div class="header">
                <div class="logo">✏️</div>
                <h1>Edit Profil</h1>
                <p>
                    Perbarui data akun Anda. Notifikasi WhatsApp akan otomatis dikirimkan setelah data tersimpan.
                </p>
            </div>

            <?php if ($error === "empty"): ?>
                <div class="alert alert-danger">⚠️ Nama, email, nomor HP, dan password saat ini wajib diisi.</div>
            <?php elseif ($error === "email_invalid"): ?>
                <div class="alert alert-danger">⚠️ Format email tidak valid.</div>
            <?php elseif ($error === "email_exists"): ?>
                <div class="alert alert-danger">⚠️ Email sudah digunakan oleh akun lain.</div>
            <?php elseif ($error === "nohp_invalid"): ?>
                <div class="alert alert-danger">⚠️ Format nomor WhatsApp tidak valid (harus nomor Indonesia).</div>
            <?php elseif ($error === "nohp_exists"): ?>
                <div class="alert alert-danger">⚠️ Nomor WhatsApp sudah digunakan oleh akun lain.</div>
            <?php elseif ($error === "password_wrong"): ?>
                <div class="alert alert-danger">⚠️ Password saat ini tidak sesuai. Perubahan dibatalkan.</div>
            <?php elseif ($error === "password_short"): ?>
                <div class="alert alert-danger">⚠️ Password baru minimal 6 karakter.</div>
            <?php endif; ?>

            <form action="api/update-profile.php" method="POST">

                <div class="form-group">
                    <label for="nama">Nama Lengkap</label>
                    <input
                        type="text"
                        id="nama"
                        name="nama"
                        value="<?= htmlspecialchars($user["nama"]) ?>"
                        required
                        maxlength="100"
                    >
                </div>

                <div class="form-group">
                    <label for="email">Alamat Email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= htmlspecialchars($user["email"]) ?>"
                        required
                        maxlength="100"
                    >
                </div>

                <div class="form-group">
                    <label for="no_hp">Nomor WhatsApp</label>
                    <input
                        type="tel"
                        id="no_hp"
                        name="no_hp"
                        value="<?= htmlspecialchars($user["no_hp"]) ?>"
                        required
                        maxlength="20"
                    >
                    <small>Format: 08xxxxxxxxxx atau 628xxxxxxxxxx</small>
                </div>

                <div class="form-group">
                    <label for="password_baru">
                        Password Baru <span style="font-weight: normal; color: #94a3b8;">(Opsional)</span>
                    </label>
                    <input
                        type="password"
                        id="password_baru"
                        name="password_baru"
                        placeholder="Kosongkan jika tidak ingin mengubah password"
                        minlength="6"
                    >
                </div>

                <div class="form-group" style="background: #f8fafc; padding: 14px; border-radius: 12px; border: 1px solid #e2e8f0;">
                    <label for="password_lama" style="color: #4338ca;">
                        🔒 Konfirmasi Password Saat Ini <span style="color: #dc2626;">*</span>
                    </label>
                    <input
                        type="password"
                        id="password_lama"
                        name="password_lama"
                        placeholder="Wajib diisi untuk memverifikasi perubahan"
                        required
                    >
                    <small>Masukkan password Anda saat ini demi alasan keamanan.</small>
                </div>

                <button type="submit">
                    Simpan Perubahan
                </button>

                <a href="dashboard.php" class="btn-secondary">
                    ← Kembali ke Dashboard
                </a>

            </form>

            <div class="footer">
                🔒 Perubahan data diamankan dengan enkripsi
            </div>

        </div>

    </div>

</body>
</html>

