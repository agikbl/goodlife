<?php
// backend/api/submit_order.php — Membuat pesanan baru dengan pembayaran QRIS Dinamis atau Tunai
require_once __DIR__ . '/../bootstrap.php';
goodlife_start_session();
goodlife_rate_limit('submit_order', 10, 60);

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

if (GOODLIFE_CAPTCHA_ENABLED && empty($draft['captcha_verified'])) {
    goodlife_json_response(['ok' => false, 'error' => 'Verifikasi keamanan (CAPTCHA) belum diselesaikan di langkah Informasi Kontak.'], 403);
}

// Batas 1 perangkat = maksimal 1 pesanan yang belum lunas
$activeDeviceOrder = goodlife_get_active_order_from_cookie();
if ($activeDeviceOrder !== null) {
    goodlife_json_response([
        'ok' => false,
        'active_order_id' => $activeDeviceOrder['order_code'],
        'error' => 'Perangkat ini masih memiliki pesanan aktif yang belum lunas (' . $activeDeviceOrder['order_code'] . '). Selesaikan pembayaran terlebih dahulu sebelum memesan lagi.'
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
$rawJenisKelamin = is_scalar($input['jenis_kelamin'] ?? null) ? trim((string)$input['jenis_kelamin']) : '';
$jenisKelamin = $rawJenisKelamin === '' ? null : $rawJenisKelamin;
$pickupTime   = is_scalar($input['waktu_pengambilan'] ?? null) ? trim((string)$input['waktu_pengambilan']) : '';
$beliDiOutlet = filter_var($input['beli_di_outlet'] ?? false, FILTER_VALIDATE_BOOLEAN);
$pengiriman   = $input['pengiriman'] ?? ''; // 'ambil' | 'antar'
$alamat       = is_scalar($input['alamat'] ?? null) ? trim((string)$input['alamat']) : '';
$patokanLokasi = is_scalar($input['patokan_lokasi'] ?? null) ? trim((string)$input['patokan_lokasi']) : '';
$latitude     = is_numeric($input['latitude'] ?? null) ? (float)$input['latitude'] : null;
$longitude    = is_numeric($input['longitude'] ?? null) ? (float)$input['longitude'] : null;
$bayarOngkir  = $input['bayar_ongkir'] ?? null; // 'qris' | 'tunai' | null
$metodeBayar  = $input['metode_bayar'] ?? '';   // 'qris' | 'tunai'

if (!goodlife_is_valid_phone($whatsapp)) {
    goodlife_json_response(['ok' => false, 'error' => 'Nomor WhatsApp tidak valid. Gunakan format nomor aktif Indonesia.'], 400);
}

$alamatLen = function_exists('mb_strlen') ? mb_strlen($alamat, 'UTF-8') : strlen($alamat);
if ($alamatLen < 8 || $alamatLen > 500) {
    goodlife_json_response(['ok' => false, 'error' => 'Alamat pemesan minimal 8 karakter dan maksimal 500 karakter.'], 400);
}

if ($customerName === '' || strlen($customerName) > 100 ||
    ($jenisKelamin !== null && !in_array($jenisKelamin, ['Laki-laki', 'Perempuan'], true)) ||
    strlen($patokanLokasi) > 500 ||
    !in_array($pengiriman, ['ambil', 'antar'], true) ||
    !in_array($metodeBayar, ['qris', 'tunai'], true)) {
    goodlife_json_response(['ok' => false, 'error' => 'Data kontak, jenis kelamin, alamat, atau metode pembayaran tidak lengkap.'], 400);
}

if ($metodeBayar === 'tunai' && empty($store['menerima_tunai'])) {
    goodlife_json_response(['ok' => false, 'error' => 'Toko sedang tidak menerima pembayaran tunai saat ini. Pilih QRIS Dinamis.'], 409);
}

if ($pengiriman === 'ambil') {
    if ($beliDiOutlet) {
        $pickupTime = '';
    } elseif (!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $pickupTime)) {
        goodlife_json_response(['ok' => false, 'error' => 'Perkiraan waktu pengambilan tidak valid.'], 400);
    }
} elseif ($pickupTime !== '') {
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

    if (!goodlife_is_within_parepare($latitude, $longitude)) {
        goodlife_json_response(['ok' => false, 'error' => 'Lokasi berada di luar jangkauan pesan-antar Good Life Parepare.'], 400);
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

// Pembelian mulai dari Rp200.000 wajib menggunakan QRIS
if ($total >= 200000 && $metodeBayar !== 'qris') {
    goodlife_json_response(['ok' => false, 'error' => 'Pembelian mulai dari Rp200.000 ke atas diwajibkan menggunakan pembayaran QRIS.'], 400);
}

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
$qrisLockAcquired = false;

try {
    if ($qrisAmount > 0) {
        $qrisLockAcquired = goodlife_db_acquire_qris_lock(5);
        $kodeUnik = goodlife_db_generate_unique_code(50);
        $qrisAmountWithCode = $qrisAmount + $kodeUnik;
        try {
            $qrisConfig = goodlife_db_qris_settings();
            $qrisPayload = goodlife_generate_dynamic_qris((string)($qrisConfig['payload'] ?? ''), $qrisAmountWithCode);
        } catch (Throwable $e) {
            error_log('QRIS settings read failed: ' . $e->getMessage());
        }
        if ($qrisPayload === null) {
            if ($qrisLockAcquired) {
                goodlife_db_release_qris_lock();
                $qrisLockAcquired = false;
            }
            goodlife_json_response(['ok' => false, 'error' => 'Konfigurasi QRIS toko belum tersedia. Silakan hubungi admin.'], 503);
        }
        $batasWaktuQris = (new DateTimeImmutable('+15 minutes', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
    }

    $newOrder = [
        'nama_pemesan'      => $customerName,
        'jenis_kelamin'     => $jenisKelamin,
        'whatsapp'          => $whatsapp,
        'items'             => $draft['items'],
        'pengiriman'        => $pengiriman,
        'waktu_pengambilan' => ($pengiriman === 'ambil' && !$beliDiOutlet && $pickupTime !== '') ? $pickupTime : null,
        'beli_di_outlet'    => $pengiriman === 'ambil' && $beliDiOutlet,
        'alamat'            => $alamat,
        'patokan_lokasi'    => $pengiriman === 'antar' ? $patokanLokasi : '',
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

    $newOrder = goodlife_db_create_order($newOrder);
} catch (Throwable $error) {
    error_log('Order submission database write failed: ' . $error->getMessage());
    if ($qrisLockAcquired) {
        goodlife_db_release_qris_lock();
        $qrisLockAcquired = false;
    }
    goodlife_json_response(['ok' => false, 'error' => 'Pesanan gagal disimpan.'], 500);
} finally {
    if ($qrisLockAcquired) {
        goodlife_db_release_qris_lock();
    }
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
