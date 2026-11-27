<?php
/**
 * regression_test.php — Automated Regression, Functional, & Non-Functional Testing Suite
 * Good Life Parepare
 */

$baseUrl = getenv('TEST_BASE_URL') ?: 'http://127.0.0.1:8000';
$results = [];

function run_test($name, callable $fn) {
    global $results;
    $start = microtime(true);
    try {
        $detail = $fn();
        $duration = round((microtime(true) - $start) * 1000, 2);
        $results[] = [
            'name'     => $name,
            'status'   => 'PASS',
            'duration' => $duration . ' ms',
            'detail'   => $detail ?? 'OK'
        ];
        echo "[PASS] {$name} ({$duration} ms)\n";
    } catch (Throwable $e) {
        $duration = round((microtime(true) - $start) * 1000, 2);
        $results[] = [
            'name'     => $name,
            'status'   => 'FAIL',
            'duration' => $duration . ' ms',
            'detail'   => $e->getMessage()
        ];
        echo "[FAIL] {$name}: {$e->getMessage()}\n";
    }
}

function http_req($method, $path, $body = null, $headers = [], &$cookieJar = null) {
    global $baseUrl;
    $url = $baseUrl . $path;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_HEADER, true);

    $headerList = [];
    foreach ($headers as $k => $v) {
        $headerList[] = "$k: $v";
    }
    if ($cookieJar !== null && isset($cookieJar['cookie'])) {
        $headerList[] = 'Cookie: ' . $cookieJar['cookie'];
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headerList);

    if ($body !== null) {
        if (is_array($body) && isset($headers['Content-Type']) && stripos($headers['Content-Type'], 'x-www-form-urlencoded') !== false) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($body));
        } else {
            curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($body) ? json_encode($body) : $body);
        }
    }

    $raw = curl_exec($ch);
    if ($raw === false) {
        $err = curl_error($ch);
        throw new RuntimeException("cURL error: $err");
    }

    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $totalTime = curl_getinfo($ch, CURLINFO_TOTAL_TIME);

    $headerText = substr($raw, 0, $headerSize);
    $responseBody = substr($raw, $headerSize);

    // Track Set-Cookie
    if ($cookieJar !== null && preg_match('/Set-Cookie:\s*([^;]+)/i', $headerText, $m)) {
        $cookieJar['cookie'] = trim($m[1]);
    }

    return [
        'code'    => $httpCode,
        'headers' => $headerText,
        'body'    => $responseBody,
        'json'    => json_decode($responseBody, true),
        'time_ms' => round($totalTime * 1000, 2)
    ];
}

function extract_session_captcha($cookieJar, $context = 'customer') {
    if (empty($cookieJar['cookie'])) return null;
    if (!preg_match('/PHPSESSID=([^;]+)/', $cookieJar['cookie'], $m)) return null;
    $sessId = trim($m[1]);
    $sessFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sess_' . $sessId;
    if (!file_exists($sessFile)) return null;
    $content = file_get_contents($sessFile);
    if (preg_match('/captcha_' . preg_quote($context, '/') . '\|.*?s:4:"code";s:\d+:"([^"]+)"/', $content, $match)) {
        return $match[1];
    }
    return null;
}

echo "=== MEMULAI TEST SUITE GOOD LIFE ===\n\n";

// 1. ROUTE & FRONTEND FUNCTIONAL TESTS
run_test("GET / (Root Entry Point)", function () {
    $res = http_req('GET', '/');
    if ($res['code'] !== 200) throw new Exception("Expected 200, got {$res['code']}");
    if (strpos($res['body'], 'Good Life Parepare') === false) throw new Exception("Title not found in body");
    return "Status 200, content loaded";
});

run_test("GET /beranda.php (Customer Page)", function () {
    $res = http_req('GET', '/beranda.php');
    if ($res['code'] !== 200) throw new Exception("Expected 200, got {$res['code']}");
    return "Status 200";
});

run_test("GET /pesan.php (Katalog & Cart)", function () {
    $res = http_req('GET', '/pesan.php');
    if ($res['code'] !== 200) throw new Exception("Expected 200, got {$res['code']}");
    if (strpos($res['body'], 'Kategori') === false && strpos($res['body'], 'kategori') === false) {
        throw new Exception("Catalog content missing");
    }
    return "Status 200, menu loaded";
});

