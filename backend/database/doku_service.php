<?php
/**
 * doku_service.php — Integrasi Resmi DOKU Checkout Payment Gateway untuk Good Life.
 *
 * Mendukung:
 * - DOKU Checkout API (Payment Link dengan QRIS, Virtual Account bank, dan E-Wallet)
 * - Verifikasi HMAC-SHA256 Signature untuk permintaan keluar & webhook masuk
 */

require_once __DIR__ . '/connection.php';

/**
 * Ambil kredensial DOKU dari config.local.php atau database toko.
 *
 * @return array{client_id: string, secret_key: string, is_production: bool}
 */
function goodlife_doku_config(): array
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $configPath = __DIR__ . '/config.local.php';
    if (is_file($configPath)) {
        $local = require $configPath;
        if (is_array($local) && isset($local['doku']) && is_array($local['doku'])) {
            $clientId = trim((string)($local['doku']['client_id'] ?? ''));
            $secretKey = trim((string)($local['doku']['secret_key'] ?? ''));
            $isProd = !empty($local['doku']['is_production']);
            if ($clientId !== '' && $secretKey !== '') {
                $cached = [
                    'client_id' => $clientId,
                    'secret_key' => $secretKey,
                    'is_production' => $isProd,
                ];
                return $cached;
            }
        }
    }

    // Fallback: baca dari tabel pengaturan_toko
    try {
        $pdo = goodlife_db();
        $row = $pdo->query(
            'SELECT doku_client_id, doku_secret_key, doku_is_production
             FROM pengaturan_toko WHERE id_pengaturan_toko = 1'
        )->fetch();
        if ($row && !empty($row['doku_client_id']) && !empty($row['doku_secret_key'])) {
            $cached = [
                'client_id' => trim((string)$row['doku_client_id']),
                'secret_key' => trim((string)$row['doku_secret_key']),
                'is_production' => (bool)$row['doku_is_production'],
            ];
            return $cached;
        }
    } catch (Throwable $e) {
        error_log('goodlife_doku_config error: ' . $e->getMessage());
    }

    $cached = [
        'client_id' => '',
        'secret_key' => '',
        'is_production' => true,
    ];
    return $cached;
}

/**
 * Buat link pembayaran DOKU Checkout untuk sebuah pesanan.
 *
 * @param array $order Data pesanan (kode_pesanan, total, nama_pemesan, whatsapp, items, dll)
 * @param string|null $callbackUrl URL setelah pembayaran selesai (opsional)
 * @return array{ok: bool, url?: string, invoice_number?: string, session_id?: string, error?: string}
 */
