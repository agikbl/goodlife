<?php
/**
 * backend/database/saw_service.php
 * Sistem Pendukung Keputusan Rekomendasi Menu — Metode Simple Additive Weighting (SAW)
 * Mengacu pada SRS Good Life Parepare v0.3 (FR-003, Sub-bab 2.2, AD-04, Lampiran C poin 2):
 *   - C1: Jumlah Terjual (Benefit, bobot = 0.50)
 *   - C2: Rating Ulasan  (Benefit, bobot = 0.30)
 *   - C3: Harga Menu     (Cost,    bobot = 0.20)
 * Zero Schema Change: seluruh agregasi diambil dari tabel eksisting (produk, kategori,
 * pesanan, detail_pesanan, ulasan) dengan baseline observasi awal untuk cold-start
 * dan cache JSON ringan di /data/saw_cache.json.
 */

declare(strict_types=1);

const GOODLIFE_SAW_WEIGHT_TERJUAL = 0.50;
const GOODLIFE_SAW_WEIGHT_RATING  = 0.30;
const GOODLIFE_SAW_WEIGHT_HARGA   = 0.20;
const GOODLIFE_SAW_CACHE_TTL      = 21600; // 6 jam

/**
 * Jalur berkas cache SAW di direktori /data (terlindungi .htaccess & router whitelist).
 */
function goodlife_saw_cache_path(): string
{
    $root = defined('GOODLIFE_ROOT_PATH') ? GOODLIFE_ROOT_PATH : dirname(__DIR__, 2);
    return $root . '/data/saw_cache.json';
}

/**
 * Hapus cache SAW agar dihitung ulang pada permintaan berikutnya.
 */
function goodlife_saw_invalidate_cache(): void
{
    $path = goodlife_saw_cache_path();
    if (is_file($path)) {
        @unlink($path);
    }
}

/**
 * Dataset baseline observasi awal gerai Good Life Parepare (AD-04 / D-04 & TC-006)
 * digunakan saat histori transaksi Selesai / ulasan belum tersedia (cold-start).
 */
function goodlife_saw_baseline_map(): array
{
    return [
        // Urutan Terlaris Good Life (1 - 8)
        'keb7' => ['terjual' => 100, 'rating' => 4.9], // 1. Kebab Ayam
        'keb6' => ['terjual' => 92,  'rating' => 4.8], // 2. Kebab Beef
        'keb8' => ['terjual' => 88,  'rating' => 4.8], // 3. Kebab Beef Moza
        'bur4' => ['terjual' => 82,  'rating' => 4.7], // 4. Burger Ayam
        'bur7' => ['terjual' => 78,  'rating' => 4.7], // 5. Burger Beef Mozarellah
        'bur3' => ['terjual' => 72,  'rating' => 4.7], // 6. Burger Crispy Hot Spicy BBQ (#1 Menu Pedas)
        'cem4' => ['terjual' => 66,  'rating' => 4.6], // 7. Pangsit Goreng / Panggor (#2 Menu Pedas)
        'pis1' => ['terjual' => 60,  'rating' => 4.6], // 8. Piscok Coklat (#1 Menu Manis)

        // Urutan Menu Manis lanjutan (#2 & #3)
        'cem5' => ['terjual' => 36,  'rating' => 4.5], // Tekker Coklat (#2 Menu Manis)
        'kpi1' => ['terjual' => 44,  'rating' => 4.5], // Kebab Pisang Cocho Crunchy (#3 Menu Manis)
    ];
}

/**
 * Pemetaan kategori rasa ('Pedas', 'Manis', 'Umum') berbasis kategori & nama menu
 * tanpa perlu menambah kolom baru di tabel produk.
 */