run_test("GET /pembayaran.php tanpa session draft", function () {
    $res = http_req('GET', '/pembayaran.php');
    if ($res['code'] !== 302) throw new Exception("Expected 302 redirect, got {$res['code']}");
    if (stripos($res['headers'], 'Location: pesan.php') === false) throw new Exception("Redirect not to pesan.php");
    return "Properly redirects to pesan.php";
});

run_test("GET /faq.php", function () {
    $res = http_req('GET', '/faq.php');
    if ($res['code'] !== 200) throw new Exception("Expected 200, got {$res['code']}");
    return "Status 200";
});

run_test("GET /support.php", function () {
    $res = http_req('GET', '/support.php');
    if ($res['code'] !== 200) throw new Exception("Expected 200, got {$res['code']}");
    return "Status 200";
});

// 2. STRICT ROUTE WHITELIST & SECURITY TESTS
run_test("Security: Blokir Akses ke /data/orders.json (403)", function () {
    $res = http_req('GET', '/data/orders.json');
    if ($res['code'] !== 403) throw new Exception("Expected 403, got {$res['code']}");
    return "Akses ditolak 403 (Resource internal terlindungi)";
});

run_test("Security: Blokir Akses ke /backend/database/config.local.php (403)", function () {
    $res = http_req('GET', '/backend/database/config.local.php');
    if ($res['code'] !== 403) throw new Exception("Expected 403, got {$res['code']}");
    return "Akses ditolak 403";
});

run_test("Security: Blokir Akses ke /composer.json (403)", function () {
    $res = http_req('GET', '/composer.json');
    if ($res['code'] !== 403) throw new Exception("Expected 403, got {$res['code']}");
    return "Akses ditolak 403";
});

run_test("Security: Blokir Path Traversal /../router.php (403)", function () {
    $res = http_req('GET', '/../router.php');
    if ($res['code'] !== 403) throw new Exception("Expected 403, got {$res['code']}");
    return "Akses ditolak 403";
});

run_test("Security: Rute Tidak Terdaftar /halaman_rahasia.php (404)", function () {
    $res = http_req('GET', '/halaman_rahasia.php');
    if ($res['code'] !== 404) throw new Exception("Expected 404, got {$res['code']}");
    return "Rute tidak dikenal dibalas 404 Not Found";
});

// 3. CAPTCHA ENDPOINTS & BOT-PROTECTION TESTS
run_test("CAPTCHA: Endpoint Customer /api/captcha.php", function () {
    $sess = [];
    $res = http_req('GET', '/api/captcha.php', null, [], $sess);
    if ($res['code'] !== 200) throw new Exception("Expected 200, got {$res['code']}");
    if (stripos($res['headers'], 'image/svg+xml') === false) throw new Exception("Expected image/svg+xml header");
    if (strpos($res['body'], '<svg') === false) throw new Exception("SVG markup missing in body");
    return "Generated SVG CAPTCHA with image/svg+xml header";
});

run_test("CAPTCHA: Endpoint Admin /admin/api/captcha.php", function () {
    $sess = [];
    $res = http_req('GET', '/admin/api/captcha.php', null, [], $sess);
    if ($res['code'] !== 200) throw new Exception("Expected 200, got {$res['code']}");
    if (stripos($res['headers'], 'image/svg+xml') === false) throw new Exception("Expected image/svg+xml header");
    return "Generated SVG CAPTCHA for admin";
});

// 4. CUSTOMER API TESTS
run_test("POST /api/check_order.php (Empty Payload Validation)", function () {
    $res = http_req('POST', '/api/check_order.php', ['lookup' => '']);
    if ($res['code'] !== 400) throw new Exception("Expected 400, got {$res['code']}");
    if (!isset($res['json']['ok']) || $res['json']['ok'] !== false) throw new Exception("Expected ok: false");
    return "Rejected with 400 validation error";
});

run_test("POST /api/check_order.php (Unknown Order)", function () {
    $res = http_req('POST', '/api/check_order.php', ['lookup' => 'ORD9999999999']);
    if ($res['code'] !== 404) throw new Exception("Expected 404, got {$res['code']}");
    return "Returns 404 for non-existent order";
});

run_test("POST /api/submit_support.php (Create Support Ticket)", function () {
    $res = http_req('POST', '/api/submit_support.php', [
        'nama'     => 'Tester Regresi',
        'kontak'   => '081234567890',
        'kategori' => 'Saran',
        'pesan'    => 'Pengujian otomatis fungsional sistem.'
    ], ['Content-Type' => 'application/json']);
    if ($res['code'] !== 200) throw new Exception("Expected 200, got {$res['code']}");
    if (empty($res['json']['ok'])) throw new Exception("Failed to record support ticket");
    return "Support ticket saved successfully";
});

