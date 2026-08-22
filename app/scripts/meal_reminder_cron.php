<?php
// app/scripts/meal_reminder_cron.php

require_once __DIR__ . '/../helpers/env.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/Mailer.php';

Env::load();

// Samakan timezone dengan MealPlannerController
date_default_timezone_set(Env::get('APP_TIMEZONE', 'Asia/Jakarta'));

$db   = new Database();
$conn = $db->connect();

// =======================================
// Logging sederhana ke file (opsional tapi sangat membantu)
// =======================================

$logFile = __DIR__ . '/meal_cron_log.txt';

function cron_log(string $message): void
{
    global $logFile;
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    file_put_contents($logFile, $line, FILE_APPEND);
}

cron_log('=== Cron start ===');

// =======================================
// 1. Hitung waktu "sekarang" versi PHP (timezone sudah diset)
// =======================================

// Dibulatkan ke detik 0, karena input user cuma menit
$now = new DateTime('now');
$nowStr = $now->format('Y-m-d H:i:s');
cron_log("Current PHP time: {$nowStr}");

// =======================================
// 2. Ambil meal plan yang waktunya sudah lewat & belum dikirim
//    PAKAI waktu dari PHP, bukan NOW() MySQL
// =======================================

$sql = "
    SELECT mp.*, u.email
    FROM meal_plans mp
    JOIN users u ON u.id = mp.user_id
    WHERE mp.is_notified = 0
      AND mp.meal_time <= ?
    ORDER BY mp.meal_time ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param('s', $nowStr);
$stmt->execute();
$result = $stmt->get_result();

if (!$result) {
    cron_log('Query error: ' . $conn->error);
    echo "Query error: " . $conn->error . PHP_EOL;
    exit(1);
}

$processed = 0;

// =======================================
// 3. Kirim email untuk tiap jadwal
// =======================================

while ($row = $result->fetch_assoc()) {
    $processed++;

    $planId   = (int)$row['id'];
    $userId   = (int)$row['user_id'];
    $email    = $row['email'] ?? '';
    $foodName = $row['food_name'];
    $mealType = $row['meal_type'];
    $notes    = $row['notes'];

    if (empty($email)) {
        cron_log("Skip plan #{$planId} (user_id={$userId}) - email kosong");
        continue;
    }

    $mealTime = new DateTime($row['meal_time']);

    $subject = '[Mealify] Pengingat ' . $mealType . ' - ' . $foodName;

    $bodyText  = "Halo,\n\n";
    $bodyText .= "Ini pengingat rencana makan kamu:\n";
    $bodyText .= "Makanan : {$foodName}\n";
    $bodyText .= "Jenis   : {$mealType}\n";
    $bodyText .= "Waktu   : " . $mealTime->format('d-m-Y H:i') . "\n";
    $bodyText .= "Catatan : {$notes}\n\n";
    $bodyText .= "Salam sehat,\nMealify";

    $bodyHtml = nl2br($bodyText);

    $sent = Mailer::send($email, $subject, $bodyHtml);

    if ($sent) {
        $upd = $conn->prepare("UPDATE meal_plans SET is_notified = 1 WHERE id = ?");
        $upd->bind_param("i", $planId);
        $upd->execute();
        $upd->close();

        cron_log("SUCCESS kirim email ke {$email} untuk plan #{$planId}");
    } else {
        cron_log("GAGAL kirim email ke {$email} untuk plan #{$planId}");
    }
}

cron_log("Cron selesai. Jumlah plan yang diproses: {$processed}");
cron_log('=== Cron end ===');

echo "Cron selesai. Processed rows: {$processed}" . PHP_EOL;

$stmt->close();
$conn->close();
