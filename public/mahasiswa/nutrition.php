<?php
// public/mahasiswa/nutrition.php

require_once __DIR__ . '/../../app/controllers/NutritionController.php';

$controller = new NutritionController();
$data = $controller->handle();

// sekarang variabel: $errors, $result, $ingredientsText, $summary, $hasResult
extract($data);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Analisis Nutrisi - Mealify</title>

    <!-- CSS global project -->
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <!-- CSS khusus analisis nutrisi -->
    <link rel="stylesheet" href="../assets/css/nutrition.css">
</head>
<body>

<div class="main-wrapper">

    <!-- HEADER sama seperti dashboard -->
    <header class="header">
        <div class="header-left">
            <img src="../assets/img/logo.jpg" class="logo">
            <h1 class="brand">MEALIFY</h1>
        </div>

        <div class="header-center">
            <div class="search-box search-box--disabled">
                <input type="text" disabled value="Analisis Nutrisi" />
            </div>
        </div>

        <div class="header-right">
            <a href="index.php" class="back-dashboard">← Kembali</a>
        </div>
    </header>

    <!-- KONTEN UTAMA ANALISIS NUTRISI -->
    <div class="nutri-page <?= $hasResult ? 'nutri-page--has-result' : '' ?>">

        <main class="nutri-main">
            <h1 class="nutri-title">HITUNG NUTRSISI</h1>
            <p class="nutri-subtitle">
            Masukkan daftar bahan yang akan dimasak, seperti
            <span class="nutri-example">"1 cup rice, 10 oz chickpeas"</span>, dll.
            Masukkan setiap bahan pada baris baru.
            </p>
            <?php if (!empty($errors)): ?>
                <div class="nutri-errors">
                    <?php foreach ($errors as $err): ?>
                        <p><?= htmlspecialchars($err) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="" class="nutri-form">
                <div class="nutri-layout">
                    <!-- KIRI: textarea + tombol -->
                    <section class="nutri-left">
                        <div class="nutri-textarea-wrapper">
                            <textarea
                                name="ingredients"
                                class="nutri-textarea"
                                placeholder="1 cup rice&#10;10 oz chickpeas&#10;1 tbsp olive oil"
                            ><?= htmlspecialchars($ingredientsText ?? '') ?></textarea>
                        </div>

                        <div class="nutri-actions">
                            <button type="submit" class="nutri-btn nutri-btn--primary">
                                Hitung
                            </button>

                            <?php if ($hasResult): ?>
                                <button type="button"
                                        id="btn-new-recipe"
                                        class="nutri-btn nutri-btn--secondary">
                                    Resep baru
                                </button>
                            <?php endif; ?>
                        </div>
                    </section>

                    <!-- KANAN: box Informasi Nilai Gizi sederhana -->
                    <?php if ($hasResult): ?>
                        <aside class="nutri-right">
                            <h2 class="nutri-info-title">Informasi Nilai Gizi</h2>

                            <div class="nutri-info-item">
                                <span class="label">Kalori total</span>
                                <span class="value"><?= round($summary['calories']) ?> kcal</span>
                            </div>

                            <div class="nutri-info-item">
                                <span class="label">Berat total</span>
                                <span class="value"><?= round($summary['totalWeight'], 1) ?> g</span>
                            </div>

                            <div class="nutri-info-divider"></div>

                            <h3 class="nutri-info-subtitle">Makro utama</h3>
                            <ul class="nutri-macro-list">
                                <li>
                                    <span>Protein</span>
                                    <span><?= round($summary['protein'], 1) ?> g</span>
                                </li>
                                <li>
                                    <span>Lemak</span>
                                    <span><?= round($summary['fat'], 1) ?> g</span>
                                </li>
                                <li>
                                    <span>Karbohidrat</span>
                                    <span><?= round($summary['carbs'], 1) ?> g</span>
                                </li>
                            </ul>
                        </aside>
                    <?php endif; ?>
                </div>

                <!-- TABEL BAWAH (hasil per-bahan) -->
                <?php if ($hasResult && !empty($result['ingredients'])): ?>
                    <section class="nutri-table-wrap" id="nutri-table-wrap">
                        <table class="nutri-table">
                            <thead>
                            <tr>
                                <th>qty</th>
                                <th>Unit</th>
                                <th>Makanan</th>
                                <th>Kalori</th>
                                <th>Berat (g)</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($result['ingredients'] as $ing):
                                $parsed = $ing['parsed'][0] ?? null;
                                if (!$parsed) continue;

                                $calPerIng = '-';
                                if (isset($parsed['nutrients']['ENERC_KCAL']['quantity'])) {
                                    $calPerIng = round($parsed['nutrients']['ENERC_KCAL']['quantity']);
                                }
                                ?>
                                <tr>
                                    <td><?= htmlspecialchars($parsed['quantity'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($parsed['measure'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($parsed['food'] ?? '-') ?></td>
                                    <td><?= $calPerIng ?></td>
                                    <td><?= round($parsed['weight'] ?? 0, 1) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </section>
                <?php endif; ?>
            </form>
        </main>

        <div class="nutri-wave"></div>
    </div>

    <!-- FOOTER -->
    <footer class="footer">
        © 2025 Mealify — Hidup Sehat Dimulai Dari Makanan
    </footer>
</div>

<script src="../assets/js/nutrition.js"></script>
</body>
</html>
