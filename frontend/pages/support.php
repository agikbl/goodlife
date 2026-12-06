<?php
// support.php — Halaman bantuan/kontak pelanggan (semua digabung: HTML, CSS, JS, PHP)
require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';

$storeDefaults = [
    'alamat' => 'Jl. H. Jamil Ismail, Parepare (Perempatan Ablam, samping Waterboom)',
    'wa'    => '6285173087797',
    'wa2'   => '085141368994',
    'ig'    => 'goodlife_parepare',
];
$storeConfig = goodlife_db_store();
$toko = is_array($storeConfig) ? array_merge($storeDefaults, $storeConfig) : $storeDefaults;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Support — Good Life Parepare</title>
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
  min-height:38vh;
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
  background:linear-gradient(110deg, rgba(14,34,21,0.92) 0%, rgba(22,50,31,0.82) 55%, rgba(22,50,31,0.65) 100%);
  z-index:-1;
}
.mini-hero__content{
  position:relative;
  max-width:1180px;
  margin:0 auto;
  padding:3rem 1.5rem 4.6rem;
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

/* Kartu kontak cepat */
.contact-wrap{max-width:1180px; margin:0 auto; padding:0 1.5rem; position:relative; z-index:5;}
.contact-grid{
  background:var(--white);
  border:1px solid var(--border-subtle);
  border-radius:var(--radius);
  box-shadow:var(--shadow);
  margin-top:-2.8rem;
  padding:0.65rem;
  display:grid;
  grid-template-columns:repeat(3, 1fr);
  gap:0.65rem;
}
.contact-item{
  display:flex;
  align-items:center;
  gap:0.9rem;
  padding:1.15rem 1.2rem;
  border-radius:var(--radius);
  border:1px solid transparent;
  transition:background-color 0.2s ease, border-color 0.2s ease, transform 0.2s var(--ease-out);
}
.contact-item:hover{
  background:var(--surface-alt);
  border-color:var(--border-subtle);
  transform:translateY(-2px);
}
.contact-item__icon{
  flex-shrink:0;
  width:42px;
  height:42px;
  border-radius:var(--radius);
  background:var(--green-100);
  color:var(--green-900);
  display:inline-flex;
  align-items:center;
  justify-content:center;
  transition:background-color 0.2s ease, color 0.2s ease;
}
.contact-item:hover .contact-item__icon{
  background:var(--green-900);
  color:var(--white);
}
.contact-item__icon svg{width:19px; height:19px;}
.contact-item__body{display:flex; flex-direction:column; gap:0.2rem; min-width:0;}
.contact-item__label{font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; color:var(--grey-500);}
.contact-item__value{font-size:0.96rem; font-weight:700; color:var(--green-900); overflow-wrap:anywhere;}

/* Lokasi */
.location-section{max-width:1180px; margin:3.75rem auto 0; padding:0 1.5rem 1rem;}
.location-section__head{display:flex; align-items:flex-end; justify-content:space-between; gap:1rem; margin-bottom:1.25rem; flex-wrap:wrap;}
.location-section__eyebrow{
  display:block;
  font-size:0.74rem;
  font-weight:700;
  text-transform:uppercase;
  letter-spacing:0.1em;
  color:var(--green-500);
  margin-bottom:0.3rem;
}
.location-section h2{font-size:clamp(1.6rem, 2.8vw, 2.05rem); font-weight:700; color:var(--green-900);}
.location-map{
  height:370px;
  overflow:hidden;
  border-radius:var(--radius);
  border:1px solid var(--border-subtle);
  background:var(--surface-alt);
  box-shadow:var(--shadow);
}
.location-map iframe{width:100%; height:100%; border:0;}
.location-link{
  display:inline-flex;
  align-items:center;
  gap:0.4rem;
  flex:none;
  color:var(--green-900);
  background:var(--white);
  border:1.5px solid var(--border-strong);
  padding:0.52rem 1rem;
  border-radius:var(--radius);
  font-size:0.86rem;
  font-weight:700;
  transition:background-color 0.2s ease, color 0.2s ease, border-color 0.2s ease, transform 0.2s var(--ease-out);
}
.location-link:hover{
  background:var(--green-900);
  border-color:var(--green-900);
  color:var(--white);
  transform:translateY(-1px);
}

/* Form pesan */
.support-form-section{max-width:760px; margin:0 auto; padding:4rem 1.5rem 6rem;}
.support-form-section h2{font-size:clamp(1.6rem, 2.8vw, 2.05rem); font-weight:700; color:var(--green-900); margin-bottom:0.45rem;}
.support-form-section > p{color:var(--grey-700); margin:0 0 1.75rem; line-height:1.6; font-size:0.95rem;}
.support-form{
  background:var(--surface-alt);
  border:1px solid var(--border-subtle);
  border-radius:var(--radius-lg);
  padding:clamp(1.4rem, 4vw, 2.1rem);
  display:flex;
  flex-direction:column;
  gap:1.1rem;
}
.support-form__row{display:flex; flex-direction:column; gap:0.4rem;}
.support-form__row label{font-size:0.84rem; font-weight:700; color:var(--green-900);}
.support-form__row input,
.support-form__row select,
.support-form__row textarea{
  border:1.5px solid var(--border-subtle);
  border-radius:var(--radius);
  padding:0.78rem 0.9rem;
  font-family:var(--font-body);
  font-size:0.93rem;
  background:var(--white);
  color:var(--ink);
  resize:vertical;
  transition:border-color 0.2s ease;
}
.support-form__row input:focus,
.support-form__row select:focus,
.support-form__row textarea:focus{
  outline:2px solid var(--green-500);
  outline-offset:2px;
  border-color:var(--green-500);
  box-shadow:0 0 0 3px rgba(62,122,79,0.16);
}
.support-form__two{display:grid; grid-template-columns:1fr 1fr; gap:1.1rem;}
.support-form__msg{font-size:0.88rem; margin:0; min-height:1.2em;}
.support-form__msg.is-ok{color:var(--green-700); font-weight:700;}
.support-form__msg.is-error{color:var(--red-500); font-weight:700;}

@media (max-width:760px){
  .contact-grid{grid-template-columns:1fr; margin-top:-2rem;}
  .location-section{padding:0 1.25rem 0.5rem; margin-top:2.75rem;}
  .location-section__head{align-items:flex-start; flex-direction:column;}
  .location-map{height:300px;}
  .support-form-section{padding:3rem 1.25rem 4.5rem;}
}
@media (max-width:600px){
  .support-form__two{grid-template-columns:1fr;}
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
      <li><a href="beranda.php">Beranda</a></li>
      <li><a href="pesan.php">Pesan</a></li>
      <li><a href="faq.php">FAQ</a></li>
      <li><a href="support.php" class="is-active">Support</a></li>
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
  <a href="faq.php" class="gl-bottom-nav__item">
    <span class="gl-bottom-nav__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/></svg></span>
    <span>FAQ</span>
  </a>
  <a href="support.php" class="gl-bottom-nav__item is-active" aria-current="page">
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
    <p class="mini-hero__eyebrow">Layanan Pelanggan</p>
    <h1 class="mini-hero__title">Butuh bantuan?</h1>
    <p class="mini-hero__sub">Kami balas secepat kilat, biasanya di bawah 1 jam pada jam operasional toko.</p>
  </div>
</header>

<!-- KONTAK CEPAT -->
<section class="contact-wrap">
  <div class="contact-grid">
    <a class="contact-item" href="https://wa.me/<?php echo htmlspecialchars(goodlife_normalize_phone((string)$toko['wa']), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer">
      <span class="contact-item__icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
      </span>
      <span class="contact-item__body">
        <span class="contact-item__label">WhatsApp 1</span>
        <span class="contact-item__value"><?php echo htmlspecialchars(goodlife_format_phone_display((string)$toko['wa']), ENT_QUOTES, 'UTF-8'); ?></span>
      </span>
    </a>
    <a class="contact-item" href="https://wa.me/<?php echo htmlspecialchars(goodlife_normalize_phone((string)$toko['wa2']), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer">
      <span class="contact-item__icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
      </span>
      <span class="contact-item__body">
        <span class="contact-item__label">WhatsApp 2</span>
        <span class="contact-item__value"><?php echo htmlspecialchars(goodlife_format_phone_display((string)$toko['wa2']), ENT_QUOTES, 'UTF-8'); ?></span>
      </span>
    </a>
    <a class="contact-item" href="https://instagram.com/<?php echo $toko['ig']; ?>" target="_blank" rel="noopener noreferrer">
      <span class="contact-item__icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="20" x="2" y="2" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" x2="17.51" y1="6.5" y2="6.5"/></svg>
      </span>
      <span class="contact-item__body">
        <span class="contact-item__label">Instagram</span>
        <span class="contact-item__value">@<?php echo $toko['ig']; ?></span>
      </span>
    </a>
  </div>
</section>

<!-- LOKASI -->
<section class="location-section" aria-labelledby="locationTitle">
  <div class="location-section__head">
    <div>
      <span class="location-section__eyebrow">Mampir Langsung</span>
      <h2 id="locationTitle">Lokasi Good Life</h2>
    </div>
    <a class="location-link" href="https://www.google.com/maps/search/?api=1&amp;query=<?php echo rawurlencode($toko['alamat']); ?>" target="_blank" rel="noopener noreferrer">Buka di Google Maps &rarr;</a>
  </div>
  <div class="location-map">
    <iframe
      src="https://www.google.com/maps?q=-4.0077714%2C119.632276&z=17&output=embed"
      title="Peta lokasi Good Life Parepare"
      loading="lazy"
      referrerpolicy="no-referrer-when-downgrade"
      allowfullscreen>
    </iframe>
  </div>
</section>

<!-- FORM PESAN -->
<section class="support-form-section">
  <h2>Kirim pesan langsung</h2>
  <p>Ceritakan kendalanya, tim Good Life akan tindak lanjuti lewat kontak yang kamu kasih.</p>

  <form class="support-form" id="supportForm">
    <div class="support-form__two">
      <div class="support-form__row">
        <label for="sfNama">Nama</label>
        <input type="text" id="sfNama" name="nama" placeholder="Nama kamu" required>
      </div>
      <div class="support-form__row">
        <label for="sfKontak">Nomor WA / Email</label>
        <input type="text" id="sfKontak" name="kontak" placeholder="08xx atau email" required>
      </div>
    </div>

    <div class="support-form__row">
      <label for="sfKategori">Kategori</label>
      <select id="sfKategori" name="kategori" required>
        <option value="" disabled selected>Pilih kategori</option>
        <option value="Pesanan bermasalah">Pesanan bermasalah</option>
        <option value="Pembayaran">Pembayaran</option>
        <option value="Saran">Saran</option>
        <option value="Lainnya">Lainnya</option>
      </select>
    </div>

    <div class="support-form__row">
      <label for="sfPesan">Pesan</label>
      <textarea id="sfPesan" name="pesan" rows="4" placeholder="Jelaskan kendalamu di sini..." required></textarea>
    </div>

    <button type="submit" class="btn btn--solid">Kirim pesan</button>
    <p class="support-form__msg" id="supportFormMsg"></p>
  </form>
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

  // Submit form support
  var form = document.getElementById('supportForm');
  var msg = document.getElementById('supportFormMsg');

  if (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();

      var payload = {
        nama: document.getElementById('sfNama').value.trim(),
        kontak: document.getElementById('sfKontak').value.trim(),
        kategori: document.getElementById('sfKategori').value,
        pesan: document.getElementById('sfPesan').value.trim()
      };
      var submitButton = form.querySelector('[type="submit"]');
      submitButton.disabled = true;

      msg.className = 'support-form__msg';
      msg.textContent = 'Mengirim...';

      fetch('api/submit_support.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      })
        .then(function (res) {
          return res.json().then(function (data) {
            if (!res.ok || !data.ok) throw new Error(data.error || 'Gagal mengirim pesan.');
            return data;
          });
        })
        .then(function (data) {
          msg.className = 'support-form__msg is-ok';
          msg.textContent = 'Terkirim! Tim kami akan hubungi kamu lewat kontak yang kamu kasih.';
          form.reset();
        })
        .catch(function (error) {
          msg.className = 'support-form__msg is-error';
          msg.textContent = error.message || 'Terjadi kesalahan jaringan, coba lagi.';
        })
        .finally(function () {
          submitButton.disabled = false;
        });
    });
  }
});
</script>
</body>
</html>
