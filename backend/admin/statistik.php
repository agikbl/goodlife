<?php
require __DIR__ . '/includes/bootstrap.php';
admin_require_auth();

$csrf = admin_csrf_token();
$statusFilter = trim((string)($_GET['status'] ?? ''));
if (!in_array($statusFilter, ['', 'Baru', 'Ditangani', 'Selesai'], true)) {
    $statusFilter = '';
}

$visitStats = [
    'today_date' => (new DateTimeImmutable('now', new DateTimeZone('Asia/Makassar')))->format('Y-m-d'),
    'today_visits' => 0,
    'today_unique' => 0,
    'total_visits' => 0,
    'total_unique' => 0,
    'by_page' => [],
];
$supportMessages = [];

try {
    $visitStats = goodlife_db_visit_stats();
} catch (Throwable $e) {
    error_log('Failed loading website visit stats: ' . $e->getMessage());
}

try {
    $supportMessages = goodlife_db_support_messages();
} catch (Throwable $e) {
    error_log('Failed loading support messages: ' . $e->getMessage());
}

$totalSupport = count($supportMessages);
$newSupportCount = 0;
$handledSupportCount = 0;
foreach ($supportMessages as $item) {
    $st = (string)($item['status'] ?? 'Baru');
    if ($st === 'Baru') {
        $newSupportCount++;
    } elseif ($st === 'Ditangani' || $st === 'Selesai') {
        $handledSupportCount++;
    }
}

$filteredMessages = $statusFilter === ''
    ? $supportMessages
    : array_values(array_filter($supportMessages, static function ($item) use ($statusFilter) {
        return (string)($item['status'] ?? 'Baru') === $statusFilter;
    }));

$pageLabels = [
    '/beranda.php' => 'Beranda',
    '/pesan.php' => 'Katalog & Pesan',
    '/pembayaran.php' => 'Checkout & Pembayaran',
    '/faq.php' => 'FAQ',
    '/support.php' => 'Support / Bantuan',
];

/**
 * Bangun tautan balasan otomatis untuk tombol "Kontak Sekarang!":
 * - Email -> Gmail Compose (mail.google.com)
 * - Nomor WhatsApp -> WhatsApp (wa.me)
 */
function admin_build_support_contact_action(array $msg): array
{
    $rawContact = trim((string)($msg['kontak'] ?? ''));
    $nama = trim((string)($msg['nama'] ?? 'Pelanggan'));
    $kategori = trim((string)($msg['kategori'] ?? 'Bantuan'));
    $isi = trim((string)($msg['pesan'] ?? ''));
    $snippet = mb_strlen($isi) > 120 ? (mb_substr($isi, 0, 120) . '...') : $isi;

    // 1. Cek apakah kontak berupa Email
    if ($rawContact !== '' && filter_var($rawContact, FILTER_VALIDATE_EMAIL)) {
        $subject = 'Balasan Good Life Parepare — ' . $kategori;
        $body = "Halo Kak {$nama},\n\n"
            . "Terima kasih telah menghubungi Good Life Parepare terkait \"{$kategori}\".\n"
            . "Menanggapi pesan Anda:\n\"{$snippet}\"\n\n"
            . "Salam hangat,\nTim Good Life Parepare";
        $gmailUrl = 'https://mail.google.com/mail/?view=cm&fs=1'
            . '&to=' . rawurlencode($rawContact)
            . '&su=' . rawurlencode($subject)
            . '&body=' . rawurlencode($body);

        return [
            'channel' => 'email',
            'channel_label' => 'Email (Gmail)',
            'url' => $gmailUrl,
            'btn_class' => 'btn--gmail',
            'disabled' => false,
        ];
    }

    // 2. Cek apakah kontak berupa nomor WhatsApp (08..., +628..., 628..., 8...)
    $digitsOnly = preg_replace('/\D+/', '', $rawContact) ?? '';
    $normalizedWa = goodlife_normalize_phone($rawContact);
    $looksLikePhone = $rawContact !== ''
        && !preg_match('/[a-zA-Z@]/', $rawContact)
        && (goodlife_is_valid_phone($normalizedWa) || (strlen($digitsOnly) >= 9 && strlen($digitsOnly) <= 15));

    if ($looksLikePhone) {
        $targetPhone = goodlife_is_valid_phone($normalizedWa) ? $normalizedWa : $digitsOnly;
        $waText = "Halo Kak {$nama}, kami dari tim Good Life Parepare menanggapi pesan Anda terkait \"{$kategori}\": \"{$snippet}\"";
        $waUrl = 'https://wa.me/' . rawurlencode($targetPhone) . '?text=' . rawurlencode($waText);

        return [
            'channel' => 'whatsapp',
            'channel_label' => 'WhatsApp',
            'url' => $waUrl,
            'wa_phone' => $targetPhone,
            'wa_text' => $waText,
            'btn_class' => 'btn--wa',
            'disabled' => false,
        ];
    }

    return [
        'channel' => 'other',
        'channel_label' => 'Kontak Lain',
        'url' => '',
        'btn_class' => 'btn--secondary',
        'disabled' => true,
    ];
}

