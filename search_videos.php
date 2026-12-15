<?php
header("Content-Type: application/json");
require_once __DIR__ . "/config.php";

/* --------------------------------
   VALIDATE REQUEST METHOD
-------------------------------- */
if (($_SERVER["REQUEST_METHOD"] ?? "") !== "GET") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Only GET requests are permitted."
    ]);
    exit;
}

/* --------------------------------
   VALIDATE INPUT PARAMETERS
-------------------------------- */
$genre = trim($_GET["genre"] ?? "");
$duration = trim($_GET["duration"] ?? "medium");

$allowedGenres = [
    "gaming",
    "food",
    "video essay",
    "commentary",
    "podcast"
];

$allowedDurations = [
    "short",
    "medium",
    "long"
];

if (!in_array($genre, $allowedGenres, true)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Invalid or missing genre parameter."
    ]);
    exit;
}

if (!in_array($duration, $allowedDurations, true)) {
    $duration = "medium";
}

$videoDuration = "medium";
if ($duration === "short") {
    $videoDuration = "short";
} elseif ($duration === "long") {
    $videoDuration = "long";
}

if (empty(YOUTUBE_API_KEY) || YOUTUBE_API_KEY === "YOUR_YOUTUBE_API_KEY_HERE") {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "YouTube API key is not configured in config.php."
    ]);
    exit;
}

/* --------------------------------
   QUERY YOUTUBE DATA API V3
-------------------------------- */
$queryUrl = "https://www.googleapis.com/youtube/v3/search?" . http_build_query([
    "part" => "snippet",
    "type" => "video",
    "videoDuration" => $videoDuration,
    "maxResults" => 5,
    "q" => $genre,
    "key" => YOUTUBE_API_KEY
]);

$response = false;
$httpCode = 0;
$errorMessage = "";

if (function_exists('curl_init')) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $queryUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);

    // Use native OS root certificates on Windows if available
    if (defined('CURLSSLOPT_NATIVE_CA')) {
        curl_setopt($ch, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
    }
    // Fallback: If local CA bundle is not configured in php.ini, prevent certificate failure in local dev
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $errorMessage = curl_error($ch);
} elseif (ini_get('allow_url_fopen')) {
    $context = stream_context_create([
        "http" => [
            "method" => "GET",
            "timeout" => 10,
            "ignore_errors" => true
        ],
        "ssl" => [
            "verify_peer" => false,
            "verify_peer_name" => false
        ]
    ]);
    $response = @file_get_contents($queryUrl, false, $context);
    $headers = function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : ($http_response_header ?? []);
    if (!empty($headers) && preg_match('{HTTP\/\S*\s(\d{3})}', $headers[0], $match)) {
        $httpCode = (int)$match[1];
    }
} else {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Neither cURL nor allow_url_fopen is enabled on this PHP server."
    ]);
    exit;
}

if ($response === false) {
    http_response_code(502);
    echo json_encode([
        "success" => false,
        "message" => "Failed to reach YouTube API: " . ($errorMessage ?: "Network request failed.")
    ]);
    exit;
}

$decoded = json_decode($response, true);

if ($httpCode >= 400 || isset($decoded["error"])) {
    http_response_code($httpCode >= 400 ? $httpCode : 500);
    echo json_encode([
        "success" => false,
        "message" => $decoded["error"]["message"] ?? "YouTube API returned an error.",
        "details" => $decoded["error"] ?? null
    ]);
    exit;
}

echo json_encode([
    "success" => true,
    "items" => $decoded["items"] ?? []
]);
