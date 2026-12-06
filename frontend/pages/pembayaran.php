<?php
// pembayaran.php — Alur checkout pelanggan: Kontak, Pengiriman & Ongkir, Pembayaran QRIS Dinamis / Tunai
require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';
goodlife_start_session();

$draft = $_SESSION['checkout_draft'] ?? null;
if (goodlife_get_active_order_from_cookie() !== null ||
    !is_array($draft) || !isset($draft['items'], $draft['token'], $draft['expires_at']) ||
    $draft['expires_at'] < time() || empty($draft['items'])) {
    header('Location: pesan.php');
    exit;
}

$draftJson = json_encode($draft['items'], JSON_UNESCAPED_UNICODE);
$storeConfig = goodlife_db_store();
$storeLatitude = -4.0077714;
$storeLongitude = 119.632276;
$cashAccepted = !empty($storeConfig['menerima_tunai']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Checkout &amp; Pembayaran — Good Life Parepare</title>
<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<link href="assets/site-motion.css?v=<?php echo @filemtime(dirname(__DIR__, 2) . '/assets/site-motion.css') ?: time(); ?>" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:var(--font-body);background:var(--surface-alt);color:var(--grey-700);line-height:1.55;min-height:100vh}

header{
  background:var(--green-900);
  color:var(--white);
  padding:0.95rem 1.4rem;
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:1rem;
  position:sticky;
  top:0;
  z-index:20;
  box-shadow:0 6px 20px rgba(14,34,21,0.16);
}
header a{
  display:inline-flex;
  align-items:center;
  gap:0.4rem;
  color:var(--white);
  text-decoration:none;
  font-size:0.88rem;
  font-weight:700;
  padding:0.4rem 0.8rem;
  border-radius:var(--radius);
  background:rgba(255,255,255,0.12);
  transition:background-color 0.2s ease, transform 0.2s var(--ease-out);
}
header a:hover{
  background:rgba(255,255,255,0.2);
  transform:translateX(-2px);
}
.header-brand{
  font-weight:700;
  font-size:0.92rem;
  color:var(--green-200);
  letter-spacing:0.03em;
}

main{max-width:700px; margin:2rem auto; padding:0 1.15rem 3.5rem;}
.card{
  background:var(--white);
  border:1px solid var(--border-subtle);
  border-radius:var(--radius-lg);
  padding:clamp(1.4rem, 4vw, 2.2rem);
  box-shadow:var(--shadow);
  margin-bottom:1.25rem;
}
h1,h2{font-family:var(--font-display); color:var(--green-900); line-height:1.2; letter-spacing:-0.015em;}
h1{font-size:clamp(1.5rem, 3.2vw, 1.85rem); margin-bottom:0.45rem;}
h2{font-size:clamp(1.22rem, 2.8vw, 1.45rem); margin-bottom:1rem;}
.intro{color:var(--grey-700); font-size:0.93rem; margin-bottom:1.45rem;}

.summary-row{
  display:flex;
  justify-content:space-between;
  align-items:center;
  padding:0.65rem 0;
  border-bottom:1px solid var(--surface-alt);
  font-size:0.93rem;
}
.summary-row--total{
  font-weight:700;
  font-size:1.1rem;
  color:var(--green-900);
  border-bottom:none;
  padding-top:1rem;
  margin-top:0.25rem;
}
.summary-row--total strong{font-family:var(--font-display); font-size:1.25rem;}

.field{margin-bottom:1.1rem;}
.field label{display:block; font-weight:700; font-size:0.84rem; color:var(--green-900); margin-bottom:0.4rem;}
.field input,.field select,.field textarea{
  width:100%;
  padding:0.78rem 0.9rem;
  border:1.5px solid var(--border-subtle);
  border-radius:var(--radius);
  background:var(--surface-alt);
  color:var(--ink);
  font-family:inherit;
  font-size:0.93rem;
  transition:border-color 0.2s ease, background-color 0.2s ease;
}
.field input:focus,.field select:focus,.field textarea:focus{
  outline:2px solid var(--green-500);
  outline-offset:2px;
  background:var(--white);
  border-color:var(--green-500);
  box-shadow:0 0 0 3px rgba(62,122,79,0.16);
}
.field small{display:block; color:var(--grey-500); font-size:0.78rem; margin-top:0.3rem;}

.outlet-toggle{
  display:flex; align-items:flex-start; gap:0.65rem;
  padding:0.85rem 1rem;
  margin-bottom:0.85rem;
  border:1.5px solid var(--border-subtle);
  border-radius:var(--radius);
  background:var(--surface-alt);
  cursor:pointer;
  transition:border-color 0.2s ease, background-color 0.2s ease;
}
.outlet-toggle:has(input:checked){
  border-color:var(--green-700);
  background:var(--green-100);
}
.outlet-toggle input{
  width:18px; height:18px; margin-top:2px; accent-color:var(--green-700); flex-shrink:0;
}
.outlet-toggle strong{display:block; font-size:0.9rem; color:var(--green-900); margin-bottom:0.15rem;}
.outlet-toggle small{display:block; font-size:0.8rem; color:var(--grey-700); line-height:1.4;}

.pickup-time-collapse{
  overflow:hidden;
  max-height:140px;
  opacity:1;
  transform:translateY(0);
  transition:max-height 0.34s var(--ease-out), opacity 0.26s ease, transform 0.3s var(--ease-out), margin 0.3s var(--ease-out);
}
.pickup-time-collapse.is-hidden{
  max-height:0;
  opacity:0;
  transform:translateY(-8px);
  margin-bottom:0;
  pointer-events:none;
}

