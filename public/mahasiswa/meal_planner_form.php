<?php
require_once __DIR__ . '/../../app/controllers/MealPlannerController.php';

$controller = new MealPlannerController();
$data = $controller->form();

extract($data);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Buat Rencana Makan - Mealify</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/mealplanner.css">
</head>
<body>
<div class="main-wrapper">
    <header class="header">
        <div class="header-left">
            <img src="../assets/img/logo.jpg" class="logo">
            <h1 class="brand">MEALIFY</h1>
        </div>
        <div class="header-center">
            <div class="search-box search-box--disabled">
                <input type="text" disabled value="Meal Planner" />
            </div>
        </div>
        <div class="header-right">
            <a href="meal_planner.php" class="back-dashboard">← Kembali</a>
        </div>
    </header>

    <div class="mp-page">
        <main class="mp-main mp-main--form">
            <h1 class="mp-title-center">
                <?= $isEdit ? 'EDIT RENCANA MAKAN' : 'BUAT RENCANA MAKAN' ?>
            </h1>

            <?php if (!empty($success)): ?>
                <div class="mp-alert mp-alert--success">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="mp-alert mp-alert--error">
                    <?php foreach ($errors as $err): ?>
                        <p><?= htmlspecialchars($err) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="" class="mp-form">
                <?php if ($isEdit): ?>
                    <input type="hidden" name="id" value="<?= (int)$id ?>">
                <?php endif; ?>

                <div class="mp-field">
                    <label>Nama makanan</label>
                    <input type="text" name="food_name"
                           value="<?= htmlspecialchars($food_name) ?>" required>
                </div>

                <div class="mp-field">
                    <label>Jam makan</label>
                    <input type="time" name="meal_time"
                           value="<?= htmlspecialchars($time_only) ?>" required>
                </div>

                <div class="mp-field">
                    <label>Jenis waktu makanan</label>
                    <select name="meal_type" required>
                        <option value="">-- Pilih --</option>
                        <option value="sarapan" <?= $meal_type === 'sarapan' ? 'selected' : '' ?>>Sarapan</option>
                        <option value="makan siang" <?= $meal_type === 'makan siang' ? 'selected' : '' ?>>Makan siang</option>
                        <option value="makan malam" <?= $meal_type === 'makan malam' ? 'selected' : '' ?>>Makan malam</option>
                        <option value="snack" <?= $meal_type === 'snack' ? 'selected' : '' ?>>Snack</option>
                    </select>
                </div>

                <div class="mp-field">
                    <label>Catatan</label>
                    <textarea name="notes" rows="4"><?= htmlspecialchars($notes) ?></textarea>
                </div>

                <div class="mp-actions-center">
                    <button type="submit" class="mp-btn-save">
                        Simpan
                    </button>
                </div>
            </form>
        </main>

        <div class="mp-wave"></div>
    </div>

    <footer class="footer">
        © 2025 Mealify — Hidup Sehat Dimulai Dari Makanan
    </footer>
</div>
</body>
</html>
