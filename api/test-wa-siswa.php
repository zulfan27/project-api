<?php

session_start();

// Proteksi sesi siswa
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.html");
    exit;
}

require_once "../config/database.php";
require_once "../functions/fonnte.php";

$userId = $_SESSION["user_id"];

// Ambil data siswa
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    session_unset();
    session_destroy();
    header("Location: ../login.html");
    exit;
}

date_default_timezone_set("Asia/Jakarta");
$waktu = date("d-m-Y H:i:s");

$pesan = "🧪 UJI KONEKSI WHATSAPP

Halo, " . $user["nama"] . "! 👋

Ini adalah pesan uji coba koneksi gateway WhatsApp Fonnte untuk akun Siswa Anda.
📱 Nomor: +" . $user["no_hp"] . "
📅 Waktu: " . $waktu . " WIB

Status: ✅ AKTIF & BERHASIL TERHUBUNG";

$hasilWA = kirimWhatsApp($user["no_hp"], $pesan);

$statusWA = $hasilWA["status"] ?? "unknown";
$responseWA = is_string($hasilWA["response"] ?? null) 
    ? $hasilWA["response"] 
    : json_encode($hasilWA["response"] ?? []);

// Simpan riwayat log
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

$isSuccess = isset($hasilWA['status']) && ($hasilWA['status'] === true || $hasilWA['status'] == 'success');

if ($isSuccess) {
    $_SESSION["flash_message"] = "Pesan uji coba WhatsApp berhasil dikirimkan ke nomor +" . $user["no_hp"] . "!";
    $_SESSION["flash_type"] = "success";
} else {
    $_SESSION["flash_message"] = "Gagal mengirim pesan uji coba WhatsApp. Periksa token Fonnte / kuota Anda.";
    $_SESSION["flash_type"] = "danger";
}

header("Location: ../dashboard.php");
exit;

