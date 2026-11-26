  </main>
</div>
<audio id="adminOrderNotificationSound" src="../assets/sounds/notif-pesanan.mp3" preload="auto"></audio>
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
