<?php
/**
 * backend/bootstrap.php — Inisialisasi Sentral Backend Good Life
 * Menyediakan konfigurasi dasar, penanganan error, helper respon JSON standar,
 * normalisasi nomor telepon WhatsApp, format mata uang Rupiah, dan Native Smart CAPTCHA.
 */

declare(strict_types=1);

// Cegah inisialisasi ganda
if (defined('GOODLIFE_BOOTSTRAP_LOADED')) {
    return;
}
define('GOODLIFE_BOOTSTRAP_LOADED', true);

// Definisi path penting sistem
define('GOODLIFE_ROOT_PATH', dirname(__DIR__));
define('GOODLIFE_BACKEND_PATH', __DIR__);
define('GOODLIFE_DATABASE_PATH', __DIR__ . '/database');
define('GOODLIFE_FRONTEND_PATH', dirname(__DIR__) . '/frontend');

// Toggle CAPTCHA (ubah ke false hanya saat development lokal)
if (!defined('GOODLIFE_CAPTCHA_ENABLED')) {
    define('GOODLIFE_CAPTCHA_ENABLED', true);
}

// Muat repository dan koneksi database
require_once GOODLIFE_DATABASE_PATH . '/repository.php';

/**
 * Kirim respons JSON terstandardisasi dan hentikan eksekusi skrip.
 */
function goodlife_json_response(array $payload, int $statusCode = 200): void
{
    if (!headers_sent()) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Normalisasi nomor WhatsApp ke standar format internasional Indonesia (628xxxxxxxx).
 */
function goodlife_normalize_phone(string $raw): string
{
    $digits = preg_replace('/\D+/', '', $raw) ?? '';
    if (strpos($digits, '0') === 0) {
        $digits = '62' . substr($digits, 1);
    } elseif (strpos($digits, '8') === 0) {
        $digits = '62' . $digits;
    }
    return $digits;
}

/**
 * Validasi apakah nomor WhatsApp sesuai standar nomor seluler Indonesia.
 */
function goodlife_is_valid_phone(string $phone): bool
{
    return (bool)preg_match('/^628[0-9]{7,11}$/', $phone);
}

/**
 * Format angka ke format mata uang Rupiah (contoh: Rp15.000).
 */
function goodlife_format_rupiah(float|int $amount): string
{
    return 'Rp' . number_format((float)$amount, 0, ',', '.');
}

/**
 * Hitung checksum CRC-16/CCITT-FALSE (EMVCo QRIS standard).
 */
function goodlife_qris_crc16(string $payload): string
{
    $crc = 0xFFFF;
    $len = strlen($payload);
    for ($i = 0; $i < $len; $i++) {
        $crc ^= ord($payload[$i]) << 8;
        for ($bit = 0; $bit < 8; $bit++) {
            $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1);
            $crc &= 0xFFFF;
        }
    }
    return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
}

/**
 * Konversi payload QRIS statis menjadi QRIS Dinamis dengan nominal transaksi (Tag 54)
 * menggunakan parser TLV EMVCo agar tidak pernah memotong nilai tag lain (mis. MCC 52/Currency 53).
 */
function goodlife_generate_dynamic_qris(string $staticPayload, int $amount): ?string
{
    $raw = trim($staticPayload);
    if ($raw === '' || $amount <= 0) {
        return null;
    }

    // Parse TLV (Tag 2 digit + Length 2 digit + Value)
    $tags = [];
    $pos = 0;
    $len = strlen($raw);
    while ($pos + 4 <= $len) {
        $tag = substr($raw, $pos, 2);
        $valLenStr = substr($raw, $pos + 2, 2);
        if (!ctype_digit($valLenStr)) {
            return null;
        }
        $valLen = (int)$valLenStr;
        $val = substr($raw, $pos + 4, $valLen);
        if (strlen($val) !== $valLen) {
            return null;
        }
        $pos += 4 + $valLen;
        if ($tag === '63' || $tag === '54') {
            continue; // Abaikan CRC lama & nominal lama
        }
        if ($tag === '01') {
            $val = '12'; // 11 = statis -> 12 = dinamis
        }
        $tags[] = [$tag, $val];
    }

    if (empty($tags)) {
        return null;
    }

    $amountStr = (string)$amount;
    $rebuilt = '';
    $insertedAmount = false;
    foreach ($tags as [$tag, $val]) {
        if ($tag === '58' && !$insertedAmount) {
            $rebuilt .= '54' . str_pad((string)strlen($amountStr), 2, '0', STR_PAD_LEFT) . $amountStr;
            $insertedAmount = true;
        }
        $rebuilt .= $tag . str_pad((string)strlen($val), 2, '0', STR_PAD_LEFT) . $val;
    }
    if (!$insertedAmount) {
        $rebuilt .= '54' . str_pad((string)strlen($amountStr), 2, '0', STR_PAD_LEFT) . $amountStr;
    }

    $rebuilt .= '6304';
    return $rebuilt . goodlife_qris_crc16($rebuilt);
}

