<?php

session_start();

// Hapus variabel sesi admin
unset(
    $_SESSION["admin_id"],
    $_SESSION["admin_nama"],
    $_SESSION["admin_email"],
    $_SESSION["admin_logged_in"]
);

header("Location: admin-login.php?status=logout");
exit;
