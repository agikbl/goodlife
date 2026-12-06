<?php
// backend/api/submit_review.php — Menerima ulasan pelanggan untuk pesanan yang telah selesai
require_once __DIR__ . '/../bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    goodlife_json_response(['ok' => false, 'error' => 'Metode permintaan tidak diizinkan.'], 405);
}
goodlife_rate_limit('submit_review', 10, 60);

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    goodlife_json_response(['ok' => false, 'error' => 'Data ulasan tidak valid.'], 400);
}

$orderId = is_scalar($input['order_id'] ?? null) ? strtoupper(trim((string)$input['order_id'])) : '';
$rawWhatsApp = is_scalar($input['whatsapp'] ?? null) ? (string)$input['whatsapp'] : '';
$whatsapp = goodlife_normalize_phone($rawWhatsApp);
$rating = filter_var($input['rating'] ?? null, FILTER_VALIDATE_INT);
$comment = is_scalar($input['komentar'] ?? null) ? trim((string)$input['komentar']) : '';

if (!preg_match('/^ORD[0-9]{9,}$/', $orderId) ||
    !goodlife_is_valid_phone($whatsapp) ||
    $rating === false || $rating < 1 || $rating > 5 ||
    $comment === '' || strlen($comment) > 2000) {
    goodlife_json_response(['ok' => false, 'error' => 'ID pesanan, nomor WhatsApp, rating, atau komentar tidak valid.'], 400);
}

try {
    $review = goodlife_db_review_order($orderId, $whatsapp, $rating, $comment);
    goodlife_json_response(['ok' => true, 'review' => $review]);
} catch (OutOfBoundsException $error) {
    goodlife_json_response(['ok' => false, 'error' => $error->getMessage()], 404);
} catch (DomainException $error) {
    goodlife_json_response(['ok' => false, 'already_reviewed' => true, 'error' => $error->getMessage()], 409);
} catch (Throwable $error) {
    error_log('Customer review submission failed: ' . $error->getMessage());
    goodlife_json_response(['ok' => false, 'error' => 'Ulasan gagal disimpan. Coba lagi.'], 500);
}