/**
 * Buat kode CAPTCHA SVG visual dan simpan jawabannya di sesi PHP.
 * Menghasilkan gambar SVG berbasis teks grafis dengan garis noise & rotasi acak.
 */
function goodlife_generate_captcha(string $context = 'customer'): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        @session_start();
    }

    $chars = '23456789ABCDEFGHJKMNPRTUVWXYZ';
    $length = 5;
    $code = '';
    $maxIdx = strlen($chars) - 1;
    for ($i = 0; $i < $length; $i++) {
        $code .= $chars[random_int(0, $maxIdx)];
    }

    // Simpan ke sesi (case-insensitive, expire dalam 10 menit)
    $_SESSION['captcha_' . $context] = [
        'code'       => strtoupper($code),
        'expires_at' => time() + 600,
    ];

    // Bangun SVG image mandiri
    $width = 160;
    $height = 48;
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $width . '" height="' . $height . '" viewBox="0 0 ' . $width . ' ' . $height . '">';
    // Background halus
    $svg .= '<rect width="100%" height="100%" fill="#F7F4EE" rx="8"/>';

    // Garis noise anti-OCR
    $noiseColors = ['#C8D6CA', '#DEE1DB', '#A4BCA9', '#888D82'];
    for ($g = 0; $g < 4; $g++) {
        $x1 = random_int(5, 30);
        $y1 = random_int(5, 43);
        $x2 = random_int(125, 155);
        $y2 = random_int(5, 43);
        $stroke = $noiseColors[$g % count($noiseColors)];
        $svg .= '<line x1="' . $x1 . '" y1="' . $y1 . '" x2="' . $x2 . '" y2="' . $y2 . '" stroke="' . $stroke . '" stroke-width="2"/>';
    }

    // Karakter dengan rotasi dan offset
    $textColors = ['#16321F', '#234A2E', '#3E7A4F', '#1F472B'];
    $xStep = ($width - 32) / $length;
    for ($i = 0; $i < $length; $i++) {
        $char = $code[$i];
        $x = 18 + ($i * $xStep);
        $y = random_int(31, 36);
        $angle = random_int(-18, 18);
        $color = $textColors[$i % count($textColors)];
        $svg .= '<text x="' . $x . '" y="' . $y . '" fill="' . $color . '" font-size="24" font-weight="bold" font-family="monospace, sans-serif" transform="rotate(' . $angle . ' ' . $x . ' ' . $y . ')">' . htmlspecialchars($char, ENT_QUOTES, 'UTF-8') . '</text>';
    }

    // Titik-titik noise
    for ($d = 0; $d < 16; $d++) {
        $cx = random_int(5, 155);
        $cy = random_int(5, 43);
        $r = random_int(1, 2);
        $svg .= '<circle cx="' . $cx . '" cy="' . $cy . '" r="' . $r . '" fill="#3E7A4F" opacity="0.35"/>';
    }

    $svg .= '</svg>';

    return [
        'svg'     => 'data:image/svg+xml;base64,' . base64_encode($svg),
        'raw_svg' => $svg,
        'code'    => $code,
        'context' => $context
    ];
}

/**
 * Verifikasi jawaban CAPTCHA terhadap sesi tersimpan (one-time use).
 */
