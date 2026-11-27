<?php
/**
 * backend/api/doku_notification.php — Endpoint Webhook Resmi DOKU HTTP Notification
 * Menerima callback HTTP POST dari server DOKU setiap kali transaksi berhasil.
 * Memverifikasi HMAC-SHA256 Signature DOKU sebelum memperbarui status pesanan menjadi 'Lunas'.
 */

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../database/doku_service.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    goodlife_json_response(['ok' => false, 'error' => 'Metode permintaan tidak diizinkan.'], 405);
}

// 1. Ambil Headers
$headers = function_exists('getallheaders') ? getallheaders() : [];
$normalizedHeaders = [];
foreach ($headers as $k => $v) {
    $normalizedHeaders[strtolower((string)$k)] = $v;
}

$clientId  = $normalizedHeaders['client-id'] ?? '';
$requestId = $normalizedHeaders['request-id'] ?? '';
$timestamp = $normalizedHeaders['request-timestamp'] ?? '';
$signature = $normalizedHeaders['signature'] ?? '';

$rawBody = file_get_contents('php://input');

// Request target sesuai path yang dipanggil
$requestUri = $_SERVER['REQUEST_URI'] ?? '/api/doku_notification.php';
$requestTarget = parse_url($requestUri, PHP_URL_PATH) ?: '/api/doku_notification.php';

// 2. Verifikasi Signature
$isValid = goodlife_doku_verify_signature(
    $clientId,
    $requestId,
    $timestamp,
    $requestTarget,
    $rawBody,
    $signature
);

// Fallback coba path standar jika melalui proxy / subpath
if (!$isValid) {
    $isValid = goodlife_doku_verify_signature(
        $clientId,
        $requestId,
        $timestamp,
        '/api/doku_notification.php',
        $rawBody,
        $signature
    );
}

if (!$isValid) {
    error_log("DOKU notification signature mismatch! Client: {$clientId}, RequestId: {$requestId}, Target: {$requestTarget}");
    goodlife_json_response(['ok' => false, 'error' => 'Signature tidak valid.'], 401);
}

// 3. Parse JSON Body
$data = json_decode($rawBody, true);
if (!is_array($data)) {
    goodlife_json_response(['ok' => false, 'error' => 'Body JSON tidak valid.'], 400);
}

$invoiceNumber     = $data['order']['invoice_number'] ?? '';
$transactionStatus = strtoupper((string)($data['transaction']['status'] ?? ''));
$amount            = (int)($data['order']['amount'] ?? 0);
$paymentMethod     = $data['payment']['payment_method_type'] ?? 'DOKU';

// Dokumentasi DOKU: jika status bukan SUCCESS, akui dengan 200 OK tanpa update data
if ($transactionStatus !== 'SUCCESS') {
    goodlife_json_response(['ok' => true, 'message' => 'Status bukan SUCCESS, diabaikan.']);
}

if ($invoiceNumber === '') {
    goodlife_json_response(['ok' => false, 'error' => 'Invoice number tidak ditemukan.'], 400);
}

// 4. Cari Pesanan di Database
try {
    $pdo = goodlife_db();
    $stmt = $pdo->prepare(
        'SELECT id_pesanan, kode_pesanan, status_pembayaran, total_pembayaran
         FROM pesanan
         WHERE kode_pesanan = ? OR doku_invoice_number = ?
         LIMIT 1'
    );
    $stmt->execute([$invoiceNumber, $invoiceNumber]);
    $order = $stmt->fetch();

    if (!$order) {
        error_log("DOKU notification: Order not found for invoice {$invoiceNumber}");
        goodlife_json_response(['ok' => false, 'error' => 'Pesanan tidak ditemukan.'], 404);
    }

    $idPesanan = (int)$order['id_pesanan'];
    $orderCode = $order['kode_pesanan'];

    // Update status pembayaran jika belum lunas
    if ($order['status_pembayaran'] !== 'Lunas') {
        $upd = $pdo->prepare("UPDATE pesanan SET status_pembayaran = 'Lunas' WHERE id_pesanan = ?");
        $upd->execute([$idPesanan]);

        // Simpan log transaksi pembayaran
        try {
            $rawPayloadJson = json_encode($data, JSON_UNESCAPED_UNICODE);
            $txStmt = $pdo->prepare(
                'INSERT INTO transaksi_pembayaran
                    (id_pesanan, bank_tujuan, jumlah_terdeteksi, kode_unik, waktu_transfer, status_verifikasi, raw_payload)
                 VALUES
                    (?, ?, ?, 0, UTC_TIMESTAMP(), ?, ?)'
            );
            $txStmt->execute([
                $idPesanan,
                $paymentMethod,
                $amount,
                'Cocok Otomatis',
                $rawPayloadJson
            ]);
        } catch (Throwable $e) {
            error_log('Failed to log payment transaction: ' . $e->getMessage());
        }

        // Kirim Push Notification ke Admin Toko
        try {
            require_once __DIR__ . '/../admin/includes/push.php';
            admin_push_send([
                'title' => "Pembayaran DOKU Lunas! (#{$orderCode})",
                'body'  => "Pesanan {$orderCode} sebesar Rp" . number_format($amount, 0, ',', '.') . " telah lunas via {$paymentMethod}.",
                'url'   => 'pesanan.php?q=' . urlencode($orderCode)
            ]);
        } catch (Throwable $e) {
            error_log('Push notification failed on DOKU payment: ' . $e->getMessage());
        }
    }

    // Catat log webhook DOKU
    try {
        $logStmt = $pdo->prepare(
            'INSERT INTO catatan_webhook_pembayaran
                (id_pesanan, nama_bank, jumlah_ditransfer, status_proses, pesan_log, raw_payload)
             VALUES
                (?, ?, ?, ?, ?, ?)'
        );
        $logStmt->execute([
            $idPesanan,
            $paymentMethod,
            $amount,
            'Diproses',
            "DOKU payment SUCCESS for invoice {$invoiceNumber}",
            $rawBody
        ]);
    } catch (Throwable $e) {
        error_log('Failed to write webhook log: ' . $e->getMessage());
    }

    goodlife_json_response(['ok' => true, 'message' => 'Notification processed successfully.']);

} catch (Throwable $error) {
    error_log('DOKU notification handler exception: ' . $error->getMessage());
    goodlife_json_response(['ok' => false, 'error' => 'Database error.'], 500);
}