function goodlife_doku_create_checkout(array $order, ?string $callbackUrl = null): array
{
    $config = goodlife_doku_config();
    if ($config['client_id'] === '' || $config['secret_key'] === '') {
        return ['ok' => false, 'error' => 'Kredensial DOKU belum dikonfigurasi.'];
    }

    $baseUrl = $config['is_production'] ? 'https://api.doku.com' : 'https://api-sandbox.doku.com';
    $requestTarget = '/checkout/v1/payment';

    $orderCode = (string)($order['kode_pesanan'] ?? $order['id'] ?? ('ORD' . time()));
    $amount = (int)($order['total'] ?? $order['total_pembayaran'] ?? 0);
    if ($amount <= 0) {
        return ['ok' => false, 'error' => 'Nominal pesanan tidak valid untuk DOKU.'];
    }

    $customerName = trim((string)($order['nama_pemesan'] ?? $order['nama_pelanggan'] ?? 'Pelanggan Good Life'));
    if ($customerName === '') {
        $customerName = 'Pelanggan Good Life';
    }
    $phone = trim((string)($order['whatsapp'] ?? $order['nomor_whatsapp'] ?? ''));

    // Siapkan item pesanan untuk breakdown DOKU
    $lineItems = [];
    if (!empty($order['items']) && is_array($order['items'])) {
        foreach ($order['items'] as $it) {
            $name = (string)($it['nama'] ?? $it['nama_produk_saat_dipesan'] ?? 'Item');
            $qty = (int)($it['qty'] ?? $it['jumlah'] ?? 1);
            $price = (int)($it['harga'] ?? $it['harga_satuan'] ?? 0);
            if ($qty > 0 && $price > 0) {
                $lineItems[] = [
                    'name' => mb_substr($name, 0, 50, 'UTF-8'),
                    'price' => $price,
                    'quantity' => $qty,
                ];
            }
        }
    }

    // Jika ada ongkos kirim, tambahkan sebagai line item
    $ongkir = (int)($order['ongkir'] ?? $order['ongkos_kirim'] ?? 0);
    if ($ongkir > 0) {
        $lineItems[] = [
            'name' => 'Ongkos Kirim',
            'price' => $ongkir,
            'quantity' => 1,
        ];
    }

    $bodyArray = [
        'order' => [
            'amount' => $amount,
            'invoice_number' => $orderCode,
            'currency' => 'IDR',
            'callback_url' => $callbackUrl ?: 'http://localhost:8000/pembayaran.php?order_id=' . urlencode($orderCode),
        ],
        'payment' => [
            'payment_due_date' => 60, // 60 menit batas waktu bayar
        ],
        'customer' => [
            'name' => mb_substr($customerName, 0, 100, 'UTF-8'),
            'phone' => $phone,
        ],
    ];

    if (!empty($lineItems)) {
        $bodyArray['order']['line_items'] = $lineItems;
    }

    $currentHost = $_SERVER['HTTP_HOST'] ?? 'donated-monitoring-watches-showcase.trycloudflare.com';
    if (strpos($currentHost, 'localhost') !== false || strpos($currentHost, '127.0.0.1') !== false) {
        $currentHost = 'donated-monitoring-watches-showcase.trycloudflare.com';
    }
    $notificationUrl = 'https://' . $currentHost . '/api/doku_notification.php';
    $bodyArray['additional_info'] = [
        'override_notification_url' => $notificationUrl,
    ];

    $jsonBody = json_encode($bodyArray, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($jsonBody === false) {
        return ['ok' => false, 'error' => 'Gagal memformat payload JSON DOKU.'];
    }

    $requestId = bin2hex(random_bytes(16));
    $timestamp = gmdate('Y-m-d\TH:i:s\Z');
    $digest = base64_encode(hash('sha256', $jsonBody, true));

    $stringToSign = "Client-Id:" . $config['client_id'] . "\n" .
                    "Request-Id:" . $requestId . "\n" .
                    "Request-Timestamp:" . $timestamp . "\n" .
                    "Request-Target:" . $requestTarget . "\n" .
                    "Digest:" . $digest;

    $signature = 'HMACSHA256=' . base64_encode(hash_hmac('sha256', $stringToSign, $config['secret_key'], true));

    $ch = curl_init($baseUrl . $requestTarget);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonBody);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

    // Auto-deteksi CA bundle di Windows jika PHP belum dikonfigurasi curl.cainfo
    $knownBundles = [
        'C:/xampp/apache/bin/curl-ca-bundle.crt',
        'C:/xampp/perl/vendor/lib/Mozilla/CA/cacert.pem',
    ];
    $bundleFound = false;
    foreach ($knownBundles as $bundlePath) {
        if (is_file($bundlePath)) {
            curl_setopt($ch, CURLOPT_CAINFO, $bundlePath);
            $bundleFound = true;
            break;
        }
    }
    if (!$bundleFound && strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        // Fallback untuk local development environment di Windows
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    }

    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Client-Id: ' . $config['client_id'],
        'Request-Id: ' . $requestId,
        'Request-Timestamp: ' . $timestamp,
        'Signature: ' . $signature,
    ]);

    $rawResponse = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);

    if ($rawResponse === false || $httpCode < 200 || $httpCode >= 300) {
        $errDetail = $curlError ?: ('HTTP ' . $httpCode . ' ' . $rawResponse);
        error_log("DOKU create checkout error ({$httpCode}): " . $errDetail);
        return [
            'ok' => false,
            'error' => 'Gagal menghubungi server DOKU. ' . ($curlError ?: 'Respons HTTP ' . $httpCode),
            'raw' => $rawResponse,
        ];
    }

    $resData = json_decode($rawResponse, true);
    $paymentUrl = $resData['response']['payment']['url'] ?? null;
    $sessionId = $resData['response']['order']['session_id'] ?? null;

    if (!is_string($paymentUrl) || $paymentUrl === '') {
        error_log('DOKU create checkout: url tidak ditemukan di respons: ' . $rawResponse);
        return ['ok' => false, 'error' => 'URL pembayaran tidak ditemukan di respons DOKU.'];
    }

    return [
        'ok' => true,
        'url' => $paymentUrl,
        'session_id' => $sessionId,
        'invoice_number' => $orderCode,
        'expired_datetime' => $resData['response']['payment']['expired_datetime'] ?? null,
    ];
}