function goodlife_saw_infer_flavor(array $product): string
{
    if (!empty($product['kategori_rasa']) && in_array($product['kategori_rasa'], ['Umum', 'Pedas', 'Manis'], true)) {
        return $product['kategori_rasa'];
    }

    $kategori = strtolower((string)($product['kategori'] ?? ''));
    $nama = strtolower((string)($product['nama'] ?? ''));

    $sweetCategories = ['piscok', 'kebab_pisang', 'basic_milk', 'signature_series'];
    if (in_array($kategori, $sweetCategories, true)) {
        return 'Manis';
    }

    $sweetKeywords = [
        'coklat', 'cokelat', 'cocho', 'choco', 'tiramisu', 'tiramisyu',
        'milo', 'pisang', 'matcha', 'taro', 'velvet', 'caramel', 'vanilla',
        'brown sugar', 'manis', 'susu', 'strawberry', 'mangga', 'leci', 'oreo', 'tekker'
    ];
    foreach ($sweetKeywords as $kw) {
        if (strpos($nama, $kw) !== false) {
            return 'Manis';
        }
    }

    $spicyIds = ['bur3', 'cem4'];
    if (in_array((string)($product['id'] ?? ''), $spicyIds, true)) {
        return 'Pedas';
    }

    $spicyKeywords = ['pedas', 'spicy', 'hot', 'sambal', 'geprek', 'balado', 'rica', 'lada hitam', 'pangsit goreng'];
    foreach ($spicyKeywords as $kw) {
        if (strpos($nama, $kw) !== false) {
            return 'Pedas';
        }
    }

    return 'Umum';
}

/**
 * Fungsi inti matematis Simple Additive Weighting (SAW) — murni & dapat diuji langsung (TC-005, TC-006, TC-033).
 *
 * Setiap item pada $candidates minimal berisi:
 *   id (string), nama (string), kategori (string), harga (int|float),
 *   terjual (int|float|null), rating (float|null), tersedia (bool), favorit (bool),
 *   opsional: kategori_rasa (string).
 *
 * @param array<int, array<string, mixed>> $candidates
 * @return array<int, array<string, mixed>> Terurut berdasarkan nilai_saw_vi DESC
 */
