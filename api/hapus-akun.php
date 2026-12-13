<?php

session_start();

require_once "../config/database.php";
require_once "../functions/fonnte.php";

// Proteksi sesi
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.html");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../hapus-akun.php");
    exit;
}

$userId = $_SESSION["user_id"];

// Ambil data user
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    session_unset();
    session_destroy();
    header("Location: ../login.html");
    exit;
}

// Ambil data input form
$password = $_POST["password"] ?? "";
$konfirmasi = $_POST["konfirmasi"] ?? "";

if ($password === "") {
    header("Location: ../hapus-akun.php?error=empty");
    exit;
}

if ($konfirmasi !== "yes") {
    header("Location: ../hapus-akun.php?error=checkbox");
    exit;
}

// Verifikasi password akun
if (!password_verify($password, $user["password"])) {
    header("Location: ../hapus-akun.php?error=password_wrong");
    exit;
}

// ======================================
// KIRIM NOTIFIKASI WHATSAPP VIA FONNTE
// (Sebelum data dihapus dari database)
// ======================================

date_default_timezone_set("Asia/Jakarta");
$waktu = date("d-m-Y H:i:s");

$pesan = "⚠️ PEMBERITAHUAN HAPUS AKUN

Halo, " . $user["nama"] . "! 👋

Akun Siswa Anda (" . $user["email"] . ") telah resmi DIHAPUS secara permanen dari sistem pada:
📅 " . $waktu . " WIB.

Seluruh data akses dan status siswa Anda telah dinonaktifkan.
Jika Anda tidak merasa melakukan penghapusan ini, segera hubungi admin.

Terima kasih telah menggunakan sistem kami.";

$hasilWA = kirimWhatsApp($user["no_hp"], $pesan);

// ======================================
// SIMPAN LOG WHATSAPP
// ======================================

$statusWA = $hasilWA["status"] ?? "unknown";
$responseWA = is_string($hasilWA["response"] ?? null) 
    ? $hasilWA["response"] 
    : json_encode($hasilWA["response"] ?? []);

$stmtLog = $pdo->prepare(
    "INSERT INTO log_whatsapp (user_id, no_tujuan, pesan, status, response)
     VALUES (?, ?, ?, ?, ?)"
);
$stmtLog->execute([
    $userId,
    $user["no_hp"],
    $pesan,
    $statusWA,
    $responseWA
]);

// ======================================
// HAPUS AKUN DARI TABEL USERS
// ======================================

$stmtDelete = $pdo->prepare("DELETE FROM users WHERE id = ?");
$stmtDelete->execute([$userId]);

// ======================================
// HANCURKAN SESI LOGIN
// ======================================

$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        "",
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}
session_destroy();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akun Berhasil Dihapus</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>

<div class="card">

    <h1 style="color: #dc2626;">🗑️ Akun Berhasil Dihapus</h1>

    <p>
        Akun siswa Anda telah dihapus secara permanen dari basis data sistem.
    </p>

    <div class="data" style="margin-top: 20px; padding: 20px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 16px;">
        <p style="display:flex; justify-content:space-between; margin-bottom: 10px;">
            <strong>Nama Siswa:</strong>
            <?= htmlspecialchars($user["nama"]) ?>
        </p>

        <p style="display:flex; justify-content:space-between; margin-bottom: 10px;">
            <strong>Email:</strong>
            <?= htmlspecialchars($user["email"]) ?>
        </p>

        <p style="display:flex; justify-content:space-between; margin-bottom: 0;">
            <strong>Notifikasi WA:</strong>
            <?php 
            $isSuccess = isset($hasilWA['status']) && ($hasilWA['status'] === true || $hasilWA['status'] == 'success');
            if ($isSuccess): 
            ?>
                <span style="color: #16a34a; font-weight: 700;">✓ Berhasil Terkirim ke +<?= htmlspecialchars($user["no_hp"]) ?></span>
            <?php else: ?>
                <span style="color: #dc2626; font-weight: 700;">× Gagal Terkirim</span>
            <?php endif; ?>
        </p>
    </div>

    <a href="../login.html?status=deleted" style="margin-top: 22px; display:block; text-align:center; padding: 14px; background: linear-gradient(135deg, #6366f1, #4f46e5); color:white; border-radius:12px; text-decoration:none; font-weight:700;">
        Ke Halaman Login
    </a>

    <a href="../index.html" class="btn-secondary" style="margin-top: 10px;">
        Daftar Akun Baru
    </a>

</div>

</body>
</html>

