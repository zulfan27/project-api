<?php

/**
 * Helper otomatis untuk memastikan tabel users memiliki kolom role
 * dan akun Admin default telah tersedia.
 */

require_once __DIR__ . "/database.php";

try {
    // 1. Cek apakah kolom role sudah ada
    try {
        $pdo->query("SELECT role FROM users LIMIT 1");
    } catch (Exception $e) {
        $pdo->exec("ALTER TABLE users ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'siswa'");
    }

    // 2. Cek apakah akun Admin default sudah ada
    $adminEmail = "admin@sekolah.id";
    $stmtAdmin = $pdo->prepare("SELECT id, role FROM users WHERE email = ? LIMIT 1");
    $stmtAdmin->execute([$adminEmail]);
    $adminUser = $stmtAdmin->fetch();

    if (!$adminUser) {
        $adminPasswordHash = password_hash("admin123", PASSWORD_DEFAULT);
        $stmtInsert = $pdo->prepare(
            "INSERT INTO users (nama, email, no_hp, password, role)
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmtInsert->execute([
            "Administrator Utama",
            $adminEmail,
            "6281234567890",
            $adminPasswordHash,
            "admin"
        ]);
    } else if ($adminUser["role"] !== "admin") {
        // Jika akun ada tapi belum berstatus admin
        $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = ?")->execute([$adminUser["id"]]);
    }

} catch (Exception $e) {
    // Abaikan jika database terkunci atau operasi gagal sementara
}

