<?php
require_once __DIR__ . "/../../app/helpers/Session.php";
require_once __DIR__ . "/../../app/config/Database.php";
require_once __DIR__ . "/../../app/helpers/env.php";

Session::start();

$user = Session::get("user");
if (!$user) {
    header("Location: ../auth/login.php");
    exit;
}

Env::load();

/** @var mysqli $db */
$db = (new Database())->connect();

// ambil semua favorit user
$sql  = "SELECT * FROM favorites WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $user["id"]);
$stmt->execute();
$result    = $stmt->get_result();
$favorites = $result->fetch_all(MYSQLI_ASSOC);
$favCount  = count($favorites);

$stmt->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Favorit Saya - Mealify</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/favorites.css">

    <!-- CSS khusus modal konfirmasi hapus favorit -->
    <style>
        .fav-modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.45);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            backdrop-filter: blur(4px);
        }
        .fav-modal-overlay.show {
            display: flex;
        }
        .fav-modal {
            background: #ffffff;
            padding: 28px 36px;
            border-radius: 20px;
            max-width: 420px;
            width: 90%;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0,0,0,0.25);
            border: 3px solid #ef4444;
        }
        .fav-modal h2 {
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 10px;
            color: #1f2937;
        }
        .fav-modal p {
            font-size: 14px;
            color: #4b5563;
            margin-bottom: 24px;
        }
        .fav-modal-actions {
            display: flex;
            justify-content: center;
            gap: 14px;
        }
        .fav-modal-btn {
            padding: 10px 22px;
            border-radius: 999px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            font-size: 14px;
            transition: transform 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
        }
        .fav-modal-btn.danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: #ffffff;
            box-shadow: 0 6px 18px rgba(239,68,68,0.4);
        }
        .fav-modal-btn.danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 24px rgba(239,68,68,0.6);
        }
        .fav-modal-btn.secondary {
            background: #e5e7eb;
            color: #374151;
        }
        .fav-modal-btn.secondary:hover {
            background: #d1d5db;
            transform: translateY(-1px);
        }
    </style>
</head>
<body>

<div class="main-wrapper">

    <!-- HEADER -->
    <header class="header">
        <div class="header-left">
            <img src="../assets/img/logo.jpg" class="logo" alt="Mealify logo">
            <h1 class="brand">MEALIFY</h1>
        </div>

        <div class="header-center">
            <div class="search-box">
                <input type="text" placeholder="Favorit saya" disabled>
            </div>
        </div>

        <div class="header-right">
            <button class="menu-btn" id="openSidebar">☰</button>
        </div>
    </header>

    <!-- SIDEBAR -->
    <div class="sidebar" id="sidebar">
        <button class="close-btn" id="closeSidebar">✕</button>
        <h2>Akun</h2>
        <ul>
            <li><a href="index.php">Dashboard</a></li>
            <li><a href="#">Informasi Akun</a></li>
            <li><a href="#">Ubah Pengaturan</a></li>
            <li><a href="favorites.php">Favorit</a></li>
            <li><a href="../../app/controllers/AuthController.php?action=logout">Logout</a></li>
        </ul>
    </div>

    <!-- KONTEN FAVORIT -->
    <section class="favorites-wrapper">
        <div class="favorites-header">
            <div>
                <h2>Favorit Saya</h2>
                <p class="fav-count">
                    <span id="favCount"><?= $favCount ?></span> resep tersimpan
                </p>
            </div>
            <a href="index.php" class="fav-back-link">← Kembali ke Dashboard</a>
        </div>

        <?php if (empty($favorites)): ?>
            <div class="fav-empty">
                Belum ada resep favorit.<br>
                Tambahkan dulu dari halaman detail resep.
            </div>
        <?php else: ?>
            <section class="results">
                <div class="grid favorites-grid">
                    <?php foreach ($favorites as $fav): ?>
                        <div class="card"
                             data-uri="<?= htmlspecialchars($fav['recipe_uri'], ENT_QUOTES) ?>">
                            <?php if (!empty($fav["image"])): ?>
                                <img src="<?= htmlspecialchars($fav["image"]) ?>"
                                     alt="<?= htmlspecialchars($fav["label"]) ?>"
                                     class="card-img">
                            <?php endif; ?>

                            <div class="card-body">
                                <h3 class="card-title"><?= htmlspecialchars($fav["label"]) ?></h3>

                                <p class="card-cal">
                                    🔥 <?= $fav["calories"] !== null ? (int)$fav["calories"] . " calories" : "Calories N/A" ?>
                                </p>

                                <p class="card-src">
                                    📘 <?= htmlspecialchars($fav["source"] ?? "Unknown source") ?>
                                </p>

                                <div class="fav-card-actions">
                                    <?php if (!empty($fav["url"])): ?>
                                        <a href="<?= htmlspecialchars($fav["url"]) ?>"
                                           target="_blank"
                                           class="fav-view-link">
                                            Lihat resep asli
                                        </a>
                                    <?php else: ?>
                                        <span class="fav-no-url">Tidak ada URL</span>
                                    <?php endif; ?>

                                    <button type="button" class="fav-remove-btn">
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </section>

</div>

<!-- MODAL KONFIRMASI HAPUS FAVORIT -->
<div id="favDeleteModal" class="fav-modal-overlay">
    <div class="fav-modal">
        <h2>Apakah Anda yakin?</h2>
        <p>Apakah Anda ingin menghapus resep ini dari favorit?</p>

        <div class="fav-modal-actions">
            <button type="button" id="favModalConfirm" class="fav-modal-btn danger">Hapus</button>
            <button type="button" id="favModalCancel" class="fav-modal-btn secondary">Batal</button>
        </div>
    </div>
</div>

<footer class="footer">
    © 2025 Mealify — Hidup Sehat Dimulai Dari Makanan
</footer>

<script src="../assets/js/favorites.js"></script>

</body>
</html>
