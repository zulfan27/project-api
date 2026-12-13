<?php

require_once "../config/database.php";
require_once "../functions/fonnte.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    die("Akses tidak valid.");
}

// ======================================
// AMBIL DATA FORM
// ======================================

$nama = trim($_POST["nama"] ?? "");
$email = trim($_POST["email"] ?? "");
$no_hp = trim($_POST["no_hp"] ?? "");
$password = $_POST["password"] ?? "";

// ======================================
// VALIDASI
// ======================================

if ($nama === "") {
    die("Nama wajib diisi.");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die("Format email tidak valid.");
}

if ($no_hp === "") {
    die("Nomor WhatsApp wajib diisi.");
}

if (strlen($password) < 6) {
    die("Password minimal 6 karakter.");
}

// ======================================
// NORMALISASI NOMOR
// ======================================

$no_hp = formatNomor($no_hp);

// Validasi nomor Indonesia sederhana
if (!preg_match('/^62[0-9]{9,13}$/', $no_hp)) {
    die("Format nomor WhatsApp tidak valid.");
}

// ======================================
// CEK EMAIL
// ======================================

$stmt = $pdo->prepare(
    "SELECT id FROM users WHERE email = ?"
);

$stmt->execute([$email]);

if ($stmt->fetch()) {
    die("Email sudah terdaftar. Registrasi ditolak.");
}

// ======================================
// CEK NOMOR
// ======================================

$stmt = $pdo->prepare(
    "SELECT id FROM users WHERE no_hp = ?"
);

$stmt->execute([$no_hp]);

if ($stmt->fetch()) {
    die("Nomor WhatsApp sudah terdaftar. Registrasi ditolak.");
}

// ======================================
// HASH PASSWORD
// ======================================

$password_hash = password_hash(
    $password,
    PASSWORD_DEFAULT
);

// ======================================
// SIMPAN USER
// ======================================

$stmt = $pdo->prepare(
    "INSERT INTO users
    (nama, email, no_hp, password)
    VALUES (?, ?, ?, ?)"
);

$stmt->execute([
    $nama,
    $email,
    $no_hp,
    $password_hash
]);

$userId = $pdo->lastInsertId();

// ======================================
// BUAT PESAN WHATSAPP
// ======================================

$pesan = "🎉 REGISTRASI BERHASIL

Halo, $nama! 👋

Selamat, akun Anda telah berhasil dibuat.

📧 Email:
$email

📱 WhatsApp:
$no_hp

Terima kasih telah melakukan registrasi.";

// ======================================
// KIRIM WHATSAPP
// ======================================

$hasilWA = kirimWhatsApp($no_hp, $pesan);

// ======================================
// SIMPAN LOG WHATSAPP
// ======================================

$statusWA = $hasilWA['status'];

$responseWA = $hasilWA['response'];

$stmtLog = $pdo->prepare(
    "INSERT INTO log_whatsapp
    (user_id, no_tujuan, pesan, status, response)
    VALUES (?, ?, ?, ?, ?)"
);

$stmtLog->execute([
    $userId,
    $no_hp,
    $pesan,
    $statusWA,
    $responseWA
]);

// ======================================
// TAMPILKAN HASIL
// ======================================

?>

<!DOCTYPE html>
<html lang="id">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Registrasi Berhasil</title>

    <style>

       /* =========================================
   RESET
========================================= */

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

:root {
    --primary: #6366f1;
    --primary-dark: #4f46e5;
    --purple: #8b5cf6;
    --text: #18181b;
    --muted: #71717a;
    --light: #f8fafc;
    --border: #e4e4e7;
    --success: #16a34a;
    --danger: #dc2626;
}


/* =========================================
   BODY
========================================= */

body {
    min-height: 100vh;

    font-family:
        Inter,
        "Segoe UI",
        Arial,
        Helvetica,
        sans-serif;

    display: flex;
    justify-content: center;
    align-items: center;

    padding: 30px;

    position: relative;
    overflow: hidden;

    background:
        radial-gradient(
            circle at 10% 10%,
            rgba(139, 92, 246, .45),
            transparent 30%
        ),
        radial-gradient(
            circle at 90% 90%,
            rgba(99, 102, 241, .45),
            transparent 30%
        ),
        linear-gradient(
            135deg,
            #312e81,
            #4f46e5,
            #7c3aed
        );
}


/* =========================================
   BACKGROUND DECORATION
========================================= */

body::before {
    content: "";

    position: absolute;

    width: 350px;
    height: 350px;

    top: -180px;
    left: -120px;

    border-radius: 50%;

    background: rgba(255, 255, 255, .08);

    filter: blur(3px);
}


body::after {
    content: "";

    position: absolute;

    width: 420px;
    height: 420px;

    bottom: -240px;
    right: -150px;

    border-radius: 50%;

    background: rgba(255, 255, 255, .08);

    filter: blur(3px);
}


/* =========================================
   CARD
========================================= */

.card {
    width: 100%;
    max-width: 560px;

    position: relative;
    z-index: 2;

    padding: 42px;

    background: rgba(255, 255, 255, .96);

    border: 1px solid rgba(255, 255, 255, .8);

    border-radius: 28px;

    box-shadow:
        0 35px 80px rgba(0, 0, 0, .25),
        0 10px 30px rgba(0, 0, 0, .10);

    backdrop-filter: blur(20px);

    animation:
        cardShow .65s ease;
}


/* Top accent */

.card::before {
    content: "";

    position: absolute;

    top: 0;
    left: 0;

    width: 100%;
    height: 5px;

    border-radius: 28px 28px 0 0;

    background:
        linear-gradient(
            90deg,
            #6366f1,
            #8b5cf6,
            #a855f7
        );
}


