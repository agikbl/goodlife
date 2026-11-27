<?php
// backend/api/start_checkout.php — Memvalidasi item keranjang dan membuat sesi checkout draft dengan CAPTCHA
session_start();
require_once __DIR__ . '/../bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    goodlife_json_response(['ok' => false, 'error' => 'Metode permintaan tidak diizinkan.'], 405);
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

$input = json_decode(file_get_contents('php://input'), true);
$items = is_array($input) ? ($input['items'] ?? null) : null;
if (!is_array($items) || !$items) {
    goodlife_json_response(['ok' => false, 'error' => 'Keranjang pesanan masih kosong.'], 400);
}

// Verifikasi CAPTCHA Anti-Bot
$captcha = is_scalar($input['captcha'] ?? null) ? trim((string)$input['captcha']) : '';
if (!goodlife_verify_captcha('customer', $captcha)) {
    goodlife_json_response(['ok' => false, 'error' => 'Kode CAPTCHA salah atau telah kedaluwarsa. Silakan ketuk refresh kode dan coba lagi.'], 400);
}

try {
    $store = goodlife_db_store();
    $menu = goodlife_db_products();
    $categoryRecords = goodlife_db_categories();
} catch (Throwable $error) {
    error_log('Checkout database read failed: ' . $error->getMessage());
    goodlife_json_response(['ok' => false, 'error' => 'Data toko atau menu tidak dapat dibaca. Silakan coba lagi nanti.'], 500);
}

if (array_key_exists('is_open', $store) && $store['is_open'] !== true) {
    $activity = is_string($store['activity'] ?? null) ? $store['activity'] : 'Tutup sementara';
    goodlife_json_response(['ok' => false, 'error' => 'Toko sedang tutup (' . $activity . ') dan belum menerima pesanan baru.'], 423);
}

$menuById = [];
foreach ($menu as $menuItem) {
    if (isset($menuItem['id'])) {
        $menuById[$menuItem['id']] = $menuItem;
    }
}

$categoryGroups = [];
foreach ($categoryRecords as $categoryRecord) {
    if (is_array($categoryRecord) && isset($categoryRecord['id']) &&
        in_array($categoryRecord['kelompok'] ?? '', ['makanan', 'minuman'], true)) {
        $categoryGroups[$categoryRecord['id']] = $categoryRecord['kelompok'];
    }
}

$draftItems = [];
$subtotal = 0;

foreach ($items as $item) {
    if (!is_array($item)) {
        goodlife_json_response(['ok' => false, 'error' => 'Detail item pesanan tidak valid.'], 400);
    }

    $menuId = is_scalar($item['id'] ?? null) ? (string)$item['id'] : '';
    $menuItem = $menuById[$menuId] ?? null;
    $quantity = filter_var($item['qty'] ?? null, FILTER_VALIDATE_INT);
    $category = $menuItem['kategori'] ?? '';
    $isFood = ($categoryGroups[$category] ?? '') === 'makanan';
    $isDrink = ($categoryGroups[$category] ?? '') === 'minuman';

    if (!$menuItem || (array_key_exists('tersedia', $menuItem) && !$menuItem['tersedia']) ||
        (!$isFood && !$isDrink) || $quantity === false || $quantity < 1 || $quantity > 99) {
        goodlife_json_response(['ok' => false, 'error' => 'Menu atau jumlah item tidak valid.'], 400);
    }

    $toppingIds = $item['toppings'] ?? [];
    if (!is_array($toppingIds)) {
        goodlife_json_response(['ok' => false, 'error' => 'Pilihan topping tidak valid.'], 400);
    }

    $allowedToppingCategory = $isDrink ? 'extra_topping_minuman' : 'extra_topping_makanan';
    $selectedToppings = [];
    $seenToppings = [];
    $toppingTotal = 0;

    foreach ($toppingIds as $topping) {
        $toppingId = is_array($topping) && is_scalar($topping['id'] ?? null)
            ? (string)$topping['id']
            : (is_scalar($topping) ? (string)$topping : '');
        $toppingItem = $menuById[$toppingId] ?? null;
        if (!$toppingItem || (array_key_exists('tersedia', $toppingItem) && !$toppingItem['tersedia']) ||
            ($toppingItem['kategori'] ?? '') !== $allowedToppingCategory || isset($seenToppings[$toppingId])) {
            goodlife_json_response(['ok' => false, 'error' => 'Pilihan topping tidak cocok dengan menu.'], 400);
        }
        $seenToppings[$toppingId] = true;
        $toppingPrice = (int)$toppingItem['harga'];
        $toppingTotal += $toppingPrice;
        $selectedToppings[] = [
            'id' => $toppingId,
            'nama' => $toppingItem['nama'],
            'harga' => $toppingPrice,
        ];
    }

    $basePrice = (int)$menuItem['harga'];
    $itemPrice = $basePrice + $toppingTotal;
    $subtotal += $itemPrice * $quantity;
    $draftItems[] = [
        'id' => $menuId,
        'nama' => $menuItem['nama'],
        'harga' => $itemPrice,
        'base_harga' => $basePrice,
        'qty' => $quantity,
        'notes' => substr(trim((string)($item['notes'] ?? '')), 0, 500),
        'toppings' => $selectedToppings,
    ];
}

$token = bin2hex(random_bytes(32));
$_SESSION['checkout_draft'] = [
    'token' => $token,
    'items' => $draftItems,
    'subtotal' => $subtotal,
    'expires_at' => time() + 1800,
];

goodlife_json_response([
    'ok' => true,
    'redirect' => 'pembayaran.php',
    'token' => $token
]);
