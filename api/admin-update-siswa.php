<?php

session_start();

// Proteksi - hanya admin
if (!isset($_SESSION["admin_logged_in"]) || $_SESSION["admin_logged_in"] !== true) {
    echo json_encode(["success" => false, "message" => "Akses ditolak. Silakan login sebagai admin."]);
    exit;
}

require_once "../config/database.php";

header("Content-Type: application/json");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["success" => false, "message" => "Method tidak diizinkan."]);
    exit;
}

// Validasi input
$user_id = intval($_POST["user_id"] ?? 0);
$nama = trim($_POST["nama"] ?? "");
$email = trim($_POST["email"] ?? "");
$no_hp = trim($_POST["no_hp"] ?? "");

if ($user_id <= 0 || empty($nama) || empty($email) || empty($no_hp)) {
    echo json_encode(["success" => false, "message" => "Data tidak lengkap."]);
    exit;
}

// Validasi email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(["success" => false, "message" => "Format email tidak valid."]);
    exit;
}

// Validasi nomor HP (hanya angka)
if (!preg_match("/^\d{10,15}$/", $no_hp)) {
    echo json_encode(["success" => false, "message" => "Nomor WhatsApp hanya boleh berisi angka (10-15 digit)."]);
    exit;
}

try {
    // Cek apakah user dengan ID ini ada dan bukan admin
    $stmtCheck = $pdo->prepare("SELECT id, role FROM users WHERE id = ?");
    $stmtCheck->execute([$user_id]);
    $user = $stmtCheck->fetch();

    if (!$user || $user["role"] === "admin") {
        echo json_encode(["success" => false, "message" => "Siswa tidak ditemukan atau tidak valid."]);
        exit;
    }

    // Cek apakah email sudah digunakan oleh user lain
    $stmtCheckEmail = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $stmtCheckEmail->execute([$email, $user_id]);
    if ($stmtCheckEmail->rowCount() > 0) {
        echo json_encode(["success" => false, "message" => "Email sudah digunakan oleh siswa lain."]);
        exit;
    }

    // Update data siswa
    $stmtUpdate = $pdo->prepare(
        "UPDATE users SET nama = ?, email = ?, no_hp = ? WHERE id = ? AND role != 'admin'"
    );
    $stmtUpdate->execute([$nama, $email, $no_hp, $user_id]);

    if ($stmtUpdate->rowCount() > 0) {
        echo json_encode([
            "success" => true,
            "message" => "Data siswa berhasil diperbarui."
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Tidak ada perubahan data atau siswa tidak ditemukan."
        ]);
    }

} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "message" => "Terjadi kesalahan: " . $e->getMessage()
    ]);
}

?>