/* =========================================
   TITLE
========================================= */

h1 {
    display: flex;
    align-items: center;
    gap: 10px;

    color: var(--text);

    font-size: 30px;

    font-weight: 800;

    letter-spacing: -.8px;

    margin-bottom: 12px;
}


.card > p {
    color: var(--muted);

    font-size: 14px;

    line-height: 1.7;

    margin-bottom: 26px;
}


/* =========================================
   DATA BOX
========================================= */

.data {
    position: relative;

    margin-top: 24px;

    padding: 22px;

    background:
        linear-gradient(
            145deg,
            #f8fafc,
            #f1f5f9
        );

    border: 1px solid #e2e8f0;

    border-radius: 18px;

    overflow: hidden;
}


.data::before {
    content: "";

    position: absolute;

    width: 100px;
    height: 100px;

    right: -35px;
    top: -35px;

    border-radius: 50%;

    background: rgba(99, 102, 241, .08);
}


.data p {
    position: relative;

    display: flex;
    justify-content: space-between;
    align-items: center;

    gap: 20px;

    padding: 13px 0;

    color: #52525b;

    font-size: 14px;

    border-bottom: 1px solid #e5e7eb;
}


.data p:last-child {
    border-bottom: none;

    padding-bottom: 0;
}


.data p:first-child {
    padding-top: 0;
}


.data strong {
    color: #27272a;

    font-weight: 700;
}


/* =========================================
   STATUS
========================================= */

.success,
.failed {
    display: inline-flex;

    align-items: center;

    padding: 7px 12px;

    border-radius: 999px;

    font-size: 12px;

    font-weight: 700;
}


.success {
    color: #15803d;

    background: #dcfce7;

    border: 1px solid #bbf7d0;
}


.success::before {
    content: "✓";

    display: flex;

    justify-content: center;
    align-items: center;

    width: 17px;
    height: 17px;

    margin-right: 6px;

    border-radius: 50%;

    background: #22c55e;

    color: white;

    font-size: 10px;
}


.failed {
    color: #b91c1c;

    background: #fee2e2;

    border: 1px solid #fecaca;
}


.failed::before {
    content: "×";

    display: flex;

    justify-content: center;
    align-items: center;

    width: 17px;
    height: 17px;

    margin-right: 6px;

    border-radius: 50%;

    background: #ef4444;

    color: white;

    font-size: 12px;
}


/* =========================================
   BUTTON
========================================= */

a {
    display: flex;

    justify-content: center;
    align-items: center;

    width: 100%;

    margin-top: 25px;

    padding: 14px 20px;

    border-radius: 13px;

    text-decoration: none;

    color: white;

    background:
        linear-gradient(
            135deg,
            var(--primary),
            var(--purple)
        );

    font-size: 14px;

    font-weight: 700;

    box-shadow:
        0 10px 25px rgba(99, 102, 241, .28);

    transition:
        transform .25s ease,
        box-shadow .25s ease;
}


a::before {
    content: "←";

    margin-right: 9px;

    font-size: 17px;
}


a:hover {
    transform: translateY(-3px);

    box-shadow:
        0 15px 32px rgba(99, 102, 241, .38);
}


a:active {
    transform: translateY(0);
}


/* =========================================
   ANIMATION
========================================= */

@keyframes cardShow {

    from {
        opacity: 0;

        transform:
            translateY(25px)
            scale(.96);
    }

    to {
        opacity: 1;

        transform:
            translateY(0)
            scale(1);
    }
}


/* =========================================
   RESPONSIVE
========================================= */

@media (max-width: 600px) {

    body {
        padding: 18px;
    }

    .card {
        padding: 32px 22px;

        border-radius: 22px;
    }

    h1 {
        font-size: 25px;
    }

    .card > p {
        font-size: 13px;
    }

    .data {
        padding: 18px;
    }

    .data p {
        flex-direction: column;

        align-items: flex-start;

        gap: 7px;
    }

    .success,
    .failed {
        align-self: flex-start;
    }
}


@media (max-width: 380px) {

    .card {
        padding: 28px 18px;
    }

    h1 {
        font-size: 23px;
    }
}

    </style>

</head>

<body>

<div class="card">

    <h1>🎉 Registrasi Berhasil</h1>

    <p>
        Akun kamu berhasil disimpan ke database.
    </p>

    <div class="data">

        <p>
            <strong>Nama:</strong>
            <?= htmlspecialchars($nama) ?>
        </p>

        <p>
            <strong>Email:</strong>
            <?= htmlspecialchars($email) ?>
        </p>

       <p>
    <strong>Status WhatsApp:</strong>

    <?php 
    // Sesuaikan pengecekan berdasarkan apakah status bernilai true / 'success' / 200
    // Tergantung dari isi function fonnte.php Anda
    $isSuccess = isset($hasilWA['status']) && ($hasilWA['status'] === true || $hasilWA['status'] == 'success');
    if ($isSuccess): 
    ?>

        <span class="success">
            Berhasil dikirim
        </span>

    <?php else: ?>

        <span class="failed">
            Gagal dikirim 
            <?php if(isset($hasilWA['response'])) echo '<br><small>('.htmlspecialchars($hasilWA['response']).')</small>'; ?>
        </span>

    <?php endif; ?>

</p>

    </div>

    <a href="../login.html" style="margin-top: 25px;">
        Lanjut ke Halaman Login →
    </a>

    <a href="../index.html" style="margin-top: 10px; background: #f1f5f9; color: #475569; box-shadow: none; border: 1px solid #cbd5e1;">
        Kembali ke Registrasi
    </a>

</div>

</body>
</html>