.qris-mandatory-note{
  margin-top:0.65rem;
  padding:0.72rem 0.9rem;
  border-radius:var(--radius);
  background:#EEF5F0;
  border:1px solid var(--green-200);
  color:var(--green-900);
  font-size:0.83rem;
  font-weight:700;
  line-height:1.45;
}
.captcha-row{display:flex; align-items:center; gap:0.55rem; margin-bottom:0.45rem;}
.captcha-img{border:1.5px solid var(--border-subtle); border-radius:var(--radius); height:48px; width:160px; object-fit:contain; background:var(--surface-alt);}
.captcha-refresh{background:var(--surface-alt); border:1.5px solid var(--border-subtle); border-radius:var(--radius); padding:0.58rem 0.85rem; cursor:pointer; font-size:1.1rem; color:var(--green-900);}
.captcha-refresh:hover{background:#E5EBE7;}
#step1Captcha{letter-spacing:0.2em; font-weight:700; text-transform:uppercase;}
#step1Captcha::placeholder{letter-spacing:normal; font-weight:400; text-transform:none;}

.choice{
  position:relative;
  display:block;
  width:100%;
  text-align:left;
  background:var(--white);
  border:1.5px solid var(--border-subtle);
  padding:0.95rem 2.75rem 0.95rem 1.05rem;
  border-radius:var(--radius);
  margin-bottom:0.65rem;
  cursor:pointer;
  transition:border-color 0.2s var(--ease-out), background-color 0.2s ease;
}
.choice::after{
  content:"";
  position:absolute;
  right:1rem;
  top:50%;
  transform:translateY(-50%);
  width:18px;
  height:18px;
  border-radius:50%;
  border:2px solid var(--grey-300);
  background:var(--white);
  transition:border-color 0.2s ease, background-color 0.2s ease, box-shadow 0.2s ease;
}
.choice:hover:not([aria-disabled="true"]){
  border-color:var(--green-500);
  background:var(--surface-alt);
}
.choice.is-selected{
  border-color:var(--green-700);
  background:var(--green-100);
  box-shadow:0 0 0 1px var(--green-700);
}
.choice.is-selected::after{
  border-color:var(--green-900);
  background:var(--green-900);
  box-shadow:inset 0 0 0 3.5px var(--white);
}
.choice[aria-disabled="true"]{opacity:0.55; cursor:not-allowed;}
.choice strong{display:block; color:var(--green-900); font-size:0.95rem; margin-bottom:0.2rem;}
.choice small{display:block; color:var(--grey-700); font-size:0.82rem; line-height:1.45;}

.actions{display:flex; gap:0.75rem; margin-top:1.6rem;}
.actions .btn{flex:1;}

.step{display:none;}
.step.is-active{
  display:block;
  animation:glStepSlide 0.28s var(--ease-out);
}

.map-wrap{margin-bottom:1.1rem;}
.map-actions{display:flex; justify-content:space-between; align-items:center; gap:0.65rem; flex-wrap:wrap; margin-bottom:0.55rem;}
.map-help{color:var(--grey-700); font-size:0.84rem;}
.map-actions .btn{padding:0.48rem 0.95rem; font-size:0.82rem;}
.map{
  height:270px;
  border-radius:var(--radius);
  border:1.5px solid var(--border-subtle);
  overflow:hidden;
  z-index:1;
}
.distance-info{
  display:flex;
  justify-content:space-between;
  align-items:center;
  margin-top:0.55rem;
  padding:0.6rem 0.85rem;
  background:var(--surface-alt);
  border:1px solid var(--border-subtle);
  border-radius:var(--radius);
  font-size:0.84rem;
}
.distance-info strong{color:var(--green-900);}

.error{
  background:#FFF2F0;
  border:1px solid rgba(185,56,46,0.28);
  color:var(--red-500);
  padding:0.68rem 0.9rem;
  border-radius:var(--radius);
  font-size:0.84rem;
  font-weight:700;
  margin-top:0.75rem;
}

.status-tracker{
  position:relative;
  display:flex;
  gap:0.4rem;
  margin-bottom:1.75rem;
}
.status-tracker::before{
  content:"";
  position:absolute;
  top:9px;
  left:12%;
  right:12%;
  height:2px;
  background:var(--grey-300);
  z-index:0;
}
.status-step{
  position:relative;
  z-index:1;
  flex:1;
  text-align:center;
  font-size:0.76rem;
  color:var(--grey-500);
}
.status-step__dot{
  width:18px;
  height:18px;
  border-radius:50%;
  background:var(--grey-300);
  border:3px solid var(--white);
  margin:0 auto 0.35rem;
}
.status-step.is-active{color:var(--green-900); font-weight:700;}
.status-step.is-active .status-step__dot{
  background:var(--green-500);
  animation:glPulseDot 2s ease-in-out infinite;
}

.confirm{text-align:center; padding:1.25rem 0 1.5rem;}
.confirm h2{font-size:1.4rem; margin-bottom:0.5rem;}
.confirm__id{
  font-family:monospace;
  font-size:1.15rem;
  font-weight:700;
  color:var(--green-900);
  background:var(--green-100);
  border:1px solid var(--green-200);
  display:inline-block;
  padding:0.4rem 0.95rem;
  border-radius:var(--radius);
  margin:0.5rem 0;
  letter-spacing:0.04em;
}
.hint{color:var(--grey-700); font-size:0.84rem; margin:0.9rem 0; line-height:1.55;}

.payment-box{
  border:1.5px solid var(--green-200);
  border-radius:var(--radius);
  padding:1.4rem;
  background:var(--surface-alt);
  margin-bottom:1.3rem;
  text-align:center;
}
.payment-box.is-paid{
  border-color:var(--green-500);
  background:var(--green-100);
}
.payment-box__amount{
  font-family:var(--font-display);
  font-size:1.75rem;
  color:var(--green-900);
  font-weight:700;
  margin:0.45rem 0 0.25rem;
}
.payment-box__unique{
  font-size:0.82rem;
  font-weight:700;
  color:var(--green-700);
  margin:0 0 0.55rem;
}
.payment-box__timer{
  display:table;
  font-size:0.84rem;
  font-weight:700;
  color:var(--green-900);
  background:var(--white);
  border:1px solid var(--border-subtle);
  padding:0.35rem 0.85rem;
  border-radius:var(--radius);
  margin:0 auto 0.9rem;
}
.qris-frame{
  display:flex;
  align-items:center;
  justify-content:center;
  width:fit-content;
  background:var(--white);
  padding:1rem;
  border:1.5px solid var(--border-subtle);
  border-radius:var(--radius);
  margin:0.6rem auto 0.85rem;
  min-width:248px;
  min-height:248px;
}
.qris-frame canvas,
.qris-frame img{
  display:block;
  width:220px;
  height:220px;
}
.qris-actions{
  display:flex;
  justify-content:center;
  gap:0.6rem;
  flex-wrap:wrap;
  margin:0.75rem 0;
}
.payment-box__status{font-size:0.88rem; color:var(--grey-700); margin-top:0.65rem;}

/* Modal konfirmasi aturan pembayaran sebelum Step 4 */
.pay-confirm-backdrop{
  position:fixed;
  inset:0;
  z-index:120;
  background:rgba(14,34,21,0.56);
  backdrop-filter:blur(4px);
  -webkit-backdrop-filter:blur(4px);
  display:grid;
  place-items:center;
  padding:1.2rem;
}
.pay-confirm-backdrop[hidden]{display:none;}
.pay-confirm-dialog{
  width:min(460px, 100%);
  background:var(--white);
  border:1px solid var(--border-subtle);
  border-radius:var(--radius-lg);
  box-shadow:0 24px 60px rgba(14,34,21,0.28);
  padding:1.55rem 1.5rem 1.4rem;
  animation:payConfirmIn 0.22s var(--ease-out);
}
@keyframes payConfirmIn{
  from{opacity:0; transform:translateY(10px) scale(0.98);}
  to{opacity:1; transform:translateY(0) scale(1);}
}
.pay-confirm-badge{
  display:block;
  padding:0;
  border:0;
  background:transparent;
  color:var(--green-600);
  font-size:0.78rem;
  font-weight:700;
  letter-spacing:0.06em;
  text-transform:uppercase;
  margin-bottom:0.35rem;
}
.pay-confirm-dialog h2{
  font-family:var(--font-display);
  font-size:1.45rem;
  line-height:1.25;
  color:var(--green-900);
  margin:0 0 0.9rem;
}
.pay-confirm-rules{
  margin:0 0 1.3rem;
  padding:0.95rem 1.05rem 0.95rem 2.05rem;
  background:var(--surface-alt);
  border-left:3.5px solid var(--green-600);
  border-radius:var(--radius);
  display:grid;
  gap:0.55rem;
  font-size:0.9rem;
  color:var(--ink);
  line-height:1.55;
}
.pay-confirm-rules li{margin:0;}
.pay-confirm-actions{
  display:flex;
  gap:0.65rem;
  justify-content:flex-end;
  flex-wrap:wrap;
}
.pay-confirm-actions .btn{flex:1 1 auto;}
</style>
</head>
<body>
<header>
  <a href="pesan.php">&larr; Kembali ke menu</a>
  <span class="header-brand">Good Life Parepare</span>
</header>
<main>
  <section class="card">
    <div class="step is-active" data-step="1">
      <h1>Informasi kontak</h1>
      <p class="intro">Kami mengirimkan nomor pesanan dan perkembangan pesanan ke WhatsApp kamu.</p>
      <div class="field">
        <label for="customerName">Nama lengkap</label>
        <input type="text" id="customerName" placeholder="Nama" maxlength="100" autocomplete="name" required>
      </div>
      <div class="field">
        <label for="customerGender">Jenis kelamin</label>
        <select id="customerGender" name="jenis_kelamin" aria-label="Jenis kelamin pemesan">
          <option value="">Opsional</option>
          <option value="Laki-laki">Laki-laki</option>
          <option value="Perempuan">Perempuan</option>
        </select>
      </div>
      <div class="field">
        <label for="whatsapp">Nomor WhatsApp</label>
        <input type="tel" id="whatsapp" placeholder="08xxxxxxxxxx" inputmode="tel" autocomplete="tel" required>
        <small>Gunakan nomor aktif WhatsApp untuk konfirmasi pesanan.</small>
      </div>
      <div class="field">
        <label for="customerAddress">Alamat pemesan</label>
        <textarea id="customerAddress" rows="2" minlength="8" maxlength="500" placeholder="Contoh: Jl. Bau Massepe No. 12, Parepare" required></textarea>
        <small>Minimal 8 karakter agar alamat pemesan jelas.</small>
      </div>
      <?php if (GOODLIFE_CAPTCHA_ENABLED && empty($draft['captcha_verified'])): ?>
      <div class="field" id="step1CaptchaField">
        <label for="step1Captcha">Verifikasi keamanan</label>
        <div class="captcha-row">
          <img id="step1CaptchaImg" class="captcha-img" src="api/captcha.php" alt="Kode keamanan">
          <button type="button" id="step1CaptchaRefresh" class="captcha-refresh" title="Ganti kode">↻</button>
        </div>
        <input type="text" id="step1Captcha" maxlength="5" autocomplete="off" placeholder="Ketik 5 karakter di atas" required>
      </div>
      <?php endif; ?>
      <p class="error" id="step1Error" hidden></p>
      <div class="actions">
        <button type="button" class="btn btn--solid btn--block" id="continue1" disabled>Lanjut</button>
      </div>
    </div>

    <div class="step" data-step="2">
      <h2>Pilih cara pengiriman</h2>
      <button type="button" class="choice" data-delivery="ambil">
        <strong>Ambil di toko</strong>
        <small>Kamu jemput sendiri pesanan ke Good Life Parepare.</small>
      </button>
      <button type="button" class="choice" data-delivery="antar">
        <strong>Diantarkan ke lokasi</strong>
        <small>Tandai lokasi pada peta. Ongkir dihitung otomatis dari jarak rute.</small>
      </button>
      <div id="pickupOptionsWrap" hidden>
        <label class="outlet-toggle">
          <input type="checkbox" id="buyAtOutlet">
          <span>
            <strong>Apakah pembelian dilakukan langsung di outlet?</strong>
            <small>Centang jika kamu sedang berada di gerai Good Life saat memesan.</small>
          </span>
        </label>
        <div class="field pickup-time-collapse" id="pickupTimeField">
          <label for="pickupTime">Perkiraan waktu pengambilan</label>
          <input type="time" id="pickupTime">
        </div>
      </div>
      <div id="deliveryDetails" hidden>
        <div class="map-wrap">
          <div class="map-actions">
            <p class="map-help">Ketuk peta untuk menandai lokasi tujuan.</p>
            <button class="btn btn--ghost" type="button" id="locateMe">Gunakan lokasi saya</button>
          </div>
          <div class="map" id="deliveryMap" aria-label="Peta untuk memilih lokasi pengantaran"></div>
          <div class="distance-info">
            <span id="distanceText">Pilih lokasi pengantaran pada peta</span>
            <strong id="shippingFee">Ongkir &mdash;</strong>
          </div>
        </div>
        <div class="field field--address">
          <label for="locationDetail">Detail lokasi atau patokan tambahan (opsional)</label>
          <input type="text" id="locationDetail" maxlength="500" placeholder="Warna pagar, nomor rumah, atau patokan untuk kurir">
        </div>
        <div>
          <label style="display:block;margin-bottom:.5rem;font-weight:700;color:var(--green-900)">Pembayaran ongkir</label>
          <button type="button" class="choice is-selected" data-shipping-pay="qris"><strong>QRIS Dinamis</strong></button>
          <button type="button" class="choice" data-shipping-pay="tunai" style="margin-top:.5rem"><strong>Tunai ke kurir</strong></button>
        </div>
      </div>
      <p class="error" id="step2Error" hidden></p>
      <div class="actions">
        <button type="button" class="btn btn--ghost" id="back2">Kembali</button>
        <button type="button" class="btn btn--solid btn--block" id="continue2" disabled>Lanjut</button>
      </div>
    </div>

    <div class="step" data-step="3">
      <h2>Metode pembayaran</h2>
      <button type="button" class="choice is-selected" data-payment="qris">
        <strong>QRIS Dinamis</strong>
        <small>Scan kode QRIS dari e-wallet (DANA, OVO, GoPay, ShopeePay) atau m-banking — nominal terisi otomatis.</small>
      </button>
      <?php if ($cashAccepted): ?>
        <button type="button" class="choice" data-payment="tunai" id="cashMethodBtn" style="margin-top:.5rem">
          <strong>Tunai</strong>
          <small>Bayar cash saat pesanan diambil di toko atau diantar kurir.</small>
        </button>
      <?php else: ?>
        <div class="choice" aria-disabled="true" style="margin-top:.5rem">
          <strong>Tunai tidak tersedia</strong>
          <small>Toko saat ini hanya melayani pembayaran via QRIS Dinamis.</small>
        </div>
      <?php endif; ?>
      <p class="qris-mandatory-note" id="qrisMandatoryNote" hidden>Pembelian mulai dari Rp200.000 ke atas diwajibkan menggunakan pembayaran QRIS.</p>
      <div id="finalSummary" style="margin-top:1.2rem"></div>
      <p class="error" id="step3Error" hidden></p>
      <div class="actions">
        <button type="button" class="btn btn--ghost" id="back3">Kembali</button>
        <button type="button" class="btn btn--solid btn--block" id="placeOrder" disabled>Buat pesanan</button>
      </div>
    </div>

    <div class="step" data-step="4">
      <div class="status-tracker" id="confirmationTracker"></div>

      <!-- Kotak Pembayaran QRIS -->
      <div id="qrisPayment" class="payment-box" hidden>
        <h2>Pembayaran QRIS</h2>
        <p class="payment-box__amount" id="qrisAmount"></p>
        <p class="payment-box__unique" id="qrisUniqueNote" hidden></p>
        <div class="qris-frame" id="qrisCanvasWrap"></div>
        <div class="payment-box__timer" id="qrisTimer">Batas waktu: 15:00</div>
        <div class="qris-actions">
          <button type="button" class="btn btn--ghost" id="qrisDownloadBtn">Simpan QRIS</button>
        </div>
        <p class="payment-box__status" id="qrisStatus">Menunggu verifikasi pembayaran...</p>
      </div>

      <!-- Kotak Pembayaran Tunai -->
      <div id="cashPayment" class="payment-box" hidden>
        <h2 id="cashPaymentTitle">Pembayaran Tunai</h2>
        <p class="intro" id="cashPaymentIntro" style="margin-bottom:.6rem;font-size:.9rem">Siapkan uang pas saat pesanan diterima.</p>
        <p class="payment-box__amount" id="cashAmount"></p>
        <p class="hint" id="cashPaymentHint">Silakan bayar tunai kepada kasir toko saat mengambil atau kepada kurir saat pesanan diantarkan.</p>
      </div>

      <div class="confirm">
        <h2>Pesanan berhasil dibuat!</h2>
        <p class="confirm__id" id="orderId"></p>
        <p class="hint">Simpan ID pesanan ini untuk mengecek status pesanan di halaman Pesan.</p>
      </div>
      <a class="btn btn--solid btn--block" href="pesan.php">Selesai</a>
    </div>
  </section>
</main>

<!-- MODAL KONFIRMASI ATURAN PEMBAYARAN SEBELUM FINAL STEP -->
<div class="pay-confirm-backdrop" id="paymentConfirmModal" hidden>
  <section class="pay-confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="paymentConfirmTitle" aria-describedby="paymentConfirmRules">
    <span class="pay-confirm-badge" id="paymentConfirmBadge">Perhatian</span>
    <h2 id="paymentConfirmTitle">Konfirmasi Sebelum Melanjutkan</h2>
    <ul class="pay-confirm-rules" id="paymentConfirmRules"></ul>
    <div class="pay-confirm-actions">
      <button type="button" class="btn btn--ghost" id="paymentConfirmCancel">Periksa lagi</button>
      <button type="button" class="btn btn--solid" id="paymentConfirmProceed">Saya Paham, Lanjutkan</button>
    </div>
  </section>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var items = <?php echo $draftJson; ?>;
  var draftToken = <?php echo json_encode($draft['token']); ?>;
  var store = [<?php echo json_encode($storeLatitude); ?>, <?php echo json_encode($storeLongitude); ?>];
  var parepareBounds = <?php echo json_encode(goodlife_parepare_bounds()); ?>;
  var subtotal = <?php echo (int)$draft['subtotal']; ?>;
  var state = { name: '', gender: '', whatsapp: '', customerAddress: '', delivery: null, buyAtOutlet: false, pickupTime: '', location: null, locationDetail: '', shippingMethod: 'qris', paymentMethod: 'qris', distance: null, fee: 0 };
  var map = null;
  var marker = null;
  var routeLine = null;
  var paymentInterval = null;
  var countdownInterval = null;

  var rupiah = function (val) { return 'Rp' + Math.round(val).toLocaleString('id-ID'); };
  var steps = document.querySelectorAll('.step');

  function normalizeWhatsApp(val) {
    var digits = val.replace(/\D/g, '');
    if (digits.indexOf('0') === 0) return '62' + digits.slice(1);
    if (digits.indexOf('8') === 0) return '62' + digits;
    return digits;
  }
  function validWhatsApp(val) { return /^628[0-9]{7,11}$/.test(val); }

  function goToStep(num) {
    steps.forEach(function (s) { s.classList.toggle('is-active', Number(s.dataset.step) === num); });
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  function showError(id, msg) {
    var el = document.getElementById(id);
    el.textContent = msg;
    el.hidden = !msg;
  }

  function calculateFee(distance) {
    if (distance <= 2) return 8000;
    var uncapped = distance <= 5 ? 8000 + (distance - 2) * (7000 / 3) : 15000;
    return Math.min(15000, Math.max(8000, Math.round(uncapped / 1000) * 1000));
  }

  function haversineKm(p1, p2) {
    var rad = function (d) { return d * Math.PI / 180; };
    var dLat = rad(p2[0] - p1[0]);
    var dLon = rad(p2[1] - p1[1]);
    var a = Math.sin(dLat / 2) ** 2 + Math.cos(rad(p1[0])) * Math.cos(rad(p2[0])) * Math.sin(dLon / 2) ** 2;
    return 6371 * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
  }

  function isWithinParepare(lat, lng) {
    return lat >= parepareBounds.min_lat && lat <= parepareBounds.max_lat &&
      lng >= parepareBounds.min_lng && lng <= parepareBounds.max_lng;
  }

  function updateLocation(lat, lng) {
    state.location = [lat, lng];
    state.locationValid = isWithinParepare(lat, lng);
    if (!marker) {
      marker = L.marker(state.location, { draggable: true }).addTo(map);
      marker.on('dragend', function (e) {
        var p = e.target.getLatLng();
        updateLocation(p.lat, p.lng);
      });
    } else {
      marker.setLatLng(state.location);
    }
    if (routeLine) routeLine.setLatLngs([store, state.location]);
    else routeLine = L.polyline([store, state.location], { color: '#3E7A4F', dashArray: '7 7' }).addTo(map);

    var straight = haversineKm(store, state.location);
    state.distance = straight * 1.3;
    state.fee = calculateFee(state.distance);
    document.getElementById('distanceText').textContent = 'Estimasi rute ' + state.distance.toFixed(2) + ' km';
    if (!state.locationValid) {
      document.getElementById('shippingFee').textContent = 'Di luar area Parepare';
      showError('step2Error', 'Lokasi berada di luar jangkauan pesan-antar Good Life Parepare.');
    } else {
      document.getElementById('shippingFee').textContent = 'Ongkir ' + rupiah(state.fee);
      showError('step2Error', '');
    }
    validateStep2();
  }

  function initMap() {
    if (map) return;
    map = L.map('deliveryMap', { minZoom: 11 }).setView(store, 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; OpenStreetMap'
    }).addTo(map);
    L.rectangle(
      [[parepareBounds.min_lat, parepareBounds.min_lng], [parepareBounds.max_lat, parepareBounds.max_lng]],
      { color: '#234A2E', weight: 1.5, dashArray: '6 6', fillOpacity: 0.03, interactive: false }
    ).addTo(map);
    L.marker(store, { title: 'Good Life Parepare' }).addTo(map).bindPopup('Good Life Parepare');
    map.on('click', function (e) { updateLocation(e.latlng.lat, e.latlng.lng); });
  }

  function validateStep2() {
    var valid = false;
    if (state.delivery === 'ambil') {
      valid = state.buyAtOutlet || Boolean(state.pickupTime);
    } else if (state.delivery === 'antar') {
      valid = Boolean(state.location && state.locationValid && state.shippingMethod);
    }
    document.getElementById('continue2').disabled = !valid;
    return valid;
  }

  function formatCountdown(seconds) {
    var s = Math.max(0, Math.floor(seconds));
    var m = Math.floor(s / 60);
    var rem = s % 60;
    return String(m).padStart(2, '0') + ':' + String(rem).padStart(2, '0');
  }

  function startQrisPayment(order) {
    var box = document.getElementById('qrisPayment');
    var status = document.getElementById('qrisStatus');
    var amount = document.getElementById('qrisAmount');
    var uniqueNote = document.getElementById('qrisUniqueNote');
    var timerEl = document.getElementById('qrisTimer');
    var wrap = document.getElementById('qrisCanvasWrap');
    var dlBtn = document.getElementById('qrisDownloadBtn');

    box.hidden = false;
    amount.textContent = rupiah(order.qris_amount || order.total);
    if (uniqueNote) {
      var kodeUnik = Number(order.kode_unik || 0);
      if (kodeUnik > 0) {
        uniqueNote.textContent = 'Termasuk kode unik +Rp' + kodeUnik;
        uniqueNote.hidden = false;
      } else {
        uniqueNote.hidden = true;
      }
    }
    wrap.innerHTML = '';

    if (order.qris_payload && typeof QRCode !== 'undefined') {
      new QRCode(wrap, {
        text: order.qris_payload,
        width: 220,
        height: 220,
        colorDark: '#000000',
        colorLight: '#FFFFFF',
        correctLevel: QRCode.CorrectLevel.M
      });
    } else {
      wrap.textContent = 'QRIS tidak dapat dimuat. Hubungi admin toko.';
    }

    dlBtn.onclick = function () {
      var canvas = wrap.querySelector('canvas');
      var img = wrap.querySelector('img');
      var dataUrl = canvas ? canvas.toDataURL('image/png') : (img ? img.src : '');
      if (!dataUrl) return;
      var link = document.createElement('a');
      link.download = 'QRIS-' + order.id + '.png';
      link.href = dataUrl;
      link.click();
    };

    var remaining = Number(order.qris_expires_in || 900);
    timerEl.textContent = 'Batas waktu: ' + formatCountdown(remaining);
    if (countdownInterval) clearInterval(countdownInterval);
    countdownInterval = window.setInterval(function () {
      remaining = Math.max(0, remaining - 1);
      timerEl.textContent = remaining > 0 ? ('Batas waktu: ' + formatCountdown(remaining)) : 'Waktu pembayaran habis';
      if (remaining <= 0) {
        clearInterval(countdownInterval);
      }
    }, 1000);

    var poll = function () {
      fetch('api/qris_status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ order_id: order.id })
      })
        .then(function (res) { return res.json(); })
        .then(function (data) {
          if (!data.ok) return;
          if (typeof data.sisa_detik === 'number') {
            remaining = data.sisa_detik;
          }
          if (data.status_pembayaran === 'Lunas') {
            clearInterval(paymentInterval);
            if (countdownInterval) clearInterval(countdownInterval);
            box.classList.add('is-paid');
            timerEl.textContent = 'Pembayaran Lunas';
            status.innerHTML = '&#10004; <strong>Pembayaran QRIS berhasil diterima!</strong> Pesananmu siap diproses.';
            dlBtn.style.display = 'none';
          } else if (data.kedaluarsa) {
            clearInterval(paymentInterval);
            status.textContent = 'Batas waktu QRIS telah berakhir. Silakan buat pesanan baru atau hubungi toko.';
          }
        }).catch(function () {});
    };
    poll();
    paymentInterval = window.setInterval(poll, 4000);
  }

  function updatePaymentRules() {
    var orderTotal = subtotal + (state.delivery === 'antar' ? state.fee : 0);
    var forceQris = orderTotal >= 200000;
    var cashBtn = document.getElementById('cashMethodBtn');
    var qrisBtn = document.querySelector('[data-payment="qris"]');
    var mandatoryNote = document.getElementById('qrisMandatoryNote');

    if (mandatoryNote) {
      mandatoryNote.hidden = !forceQris;
    }
    if (cashBtn) {
      cashBtn.disabled = forceQris;
      cashBtn.setAttribute('aria-disabled', forceQris ? 'true' : 'false');
    }
    if (forceQris) {
      state.paymentMethod = 'qris';
      document.querySelectorAll('[data-payment]').forEach(function (c) {
        c.classList.toggle('is-selected', c === qrisBtn);
      });
    }
  }

  function renderFinalSummary() {
    var final = document.getElementById('finalSummary');
    final.innerHTML = '';
    var orderTotal = subtotal + (state.delivery === 'antar' ? state.fee : 0);
    var deliveryLabel = state.delivery === 'antar'
      ? rupiah(state.fee)
      : (state.buyAtOutlet ? 'Beli di outlet' : 'Ambil di toko');
    [
      ['Subtotal', rupiah(subtotal)],
      ['Pengiriman', deliveryLabel],
      ['Total pembayaran', rupiah(orderTotal)]
    ].forEach(function (entry, idx) {
      var row = document.createElement('div');
      row.className = 'summary-row' + (idx === 2 ? ' summary-row--total' : '');
      var label = document.createElement('span');
      label.textContent = entry[0];
      var val = document.createElement('strong');
      val.textContent = entry[1];
      row.appendChild(label);
      row.appendChild(val);
      final.appendChild(row);
    });
    updatePaymentRules();
  }

  // Step 1 Event Listeners
  var whatsappInput = document.getElementById('whatsapp');
  var nameInput = document.getElementById('customerName');
  var genderSelect = document.getElementById('customerGender');
  var customerAddressInput = document.getElementById('customerAddress');
  var step1CaptchaField = document.getElementById('step1CaptchaField');
  var step1CaptchaImg = document.getElementById('step1CaptchaImg');
  var step1CaptchaRefresh = document.getElementById('step1CaptchaRefresh');
  var step1CaptchaInput = document.getElementById('step1Captcha');
  var step1CaptchaVerified = <?php echo (!GOODLIFE_CAPTCHA_ENABLED || !empty($draft['captcha_verified'])) ? 'true' : 'false'; ?>;

  function refreshStep1Captcha() {
    if (step1CaptchaImg) step1CaptchaImg.src = 'api/captcha.php?t=' + Date.now();
    if (step1CaptchaInput) step1CaptchaInput.value = '';
  }
  if (step1CaptchaRefresh) {
    step1CaptchaRefresh.addEventListener('click', function () {
      refreshStep1Captcha();
      checkStep1();
      if (step1CaptchaInput) step1CaptchaInput.focus();
    });
  }

  function checkStep1() {
    var captchaOk = step1CaptchaVerified || (step1CaptchaInput && step1CaptchaInput.value.trim().length === 5);
    var addressValid = customerAddressInput.value.trim().length >= 8;
    document.getElementById('continue1').disabled =
      !nameInput.value.trim() ||
      !validWhatsApp(normalizeWhatsApp(whatsappInput.value)) ||
      !addressValid ||
      !captchaOk;
  }
  nameInput.addEventListener('input', checkStep1);
  whatsappInput.addEventListener('input', checkStep1);
  customerAddressInput.addEventListener('input', checkStep1);
  if (step1CaptchaInput) step1CaptchaInput.addEventListener('input', checkStep1);
  if (genderSelect) {
    genderSelect.addEventListener('change', function () {
      state.gender = genderSelect.value;
      checkStep1();
    });
  }

  document.getElementById('continue1').addEventListener('click', function () {
    state.name = nameInput.value.trim();
    state.gender = genderSelect ? genderSelect.value : '';
    state.whatsapp = normalizeWhatsApp(whatsappInput.value);
    state.customerAddress = customerAddressInput.value.trim();
    if (!state.name || !validWhatsApp(state.whatsapp)) {
      showError('step1Error', 'Lengkapi nama pemesan dan nomor WhatsApp yang valid.');
      return;
    }
    if (state.customerAddress.length < 8) {
      showError('step1Error', 'Alamat pemesan minimal 8 karakter.');
      return;
    }
    if (step1CaptchaVerified) {
      showError('step1Error', '');
      goToStep(2);
      return;
    }
    var captchaVal = step1CaptchaInput ? step1CaptchaInput.value.trim() : '';
    if (captchaVal.length !== 5) {
      showError('step1Error', 'Masukkan 5 karakter kode keamanan terlebih dahulu.');
      return;
    }
    var btn = document.getElementById('continue1');
    btn.disabled = true;
    btn.textContent = 'Memverifikasi...';
    showError('step1Error', '');
    fetch('api/verify_captcha.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ checkout_token: draftToken, captcha: captchaVal })
    })
      .then(function (res) {
        return res.json().then(function (data) {
          if (!res.ok || !data.ok) throw new Error(data.error || 'Kode keamanan tidak sesuai.');
          return data;
        });
      })
      .then(function () {
        step1CaptchaVerified = true;
        if (step1CaptchaField) step1CaptchaField.hidden = true;
        btn.textContent = 'Lanjut';
        btn.disabled = false;
        goToStep(2);
      })
      .catch(function (err) {
        showError('step1Error', err.message || 'Kode keamanan tidak sesuai.');
        refreshStep1Captcha();
        btn.textContent = 'Lanjut';
        checkStep1();
        if (step1CaptchaInput) step1CaptchaInput.focus();
      });
  });

  // Step 2 Event Listeners
  var buyAtOutletCheckbox = document.getElementById('buyAtOutlet');
  var pickupTimeField = document.getElementById('pickupTimeField');
  var pickupTimeInput = document.getElementById('pickupTime');
  var pickupOptionsWrap = document.getElementById('pickupOptionsWrap');

  buyAtOutletCheckbox.addEventListener('change', function () {
    state.buyAtOutlet = buyAtOutletCheckbox.checked;
    pickupTimeField.classList.toggle('is-hidden', state.buyAtOutlet);
    if (state.buyAtOutlet) {
      state.pickupTime = '';
      pickupTimeInput.value = '';
    }
    validateStep2();
  });

  document.querySelectorAll('[data-delivery]').forEach(function (button) {
    button.addEventListener('click', function () {
      document.querySelectorAll('[data-delivery]').forEach(function (c) { c.classList.toggle('is-selected', c === button); });
      state.delivery = button.dataset.delivery;
      var details = document.getElementById('deliveryDetails');
      details.hidden = state.delivery !== 'antar';
      pickupOptionsWrap.hidden = state.delivery !== 'ambil';
      if (state.delivery !== 'ambil') {
        state.pickupTime = '';
        state.buyAtOutlet = false;
        buyAtOutletCheckbox.checked = false;
        pickupTimeField.classList.remove('is-hidden');
        pickupTimeInput.value = '';
      }
      if (state.delivery === 'antar') {
        initMap();
        setTimeout(function () { map.invalidateSize(); }, 200);
        if (state.location && !state.locationValid) {
          showError('step2Error', 'Lokasi berada di luar jangkauan pesan-antar Good Life Parepare.');
        }
      } else {
        showError('step2Error', '');
      }
      validateStep2();
    });
  });

  pickupTimeInput.addEventListener('change', function (e) {
    state.pickupTime = e.target.value;
    validateStep2();
  });

  document.getElementById('locateMe').addEventListener('click', function () {
    if (!navigator.geolocation) {
      showError('step2Error', 'Browser tidak mendukung deteksi lokasi otomatis. Silakan tandai lokasi secara manual di peta.');
      return;
    }
    showError('step2Error', '');
    navigator.geolocation.getCurrentPosition(function (pos) {
      updateLocation(pos.coords.latitude, pos.coords.longitude);
      map.setView([pos.coords.latitude, pos.coords.longitude], 15);
    }, function () {
      showError('step2Error', 'Gagal mendeteksi lokasi otomatis. Silakan geser atau klik titik lokasi secara manual di peta.');
    });
  });

  document.querySelectorAll('[data-shipping-pay]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelectorAll('[data-shipping-pay]').forEach(function (c) { c.classList.toggle('is-selected', c === btn); });
      state.shippingMethod = btn.dataset.shippingPay;
      validateStep2();
    });
  });

  document.getElementById('back2').addEventListener('click', function () { goToStep(1); });
  document.getElementById('continue2').addEventListener('click', function () {
    if (!validateStep2()) {
      showError('step2Error', 'Lengkapi pilihan pengiriman dan lokasi.');
      return;
    }
    showError('step2Error', '');
    state.locationDetail = document.getElementById('locationDetail').value.trim();
    renderFinalSummary();
    document.getElementById('placeOrder').disabled = false;
    goToStep(3);
  });

  // Step 3 Event Listeners
  document.querySelectorAll('[data-payment]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (btn.disabled || btn.getAttribute('aria-disabled') === 'true') return;
      document.querySelectorAll('[data-payment]').forEach(function (c) { c.classList.toggle('is-selected', c === btn); });
      state.paymentMethod = btn.dataset.payment;
    });
  });

  document.getElementById('back3').addEventListener('click', function () { goToStep(2); });

  var paymentConfirmModal = document.getElementById('paymentConfirmModal');
  var paymentConfirmBadge = document.getElementById('paymentConfirmBadge');
  var paymentConfirmTitle = document.getElementById('paymentConfirmTitle');
  var paymentConfirmRules = document.getElementById('paymentConfirmRules');
  var paymentConfirmCancel = document.getElementById('paymentConfirmCancel');
  var paymentConfirmProceed = document.getElementById('paymentConfirmProceed');

  function closePaymentConfirmModal() {
    if (paymentConfirmModal) {
      paymentConfirmModal.hidden = true;
    }
  }

  function appendRuleItem(parts) {
    var li = document.createElement('li');
    parts.forEach(function (part) {
      if (typeof part === 'string') {
        li.appendChild(document.createTextNode(part));
      } else if (part && part.strong) {
        var b = document.createElement('strong');
        b.textContent = part.strong;
        li.appendChild(b);
      }
    });
    paymentConfirmRules.appendChild(li);
  }

  function openPaymentConfirmModal() {
    var isDelivery = state.delivery === 'antar';
    var fee = isDelivery ? state.fee : 0;
    var orderTotal = subtotal + fee;
    var isFoodQris = state.paymentMethod === 'qris';
    var isShipQris = isDelivery && state.shippingMethod === 'qris';
    var isShipCash = isDelivery && state.shippingMethod === 'tunai';

    paymentConfirmRules.innerHTML = '';

    if (isFoodQris && isShipCash && fee > 0) {
      paymentConfirmBadge.textContent = 'QRIS Makanan + Ongkir Tunai';
      paymentConfirmTitle.textContent = 'Perhatian sebelum lanjut ke QRIS';
      appendRuleItem(['Makanan ', { strong: 'tidak akan diproses dapur' }, ' sebelum pembayaran QRIS makanan (', { strong: rupiah(subtotal) }, ' + kode unik) dikonfirmasi lunas oleh kasir.']);
      appendRuleItem(['Ongkos kirim sebesar ', { strong: rupiah(fee) }, ' dibayar ', { strong: 'tunai langsung ke kurir' }, ' saat pesanan tiba (total keseluruhan ', { strong: rupiah(orderTotal) }, ').']);
    } else if (isFoodQris) {
      paymentConfirmBadge.textContent = 'Pembayaran QRIS';
      paymentConfirmTitle.textContent = 'Perhatian sebelum lanjut ke QRIS';
      appendRuleItem(['Makanan ', { strong: 'tidak akan diproses dapur' }, ' sebelum pembayaran QRIS (', { strong: rupiah(orderTotal) }, ' + kode unik) dikonfirmasi lunas oleh kasir.']);
      appendRuleItem(['Setelah melakukan transfer, tunggu kasir memverifikasi pembayaran sesuai nominal kode unik hingga status berubah menjadi lunas.']);
    } else if (!isFoodQris && isShipQris && fee > 0) {
      paymentConfirmBadge.textContent = 'Ongkir QRIS + Makanan Tunai';
      paymentConfirmTitle.textContent = 'Perhatian pembayaran ongkir QRIS';
      appendRuleItem(['Karena ongkos kirim menggunakan QRIS, makanan ', { strong: 'tidak akan diproses maupun diantarkan' }, ' sebelum pembayaran QRIS ongkir (', { strong: rupiah(fee) }, ' + kode unik) dikonfirmasi lunas oleh kasir.']);
      appendRuleItem(['Pembayaran makanan sebesar ', { strong: rupiah(subtotal) }, ' dibayar ', { strong: 'tunai ke kurir' }, ' saat pesanan tiba (total keseluruhan ', { strong: rupiah(orderTotal) }, ').']);
    } else {
      paymentConfirmBadge.textContent = 'Pembayaran Tunai';
      paymentConfirmTitle.textContent = 'Konfirmasi pesanan tunai';
      appendRuleItem(['Pesanan akan langsung masuk antrean dapur setelah dibuat dan ', { strong: 'tidak dapat dibatalkan sepihak' }, ' setelah mulai diproses.']);
      appendRuleItem(['Siapkan uang pas sebesar ', { strong: rupiah(orderTotal) }, isDelivery ? ' untuk dibayar tunai ke kurir saat pesanan tiba.' : ' untuk dibayar tunai ke kasir saat pengambilan di toko.']);
      appendRuleItem(['Pastikan nomor WhatsApp kamu aktif agar mudah dihubungi jika diperlukan.']);
    }

    paymentConfirmModal.hidden = false;
    if (paymentConfirmProceed) {
      paymentConfirmProceed.focus();
    }
  }

  function submitOrderNow() {
    var button = document.getElementById('placeOrder');
    button.disabled = true;
    button.textContent = 'Memproses...';
    if (paymentConfirmProceed) {
      paymentConfirmProceed.disabled = true;
    }
    closePaymentConfirmModal();
    showError('step3Error', '');

    fetch('api/submit_order.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        checkout_token: draftToken,
        nama: state.name,
        jenis_kelamin: state.gender || null,
        whatsapp: state.whatsapp,
        pengiriman: state.delivery,
        beli_di_outlet: state.delivery === 'ambil' && state.buyAtOutlet,
        waktu_pengambilan: (state.delivery === 'ambil' && !state.buyAtOutlet) ? state.pickupTime : null,
        alamat: state.customerAddress,
        patokan_lokasi: state.delivery === 'antar' ? state.locationDetail : '',
        latitude: state.location ? state.location[0] : null,
        longitude: state.location ? state.location[1] : null,
        bayar_ongkir: state.delivery === 'antar' ? state.shippingMethod : null,
        metode_bayar: state.paymentMethod
      })
    })
      .then(function (res) {
        return res.json().then(function (data) {
          if (!res.ok || !data.ok) throw new Error(data.error || 'Gagal membuat pesanan.');
          return data;
        });
      })
      .then(function (data) {
        document.getElementById('orderId').textContent = data.order.id;
        if (data.order.qris_payload) {
          startQrisPayment(data.order);
        }
        var cashBox = document.getElementById('cashPayment');
        var cashTitle = document.getElementById('cashPaymentTitle');
        var cashIntro = document.getElementById('cashPaymentIntro');
        var cashHint = document.getElementById('cashPaymentHint');
        if (data.order.metode_bayar === 'tunai') {
          cashBox.hidden = false;
          var cashDue = (data.order.pengiriman === 'antar' && data.order.bayar_ongkir === 'qris')
            ? data.order.subtotal
            : data.order.total;
          if (cashTitle) cashTitle.textContent = 'Pembayaran Tunai';
          if (cashIntro) cashIntro.textContent = 'Siapkan uang pas saat pesanan diterima.';
          document.getElementById('cashAmount').textContent = rupiah(cashDue);
          if (cashHint) cashHint.textContent = 'Silakan bayar tunai kepada kasir toko saat mengambil atau kepada kurir saat pesanan diantarkan.';
        } else if (data.order.metode_bayar === 'qris' && data.order.pengiriman === 'antar' && data.order.bayar_ongkir === 'tunai' && Number(data.order.ongkir || 0) > 0) {
          cashBox.hidden = false;
          if (cashTitle) cashTitle.textContent = 'Ongkir Tunai ke Kurir';
          if (cashIntro) cashIntro.textContent = 'Nominal di bawah dibayar tunai langsung ke kurir saat pesanan tiba (makanan dibayar lewat QRIS di atas).';
          document.getElementById('cashAmount').textContent = rupiah(data.order.ongkir);
          if (cashHint) cashHint.textContent = 'Total pesanan keseluruhan ' + rupiah(data.order.total) + ' (Makanan QRIS ' + rupiah(data.order.subtotal) + ' + Ongkir Tunai ' + rupiah(data.order.ongkir) + ').';
        }

        var statuses = data.order.pengiriman === 'antar'
          ? ['Diterima', 'Diproses', 'Diantarkan', 'Selesai']
          : ['Diterima', 'Diproses', 'Siap Diambil', 'Selesai'];
        var tracker = document.getElementById('confirmationTracker');
        tracker.innerHTML = '';
        statuses.forEach(function (status, idx) {
          var step = document.createElement('div');
          step.className = 'status-step' + (idx === 0 ? ' is-active' : '');
          var dot = document.createElement('div');
          dot.className = 'status-step__dot';
          step.appendChild(dot);
          step.appendChild(document.createTextNode(status));
          tracker.appendChild(step);
        });
        goToStep(4);
      })
      .catch(function (err) {
        showError('step3Error', err.message || 'Terjadi kesalahan jaringan, coba lagi.');
        button.disabled = false;
        button.textContent = 'Buat pesanan';
        if (paymentConfirmProceed) {
          paymentConfirmProceed.disabled = false;
        }
      });
  }

  document.getElementById('placeOrder').addEventListener('click', function () {
    showError('step3Error', '');
    openPaymentConfirmModal();
  });

  if (paymentConfirmCancel) {
    paymentConfirmCancel.addEventListener('click', closePaymentConfirmModal);
  }
  if (paymentConfirmProceed) {
    paymentConfirmProceed.addEventListener('click', submitOrderNow);
  }
  if (paymentConfirmModal) {
    paymentConfirmModal.addEventListener('click', function (e) {
      if (e.target === paymentConfirmModal) closePaymentConfirmModal();
    });
  }
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && paymentConfirmModal && !paymentConfirmModal.hidden) {
      closePaymentConfirmModal();
    }
  });
});
</script>
</body>
</html>
