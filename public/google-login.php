<?php
require_once __DIR__ . "/../app/config/Database.php";
require_once __DIR__ . "/../app/controllers/GoogleController.php";

$db = (new Database())->connect();
$g = new GoogleController($db);
header("Location: " . $g->getAuthUrl());
exit;