function goodlife_verify_captcha(string $context, ?string $input): bool
{
    if (!GOODLIFE_CAPTCHA_ENABLED) {
        return true;
    }
    if (session_status() !== PHP_SESSION_ACTIVE) {
        @session_start();
    }

    $stored = $_SESSION['captcha_' . $context] ?? null;
    // Langsung hapus jawaban dari sesi agar tidak bisa digunakan berulang kali
    unset($_SESSION['captcha_' . $context]);

    if (!is_array($stored) || !isset($stored['code'], $stored['expires_at'])) {
        return false;
    }

    if ($stored['expires_at'] < time()) {
        return false;
    }

    $userInput = strtoupper(trim((string)$input));
    if ($userInput === '') {
        return false;
    }

    return hash_equals((string)$stored['code'], $userInput);
}

/**
 * Kunci HMAC internal untuk menandatangani cookie perangkat (gl_active_order).
 */
function goodlife_device_cookie_secret(): string
{
    $seed = GOODLIFE_ROOT_PATH . '|goodlife_active_order_v1';
    $localCfg = GOODLIFE_DATABASE_PATH . '/config.local.php';
    if (is_file($localCfg)) {
        $seed .= '|' . @md5_file($localCfg);
    }
    return hash('sha256', $seed, true);
}

/**
 * Setel cookie HttpOnly bertanda tangan HMAC untuk melacak 1 pesanan aktif per perangkat.
 */
function goodlife_set_active_order_cookie(string $orderCode): void
{
    $code = strtoupper(trim($orderCode));
    if ($code === '' || headers_sent()) {
        return;
    }
    $sig = hash_hmac('sha256', $code, goodlife_device_cookie_secret());
    $value = $code . '.' . $sig;
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    setcookie('gl_active_order', $value, [
        'expires'  => time() + 86400,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $_COOKIE['gl_active_order'] = $value;
}

/**
 * Hapus cookie pesanan aktif perangkat.
 */
function goodlife_clear_active_order_cookie(): void
{
    unset($_COOKIE['gl_active_order']);
    if (headers_sent()) {
        return;
    }
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    setcookie('gl_active_order', '', [
        'expires'  => time() - 3600,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/**
 * Baca & verifikasi cookie pesanan aktif perangkat.
 * Mengembalikan data ringkas pesanan jika masih aktif (belum Selesai / Ditolak),
 * atau null (serta membersihkan cookie) jika sudah selesai/tidak valid.
 */
function goodlife_get_active_order_from_cookie(): ?array
{
    $raw = $_COOKIE['gl_active_order'] ?? '';
    if (!is_string($raw) || strpos($raw, '.') === false) {
        return null;
    }
    [$code, $sig] = explode('.', $raw, 2);
    $code = strtoupper(trim($code));
    if ($code === '' || $sig === '') {
        goodlife_clear_active_order_cookie();
        return null;
    }
    $expectedSig = hash_hmac('sha256', $code, goodlife_device_cookie_secret());
    if (!hash_equals($expectedSig, $sig)) {
        goodlife_clear_active_order_cookie();
        return null;
    }

    try {
        $pdo = goodlife_db();
        $stmt = $pdo->prepare(
            'SELECT kode_pesanan, status_pesanan, status_pembayaran, total_pembayaran, kode_unik
             FROM pesanan
             WHERE kode_pesanan = ?
             LIMIT 1'
        );
        $stmt->execute([$code]);
        $row = $stmt->fetch();
        if (!$row) {
            goodlife_clear_active_order_cookie();
            return null;
        }
        $status = (string)$row['status_pesanan'];
        if (in_array($status, ['Selesai', 'Ditolak'], true)) {
            goodlife_clear_active_order_cookie();
            return null;
        }
        return [
            'order_code'        => (string)$row['kode_pesanan'],
            'status'            => $status,
            'status_pembayaran' => (string)$row['status_pembayaran'],
            'total'             => (int)$row['total_pembayaran'],
            'kode_unik'         => (int)($row['kode_unik'] ?? 0),
        ];
    } catch (Throwable $e) {
        error_log('Active order cookie lookup failed: ' . $e->getMessage());
        return null;
    }
}
