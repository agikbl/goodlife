<?php
/**
 * backend/database/tools/recalculate_saw.php
 * Skrip batch CLI untuk menghitung ulang peringkat rekomendasi SAW secara berkala
 * (mis. cron tengah malam sesuai SRS Sub-bab 2.5 butir 5 & NFR-002).
 *
 * Penggunaan: php backend/database/tools/recalculate_saw.php
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';

$result = goodlife_saw_get_recommendations(true, 6);
echo "SAW recalculated at {$result['generated_at']} (source: {$result['source']})\n";
foreach ($result['recommendations'] as $idx => $item) {
    $badge = $item['label_rekomendasi'] ?: 'Top Menu';
    echo sprintf(
        "  #%d [%s] %s (%s) — Vi=%.4f (Terjual=%d, Rating=%.2f, Harga=Rp%s)\n",
        $idx + 1,
        $badge,
        $item['nama'],
        $item['id'],
        $item['nilai_saw_vi'],
        $item['terjual'],
        $item['rating'],
        number_format($item['harga'], 0, ',', '.')
    );
}
