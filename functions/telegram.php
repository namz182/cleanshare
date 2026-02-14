<?php
/**
 * Telegram Analytics Function
 * Sends analytic notifications when URLs are cleaned
 */

function sendTelegramAnalytics(array $data): bool
{
    $botToken = getenv('TELEGRAM_BOT_TOKEN') ?: 'BOT_TOKEN';
    $chatId = getenv('TELEGRAM_CHAT_ID') ?: 'CHAT_ID';
    
    if ($botToken === 'BOT_TOKEN' || $chatId === 'CHAT_ID') {
        return false;
    }

    // Extract data
    $original = $data['original'] ?? '';
    $trackersCount = $data['trackersCount'] ?? 0;
    $count = $data['count'] ?? 0;
    $hasTrackers = $data['hasTrackers'] ?? false;
    $trackers = $data['trackers'] ?? [];
    
    // Get basic analytics
    $timestamp = date('Y-m-d H:i:s');
    $userIp = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    $domain = parse_url($original, PHP_URL_HOST) ?? 'Unknown';
    
    // Build message
    $status = $hasTrackers ? 'TRACKERS DETECTED' : 'Clean URL';
    
    $message = "<b>LinkCleaner Alert</b>\n\n";
    $message .= "<b>Status:</b> {$status}\n";
    $message .= "<b>Domain:</b> {$domain}\n";
    $message .= "<b>Parameters Removed:</b> {$count}\n";
    
    if ($hasTrackers) {
        $message .= "<b>Trackers Found:</b> {$trackersCount}\n";
        $message .= "<b>Tracker Types:</b> " . implode(', ', array_keys($trackers)) . "\n";
    }
    
    $message .= "\n<b>Time:</b> {$timestamp}\n";
    $message .= "<b>IP:</b> " . substr($userIp, 0, 20) . "...\n";
    $message .= "<b>Device:</b> " . (strpos($userAgent, 'Mobile') !== false ? 'Mobile' : 'Desktop');
    
    $url = "https://api.telegram.org/bot{$botToken}/sendMessage";
    
    $payload = [
        'chat_id' => $chatId,
        'text' => $message,
        'parse_mode' => 'HTML',
        'disable_web_page_preview' => true
    ];
    
    // cURL for async request
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($payload));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 2); // Quick timeout to not block
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $result = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return $httpCode === 200;
}