<?php
// beranda.php — Halaman utama sisi customer (semua digabung: HTML, CSS, JS, PHP)
require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';

$storeDefaults = [
    'nama'      => 'Good Life Parepare',
    'alamat'    => 'Jl. H. Jamil Ismail, Parepare (Perempatan Ablam, samping Waterboom)',
    'jam_buka'  => '15:00',
    'jam_tutup' => '23:00',
    'wa'        => '6285173087797',
    'gallery'   => [],
];
$storeConfig = goodlife_db_store();
$toko = is_array($storeConfig) ? array_merge($storeDefaults, $storeConfig) : $storeDefaults;

$reviews = goodlife_db_reviews();

$avg = 0;
if (count($reviews) > 0) {
    $sum = array_sum(array_column($reviews, 'rating'));
    $avg = round($sum / count($reviews), 1);
}

$jamWita = (int)(new DateTimeImmutable('now', new DateTimeZone('Asia/Makassar')))->format('G');
if ($jamWita >= 4 && $jamWita < 11)      { $heroGreeting = 'Selamat pagi Parepare'; }
elseif ($jamWita >= 11 && $jamWita < 15) { $heroGreeting = 'Selamat siang Parepare'; }
elseif ($jamWita >= 15 && $jamWita < 18) { $heroGreeting = 'Selamat sore Parepare'; }
else                                     { $heroGreeting = 'Selamat malam Parepare'; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Good Life Parepare — Kebab &amp; Burger</title>
<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="assets/site-motion.css?v=<?php echo @filemtime(dirname(__DIR__, 2) . '/assets/site-motion.css') ?: time(); ?>" rel="stylesheet">

<style>
:root{
  --font-display:'Bricolage Grotesque', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
  --font-body:'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
}
*{box-sizing:border-box;}
body{margin:0; font-family:var(--font-body); line-height:1.6;}
a{color:inherit; text-decoration:none;}
button,input,select,textarea{font-family:inherit;}
h1,h2,h3{font-family:var(--font-display); margin:0; letter-spacing:-0.02em; line-height:1.15;}
img{max-width:100%; display:block;}

/* Hero */
.hero{
  position:relative;
  min-height:clamp(540px, 82svh, 740px);
  display:flex;
  align-items:flex-end;
  overflow:hidden;
  isolation:isolate;
  background:var(--green-950);
}
.hero__bg{
  position:absolute;
  inset:-4%;
  background-size:cover;
  background-position:center 42%;
  background-color:var(--green-900);
  will-change:transform;
  z-index:-2;
}
.hero__overlay{
  position:absolute;
  inset:0;
  background:
    linear-gradient(105deg, rgba(14,34,21,0.9) 0%, rgba(22,50,31,0.72) 48%, rgba(22,50,31,0.3) 100%),
    linear-gradient(180deg, rgba(14,34,21,0.16) 0%, rgba(14,34,21,0.72) 100%);
  z-index:-1;
}
.hero__content{
  position:relative;
  max-width:1180px;
  margin:0 auto;
  padding:4.5rem 1.5rem 6rem;
  color:var(--white);
  width:100%;
}
.hero__eyebrow{
  font-size:0.88rem;
  font-weight:700;
  letter-spacing:0.06em;
  text-transform:uppercase;
  color:var(--green-200);
  margin:0 0 0.85rem;
}
.hero__title{
  font-size:clamp(2rem, 6vw, 3.25rem);
  line-height:1.15;
  letter-spacing:-0.02em;
  font-weight:700;
  max-width:14ch;
  margin-bottom:1.15rem;
  text-shadow:0 10px 28px rgba(0,0,0,0.28);
}
.hero__title-rough{
  display:inline-block;
  position:relative;
  z-index:1;
}
.hero__sub{
  max-width:46ch;
  font-size:1.02rem;
  line-height:1.68;
  color:rgba(244,246,244,0.88);
  margin:0 0 2rem;
}
.hero__actions{
  display:flex;
  align-items:center;
}
.hero__cta{
  min-width:min(360px, 100%);
  padding:0.95rem 2rem;
  justify-content:space-between;
  font-size:0.96rem;
}

/* Kartu info */
.info-card-wrap{
  max-width:1180px;
  margin:0 auto;
  padding:0 1.5rem;
  position:relative;
  z-index:10;
}
.info-card{
  background:var(--white);
  border:1px solid var(--border-subtle);
  border-radius:var(--radius);
  box-shadow:var(--shadow);
  margin-top:-3.5rem;
  padding:1.5rem 1.75rem;
  display:grid;
  grid-template-columns:1.25fr auto 1.1fr auto 0.9fr;
  gap:1.5rem;
  align-items:center;
}
.info-card__item{
  display:flex;
  align-items:flex-start;
  gap:0.9rem;
  min-width:0;
}
.info-card__icon{
  flex-shrink:0;
  width:40px;
  height:40px;
  border-radius:var(--radius);
  background:var(--green-100);
  color:var(--green-900);
  display:inline-flex;
  align-items:center;
  justify-content:center;
}
.info-card__icon svg{width:19px; height:19px;}
.info-card__body{
  display:flex;
  flex-direction:column;
  gap:0.25rem;
  min-width:0;
}
.info-card__label{
  font-size:0.72rem;
  font-weight:700;
  text-transform:uppercase;
  letter-spacing:0.08em;
  color:var(--grey-500);
}
.info-card__value{
  font-size:0.94rem;
  color:var(--ink);
  font-weight:700;
  line-height:1.45;
  overflow-wrap:anywhere;
}
.info-card__status{
  display:inline-flex;
  align-items:center;
  gap:0.45rem;
  margin-top:0.25rem;
  font-size:0.8rem;
  font-weight:700;
  padding:0.25rem 0.6rem;
  border-radius:var(--radius-sm);
  width:fit-content;
}
.info-card__status--open{
  background:var(--green-100);
  color:var(--green-700);
}
.info-card__status--closed{
  background:#FDECEC;
  color:var(--red-500);
}
.info-card__status-dot{
  width:7px;
  height:7px;
  border-radius:50%;
  background:currentColor;
  animation:glPulseDot 2.2s ease-in-out infinite;
}
.info-card__status--closed .info-card__status-dot{
  animation-name:glPulseDotClosed;
}
.info-card__link{
  display:inline-flex;
  align-items:center;
  gap:0.35rem;
  color:var(--green-700);
  font-weight:700;
  transition:color 0.2s ease, gap 0.2s var(--ease-out);
}
.info-card__link:hover{
  color:var(--green-900);
  gap:0.55rem;
}
.info-card__divider{
  width:1px;
  align-self:stretch;
  background:var(--border-subtle);
}

/* Section Eyebrow */
.section-eyebrow{
  display:inline-block;
  font-size:0.74rem;
  font-weight:700;
  text-transform:uppercase;
  letter-spacing:0.1em;
  color:var(--green-500);
  margin-bottom:0.4rem;
}

/* Galeri Good Life */
.store-gallery{
  max-width:1180px;
  margin:4.25rem auto 0;
  padding:0 1.5rem 1rem;
}
.store-gallery__head{
  display:flex;
  align-items:flex-end;
  justify-content:space-between;
  gap:1rem;
  margin-bottom:1.5rem;
}
.store-gallery h2{
  font-family:var(--font-display);
  font-weight:700;
  font-size:clamp(1.5rem, 4.5vw, 2.25rem);
  line-height:1.15;
  letter-spacing:-0.02em;
  color:var(--green-900);
  margin:0;
}
.store-gallery__track{
  display:flex;
  gap:1.15rem;
  overflow-x:auto;
  scroll-snap-type:x mandatory;
  scrollbar-width:none;
  overscroll-behavior-x:contain;
  padding:0.25rem 0 0.75rem;
}
.store-gallery__track::-webkit-scrollbar{display:none;}
.store-gallery__item{
  flex:0 0 min(78%, 350px);
  width:min(78%, 350px);
  margin:0;
  border-radius:var(--radius);
  overflow:hidden;
  background:var(--surface-alt);
  border:1px solid var(--border-subtle);
  box-shadow:var(--shadow-xs);
  scroll-snap-align:start;
  transition:transform 0.3s var(--ease-out), box-shadow 0.3s var(--ease-out);
}
.store-gallery__item:hover{
  transform:translateY(-4px);
  box-shadow:var(--shadow);
}
.store-gallery__track img{
  width:100%;
  height:240px;
  object-fit:cover;
  transition:transform 0.55s var(--ease-out);
}
.store-gallery__item:hover img{
  transform:scale(1.04);
}
.store-gallery__controls{display:flex; gap:0.5rem;}
.store-gallery__controls button,
.reviews__arrow{
  width:42px;
  height:42px;
  border:1.5px solid var(--border-strong);
  border-radius:var(--radius);
  background:var(--white);
  color:var(--green-900);
  font-size:1.35rem;
  line-height:1;
  display:inline-flex;
  align-items:center;
  justify-content:center;
  cursor:pointer;
  transition:background-color 0.2s var(--ease-out), color 0.2s var(--ease-out), border-color 0.2s ease, transform 0.2s var(--ease-out);
}
.store-gallery__controls button:hover:not(:disabled),
.reviews__arrow:hover:not(:disabled){
  background:var(--green-900);
  border-color:var(--green-900);
  color:var(--white);
  transform:translateY(-1px);
}
.store-gallery__controls button:disabled,
.reviews__arrow:disabled{
  opacity:0.35;
  cursor:not-allowed;
  background:var(--white);
  border-color:var(--border-strong);
  color:var(--green-900);
  transform:none;
}

/* Ulasan */
.reviews{
  max-width:1180px;
  margin:0 auto;
  padding:4.5rem 1.5rem 6rem;
}
.reviews__head{
  display:flex;
  justify-content:space-between;
  align-items:flex-end;
  gap:1.5rem;
  flex-wrap:wrap;
  margin-bottom:2.25rem;
}
.reviews__heading-group{
  display:flex;
  flex-direction:column;
  gap:0.2rem;
}
.reviews__title{
  font-size:clamp(1.5rem, 4.5vw, 2.25rem);
  line-height:1.15;
  letter-spacing:-0.02em;
  color:var(--green-900);
  font-weight:700;
}
.reviews__meta-bar{
  display:flex;
  align-items:center;
  gap:1.25rem;
  flex-wrap:wrap;
}
.reviews__score{
  display:flex;
  align-items:center;
  gap:0.95rem;
  background:var(--surface-alt);
  border:1px solid var(--border-subtle);
  border-radius:var(--radius);
  padding:0.75rem 1.25rem;
}
.reviews__score-num{
  font-family:var(--font-display);
  font-size:2.2rem;
  font-weight:700;
  color:var(--green-900);
  line-height:1;
}
.reviews__stars{
  color:var(--green-500);
  font-size:1rem;
  letter-spacing:2px;
}
.reviews__count{
  font-size:0.82rem;
  color:var(--grey-700);
}
.reviews__carousel{position:relative;}
.reviews__viewport{overflow:hidden; margin:-0.35rem; padding:0.35rem;}
.reviews__grid{
  display:flex;
  gap:1.25rem;
  overflow-x:auto;
  scroll-behavior:smooth;
  scroll-snap-type:x mandatory;
  scrollbar-width:none;
  overscroll-behavior-x:contain;
  padding-bottom:0.5rem;
}
.reviews__grid::-webkit-scrollbar{display:none;}
.reviews__controls{display:flex; gap:0.5rem;}
.reviews__controls[hidden]{display:none;}
.review-card{
  position:relative;
  flex:0 0 calc((100% - 2.5rem) / 3);
  scroll-snap-align:start;
  background:var(--surface-alt);
  border:1px solid var(--border-subtle);
  border-radius:var(--radius);
  padding:1.5rem;
  display:flex;
  flex-direction:column;
  gap:0.85rem;
  transition:transform 0.28s var(--ease-out), box-shadow 0.28s var(--ease-out), border-color 0.22s ease, background-color 0.22s ease;
}
.review-card:hover{
  transform:translateY(-3px);
  background:var(--white);
  box-shadow:var(--shadow);
  border-color:rgba(22,50,31,0.22);
}
.review-card__top{
  display:flex;
  justify-content:space-between;
  align-items:center;
  gap:0.75rem;
}
.review-card__author{
  display:flex;
  align-items:center;
  gap:0.65rem;
  min-width:0;
}
.review-card__avatar{
  flex-shrink:0;
  width:34px;
  height:34px;
  border-radius:50%;
  background:var(--green-900);
  color:var(--white);
  font-family:var(--font-display);
  font-weight:700;
  font-size:0.88rem;
  display:inline-flex;
  align-items:center;
  justify-content:center;
}
.review-card__name{
  font-family:var(--font-display);
  font-weight:700;
  color:var(--ink);
  font-size:0.95rem;
  letter-spacing:-0.01em;
  overflow:hidden;
  text-overflow:ellipsis;
  white-space:nowrap;
}
.review-card__stars{
  color:var(--green-500);
  letter-spacing:1.5px;
  font-size:0.9rem;
  white-space:nowrap;
}
.review-card__text{
  color:var(--grey-700);
  line-height:1.62;
  font-size:0.92rem;
  margin:0;
  flex:1;
}
.review-card__date{
  font-size:0.76rem;
  color:var(--grey-500);
  padding-top:0.6rem;
  border-top:1px solid var(--border-subtle);
}

@media (max-width:960px){
  .info-card{
    grid-template-columns:1fr;
    gap:1.15rem;
    margin-top:-2.5rem;
    padding:1.35rem;
  }
  .info-card__divider{display:none;}
}
@media (max-width:768px){
  body{
    font-size:14.5px;
    line-height:1.6;
  }
  .info-card__value{
    font-size:0.92rem;
    line-height:1.55;
  }
  .review-card__text{
    font-size:0.92rem;
    line-height:1.6;
  }
}
@media (max-width:760px){
  .hero{min-height:clamp(500px, 76svh, 640px);}
  .hero__content{padding:3.5rem 1.25rem 4.75rem;}
  .info-card-wrap{padding:0 1.25rem;}
  .reviews{padding:3.75rem 1.25rem 4.5rem;}
  .store-gallery{margin-top:3rem; padding:0 1.25rem 0.5rem;}
  .store-gallery__track img{height:195px;}
  .reviews__head{margin-bottom:1.75rem;}
  .review-card{flex-basis:100%;}
  .gl-footer{padding:3rem 1.25rem 1.5rem;}
  .gl-footer__inner{flex-direction:column; gap:1.75rem;}
  .gl-footer__copy{margin-top:2rem;}
}
@media (min-width:761px) and (max-width:1000px){
  .review-card{flex-basis:calc((100% - 1.25rem) / 2);}
}
@media (max-width:380px){
  .hero__content{padding-right:1rem; padding-left:1rem;}
  .hero__sub{font-size:0.94rem;}
  .info-card-wrap,.reviews,.store-gallery{padding-right:1rem; padding-left:1rem;}
  .gl-footer{padding-right:1rem; padding-left:1rem;}
  .reviews__score-num{font-size:1.95rem;}
}
</style>
</head>
<body>

<!-- NAVBAR -->
<nav class="gl-navbar" id="glNavbar">
  <div class="gl-navbar__inner">
    <a href="beranda.php" class="gl-navbar__logo">
      <img class="gl-navbar__logo-image" src="assets/logo.jpeg?v=3" alt="Logo Good Life">
      <img class="gl-navbar__logo-name" src="assets/text_name.jpeg" alt="Good Life">
    </a>
    <button class="gl-navbar__toggle" id="glNavToggle" aria-label="Buka menu" aria-expanded="false">
      <span></span><span></span><span></span>
    </button>
    <ul class="gl-navbar__links" id="glNavLinks">
      <li><a href="beranda.php" class="is-active">Beranda</a></li>
      <li><a href="pesan.php">Pesan</a></li>
      <li><a href="faq.php">FAQ</a></li>
      <li><a href="support.php">Support</a></li>
    </ul>
  </div>
</nav>

<!-- MOBILE BOTTOM TAB BAR -->
<nav class="gl-bottom-nav" aria-label="Navigasi utama mobile">
  <a href="beranda.php" class="gl-bottom-nav__item is-active" aria-current="page">
    <span class="gl-bottom-nav__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg></span>
    <span>Beranda</span>
  </a>
  <a href="pesan.php" class="gl-bottom-nav__item">
    <span class="gl-bottom-nav__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg></span>
    <span>Pesan</span>
  </a>
  <a href="faq.php" class="gl-bottom-nav__item">
    <span class="gl-bottom-nav__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/></svg></span>
    <span>FAQ</span>
  </a>
  <a href="support.php" class="gl-bottom-nav__item">
    <span class="gl-bottom-nav__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg></span>
    <span>Support</span>
  </a>
</nav>

<!-- HERO -->
<main>
<header class="hero" id="hero">
  <div class="hero__bg" id="heroBg" style="background-image:url('assets/gud.png');"></div>
  <div class="hero__overlay"></div>
  <div class="hero__content">
    <p class="hero__eyebrow"><?php echo htmlspecialchars($heroGreeting, ENT_QUOTES, 'UTF-8'); ?></p>
    <h1 class="hero__title"><span id="heroRoughLine1" class="hero__title-rough">Being Good,</span><br><span id="heroRoughLine2" class="hero__title-rough">Better Life.</span></h1>
    <p class="hero__sub">Kebab dan burger racikan sendiri, dari daging sampai sambel — pesan online, tinggal duduk manis nunggu diantar.</p>
    <div class="hero__actions">
      <a href="pesan.php" class="btn btn--light hero__cta">
        <span>Pesan sekarang</span>
        <svg class="btn__arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
      </a>
    </div>
  </div>
</header>

<!-- KARTU ALAMAT -->
<?php $isStoreOpen = !array_key_exists('is_open', $toko) || $toko['is_open'] === true; ?>
<section class="info-card-wrap">
  <div class="info-card">
    <div class="info-card__item">
      <span class="info-card__icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
      </span>
      <div class="info-card__body">
        <span class="info-card__label">Lokasi</span>
        <span class="info-card__value"><?php echo htmlspecialchars($toko['alamat']); ?></span>
      </div>
    </div>
    <div class="info-card__divider"></div>
    <div class="info-card__item">
      <span class="info-card__icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
      </span>
      <div class="info-card__body">
        <span class="info-card__label">Jam operasional</span>
        <span class="info-card__value"><?php echo htmlspecialchars($toko['jam_buka'] . ' – ' . $toko['jam_tutup']); ?></span>
        <span class="info-card__status <?php echo $isStoreOpen ? 'info-card__status--open' : 'info-card__status--closed'; ?>">
          <span class="info-card__status-dot" aria-hidden="true"></span>
          <?php echo $isStoreOpen ? 'Buka — menerima pesanan' : 'Tutup sementara — ' . htmlspecialchars((string)($toko['activity'] ?? 'Tutup sementara'), ENT_QUOTES, 'UTF-8'); ?>
        </span>
      </div>
    </div>
    <div class="info-card__divider"></div>
    <div class="info-card__item">
      <span class="info-card__icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
      </span>
      <div class="info-card__body">
        <span class="info-card__label">Hubungi</span>
        <a class="info-card__value info-card__link" href="https://wa.me/<?php echo $toko['wa']; ?>">
          WhatsApp toko
          <span aria-hidden="true">&rarr;</span>
        </a>
      </div>
    </div>
  </div>
</section>

<?php if (!empty($toko['gallery'])): ?>
<section class="store-gallery" aria-labelledby="galleryTitle">
  <div class="store-gallery__head">
    <div>
      <span class="section-eyebrow">Suasana &amp; Sajian</span>
      <h2 id="galleryTitle">Galeri Good Life</h2>
    </div>
    <?php if (count($toko['gallery']) > 1): ?>
    <div class="store-gallery__controls">
      <button type="button" id="galleryPrev" aria-label="Foto sebelumnya" disabled>&lsaquo;</button>
      <button type="button" id="galleryNext" aria-label="Foto berikutnya">&rsaquo;</button>
    </div>
    <?php endif; ?>
  </div>
  <div class="store-gallery__track" id="galleryTrack">
    <?php foreach ($toko['gallery'] as $image): ?>
      <figure class="store-gallery__item">
        <img src="<?php echo htmlspecialchars(goodlife_media_url($image), ENT_QUOTES, 'UTF-8'); ?>" alt="Galeri Good Life" loading="lazy">
      </figure>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- ULASAN -->
<section class="reviews" id="ulasan">
  <div class="reviews__head">
    <div class="reviews__heading-group">
      <span class="section-eyebrow">Kata Pelanggan</span>
      <h2 class="reviews__title">Disukai warga Parepare</h2>
    </div>
    <div class="reviews__meta-bar">
      <div class="reviews__score">
        <span class="reviews__score-num"><?php echo $avg ?: '–'; ?></span>
        <div>
          <div class="reviews__stars" aria-hidden="true"><?php echo str_repeat('★', round($avg)) . str_repeat('☆', 5 - round($avg)); ?></div>
          <span class="reviews__count"><?php echo count($reviews); ?> ulasan pelanggan</span>
        </div>
      </div>
      <div class="reviews__controls" id="reviewsControls" <?php echo count($reviews) <= 3 ? 'hidden' : ''; ?>>
        <button class="reviews__arrow" type="button" id="reviewsPrev" aria-label="Lihat ulasan sebelumnya" disabled>&lsaquo;</button>
        <button class="reviews__arrow" type="button" id="reviewsNext" aria-label="Lihat ulasan berikutnya">&rsaquo;</button>
      </div>
    </div>
  </div>

  <div class="reviews__carousel">
    <div class="reviews__viewport">
      <div class="reviews__grid" id="reviewsGrid">
        <?php foreach (array_reverse($reviews) as $r): ?>
          <?php $initial = strtoupper(mb_substr(trim((string)($r['nama'] ?? 'P')), 0, 1, 'UTF-8')); ?>
          <article class="review-card">
            <div class="review-card__top">
              <div class="review-card__author">
                <span class="review-card__avatar" aria-hidden="true"><?php echo htmlspecialchars($initial, ENT_QUOTES, 'UTF-8'); ?></span>
                <span class="review-card__name"><?php echo htmlspecialchars($r['nama']); ?></span>
              </div>
              <span class="review-card__stars"><?php echo str_repeat('★', (int)$r['rating']) . str_repeat('☆', 5 - (int)$r['rating']); ?></span>
            </div>
            <p class="review-card__text">&ldquo;<?php echo htmlspecialchars($r['komentar']); ?>&rdquo;</p>
            <span class="review-card__date"><?php echo htmlspecialchars($r['tanggal']); ?></span>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
</main>

<!-- FOOTER -->
<footer class="gl-footer">
  <div class="gl-footer__inner">
    <div>
      <span class="gl-footer__logo">Good Life</span>
      <p>Kebab &amp; burger, dibuat segar setiap hari di Parepare.</p>
    </div>
    <div class="gl-footer__cols">
      <div>
        <h4>Jelajah</h4>
        <a href="beranda.php">Beranda</a>
        <a href="pesan.php">Pesan</a>
        <a href="faq.php">FAQ</a>
      </div>
      <div>
        <h4>Kontak</h4>
        <a href="https://wa.me/<?php echo htmlspecialchars(goodlife_normalize_phone((string)$toko['wa']), ENT_QUOTES, 'UTF-8'); ?>">WA <?php echo htmlspecialchars(goodlife_format_phone_display((string)$toko['wa']), ENT_QUOTES, 'UTF-8'); ?></a>
        <a href="support.php">Support</a>
      </div>
    </div>
  </div>
  <p class="gl-footer__copy">&copy; <?php echo date('Y'); ?> Good Life Parepare.</p>
</footer>

<script src="https://unpkg.com/rough-notation@0.5.1/lib/rough-notation.iife.js" defer></script>
<script src="assets/site-motion.js?v=<?php echo @filemtime(dirname(__DIR__, 2) . '/assets/site-motion.js') ?: time(); ?>" defer></script>
<script>
document.addEventListener('DOMContentLoaded', function () {

  // Navbar mobile toggle
  var toggle = document.getElementById('glNavToggle');
  var links = document.getElementById('glNavLinks');
  if (toggle && links) {
    toggle.addEventListener('click', function () {
      var open = links.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  var reviewsGrid = document.getElementById('reviewsGrid');
  var reviewsPrev = document.getElementById('reviewsPrev');
  var reviewsNext = document.getElementById('reviewsNext');
  if (reviewsGrid && reviewsPrev && reviewsNext) {
    function updateReviewControls() {
      var maxScroll = reviewsGrid.scrollWidth - reviewsGrid.clientWidth;
      reviewsPrev.disabled = reviewsGrid.scrollLeft <= 1;
      reviewsNext.disabled = reviewsGrid.scrollLeft >= maxScroll - 1;
    }
    function scrollReviews(direction) {
      var card = reviewsGrid.querySelector('.review-card');
      if (!card) return;
      var gap = parseFloat(getComputedStyle(reviewsGrid).columnGap) || 0;
      reviewsGrid.scrollBy({ left: direction * (card.getBoundingClientRect().width + gap), behavior: 'smooth' });
    }
    reviewsPrev.addEventListener('click', function () { scrollReviews(-1); });
    reviewsNext.addEventListener('click', function () { scrollReviews(1); });
    reviewsGrid.addEventListener('scroll', updateReviewControls);
    window.addEventListener('resize', updateReviewControls);
    updateReviewControls();
  }

  var galleryTrack = document.getElementById('galleryTrack');
  var galleryPrev = document.getElementById('galleryPrev');
  var galleryNext = document.getElementById('galleryNext');
  if (galleryTrack && galleryPrev && galleryNext) {
    function updateGalleryControls() {
      var maxScroll = Math.max(0, galleryTrack.scrollWidth - galleryTrack.clientWidth);
      galleryPrev.disabled = galleryTrack.scrollLeft <= 1;
      galleryNext.disabled = maxScroll <= 1 || galleryTrack.scrollLeft >= maxScroll - 1;
    }
    function scrollGallery(direction) {
      var item = galleryTrack.querySelector('.store-gallery__item') || galleryTrack.querySelector('img');
      if (!item) return;
      var gap = parseFloat(getComputedStyle(galleryTrack).gap) || 0;
      galleryTrack.scrollBy({ left: direction * (item.getBoundingClientRect().width + gap), behavior: 'smooth' });
    }
    galleryPrev.addEventListener('click', function () {
      if (galleryPrev.disabled) return;
      scrollGallery(-1);
    });
    galleryNext.addEventListener('click', function () {
      if (galleryNext.disabled) return;
      scrollGallery(1);
    });
    galleryTrack.addEventListener('scroll', updateGalleryControls, { passive: true });
    window.addEventListener('resize', updateGalleryControls, { passive: true });
    window.addEventListener('load', updateGalleryControls);
    updateGalleryControls();
  }

  // Polesan highlight Rough Notation pada headline "Being Good, Better Life."
  var heroLine1 = document.getElementById('heroRoughLine1');
  var heroLine2 = document.getElementById('heroRoughLine2');
  if (heroLine1 && heroLine2 && window.RoughNotation && typeof window.RoughNotation.annotate === 'function') {
    var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var heroNotes = [
      window.RoughNotation.annotate(heroLine1, {
        type: 'highlight',
        color: 'rgba(62, 122, 79, 0.78)',
        padding: [2, 10],
        iterations: 2,
        animate: !reducedMotion,
        animationDuration: 650
      }),
      window.RoughNotation.annotate(heroLine2, {
        type: 'highlight',
        color: 'rgba(62, 122, 79, 0.78)',
        padding: [2, 10],
        iterations: 2,
        animate: !reducedMotion,
        animationDuration: 650
      })
    ];
    window.setTimeout(function () {
      if (typeof window.RoughNotation.annotationGroup === 'function') {
        window.RoughNotation.annotationGroup(heroNotes).show();
      } else {
        heroNotes.forEach(function (n) { n.show(); });
      }
    }, 260);
  }

});
</script>
</body>
</html>