/**
 * Verifikasi signature HTTP Notification / Webhook dari DOKU.
 *
 * @param string $clientId
 * @param string $requestId
 * @param string $timestamp
 * @param string $requestTarget Path tujuan (misal: '/api/doku_notification.php')
 * @param string $rawBody
 * @param string $receivedSignature Header Signature dari DOKU
 * @return bool
 */
function goodlife_doku_verify_signature(
    string $clientId,
    string $requestId,
    string $timestamp,
    string $requestTarget,
    string $rawBody,
    string $receivedSignature
): bool {
    $config = goodlife_doku_config();
    if ($config['client_id'] === '' || $config['secret_key'] === '') {
        return false;
    }

    // Client ID harus sesuai
    if (!hash_equals($config['client_id'], $clientId)) {
        return false;
    }

    $digest = base64_encode(hash('sha256', $rawBody, true));
    $stringToSign = "Client-Id:" . $clientId . "\n" .
                    "Request-Id:" . $requestId . "\n" .
                    "Request-Timestamp:" . $timestamp . "\n" .
                    "Request-Target:" . $requestTarget . "\n" .
                    "Digest:" . $digest;

    $expectedSignature = 'HMACSHA256=' . base64_encode(hash_hmac('sha256', $stringToSign, $config['secret_key'], true));

    return hash_equals($expectedSignature, $receivedSignature);
}

/**
 * Cek status pembayaran sebuah pesanan langsung ke API DOKU (Active Polling / Sync).
 *
 * @param string $invoiceNumber Kode pesanan (misal: 'ORD261006034')
 * @return array{ok: bool, status?: string, raw?: array}
 */
function goodlife_doku_check_status(string $invoiceNumber): array
{
    $config = goodlife_doku_config();
    if ($config['client_id'] === '' || $config['secret_key'] === '') {
        return ['ok' => false, 'error' => 'Kredensial DOKU belum siap.'];
    }

    $baseUrl = $config['is_production'] ? 'https://api.doku.com' : 'https://api-sandbox.doku.com';
    $requestTarget = '/orders/v1/status/' . rawurlencode($invoiceNumber);
    $requestId = bin2hex(random_bytes(16));
    $timestamp = gmdate('Y-m-d\TH:i:s\Z');

    $stringToSign = "Client-Id:" . $config['client_id'] . "\n" .
                    "Request-Id:" . $requestId . "\n" .
                    "Request-Timestamp:" . $timestamp . "\n" .
                    "Request-Target:" . $requestTarget;

    $signature = 'HMACSHA256=' . base64_encode(hash_hmac('sha256', $stringToSign, $config['secret_key'], true));

    $ch = curl_init($baseUrl . $requestTarget);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);

    $knownBundles = [
        'C:/xampp/apache/bin/curl-ca-bundle.crt',
        'C:/xampp/perl/vendor/lib/Mozilla/CA/cacert.pem',
    ];
    foreach ($knownBundles as $bundlePath) {
        if (is_file($bundlePath)) {
            curl_setopt($ch, CURLOPT_CAINFO, $bundlePath);
            break;
        }
    }
    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    }

    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Client-Id: ' . $config['client_id'],
        'Request-Id: ' . $requestId,
        'Request-Timestamp: ' . $timestamp,
        'Signature: ' . $signature,
    ]);

    $raw = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($raw === false || $httpCode < 200 || $httpCode >= 300) {
        return ['ok' => false, 'http_code' => $httpCode, 'raw' => $raw];
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        return ['ok' => false, 'error' => 'Format respons DOKU tidak valid.'];
    }

    $status = strtoupper((string)($data['transaction']['status'] ?? $data['status'] ?? ''));
    return [
        'ok' => true,
        'status' => $status,
        'data' => $data,
    ];
}
