<?php
$pageTitle = $pageTitle ?? 'Admin Good Life';
$activePage = $activePage ?? '';
$flash = admin_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo admin_h($pageTitle); ?> — Good Life Admin</title>
<link rel="icon" href="/favicon.ico" sizes="any">
<style>
:root{
  --green-950:#0E2215;
  --green-900:#16321F;
  --green-800:#1D4028;
  --green-700:#234A2E;
  --green-600:#2E613C;
  --green-500:#3E7A4F;
  --green-200:#CFE2D4;
  --green-100:#EBF3ED;
  --surface:#FFFFFF;
  --surface-alt:#F4F6F4;
  --grey-100:#F4F6F4;
  --grey-300:#D8DFDA;
  --grey-500:#59665E;
  --grey-700:#4A554E;
  --ink:#151C17;
  --white:#FFFFFF;
  --red:#B9382E;
  --amber:#8A6114;
  --border:rgba(22,50,31,0.12);
  --border-strong:rgba(22,50,31,0.22);
  --font-display:'Tahoma',Geneva,Verdana,sans-serif;
  --font-body:'Tahoma',Geneva,Verdana,sans-serif;
  --radius-sm:3px;
  --radius:4px;
  --radius-lg:6px;
  --shadow-xs:0 2px 6px rgba(22,50,31,0.05);
  --shadow:0 8px 24px rgba(22,50,31,0.08);
  --ease-out:cubic-bezier(0.22,1,0.36,1);
}
*{box-sizing:border-box}
html,body{max-width:100%;overflow-x:clip}
body{margin:0;background:var(--surface-alt);color:var(--ink);font-family:var(--font-body);font-size:14px;line-height:1.5;-webkit-font-smoothing:antialiased}
button,input,select,textarea{font:inherit}
a{color:inherit;text-decoration:none}
button{cursor:pointer}

/* Shell & Sidebar */
.admin-shell{min-height:100vh;display:grid;grid-template-columns:250px minmax(0,1fr)}
.sidebar{
  position:sticky;top:0;align-self:start;height:100vh;overflow-y:auto;
  background:var(--green-900);color:var(--white);
  padding:1.35rem 1rem 1.2rem;
  display:flex;flex-direction:column;gap:1.4rem;
  border-right:1px solid rgba(255,255,255,0.08);
}
.brand{
  display:flex;align-items:center;gap:.65rem;min-width:0;
  padding:.6rem .75rem;
  background:var(--white);
  border-radius:var(--radius);
}
.brand__mark{width:34px;height:34px;flex:none;object-fit:contain}
.brand__copy{display:grid;gap:.1rem;min-width:0}
.brand__name{display:block;width:110px;height:auto;object-fit:contain;object-position:left center}
.brand small{display:block;font-size:.72rem;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:var(--green-700)}

.nav{display:grid;gap:.3rem}
.nav a{
  display:flex;align-items:center;gap:.65rem;
  padding:.72rem .85rem;
  border-radius:var(--radius);
  border-left:3px solid transparent;
  color:rgba(244,246,244,0.78);
  font-weight:400;
  transition:background-color .18s ease, color .18s ease, border-color .18s ease;
}
.nav a svg{width:17px;height:17px;flex-shrink:0;opacity:.85}
.nav a:hover{background:rgba(255,255,255,0.08);color:var(--white)}
.nav a.is-active{
  background:rgba(255,255,255,0.13);
  border-left-color:#6AC483;
  color:var(--white);
  font-weight:700;
}
.nav a.is-active svg{opacity:1}

.sidebar-bottom{
  margin-top:auto;
  display:grid;gap:.75rem;
  padding-top:1rem;
  border-top:1px solid rgba(255,255,255,0.12);
}
.admin-notifications{
  display:grid;gap:.45rem;
  padding:.7rem;
  background:rgba(255,255,255,0.06);
  border:1px solid rgba(255,255,255,0.1);
  border-radius:var(--radius);
}
.admin-notifications button{width:100%;white-space:normal;font-size:.8rem;padding:.52rem .7rem}
.admin-notifications__status{margin:0;color:rgba(244,246,244,0.72);font-size:.74rem;line-height:1.4}

