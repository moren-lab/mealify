<?php
// public/callback.php
require_once __DIR__ . "/../app/config/Database.php";
require_once __DIR__ . "/../app/controllers/GoogleController.php";
require_once __DIR__ . "/../app/helpers/Session.php";

Session::start();
$db = (new Database())->connect();
$google = new GoogleController($db);

if(!isset($_GET['code'])) {
    header("Location: login.php");
    exit;
}

$user = $google->handleCallback($_GET['code']);
if(!$user) {
    echo "Google login failed.";
    exit;
}

// set session and redirect to dashboard
Session::set('user', $user);
header("Location: /mealify/public/mahasiswa/index.php");
exit;
