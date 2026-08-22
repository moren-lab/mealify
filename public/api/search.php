<?php
require_once __DIR__ . '/../../app/config/Database.php';
require_once __DIR__ . '/../../app/helpers/env.php';
require_once __DIR__ . '/../../app/classes/ApiClientEdamam.php';

header("Content-Type: application/json; charset=utf-8");

Env::load();

$client = new ApiClientEdamam();

$keyword = $_GET['keyword'] ?? "";
$calFrom = $_GET['calFrom'] ?? "";
$calTo   = $_GET['calTo'] ?? "";
$diet    = $_GET['diet'] ?? "";
$health  = $_GET['health'] ?? "";

if ($keyword === "") {
    echo json_encode(["hits" => []]);
    exit;
}

$params = [
    "q" => $keyword,
    "calories" => ($calFrom !== "" && $calTo !== "") ? "{$calFrom}-{$calTo}" : "",
    "diet" => $diet,
    "health" => $health
];

try {
    $response = $client->fetch($params);

    if (!is_array($response)) {
        $response = ["hits" => []];
    }

    if (!isset($response['hits'])) {
        if (isset($response['recipes']) && is_array($response['recipes'])) {
            $response['hits'] = array_map(fn($r) => ["recipe" => $r], $response['recipes']);
        } else {
            $response['hits'] = $response['hits'] ?? [];
        }
    }

    echo json_encode($response);
} catch (Exception $e) {
    echo json_encode(["hits" => []]);
}
