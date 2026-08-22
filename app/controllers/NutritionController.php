<?php
// app/controllers/NutritionController.php

require_once __DIR__ . '/../helpers/Session.php';
require_once __DIR__ . '/../classes/ApiClientEdamamNutrition.php';

class NutritionController
{
    public function handle(): array
    {
        Session::start();

        $user = Session::get("user");
        if (!$user) {
            // karena file ini dipanggil dari public/mahasiswa,
            // path ke login tetap sama seperti sebelumnya
            header("Location: ../auth/login.php");
            exit;
        }

        $errors = [];
        $result = null;
        $ingredientsText = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $ingredientsText = trim($_POST['ingredients'] ?? '');

            if ($ingredientsText === '') {
                $errors[] = 'Daftar bahan wajib diisi.';
            } else {
                try {
                    $client = new ApiClientEdamamNutrition();
                    $result = $client->analyzeFromText($ingredientsText);
                } catch (Throwable $e) {
                    $errors[] = 'Terjadi kesalahan: ' . $e->getMessage();
                }
            }
        }

        $hasResult = !empty($result);

        // Ringkasan nutrisi sederhana (kalori, berat, makro utama)
        $summary = [
            'calories'    => 0,
            'totalWeight' => 0,
            'protein'     => 0,
            'fat'         => 0,
            'carbs'       => 0,
        ];

        if ($hasResult && !empty($result['ingredients']) && is_array($result['ingredients'])) {
            foreach ($result['ingredients'] as $ing) {
                $parsed = $ing['parsed'][0] ?? null;
                if (!$parsed) {
                    continue;
                }

                // total berat
                if (isset($parsed['weight'])) {
                    $summary['totalWeight'] += (float) $parsed['weight'];
                }

                // kalori per-bahan
                if (isset($parsed['nutrients']['ENERC_KCAL']['quantity'])) {
                    $summary['calories'] += (float) $parsed['nutrients']['ENERC_KCAL']['quantity'];
                }

                // makro utama
                if (isset($parsed['nutrients']['PROCNT']['quantity'])) {
                    $summary['protein'] += (float) $parsed['nutrients']['PROCNT']['quantity'];
                }
                if (isset($parsed['nutrients']['FAT']['quantity'])) {
                    $summary['fat'] += (float) $parsed['nutrients']['FAT']['quantity'];
                }
                if (isset($parsed['nutrients']['CHOCDF']['quantity'])) {
                    $summary['carbs'] += (float) $parsed['nutrients']['CHOCDF']['quantity'];
                }
            }
        }

        // data dikembalikan ke view
        return [
            'errors'          => $errors,
            'result'          => $result,
            'ingredientsText' => $ingredientsText,
            'summary'         => $summary,
            'hasResult'       => $hasResult,
        ];
    }
}
