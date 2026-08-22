<?php
// public/mahasiswa/account.php
require_once __DIR__ . '/../../app/controllers/AccountController.php';

$controller = new AccountController();
$data = $controller->handle();

$userRow = $data['userRow'] ?? null;
$errors  = $data['errors'] ?? [];
$success = $data['success'] ?? null;

// data user
// data user
$name        = $userRow['name']              ?? '';
$email       = $userRow['email']             ?? '';
$weight_kg   = $userRow['weight_kg']         ?? '';
$goal_diet   = (int)($userRow['goal_diet']   ?? 0);
$goal_bulk   = (int)($userRow['goal_bulking'] ?? 0);
$avatarFile  = $userRow['avatar']            ?? null; // hasil upload
$googleAvatar = $userRow['google_avatar_url'] ?? null; // dari Google

// path avatar untuk <img>
// PRIORITAS:
// 1. avatar upload sendiri
// 2. avatar dari Google
// 3. default avatar
$avatarUrl = '../assets/img/default-avatar.png';

if ($avatarFile) {
    $avatarUrl = '../uploads/avatars/' . htmlspecialchars($avatarFile);
} elseif ($googleAvatar) {
    $avatarUrl = htmlspecialchars($googleAvatar);
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Informasi Akun - Mealify</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/account.css">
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
            <!-- kosong / bisa tambah judul -->
        </div>
        <div class="header-right">
            <a href="index.php" class="account-home-icon" title="Kembali ke dashboard">🏠</a>
        </div>
    </header>

    <div class="account-page">
        <main class="account-card">

            <!-- ALERT -->
            <?php if (!empty($success)): ?>
                <div class="acc-alert acc-alert--success">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="acc-alert acc-alert--error">
                    <?php foreach ($errors as $err): ?>
                        <p><?= htmlspecialchars($err) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- AVATAR -->
            <section class="account-avatar-section">
                <form id="avatarForm" method="post" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="upload-avatar">
                    <div class="account-avatar-wrapper">
                        <img src="<?= $avatarUrl ?>" alt="Avatar" class="account-avatar-img">
                        <button type="button" id="avatar-upload-trigger" >
                            <span class="account-avatar-edit-icon">✎</span>
                        </button>
                        
                        <input type="file" name="avatar" id="avatarInput" accept="image/*" hidden>
                    </div>
                </form>
            </section>

            <hr class="account-divider">

            <!-- FORM PROFIL -->
            <form method="post" action="" class="account-form">
                <input type="hidden" name="action" value="update-profile">

                <div class="account-field-row">
                    <div class="account-field-label">Name</div>
                    <div class="account-field-value">
                        <input type="text" name="name" value="<?= htmlspecialchars($name) ?>">
                        <span class="field-edit-icon">✎</span>
                    </div>
                </div>

                <div class="account-field-row">
                    <div class="account-field-label">Berat badan</div>
                    <div class="account-field-value">
                        <input type="number" name="weight_kg"
                               value="<?= htmlspecialchars($weight_kg) ?>"
                               placeholder="contoh: 70">
                        <span class="account-field-suffix">kg</span>
                        <span class="field-edit-icon">✎</span>
                    </div>
                </div>

                <div class="account-field-row">
                    <div class="account-field-label">Tujuan</div>
                    <div class="account-field-value account-goal-checkboxes">
                        <label>
                            <input type="checkbox" name="goal_diet" value="1" <?= $goal_diet ? 'checked' : '' ?>>
                            Diet
                        </label>
                        <label>
                            <input type="checkbox" name="goal_bulking" value="1" <?= $goal_bulk ? 'checked' : '' ?>>
                            Bulking
                        </label>
                    </div>
                </div>

                <div class="account-field-row">
                    <div class="account-field-label">Email</div>
                    <div class="account-field-value">
                        <input type="email" name="email" value="<?= htmlspecialchars($email) ?>">
                        <span class="field-edit-icon">✎</span>
                    </div>
                </div>

                <div class="account-save-row">
                    <button type="submit" class="account-save-btn">Simpan perubahan</button>
                </div>
            </form>

            <hr class="account-divider">

            <!-- HAPUS AKUN -->
            <section class="account-delete-section">
                <form id="delete-account-form" method="post" action="">
                    <input type="hidden" name="action" value="delete-account">
                    <button type="button" id="btn-delete-account" class="account-delete-btn">
                        <span class="delete-icon">🚫</span>
                        Hapus akun
                    </button>
                </form>
            </section>

        </main>

        <div class="account-wave"></div>
    </div>

    <footer class="footer">
        © 2025 Mealify — Hidup Sehat Dimulai Dari Makanan
    </footer>
</div>

<script src="../assets/js/account.js"></script>
</body>
</html>