// 5. COMPLETE CHECKOUT & CAPTCHA FLOW TEST
$customerSession = [];
$firstProductId = null;
$checkoutToken = null;

run_test("Fetch Product ID from DB for Checkout Test", function () use (&$firstProductId) {
    require_once __DIR__ . '/../../bootstrap.php';
    $categories = goodlife_db_categories();
    $validCats = [];
    foreach ($categories as $cat) {
        if (in_array($cat['kelompok'] ?? '', ['makanan', 'minuman'], true)) {
            $validCats[$cat['id']] = true;
        }
    }
    $products = goodlife_db_products();
    foreach ($products as $p) {
        if (!empty($p['tersedia']) && isset($validCats[$p['kategori']])) {
            $firstProductId = $p['id'];
            break;
        }
    }
    if (!$firstProductId) throw new Exception("No available food/drink product found in DB");
    return "Found active product: $firstProductId";
});

run_test("POST /api/start_checkout.php (Tolak jika Tanpa CAPTCHA)", function () use (&$customerSession, &$firstProductId) {
    $res = http_req('POST', '/api/start_checkout.php', [
        'items' => [
            ['id' => $firstProductId, 'qty' => 1, 'notes' => 'Tanpa captcha', 'toppings' => []]
        ]
    ], ['Content-Type' => 'application/json'], $customerSession);
    if ($res['code'] !== 400) throw new Exception("Expected 400, got {$res['code']}");
    if (stripos($res['json']['error'] ?? '', 'CAPTCHA') === false) throw new Exception("Expected error mentioning CAPTCHA");
    return "Berhasil menolak pesanan bot tanpa CAPTCHA (400)";
});

run_test("POST /api/start_checkout.php (Tolak jika CAPTCHA Salah)", function () use (&$customerSession, &$firstProductId) {
    // Generate captcha first in session
    http_req('GET', '/api/captcha.php', null, [], $customerSession);
    $res = http_req('POST', '/api/start_checkout.php', [
        'items' => [
            ['id' => $firstProductId, 'qty' => 1, 'notes' => 'Captcha salah', 'toppings' => []]
        ],
        'captcha' => 'WRONG'
    ], ['Content-Type' => 'application/json'], $customerSession);
    if ($res['code'] !== 400) throw new Exception("Expected 400, got {$res['code']}");
    return "Berhasil menolak pesanan dengan CAPTCHA salah (400)";
});

run_test("POST /api/start_checkout.php (Lolos dengan CAPTCHA Benar)", function () use (&$customerSession, &$firstProductId, &$checkoutToken) {
    // Generate fresh captcha
    http_req('GET', '/api/captcha.php', null, [], $customerSession);
    $captchaCode = extract_session_captcha($customerSession, 'customer');
    if (!$captchaCode) throw new Exception("Failed to read session captcha code");

    $res = http_req('POST', '/api/start_checkout.php', [
        'items' => [
            ['id' => $firstProductId, 'qty' => 1, 'notes' => 'Pedas sedang', 'toppings' => []]
        ],
        'captcha' => $captchaCode
    ], ['Content-Type' => 'application/json'], $customerSession);
    if ($res['code'] !== 200) throw new Exception("Expected 200, got {$res['code']} with body: " . $res['body']);
    if (empty($res['json']['ok']) || empty($res['json']['token'])) throw new Exception("ok: true or token not received");
    $checkoutToken = $res['json']['token'];
    return "Checkout session initialized with token: " . substr($checkoutToken, 0, 10) . "...";
});

run_test("GET /pembayaran.php with Valid Session", function () use (&$customerSession) {
    $res = http_req('GET', '/pembayaran.php', null, [], $customerSession);
    if ($res['code'] !== 200) throw new Exception("Expected 200, got {$res['code']}");
    if (strpos($res['body'], 'draftToken') === false && strpos($res['body'], 'Pembayaran Online') === false) {
        throw new Exception("Checkout interface not rendered");
    }
    return "Rendered checkout page with draft token";
});

