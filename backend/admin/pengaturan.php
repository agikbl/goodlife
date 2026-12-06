<?php
require __DIR__ . '/includes/bootstrap.php';
admin_require_auth();
$store = admin_read_dataset('data/store.json');
$pageTitle = 'Pengaturan';
$activePage = 'pengaturan';
$csrf = admin_csrf_token();
require __DIR__ . '/includes/header.php';
?>
<style>
.quick-toggle-card{
  display:flex;align-items:center;justify-content:space-between;gap:1.25rem;flex-wrap:wrap;
  margin-bottom:1.25rem;
}
.quick-toggle-copy{max-width:64ch}
.quick-toggle-copy p{margin:.3rem 0 0;color:var(--grey-700);font-size:.86rem}
.toggle-switch{display:inline-flex;align-items:center;gap:.65rem;cursor:pointer;font-weight:700;color:var(--green-900);user-select:none}
.toggle-switch input{position:absolute;opacity:0;width:1px;height:1px}
.toggle-switch__track{
  position:relative;width:46px;height:26px;border-radius:4px;
  background:var(--grey-300);transition:background-color .2s ease;flex-shrink:0;
}
.toggle-switch__track::after{
  content:"";position:absolute;top:3px;left:3px;width:20px;height:20px;border-radius:3px;
  background:var(--white);box-shadow:0 1px 4px rgba(0,0,0,.2);transition:transform .2s var(--ease-out);
}
.toggle-switch input:checked + .toggle-switch__track{background:var(--green-700)}
.toggle-switch input:checked + .toggle-switch__track::after{transform:translateX(20px)}
</style>
<header class="page-head"><div><h1>Pengaturan toko</h1><p>Perubahan profil, pembayaran, dan galeri akan tampil di halaman pelanggan.</p></div></header>

<section class="card quick-toggle-card" aria-labelledby="cashToggleTitle">
  <div class="quick-toggle-copy">
    <h2 id="cashToggleTitle">Pembayaran tunai (tersimpan otomatis)</h2>
    <p>Jika dimatikan, pelanggan hanya dapat membayar pesanan menggunakan <strong>QRIS Dinamis</strong>. Perubahan langsung aktif tanpa perlu menekan tombol simpan di bawah.</p>
  </div>
  <label class="toggle-switch">
    <input type="checkbox" id="cashAcceptance" <?php echo !empty($store['menerima_tunai']) ? 'checked' : ''; ?>>
    <span class="toggle-switch__track" aria-hidden="true"></span>
    <span id="cashAcceptanceLabel"><?php echo !empty($store['menerima_tunai']) ? 'Aktif' : 'Nonaktif'; ?></span>
  </label>
</section>

<section class="card quick-toggle-card" aria-labelledby="notifSettingsTitle">
  <div class="quick-toggle-copy">
    <h2 id="notifSettingsTitle">Notifikasi &amp; suara pesanan baru</h2>
    <p id="adminNotificationStatus" role="status">Aktifkan suara peringatan dan push browser agar pesanan baru langsung terdengar di semua halaman admin.</p>
  </div>
  <button class="btn btn--primary" id="adminNotificationToggle" type="button" data-csrf="<?php echo admin_h($csrf); ?>">Aktifkan notifikasi &amp; suara</button>
</section>

<section class="card">
  <div class="card-head"><h2>Profil toko</h2></div>
  <form id="settingsForm" class="form-grid" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?php echo admin_h($csrf); ?>">
    <div class="field"><label for="name">Nama toko</label><input id="name" name="nama" maxlength="100" required value="<?php echo admin_h($store['nama'] ?? ''); ?>"></div>
    <div class="field"><label for="whatsapp">Nomor WhatsApp</label><input id="whatsapp" name="wa" type="tel" inputmode="tel" required value="<?php echo admin_h($store['wa'] ?? ''); ?>"></div>
    <div class="field"><label for="open">Jam buka</label><input id="open" name="jam_buka" type="time" required value="<?php echo admin_h($store['jam_buka'] ?? '15:00'); ?>"></div>
    <div class="field"><label for="close">Jam tutup</label><input id="close" name="jam_tutup" type="time" required value="<?php echo admin_h($store['jam_tutup'] ?? '23:00'); ?>"></div>
    <div class="field field--full"><label for="address">Alamat</label><textarea id="address" name="alamat" maxlength="300" required><?php echo admin_h($store['alamat'] ?? ''); ?></textarea></div>
    <div class="field field--full"><label for="gallery">Tambah foto galeri</label><input id="gallery" type="file" name="gallery[]" accept="image/jpeg,image/png,image/webp" multiple><p class="help">Maksimal 10 foto; JPG, PNG, atau WebP; setiap file maksimal 5 MB.</p></div>
    <div class="field--full actions"><button class="btn btn--primary" type="submit">Simpan pengaturan</button></div>
    <p class="field--full alert alert--error" id="settingsMessage" hidden role="alert"></p>
  </form>
