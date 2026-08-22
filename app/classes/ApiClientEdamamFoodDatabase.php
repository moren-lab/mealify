<?php
// app/classes/ApiClientEdamamFoodDatabase.php
require_once __DIR__ . '/../helpers/env.php';

class ApiClientEdamamFoodDatabase
{
    private $parserUrl;
    private $nutrientsUrl;
    private $appId;
    private $appKey;
    private $cachePath;
    private $ttl;

    public function __construct()
    {
        if (class_exists('Env')) Env::load();

        // Parser endpoint (for searching by name)
        $this->parserUrl = Env::get('EDAMAM_FOOD_PARSER_URL', 'https://api.edamam.com/api/food-database/v2/parser');
        // Nutrients endpoint (to compute per measure/quantity)
        $this->nutrientsUrl = Env::get('EDAMAM_FOOD_NUTRIENTS_URL', 'https://api.edamam.com/api/food-database/v2/nutrients');

        // prefer explicit food keys, fallback to ones you already have
        $this->appId  = Env::get('EDAMAM_FOOD_APP_ID') ?? Env::get('EDAMAM_RECIPE_APP_ID') ?? Env::get('EDAMAM_NUTRITION_APP_ID');
        $this->appKey = Env::get('EDAMAM_FOOD_APP_KEY') ?? Env::get('EDAMAM_RECIPE_APP_KEY') ?? Env::get('EDAMAM_NUTRITION_APP_KEY');

        $this->cachePath = __DIR__ . '/../../cache/fooddb/';
        $this->ttl = (int)Env::get('FOODDB_CACHE_TTL', Env::get('CACHE_TTL', 3600));

        if (!is_dir($this->cachePath)) @mkdir($this->cachePath, 0777, true);
    }

    /**
     * Search parser endpoint for the query (name). Returns decoded JSON array from Edamam.
     * Caches result for $ttl seconds.
     */
    public function search(string $query): array
    {
        $key = 'search_' . md5(strtolower(trim($query)));
        $file = $this->cachePath . $key . '.json';
        if (file_exists($file) && (time() - filemtime($file) < $this->ttl)) {
            $raw = @file_get_contents($file);
            $dec = json_decode($raw, true);
            if (is_array($dec)) return $dec;
        }

        $url = $this->parserUrl
            . '?app_id=' . urlencode($this->appId)
            . '&app_key=' . urlencode($this->appKey)
            . '&ingr=' . urlencode($query);

        $resp = $this->httpGet($url);

        @file_put_contents($file, json_encode($resp));
        return $resp;
    }