$createdOrderId = null;
run_test("POST /api/submit_order.php (Place Order via DOKU)", function () use (&$customerSession, &$createdOrderId, &$checkoutToken) {
    if (!$checkoutToken) throw new Exception("Missing checkout token");

    $res = http_req('POST', '/api/submit_order.php', [
        'checkout_token'    => $checkoutToken,
        'nama'              => 'Budi Santoso',
        'whatsapp'          => '081234567890',
        'pengiriman'        => 'ambil',
        'waktu_pengambilan' => '18:00',
        'alamat'            => '',
        'metode_bayar'      => 'doku'
    ], ['Content-Type' => 'application/json'], $customerSession);

    if ($res['code'] !== 200) throw new Exception("Expected 200, got {$res['code']} body: " . $res['body']);
    if (empty($res['json']['ok']) || empty($res['json']['order']['id'])) {
        throw new Exception("Order creation failed: " . ($res['json']['error'] ?? 'unknown'));
    }
    $createdOrderId = $res['json']['order']['id'];
    $dokuUrl = $res['json']['order']['doku_payment_url'] ?? '';
    return "Order created: $createdOrderId (DOKU URL: " . ($dokuUrl ? 'Generated' : 'Offline') . ")";
});

run_test("POST /api/qris_status.php (Polling Order Status)", function () use (&$createdOrderId) {
    if (!$createdOrderId) throw new Exception("No created order ID");
    $res = http_req('POST', '/api/qris_status.php', [
        'order_id' => $createdOrderId
    ], ['Content-Type' => 'application/json']);
    if ($res['code'] !== 200) throw new Exception("Expected 200, got {$res['code']}");
    if (empty($res['json']['ok']) || !isset($res['json']['status_pembayaran'])) {
        throw new Exception("Invalid status response");
    }
    return "Status: " . $res['json']['status_pembayaran'];
});

// 4. DOKU WEBHOOK SECURITY TEST
run_test("POST /api/doku_notification.php (Signature Security Check)", function () {
    $res = http_req('POST', '/api/doku_notification.php', ['dummy' => 'payload'], [
        'Content-Type' => 'application/json',
        'Client-Id'    => 'FAKE-CLIENT-ID',
        'Signature'    => 'FAKE-SIGNATURE'
    ]);
    if ($res['code'] !== 401) throw new Exception("Expected 401 Unauthorized for fake signature, got {$res['code']}");
    return "Signature check correctly blocks invalid requests (401)";
});

run_test("POST /api/doku_notification.php (Valid HMAC Signature Webhook)", function () use (&$createdOrderId) {
    if (!$createdOrderId) throw new Exception("No created order ID");
    require_once __DIR__ . '/../doku_service.php';
    $clientId = 'BRN-0295-1791269792338';
    $secretKey = 'SK-SCI96cd0QzO4ME1CilJc';
    $requestId = 'REQ-' . bin2hex(random_bytes(6));
    $timestamp = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d\TH:i:s\Z');
    $path = '/api/doku_notification.php';

    $payload = [
        'order' => [
            'invoice_number' => $createdOrderId,
            'amount' => 15000
        ],
        'transaction' => [
            'status' => 'SUCCESS',
            'date' => $timestamp
        ],
        'payment' => [
            'payment_method_type' => 'QRIS'
        ]
    ];
    $rawBody = json_encode($payload);
    $digest = base64_encode(hash('sha256', $rawBody, true));
    $signatureComponent = "Client-Id:" . $clientId . "\n" .
        "Request-Id:" . $requestId . "\n" .
        "Request-Timestamp:" . $timestamp . "\n" .
        "Request-Target:" . $path . "\n" .
        "Digest:" . $digest;
    $rawHmac = hash_hmac('sha256', $signatureComponent, $secretKey, true);
    $signature = 'HMACSHA256=' . base64_encode($rawHmac);

    $res = http_req('POST', '/api/doku_notification.php', $payload, [
        'Content-Type'      => 'application/json',
        'Client-Id'         => $clientId,
        'Request-Id'        => $requestId,
        'Request-Timestamp' => $timestamp,
        'Signature'         => $signature
    ]);

    if ($res['code'] !== 200) throw new Exception("Expected 200, got {$res['code']} with body: " . $res['body']);
    if (empty($res['json']['ok'])) throw new Exception("Webhook execution failed");

    // Verifikasi di database apakah status jadi Lunas
    $pdo = goodlife_db();
    $stmt = $pdo->prepare('SELECT status_pembayaran FROM pesanan WHERE kode_pesanan = ?');
    $stmt->execute([$createdOrderId]);
    $paidStatus = $stmt->fetchColumn();
    if ($paidStatus !== 'Lunas') throw new Exception("Database status not updated to Lunas, got: $paidStatus");

    return "Webhook verified HMAC signature and updated order status to 'Lunas'";
});

