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
    define('GOODLIFE_CAPTCHA_ENABLED', false);
}

// Muat repository dan koneksi database
require_once GOODLIFE_DATABASE_PATH . '/repository.php';

/**
 * Periksa apakah request saat ini menggunakan HTTPS.
 */
function goodlife_is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    $forwardedProto = strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    return $forwardedProto === 'https';
}

/**
 * Kirim HTTP Security Headers standar (anti-clickjacking, MIME sniffing, CSP, HSTS).
 */
function goodlife_send_security_headers(): void
{
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }

    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(self)');
    header(
        "Content-Security-Policy: default-src 'self'; " .
        "script-src 'self' 'unsafe-inline' https://unpkg.com https://cdnjs.cloudflare.com; " .
        "style-src 'self' 'unsafe-inline' https://unpkg.com https://fonts.googleapis.com; " .
        "img-src 'self' data: blob: https:; " .
        "font-src 'self' data: https://fonts.gstatic.com; " .
        "connect-src 'self' https:; " .
        "frame-src 'self' https://www.google.com https://maps.google.com; " .
        "object-src 'none'; " .
        "base-uri 'self'; " .
        "form-action 'self'; " .
        "frame-ancestors 'none'"
    );

    if (goodlife_is_https()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

/**
 * Mulai sesi PHP dengan cookie yang diperkeras (HttpOnly, SameSite=Lax, strict mode).
 */
function goodlife_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => goodlife_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Cabut sesi admin secara otomatis saat berpindah ke halaman pelanggan publik,
 * tanpa menghapus sesi checkout pelanggan, lalu regenerasi ID sesi.
 */
function goodlife_revoke_admin_session_on_public_page(): void
{
    if (PHP_SAPI === 'cli') {
        return;
    }

    goodlife_start_session();

    $hasAdminSession = !empty($_SESSION['admin_authenticated'])
        || isset($_SESSION['admin_username'])
        || isset($_SESSION['admin_csrf_token'])
        || isset($_SESSION['admin_flash']);

    if (!$hasAdminSession) {
        return;
    }

    unset(
        $_SESSION['admin_authenticated'],
        $_SESSION['admin_username'],
        $_SESSION['admin_csrf_token'],
        $_SESSION['admin_flash']
    );

    if (!headers_sent()) {
        session_regenerate_id(true);
    }
}

/**
 * Pembatasan frekuensi request (rate limiting) berbasis IP per endpoint.
 */
function goodlife_rate_limit(string $bucket, int $maxAttempts = 20, int $windowSeconds = 60): void
{
    if (PHP_SAPI === 'cli') {
        return;
    }

    $ip = trim((string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'));
    $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'goodlife_ratelimit';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }

    $file = $dir . DIRECTORY_SEPARATOR . hash('sha256', $bucket . '|' . $ip) . '.json';
    $now = time();
    $cutoff = $now - $windowSeconds;
    $handle = @fopen($file, 'c+');
    if (!$handle) {
        return;
    }

    if (flock($handle, LOCK_EX)) {
        $raw = stream_get_contents($handle);
        $timestamps = json_decode($raw ?: '[]', true);
        if (!is_array($timestamps)) {
            $timestamps = [];
        }
        $timestamps = array_values(array_filter($timestamps, static function ($ts) use ($cutoff) {
            return is_int($ts) && $ts > $cutoff;
        }));

        if (count($timestamps) >= $maxAttempts) {
            $retryAfter = max(1, ($timestamps[0] + $windowSeconds) - $now);
            flock($handle, LOCK_UN);
            fclose($handle);
            if (!headers_sent()) {
                header('Retry-After: ' . $retryAfter);
            }
            goodlife_json_response([
                'ok' => false,
                'error' => 'Terlalu banyak permintaan. Silakan tunggu beberapa saat sebelum mencoba lagi.'
            ], 429);
        }

        $timestamps[] = $now;
        ftruncate($handle, 0);
        rewind($handle);
        fwrite($handle, json_encode($timestamps));
        fflush($handle);
        flock($handle, LOCK_UN);
    }
    fclose($handle);
}

if (PHP_SAPI !== 'cli') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    goodlife_send_security_headers();

    set_exception_handler(static function (Throwable $error): void {
        error_log('Unhandled exception: ' . $error->getMessage() . ' in ' . $error->getFile() . ':' . $error->getLine());
        $uri = (string)($_SERVER['REQUEST_URI'] ?? '');
        $isApi = strpos($uri, '/api/') !== false ||
            stripos((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false;

        if (!headers_sent()) {
            http_response_code(500);
        }
        if ($isApi) {
            goodlife_json_response(['ok' => false, 'error' => 'Terjadi kesalahan internal server.'], 500);
        }
        if (!headers_sent()) {
            header('Content-Type: text/html; charset=utf-8');
        }
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>500 — Gangguan Server</title></head><body><h1>500</h1><p>Terjadi gangguan pada server. Silakan coba beberapa saat lagi.</p></body></html>';
        exit;
    });
}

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
 * Format nomor WhatsApp untuk tampilan publik pelanggan ke format lokal 08xxxxxxxx.
 */
function goodlife_format_phone_display(string $raw): string
{
    $digits = preg_replace('/\D+/', '', $raw) ?? '';
    if (strpos($digits, '62') === 0) {
        return '0' . substr($digits, 2);
    }
    if (strpos($digits, '8') === 0) {
        return '0' . $digits;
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
 * Batas koordinat wilayah pesan-antar Kota Parepare (single source of truth).
 */
function goodlife_parepare_bounds(): array
{
    return [
        'min_lat' => -4.065,
        'max_lat' => -3.965,
        'min_lng' => 119.605,
        'max_lng' => 119.695,
    ];
}

/**
 * Periksa apakah koordinat berada di dalam wilayah layanan Kota Parepare.
 */
function goodlife_is_within_parepare(float $lat, float $lng): bool
{
    $bounds = goodlife_parepare_bounds();
    return $lat >= $bounds['min_lat'] && $lat <= $bounds['max_lat'] &&
        $lng >= $bounds['min_lng'] && $lng <= $bounds['max_lng'];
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
        $paymentStatus = (string)$row['status_pembayaran'];
        if (in_array($status, ['Selesai', 'Ditolak'], true) || $paymentStatus === 'Lunas') {
            goodlife_clear_active_order_cookie();
            return null;
        }
        return [
            'order_code'        => (string)$row['kode_pesanan'],
            'status'            => $status,
            'status_pembayaran' => $paymentStatus,
            'total'             => (int)$row['total_pembayaran'],
            'kode_unik'         => (int)($row['kode_unik'] ?? 0),
        ];
    } catch (Throwable $e) {
        error_log('Active order cookie lookup failed: ' . $e->getMessage());
        return null;
    }
}