$pageTitle = 'Statistik & Support';
$activePage = 'statistik';
require __DIR__ . '/includes/header.php';
?>
<style>
.stat-sub{display:block;margin-top:.35rem;font-size:.78rem;color:var(--grey-700)}
.filter-tabs{display:flex;gap:.4rem;flex-wrap:wrap}
.filter-tab{
  display:inline-flex;align-items:center;gap:.35rem;
  padding:.42rem .8rem;border-radius:var(--radius);
  border:1px solid var(--border);background:var(--white);
  color:var(--grey-700);font-weight:700;font-size:.8rem;
  transition:background-color .15s ease,border-color .15s ease,color .15s ease;
}
.filter-tab:hover{border-color:var(--green-500);color:var(--green-900)}
.filter-tab.is-active{background:var(--green-900);border-color:var(--green-900);color:var(--white)}
.section-stack{display:grid;gap:1.25rem}
.support-msg-text{margin:0;white-space:pre-wrap;word-break:break-word;line-height:1.5;max-width:400px}
.contact-meta{display:grid;gap:.2rem}
.contact-meta strong{color:var(--green-900)}
.btn--wa{background:#1F7A3E;color:#fff;border-color:#1F7A3E}
.btn--wa:hover:not(:disabled){background:#165E2E;border-color:#165E2E}
.btn--gmail{background:#B9382E;color:#fff;border-color:#B9382E}
.btn--gmail:hover:not(:disabled){background:#942A22;border-color:#942A22}
.support-actions{display:flex;flex-direction:column;gap:.45rem;align-items:flex-start}
.status-select-form{display:flex;gap:.35rem;align-items:center;flex-wrap:wrap}
.status-select-form select{
  border:1.5px solid var(--border);border-radius:var(--radius);
  padding:.35rem .5rem;font-size:.78rem;background:var(--white);color:var(--ink);
}
.status-select-form button{padding:.36rem .65rem;font-size:.76rem}
.page-breakdown{display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:.75rem}
.page-chip{
  border:1px solid var(--border);border-radius:var(--radius);
  padding:.75rem .9rem;background:var(--surface-alt);
  display:grid;gap:.2rem;
}
.page-chip__name{font-size:.82rem;font-weight:700;color:var(--green-900)}
.page-chip__nums{font-size:.8rem;color:var(--grey-700)}
@media(max-width:760px){
  .support-msg-text{max-width:none}
  .support-actions{width:100%}
  .support-actions > .btn{width:100%}
  .status-select-form{width:100%}
  .status-select-form select{flex:1 1 auto}
  .page-breakdown{grid-template-columns:repeat(2,minmax(0,1fr));gap:.55rem}
  .page-chip{padding:.6rem .7rem}
}
</style>

<div class="page-head">
  <div>
    <h1>Statistik &amp; Support</h1>
    <p>Pantau kunjungan website Good Life dan tanggapi laporan pelanggan dari halaman Support.</p>
  </div>
</div>

<section class="grid stats" aria-label="Ringkasan statistik dan support">
  <div class="card stat-card">
    <span class="stat-label">Kunjungan Hari Ini</span>
    <span class="stat-value"><?php echo number_format($visitStats['today_visits'], 0, ',', '.'); ?></span>
    <span class="stat-sub"><?php echo number_format($visitStats['today_unique'], 0, ',', '.'); ?> pengunjung unik (<?php echo admin_h($visitStats['today_date']); ?> WITA)</span>
  </div>
  <div class="card stat-card">
    <span class="stat-label">Total Kunjungan (Selama Alive)</span>
    <span class="stat-value"><?php echo number_format($visitStats['total_visits'], 0, ',', '.'); ?></span>
    <span class="stat-sub"><?php echo number_format($visitStats['total_unique'], 0, ',', '.'); ?> pengunjung unik sepanjang waktu</span>
  </div>
  <div class="card stat-card">
    <span class="stat-label">Total Laporan Support</span>
    <span class="stat-value"><?php echo number_format($totalSupport, 0, ',', '.'); ?></span>
    <span class="stat-sub"><?php echo number_format($handledSupportCount, 0, ',', '.'); ?> sudah ditangani / selesai</span>
  </div>
  <div class="card stat-card">
    <span class="stat-label">Laporan Baru</span>
    <span class="stat-value"><?php echo number_format($newSupportCount, 0, ',', '.'); ?></span>
    <span class="stat-sub">Menunggu balasan tim Good Life</span>
  </div>
</section>

<div class="section-stack">
  <section class="card" aria-label="Rincian kunjungan per halaman">
    <div class="card-head">
      <h2>Rincian Kunjungan per Halaman</h2>
      <span class="muted">Tercatat otomatis setiap kunjungan halaman publik</span>
    </div>
    <?php if (empty($visitStats['by_page'])): ?>
      <div class="empty">Belum ada data kunjungan halaman yang tercatat.</div>
    <?php else: ?>
      <div class="page-breakdown">
        <?php foreach ($visitStats['by_page'] as $pageRow): ?>
          <?php $label = $pageLabels[$pageRow['halaman']] ?? $pageRow['halaman']; ?>
          <div class="page-chip">
            <span class="page-chip__name"><?php echo admin_h($label); ?></span>
            <span class="page-chip__nums">
              Hari ini: <strong><?php echo number_format($pageRow['today_visits'], 0, ',', '.'); ?></strong>
              &middot; Total: <strong><?php echo number_format($pageRow['total_visits'], 0, ',', '.'); ?></strong>
            </span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <section class="card" aria-label="Daftar laporan support pelanggan">
    <div class="card-head">
      <h2>Laporan &amp; Pesan Support (<?php echo count($filteredMessages); ?>)</h2>
      <div class="filter-tabs" role="navigation" aria-label="Filter status laporan">
        <a class="filter-tab <?php echo $statusFilter === '' ? 'is-active' : ''; ?>" href="statistik.php">Semua</a>
        <a class="filter-tab <?php echo $statusFilter === 'Baru' ? 'is-active' : ''; ?>" href="statistik.php?status=Baru">Baru</a>
        <a class="filter-tab <?php echo $statusFilter === 'Ditangani' ? 'is-active' : ''; ?>" href="statistik.php?status=Ditangani">Ditangani</a>
        <a class="filter-tab <?php echo $statusFilter === 'Selesai' ? 'is-active' : ''; ?>" href="statistik.php?status=Selesai">Selesai</a>
      </div>
    </div>

    <?php if (empty($filteredMessages)): ?>
      <div class="empty">
        <?php echo $statusFilter === ''
            ? 'Belum ada laporan atau pesan masuk dari halaman Support.'
            : 'Tidak ada laporan dengan status "' . admin_h($statusFilter) . '".'; ?>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Waktu (WITA)</th>
              <th>Pelanggan &amp; Kontak</th>
              <th>Kategori</th>
              <th>Isi Pesan</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($filteredMessages as $msg): ?>
              <?php
              $contactAction = admin_build_support_contact_action($msg);
              $status = (string)($msg['status'] ?? 'Baru');
              $badgeClass = 'badge--warning';
              if ($status === 'Ditangani') {
                  $badgeClass = 'badge--info';
              } elseif ($status === 'Selesai') {
                  $badgeClass = 'badge--success';
              }
              ?>
              <tr>
                <td data-label="Waktu" class="muted" style="white-space:nowrap"><?php echo admin_h($msg['tanggal']); ?></td>
                <td data-label="Pelanggan" class="td-stack">
                  <div class="contact-meta">
                    <strong><?php echo admin_h($msg['nama']); ?></strong>
                    <span><?php echo admin_h($msg['kontak']); ?></span>
                    <span>
                      <span class="badge <?php echo $contactAction['channel'] === 'whatsapp' ? 'badge--success' : ($contactAction['channel'] === 'email' ? 'badge--danger' : 'badge--neutral'); ?>">
                        <?php echo admin_h($contactAction['channel_label']); ?>
                      </span>
                    </span>
                  </div>
                </td>
                <td data-label="Kategori"><span class="badge badge--neutral"><?php echo admin_h($msg['kategori']); ?></span></td>
                <td data-label="Pesan" class="td-stack"><p class="support-msg-text"><?php echo admin_h($msg['pesan']); ?></p></td>
                <td data-label="Status"><span class="badge <?php echo $badgeClass; ?>"><?php echo admin_h($status); ?></span></td>
                <td data-label="Aksi" class="td-stack">
                  <div class="support-actions">
                    <?php if (!$contactAction['disabled']): ?>
                      <?php if ($contactAction['channel'] === 'whatsapp'): ?>
                        <a
                          class="btn <?php echo admin_h($contactAction['btn_class']); ?>"
                          href="<?php echo admin_h($contactAction['url']); ?>"
                          data-wa-phone="<?php echo admin_h($contactAction['wa_phone'] ?? ''); ?>"
                          data-wa-text="<?php echo admin_h($contactAction['wa_text'] ?? ''); ?>"
                        >Kontak Sekarang!</a>
                      <?php else: ?>
                        <a
                          class="btn <?php echo admin_h($contactAction['btn_class']); ?>"
                          href="<?php echo admin_h($contactAction['url']); ?>"
                          target="_blank"
                          rel="noopener noreferrer"
                        >Kontak Sekarang!</a>
                      <?php endif; ?>
                    <?php else: ?>
                      <button class="btn btn--secondary" type="button" disabled title="Format kontak bukan nomor WhatsApp maupun email">Kontak tidak valid</button>
                    <?php endif; ?>

                    <form class="status-select-form" action="api/update_support_status.php" method="post">
                      <input type="hidden" name="csrf_token" value="<?php echo admin_h($csrf); ?>">
                      <input type="hidden" name="id" value="<?php echo (int)$msg['id']; ?>">
                      <input type="hidden" name="filter" value="<?php echo admin_h($statusFilter); ?>">
                      <select name="status" aria-label="Ubah status laporan">
                        <option value="Baru" <?php echo $status === 'Baru' ? 'selected' : ''; ?>>Baru</option>
                        <option value="Ditangani" <?php echo $status === 'Ditangani' ? 'selected' : ''; ?>>Ditangani</option>
                        <option value="Selesai" <?php echo $status === 'Selesai' ? 'selected' : ''; ?>>Selesai</option>
                      </select>
                      <button class="btn btn--secondary" type="submit">Simpan</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var ua = navigator.userAgent || '';
  var isAndroid = /Android/i.test(ua);
  var isIOS = /iPhone|iPad|iPod/i.test(ua);
  document.querySelectorAll('a[data-wa-phone]').forEach(function (link) {
    var phone = link.dataset.waPhone || '';
    var text = link.dataset.waText || '';
    if (!phone) return;
    if (isAndroid) {
      var fallback = 'https://api.whatsapp.com/send?phone=' + encodeURIComponent(phone) + '&text=' + encodeURIComponent(text);
      link.href = 'intent://send?phone=' + encodeURIComponent(phone) +
        '&text=' + encodeURIComponent(text) +
        '#Intent;scheme=whatsapp;action=android.intent.action.VIEW;S.browser_fallback_url=' +
        encodeURIComponent(fallback) + ';end';
    } else if (!isIOS) {
      link.setAttribute('target', '_blank');
      link.setAttribute('rel', 'noopener noreferrer');
    }
  });
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
