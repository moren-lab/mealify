<?php
// public/api/favorite.php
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

// ambil data JSON
$raw  = file_get_contents("php://input");
$data = json_decode($raw, true);

$uri      = trim($data["uri"] ?? "");
$label    = trim($data["label"] ?? "");
$image    = trim($data["image"] ?? "");
$source   = trim($data["source"] ?? "");
$url      = trim($data["url"] ?? "");
$calories = isset($data["calories"]) ? (int)$data["calories"] : null;

if ($uri === "" || $label === "") {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Data resep tidak lengkap."
    ]);
    exit;
}

/** @var mysqli $db */
$db = (new Database())->connect();

// safety: batasi panjang URI ke 255 supaya muat di VARCHAR(255)
$uri = substr($uri, 0, 255);

$sql = "INSERT INTO favorites (user_id, recipe_uri, label, image, source, url, calories)
        VALUES (?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            label    = VALUES(label),
            image    = VALUES(image),
            source   = VALUES(source),
            url      = VALUES(url),
            calories = VALUES(calories)";

$stmt = $db->prepare($sql);
if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Gagal mempersiapkan query."
    ]);
    exit;
}

$uid        = (int)$user["id"];
$caloriesDb = $calories ?? 0;

$stmt->bind_param(
    "isssssi",
    $uid,
    $uri,
    $label,
    $image,
    $source,
    $url,
    $caloriesDb
);

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Gagal menyimpan favorit."
    ]);
    $stmt->close();
    exit;
}

$stmt->close();

echo json_encode([
    "success" => true,
    "message" => "Resep disimpan ke favorit."
]);
