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
    header("Location: ../update-profile.php");
    exit;
}

$userId = $_SESSION["user_id"];

// Ambil data user saat ini
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    session_unset();
    session_destroy();
    header("Location: ../login.html");
    exit;
}

// ======================================
// AMBIL DATA FORM
// ======================================

$nama = trim($_POST["nama"] ?? "");
$email = trim($_POST["email"] ?? "");
$no_hp = trim($_POST["no_hp"] ?? "");
$password_baru = $_POST["password_baru"] ?? "";
$password_lama = $_POST["password_lama"] ?? "";

// ======================================
// VALIDASI DASAR
// ======================================

if ($nama === "" || $email === "" || $no_hp === "" || $password_lama === "") {
    header("Location: ../update-profile.php?error=empty");
    exit;
}

// Verifikasi password saat ini
if (!password_verify($password_lama, $user["password"])) {
    header("Location: ../update-profile.php?error=password_wrong");
    exit;
}

// Validasi format email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: ../update-profile.php?error=email_invalid");
    exit;
}

// Cek duplikasi email pada user lain
$stmtEmail = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
$stmtEmail->execute([$email, $userId]);
if ($stmtEmail->fetch()) {
    header("Location: ../update-profile.php?error=email_exists");
    exit;
}

// Normalisasi & validasi nomor WhatsApp
$no_hp = formatNomor($no_hp);
if (!preg_match('/^62[0-9]{9,13}$/', $no_hp)) {
    header("Location: ../update-profile.php?error=nohp_invalid");
    exit;
}

// Cek duplikasi nomor pada user lain
$stmtNoHp = $pdo->prepare("SELECT id FROM users WHERE no_hp = ? AND id != ?");
$stmtNoHp->execute([$no_hp, $userId]);
if ($stmtNoHp->fetch()) {
    header("Location: ../update-profile.php?error=nohp_exists");
    exit;
}

// Cek perubahan password
$finalPassword = $user["password"];
$passwordChanged = false;

if ($password_baru !== "") {
    if (strlen($password_baru) < 6) {
        header("Location: ../update-profile.php?error=password_short");
        exit;
    }
    $finalPassword = password_hash($password_baru, PASSWORD_DEFAULT);
    $passwordChanged = true;
}

// ======================================
// UPDATE DATABASE
// ======================================

$stmtUpdate = $pdo->prepare(
    "UPDATE users SET nama = ?, email = ?, no_hp = ?, password = ? WHERE id = ?"
);
$stmtUpdate->execute([$nama, $email, $no_hp, $finalPassword, $userId]);

// Perbarui data di sesi aktif
$_SESSION["nama"] = $nama;
$_SESSION["email"] = $email;
$_SESSION["no_hp"] = $no_hp;

// ======================================
// KIRIM NOTIFIKASI WHATSAPP VIA FONNTE
// ======================================

date_default_timezone_set("Asia/Jakarta");
$waktu = date("d-m-Y H:i:s");
$statusPwdText = $passwordChanged ? "Telah Diperbarui 🔑" : "Tidak Diubah";

$pesan = "✏️ PROFIL BERHASIL DIUPDATE

Halo, $nama! 👋

Data profil akun Siswa Anda berhasil diperbarui pada:
📅 $waktu WIB

Data Terbaru:
👤 Nama: $nama
📧 Email: $email
📱 WhatsApp: $no_hp
🔑 Password: $statusPwdText

Jika Anda tidak merasa melakukan perubahan ini, segera amankan akun Anda.";

$hasilWA = kirimWhatsApp($no_hp, $pesan);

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
    $no_hp,
    $pesan,
    $statusWA,
    $responseWA
]);

$_SESSION["flash_message"] = "Profil berhasil diperbarui dan notifikasi telah dikirim ke WhatsApp Anda.";
$_SESSION["flash_type"] = "success";

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="refresh" content="2;url=../dashboard.php">
    <title>Profil Diperbarui</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>

<div class="card">

    <h1>✏️ Profil Diperbarui</h1>

    <p>
        Data akun Anda telah berhasil disimpan ke database.
    </p>

    <div class="data" style="margin-top: 20px; padding: 20px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 16px;">
        <p style="display:flex; justify-content:space-between; margin-bottom: 10px;">
            <strong>Nama Siswa:</strong>
            <?= htmlspecialchars($nama) ?>
        </p>

        <p style="display:flex; justify-content:space-between; margin-bottom: 10px;">
            <strong>Email:</strong>
            <?= htmlspecialchars($email) ?>
        </p>

        <p style="display:flex; justify-content:space-between; margin-bottom: 10px;">
            <strong>WhatsApp:</strong>
            +<?= htmlspecialchars($no_hp) ?>
        </p>

        <p style="display:flex; justify-content:space-between; margin-bottom: 0;">
            <strong>Notifikasi WA:</strong>
            <?php 
            $isSuccess = isset($hasilWA['status']) && ($hasilWA['status'] === true || $hasilWA['status'] == 'success');
            if ($isSuccess): 
            ?>
                <span style="color: #16a34a; font-weight: 700;">✓ Berhasil Terkirim</span>
            <?php else: ?>
                <span style="color: #dc2626; font-weight: 700;">× Gagal Terkirim</span>
            <?php endif; ?>
        </p>
    </div>

    <a href="../dashboard.php" style="margin-top: 22px; display:block; text-align:center; padding: 14px; background: linear-gradient(135deg, #6366f1, #4f46e5); color:white; border-radius:12px; text-decoration:none; font-weight:700;">
        Kembali ke Dashboard →
    </a>

</div>

</body>
</html>

