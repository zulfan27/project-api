<?php

session_start();

require_once "../config/database.php";
require_once "../functions/fonnte.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../login.html");
    exit;
}

// ======================================
// AMBIL DATA FORM
// ======================================

$identifier = trim($_POST["identifier"] ?? "");
$password = $_POST["password"] ?? "";

if ($identifier === "" || $password === "") {
    header("Location: ../login.html?error=empty");
    exit;
}

// ======================================
// CARI USER (EMAIL ATAU NOMOR WHATSAPP)
// ======================================

$identifierNorm = formatNomor($identifier);

$stmt = $pdo->prepare(
    "SELECT * FROM users WHERE email = ? OR no_hp = ? OR no_hp = ? LIMIT 1"
);
$stmt->execute([$identifier, $identifier, $identifierNorm]);
$user = $stmt->fetch();

// ======================================
// VERIFIKASI KREDENSIAL
// ======================================

if (!$user || !password_verify($password, $user["password"])) {
    header("Location: ../login.html?error=invalid");
    exit;
}

// ======================================
// INISIALISASI SESI LOGIN
// ======================================

session_regenerate_id(true);

$_SESSION["user_id"] = $user["id"];
$_SESSION["nama"] = $user["nama"];
$_SESSION["email"] = $user["email"];
$_SESSION["no_hp"] = $user["no_hp"];

// ======================================
// KIRIM NOTIFIKASI WHATSAPP VIA FONNTE
// ======================================

date_default_timezone_set("Asia/Jakarta");
$waktu = date("d-m-Y H:i:s");

$pesan = "🔔 NOTIFIKASI LOGIN

Halo, " . $user["nama"] . "! 👋

Akun Anda baru saja berhasil login ke Sistem Siswa pada:
📅 " . $waktu . " WIB

Jika ini bukan Anda, segera hubungi admin atau amankan akun Anda.";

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
    $user["id"],
    $user["no_hp"],
    $pesan,
    $statusWA,
    $responseWA
]);

$_SESSION["flash_message"] = "Selamat datang kembali, " . htmlspecialchars($user["nama"]) . "!";
$_SESSION["flash_type"] = "success";

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="refresh" content="2;url=../dashboard.php">
    <title>Login Berhasil</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>

<div class="card">

    <h1>🎉 Login Berhasil</h1>

    <p>
        Otentikasi berhasil. Anda akan diarahkan ke Dashboard Siswa...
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
                <span style="color: #16a34a; font-weight: 700;">✓ Berhasil Terkirim</span>
            <?php else: ?>
                <span style="color: #dc2626; font-weight: 700;">× Gagal Terkirim</span>
            <?php endif; ?>
        </p>
    </div>

    <a href="../dashboard.php" style="margin-top: 22px; display:block; text-align:center; padding: 14px; background: linear-gradient(135deg, #6366f1, #4f46e5); color:white; border-radius:12px; text-decoration:none; font-weight:700;">
        Buka Dashboard Sekarang →
    </a>

</div>

</body>
</html>

