<?php
// app/classes/ApiClientEdamam.php

require_once __DIR__ . '/../helpers/env.php';

class ApiClientEdamam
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

        // --------- ENV khusus RECIPE (v2) ----------
        $this->baseUrl = Env::get("EDAMAM_RECIPE_API_URL", "https://api.edamam.com/api/recipes/v2");
        $this->appId   = Env::get("EDAMAM_RECIPE_APP_ID");
        $this->appKey  = Env::get("EDAMAM_RECIPE_APP_KEY");

        $this->ttl       = Env::get("CACHE_TTL", 3600);
        $this->cachePath = __DIR__ . "/../../cache/";

        if (!is_dir($this->cachePath)) {
            @mkdir($this->cachePath, 0777, true);
        }
    }

    private function buildUrl($params)
    {
        // 1) Kalau minta by-URI (detail & favorit)
        if (!empty($params["uri"])) {
            $query = [
                "type"    => "public",
                "app_id"  => $this->appId,
                "app_key" => $this->appKey,
                "uri"     => $params["uri"],
            ];

            return rtrim($this->baseUrl, "/") . "/by-uri?" . http_build_query($query);
        }

        // 2) Default: search (dipakai search.php)
        $query = [
            "type"    => "public",
            "app_id"  => $this->appId,
            "app_key" => $this->appKey,
            "q"       => $params["q"] ?? "",
        ];

        if (!empty($params["calories"])) {
            $query["calories"] = $params["calories"];   // contoh: "100-300"
        }
        if (!empty($params["diet"])) {
            $query["diet"] = $params["diet"];           // contoh: "high-protein"
        }
        if (!empty($params["health"])) {
            $query["health"] = $params["health"];       // contoh: "peanut-free"
        }

        return rtrim($this->baseUrl, "/") . "?" . http_build_query($query);
    }

    private function getCacheFile($params)
    {
        return $this->cachePath . "cache_" . md5(json_encode($params)) . ".json";
    }

    public function fetch($params)
    {
        $cacheFile = $this->getCacheFile($params);

        // ------------ LOG URL TERAKHIR (debug) ------------
        $debugUrl = $this->buildUrl($params);
        @file_put_contents($this->cachePath . "last_recipe_url.txt", $debugUrl);

        // ------------ Cek cache ------------
        if (file_exists($cacheFile)) {
            $modified = filemtime($cacheFile);
            if ($this->ttl > 0 && (time() - $modified < (int)$this->ttl)) {
                $cached  = @file_get_contents($cacheFile);
                $decoded = json_decode($cached, true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        }

        // ------------ Kalau tidak ada key, balikin kosong ------------
        if (empty($this->appId) || empty($this->appKey)) {
            return ["hits" => []];
        }

        $url = $debugUrl; // pakai yang sudah dibuild di atas

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_FAILONERROR    => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_USERAGENT      => "Mealify-ApiClient/1.0",
        ]);

        $response = curl_exec($curl);
        $curlErrNo = curl_errno($curl);
        $curlErr   = curl_error($curl);
        $httpCode  = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($curlErrNo !== 0) {
            // error_log("CURL error: " . $curlErr);
            return ["hits" => []];
        }

        if ($httpCode >= 400) {
            // error_log("HTTP error: " . $httpCode . " resp=" . $response);
            return ["hits" => []];
        }

        $json = json_decode($response, true);
        if (!is_array($json)) {
            return ["hits" => []];
        }

        // Simpan ke cache
        if (is_dir($this->cachePath) && is_writable($this->cachePath)) {
            @file_put_contents($cacheFile, json_encode($json));
        }

        return $json;
    }
}