function goodlife_saw_calculate(array $candidates): array
{
    $baselineMap = goodlife_saw_baseline_map();
    $validItems = [];
    $hasRealSales = false;

    // Fase 1: Validasi & sanitasi input (TC-033: harga <= 0 dilewati, terjual negatif di-clamp ke 0)
    foreach ($candidates as $item) {
        if (!is_array($item)) {
            continue;
        }
        $id = (string)($item['id'] ?? '');
        if ($id === '') {
            continue;
        }
        $harga = is_numeric($item['harga'] ?? null) ? (float)$item['harga'] : 0.0;
        if ($harga <= 0) {
            // Sesuai TC-033: menu dengan harga 0 / tidak valid dilewati dari perhitungan SAW
            continue;
        }

        $rawTerjual = is_numeric($item['terjual'] ?? null) ? (float)$item['terjual'] : 0.0;
        $terjual = $rawTerjual < 0 ? 0.0 : $rawTerjual;
        if ($terjual > 0) {
            $hasRealSales = true;
        }

        $rawRating = is_numeric($item['rating'] ?? null) ? (float)$item['rating'] : null;
        if ($rawRating !== null && ($rawRating < 1.0 || $rawRating > 5.0)) {
            $rawRating = null;
        }

        $validItems[] = [
            'id' => $id,
            'nama' => (string)($item['nama'] ?? ''),
            'kategori' => (string)($item['kategori'] ?? ''),
            'kelompok' => (string)($item['kelompok'] ?? 'makanan'),
            'harga' => $harga,
            'terjual' => $terjual,
            'rating' => $rawRating,
            'tersedia' => !array_key_exists('tersedia', $item) || (bool)$item['tersedia'],
            'favorit' => !empty($item['favorit']),
            'gambar' => (string)($item['gambar'] ?? ''),
            'kategori_rasa' => goodlife_saw_infer_flavor($item),
        ];
    }

    if (empty($validItems)) {
        return [];
    }

    // Hitung rata-rata rating riil jika ada, untuk fallback item yang belum punya ulasan
    $realRatings = array_values(array_filter(
        array_map(static fn($i) => $i['rating'], $validItems),
        static fn($r) => $r !== null
    ));
    $avgRealRating = !empty($realRatings) ? (array_sum($realRatings) / count($realRatings)) : null;

    // Fase 2: Terapkan baseline cold-start (AD-04 / TC-006) jika seluruh terjual == 0 atau rating NULL
    foreach ($validItems as &$item) {
        $base = $baselineMap[$item['id']] ?? null;
        if (!$hasRealSales) {
            if ($base !== null) {
                $item['terjual_eff'] = (float)$base['terjual'];
            } else {
                $item['terjual_eff'] = $item['favorit'] ? 18.0 : 10.0;
            }
            $item['sumber_data'] = 'baseline';
        } else {
            $item['terjual_eff'] = $item['terjual'];
            $item['sumber_data'] = 'histori';
        }

        if ($item['rating'] !== null) {
            $item['rating_eff'] = $item['rating'];
        } elseif ($base !== null) {
            $item['rating_eff'] = (float)$base['rating'];
        } elseif ($avgRealRating !== null) {
            $item['rating_eff'] = round($avgRealRating, 2);
        } else {
            $item['rating_eff'] = $item['favorit'] ? 4.4 : 4.2;
        }
    }
    unset($item);

    // Fase 3: Cari Max(C1), Max(C2), Min(C3) — jamin tidak ada pembagian dengan nol
    $maxTerjual = max(array_column($validItems, 'terjual_eff'));
    $maxRating  = max(array_column($validItems, 'rating_eff'));
    $minHarga   = min(array_column($validItems, 'harga'));

    if ($maxTerjual <= 0) {
        $maxTerjual = 1.0;
    }
    if ($maxRating <= 0) {
        $maxRating = 5.0;
    }

    // Fase 4: Normalisasi Matriks Keputusan (R) & Hitung Nilai Preferensi (Vi)
    $ranked = [];
    foreach ($validItems as $item) {
        $r1 = $item['terjual_eff'] / $maxTerjual; // Benefit: x_ij / Max(x_ij)
        $r2 = $item['rating_eff'] / $maxRating;   // Benefit: x_ij / Max(x_ij)
        $r3 = $minHarga / $item['harga'];         // Cost:    Min(x_ij) / x_ij

        $vi = (GOODLIFE_SAW_WEIGHT_TERJUAL * $r1)
            + (GOODLIFE_SAW_WEIGHT_RATING * $r2)
            + (GOODLIFE_SAW_WEIGHT_HARGA * $r3);

        $ranked[] = [
            'id' => $item['id'],
            'nama' => $item['nama'],
            'kategori' => $item['kategori'],
            'kelompok' => $item['kelompok'],
            'harga' => (int)round($item['harga']),
            'terjual' => (int)round($item['terjual_eff']),
            'rating' => round($item['rating_eff'], 2),
            'tersedia' => $item['tersedia'],
            'favorit' => $item['favorit'],
            'gambar' => $item['gambar'],
            'kategori_rasa' => $item['kategori_rasa'],
            'sumber_data' => $item['sumber_data'],
            'r1' => round($r1, 4),
            'r2' => round($r2, 4),
            'r3' => round($r3, 4),
            'nilai_saw_vi' => round($vi, 4),
            'label_rekomendasi' => null,
        ];
    }

    // Urutkan: Vi tertinggi -> terjual tertinggi -> rating tertinggi -> harga termurah -> id
    usort($ranked, static function (array $a, array $b): int {
        if ($b['nilai_saw_vi'] !== $a['nilai_saw_vi']) {
            return $b['nilai_saw_vi'] <=> $a['nilai_saw_vi'];
        }
        if ($b['terjual'] !== $a['terjual']) {
            return $b['terjual'] <=> $a['terjual'];
        }
        if ($b['rating'] !== $a['rating']) {
            return $b['rating'] <=> $a['rating'];
        }
        if ($a['harga'] !== $b['harga']) {
            return $a['harga'] <=> $b['harga'];
        }
        return strcmp($a['id'], $b['id']);
    });

    // Fase 5: Sematkan Lencana Top Tier (Best Seller, Menu Pedas, Menu Manis)
    // Jika 1 menu menduduki 2 top tier sekaligus (mis. Best Seller & Menu Pedas), gabungkan label dengan " & "
    $bestSellerIdx = null;
    $pedasIdx = null;
    $manisIdx = null;

    foreach ($ranked as $idx => &$item) {
        $item['peringkat'] = $idx + 1;
        $item['labels'] = [];
        $item['is_dual_tier'] = false;
        if (!$item['tersedia']) {
            continue;
        }
        if ($bestSellerIdx === null) {
            $bestSellerIdx = $idx;
        }
        if ($pedasIdx === null && $item['kategori_rasa'] === 'Pedas') {
            $pedasIdx = $idx;
        }
        if ($manisIdx === null && $item['kategori_rasa'] === 'Manis') {
            $manisIdx = $idx;
        }
    }
    unset($item);

    if ($bestSellerIdx !== null) {
        $ranked[$bestSellerIdx]['labels'][] = 'Best Seller';
    }
    if ($pedasIdx !== null) {
        $ranked[$pedasIdx]['labels'][] = 'Menu Pedas';
    }
    if ($manisIdx !== null) {
        $ranked[$manisIdx]['labels'][] = 'Menu Manis';
    }

    foreach ($ranked as &$item) {
        if (!empty($item['labels'])) {
            $item['label_rekomendasi'] = implode(' & ', $item['labels']);
            $item['is_dual_tier'] = count($item['labels']) >= 2;
        }
    }
    unset($item);

    return $ranked;
}

