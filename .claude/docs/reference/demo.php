<?php

/**
 * RSG SOFT — "Request a demo" endpoint.
 * Receives the form from index.html and forwards it to the admin Telegram chat.
 * Requires PHP 7.4+ (cURL recommended; falls back to file_get_contents).
 *
 * Responses (JSON):
 *   200 {"ok":true}
 *   4xx/5xx {"ok":false,"error":"method|origin|name|phone|rate|config|send"}
 */
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function respond(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/* ---------- config ---------- */
$configPath = is_file(dirname(__DIR__).'/demo-config.php')
    ? dirname(__DIR__).'/demo-config.php'
    : __DIR__.'/config.php';
if (! is_file($configPath)) {
    error_log('demo.php: config file not found');
    respond(500, ['ok' => false, 'error' => 'config']);
}
$cfg = require $configPath;
$token = (string) ($cfg['bot_token'] ?? '');
$chatIds = array_filter(array_map('strval', (array) ($cfg['chat_ids'] ?? [])),
    static fn ($id) => $id !== '' && strpos($id, 'PASTE') === false);
if ($token === '' || strpos($token, 'PASTE') !== false || ! $chatIds) {
    error_log('demo.php: bot_token or chat_ids not set in config');
    respond(500, ['ok' => false, 'error' => 'config']);
}

/* ---------- request checks ---------- */
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respond(405, ['ok' => false, 'error' => 'method']);
}

$allowed = (array) ($cfg['allowed_origins'] ?? []);
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($allowed && $origin !== '' && ! in_array(rtrim($origin, '/'), $allowed, true)) {
    respond(403, ['ok' => false, 'error' => 'origin']);
}

// Honeypot: real visitors never see this field. Pretend success for bots.
if (trim((string) ($_POST['website'] ?? '')) !== '') {
    respond(200, ['ok' => true]);
}

/* ---------- input ---------- */
function clean_line(string $key, int $max): string
{
    $v = (string) ($_POST[$key] ?? '');
    $v = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $v) ?? '';
    $v = trim(preg_replace('/\s+/u', ' ', $v) ?? '');

    return mb_substr($v, 0, $max);
}

function clean_text(string $key, int $max): string
{
    $v = str_replace(["\r\n", "\r"], "\n", (string) ($_POST[$key] ?? ''));
    $v = preg_replace('/[\x00-\x09\x0B-\x1F\x7F]+/u', ' ', $v) ?? '';
    $v = preg_replace("/\n{3,}/", "\n\n", $v) ?? '';

    return mb_substr(trim($v), 0, $max);
}

$name = clean_line('name', 100);
$phone = clean_line('phone', 30);
$company = clean_line('company', 120);
$stores = clean_line('stores', 10);
$message = clean_text('message', 1500);
$lang = ($_POST['lang'] ?? '') === 'uz' ? 'UZ' : 'EN';

if (mb_strlen($name) < 2) {
    respond(422, ['ok' => false, 'error' => 'name']);
}
$digits = preg_replace('/\D+/', '', $phone) ?? '';
if (strlen($digits) < 9 || strlen($digits) > 15) {
    respond(422, ['ok' => false, 'error' => 'phone']);
}
if (! in_array($stores, ['1', '2-5', '6-20', '20+'], true)) {
    $stores = '';
}

/* ---------- rate limit (per IP, file based) ---------- */
function rate_limited(string $dir, string $ip, int $max, int $window): bool
{
    if (! is_dir($dir) && ! @mkdir($dir, 0700, true) && ! is_dir($dir)) {
        return false; // can't store, don't block real users
    }
    $fp = @fopen($dir.'/'.hash('sha256', $ip).'.json', 'c+');
    if (! $fp) {
        return false;
    }
    flock($fp, LOCK_EX);
    $now = time();
    $hits = json_decode((string) stream_get_contents($fp), true);
    $hits = array_values(array_filter(is_array($hits) ? $hits : [],
        static fn ($t) => is_int($t) && $t > $now - $window));
    $limited = count($hits) >= $max;
    if (! $limited) {
        $hits[] = $now;
    }
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($hits));
    flock($fp, LOCK_UN);
    fclose($fp);

    return $limited;
}

$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
if (rate_limited(
    (string) ($cfg['storage_dir'] ?? sys_get_temp_dir().'/rsg-demo'),
    $ip,
    (int) ($cfg['rate_limit_max'] ?? 5),
    (int) ($cfg['rate_limit_window'] ?? 3600)
)) {
    respond(429, ['ok' => false, 'error' => 'rate']);
}

/* ---------- Telegram message ---------- */
function h(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

try {
    $tz = new DateTimeZone((string) ($cfg['timezone'] ?? 'Asia/Tashkent'));
} catch (Exception $e) {
    $tz = new DateTimeZone('UTC');
}
$time = (new DateTime('now', $tz))->format('d.m.Y H:i');

$lines = [
    '<b>🆕 Demo request · soft.rsg.uz</b>',
    '',
    '<b>Name:</b> '.h($name),
    '<b>Phone:</b> '.h($phone),
    '<b>Company:</b> '.h($company !== '' ? $company : '—'),
    '<b>Stores:</b> '.h($stores !== '' ? $stores : '—'),
    '<b>Language:</b> '.$lang,
];
if ($message !== '') {
    $lines[] = '';
    $lines[] = '<b>Message:</b>';
    $lines[] = h($message);
}
$lines[] = '';
$lines[] = '🕒 '.$time;
$text = implode("\n", $lines);

function tg_send(string $token, string $chatId, string $text): bool
{
    $url = 'https://api.telegram.org/bot'.$token.'/sendMessage';
    $body = http_build_query([
        'chat_id' => $chatId,
        'text' => $text,
        'parse_mode' => 'HTML',
        'disable_web_page_preview' => 'true',
    ]);

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
        ]);
        $res = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
    } else {
        $ctx = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => $body,
            'timeout' => 10,
            'ignore_errors' => true,
        ]]);
        $res = @file_get_contents($url, false, $ctx);
        $err = $res === false ? 'HTTP request failed' : '';
    }

    if (! is_string($res) || $res === '') {
        error_log('demo.php: Telegram request failed: '.$err);

        return false;
    }
    $json = json_decode($res, true);
    if (empty($json['ok'])) {
        error_log('demo.php: Telegram error: '.($json['description'] ?? $res));

        return false;
    }

    return true;
}

$sent = 0;
foreach ($chatIds as $chatId) {
    if (tg_send($token, $chatId, $text)) {
        $sent++;
    }
}

if ($sent === 0) {
    respond(502, ['ok' => false, 'error' => 'send']);
}
respond(200, ['ok' => true]);
