<?php
/**
 * router.php — Front Controller & Strict Whitelist Route Dispatcher
 * Good Life Parepare
 * 
 * Mengamankan seluruh sistem dengan membatasi akses hanya ke rute publik
 * dan dashboard admin yang sah. Menutup rapat akses langsung ke struktur file internal,
 * folder database, data rahasia JSON/SQL, file konfigurasi, dan file tersembunyi.
 */

$rawUri = $_SERVER['REQUEST_URI'] ?? '/';
$uri = parse_url($rawUri, PHP_URL_PATH) ?: '/';
$root = __DIR__;

require_once $root . '/backend/bootstrap.php';

// -------------------------------------------------------------
// 1. KEAMANAN DASAR: Blokir Path Traversal & File Tersembunyi
// -------------------------------------------------------------
if (strpos($rawUri, '..') !== false || stripos($rawUri, '%2e%2e') !== false || strpos($uri, '..') !== false || strpos($uri, '/.') !== false) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Akses ditolak: Karakter atau path traversal tidak diizinkan.'], JSON_UNESCAPED_SLASHES);
    exit;
}

// Blokir mutlak pola resource sensitif/internal
$blockedPatterns = [
    '/router.php',
    '/data/',
    '/database-backups/',
    '/backend/database/',
    '/backend/includes/',
    '/backend/admin/includes/',
    '/backend/bootstrap.php',
    '/composer.json',
    '/composer.lock',
    '/package.json',
    '/.env',
    'config.local.php',
    '.sql'
];

foreach ($blockedPatterns as $pattern) {
    if (stripos($uri, $pattern) !== false) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Akses ditolak: Resource bersifat internal dan dilindungi.'], JSON_UNESCAPED_SLASHES);
        exit;
    }
}

// -------------------------------------------------------------
// 2. WHITELIST ASSET STATIS
// Hanya file dari /assets/, /frontend/assets/, /service-worker.js, /favicon.ico
// -------------------------------------------------------------
$allowedStaticPrefixes = [
    '/assets/',
    '/frontend/assets/'
];
$allowedStaticFiles = [
    '/service-worker.js',
    '/favicon.ico',
    '/manifest.json',
    '/admin/includes/notifications.js'
];

$isStaticRequest = false;
foreach ($allowedStaticPrefixes as $prefix) {
    if (strpos($uri, $prefix) === 0) {
        $isStaticRequest = true;
        break;
    }
}
if (!$isStaticRequest && in_array($uri, $allowedStaticFiles, true)) {
    $isStaticRequest = true;
}

if ($isStaticRequest) {
    $filePath = null;
    if ($uri === '/admin/includes/notifications.js' && file_exists($root . '/backend/admin/includes/notifications.js')) {
        $filePath = $root . '/backend/admin/includes/notifications.js';
    } elseif (file_exists($root . $uri) && is_file($root . $uri)) {
        $filePath = $root . $uri;
    } elseif (strpos($uri, '/frontend/') === 0 && file_exists($root . $uri) && is_file($root . $uri)) {
        $filePath = $root . $uri;
    } elseif (file_exists($root . '/frontend' . $uri) && is_file($root . '/frontend' . $uri)) {
        $filePath = $root . '/frontend' . $uri;
    }

    if ($filePath) {
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $baseName = strtolower(basename($filePath));
        // Blokir jika mencoba mengakses file PHP atau file QRIS statis pribadi lewat jalur statis
        if ($ext === 'php' || strpos($baseName, 'qris') !== false) {
            http_response_code(403);
            exit('Akses ditolak.');
        }

        $mimeTypes = [
            'css'   => 'text/css; charset=utf-8',
            'js'    => 'application/javascript; charset=utf-8',
            'json'  => 'application/json; charset=utf-8',
            'png'   => 'image/png',
            'jpg'   => 'image/jpeg',
            'jpeg'  => 'image/jpeg',
            'webp'  => 'image/webp',
            'gif'   => 'image/gif',
            'svg'   => 'image/svg+xml',
            'ico'   => 'image/x-icon',
            'woff'  => 'font/woff',
            'woff2' => 'font/woff2',
            'ttf'   => 'font/ttf',
            'mp3'   => 'audio/mpeg'
        ];

        if (isset($mimeTypes[$ext])) {
            header('Content-Type: ' . $mimeTypes[$ext]);
        }
        header('Cache-Control: public, max-age=86400');
        readfile($filePath);
        exit;
    }
}

// -------------------------------------------------------------
// 3. MEDIA STREAMING HANDLER
// -------------------------------------------------------------
if ($uri === '/media.php') {
    require $root . '/frontend/media.php';
    exit;
}

// -------------------------------------------------------------
// 4. WHITELIST CUSTOMER API (/api/*)
// -------------------------------------------------------------
$allowedCustomerApis = [
    '/api/captcha.php'           => '/backend/api/captcha.php',
    '/api/verify_captcha.php'    => '/backend/api/verify_captcha.php',
    '/api/regenerate_qris.php'   => '/backend/api/regenerate_qris.php',
    '/api/start_checkout.php'    => '/backend/api/start_checkout.php',
    '/api/submit_order.php'      => '/backend/api/submit_order.php',
    '/api/check_order.php'       => '/backend/api/check_order.php',
    '/api/qris_status.php'       => '/backend/api/qris_status.php',
    '/api/submit_review.php'     => '/backend/api/submit_review.php',
    '/api/submit_support.php'    => '/backend/api/submit_support.php',
];