.sidebar-links{display:flex;align-items:center;justify-content:space-between;gap:.5rem;padding:0 .2rem}
.sidebar-links a,.sidebar-links button{
  color:rgba(244,246,244,0.82);background:none;border:0;padding:.35rem .4rem;
  font-weight:700;font-size:.82rem;border-radius:var(--radius-sm);
  transition:color .18s ease, background-color .18s ease;
}
.sidebar-links a:hover,.sidebar-links button:hover{color:var(--white);background:rgba(255,255,255,0.1)}

/* Main content */
.main{min-width:0;padding:1.85rem clamp(1.1rem,3vw,2.4rem) 3rem}
.page-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;margin-bottom:1.5rem;flex-wrap:wrap}
.page-head h1{font:700 clamp(1.5rem,2.6vw,2rem) var(--font-display);color:var(--green-900);margin:0;letter-spacing:-0.015em}
.page-head p{color:var(--grey-700);margin:.3rem 0 0;font-size:.92rem}

.grid{display:grid;gap:1rem}
.stats{grid-template-columns:repeat(4,minmax(0,1fr));margin-bottom:1.25rem}
.card{
  background:var(--white);
  border:1px solid var(--border);
  border-radius:var(--radius-lg);
  box-shadow:var(--shadow-xs);
  padding:1.25rem;
}
.stat-card{border-top:3px solid var(--green-500)}
.stat-label{color:var(--grey-700);font-size:.8rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em}
.stat-value{display:block;font:700 clamp(1.35rem,2.2vw,1.75rem) var(--font-display);color:var(--green-900);margin-top:.45rem;line-height:1.15}

.card-head{display:flex;justify-content:space-between;align-items:center;gap:1rem;margin-bottom:1rem;flex-wrap:wrap}
.card h2{font:700 1.15rem var(--font-display);color:var(--green-900);margin:0}

