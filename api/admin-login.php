<?php

session_start();

require_once "../config/database.php";
require_once "../config/admin_setup.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin-login.php");
    exit;
}

$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";

if ($email === "" || $password === "") {
    header("Location: ../admin-login.php?error=empty");
    exit;
}

// Cari user berdasarkan email
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
$stmt->execute([$email]);
$user = $stmt->fetch();

// Verifikasi password dan role admin
if (!$user || !password_verify($password, $user["password"]) || ($user["role"] ?? "") !== "admin") {
    header("Location: ../admin-login.php?error=invalid");
    exit;
}

// Inisialisasi sesi admin
session_regenerate_id(true);

$_SESSION["admin_id"] = $user["id"];
$_SESSION["admin_nama"] = $user["nama"];
$_SESSION["admin_email"] = $user["email"];
$_SESSION["admin_logged_in"] = true;

header("Location: ../admin-dashboard.php");
exit;