    /**
     * Compute nutrients using nutrients endpoint.
     * $ingredients is an array matching Edamam Nutrients API format:
     * [
     *   ['quantity'=>1, 'measureURI'=>'http://...','foodId'=>'http://...'],
     *   ...
     * ]
     */
    public function computeNutrients(array $ingredients): array
    {
        $cacheKey = 'nutrients_' . md5(json_encode($ingredients));
        $file = $this->cachePath . $cacheKey . '.json';
        if (file_exists($file) && (time() - filemtime($file) < $this->ttl)) {
            $raw = @file_get_contents($file);
            $dec = json_decode($raw, true);
            if (is_array($dec)) return $dec;
        }

        $url = $this->nutrientsUrl . '?app_id=' . urlencode($this->appId) . '&app_key=' . urlencode($this->appKey);

        $payload = json_encode(['ingredients' => $ingredients]);

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_TIMEOUT => 15,
        ]);

        $response = curl_exec($ch);
        $err = curl_errno($ch) ? curl_error($ch) : null;
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $dbg = [
            'url' => $url,
            'payload' => $ingredients,
            'http_code' => $httpCode,
            'curl_err' => $err,
            'response' => $response,
            'ts' => date('c'),
        ];
        @file_put_contents($this->cachePath . 'last_nutrients_debug.json', json_encode($dbg, JSON_PRETTY_PRINT));

        if ($err) {
            throw new RuntimeException('CURL error: ' . $err);
        }

        $data = json_decode($response, true);
        if ($httpCode >= 400 || !is_array($data)) {
            throw new RuntimeException('Edamam nutrients API error, HTTP ' . $httpCode);
        }

        @file_put_contents($file, json_encode($data));
        return $data;
    }

    /**
     * Convenience: try to get best-nutrients for a free-text $query.
     * Flow:
     *  - call parser
     *  - if parsed/hints found: pick best food + suitable measure
     *  - if measure found -> call computeNutrients with quantity=1
     *  - else return food['nutrients'] if present (per 100g)
     *
     * Returns normalized array:
     * ['calories'=>int,'protein'=>float,'carbs'=>float,'fat'=>float,'source'=>'edamam','raw'=>...]
     */
    public function getNutritionForQuery(string $query): array
    {
        $search = $this->search($query);

        // prefer parsed first
        $candidate = null;
        if (!empty($search['parsed']) && !empty($search['parsed'][0]['food'])) {
            $candidate = $search['parsed'][0];
            $food = $candidate['food'];
            $measures = $candidate['measure'] ?? [];
        } elseif (!empty($search['hints']) && !empty($search['hints'][0])) {
            $hint = $search['hints'][0];
            $food = $hint['food'];
            $measures = $hint['measures'] ?? [];
        } else {
            $food = null;
            $measures = [];
        }

        // If we have a food object
        if ($food && is_array($food)) {
            // try to pick a measureURI (prefer serving/whole)
            $measureURI = null;
            $measureLabel = null;
            if (!empty($measures)) {
                // pick a measure with 'serving' or 'whole' in label if exists
                foreach ($measures as $m) {
                    $label = strtolower($m['label'] ?? '');
                    if (strpos($label, 'serving') !== false || strpos($label, 'whole') !== false) {
                        $measureURI = $m['uri'];
                        $measureLabel = $m['label'];
                        break;
                    }
                }
                // else take first
                if ($measureURI === null && !empty($measures[0]['uri'])) {
                    $measureURI = $measures[0]['uri'];
                    $measureLabel = $measures[0]['label'] ?? null;
                }
            }

            // If we have a measureURI -> compute nutrients for quantity=1
            if ($measureURI) {
                $ingredients = [
                    [
                        'quantity' => 1,
                        'measureURI' => $measureURI,
                        // Edamam parser returns food.uri, for nutrients API use "foodId" format: food.foodId if present, else use food.uri
                        'foodId' => $food['foodId'] ?? ($food['uri'] ?? null)
                    ]
                ];

                try {
                    $nut = $this->computeNutrients($ingredients);
                    $cal = (int)($nut['calories'] ?? 0);
                    $prot = (float)($nut['totalNutrients']['PROCNT']['quantity'] ?? 0);
                    $carb = (float)($nut['totalNutrients']['CHOCDF']['quantity'] ?? 0);
                    $fat = (float)($nut['totalNutrients']['FAT']['quantity'] ?? 0);

                    return [
                        'calories' => $cal,
                        'protein' => $prot,
                        'carbs' => $carb,
                        'fat' => $fat,
                        'source' => 'edamam',
                        'raw' => $nut,
                        'measure_label' => $measureLabel
                    ];
                } catch (Throwable $e) {
                    // fall through to try using food.nutrients if exists
                }
            }

            // Fallback: use provided food.nutrients (these are per 100g)
            if (!empty($food['nutrients'])) {
                $n = $food['nutrients'];
                $cal = (int)($n['ENERC_KCAL'] ?? 0);
                $prot = (float)($n['PROCNT'] ?? 0);
                $carb = (float)($n['CHOCDF'] ?? 0);
                $fat = (float)($n['FAT'] ?? 0);

                return [
                    'calories' => $cal,
                    'protein' => $prot,
                    'carbs' => $carb,
                    'fat' => $fat,
                    'source' => 'edamam',
                    'raw' => $food
                ];
            }
        }

        // No result
        return [
            'calories' => 0,
            'protein' => 0.0,
            'carbs' => 0.0,
            'fat' => 0.0,
            'source' => 'none',
            'raw' => $search
        ];
    }

    // --- helper HTTP GET ---
    private function httpGet(string $url)
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
        ]);
        $resp = curl_exec($ch);
        $err = curl_errno($ch) ? curl_error($ch) : null;
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($err) throw new RuntimeException('HTTP GET error: ' . $err);
        $data = json_decode($resp, true);
        return $data;
    }
}
