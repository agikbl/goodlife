<?php
// backend/api/captcha.php — Endpoint penyedia CAPTCHA untuk pemesanan pelanggan
require_once __DIR__ . '/../bootstrap.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
$captcha = goodlife_generate_captcha('customer');

if (isset($_GET['format']) && $_GET['format'] === 'json') {
    goodlife_json_response(['ok' => true, 'captcha' => $captcha['svg']]);
}

header('Content-Type: image/svg+xml; charset=utf-8');
echo $captcha['raw_svg'];
exit;
