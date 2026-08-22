<?php
require_once __DIR__ . "/../../app/helpers/Session.php";
require_once __DIR__ . "/../../app/config/Database.php";

header("Content-Type: application/json; charset=utf-8");

Session::start();
$user = Session::get("user");

if (!$user) {
    echo json_encode(["message" => "Silakan login terlebih dahulu"]);
    exit;
}

$uri = $_GET["uri"] ?? "";
if ($uri === "") {
    echo json_encode(["message" => "URI tidak valid"]);
    exit;
}

$db = (new Database())->connect();

$stmt = $db->prepare("DELETE FROM favorites WHERE user_id = ? AND recipe_uri = ?");
$stmt->execute([$user["id"], urldecode($uri)]);

echo json_encode(["message" => "Berhasil dihapus dari favorit ❌"]);
