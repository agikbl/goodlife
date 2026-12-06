  </main>
</div>
<div class="admin-dialog-backdrop" id="adminDialogBackdrop" hidden>
  <section class="admin-dialog" role="alertdialog" aria-modal="true" aria-labelledby="adminDialogTitle" aria-describedby="adminDialogMessage">
    <h2 id="adminDialogTitle">Konfirmasi</h2>
    <p id="adminDialogMessage"></p>
    <div class="admin-dialog__actions">
      <button type="button" class="btn btn--secondary" id="adminDialogCancel">Batal</button>
      <button type="button" class="btn btn--primary" id="adminDialogConfirm">Ya, Lanjutkan</button>
    </div>
  </section>
</div>
<audio id="adminOrderNotificationSound" src="../assets/sounds/notif-pesanan.mp3" preload="auto"></audio>
<script>
(function () {
  var backdrop = document.getElementById('adminDialogBackdrop');
  var titleEl = document.getElementById('adminDialogTitle');
  var msgEl = document.getElementById('adminDialogMessage');
  var cancelBtn = document.getElementById('adminDialogCancel');
  var confirmBtn = document.getElementById('adminDialogConfirm');
  var activeResolver = null;
  var activeMode = 'confirm';

  function closeDialog(result) {
    if (!backdrop || backdrop.hidden) return;
    backdrop.hidden = true;
    var resolver = activeResolver;
    activeResolver = null;
    if (resolver) resolver(result);
  }

  if (cancelBtn) cancelBtn.addEventListener('click', function () { closeDialog(false); });
  if (confirmBtn) confirmBtn.addEventListener('click', function () { closeDialog(true); });
  if (backdrop) {
    backdrop.addEventListener('click', function (e) {
      if (e.target === backdrop) closeDialog(activeMode === 'alert');
    });
  }
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && backdrop && !backdrop.hidden) {
      e.preventDefault();
      closeDialog(activeMode === 'alert');
    }
  });

  window.adminDialog = {
    confirm: function (opts) {
      opts = opts || {};
      return new Promise(function (resolve) {
        activeMode = 'confirm';
        activeResolver = resolve;
        titleEl.textContent = opts.title || 'Konfirmasi tindakan';
        msgEl.textContent = opts.message || '';
        cancelBtn.hidden = false;
        cancelBtn.textContent = opts.cancelText || 'Batal';
        confirmBtn.textContent = opts.confirmText || 'Ya, Lanjutkan';
        confirmBtn.className = 'btn ' + (opts.danger ? 'btn--danger-solid' : 'btn--primary');
        backdrop.hidden = false;
        confirmBtn.focus();
      });
    },
    alert: function (opts) {
      opts = opts || {};
      return new Promise(function (resolve) {
        activeMode = 'alert';
        activeResolver = function () { resolve(); };
        titleEl.textContent = opts.title || 'Pemberitahuan';
        msgEl.textContent = typeof opts === 'string' ? opts : (opts.message || '');
        cancelBtn.hidden = true;
        confirmBtn.textContent = opts.confirmText || 'Mengerti';
        confirmBtn.className = 'btn btn--primary';
        backdrop.hidden = false;
        confirmBtn.focus();
      });
    }
  };
})();
</script>
<script src="includes/notifications.js?v=<?php echo @filemtime(__DIR__ . '/notifications.js') ?: time(); ?>" defer></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.admin-skel-media').forEach(function (wrap) {
    var img = wrap.querySelector('img');
    if (!img) return;
    if (img.complete && img.naturalWidth > 0) return;
    wrap.classList.add('is-loading');
    var done = function () { wrap.classList.remove('is-loading'); };
    img.addEventListener('load', done, { once: true });
    img.addEventListener('error', done, { once: true });
  });
});
</script>
</body>
</html>
