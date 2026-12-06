<?php
// faq.php — Halaman pertanyaan yang sering diajukan (semua digabung: HTML, CSS, JS, PHP)
require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';

$toko = [
    'wa' => '6285173087797',
    'jam_buka' => '15:00',
    'jam_tutup' => '23:00',
];
try {
    $storeDb = goodlife_db_store();
    if (is_array($storeDb)) {
        $toko = array_merge($toko, $storeDb);
    }
} catch (Throwable $e) {
    error_log('FAQ store settings read failed: ' . $e->getMessage());
}
$jamBukaFaq = trim((string)($toko['jam_buka'] ?? '15:00')) ?: '15:00';
$jamTutupFaq = trim((string)($toko['jam_tutup'] ?? '23:00')) ?: '23:00';

$faqs = [
    [
        'q' => 'Berapa lama proses pesanan sampai diantar?',
        'a' => 'Rata-rata 20–35 menit tergantung antrean dapur dan jarak lokasi. Kamu bisa pantau statusnya langsung di halaman Pesan: Diterima → Diproses → Diantarkan → Selesai.'
    ],
    [
        'q' => 'Metode pembayaran apa saja yang tersedia?',
        'a' => 'Untuk pesanan bisa bayar pakai QRIS atau tunai. Jika diantar, tandai lokasi pada peta di halaman pembayaran; ongkir memakai estimasi jarak rute (jarak lurus dikali 1,3), Rp8.000 hingga 2 km, naik bertahap sampai Rp15.000 pada 5 km, dan maksimal Rp15.000 untuk jarak lebih jauh. Ongkir dapat dibayar via QRIS atau tunai ke kurir.'
    ],
    [
        'q' => 'Bisa ambil sendiri tanpa diantar?',
        'a' => 'Bisa. Di halaman pembayaran pilih opsi "Ambil di Toko" — pesanan tetap bisa dibayar QRIS atau tunai saat pengambilan.'
    ],
    [
        'q' => 'Bagaimana kalau saya mau minta menu tanpa sambal atau extra pedas?',
        'a' => 'Setiap menu yang kamu tambahkan ke keranjang punya kolom catatan sendiri, tulis saja permintaanmu di sana (misalnya "kurangi gula" atau "banyakin sambal").'
    ],
    [
        'q' => 'Pesanan saya salah atau belum datang, harus gimana?',
        'a' => 'Langsung hubungi kami lewat halaman Support atau chat WhatsApp toko, sertakan detail pesananmu supaya cepat kami bantu.'
    ],
    [
        'q' => 'Jam berapa toko buka?',
        'a' => 'Setiap hari mulai jam ' . $jamBukaFaq . ' sampai ' . $jamTutupFaq . ' WITA. Pemesanan online mengikuti jam operasional ini.'
    ],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>FAQ — Good Life Parepare</title>
<link rel="icon" href="/favicon.ico" sizes="any">
<link href="assets/site-motion.css?v=<?php echo @filemtime(dirname(__DIR__, 2) . '/assets/site-motion.css') ?: time(); ?>" rel="stylesheet">

<style>
*{box-sizing:border-box;}
body{margin:0;}
a{color:inherit; text-decoration:none;}
h1,h2,h3{font-family:var(--font-display); margin:0; letter-spacing:-0.015em;}
img{max-width:100%; display:block;}

/* Mini-hero — Pure Good Life Green Overlay */
.mini-hero{
  position:relative;
  min-height:34vh;
  display:flex;
  align-items:flex-end;
  overflow:hidden;
  isolation:isolate;
  background:var(--green-950);
}
.mini-hero__bg{
  position:absolute;
  inset:0;
  background-size:cover;
  background-position:center 40%;
  background-color:var(--green-900);
  z-index:-2;
}
.mini-hero__overlay{
  position:absolute;
  inset:0;
  background:linear-gradient(110deg, rgba(14,34,21,0.92) 0%, rgba(22,50,31,0.82) 55%, rgba(22,50,31,0.68) 100%);
  z-index:-1;
}
.mini-hero__content{
  position:relative;
  max-width:1180px;
  margin:0 auto;
  padding:3rem 1.5rem 3.2rem;
  color:var(--white);
  width:100%;
}
.mini-hero__eyebrow{
  display:inline-block;
  font-size:0.74rem;
  font-weight:700;
  text-transform:uppercase;
  letter-spacing:0.1em;
  color:var(--green-200);
  margin:0 0 0.5rem;
}
.mini-hero__title{font-size:clamp(1.95rem, 4.2vw, 2.85rem); font-weight:700; margin-bottom:0.5rem; line-height:1.12;}
.mini-hero__sub{max-width:48ch; font-size:0.98rem; line-height:1.62; color:rgba(244,246,244,0.85); margin:0;}

/* FAQ list */
.faq-wrap{
  max-width:860px;
  margin:0 auto;
  padding:3.5rem 1.5rem 3.25rem;
  display:flex;
  flex-direction:column;
  gap:0.75rem;
}
.faq-item{
  background:var(--white);
  border:1px solid var(--border-subtle);
  border-radius:var(--radius);
  transition:border-color 0.2s ease, box-shadow 0.22s var(--ease-out);
  overflow:hidden;
}
.faq-item:hover{
  border-color:var(--green-500);
  box-shadow:var(--shadow-xs);
}
.faq-item.is-open{
  border-color:var(--green-700);
  box-shadow:var(--shadow-sm);
}
.faq-question{
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:1rem;
  padding:1.25rem 1.4rem;
  cursor:pointer;
  background:none;
  border:none;
  width:100%;
  text-align:left;
  font-family:var(--font-body);
  font-size:1rem;
  font-weight:700;
  color:var(--ink);
  transition:color 0.2s ease;
}
.faq-item.is-open .faq-question{color:var(--green-900);}
.faq-question__left{
  display:flex;
  align-items:baseline;
  gap:0.85rem;
}
.faq-question__num{
  font-family:var(--font-display);
  font-size:0.86rem;
  font-weight:700;
  color:var(--green-500);
  flex-shrink:0;
}
.faq-question__icon{
  flex-shrink:0;
  width:30px;
  height:30px;
  border-radius:var(--radius-sm);
  border:1.5px solid var(--border-strong);
  background:var(--surface-alt);
  color:var(--green-900);
  display:flex;
  align-items:center;
  justify-content:center;
  font-size:1.15rem;
  line-height:1;
  transition:transform 0.25s var(--ease-out), background-color 0.2s ease, color 0.2s ease, border-color 0.2s ease;
}
.faq-item.is-open .faq-question__icon{
  transform:rotate(45deg);
  background:var(--green-900);
  border-color:var(--green-900);
  color:var(--white);
}
.faq-answer{
  max-height:0;
  overflow:hidden;
  transition:max-height 0.32s var(--ease-out);
}
.faq-answer__inner{
  padding:0 1.4rem 1.35rem 3.15rem;
  color:var(--grey-700);
  line-height:1.68;
  font-size:0.93rem;
  max-width:66ch;
}

/* CTA */
.faq-cta{
  max-width:860px;
  margin:0 auto 5.5rem;
  padding:0 1.5rem;
}
.faq-cta__box{
  background:var(--green-900);
  color:var(--white);
  border-radius:var(--radius-lg);
  padding:2.1rem 2.2rem;
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:1.5rem;
  flex-wrap:wrap;
  box-shadow:var(--shadow);
}
.faq-cta__box h3{font-size:1.4rem; margin-bottom:0.35rem; color:var(--white);}
.faq-cta__box p{margin:0; color:rgba(244,246,244,0.82); font-size:0.92rem; line-height:1.55;}

@media (max-width:600px){
  .mini-hero__content{padding:2.5rem 1.25rem 2.75rem;}
  .faq-wrap{padding:2.5rem 1.15rem 2.5rem;}
  .faq-question{padding:1.1rem 1.1rem; font-size:0.94rem;}
  .faq-answer__inner{padding:0 1.1rem 1.2rem 1.1rem;}
  .faq-cta{padding:0 1.15rem; margin-bottom:4rem;}
  .faq-cta__box{padding:1.6rem 1.35rem;}
}
</style>
</head>
<body>

<!-- NAVBAR -->
<nav class="gl-navbar" id="glNavbar">
  <div class="gl-navbar__inner">
    <a href="beranda.php" class="gl-navbar__logo">
      <img class="gl-navbar__logo-image" src="assets/logo.jpeg?v=3" alt="">
      <img class="gl-navbar__logo-name" src="assets/text_name.jpeg" alt="Good Life">
    </a>
    <button class="gl-navbar__toggle" id="glNavToggle" aria-label="Buka menu" aria-expanded="false">
      <span></span><span></span><span></span>
    </button>
    <ul class="gl-navbar__links" id="glNavLinks">
      <li><a href="beranda.php">Beranda</a></li>
      <li><a href="pesan.php">Pesan</a></li>
      <li><a href="faq.php" class="is-active">FAQ</a></li>
      <li><a href="support.php">Support</a></li>
    </ul>
  </div>
</nav>

<!-- MOBILE BOTTOM TAB BAR -->
<nav class="gl-bottom-nav" aria-label="Navigasi utama mobile">
  <a href="beranda.php" class="gl-bottom-nav__item">
    <span class="gl-bottom-nav__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg></span>
    <span>Beranda</span>
  </a>
  <a href="pesan.php" class="gl-bottom-nav__item">
    <span class="gl-bottom-nav__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg></span>
    <span>Pesan</span>
  </a>
  <a href="faq.php" class="gl-bottom-nav__item is-active" aria-current="page">
    <span class="gl-bottom-nav__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/></svg></span>
    <span>FAQ</span>
  </a>
  <a href="support.php" class="gl-bottom-nav__item">
    <span class="gl-bottom-nav__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg></span>
    <span>Support</span>
  </a>
</nav>

<!-- MINI-HERO -->
<main>
<header class="mini-hero">
  <div class="mini-hero__bg" style="background-image:url('assets/gud.png');"></div>
  <div class="mini-hero__overlay"></div>
  <div class="mini-hero__content">
    <p class="mini-hero__eyebrow">Pusat Informasi</p>
    <h1 class="mini-hero__title">Pertanyaan yang sering ditanyakan</h1>
    <p class="mini-hero__sub">Sebelum chat kami, coba cek dulu — siapa tahu jawabannya sudah ada di sini.</p>
  </div>
</header>

<!-- FAQ LIST -->
<section class="faq-wrap" id="faqList">
  <?php foreach ($faqs as $i => $item): ?>
    <div class="faq-item" data-index="<?php echo $i; ?>">
      <button class="faq-question" type="button" aria-expanded="false">
        <span class="faq-question__left">
          <span class="faq-question__num"><?php echo str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT); ?></span>
          <span><?php echo htmlspecialchars($item['q']); ?></span>
        </span>
        <span class="faq-question__icon">+</span>
      </button>
      <div class="faq-answer">
        <div class="faq-answer__inner"><?php echo htmlspecialchars($item['a']); ?></div>
      </div>
    </div>
  <?php endforeach; ?>
</section>

<!-- CTA -->
<section class="faq-cta">
  <div class="faq-cta__box">
    <div>
      <h3>Masih ada yang mau ditanyakan?</h3>
      <p>Tim kami siap bantu langsung lewat WhatsApp atau halaman Support.</p>
    </div>
    <a href="support.php" class="btn btn--light">
      Hubungi kami
      <svg class="btn__arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
    </a>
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

  // Accordion FAQ — cuma satu yang terbuka dalam satu waktu
  var items = document.querySelectorAll('.faq-item');
  items.forEach(function (item) {
    var question = item.querySelector('.faq-question');
    var answer = item.querySelector('.faq-answer');
    var inner = item.querySelector('.faq-answer__inner');

    question.addEventListener('click', function () {
      var isOpen = item.classList.contains('is-open');

      // tutup semua item lain
      items.forEach(function (other) {
        other.classList.remove('is-open');
        other.querySelector('.faq-answer').style.maxHeight = null;
      });

      // buka item ini kalau sebelumnya tertutup
      if (!isOpen) {
        item.classList.add('is-open');
        answer.style.maxHeight = inner.offsetHeight + 'px';
      }
    });
  });
});
</script>
</body>
</html>
