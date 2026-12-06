<?php
// backend/api/check_order.php — Memeriksa riwayat dan status pesanan pelanggan
require_once __DIR__ . '/../bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    goodlife_json_response(['ok' => false, 'error' => 'Metode permintaan tidak diizinkan.'], 405);
}
goodlife_rate_limit('check_order', 30, 60);

$input = json_decode(file_get_contents('php://input'), true);
$rawLookup = is_array($input) ? ($input['lookup'] ?? '') : '';
$lookup = is_scalar($rawLookup) ? trim((string)$rawLookup) : '';
if ($lookup === '') {
    goodlife_json_response(['ok' => false, 'error' => 'Masukkan nomor WhatsApp atau ID pesanan.'], 400);
}

try {
    if (preg_match('/^ORD[0-9]{9,}$/i', $lookup)) {
        $matches = goodlife_db_orders(['order_code' => strtoupper($lookup)]);
    } else {
        $whatsapp = goodlife_normalize_phone($lookup);
        if (!goodlife_is_valid_phone($whatsapp)) {
            goodlife_json_response(['ok' => false, 'error' => 'Masukkan nomor WhatsApp Indonesia yang valid atau ID pesanan.'], 400);
        }
        $matches = goodlife_db_orders(['whatsapp' => $whatsapp]);
    }

    if (!$matches) {
        goodlife_json_response(['ok' => false, 'error' => 'Pesanan tidak ditemukan. Periksa nomor WhatsApp atau ID pesanan.'], 404);
    }

    $reviewsByOrderId = [];
    $orderCodes = array_values(array_unique(array_filter(array_column($matches, 'id'))));
    if (!empty($orderCodes)) {
        $placeholders = implode(',', array_fill(0, count($orderCodes), '?'));
        $reviewStmt = goodlife_db()->prepare(
            "SELECT ps.kode_pesanan
             FROM ulasan u
             INNER JOIN pesanan ps ON ps.id_pesanan = u.id_pesanan
             WHERE ps.kode_pesanan IN ({$placeholders})"
        );
        $reviewStmt->execute($orderCodes);
        foreach ($reviewStmt->fetchAll(PDO::FETCH_COLUMN) as $reviewedCode) {
            $reviewsByOrderId[(string)$reviewedCode] = true;
        }
    }

    $result = [];
    foreach ($matches as $order) {
        $items = [];
        foreach ($order['items'] as $item) {
            $items[] = [
                'nama' => $item['nama'],
                'qty' => (int)$item['qty'],
                'notes' => $item['notes'],
                'toppings' => array_map(static function ($topping) {
                    return ['nama' => $topping['nama']];
                }, $item['toppings']),
            ];
        }

        $isReviewed = isset($reviewsByOrderId[$order['id']]);
        $result[] = [
            'id' => $order['id'],
            'nama_pemesan' => $order['nama_pemesan'],
            'items' => $items,
            'total' => (int)$order['total'],
            'status' => $order['status'],
            'status_pembayaran' => $order['status_pembayaran'],
            'metode_bayar' => $order['metode_bayar'],
            'bayar_ongkir' => $order['bayar_ongkir'],
            'pengiriman' => $order['pengiriman'],
            'waktu_pengambilan' => $order['waktu_pengambilan'],
            'beli_di_outlet' => !empty($order['beli_di_outlet']),
            'tanggal' => $order['tanggal'],
            'ulasan_tersedia' => $order['status'] === 'Selesai' && !$isReviewed,
            'ulasan_dikirim' => $isReviewed,
        ];
    }

    goodlife_json_response(['ok' => true, 'orders' => $result]);
} catch (Throwable $error) {
    error_log('Customer order lookup failed: ' . $error->getMessage());
    goodlife_json_response(['ok' => false, 'error' => 'Pesanan gagal diperiksa. Silakan coba lagi nanti.'], 500);
}
