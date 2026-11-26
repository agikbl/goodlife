<?php
// backend/api/qris_status.php — Endpoint polling status pembayaran QRIS Dinamis & Tunai
require_once __DIR__ . '/../bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    goodlife_json_response(['ok' => false, 'error' => 'Metode permintaan tidak diizinkan.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);
$orderCode = is_array($input) && is_scalar($input['order_id'] ?? null)
    ? strtoupper(trim((string)$input['order_id'])) : '';

if (!preg_match('/^ORD[0-9]{9,}$/', $orderCode)) {
    goodlife_json_response(['ok' => false, 'error' => 'ID pesanan tidak valid.'], 400);
}

try {
    $status = goodlife_db_qris_status($orderCode);
    if ($status === null) {
        goodlife_json_response(['ok' => false, 'error' => 'Pesanan tidak ditemukan.'], 404);
    }

    goodlife_json_response(['ok' => true] + $status);
} catch (Throwable $error) {
    error_log('Payment status polling failed: ' . $error->getMessage());
    goodlife_json_response(['ok' => false, 'error' => 'Status pembayaran belum dapat diperiksa.'], 500);
}
