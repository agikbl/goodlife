<?php
// backend/api/verify_captcha.php — Verifikasi CAPTCHA pada Step 1 (Informasi Kontak) halaman pembayaran
require_once __DIR__ . '/../bootstrap.php';
goodlife_start_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    goodlife_json_response(['ok' => false, 'error' => 'Metode permintaan tidak diizinkan.'], 405);
}
goodlife_rate_limit('verify_captcha', 20, 60);

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = [];
}

$draft = $_SESSION['checkout_draft'] ?? null;
$checkoutToken = is_scalar($input['checkout_token'] ?? null) ? (string)$input['checkout_token'] : '';
if (!is_array($draft) || !isset($draft['token'], $draft['expires_at']) ||
    $draft['expires_at'] < time() || !hash_equals((string)$draft['token'], $checkoutToken)) {
    goodlife_json_response(['ok' => false, 'error' => 'Sesi checkout sudah kedaluwarsa. Silakan kembali ke halaman Pesan.'], 403);
}

if (!GOODLIFE_CAPTCHA_ENABLED || !empty($draft['captcha_verified'])) {
    $_SESSION['checkout_draft']['captcha_verified'] = true;
    goodlife_json_response(['ok' => true]);
}

$captcha = is_scalar($input['captcha'] ?? null) ? trim((string)$input['captcha']) : '';
if (!goodlife_verify_captcha('customer', $captcha)) {
    goodlife_json_response(['ok' => false, 'error' => 'Kode keamanan salah atau kedaluwarsa. Ketuk tombol refresh kode lalu coba lagi.'], 400);
}

$_SESSION['checkout_draft']['captcha_verified'] = true;
goodlife_json_response(['ok' => true]);
