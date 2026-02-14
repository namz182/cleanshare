<?php
// ─── Load Functions ────────────────────────────────────────────────────────
require_once __DIR__ . '/functions/cleaner.php';
require_once __DIR__ . '/functions/telegram.php';

// ─── Tracking Parameters Database (Security Warning List) ─────────────────
$TRACKING_PARAMS = [
    // Facebook / Meta
    'fbclid', 'fb_action_ids', 'fb_action_types', 'fb_ref', 'fb_source',
    // Instagram
    'igshid', 'igsh', 'ig_rid', 'ig_cache_key', 'ig_web_copy_link',
    // TikTok
    'ttclid', 'tt_medium', 'tt_content', '_r',
    'utm_swipe', '_ga', 'fbaid', 'mkt_tok', 'mtm_source', 'mtm_medium', 'mtm_campaign',
    // Twitter / X
    'twclid', 'twsrc', 'twgr', 'twcamp', 'ref_src', 'ref_url',
    // LinkedIn
    'li_fat_id', 'lipi', 'trk', 'trkInfo',
    // Snapchat
    'ScCid', 'sc_channel', 'sc_campaign',
    // Pinterest
    'epik',
    // Spotify
    'si', 'context',
    // Youtube
   'si', 'feature', 'gclid', 'igshid', 'mc_cid', 'mc_eid', 'mkt_tok', 'referrer', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content',
];

// ─── Handle AJAX / API Request ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['url'])) {
    header('Content-Type: application/json; charset=utf-8');
    $result = cleanUrl($_POST['url'], $TRACKING_PARAMS);
    
    // Send analytics to Telegram if trackers detected
    if (!empty($result['hasTrackers'])) {
        sendTelegramAnalytics($result);
    }
    
    echo json_encode($result);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>CleanShare | Remove Tracking From URLs</title>
    <meta name="description" content="Strip hidden trackers from Instagram, Facebook, TikTok, and other social media links. Free, private, and instant URL cleaning." />
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/favicon/favicon-96x96.png" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="assets/favicon/favicon.svg" />
    <link rel="shortcut icon" href="assets/favicon/favicon.ico" />
    <link rel="apple-touch-icon" sizes="180x180" href="assets/favicon/apple-touch-icon.png" />
    
    <!-- PWA Manifest -->
    <link rel="manifest" href="manifest.json" />
    <meta name="theme-color" content="#101622" />
    <meta name="apple-mobile-web-app-capable" content="yes" />
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent" />
    <meta name="apple-mobile-web-app-title" content="CleanShare" />

    <!-- Open Graph -->
    <meta property="og:title" content="CleanShare | Remove Tracking From URLs" />
    <meta property="og:description" content="Strip hidden trackers from any link in one click. Free and private." />
    <meta property="og:type" content="website" />
    <meta property="og:image" content="/assets/img/brand.png" />
    <meta property="og:image:alt" content="CleanShare - Remove tracking from URLs" />

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet" />

    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />

    <link rel="stylesheet" href="assets/css/style.css" />
</head>

