<?php
// app/classes/ApiClientEdamamNutrition.php

require_once __DIR__ . '/../helpers/env.php';

class ApiClientEdamamNutrition
{
    private $baseUrl;
    private $appId;
    private $appKey;
    private $cachePath;
    private $ttl;

    public function __construct()
    {
        if (class_exists('Env')) {
            Env::load();
        }

        // URL khusus nutrition-details
        $this->baseUrl = Env::get('EDAMAM_NUTRITION_URL', 'https://api.edamam.com/api/nutrition-details');
        $this->appId   = Env::get('EDAMAM_NUTRITION_APP_ID');
        $this->appKey  = Env::get('EDAMAM_NUTRITION_APP_KEY');

        // TTL cache dalam detik
        $this->ttl     = (int) Env::get('NUTRITION_CACHE_TTL', Env::get('CACHE_TTL', 3600));

        // folder cache file
        $this->cachePath = __DIR__ . '/../../cache/nutrition/';
        if (!is_dir($this->cachePath)) {
            @mkdir($this->cachePath, 0777, true);
        }
    }

    /**
     * Terima teks dari textarea (tiap baris = 1 bahan)
     * Accepts a single string (with + or newline) — will split into lines for API.
     * Tries a few variants automatically if the first attempt returns no meaningful nutrition.
     */
    public function analyzeFromText(string $ingredientsText): array
    {
        // Normalize: split on newline or '+' in a controlled way
        $lines = preg_split('/\r\n|\r|\n/', str_replace([' + ', '+'], ["\n", "\n"], $ingredientsText));
        $ingredients = array_values(array_filter(array_map('trim', $lines)));

        if (empty($ingredients)) {
            throw new InvalidArgumentException('Daftar bahan tidak boleh kosong.');
        }

        // First attempt: use as-is (but also cache-keyed)
        $result = $this->fetchWithVariants($ingredients);

        return $result;
    }

    /**
     * Try initial fetch and also a set of automatic variants (add "1 serving", "100 g", etc) per line.
     */
    private function fetchWithVariants(array $ingredients): array
    {
        // Try canonical first
        $res = $this->fetch($ingredients);
        if ($this->isNutritionMeaningful($res)) {
            return $res;
        }

        // Build variants for each ingredient line
        $variantsList = $this->buildVariantsForLines($ingredients);

        // Try each variant set until one returns meaningful data
        foreach ($variantsList as $variantIngredients) {
            // small delay to be polite (optional)
            // usleep(200000); // 200ms

            try {
                $res = $this->fetch($variantIngredients);
                if ($this->isNutritionMeaningful($res)) {
                    // Save successful variant to cache under original hash as well (so next time it's fast)
                    return $res;
                }
            } catch (Throwable $e) {
                // continue trying other variants
                continue;
            }
        }

        // If nothing meaningful, return the last response (even if not meaningful) to allow caller to decide fallback
        return $res ?? [];
    }

    /**
     * Heuristik untuk menilai apakah response dari Edamam berisi data nutrisi yang berguna.
     * (calories > 0 dan minimal satu dari PROCNT/CHOCDF/FAT ada)
     */
    private function isNutritionMeaningful(array $data = null): bool
    {
        if (!is_array($data)) return false;
        $cal = (int)($data['calories'] ?? 0);
        $hasMacro = false;
        if (isset($data['totalNutrients']['PROCNT']['quantity']) && (float)$data['totalNutrients']['PROCNT']['quantity'] > 0) $hasMacro = true;
        if (isset($data['totalNutrients']['CHOCDF']['quantity']) && (float)$data['totalNutrients']['CHOCDF']['quantity'] > 0) $hasMacro = true;
        if (isset($data['totalNutrients']['FAT']['quantity']) && (float)$data['totalNutrients']['FAT']['quantity'] > 0) $hasMacro = true;

        return ($cal > 0 && $hasMacro);
    }

