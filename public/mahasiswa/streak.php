<?php
// public/mahasiswa/streak.php

require_once __DIR__ . '/../../app/controllers/StreakController.php';

$controller = new StreakController();
$data = $controller->handle();

$errors      = $data['errors']      ?? [];
$success     = $data['success']     ?? null;
$todayLogs   = $data['todayLogs']   ?? [];
$streak      = (int)($data['streak'] ?? 0);
$year        = (int)($data['year'] ?? date('Y'));
$activeDates = $data['activeDates'] ?? [];

$currentYear = (int)date('Y');

function formatLogTime(?string $dt): string {
    if (!$dt) return '';
    $d = new DateTime($dt);
    return $d->format('H:i');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Streak Harian - Mealify</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/streak.css">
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
                <input type="text" disabled value="Streak Harian">
            </div>
        </div>
        <div class="header-right">
            <a href="index.php" class="back-dashboard">← Kembali</a>
        </div>
    </header>

    <div class="streak-page">
        <main class="streak-main">

            <!-- ALERT -->
            <?php if (!empty($success)): ?>
                <div class="st-alert st-alert--success">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="st-alert st-alert--error">
                    <?php foreach ($errors as $err): ?>
                        <p><?= htmlspecialchars($err) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- RINGKASAN STREAK -->
            <section class="streak-summary">
                <h1 class="streak-title">STREAK KAMU</h1>
                <p class="streak-count"><?= $streak ?> hari 🔥</p>
                <p class="streak-desc">
                    Streak bertambah 1 hari ketika kamu mengisi makanan
                    <strong>sarapan, makan siang, dan makan malam</strong>
                    pada hari yang sama, di jam makan yang sesuai.
                </p>
            </section>

            <!-- FORM INPUT 3 WAKTU MAKAN -->
            <section class="streak-meals">
                <div class="streak-meal-card">
                    <h2>Sarapan</h2>
                    <p class="streak-meal-info">Waktu: 05:00 – 10:59 WIB</p>

                    <?php $b = $todayLogs['breakfast'] ?? null; ?>
                    <?php if ($b): ?>
                        <div class="streak-meal-filled">
                            <p>Sudah diisi: <strong><?= htmlspecialchars($b['meal_name']) ?></strong></p>
                            <p>Jam: <?= formatLogTime($b['logged_at']) ?> WIB</p>
                        </div>
                    <?php else: ?>
                        <form method="post" action="" class="streak-meal-form">
                            <input type="hidden" name="meal_type" value="breakfast">
                            <input
                                type="text"
                                name="food_name"
                                placeholder="Contoh: Oatmeal + telur"
                                required
                            >
                            <button type="submit">Simpan sarapan</button>
                        </form>
                    <?php endif; ?>
                </div>

                <div class="streak-meal-card">
                    <h2>Makan siang</h2>
                    <p class="streak-meal-info">Waktu: 11:00 – 15:59 WIB</p>

                    <?php $l = $todayLogs['lunch'] ?? null; ?>
                    <?php if ($l): ?>
                        <div class="streak-meal-filled">
                            <p>Sudah diisi: <strong><?= htmlspecialchars($l['meal_name']) ?></strong></p>
                            <p>Jam: <?= formatLogTime($l['logged_at']) ?> WIB</p>
                        </div>
                    <?php else: ?>
                        <form method="post" action="" class="streak-meal-form">
                            <input type="hidden" name="meal_type" value="lunch">
                            <input
                                type="text"
                                name="food_name"
                                placeholder="Contoh: Nasi merah + ayam"
                                required
                            >
                            <button type="submit">Simpan makan siang</button>
                        </form>
                    <?php endif; ?>
                </div>

                <div class="streak-meal-card">
                    <h2>Makan malam</h2>
                    <p class="streak-meal-info">Waktu: 17:00 – 22:59 WIB</p>

                    <?php $d = $todayLogs['dinner'] ?? null; ?>
                    <?php if ($d): ?>
                        <div class="streak-meal-filled">
                            <p>Sudah diisi: <strong><?= htmlspecialchars($d['meal_name']) ?></strong></p>
                            <p>Jam: <?= formatLogTime($d['logged_at']) ?> WIB</p>
                        </div>
                    <?php else: ?>
                        <form method="post" action="" class="streak-meal-form">
                            <input type="hidden" name="meal_type" value="dinner">
                            <input
                                type="text"
                                name="food_name"
                                placeholder="Contoh: Salad + ikan"
                                required
                            >
                            <button type="submit">Simpan makan malam</button>
                        </form>
                    <?php endif; ?>
                </div>
            </section>

            <!-- KALENDER STREAK + NAVIGASI TAHUN -->
            <section class="streak-calendar-section">
                <div class="streak-calendar-header">
                    <h2 class="streak-calendar-title">Kalender aktivitas</h2>

                    <div class="streak-year-nav">
                        <a
                            href="streak.php?year=<?= $year - 1 ?>"
                            class="streak-year-btn"
                        >
                            ← <?= $year - 1 ?>
                        </a>

                        <span class="streak-year-label"><?= $year ?></span>

                        <?php if ($year < $currentYear): ?>
                            <a
                                href="streak.php?year=<?= $year + 1 ?>"
                                class="streak-year-btn"
                            >
                                <?= $year + 1 ?> →
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <div
                    id="streak-calendar"
                    data-year="<?= $year ?>"
                    data-active='<?= json_encode($activeDates) ?>'
                ></div>

                <div class="streak-legend">
                    <span class="legend-box legend-active"></span> Hari aktif
                    <span class="legend-box legend-empty"></span> Tidak aktif
                </div>
            </section>
        </main>

        <div class="streak-wave"></div>
    </div>

    <footer class="footer">
        © 2025 Mealify — Hidup Sehat Dimulai Dari Makanan
    </footer>
</div>

<script src="../assets/js/streak.js"></script>
</body>
</html>
