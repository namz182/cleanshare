<?php
/**
 * URL Cleaning Function
 * Removes all query parameters (everything after "?")
 */

function cleanUrl(string $rawUrl, array $trackingParams = []): array
{
    $rawUrl = trim($rawUrl);

    // Attempt to add scheme if missing
    if (!preg_match('#^https?://#i', $rawUrl)) {
        $rawUrl = 'https://' . $rawUrl;
    }

    $parsed = parse_url($rawUrl);
    if (!$parsed || empty($parsed['host'])) {
        return ['error' => 'Invalid URL — could not parse host.'];
    }

    $removed = [];
    $trackersFound = [];

    // Check what was removed and identify tracking parameters
    if (!empty($parsed['query'])) {
        parse_str($parsed['query'], $queryParams);

        foreach ($queryParams as $key => $value) {
            $removed[$key] = $value;
            
            // Check if this is a known tracking parameter
            $keyLower = strtolower($key);
            if (in_array($keyLower, array_map('strtolower', $trackingParams))) {
                $trackersFound[$key] = $value;
            }
        }
    }

    // Rebuild clean URL (without any query parameters)
    $cleanUrl  = ($parsed['scheme'] ?? 'https') . '://';
    $cleanUrl .= ($parsed['user'] ?? '') ? ($parsed['user'] . ':' . ($parsed['pass'] ?? '') . '@') : '';
    $cleanUrl .= $parsed['host'];
    $cleanUrl .= isset($parsed['port']) ? (':' . $parsed['port']) : '';
    $cleanUrl .= $parsed['path'] ?? '/';
    
    // Keep fragment (everything after #)
    if (!empty($parsed['fragment'])) {
        $cleanUrl .= '#' . $parsed['fragment'];
    }

    return [
        'original' => $rawUrl,
        'clean'    => $cleanUrl,
        'removed'  => $removed,
        'trackers' => $trackersFound,
        'count'    => count($removed),
        'trackersCount' => count($trackersFound),
        'hasTrackers' => !empty($trackersFound),
    ];
}
