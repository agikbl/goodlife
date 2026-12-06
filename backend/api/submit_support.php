<?php
// backend/api/submit_support.php — Menerima formulir bantuan/keluhan pelanggan
require_once __DIR__ . '/../bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    goodlife_json_response(['ok' => false, 'error' => 'Metode permintaan tidak diizinkan.'], 405);
}
goodlife_rate_limit('submit_support', 10, 60);

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    goodlife_json_response(['ok' => false, 'error' => 'Data pesan tidak valid.'], 400);
}

$nama = is_scalar($input['nama'] ?? null) ? trim((string)$input['nama']) : '';
$kontak = is_scalar($input['kontak'] ?? null) ? trim((string)$input['kontak']) : '';
$kategori = is_scalar($input['kategori'] ?? null) ? trim((string)$input['kategori']) : '';
$pesan = is_scalar($input['pesan'] ?? null) ? trim((string)$input['pesan']) : '';
$kategoriValid = ['Pesanan bermasalah', 'Pembayaran', 'Saran', 'Lainnya'];

if ($nama === '' || strlen($nama) > 100 || $kontak === '' || strlen($kontak) > 150 ||
    $pesan === '' || strlen($pesan) > 3000 || !in_array($kategori, $kategoriValid, true)) {
    goodlife_json_response(['ok' => false, 'error' => 'Lengkapi semua kolom dan pastikan panjang isian valid.'], 400);
}

try {
    goodlife_db_insert_support_message([
        'nama' => $nama,
        'kontak' => $kontak,
        'kategori' => $kategori,
        'pesan' => $pesan,
    ]);
} catch (Throwable $error) {
    error_log('Support message database write failed: ' . $error->getMessage());
    goodlife_json_response(['ok' => false, 'error' => 'Pesan gagal disimpan. Coba lagi nanti.'], 500);
}

goodlife_json_response(['ok' => true]);
