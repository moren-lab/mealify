<?php
require_once __DIR__ . "/../../app/helpers/Session.php";
require_once __DIR__ . "/../../app/helpers/env.php";

Session::start();
$user = Session::get("user");
if (!$user) {
    header("Location: ../auth/login.php");
    exit;
}

Env::load();
$appId  = getenv("EDAMAM_APP_ID");
$appKey = getenv("EDAMAM_APP_KEY");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Resep - Mealify</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/detail.css">
</head>
<body>

<div class="detail-wrapper" id="detailWrapper"></div>

<!-- TOAST NOTIFICATION -->
<div id="toast" class="toast">
    <span id="toastIcon">✅</span>
    <span id="toastMessage">Pesan di sini</span>
</div>

<!-- kirim appId & appKey ke JS (kalau suatu saat mau dipakai lagi) -->
<script>
    window.EDAMAM_APP_ID  = <?= json_encode($appId) ?>;
    window.EDAMAM_APP_KEY = <?= json_encode($appKey) ?>;
</script>

<script src="../assets/js/detail.js"></script>

</body>
</html>
