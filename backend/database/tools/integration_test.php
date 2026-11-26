<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../connection.php';
require_once __DIR__ . '/../repository.php';

$assert = static function ($condition, $message) {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};

$cleanupActions = [];
$productId = null;
$categoryGroup = 'minuman';
$categoryId = null;
$categoryName = 'Kategori Uji ' . bin2hex(random_bytes(4));
$mediaPath = 'assets/menu/a1b2c3d4e5f60718293a4b5c6d7e8f90.jpg';

try {
    $pdo = goodlife_db();
    $pdo->exec("DELETE FROM detail_pesanan WHERE id_produk IN (SELECT id_produk FROM produk WHERE nama_produk LIKE 'Menu Uji%')");
    $pdo->exec("DELETE FROM produk WHERE nama_produk LIKE 'Menu Uji%'");
    $pdo->exec("DELETE FROM kategori WHERE nama_kategori LIKE 'Kategori Uji%'");

    $store = goodlife_db_store();
    $assert(is_string($store['nama']) && $store['nama'] !== '', 'Store name was not retrieved.');

    $createdCategory = goodlife_db_save_category('', $categoryName, $categoryGroup);
    $categoryId = $createdCategory['id'];
    $cleanupActions[] = static function () use ($categoryId) {
        goodlife_db_delete_category($categoryId);
    };
    $assert($createdCategory['nama'] === $categoryName, 'Created category name mismatch.');

    $savedProduct = goodlife_db_save_product([
        'id' => '',
        'nama' => 'Menu Uji Integrasi',
        'kategori' => $categoryId,
        'harga' => 1234,
        'favorit' => false,
        'tersedia' => true,
    ]);
    $productId = $savedProduct['product']['id'];
    $assert($savedProduct['product']['harga'] === 1234, 'New product did not persist.');

    $updatedProduct = goodlife_db_set_product_availability($productId, false);
    $assert($updatedProduct['tersedia'] === false, 'Product availability update did not persist.');
    goodlife_db_set_product_availability($productId, true);

    $rootPath = dirname(__DIR__, 3);
    $sourceImage = $rootPath . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR .
        'menu' . DIRECTORY_SEPARATOR . '4889408158e23784b54ac81696f30a78.jpg';
    $temporaryImage = tempnam(sys_get_temp_dir(), 'goodlife-integration-');
    if ($temporaryImage === false || !copy($sourceImage, $temporaryImage)) {
        throw new RuntimeException('Could not stage the existing image for the BLOB test.');
    }
    goodlife_db_save_media($mediaPath, $temporaryImage, 'image/jpeg');
    $storedMedia = goodlife_db_get_media($mediaPath);
    $assert($storedMedia !== null, 'Media BLOB could not be read back.');
    $assert((int)$storedMedia['byte_size'] === filesize($sourceImage), 'Media BLOB byte count differs.');
    $mediaHash = hash_init('sha256');
    for ($offset = 0, $size = (int)$storedMedia['byte_size']; $offset < $size; $offset += 256 * 1024) {
        $chunk = goodlife_db_get_media_chunk($mediaPath, $offset, min(256 * 1024, $size - $offset));
        if ($chunk === false) {
            throw new RuntimeException('Could not read the stored media BLOB in chunks.');
        }
        hash_update($mediaHash, $chunk);
    }
    $assert(hash_final($mediaHash, true) === $storedMedia['sha256'], 'Streamed BLOB hash does not match stored SHA-256.');
    unlink($temporaryImage);

    $orderPayload = [
        'nama_pemesan' => 'Pelanggan Integrasi',
        'whatsapp' => '6281234567890',
        'items' => [
            [
                'id' => $productId,
                'nama' => 'Menu Uji Integrasi',
                'harga' => 1234,
                'base_harga' => 1234,
                'qty' => 1,
                'notes' => 'Tanpa es',
                'toppings' => [],
            ],
        ],
        'pengiriman' => 'ambil',
        'waktu_pengambilan' => '17:30',
        'alamat' => '',
        'ongkir' => 0,
        'latitude' => null,
        'longitude' => null,
        'jarak_lurus' => null,
        'jarak_estimasi' => null,
        'bayar_ongkir' => null,
        'metode_bayar' => 'doku',
        'subtotal' => 1234,
        'total' => 1234,
        'status' => 'Diterima',
        'status_pembayaran' => 'Belum dibayar',
    ];
    $order = goodlife_db_create_order($orderPayload);
    $assert(isset($order['id']) && strpos($order['id'], 'ORD') === 0, 'Order creation failed to return a code.');

    $matchingOrders = goodlife_db_orders(['order_code' => $order['id']]);
    $assert(count($matchingOrders) === 1, 'Lookup by order code failed.');
    $assert($matchingOrders[0]['items'][0]['id'] === $productId, 'Order item was not matched correctly.');

    $advanced = goodlife_db_advance_order($order['id'], 'reject');
    $assert($advanced['status'] === 'Ditolak', 'Order status rejection failed.');

    $supportPayload = [
        'nama' => 'Uji Bantuan',
        'kontak' => '081234567890',
        'kategori' => 'Saran',
        'pesan' => 'Pesan pengujian integrasi database.',
    ];
    goodlife_db_insert_support_message($supportPayload);
    $latestSupport = goodlife_db_support_messages()[0] ?? null;
    $assert($latestSupport !== null && $latestSupport['nama'] === 'Uji Bantuan', 'Support message was not recorded.');

    $pushEndpoint = 'https://updates.push.services.mozilla.com/wpush/v2/test-' . bin2hex(random_bytes(8));
    goodlife_db_save_push_subscription($pushEndpoint, [
        'p256dh' => 'BNcRdreALRFXTkOOUHK1EtK2wtaz5Ry4YfYCA_0QTpQtUbVlUls0VJXg7A8u-Ts1XbjhazAkj7I99e8QcYP7DkM=',
        'auth' => 'tBHItJI5svbpez7KI4CCXg==',
    ]);
    $hasSubscription = array_filter(goodlife_db_push_subscriptions(), static function ($sub) use ($pushEndpoint) {
        return $sub['endpoint'] === $pushEndpoint;
    });
    $assert(!empty($hasSubscription), 'Push subscription was not saved.');
    goodlife_db_remove_push_subscription($pushEndpoint);

    echo 'All integration checks passed successfully against the MariaDB/MySQL database.' . PHP_EOL;
} finally {
    if ($productId !== null) {
        try {
            goodlife_db_delete_product($productId);
        } catch (Throwable $e) {
        }
    }
    goodlife_db_delete_media_if_unreferenced($mediaPath);
    foreach (array_reverse($cleanupActions) as $cleanup) {
        try {
            $cleanup();
        } catch (Throwable $e) {
        }
    }
}