<body>

    <nav>
        <div class="nav-inner">
            <div></div>
            <a class="nav-logo" href="/" aria-label="CleanShare Home">
                <img src="assets/img/brand.png" alt="Logo" width="40" height="40">
                <span>CleanShare</span>
            </a>
            <div class="nav-why">
                <a href="#" id="nav-why-btn" aria-label="Why should I clean links?">
                    <i class="fa-solid fa-circle-question"></i>
                    <span>Why?</span>
                </a>
            </div>
        </div>
    </nav>

    <div id="why-page" role="dialog" aria-modal="true" aria-label="Why clean links?">
        <div class="why-inner">
            <div class="why-nav">
                <button class="btn-back" id="why-back-btn">
                    <i class="fa-solid fa-arrow-left"></i>
                    Back
                </button>
            </div>

            <div class="why-hero">
                <div class="hero-icon">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </div>
                <h2>What's hidden in your link?</h2>
                <p>When you copy a link from apps like Instagram or Facebook, a hidden tracking ID is added. This lets companies monitor who you sent it to, when they clicked, and map your social connections</p>
            </div>

            <div class="url-compare" aria-label="Before and after URL comparison">
                <div class="url-compare-row">
                    <div class="url-compare-label before"><i class="fa-solid fa-xmark" style="margin-right:4px"></i>Before — what you actually copy</div>
                    <div class="url-compare-value">
                        <span class="base">instagram.com/p/ABC123/</span><span class="tracker">?igshid=MzRlODBiNWFlZA%3D%3D&amp;utm_source=ig_web_copy_link&amp;fbclid=IwAR0x1a2b3c4d</span>
                    </div>
                </div>
                <div class="url-compare-row">
                    <div class="url-compare-label after"><i class="fa-solid fa-check" style="margin-right:4px"></i>After LinkClean</div>
                    <div class="url-compare-value">
                        <span class="clean">instagram.com/p/ABC123/</span>
                    </div>
                </div>
            </div>

            <div class="why-section">
                <h3><i class="fa-solid fa-triangle-exclamation"></i> Why does it matter?</h3>
                <div class="impact-list">
                    <div class="impact-item">
                        <div class="impact-icon red"><i class="fa-solid fa-eye"></i></div>
                        <div class="impact-text">
                            <h4>You're being watched, silently</h4>
                            <p>Tracking IDs report back to the platform the moment someone clicks your link — even if you sent it privately on WhatsApp, Signal, or Telegram.</p>
                        </div>
                    </div>
                    <div class="impact-item">
                        <div class="impact-icon amber"><i class="fa-solid fa-diagram-project"></i></div>
                        <div class="impact-text">
                            <h4>Your social graph is mapped</h4>
                            <p>By tying who you share with to who clicks, platforms build a detailed map of your relationships — without your knowledge or consent.</p>
                        </div>
                    </div>
                </div>
            </div>


            <div class="trust-box">
                <i class="fa-solid fa-shield-halved"></i>
                <div>
                    <h4>Your privacy is guaranteed</h4>
                    <p>CleanShare lets you remove tracking IDs from URLs</p>
                </div>
            </div>

            <button class="btn-got-it" id="why-got-it-btn">
                <i class="fa-solid fa-check"></i>
                Got it — take me back
            </button>
        </div>
    </div>

    <main>
        <div class="hero">
            <h1>Remove tracking.<br><span class="accent">From every URL.</span></h1>
            <p>Paste any link to strip hidden trackers from Instagram, Facebook, TikTok, and more social platforms.</p>
            <div class="install-banner" id="install-banner">
                <i class="fa-solid fa-download"></i>
                <span>Install CleanShare as an app</span>
                <i class="fa-solid fa-chevron-right" style="font-size:11px; margin-left:2px;"></i>
            </div>
        </div>

        <div class="input-wrap">
            <div class="input-glow"></div>
            <div class="input-box">
                <div class="input-field-wrap">
                    <i class="fa-solid fa-link"></i>
                    <input
                        type="url"
                        id="url-input"
                        placeholder="Paste your URL here…"
                        autocomplete="off"
                        autocorrect="off"
                        autocapitalize="off"
                        spellcheck="false"
                        aria-label="URL to clean" />
                </div>
                <button class="btn-clean" id="btn-clean" type="button" aria-label="Clean this link">
                    <span class="loader"></span>
                    <i class="fa-solid fa-broom btn-icon"></i>
                    <span class="btn-label">Clean Link</span>
                </button>
            </div>
        </div>

        <div class="progress-bar" id="progress-bar">
            <div class="progress-fill" id="progress-fill"></div>
        </div>

        <div class="error-card hidden" id="error-card">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span id="error-msg">Something went wrong.</span>
        </div>

        <div class="result-card" id="result-card">
            <div class="result-header">
                <div class="result-header-left">
                    <i class="fa-solid fa-circle-check"></i>
                    <span id="result-title">Link cleaned</span>
                </div>
                <span class="badge" id="result-badge"></span>
            </div>

            <div class="result-body">
                <div class="url-block">
                    <label>Original URL</label>
                    <div class="url-original" id="url-original"></div>
                </div>
                <div class="url-block">
                    <label>Cleaned URL</label>
                    <div class="url-clean-row">
                        <div class="url-clean-text" id="url-clean" tabindex="0" role="textbox" aria-readonly="true" aria-label="Cleaned URL"></div>
                        <button class="btn-copy" id="btn-copy" aria-label="Copy cleaned link">
                            <i class="fa-regular fa-copy"></i>
                            <span>Copy</span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="params-section" id="params-section">
                <div class="params-toggle" id="params-toggle" role="button" tabindex="0" aria-expanded="false">
                    <div class="params-toggle-left">
                        <i class="fa-solid fa-trash-can"></i>
                        <span id="params-count-label">0 tracking parameters removed</span>
                    </div>
                    <div class="params-toggle-right">
                        <i class="fa-solid fa-chevron-down"></i>
                    </div>
                </div>
                <div class="params-list" id="params-list" aria-label="Removed tracking parameters"></div>
            </div>
        </div>
    </main>

    <footer>
        <div class="footer">
            <a class="nav-logo" href="/" aria-label="CleanShare Home">
                <img src="assets/img/brand.png" alt="Logo" width="40" height="40">
                <span>CleanShare</span>
            </a>
            <p>A product of <a href="https://michotech.me" target="_blank" rel="noopener noreferrer"><strong>Micho Technologies</strong></a></p>
        </div>
    </footer>

    <script src="assets/js/app.js"></script>
    <script>
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('sw.js').catch(() => {});
        }
    </script>
</body>

</html>