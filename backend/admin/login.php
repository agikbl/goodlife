<?php
require __DIR__ . '/includes/bootstrap.php';

if (!empty($_SESSION['admin_authenticated'])) {
    header('Location: index.php');
    exit;
}

$error = admin_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login Admin — Good Life</title>
<link rel="icon" href="/favicon.ico" sizes="any">
<style>
:root{
  --green-950:#0E2215;
  --green-900:#16321F;
  --green-700:#234A2E;
  --green-500:#3E7A4F;
  --grey-100:#F4F6F4;
  --grey-300:#D8DFDA;
  --grey-700:#4A554E;
  --red:#B9382E;
  --font-body:'Tahoma',Geneva,Verdana,sans-serif;
}
*{box-sizing:border-box}
body{margin:0;font-family:var(--font-body);color:#151C17;-webkit-font-smoothing:antialiased}
.login-page{
  min-height:100vh;display:grid;place-items:center;padding:1.25rem;
  background:linear-gradient(135deg,var(--green-950) 0%,var(--green-900) 65%,var(--green-700) 100%);
}
.login-card{
  width:min(420px,100%);background:#fff;border-radius:6px;
  border:1px solid rgba(22,50,31,0.14);
  box-shadow:0 22px 54px rgba(0,0,0,.28);
  padding:clamp(1.6rem,5vw,2.35rem);
}
.login-brand{display:flex;align-items:center;justify-content:center;gap:.65rem;margin:0 auto 1.5rem;padding-bottom:1.15rem;border-bottom:1px solid var(--grey-300)}
.login-brand__mark{width:48px;height:48px;object-fit:contain}
.login-brand__name{display:block;width:min(165px,52vw);height:auto}
.field{display:grid;gap:.38rem;margin:.95rem 0}
.field label{font-weight:700;font-size:.84rem;color:var(--green-900)}
.field input{width:100%;border:1.5px solid var(--grey-300);border-radius:4px;padding:.72rem .85rem;font:inherit;background:var(--grey-100);transition:border-color .18s ease,background-color .18s ease}
.field input:focus{outline:2px solid var(--green-500);outline-offset:2px;background:#fff;border-color:var(--green-500);box-shadow:0 0 0 3px rgba(62,122,79,0.16)}
#captcha::placeholder{letter-spacing:normal;font-weight:400;text-transform:none}
.password-wrap{position:relative;display:flex;align-items:center}
.password-wrap input{padding-right:2.75rem}
.password-toggle{
  position:absolute;right:.45rem;top:50%;transform:translateY(-50%);
  width:34px;height:34px;border:0;border-radius:4px;background:transparent;
  color:var(--grey-700);display:inline-flex;align-items:center;justify-content:center;
  cursor:pointer;transition:background-color .15s ease,color .15s ease;
}
.password-toggle:hover{background:rgba(22,50,31,.08);color:var(--green-900)}
.password-toggle svg{width:19px;height:19px;display:block}
.captcha-row{display:flex;align-items:center;gap:.55rem;margin-bottom:.4rem}
.captcha-img{border:1.5px solid var(--grey-300);border-radius:4px;height:48px;width:160px;object-fit:contain;background:var(--grey-100)}
.captcha-refresh{background:var(--grey-100);border:1.5px solid var(--grey-300);border-radius:4px;padding:.58rem .8rem;cursor:pointer;font-size:1.1rem;color:var(--green-900);transition:background .15s}
.captcha-refresh:hover{background:#E5EBE7}
.btn{width:100%;border:0;border-radius:4px;padding:.82rem;background:var(--green-900);color:#fff;font:700 .95rem var(--font-body);cursor:pointer;margin-top:.55rem;transition:background .18s}
.btn:hover{background:var(--green-700)}
.alert{padding:.75rem .95rem;border-radius:4px;margin:1rem 0;background:#FDECEC;border:1px solid #F0C5C2;color:var(--red);font-size:.88rem;line-height:1.45}
.back{display:inline-block;margin-top:1.15rem;color:var(--green-700);font-weight:700;font-size:.86rem;text-decoration:none}
.back:hover{text-decoration:underline}
</style>
</head>
<body>
<main class="login-page">
  <form class="login-card" action="api/login.php" method="post">
    <div class="login-brand" role="img" aria-label="Good Life">
      <img class="login-brand__mark" src="../assets/logo.jpeg?v=3" alt="">
      <img class="login-brand__name" src="../assets/text_name.jpeg" alt="">
    </div>
    <?php if ($error): ?><div class="alert" role="alert"><?php echo admin_h($error['message']); ?></div><?php endif; ?>
    <div class="field">
      <label for="username">Username</label>
      <input type="text" name="username" id="username" autocomplete="username" required autofocus>
    </div>
    <div class="field">
      <label for="password">Password</label>
      <div class="password-wrap">
        <input type="password" name="password" id="password" autocomplete="current-password" required>
        <button type="button" class="password-toggle" id="togglePassword" aria-label="Tampilkan password" aria-pressed="false" title="Tampilkan password">
          <svg id="eyeIconShow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/>
            <circle cx="12" cy="12" r="3"/>
          </svg>
          <svg id="eyeIconHide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden>
            <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/>
            <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c6.4 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/>
            <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3.6 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/>
            <line x1="2" x2="22" y1="2" y2="22"/>
          </svg>
        </button>
      </div>
    </div>
    <?php if (GOODLIFE_CAPTCHA_ENABLED): ?>
    <div class="field">
      <label for="captcha">Verifikasi Keamanan (Anti-Bot)</label>
      <div class="captcha-row">
        <img id="captchaImg" class="captcha-img" src="api/captcha.php" alt="Kode CAPTCHA">
        <button type="button" id="refreshCaptcha" class="captcha-refresh" title="Ganti kode">↻</button>
      </div>
      <input type="text" name="captcha" id="captcha" placeholder="Ketik 5 karakter di atas" maxlength="5" autocomplete="off" required style="letter-spacing:2px;font-weight:700;text-transform:uppercase">
    </div>
    <?php endif; ?>
    <input type="hidden" name="csrf_token" value="<?php echo admin_h(admin_csrf_token()); ?>">
    <button class="btn" type="submit">Masuk</button>
    <a class="back" href="../beranda.php">&larr; Kembali ke situs</a>
  </form>
</main>
<script>
(function () {
  var toggleBtn = document.getElementById('togglePassword');
  var passwordInput = document.getElementById('password');
  var eyeShow = document.getElementById('eyeIconShow');
  var eyeHide = document.getElementById('eyeIconHide');
  if (toggleBtn && passwordInput) {
    toggleBtn.addEventListener('click', function () {
      var isHidden = passwordInput.type === 'password';
      passwordInput.type = isHidden ? 'text' : 'password';
      toggleBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
      toggleBtn.setAttribute('aria-label', isHidden ? 'Sembunyikan password' : 'Tampilkan password');
      toggleBtn.title = isHidden ? 'Sembunyikan password' : 'Tampilkan password';
      if (eyeShow) eyeShow.hidden = isHidden;
      if (eyeHide) eyeHide.hidden = !isHidden;
    });
  }
})();
</script>
<?php if (GOODLIFE_CAPTCHA_ENABLED): ?>
<script>
function loadCaptcha() {
  var img = document.getElementById('captchaImg');
  var input = document.getElementById('captcha');
  if (input) input.value = '';
  if (img) img.src = 'api/captcha.php?t=' + Date.now();
}
document.getElementById('refreshCaptcha').addEventListener('click', loadCaptcha);
</script>
<?php endif; ?>
</body>
</html>
