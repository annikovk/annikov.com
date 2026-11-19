<?php
/**
 * Telegram fallback alert endpoint for finist.club
 *
 * When the RU server cannot reach Telegram API directly,
 * it POSTs here and this script sends the alert from EU.
 *
 * POST /apps/finist-alert/notify.php
 * Body: JSON {"secret": "...", "message": "...", "thread": "1534"}
 *
 * The admin chat is a forum, and its General topic belongs to another bot
 * (tg-manager), so alerts must name a topic. `thread` is the forum topic the
 * sender meant (finist.club's watchdog passes the one it would have used
 * itself); without it, config's `thread_id`; without that, no topic.
 */

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$config = require __DIR__ . '/config.php';

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || empty($input['secret']) || empty($input['message'])) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Bad request']);
    exit;
}

if (!hash_equals($config['secret'], $input['secret'])) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Forbidden']);
    exit;
}

// Rate limit: max 10 requests per hour
$rate_file = sys_get_temp_dir() . '/finist_alert_rate.json';
$now = time();
$window = 3600;
$max_requests = 10;

$timestamps = [];
if (file_exists($rate_file)) {
    $timestamps = json_decode(file_get_contents($rate_file), true) ?: [];
    $timestamps = array_filter($timestamps, fn($ts) => $ts > $now - $window);
}
if (count($timestamps) >= $max_requests) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'Rate limited']);
    exit;
}
$timestamps[] = $now;
file_put_contents($rate_file, json_encode(array_values($timestamps)));

// Send to Telegram
$text = "🌐 <b>annikov.com (EU)</b>\n\n" . htmlspecialchars($input['message']);
$fields = [
    'chat_id'    => $config['chat_id'],
    'text'       => $text,
    'parse_mode' => 'HTML',
];
$thread = (string)($input['thread'] ?? $config['thread_id'] ?? '');
if ($thread !== '' && ctype_digit($thread)) {
    $fields['message_thread_id'] = (int)$thread;
}
$payload = json_encode($fields);

$ctx = stream_context_create([
    'http' => [
        'method'  => 'POST',
        'header'  => "Content-Type: application/json\r\n",
        'content' => $payload,
        'timeout' => 10,
    ],
]);

$url = "https://api.telegram.org/bot{$config['bot_token']}/sendMessage";
$result = @file_get_contents($url, false, $ctx);

if ($result === false) {
    http_response_code(502);
    echo json_encode(['ok' => false, 'error' => 'Telegram API unreachable from EU']);
    exit;
}

echo json_encode(['ok' => true]);