/**
 * Ambil data agregasi produk, terjual, dan rating dari database lalu jalankan SAW.
 * Menyimpan cache ringan ke /data/saw_cache.json agar pemuatan katalog <= 2 detik (NFR-001).
 *
 * @param bool $forceRecalculate Paksa hitung ulang tanpa membaca cache
 * @param int  $limit Jumlah rekomendasi unggulan teratas untuk ditampilkan di slot A1
 * @return array{generated_at:string, source:string, recommendations:array, scores_by_id:array}
 */
function goodlife_saw_get_recommendations(bool $forceRecalculate = false, int $limit = 3): array
{
    $cachePath = goodlife_saw_cache_path();

    if (!$forceRecalculate && is_file($cachePath)) {
        $raw = @file_get_contents($cachePath);
        if (is_string($raw) && $raw !== '') {
            $cached = json_decode($raw, true);
            if (is_array($cached)
                && isset($cached['timestamp'], $cached['ranked'])
                && (time() - (int)$cached['timestamp']) < GOODLIFE_SAW_CACHE_TTL
                && is_array($cached['ranked'])) {
                return goodlife_saw_build_response($cached['ranked'], (string)($cached['generated_at'] ?? ''), $limit);
            }
        }
    }

    $pdo = goodlife_db();

    // Ambil seluruh produk menu (kecuali topping) beserta kelompok kategorinya & kategori_rasa eksplisit
    $productsStmt = $pdo->query(
        'SELECT p.id_produk AS id, p.nama_produk AS nama, p.id_kategori AS kategori,
                p.harga, pr.kategori_rasa, p.favorit, p.tersedia, p.jalur_gambar AS gambar,
                COALESCE(k.jenis_kelompok, \'makanan\') AS kelompok
         FROM produk p
         LEFT JOIN kategori k ON k.id_kategori = p.id_kategori
         LEFT JOIN produk_rasa pr ON pr.id_produk = p.id_produk
         WHERE p.jenis_produk = \'menu\'
         ORDER BY p.urutan_tampil, p.id_produk'
    );
    $products = $productsStmt->fetchAll();

    // C1: Total porsi terjual per produk dari pesanan berstatus Selesai
    $salesMap = [];
    $salesStmt = $pdo->query(
        'SELECT dp.id_produk, SUM(dp.jumlah) AS total_terjual
         FROM detail_pesanan dp
         INNER JOIN pesanan ps ON ps.id_pesanan = dp.id_pesanan
         WHERE ps.status_pesanan = \'Selesai\' AND dp.id_produk IS NOT NULL
         GROUP BY dp.id_produk'
    );
    foreach ($salesStmt->fetchAll() as $row) {
        $salesMap[(string)$row['id_produk']] = (int)$row['total_terjual'];
    }

    // C2: Rata-rata rating ulasan per produk (melalui pesanan -> detail_pesanan -> ulasan)
    $ratingMap = [];
    $ratingStmt = $pdo->query(
        'SELECT dp.id_produk, AVG(u.nilai_ulasan) AS avg_rating
         FROM ulasan u
         INNER JOIN pesanan ps ON ps.id_pesanan = u.id_pesanan
         INNER JOIN detail_pesanan dp ON dp.id_pesanan = ps.id_pesanan
         WHERE dp.id_produk IS NOT NULL
         GROUP BY dp.id_produk'
    );
    foreach ($ratingStmt->fetchAll() as $row) {
        if ($row['avg_rating'] !== null) {
            $ratingMap[(string)$row['id_produk']] = (float)$row['avg_rating'];
        }
    }

    $candidates = [];
    foreach ($products as $p) {
        $id = (string)$p['id'];
        $candidates[] = [
            'id' => $id,
            'nama' => (string)$p['nama'],
            'kategori' => (string)($p['kategori'] ?? ''),
            'kelompok' => (string)($p['kelompok'] ?? 'makanan'),
            'harga' => (int)$p['harga'],
            'kategori_rasa' => $p['kategori_rasa'] ?: null,
            'terjual' => $salesMap[$id] ?? 0,
            'rating' => $ratingMap[$id] ?? null,
            'tersedia' => (bool)$p['tersedia'],
            'favorit' => (bool)$p['favorit'],
            'gambar' => goodlife_media_url($p['gambar']),
        ];
    }

    $ranked = goodlife_saw_calculate($candidates);
    $generatedAt = (new DateTimeImmutable('now', new DateTimeZone('Asia/Makassar')))->format('Y-m-d H:i:s');

    // Simpan cache secara atomik (ignore jika direktori tidak writable)
    $cachePayload = json_encode([
        'timestamp' => time(),
        'generated_at' => $generatedAt,
        'ranked' => $ranked,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (is_string($cachePayload)) {
        @file_put_contents($cachePath, $cachePayload, LOCK_EX);
    }

    return goodlife_saw_build_response($ranked, $generatedAt, $limit);
}

/**
 * Susun daftar rekomendasi untuk seksi paling atas (A1):
 * Prioritaskan item tersedia yang memiliki lencana (Best Seller, Menu Pedas, Menu Manis),
 * lalu lengkapi dengan item tersedia ber-Vi tertinggi berikutnya hingga $limit.
 */
function goodlife_saw_build_response(array $ranked, string $generatedAt, int $limit = 4): array
{
    $scoresById = [];
    foreach ($ranked as $item) {
        $scoresById[$item['id']] = $item;
    }

    $available = array_values(array_filter($ranked, static fn($i) => !empty($i['tersedia'])));

    $badged = [];
    $others = [];
    foreach ($available as $item) {
        if (!empty($item['label_rekomendasi'])) {
            $badged[] = $item;
        } else {
            $others[] = $item;
        }
    }

    // Urutkan lencana: Best Seller (termasuk gabungan Best Seller & ...) selalu pertama, diikuti Menu Pedas, lalu Menu Manis
    $priorityOf = static function (array $item): int {
        $label = (string)($item['label_rekomendasi'] ?? '');
        if (strpos($label, 'Best Seller') !== false) return 1;
        if (strpos($label, 'Menu Pedas') !== false) return 2;
        if (strpos($label, 'Menu Manis') !== false) return 3;
        return 99;
    };
    usort($badged, static function (array $a, array $b) use ($priorityOf): int {
        return $priorityOf($a) <=> $priorityOf($b);
    });

    $recommendations = !empty($badged)
        ? array_slice($badged, 0, max(1, $limit))
        : array_slice($others, 0, max(1, $limit));
    $source = !empty($ranked) ? (string)($ranked[0]['sumber_data'] ?? 'baseline') : 'baseline';

    return [
        'generated_at' => $generatedAt,
        'source' => $source,
        'recommendations' => $recommendations,
        'scores_by_id' => $scoresById,
    ];
}
