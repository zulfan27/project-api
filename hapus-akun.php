<?php

session_start();

require_once "config/database.php";

// Proteksi halaman: Wajib login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit;
}

// Ambil data user saat ini
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION["user_id"]]);
$user = $stmt->fetch();

if (!$user) {
    session_unset();
    session_destroy();
    header("Location: login.html");
    exit;
}

// Ambil status error jika ada
$error = $_GET["error"] ?? null;

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hapus Akun Siswa</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <div class="container">

        <div class="card">

            <div class="header">
                <div class="logo" style="background: #fee2e2; border-color: #fca5a5;">⚠️</div>
                <h1 style="color: #dc2626;">Hapus Akun</h1>
                <p>
                    Konfirmasi penghapusan akun siswa secara permanen dari sistem.
                </p>
            </div>

            <?php if ($error === "empty"): ?>
                <div class="alert alert-danger">⚠️ Password wajib diisi untuk konfirmasi penghapusan akun.</div>
            <?php elseif ($error === "checkbox"): ?>
                <div class="alert alert-danger">⚠️ Anda wajib mencentang persetujuan penghapusan akun.</div>
            <?php elseif ($error === "password_wrong"): ?>
                <div class="alert alert-danger">⚠️ Password yang Anda masukkan salah. Akun tidak dihapus.</div>
            <?php endif; ?>

            <div class="danger-box">
                <h3>⚠️ Perhatian Sangat Penting!</h3>
                Tindakan ini bersifat <strong>permanen dan tidak dapat dibatalkan</strong>. Semua data Anda akan dihapus dari basis data, dan notifikasi konfirmasi akan otomatis dikirimkan ke nomor WhatsApp Anda: <strong>+<?= htmlspecialchars($user["no_hp"]) ?></strong>.
            </div>

            <form action="api/hapus-akun.php" method="POST">

                <div class="form-group">
                    <label for="password" style="color: #b91c1c;">
                        Masukkan Password Anda untuk Konfirmasi
                    </label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Ketik password akun Anda saat ini"
                        required
                    >
                </div>

                <div class="form-group" style="margin-bottom: 24px;">
                    <label style="display: flex; align-items: flex-start; gap: 10px; cursor: pointer; font-weight: 500; font-size: 13px; color: #475569;">
                        <input
                            type="checkbox"
                            name="konfirmasi"
                            value="yes"
                            required
                            style="width: 18px; height: 18px; margin-top: 2px; accent-color: #dc2626;"
                        >
                        <span>Saya mengerti dan menyetujui bahwa seluruh data akun siswa saya akan dihapus secara permanen.</span>
                    </label>
                </div>

                <button type="submit" class="btn-danger">
                    🗑️ Ya, Hapus Akun Saya Sekarang
                </button>

                <a href="dashboard.php" class="btn-secondary">
                    ← Batal, Kembali ke Dashboard
                </a>

            </form>

            <div class="footer">
                🔒 Tindakan penghapusan diverifikasi dengan otentikasi ketat
            </div>

        </div>

    </div>

</body>
</html>

