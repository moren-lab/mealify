<?php
require_once __DIR__ . "/../../app/helpers/Session.php";
require_once __DIR__ . "/../../app/config/Database.php";
require_once __DIR__ . "/../../app/helpers/env.php";
require_once __DIR__ . "/../../app/classes/ApiClientEdamam.php";

Session::start();

$user = Session::get("user");
if (!$user) {
    header("Location: ../auth/login.php");
    exit;
}

Env::load();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Mealify</title>
    <script src="https://unpkg.com/feather-icons"></script>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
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
        <div class="search-box">
            <!-- tambahkan autocomplete off supaya browser tidak mengganggu Enter -->
            <input type="text" id="searchKeyword" placeholder="Cari makanan sehat..." autocomplete="off">
        </div>
        <button class="filter-btn" id="openFilter"><i data-feather="filter"></i></i></button>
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
        <li><a href="account.php">Informasi Akun</a></li>
        <li><a href="change_password.php">Ubah Password</a></li>
        <li><a href="favorites.php">Favorit</a></li>
        <li><a href="../../app/controllers/AuthController.php?action=logout">Logout</a></li>

    </ul>
</div>

<!-- FILTER PANEL -->
<div class="filter-panel" id="filterBox">
    <button class="filter-close" id="closeFilter">✕</button>

    <h2>Filter Resep</h2>

    <label>Kalori:</label>
    <div class="filter-row">
        <input type="number" id="calFrom" placeholder="From">
        <input type="number" id="calTo" placeholder="To">
    </div>

    <label>Diet:</label>
    <select id="diet">
        <option value="">-- Pilih Diet --</option>
        <option value="low-carb">Low-Carb</option>
        <option value="high-protein">High-Protein</option>
        <option value="vegetarian">Vegetarian</option>
    </select>

    <label>Alergi:</label>
    <select id="health">
        <option value="">-- Pilih Alergi --</option>
        <option value="peanut-free">Kacang</option>
        <option value="dairy-free">Susu</option>
        <option value="gluten-free">Gluten</option>
    </select>

    <button class="apply-btn" id="applyFilter">Terapkan</button>
</div>

<!-- BANNER -->
<section class="banner">
    <img src="../assets/img/Banner.jpg">
</section>

<!-- MENU FITUR -->
<!-- MENU FITUR -->
<section class="menu-container">
    <a class="menu-box" href="meal_planner.php">
        <div class="icon">📅</div>
        <span>Meal Planner</span>
    </a>
    <a class="menu-box" href="nutrition.php">
        <div class="icon">🍏</div>
        <span>Analisis Nutrisi</span>
    </a>
    <a class="menu-box" href="streak.php">
        <div class="icon">📈</div>
        <span>Streak</span>
    </a>
</section>



<!-- HASIL PENCARIAN -->
<section id="results" class="results"></section>

</div>

<!-- FOOTER -->
<footer class="footer">
    © 2025 Mealify — Hidup Sehat Dimulai Dari Makanan
</footer>

<script src="../assets/js/dashboard.js"></script>


</body>
</html>