/* Tables */
.table-wrap{overflow-x:auto}
table{width:100%;border-collapse:collapse;min-width:700px}
th,td{text-align:left;padding:.78rem .7rem;border-bottom:1px solid var(--grey-300);vertical-align:top}
th{font-size:.74rem;text-transform:uppercase;letter-spacing:.05em;color:var(--grey-700);background:var(--surface-alt);font-weight:700}
td{font-size:.88rem}
tbody tr:hover{background:#FAFBF9}
.muted{color:var(--grey-700);font-size:.82rem}

/* Badges */
.badge{
  display:inline-flex;align-items:center;gap:.3rem;
  padding:.24rem .55rem;border-radius:var(--radius-sm);
  background:var(--surface-alt);border:1px solid var(--border);
  font-size:.74rem;font-weight:700;color:var(--green-700);white-space:nowrap;
}
.badge--warning{background:#FEF5E7;border-color:#F0D6A8;color:var(--amber)}
.badge--danger{background:#FDECEC;border-color:#F0C5C2;color:var(--red)}
.badge--success{background:var(--green-100);border-color:var(--green-200);color:var(--green-700)}
.badge--info{background:#E8F4FD;border-color:#BBDDF7;color:#0E5A8A}
.badge--neutral{background:var(--surface-alt);border-color:var(--grey-300);color:var(--grey-700)}

/* Buttons */
.btn{
  display:inline-flex;align-items:center;justify-content:center;gap:.4rem;
  border:1.5px solid transparent;border-radius:var(--radius);
  padding:.58rem .95rem;font-weight:700;font-size:.84rem;white-space:nowrap;
  transition:background-color .18s ease, border-color .18s ease, color .18s ease, transform .15s var(--ease-out);
}
.btn:hover:not(:disabled){transform:translateY(-1px)}
.btn:active:not(:disabled){transform:translateY(0)}
.btn--primary{background:var(--green-900);color:var(--white)}
.btn--primary:hover:not(:disabled){background:var(--green-700)}
.btn--secondary{background:var(--white);border-color:var(--border-strong);color:var(--green-900)}
.btn--secondary:hover:not(:disabled){background:var(--surface-alt);border-color:var(--green-500)}
.btn--danger{background:var(--white);color:var(--red);border-color:#E7C5C0}
.btn--danger:hover:not(:disabled){background:#FDECEC;border-color:var(--red)}
.btn:disabled{opacity:.5;cursor:not-allowed;transform:none}
.actions{display:flex;align-items:center;gap:.45rem;flex-wrap:wrap}

/* Forms */
.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1rem}
.field{display:grid;gap:.38rem}
.field--full{grid-column:1/-1}
.field label{font-size:.82rem;font-weight:700;color:var(--green-900)}
.field input,.field select,.field textarea{
  width:100%;border:1.5px solid var(--border);border-radius:var(--radius);
  background:var(--white);padding:.65rem .8rem;color:var(--ink);
  transition:border-color .18s ease;
}
.field input:focus,.field select:focus,.field textarea:focus{outline:2px solid var(--green-500);outline-offset:2px;border-color:var(--green-500);box-shadow:0 0 0 3px rgba(62,122,79,0.16)}
.field textarea{min-height:96px;resize:vertical}
.field input[type=checkbox]{width:auto}
.help{font-size:.78rem;color:var(--grey-700);margin:0}

.alert{padding:.78rem 1rem;border-radius:var(--radius);margin-bottom:1rem;background:var(--green-100);border:1px solid var(--green-200);color:var(--green-900);font-weight:700;font-size:.88rem}
.alert--error{background:#FDECEC;border-color:#F0C5C2;color:var(--red)}
.empty{padding:2.2rem 1rem;text-align:center;color:var(--grey-700)}
.thumb{width:64px;height:50px;object-fit:cover;border-radius:var(--radius-sm);background:var(--surface-alt);display:block}
.inline-form{display:inline}

.admin-order-toast{
  position:fixed;z-index:1000;top:1rem;right:1rem;max-width:min(380px,calc(100vw - 2rem));
  padding:.95rem 1.2rem;border-radius:var(--radius);background:var(--green-900);color:var(--white);
  box-shadow:0 12px 30px rgba(0,0,0,.22);font-weight:700;border-left:4px solid #6AC483;
}
.admin-dialog-backdrop{
  position:fixed;inset:0;z-index:1100;display:grid;place-items:center;padding:1.1rem;
  background:rgba(14,34,21,.56);backdrop-filter:blur(4px);-webkit-backdrop-filter:blur(4px);
}
.admin-dialog-backdrop[hidden]{display:none}
.admin-dialog{
  width:min(440px,100%);background:var(--white);border:1px solid var(--border);
  border-radius:var(--radius-lg);box-shadow:0 24px 64px rgba(0,0,0,.28);
  padding:1.5rem 1.5rem 1.35rem;
}
.admin-dialog h2{margin:0 0 .6rem;font:700 1.28rem var(--font-display);color:var(--green-900);line-height:1.25}
.admin-dialog p{margin:0;color:var(--grey-700);font-size:.92rem;line-height:1.55}
.admin-dialog__actions{display:flex;justify-content:flex-end;gap:.6rem;margin-top:1.35rem;flex-wrap:wrap}
.btn--danger-solid{background:var(--red);color:var(--white);border-color:var(--red)}
.btn--danger-solid:hover:not(:disabled){background:#942A22;border-color:#942A22}

/* Gallery Grid */
.gallery-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:.9rem}
.gallery-item{
  border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;
  background:var(--surface-alt);display:flex;flex-direction:column;
}
.gallery-item__media{height:135px;overflow:hidden;background:#E5EBE7}
.gallery-item img{display:block;width:100%;height:100%;object-fit:cover}
.gallery-item__foot{padding:.55rem;background:var(--white);border-top:1px solid var(--border)}
.gallery-item__foot button{width:100%;padding:.42rem .6rem;font-size:.78rem}

/* Lightweight GPU-Composited Skeleton Loading */
@keyframes adminShimmer{from{transform:translateX(-100%)}to{transform:translateX(100%)}}
@keyframes adminPulseDot{0%,100%{box-shadow:0 0 0 0 rgba(62,122,79,.45)}60%{box-shadow:0 0 0 6px rgba(62,122,79,0)}}
@keyframes adminPulseDotClosed{0%,100%{box-shadow:0 0 0 0 rgba(185,56,46,.4)}60%{box-shadow:0 0 0 6px rgba(185,56,46,0)}}
.admin-skel,
.admin-skel-media.is-loading{
  position:relative;overflow:hidden;background:#E5EBE7;border-radius:var(--radius-sm);
}
.admin-skel::after,
.admin-skel-media.is-loading::after{
  content:"";position:absolute;inset:0;
  background:linear-gradient(90deg,transparent 0%,rgba(255,255,255,.65) 50%,transparent 100%);
  transform:translateX(-100%);animation:adminShimmer 1.15s ease-in-out infinite;
  will-change:transform;pointer-events:none;
}
.admin-skel-media img{transition:opacity .2s ease-out}
.admin-skel-media.is-loading img{opacity:0}
.admin-skel-line{height:13px;width:100%}
.admin-skel-line--sm{width:58%;height:11px;margin-top:6px}

@media(max-width:1100px){.stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:850px){
  .admin-shell{display:flex;flex-direction:column;min-height:100vh}
  .sidebar{position:static;height:auto;min-width:0;width:100%;max-width:100%;overflow:visible;padding:.75rem 1rem;gap:.7rem;flex:0 0 auto}
  .nav{display:flex;max-width:100%;overflow-x:auto;-webkit-overflow-scrolling:touch;gap:.35rem}
  .nav a{flex:0 0 auto;white-space:nowrap;padding:.55rem .8rem;border-left:none;border-bottom:2.5px solid transparent}
  .nav a.is-active{border-bottom-color:#6AC483}
  .sidebar-bottom{margin-top:0;padding-top:.55rem;min-width:0}
  .main{padding:1.15rem 1rem 2.2rem}
}
@media(max-width:760px){
  /* Mobile portrait-friendly header + bottom tab bar */
  .sidebar{
    flex-direction:row;align-items:center;justify-content:space-between;flex-wrap:nowrap;
    padding:.6rem .85rem;gap:.6rem;
    position:sticky;top:0;z-index:80;
  }
  .brand{padding:.38rem .55rem;gap:.45rem;flex:0 1 auto;min-width:0}
  .brand__mark{width:26px;height:26px}
  .brand__name{width:84px}
  .brand small{font-size:.6rem}
  .sidebar-bottom{border-top:0;padding-top:0;gap:0;flex:0 0 auto}
  .sidebar-links{padding:0;gap:.25rem}
  .sidebar-links a,.sidebar-links button{font-size:.76rem;padding:.35rem .45rem}

  /* Bottom Navigation Bar (seperti halaman pelanggan mobile) */
  .nav{
    position:fixed;left:0;right:0;bottom:0;z-index:95;
    display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:.15rem;
    overflow:visible;
    background:var(--white);
    border-top:1px solid rgba(22,50,31,0.14);
    box-shadow:0 -4px 18px rgba(14,34,21,0.08);
    padding:.3rem .2rem calc(.42rem + env(safe-area-inset-bottom, 0px));
  }
  .nav a{
    flex-direction:column;align-items:center;justify-content:center;gap:.2rem;
    padding:.36rem .15rem;border:0;border-top:2.5px solid transparent;border-radius:5px;
    color:var(--grey-700);font-size:.63rem;line-height:1.15;text-align:center;
    white-space:normal;word-break:break-word;
  }
  .nav a svg{width:18px;height:18px;opacity:.82}
  .nav a:hover{background:var(--surface-alt);color:var(--green-900)}
  .nav a.is-active{
    background:var(--green-100);color:var(--green-900);
    border-top-color:var(--green-700);font-weight:700;
  }
  .nav a.is-active svg{opacity:1;color:var(--green-900)}

  .main{padding:.95rem .85rem calc(84px + env(safe-area-inset-bottom, 0px))}
  .page-head{flex-direction:column;gap:.65rem;margin-bottom:1rem}
  .page-head h1{font-size:1.35rem}
  .page-head p{font-size:.82rem}
  .stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:.65rem;margin-bottom:1rem}
  .card{padding:.95rem .9rem}
  .stat-card{padding:.85rem .8rem}
  .stat-label{font-size:.68rem}
  .stat-value{font-size:1.2rem;margin-top:.3rem}
  .card-head{margin-bottom:.75rem;gap:.6rem}
  .card h2{font-size:1.02rem}
  .form-grid{grid-template-columns:1fr}
  .field--full{grid-column:auto}

  /* Responsive Card-Table: tanpa geser horizontal di mobile */
  .table-wrap{overflow-x:visible}
  table{min-width:0!important;width:100%;display:block}
  table thead{display:none}
  table tbody{display:grid;gap:.75rem}
  table tbody tr{
    display:block;background:var(--white);
    border:1px solid var(--border);border-radius:var(--radius-lg);
    padding:.75rem .85rem;box-shadow:var(--shadow-xs);
  }
  table tbody tr:hover{background:var(--white)}
  table tbody tr td{
    display:flex;justify-content:space-between;align-items:flex-start;gap:.65rem;
    padding:.4rem 0;border-bottom:1px dashed rgba(22,50,31,0.12);
    font-size:.82rem;text-align:right;word-break:break-word;
  }
  table tbody tr td:last-child{border-bottom:0;padding-bottom:.1rem}
  table tbody tr td[data-label]::before{
    content:attr(data-label);
    font-size:.69rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;
    color:var(--grey-700);text-align:left;flex:0 0 auto;padding-top:.1rem;
  }
  table tbody tr td.td-stack{
    flex-direction:column;align-items:stretch;text-align:left;gap:.35rem;
  }
  table tbody tr td.empty{
    display:block;text-align:center;border:0;padding:1.4rem .5rem;
  }
  table tbody tr td .actions{justify-content:flex-start;gap:.4rem}
  table tbody tr td .btn{padding:.44rem .68rem;font-size:.77rem}
  table tbody tr td .orders-pay-cell{align-items:flex-end}
  .admin-order-toast{top:.65rem;right:.65rem;left:.65rem;max-width:none;font-size:.82rem;padding:.75rem .95rem}
}
</style>
</head>
<body>
<div class="admin-shell">
  <aside class="sidebar">
    <a class="brand" href="index.php">
      <img class="brand__mark" src="../assets/logo.jpeg?v=3" alt="">
      <span class="brand__copy">
        <img class="brand__name" src="../assets/text_name.jpeg" alt="Good Life">
        <small>Panel Admin</small>
      </span>
    </a>
    <nav class="nav" aria-label="Navigasi admin">
      <a href="index.php" class="<?php echo $activePage === 'dashboard' ? 'is-active' : ''; ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
        <span>Dashboard</span>
      </a>
      <a href="pesanan.php" class="<?php echo $activePage === 'pesanan' ? 'is-active' : ''; ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
        <span>Pesanan</span>
      </a>
      <a href="menu.php" class="<?php echo $activePage === 'menu' ? 'is-active' : ''; ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/></svg>
        <span>Katalog Menu</span>
      </a>
      <a href="statistik.php" class="<?php echo $activePage === 'statistik' ? 'is-active' : ''; ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg>
        <span>Statistik &amp; Support</span>
      </a>
      <a href="pengaturan.php" class="<?php echo $activePage === 'pengaturan' ? 'is-active' : ''; ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/></svg>
        <span>Pengaturan</span>
      </a>
    </nav>
    <div class="sidebar-bottom">
      <div class="sidebar-links">
        <a href="../beranda.php" target="_blank" rel="noopener">Lihat situs &nearr;</a>
        <form action="api/logout.php" method="post">
          <input type="hidden" name="csrf_token" value="<?php echo admin_h(admin_csrf_token()); ?>">
          <button type="submit">Keluar</button>
        </form>
      </div>
    </div>
  </aside>
  <main class="main">
    <div class="admin-order-toast" id="adminOrderToast" role="status" aria-live="assertive" hidden></div>
    <?php if ($flash): ?>
      <div class="alert <?php echo $flash['type'] === 'error' ? 'alert--error' : ''; ?>" role="status"><?php echo admin_h($flash['message']); ?></div>
    <?php endif; ?>
