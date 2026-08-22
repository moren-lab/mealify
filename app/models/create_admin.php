<?php
// app/models/create_admin.php

require_once __DIR__ . "/../config/Database.php"; 
require_once __DIR__ . "/User.php";

$db = (new Database())->connect();

// DATA ADMIN
$adminName = "Admin Mealify";
$adminEmail = "mymealifyhealthyfood@gmail.com";
$adminPassword = "Healthy food"; // kamu boleh ganti ini

$user = new User($db);

// Cek apakah admin sudah ada
$existing = $user->getByEmail($adminEmail);
if ($existing) {
    echo "Admin sudah ada:<br>";
    echo "Email: $adminEmail<br>";
    echo "Password: (password yang kamu gunakan waktu membuat admin)";
    exit;
}

// Buat admin baru
$hash = password_hash($adminPassword, PASSWORD_DEFAULT);

$sql = "INSERT INTO users (name, email, password, role, is_verified, created_at)
        VALUES (?, ?, ?, 'admin', 1, NOW())";

$stmt = $db->prepare($sql);
$stmt->bind_param("sss", $adminName, $adminEmail, $hash);

if ($stmt->execute()) {
    echo "Admin berhasil dibuat!<br>";
    echo "Email: $adminEmail<br>";
    echo "Password: $adminPassword<br><br>";
    echo "<b>Segera hapus file create_admin.php demi keamanan!</b>";
} else {
    echo "Gagal membuat admin: " . $stmt->error;
}
