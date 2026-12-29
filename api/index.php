<?php
declare(strict_types=1);

/**
 * DIABLO Text-to-Video API
 * Vercel PHP Function entrypoint: /api/index.php
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

define('API_NAME', 'DIABLO Text-to-Video API');
define('DEVELOPER', 'DIABLO');
define('API_OWNER', '@diablo_apis');
define('TELEGRAM', 'https://t.me/diablo_apis');

function output_json(array $data, int $status = 200): never {
    http_response_code($status);
    echo json_encode(
        $data,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
    );
    exit;
}

function error_json(string $message, int $status = 502): never {
    output_json([
        'api' => API_NAME,
        'developer' => DEVELOPER,
        'api_owner' => API_OWNER,
        'telegram' => TELEGRAM,
        'status' => 'error',
        'error' => $message
    ], $status);
}

function request_upstream(string $url, string $body, array $headers, bool $form = false): string|false {
    if (!function_exists('curl_init')) {
        error_json('The PHP cURL extension is unavailable on this deployment.', 500);
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 3,
    ]);

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false || $httpCode >= 500) {
        return false;
    }
    return $response;
}

function detect_style(string $prompt): string {
    $p = strtolower($prompt);
    $map = [
        'cinematic' => ['cinematic', 'film', 'movie', 'dramatic'],
        'anime' => ['anime', 'manga', 'cartoon'],
        'realistic' => ['realistic', 'ultra realistic', 'photorealistic', '4k'],
        '3d' => ['3d', 'render', 'blender'],
        'artistic' => ['artistic', 'painting', 'illustration'],
    ];

    foreach ($map as $style => $keywords) {
        foreach ($keywords as $keyword) {
            if (str_contains($p, $keyword)) {
                return $style;
            }
        }
    }
    return 'standard';
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    error_json('Only GET requests are supported.', 405);
}

$prompt = trim((string) ($_GET['text'] ?? ''));
if ($prompt === '') {
    output_json([
        'api' => API_NAME,
        'developer' => DEVELOPER,
        'api_owner' => API_OWNER,
        'telegram' => TELEGRAM,
        'status' => 'error',
        'error' => 'text parameter is required',
        'example' => '/api/index.php?text=dog%20in%20a%20home'
    ], 400);
}
if (mb_strlen($prompt, 'UTF-8') > 1000) {
    error_json('The prompt must be 1000 characters or fewer.', 400);
}

// Keep upstream credentials in Vercel Environment Variables, not in Git.
$deviceId = getenv('UPSTREAM_DEVICE_ID') ?: '1b5336ed0297604a';
$headers = [
    'User-Agent: okhttp/5.1.0',
    'Accept-Encoding: gzip',
    'authorization: ' . (getenv('UPSTREAM_AUTHORIZATION') ?: ''),
    'sign: ' . (getenv('UPSTREAM_SIGN') ?: ''),
    'pt: ' . (getenv('UPSTREAM_PT') ?: ''),
    'v: 72',
    'deviceid: ' . $deviceId,
];
$jsonHeaders = array_merge($headers, ['Content-Type: application/json; charset=utf-8']);

$nsfwBody = http_build_query([
    'prompt' => $prompt,
    'ctry_target' => 'others',
    'versionCode' => '72',
    'deviceID' => $deviceId,
    'isPremium' => '0',
]);

$nsfwResponse = request_upstream(
    'https://text2video.aritek.app/nsfw',
    $nsfwBody,
    $headers,
    true
);
if ($nsfwResponse === false) {
    error_json('NSFW check request failed.');
}
$nsfwData = json_decode($nsfwResponse, true);
if (!is_array($nsfwData) || ($nsfwData['code'] ?? -1) !== 0 || empty($nsfwData['success'])) {
    error_json('NSFW check failed.');
}
if (!empty($nsfwData['data'][0]['nsfw'])) {
    error_json('Prompt flagged as NSFW.', 400);
}

$generationBody = json_encode([
    'ai_sound' => 1,
    'aspect_ratio' => 'auto',
    'ctry_target' => 'others',
    'deviceID' => $deviceId,
    'isPremium' => 0,
    'prompt' => $prompt,
    'used' => [],
    'versionCode' => 72
], JSON_UNESCAPED_SLASHES);

$generationResponse = request_upstream(
    'https://text2video.aritek.app/txt2videov3',
    (string) $generationBody,
    $jsonHeaders
);
if ($generationResponse === false) {
    error_json('Video generation request failed.');
}
$generationData = json_decode($generationResponse, true);
if (!is_array($generationData) || ($generationData['code'] ?? -1) !== 0) {
    error_json('Video generation failed: ' . (string) ($generationData['msg'] ?? 'unknown'));
}

$videoKey = (string) ($generationData['key'] ?? '');
if ($videoKey === '') {
    error_json('No video key returned from server.');
}

// Vercel functions have a finite execution window. Poll briefly and return a clear timeout.
$videoPayload = json_encode(['keys' => [$videoKey]]);
for ($i = 0; $i < 14; $i++) {
    $pollResponse = request_upstream(
        'https://text2video.aritek.app/video',
        (string) $videoPayload,
        $jsonHeaders
    );

    if ($pollResponse !== false) {
        $pollData = json_decode($pollResponse, true);
        if (is_array($pollData) && ($pollData['code'] ?? -1) === 0 && !empty($pollData['datas'])) {
            $info = $pollData['datas'][0];
            $videoUrl = (string) ($info['url'] ?? '');

            if ($videoUrl !== '' && filter_var($videoUrl, FILTER_VALIDATE_URL)) {
                $filename = basename((string) parse_url($videoUrl, PHP_URL_PATH));
                $duration = 5;
                if (preg_match('/ft(\d+)/', $filename, $matches)) {
                    $duration = max(1, (int) round(((int) $matches[1]) / 60));
                }

                $proxyBase = rtrim(getenv('VIDEO_PROXY_BASE') ?: 'https://text-to-video-mj.vercel.app/video', '?&');
                $separator = str_contains($proxyBase, '?') ? '&' : '?';

                output_json([
                    'api' => API_NAME,
                    'developer' => DEVELOPER,
                    'api_owner' => API_OWNER,
                    'telegram' => TELEGRAM,
                    'status' => 'success',
                    'prompt' => $prompt,
                    'style' => detect_style($prompt),
                    'ratio' => 'auto',
                    'duration' => $duration,
                    'safe' => (string) ($info['safe'] ?? 'unknown'),
                    'filename' => $filename,
                    'original_url' => $videoUrl,
                    'url' => $proxyBase . $separator . 'url=' . rawurlencode($videoUrl)
                ]);
            }
        }
    }

    if ($i < 13) {
        usleep(2000000);
    }
}

error_json('Timeout: video was not ready within the function execution window.', 504);
