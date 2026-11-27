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
.field input:focus{outline:none;background:#fff;border-color:var(--green-500)}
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
      <img class="login-brand__mark" src="../assets/logo.jpeg" alt="">
      <img class="login-brand__name" src="../assets/text_name.jpeg" alt="">
    </div>
    <?php if ($error): ?><div class="alert" role="alert"><?php echo admin_h($error['message']); ?></div><?php endif; ?>
    <div class="field">
      <label for="username">Username</label>
      <input type="text" name="username" id="username" autocomplete="username" required autofocus>
    </div>
    <div class="field">
      <label for="password">Password</label>
      <input type="password" name="password" id="password" autocomplete="current-password" required>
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
