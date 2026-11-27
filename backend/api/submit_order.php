<?php
// backend/api/submit_order.php — Membuat pesanan baru dengan pembayaran QRIS Dinamis atau Tunai
session_start();
require_once __DIR__ . '/../bootstrap.php';

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = [];
}

$draft = $_SESSION['checkout_draft'] ?? null;
$checkoutToken = is_scalar($input['checkout_token'] ?? null) ? (string)$input['checkout_token'] : '';
if (!is_array($draft) || !isset($draft['token'], $draft['items'], $draft['expires_at'], $draft['subtotal']) ||
    $draft['expires_at'] < time() || !hash_equals((string)$draft['token'], $checkoutToken)) {
    goodlife_json_response(['ok' => false, 'error' => 'Sesi pembayaran tidak valid atau sudah kedaluwarsa. Mulai kembali dari keranjang pesanan.'], 403);
}

// Batas 1 perangkat = maksimal 1 pesanan aktif (belum Selesai/Ditolak)
$activeDeviceOrder = goodlife_get_active_order_from_cookie();
if ($activeDeviceOrder !== null) {
    goodlife_json_response([
        'ok' => false,
        'active_order_id' => $activeDeviceOrder['order_code'],
        'error' => 'Perangkat ini masih memiliki pesanan aktif (' . $activeDeviceOrder['order_code'] . ' — ' . $activeDeviceOrder['status'] . '). Selesaikan pesanan tersebut terlebih dahulu sebelum memesan lagi.'
    ], 409);
}

try {
    $store = goodlife_db_store();
} catch (Throwable $error) {
    error_log('Order submission store read failed: ' . $error->getMessage());
    goodlife_json_response(['ok' => false, 'error' => 'Status toko tidak dapat dibaca.'], 500);
}

if (array_key_exists('is_open', $store) && $store['is_open'] !== true) {
    $activity = is_string($store['activity'] ?? null) ? $store['activity'] : 'Tutup sementara';
    goodlife_json_response(['ok' => false, 'error' => 'Toko sedang tutup (' . $activity . ') dan belum menerima pesanan baru.'], 423);
}

$rawWhatsApp  = is_scalar($input['whatsapp'] ?? null) ? (string)$input['whatsapp'] : '';
$whatsapp     = goodlife_normalize_phone($rawWhatsApp);
$customerName = is_scalar($input['nama'] ?? null) ? trim((string)$input['nama']) : '';
$pickupTime   = is_scalar($input['waktu_pengambilan'] ?? null) ? (string)$input['waktu_pengambilan'] : '';
$pengiriman   = $input['pengiriman'] ?? ''; // 'ambil' | 'antar'
$alamat       = is_scalar($input['alamat'] ?? null) ? trim((string)$input['alamat']) : '';
$latitude     = is_numeric($input['latitude'] ?? null) ? (float)$input['latitude'] : null;
$longitude    = is_numeric($input['longitude'] ?? null) ? (float)$input['longitude'] : null;
$bayarOngkir  = $input['bayar_ongkir'] ?? null; // 'qris' | 'tunai' | null
$metodeBayar  = $input['metode_bayar'] ?? '';   // 'qris' | 'tunai'

if (!goodlife_is_valid_phone($whatsapp)) {
    goodlife_json_response(['ok' => false, 'error' => 'Nomor WhatsApp tidak valid. Gunakan format nomor aktif Indonesia.'], 400);
}

if ($customerName === '' || strlen($customerName) > 100 ||
    !in_array($pengiriman, ['ambil', 'antar'], true) ||
    !in_array($metodeBayar, ['qris', 'tunai'], true)) {
    goodlife_json_response(['ok' => false, 'error' => 'Data pesanan tidak lengkap atau metode pembayaran tidak didukung.'], 400);
}

if ($metodeBayar === 'tunai' && empty($store['menerima_tunai'])) {
    goodlife_json_response(['ok' => false, 'error' => 'Toko sedang tidak menerima pembayaran tunai saat ini. Pilih QRIS Dinamis.'], 409);
}

if (($pengiriman === 'ambil' && !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $pickupTime)) ||
    ($pengiriman === 'antar' && $pickupTime !== '')) {
    goodlife_json_response(['ok' => false, 'error' => 'Perkiraan waktu pengambilan tidak valid.'], 400);
}

$ongkir = 0;
$jarakLurus = null;
$jarakEstimasi = null;