if (isset($allowedCustomerApis[$uri])) {
    $targetFile = $root . $allowedCustomerApis[$uri];
    if (file_exists($targetFile)) {
        require $targetFile;
        exit;
    }
}

// -------------------------------------------------------------
// 5. WHITELIST ADMIN PANEL & ADMIN API (/admin/*)
// -------------------------------------------------------------
$allowedAdminRoutes = [
    // Halaman Dashboard & Auth Admin
    '/admin'                             => '/backend/admin/index.php',
    '/admin/'                            => '/backend/admin/index.php',
    '/admin/index.php'                   => '/backend/admin/index.php',
    '/admin/login.php'                   => '/backend/admin/login.php',
    '/admin/menu.php'                    => '/backend/admin/menu.php',
    '/admin/pesanan.php'                 => '/backend/admin/pesanan.php',
    '/admin/statistik.php'               => '/backend/admin/statistik.php',
    '/admin/pengaturan.php'              => '/backend/admin/pengaturan.php',

    // Admin APIs
    '/admin/api/captcha.php'             => '/backend/admin/api/captcha.php',
    '/admin/api/login.php'               => '/backend/admin/api/login.php',
    '/admin/api/logout.php'              => '/backend/admin/api/logout.php',
    '/admin/api/delete_menu.php'         => '/backend/admin/api/delete_menu.php',
    '/admin/api/manage_categories.php'   => '/backend/admin/api/manage_categories.php',
    '/admin/api/orders.php'              => '/backend/admin/api/orders.php',
    '/admin/api/push_config.php'         => '/backend/admin/api/push_config.php',
    '/admin/api/push_subscription.php'   => '/backend/admin/api/push_subscription.php',
    '/admin/api/save_menu.php'           => '/backend/admin/api/save_menu.php',
    '/admin/api/save_push_subscription.php' => '/backend/admin/api/save_push_subscription.php',
    '/admin/api/save_settings.php'       => '/backend/admin/api/save_settings.php',
    '/admin/api/update_cash_acceptance.php' => '/backend/admin/api/update_cash_acceptance.php',
    '/admin/api/update_status.php'       => '/backend/admin/api/update_status.php',
    '/admin/api/update_store_status.php' => '/backend/admin/api/update_store_status.php',
    '/admin/api/update_support_status.php' => '/backend/admin/api/update_support_status.php',
];

if (isset($allowedAdminRoutes[$uri])) {
    $targetFile = $root . $allowedAdminRoutes[$uri];
    if (file_exists($targetFile)) {
        require $targetFile;
        exit;
    }
}

// Redirect ramah untuk alias login & admin
if ($uri === '/login' || $uri === '/login.php') {
    header('Location: /admin/login.php', true, 302);
    exit;
}
if ($uri === '/dashboard') {
    header('Location: /admin', true, 302);
    exit;
}

// -------------------------------------------------------------
// 6. WHITELIST CUSTOMER PAGES (Frontend)
// -------------------------------------------------------------
$allowedPages = [
    '/'               => '/frontend/pages/beranda.php',
    '/beranda.php'    => '/frontend/pages/beranda.php',
    '/pesan.php'      => '/frontend/pages/pesan.php',
    '/pembayaran.php' => '/frontend/pages/pembayaran.php',
    '/faq.php'        => '/frontend/pages/faq.php',
    '/support.php'    => '/frontend/pages/support.php',
];

if (isset($allowedPages[$uri])) {
    $targetFile = $root . $allowedPages[$uri];
    if (file_exists($targetFile)) {
        goodlife_db_record_visit($uri);
        require $targetFile;
        exit;
    }
}

// -------------------------------------------------------------
// 7. DEFAULT: 404 NOT FOUND (Akses ke rute yang tidak terdaftar)
// -------------------------------------------------------------
http_response_code(404);
if (strpos($uri, '/api/') === 0 || strpos($uri, '/admin/api/') === 0) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Endpoint tidak ditemukan.'], JSON_UNESCAPED_SLASHES);
    exit;
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>404 — Halaman Tidak Ditemukan</title>
  <style>
    body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #FAFDF7; color: #16321F; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 1.5rem; box-sizing: border-box; }
    .card { background: #fff; padding: 2.5rem; border-radius: 16px; border: 1px solid #E2E8E3; max-width: 440px; text-align: center; box-shadow: 0 10px 30px rgba(22,50,31,0.06); }
    h1 { font-size: 3rem; margin: 0 0 0.5rem; color: #16321F; }
    p { color: #5B685F; margin: 0 0 1.5rem; line-height: 1.5; }
    a { display: inline-block; background: #234A2E; color: #fff; text-decoration: none; padding: 0.75rem 1.5rem; border-radius: 8px; font-weight: 600; }
  </style>
</head>
<body>
  <div class="card">
    <h1>404</h1>
    <p>Halaman atau resource yang Anda tuju tidak ditemukan atau tidak tersedia.</p>
    <a href="/">Kembali ke Beranda</a>
  </div>
</body>
</html>
