<?php
// public/api/check_favorite.php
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
        "message" => "Silakan login terlebih dahulu.",
        "isFavorite" => false
    ]);
    exit;
}

// boleh GET, biar gampang dipanggil dari JS
if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Gunakan metode GET.",
        "isFavorite" => false
    ]);
    exit;
}

$uri = isset($_GET["uri"]) ? trim($_GET["uri"]) : "";
if ($uri === "") {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "URI tidak valid.",
        "isFavorite" => false
    ]);
    exit;
}

/** @var mysqli $db */
$db = (new Database())->connect();

// samakan perlakuan URI dengan insert/delete
$uri = substr($uri, 0, 255);

$sql = "SELECT 1 FROM favorites WHERE user_id = ? AND recipe_uri = ? LIMIT 1";
$stmt = $db->prepare($sql);
if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Gagal mempersiapkan query.",
        "isFavorite" => false
    ]);
    exit;
}

$uid = (int)$user["id"];
$stmt->bind_param("is", $uid, $uri);
$stmt->execute();
$stmt->store_result();

$isFavorite = $stmt->num_rows > 0;

$stmt->close();

echo json_encode([
    "success" => true,
    "message" => "Status favorit diambil.",
    "isFavorite" => $isFavorite
]);
