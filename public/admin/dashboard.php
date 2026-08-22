<?php
// public/admin/dashboard.php

require_once __DIR__ . '/../../app/helpers/Session.php';
require_once __DIR__ . '/../../app/helpers/env.php';
require_once __DIR__ . '/../../app/config/Database.php';
require_once __DIR__ . '/../../app/controllers/AdminDashboardController.php';

Session::start();
$user = Session::get('user');

// sesuaikan dengan struktur login kamu: public/auth/login.php
if (!$user || ($user['role'] ?? '') !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

Env::load();

$db   = new Database();
$conn = $db->connect();

$ctrl = new AdminDashboardController($conn);
$data = $ctrl->getOverview();

$nutri       = $data['chart_nutrition'];
$streakChart = $data['chart_streak'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Admin - Mealify</title>

    <!-- CSS admin -->
    <link rel="stylesheet" href="../assets/css/admin-dashboard.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>

<div class="admin-layout">

    <!-- SIDEBAR -->
    <aside class="admin-sidebar">
        <div class="sidebar-brand">
            <div class="sidebar-logo-wrap">
                <img src="../assets/img/logo.jpg" alt="Logo Mealify" class="sidebar-logo">
            </div>
            <div class="sidebar-title">
                <h1 class="sidebar-app-name">MEALIFY</h1>
                <span class="sidebar-role">Admin</span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <a href="dashboard.php" class="sidebar-link sidebar-link--active">
                <span class="icon">🏠</span>
                <span>Dashboard</span>
            </a>
            <a href="kelola_akun.php" class="sidebar-link">
                <span class="icon">👥</span>
                <span>Kelola akun</span>
            </a>
            <a href="kelola_notifikasi.php" class="sidebar-link">
                <span class="icon">🔔</span>
                <span>Kelola notifikasi</span>
            </a>
        </nav>
    </aside>

    <!-- KONTEN UTAMA -->
    <main class="admin-main">

        <!-- HEADER / TOP BAR -->
        <header class="admin-header">
            <h2 class="admin-header-title">Dashboard</h2>
            <div class="admin-header-right">
                <span class="admin-user-name"><?= htmlspecialchars($user['nama'] ?? 'Admin'); ?></span>
                <a href="../logout.php" class="btn-logout">Logout</a>
            </div>
        </header>

        <!-- KONTEN DASHBOARD -->
        <section class="admin-content">

            <!-- Kartu ringkasan di atas -->
            <div class="summary-cards">
                <div class="summary-card">
                    <h3>Total Mahasiswa</h3>
                    <p class="summary-value"><?= (int)$data['total_mahasiswa']; ?></p>
                </div>

                <div class="summary-card">
                    <h3>Hari dengan Streak Aktif (Total)</h3>
                    <p class="summary-value">
                        <?php
                        $totalHariAktif = array_sum($streakChart['active_users'] ?? []);
                        echo (int)$totalHariAktif;
                        ?>
                    </p>
                </div>
            </div>

            <!-- GRAFIK UTAMA -->
            <div class="chart-card">
                <h3 class="chart-title">Grafik Asupan Kalori & Nutrisi (Seluruh Mahasiswa)</h3>
                <canvas id="nutriChart"></canvas>
            </div>

            <!-- GRAFIK STREAK -->
            <div class="chart-card">
                <h3 class="chart-title">Jumlah Mahasiswa yang Menyelesaikan Streak per Hari</h3>
                <canvas id="streakChart"></canvas>
            </div>

        </section>

    </main>
</div>

<!-- ===== Kirim data dari PHP ke JavaScript (global) ===== -->
<script>
    window.nutriLabels  = <?= json_encode($nutri['labels']); ?>;
    window.kaloriData   = <?= json_encode($nutri['kalori']); ?>;
    window.proteinData  = <?= json_encode($nutri['protein']); ?>;
    window.carbsData    = <?= json_encode($nutri['carbs']); ?>;
    window.fatData      = <?= json_encode($nutri['fat']); ?>;

    window.streakLabels = <?= json_encode($streakChart['labels']); ?>;
    window.streakValues = <?= json_encode($streakChart['active_users']); ?>;
</script>

<!-- ===== Library Chart.js + file chart.js kamu ===== -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="../assets/js/chart.js"></script>

</body>
</html>