</section>

<section class="card" style="margin-top:1.25rem">
  <div class="card-head"><h2>Galeri carousel (<?php echo count($store['gallery'] ?? []); ?>/10)</h2></div>
  <?php if (empty($store['gallery'])): ?><p class="empty">Belum ada foto galeri. Foto yang ditambahkan akan tampil di carousel Beranda.</p><?php else: ?>
    <div class="gallery-grid">
      <?php foreach ($store['gallery'] as $image): ?>
        <div class="gallery-item">
          <div class="gallery-item__media admin-skel-media">
            <img src="../<?php echo admin_h(goodlife_media_url($image)); ?>" alt="Foto galeri toko" loading="lazy">
          </div>
          <div class="gallery-item__foot">
            <button class="btn btn--danger" type="button" data-delete-gallery="<?php echo admin_h($image); ?>">Hapus foto</button>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<script>
var csrfToken = <?php echo json_encode($csrf); ?>;
var message = document.getElementById('settingsMessage');
var cashAcceptance = document.getElementById('cashAcceptance');
var cashAcceptanceLabel = document.getElementById('cashAcceptanceLabel');
cashAcceptance.addEventListener('change', function () {
  cashAcceptance.disabled = true;
  cashAcceptanceLabel.textContent = cashAcceptance.checked ? 'Aktif' : 'Nonaktif';
  fetch('api/update_cash_acceptance.php', {
    method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
    body: JSON.stringify({ menerima_tunai: cashAcceptance.checked })
  }).then(function (response) { return response.json().then(function (data) { if (!response.ok || !data.ok) throw new Error(data.error || 'Pengaturan tunai gagal disimpan.'); }); })
    .catch(function (error) {
      cashAcceptance.checked = !cashAcceptance.checked;
      cashAcceptanceLabel.textContent = cashAcceptance.checked ? 'Aktif' : 'Nonaktif';
      showMessage(error.message);
    })
    .finally(function () { cashAcceptance.disabled = false; });
});
function showMessage(text) { message.textContent = text; message.hidden = !text; }
document.getElementById('settingsForm').addEventListener('submit', function (event) {
  event.preventDefault();
  var button = this.querySelector('[type="submit"]');
  button.disabled = true;
  fetch('api/save_settings.php', { method: 'POST', headers: { 'X-CSRF-Token': csrfToken }, body: new FormData(this) })
    .then(function (response) { return response.json().then(function (data) { if (!response.ok || !data.ok) throw new Error(data.error || 'Pengaturan gagal disimpan.'); return data; }); })
    .then(function () { window.location.reload(); })
    .catch(function (error) { showMessage(error.message); button.disabled = false; });
});
document.addEventListener('click', function (event) {
  var button = event.target.closest('[data-delete-gallery]');
  if (!button) return;
  window.adminDialog.confirm({
    title: 'Hapus Foto Galeri?',
    message: 'Foto ini akan dihapus dari galeri halaman Beranda. Lanjutkan?',
    confirmText: 'Ya, Hapus Foto',
    cancelText: 'Batal',
    danger: true
  }).then(function (ok) {
    if (!ok) return;
    button.disabled = true;
    fetch('api/save_settings.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
      body: JSON.stringify({ action: 'delete_gallery', image: button.dataset.deleteGallery })
    })
      .then(function (response) { return response.json().then(function (data) { if (!response.ok || !data.ok) throw new Error(data.error || 'Foto gagal dihapus.'); return data; }); })
      .then(function () { window.location.reload(); })
      .catch(function (error) {
        window.adminDialog.alert({ title: 'Gagal Menghapus Foto', message: error.message || 'Foto gagal dihapus.' });
        button.disabled = false;
      });
  });
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
