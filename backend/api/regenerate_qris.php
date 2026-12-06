<?php
// backend/api/regenerate_qris.php — Generate ulang QRIS dinamis + reset countdown 15 menit untuk pesanan aktif belum lunas
require_once __DIR__ . '/../bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    goodlife_json_response(['ok' => false, 'error' => 'Metode permintaan tidak diizinkan.'], 405);
}
goodlife_rate_limit('regenerate_qris', 15, 60);

$input = json_decode(file_get_contents('php://input'), true);
$orderId = is_array($input) && is_scalar($input['order_id'] ?? null)
    ? strtoupper(trim((string)$input['order_id']))
    : '';

if ($orderId === '' || !preg_match('/^ORD[0-9]{9,}$/', $orderId)) {
    goodlife_json_response(['ok' => false, 'error' => 'ID pesanan tidak valid.'], 400);
}

// Verifikasi kecocokan perangkat via cookie pesanan aktif agar tidak sembarang orang mereset QRIS orang lain
$activeDeviceOrder = goodlife_get_active_order_from_cookie();
if ($activeDeviceOrder === null || strtoupper($activeDeviceOrder['order_code']) !== $orderId) {
    goodlife_json_response(['ok' => false, 'error' => 'Pesanan aktif tidak cocok dengan perangkat ini atau sudah lunas.'], 403);
}

$qrisLockAcquired = false;
try {
    $store = goodlife_db_store();
    if (is_array($store) && array_key_exists('is_open', $store) && $store['is_open'] === false) {
        $reason = is_string($store['activity'] ?? null) && trim($store['activity']) !== ''
            ? trim($store['activity'])
            : 'Toko sedang tutup sementara.';
        goodlife_json_response(['ok' => false, 'error' => 'Toko sedang tutup (' . $reason . '). QRIS tidak dapat dibuat ulang saat toko tutup.'], 423);
    }

    $qrisLockAcquired = goodlife_db_acquire_qris_lock(5);
    $matches = goodlife_db_orders(['order_code' => $orderId]);
    if (!$matches) {
        goodlife_json_response(['ok' => false, 'error' => 'Pesanan tidak ditemukan.'], 404);
    }
    $order = $matches[0];

    if ($order['status_pembayaran'] === 'Lunas' || in_array($order['status'], ['Selesai', 'Ditolak'], true)) {
        goodlife_json_response(['ok' => false, 'error' => 'Pesanan ini sudah lunas atau tidak lagi aktif.'], 409);
    }

    $qrisAmount = 0;
    if ($order['metode_bayar'] === 'qris') {
        $qrisAmount = ($order['pengiriman'] === 'antar' && $order['bayar_ongkir'] === 'tunai')
            ? (int)$order['subtotal']
            : (int)$order['total'];
    } elseif ($order['pengiriman'] === 'antar' && $order['bayar_ongkir'] === 'qris') {
        $qrisAmount = (int)$order['ongkir'];
    }

    if ($qrisAmount <= 0) {
        goodlife_json_response(['ok' => false, 'error' => 'Pesanan ini tidak menggunakan pembayaran QRIS.'], 400);
    }

    $kodeUnik = (int)($order['kode_unik'] ?? 0);
    if ($kodeUnik < 1 || $kodeUnik > 50 || goodlife_db_is_unique_code_active($kodeUnik, $orderId)) {
        $kodeUnik = goodlife_db_generate_unique_code(50, $orderId);
    }
    $qrisAmountWithCode = $qrisAmount + $kodeUnik;

    $qrisConfig = goodlife_db_qris_settings();
    $qrisPayload = goodlife_generate_dynamic_qris((string)($qrisConfig['payload'] ?? ''), $qrisAmountWithCode);
    if ($qrisPayload === null) {
        goodlife_json_response(['ok' => false, 'error' => 'Konfigurasi QRIS toko belum tersedia. Silakan hubungi kasir.'], 503);
    }

    $newDeadline = (new DateTimeImmutable('+15 minutes', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
    $stmt = goodlife_db()->prepare(
        "UPDATE pesanan
         SET kode_unik = ?, batas_waktu_qris = ?
         WHERE kode_pesanan = ?
           AND status_pembayaran = 'Belum dibayar'
           AND status_pesanan NOT IN ('Selesai', 'Ditolak')"
    );
    $stmt->execute([$kodeUnik, $newDeadline, $orderId]);
    if ($stmt->rowCount() === 0) {
        goodlife_json_response(['ok' => false, 'error' => 'Pesanan ini sudah lunas atau tidak lagi aktif.'], 409);
    }

    if ($qrisLockAcquired) {
        goodlife_db_release_qris_lock();
        $qrisLockAcquired = false;
    }

    goodlife_json_response([
        'ok' => true,
        'order_id' => $orderId,
        'qris_payload' => $qrisPayload,
        'qris_amount' => $qrisAmountWithCode,
        'kode_unik' => $kodeUnik,
        'qris_expires_in' => 900,
    ]);
} catch (Throwable $e) {
    error_log('QRIS regenerate failed for ' . $orderId . ': ' . $e->getMessage());
    goodlife_json_response(['ok' => false, 'error' => 'Gagal membuat ulang QRIS. Silakan coba lagi.'], 500);
} finally {
    if ($qrisLockAcquired) {
        goodlife_db_release_qris_lock();
    }
}