if ($pengiriman === 'antar') {
    if ($latitude === null || $longitude === null ||
        $latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180 ||
        !in_array($bayarOngkir, ['qris', 'tunai'], true)) {
        goodlife_json_response(['ok' => false, 'error' => 'Data lokasi pengantaran atau metode bayar ongkir tidak valid.'], 400);
    }

    $storeLatitude = -4.0077714;
    $storeLongitude = 119.632276;
    $latitudeDelta = deg2rad($latitude - $storeLatitude);
    $longitudeDelta = deg2rad($longitude - $storeLongitude);
    $haversine = sin($latitudeDelta / 2) ** 2 +
        cos(deg2rad($storeLatitude)) * cos(deg2rad($latitude)) *
        sin($longitudeDelta / 2) ** 2;
    $haversine = min(1, max(0, $haversine));
    $jarakLurus = 6371 * 2 * atan2(sqrt($haversine), sqrt(1 - $haversine));
    $jarakEstimasi = $jarakLurus * 1.3;

    if ($jarakEstimasi <= 2) {
        $ongkir = 8000;
    } elseif ($jarakEstimasi <= 5) {
        $ongkir = (int)(round((8000 + ($jarakEstimasi - 2) * (7000 / 3)) / 1000) * 1000);
    } else {
        $ongkir = 15000;
    }
}

$subtotal = (int)$draft['subtotal'];
$total = $subtotal + ($pengiriman === 'antar' ? $ongkir : 0);

// Hitung nominal yang dibayar lewat QRIS (jika ongkir tunai ke kurir, QRIS hanya untuk subtotal makanan)
$qrisAmount = 0;
if ($metodeBayar === 'qris') {
    $qrisAmount = ($pengiriman === 'antar' && $bayarOngkir === 'tunai') ? $subtotal : $total;
} elseif ($pengiriman === 'antar' && $bayarOngkir === 'qris') {
    $qrisAmount = $ongkir;
}

$qrisPayload = null;
$batasWaktuQris = null;
$kodeUnik = 0;
$qrisAmountWithCode = $qrisAmount;
if ($qrisAmount > 0) {
    $kodeUnik = goodlife_db_generate_unique_code(100);
    $qrisAmountWithCode = $qrisAmount + $kodeUnik;
    try {
        $qrisConfig = goodlife_db_qris_settings();
        $qrisPayload = goodlife_generate_dynamic_qris((string)($qrisConfig['payload'] ?? ''), $qrisAmountWithCode);
    } catch (Throwable $e) {
        error_log('QRIS settings read failed: ' . $e->getMessage());
    }
    if ($qrisPayload === null) {
        goodlife_json_response(['ok' => false, 'error' => 'Konfigurasi QRIS toko belum tersedia. Silakan hubungi admin.'], 503);
    }
    $batasWaktuQris = (new DateTimeImmutable('+15 minutes', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
}

$newOrder = [
    'nama_pemesan'      => $customerName,
    'whatsapp'          => $whatsapp,
    'items'             => $draft['items'],
    'pengiriman'        => $pengiriman,
    'waktu_pengambilan' => $pengiriman === 'ambil' ? $pickupTime : null,
    'alamat'            => $alamat,
    'ongkir'            => $ongkir,
    'latitude'          => $pengiriman === 'antar' ? $latitude : null,
    'longitude'         => $pengiriman === 'antar' ? $longitude : null,
    'jarak_lurus'       => $jarakLurus === null ? null : round($jarakLurus, 3),
    'jarak_estimasi'    => $jarakEstimasi === null ? null : round($jarakEstimasi, 3),
    'bayar_ongkir'      => $bayarOngkir,
    'metode_bayar'      => $metodeBayar,
    'subtotal'          => $subtotal,
    'total'             => $total,
    'status'            => 'Diterima',
    'status_pembayaran' => 'Belum dibayar',
    'kode_unik'         => $kodeUnik,
    'batas_waktu_qris'  => $batasWaktuQris,
];

try {
    $newOrder = goodlife_db_create_order($newOrder);
} catch (Throwable $error) {
    error_log('Order submission database write failed: ' . $error->getMessage());
    goodlife_json_response(['ok' => false, 'error' => 'Pesanan gagal disimpan.'], 500);
}

// Kunci perangkat ke 1 pesanan aktif melalui cookie HttpOnly bertanda tangan HMAC
goodlife_set_active_order_cookie((string)$newOrder['id']);

if ($qrisPayload !== null) {
    $newOrder['qris_payload'] = $qrisPayload;
    $newOrder['qris_amount'] = $qrisAmountWithCode;
    $newOrder['kode_unik'] = $kodeUnik;
    $newOrder['qris_expires_in'] = 900;
}

try {
    require_once __DIR__ . '/../admin/includes/push.php';
    admin_push_send_new_order($newOrder);
} catch (Throwable $error) {
    error_log('New order Web Push failed for ' . $newOrder['id'] . ': ' . $error->getMessage());
}

unset($_SESSION['checkout_draft']);
goodlife_json_response(['ok' => true, 'order' => $newOrder]);
