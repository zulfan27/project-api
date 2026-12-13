<?php

session_start();

// Proteksi sesi admin
if (!isset($_SESSION["admin_logged_in"]) || $_SESSION["admin_logged_in"] !== true) {
    header("Location: ../admin-login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin-dashboard.php");
    exit;
}

require_once "../config/database.php";
require_once "../functions/fonnte.php";

$target = trim($_POST["target"] ?? "");
$pesan = trim($_POST["pesan"] ?? "");
$userId = !empty($_POST["user_id"]) ? intval($_POST["user_id"]) : null;

if ($target === "" || $pesan === "") {
    $_SESSION["admin_flash"] = "Nomor WhatsApp dan isi pesan wajib diisi!";
    $_SESSION["admin_flash_type"] = "danger";
    header("Location: ../admin-dashboard.php");
    exit;
}

// Normalisasi nomor WhatsApp
$targetNorm = formatNomor($target);

// Kirim via API Fonnte
$hasilWA = kirimWhatsApp($targetNorm, $pesan);

$statusWA = $hasilWA["status"] ?? "unknown";
$responseWA = is_string($hasilWA["response"] ?? null) 
    ? $hasilWA["response"] 
    : json_encode($hasilWA["response"] ?? []);

// Catat riwayat log
$stmtLog = $pdo->prepare(
    "INSERT INTO log_whatsapp (user_id, no_tujuan, pesan, status, response)
     VALUES (?, ?, ?, ?, ?)"
);
$stmtLog->execute([
    $userId,
    $targetNorm,
    $pesan,
    $statusWA,
    $responseWA
]);

$isSuccess = isset($hasilWA['status']) && ($hasilWA['status'] === true || $hasilWA['status'] == 'success');

if ($isSuccess) {
    $_SESSION["admin_flash"] = "✅ Pesan WhatsApp berhasil dikirimkan ke +" . $targetNorm . "!";
    $_SESSION["admin_flash_type"] = "success";
} else {
    $_SESSION["admin_flash"] = "❌ Gagal mengirim pesan ke +" . $targetNorm . ". Respon Fonnte: " . htmlspecialchars(is_string($responseWA) ? $responseWA : 'Error');
    $_SESSION["admin_flash_type"] = "danger";
}

header("Location: ../admin-dashboard.php");
exit;

