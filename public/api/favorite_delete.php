<?php
// public/api/favorite_delete.php
require_once __DIR__ . "/../../app/helpers/Session.php";
require_once __DIR__ . "/../../app/config/Database.php";
require_once __DIR__ . "/../../app/helpers/env.php";

header("Content-Type: application/json; charset=utf-8");

Session::start();
Env::load();

$user = Session::get("user");
if (!$user) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Silakan login terlebih dahulu."
    ]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Gunakan metode POST."
    ]);
    exit;
}

$raw  = file_get_contents("php://input");
$data = json_decode($raw, true);

$uri = trim($data["uri"] ?? "");
if ($uri === "") {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "URI tidak valid."
    ]);
    exit;
}

/** @var mysqli $db */
$db = (new Database())->connect();

// batasi panjang URI sama seperti di insert
$uri = substr($uri, 0, 255);

$sql = "DELETE FROM favorites WHERE user_id = ? AND recipe_uri = ?";
$stmt = $db->prepare($sql);
if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Gagal mempersiapkan query."
    ]);
    exit;
}

$uid = (int)$user["id"];
$stmt->bind_param("is", $uid, $uri);

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Gagal menghapus favorit."
    ]);
    $stmt->close();
    exit;
}

$stmt->close();

echo json_encode([
    "success" => true,
    "message" => "Favorit dihapus."
]);