    /**
     * Create reasonable variants: try "1 serving X", "100 g X", "1 cup X", and swapped word order variants
     * Returns array of ingredient-arrays (each element is an array of lines for a single API call)
     */
    private function buildVariantsForLines(array $lines): array
    {
        $variants = [];

        // First build per-line variant sets
        $perLineVariants = [];
        foreach ($lines as $line) {
            $pv = [];
            $clean = trim($line);

            // if line already contains a number/unit, keep as-is and also try "serving" removed
            if (preg_match('/\d/', $clean)) {
                $pv[] = $clean;
                $pv[] = '1 serving ' . preg_replace('/\d+/', '', $clean);
            } else {
                $pv[] = '1 serving ' . $clean;
                $pv[] = '100 g ' . $clean;
                $pv[] = '1 cup ' . $clean;
                $pv[] = $clean; // original
            }

            // Word order swap: "chicken teriyaki" <-> "teriyaki chicken"
            if (strpos($clean, ' ') !== false) {
                $parts = preg_split('/\s+/', $clean);
                if (count($parts) === 2) {
                    $swapped = $parts[1] . ' ' . $parts[0];
                    $pv[] = $swapped;
                }
            }

            // dedupe
            $pv = array_values(array_unique(array_map('trim', $pv)));
            $perLineVariants[] = $pv;
        }

        // Now produce combination sets: for N lines, we'll try:
        // - each single-line variant if only one line
        // - for multiple lines, try combination of first variant for each, then fallback combos
        // To keep it small, we'll try: original set, then for each line try replacing that line with each of its variants
        $variants[] = $lines; // original set

        $count = count($lines);
        if ($count === 1) {
            // For single-line, try each perLine variant as its own payload
            foreach ($perLineVariants[0] as $v) {
                $variants[] = [$v];
            }
        } else {
            // multi lines: try replacing each line with its variants one by one
            for ($i = 0; $i < $count; $i++) {
                foreach ($perLineVariants[$i] as $v) {
                    $copy = $lines;
                    $copy[$i] = $v;
                    $variants[] = $copy;
                }
            }
            // also try all lines as '1 serving' prefixed
            $allServing = [];
            foreach ($lines as $l) $allServing[] = (preg_match('/\d/', $l) ? $l : '1 serving ' . $l);
            $variants[] = $allServing;
        }

        // Keep unique variant sets and limit to reasonable number
        $unique = [];
        foreach ($variants as $v) {
            $k = md5(json_encode($v));
            if (!isset($unique[$k])) {
                $unique[$k] = $v;
            }
        }

        // Return up to first 20 variants (should be plenty)
        return array_slice(array_values($unique), 0, 20);
    }

    /**
     * Ambil data dari cache atau panggil API
     */
    private function fetch(array $ingredients): array
    {
        $cacheFile = $this->getCacheFile($ingredients);

        // 1. coba ambil dari cache
        if (file_exists($cacheFile)) {
            $modified = filemtime($cacheFile);
            if ($this->ttl > 0 && (time() - $modified < $this->ttl)) {
                $cached = @file_get_contents($cacheFile);
                $decoded = json_decode($cached, true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        }

        // 2. kalau tidak ada key, jangan crash
        if (empty($this->appId) || empty($this->appKey)) {
            throw new RuntimeException('EDAMAM_APP_ID atau EDAMAM_APP_KEY belum diset di .env');
        }

        // 3. panggil API
        $data = $this->requestApi($ingredients);

        // 4. simpan cache (jika valid array)
        if (is_array($data) && is_dir($this->cachePath) && is_writable($this->cachePath)) {
            @file_put_contents($cacheFile, json_encode($data));
        }

        return $data;
    }

    /**
     * Nama file cache berdasarkan kombinasi URL + appId + ingredients
     */
    private function getCacheFile(array $ingredients): string
    {
        $keyData = [
            'url'  => $this->baseUrl,
            'id'   => $this->appId,
            'ingr' => $ingredients,
        ];

        $hash = md5(json_encode($keyData));
        return $this->cachePath . 'nut_' . $hash . '.json';
    }

    /**
     * Panggil Edamam Nutrition Analysis API (POST JSON)
     * Menyimpan debug ke cache/nutrition/last_request_debug.json
     */
    private function requestApi(array $ingredients): array
    {
        $url = rtrim($this->baseUrl, '/') .
            '?app_id=' . urlencode($this->appId) .
            '&app_key=' . urlencode($this->appKey);

        $payload = json_encode(['ingr' => $ingredients]);

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_USERAGENT      => 'Mealify-NutritionClient/1.0',
        ]);

        $response = curl_exec($ch);
        $errNo    = curl_errno($ch);
        $errMsg   = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // debug info
        $dbg = [
            'url' => $url,
            'payload' => $ingredients,
            'http_code' => $httpCode,
            'curl_errno' => $errNo,
            'curl_error' => $errMsg,
            'response' => null,
            'ts' => date('c'),
        ];

        // try json decode response
        $decoded = null;
        if ($response !== false && $response !== null) {
            $dbg['response'] = $response;
            $decoded = json_decode($response, true);
        }

        // simpan debug file (overwrites last)
        $dbgFile = $this->cachePath . 'last_request_debug.json';
        @file_put_contents($dbgFile, json_encode($dbg, JSON_PRETTY_PRINT));

        if ($errNo !== 0) {
            throw new RuntimeException('Gagal menghubungi API Edamam: ' . $errMsg . '. Lihat ' . $dbgFile);
        }

        if ($httpCode >= 400 || !is_array($decoded)) {
            // simpan error copy
            $errFile = $this->cachePath . 'last_request_error.json';
            @file_put_contents($errFile, json_encode($dbg, JSON_PRETTY_PRINT));
            throw new RuntimeException('API Edamam mengembalikan error (HTTP ' . $httpCode . '). Lihat ' . $errFile);
        }

        return $decoded;
    }
}
