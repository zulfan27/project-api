<?php

session_start();

// Proteksi sesi admin
if (!isset($_SESSION["admin_logged_in"]) || $_SESSION["admin_logged_in"] !== true) {
    $response = ["success" => false, "message" => "Akses ditolak. Silakan login sebagai admin."];
    echo json_encode($response);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    $response = ["success" => false, "message" => "Method tidak diizinkan."];
    echo json_encode($response);
    exit;
}

require_once "../config/database.php";
require_once "../functions/fonnte.php";

header("Content-Type: application/json");

$userId = intval($_POST["user_id"] ?? 0);

if ($userId <= 0) {
    echo json_encode(["success" => false, "message" => "ID Siswa tidak valid."]);
    exit;
}

// Cegah admin menghapus akunnya sendiri
if ($userId === intval($_SESSION["admin_id"])) {
    echo json_encode(["success" => false, "message" => "Anda tidak dapat menghapus akun administrator Anda sendiri!"]);
    exit;
}

// Ambil data siswa
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$student = $stmt->fetch();

if (!$student) {
    echo json_encode(["success" => false, "message" => "Data siswa tidak ditemukan."]);
    exit;
}

// Kirim notifikasi WA ke siswa bahwa akunnya dinonaktifkan oleh admin
date_default_timezone_set("Asia/Jakarta");
$waktu = date("d-m-Y H:i:s");

$pesan = "⚠️ PEMBERITAHUAN DARI ADMINISTRATOR

Halo, " . $student["nama"] . "! 👋

Akun Siswa Anda (" . $student["email"] . ") telah dinonaktifkan / dihapus oleh Administrator pada:
📅 " . $waktu . " WIB.

Jika Anda merasa ada kekeliruan, silakan hubungi bagian administrasi sekolah.

Terima kasih.";

$hasilWA = kirimWhatsApp($student["no_hp"], $pesan);
$statusWA = $hasilWA["status"] ?? "unknown";
$responseWA = is_string($hasilWA["response"] ?? null) 
    ? $hasilWA["response"] 
    : json_encode($hasilWA["response"] ?? []);

// Simpan riwayat log notifikasi WA
$stmtLog = $pdo->prepare(
    "INSERT INTO log_whatsapp (user_id, no_tujuan, pesan, status, response)
     VALUES (?, ?, ?, ?, ?)"
);
$stmtLog->execute([
    $userId,
    $student["no_hp"],
    $pesan,
    $statusWA,
    $responseWA
]);

// Hapus user dari basis data
$stmtDelete = $pdo->prepare("DELETE FROM users WHERE id = ?");
$stmtDelete->execute([$userId]);

echo json_encode([
    "success" => true,
    "message" => "Akun siswa berhasil dihapus dan notifikasi WA telah terkirim."
]);
exit;