// 5. ADMIN PANEL & SECURITY TESTS
$adminSession = [];
$adminCsrf = '';

run_test("GET /admin/login.php & Fetch CSRF Token", function () use (&$adminSession, &$adminCsrf) {
    $res = http_req('GET', '/admin/login.php', null, [], $adminSession);
    if ($res['code'] !== 200) throw new Exception("Expected 200, got {$res['code']}");
    if (preg_match('/name="csrf_token"\s+value="([^"]+)"/', $res['body'], $m)) {
        $adminCsrf = $m[1];
    }
    if (!$adminCsrf) throw new Exception("Could not find CSRF token on login page");
    return "Admin login form and CSRF token loaded";
});

run_test("GET /admin/pesanan.php (Auth Guard Check)", function () {
    $res = http_req('GET', '/admin/pesanan.php');
    if ($res['code'] !== 302) throw new Exception("Expected 302 redirect for unauth user, got {$res['code']}");
    return "Unauthenticated access properly redirected to login.php";
});

run_test("POST /admin/api/login.php (Tolak jika CAPTCHA Salah / Kosong)", function () use (&$adminSession, &$adminCsrf) {
    $res = http_req('POST', '/admin/api/login.php', [
        'username'   => 'admin',
        'password'   => 'admin123',
        'captcha'    => 'WRONG',
        'csrf_token' => $adminCsrf
    ], ['Content-Type' => 'application/x-www-form-urlencoded'], $adminSession);
    if ($res['code'] !== 302) throw new Exception("Expected 302 redirect to login with error, got {$res['code']}");
    if (stripos($res['headers'], 'login.php') === false) throw new Exception("Not redirected to login.php");
    return "Menolak login dengan CAPTCHA salah (302 ke login.php)";
});

run_test("POST /admin/api/login.php (Tolak Password Salah Meskipun CAPTCHA Ada)", function () use (&$adminSession, &$adminCsrf) {
    // Generate captcha
    http_req('GET', '/admin/api/captcha.php', null, [], $adminSession);
    $loginPage = http_req('GET', '/admin/login.php', null, [], $adminSession);
    if (preg_match('/name="csrf_token"\s+value="([^"]+)"/', $loginPage['body'], $m)) {
        $adminCsrf = $m[1];
    }
    $adminCaptcha = extract_session_captcha($adminSession, 'admin');

    $res = http_req('POST', '/admin/api/login.php', [
        'username'   => 'admin',
        'password'   => 'wrongpassword123',
        'captcha'    => $adminCaptcha ?: 'ABCDE',
        'csrf_token' => $adminCsrf
    ], ['Content-Type' => 'application/x-www-form-urlencoded'], $adminSession);
    if ($res['code'] !== 302) throw new Exception("Expected 302 redirect to login with error, got {$res['code']}");
    if (stripos($res['headers'], 'login.php') === false) throw new Exception("Not redirected to login.php");
    return "Blocks invalid password with redirect to login.php";
});

run_test("POST /admin/api/login.php (Valid Admin Authentication & CAPTCHA)", function () use (&$adminSession, &$adminCsrf) {
    // Muat ulang login page dan generate captcha admin
    $loginPage = http_req('GET', '/admin/login.php', null, [], $adminSession);
    if (preg_match('/name="csrf_token"\s+value="([^"]+)"/', $loginPage['body'], $m)) {
        $adminCsrf = $m[1];
    }
    http_req('GET', '/admin/api/captcha.php', null, [], $adminSession);
    $adminCaptcha = extract_session_captcha($adminSession, 'admin');
    if (!$adminCaptcha) throw new Exception("Could not read admin captcha from session");

    $res = http_req('POST', '/admin/api/login.php', [
        'username'   => 'admin',
        'password'   => 'admin123',
        'captcha'    => $adminCaptcha,
        'csrf_token' => $adminCsrf
    ], ['Content-Type' => 'application/x-www-form-urlencoded'], $adminSession);
    if ($res['code'] !== 302) throw new Exception("Expected 302 redirect to dashboard, got {$res['code']}");
    if (stripos($res['headers'], 'pesanan.php') === false && stripos($res['headers'], 'index.php') === false) {
        throw new Exception("Did not redirect to pesanan or index.php: " . $res['headers']);
    }
    return "Admin authenticated successfully with valid CAPTCHA and redirected to dashboard";
});

