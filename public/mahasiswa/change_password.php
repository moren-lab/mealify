<?php
// public/mahasiswa/change_password.php

require_once __DIR__ . '/../../app/controllers/ChangePasswordController.php';

$controller = new ChangePasswordController();
$data       = $controller->handle();

$errors  = $data['errors']  ?? [];
$success = $data['success'] ?? null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Ubah Password - Mealify</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/change_password.css">
</head>
<body>
<div class="main-wrapper">

    <!-- HEADER -->
    <header class="header">
        <div class="header-left">
            <img src="../assets/img/logo.jpg" class="logo">
            <h1 class="brand">MEALIFY</h1>
        </div>
        <div class="header-center">
            <div class="search-box search-box--disabled">
                <input type="text" disabled value="Ubah Password" />
            </div>
        </div>
        <div class="header-right">
            <a href="index.php" class="pw-back-home" title="Kembali ke dashboard">← Kembali</a>
        </div>
    </header>

    <div class="pw-page">
        <main class="pw-card">

            <h1 class="pw-title">UBAH PASSWORD</h1>
            <p class="pw-subtitle">
                Silakan masukkan password sekarang dan password baru yang ingin digunakan.
            </p>

            <!-- ALERT -->
            <?php if (!empty($success)): ?>
                <div class="pw-alert pw-alert--success">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="pw-alert pw-alert--error">
                    <?php foreach ($errors as $err): ?>
                        <p><?= htmlspecialchars($err) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="" class="pw-form">
                <div class="pw-field">
                    <label for="current_password">Password sekarang</label>
                    <input type="password" name="current_password" id="current_password" required>
                </div>

                <div class="pw-field">
                    <label for="new_password">Password baru</label>
                    <input type="password" name="new_password" id="new_password" required>
                </div>

                <div class="pw-field">
                    <label for="new_password_confirmation">Konfirmasi password baru</label>
                    <input type="password" name="new_password_confirmation" id="new_password_confirmation" required>
                </div>

                <div class="pw-actions">
                    <button type="submit" class="pw-btn-submit">
                        Perbarui password
                    </button>
                </div>

                <div class="pw-footer-links">
                    <!-- arahkan ke halaman lupa password yang sudah ada -->
                    <a href="../forgot-password.php" class="pw-forgot-link">
                        Lupa password?
                    </a>
                </div>
            </form>
        </main>

        <div class="pw-wave"></div>
    </div>

    <footer class="footer">
        © 2025 Mealify — Hidup Sehat Dimulai Dari Makanan
    </footer>
</div>
</body>
</html>