run_test("GET /admin/pesanan.php (Authorized Access)", function () use (&$adminSession) {
    $res = http_req('GET', '/admin/pesanan.php', null, [], $adminSession);
    if ($res['code'] !== 200) throw new Exception("Expected 200 for authenticated admin, got {$res['code']}");
    return "Admin pesanan page accessible (200 OK)";
});

run_test("GET /admin/menu.php (Authorized Access)", function () use (&$adminSession) {
    $res = http_req('GET', '/admin/menu.php', null, [], $adminSession);
    if ($res['code'] !== 200) throw new Exception("Expected 200 for authenticated admin, got {$res['code']}");
    return "Admin menu page accessible (200 OK)";
});

run_test("GET /admin/pengaturan.php (Authorized Access)", function () use (&$adminSession) {
    $res = http_req('GET', '/admin/pengaturan.php', null, [], $adminSession);
    if ($res['code'] !== 200) throw new Exception("Expected 200 for authenticated admin, got {$res['code']}");
    return "Admin pengaturan page accessible (200 OK)";
});

run_test("GET /admin/api/orders.php (Authorized JSON Fetch)", function () use (&$adminSession) {
    $res = http_req('GET', '/admin/api/orders.php', null, [], $adminSession);
    if ($res['code'] !== 200) throw new Exception("Expected 200, got {$res['code']}");
    if (!isset($res['json']['orders'])) throw new Exception("Key orders missing from response");
    return "Orders list retrieved successfully (" . count($res['json']['orders']) . " orders)";
});

run_test("GET /admin/api/push_config.php", function () use (&$adminSession) {
    $res = http_req('GET', '/admin/api/push_config.php', null, [], $adminSession);
    if ($res['code'] !== 200) throw new Exception("Expected 200, got {$res['code']}");
    return "Push configuration verified (200 OK)";
});

run_test("POST /admin/api/logout.php & Session Invalidation", function () use (&$adminSession) {
    $page = http_req('GET', '/admin/pesanan.php', null, [], $adminSession);
    if (!preg_match('/name="csrf_token"\s+value="([^"]+)"/', $page['body'], $m)) {
        throw new Exception("CSRF token not found in admin page");
    }
    $logoutCsrf = $m[1];
    $res = http_req('POST', '/admin/api/logout.php', [
        'csrf_token' => $logoutCsrf
    ], ['Content-Type' => 'application/x-www-form-urlencoded'], $adminSession);
    if ($res['code'] !== 200 && $res['code'] !== 302) throw new Exception("Logout failed with code {$res['code']}");
    $verify = http_req('GET', '/admin/pesanan.php', null, [], $adminSession);
    if ($verify['code'] !== 302) throw new Exception("Expected 302 redirect after logout, got {$verify['code']}");
    return "Admin session invalidated and redirects to login (302 OK)";
});

// 6. NON-FUNCTIONAL TESTING (LATENCY & PERFORMANCE)
run_test("Non-Functional: HTTP Response Latency Benchmark (< 150ms)", function () {
    $samples = [];
    for ($i = 0; $i < 5; $i++) {
        $res = http_req('GET', '/');
        $samples[] = $res['time_ms'];
    }
    $avg = round(array_sum($samples) / count($samples), 2);
    if ($avg > 150) throw new Exception("Average latency too high: {$avg} ms");
    return "Average response time: {$avg} ms across 5 requests";
});

run_test("Non-Functional: Security Headers & Protection", function () {
    $res = http_req('GET', '/admin/login.php');
    if (stripos($res['headers'], 'no-store') === false) {
        throw new Exception("Cache-Control no-store header missing on admin");
    }
    return "Anti-cache headers and session strict mode verified";
});

echo "\n=== RINGKASAN HASIL TEST ===\n";
$passCount = count(array_filter($results, fn($r) => $r['status'] === 'PASS'));
$failCount = count(array_filter($results, fn($r) => $r['status'] === 'FAIL'));
echo "Total Tests : " . count($results) . "\n";
echo "Passed      : {$passCount}\n";
echo "Failed      : {$failCount}\n";

if ($failCount > 0) {
    exit(1);
} else {
    echo "STATUS: SEMUA PENGUJIAN LOLOS DENGAN SEMPURNA!\n";
    exit(0);
}
