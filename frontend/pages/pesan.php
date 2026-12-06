<?php
// pesan.php — Halaman pemesanan customer (semua digabung: HTML, CSS, JS, PHP)
require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';

$storeDefaults = ['wa' => '6285173087797'];
$storeConfig = goodlife_db_store();
$toko = is_array($storeConfig) ? array_merge($storeDefaults, $storeConfig) : $storeDefaults;
$storeIsOpen = !array_key_exists('is_open', $toko) || $toko['is_open'] === true;
$storeActivity = is_string($toko['activity'] ?? null) ? $toko['activity'] : 'Tutup sementara';
$activeDeviceOrder = goodlife_get_active_order_from_cookie();
$menu = goodlife_db_products();
$menu = array_map(function ($item) {
    $item['tersedia'] = !array_key_exists('tersedia', $item) || (bool)$item['tersedia'];
    return $item;
}, $menu);

// Sapaan header berdasarkan jam saat ini (WITA — Asia/Makassar)
$jam = (int)(new DateTimeImmutable('now', new DateTimeZone('Asia/Makassar')))->format('G');
if ($jam >= 4 && $jam < 11)       { $sapaan = 'Selamat pagi'; $sub = 'Sarapan enak nggak harus ribet, biar Good Life yang urus.'; }
elseif ($jam >= 11 && $jam < 15)  { $sapaan = 'Selamat siang'; $sub = 'Waktunya istirahat makan siang. Mau kebab atau burger dulu?'; }
elseif ($jam >= 15 && $jam < 18)  { $sapaan = 'Selamat sore';  $sub = 'Sore-sore gini paling pas ngemil kebab hangat.'; }
else                              { $sapaan = 'Selamat malam'; $sub = 'Lapar malam-malam? Yuk pesan kebab atau burger hangat.'; }
if (!$storeIsOpen) {
    $sub = 'Saat ini toko sedang tutup sementara (' . $storeActivity . '). Kamu tetap bisa melihat katalog menu.';
}

$categoryConfig = goodlife_db_categories();
$categoryRecords = is_array($categoryConfig) ? array_values(array_filter($categoryConfig, function ($category) {
    return is_array($category) && isset($category['id'], $category['nama']) &&
        in_array($category['kelompok'] ?? '', ['makanan', 'minuman'], true);
})) : [];
$kategoriLabel = [];
$categoryGroupById = [];
foreach ($categoryRecords as $category) {
    $kategoriLabel[$category['id']] = $category['nama'];
    $categoryGroupById[$category['id']] = $category['kelompok'];
}
$kategoriLabel['extra_topping_makanan'] = 'Extra Topping (Makanan)';
$kategoriLabel['extra_topping_minuman'] = 'Extra Topping (Minuman)';

  $kategoriGambar = [
    'kebab' => 'https://images.unsplash.com/photo-1529006557810-274b9b2fc783?auto=format&fit=crop&w=640&q=80',
    'kebab_pisang' => 'https://images.unsplash.com/photo-1606313564200-e75d5e30476c?auto=format&fit=crop&w=640&q=80',
    'piscok' => 'https://images.unsplash.com/photo-1606313564200-e75d5e30476c?auto=format&fit=crop&w=640&q=80',
    'burger' => 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?auto=format&fit=crop&w=640&q=80',
    'cemilan_series' => 'https://images.unsplash.com/photo-1573080496219-bb080dd4f877?auto=format&fit=crop&w=640&q=80',
    'aneka_nasi' => 'https://images.unsplash.com/photo-1512058564366-18510be2db19?auto=format&fit=crop&w=640&q=80',
    'extra_topping_makanan' => 'https://images.unsplash.com/photo-1486297678162-eb2a19b0a32d?auto=format&fit=crop&w=640&q=80',
    'basic_milk' => 'https://images.unsplash.com/photo-1572490122747-3968b75cc699?auto=format&fit=crop&w=640&q=80',
    'basic_coffee' => 'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?auto=format&fit=crop&w=640&q=80',
    'tea_series' => 'https://images.unsplash.com/photo-1556679343-c7306c1976bc?auto=format&fit=crop&w=640&q=80',
    'signature_series' => 'https://images.unsplash.com/photo-1544145945-f90425340c7e?auto=format&fit=crop&w=640&q=80',
    'extra_topping_minuman' => 'https://images.unsplash.com/photo-1572490122747-3968b75cc699?auto=format&fit=crop&w=640&q=80',
  ];

$kelompokMenu = [
  'makanan' => [
    'judul' => 'Aneka Makanan',
    'kategori' => [],
  ],
  'minuman' => [
    'judul' => 'Aneka Minuman',
    'kategori' => [],
  ],
];
foreach ($categoryRecords as $category) {
  $kelompokMenu[$category['kelompok']]['kategori'][] = $category['id'];
}

$opsiTopping = [
  'makanan' => array_values(array_filter($menu, function ($item) {
    return ($item['kategori'] ?? '') === 'extra_topping_makanan' && $item['tersedia'];
  })),
  'minuman' => array_values(array_filter($menu, function ($item) {
    return ($item['kategori'] ?? '') === 'extra_topping_minuman' && $item['tersedia'];
  })),
];

// Susun daftar kategori datar: seluruh kategori makanan terlebih dahulu, dilanjutkan kategori minuman
$orderedCategories = [];
foreach (['makanan', 'minuman'] as $groupKey) {
  foreach ($kelompokMenu[$groupKey]['kategori'] as $katId) {
    $itemsInCat = array_values(array_filter($menu, function ($item) use ($katId) {
      return ($item['kategori'] ?? '') === $katId;
    }));
    if (empty($itemsInCat)) {
      continue;
    }
    $orderedCategories[] = [
      'id' => $katId,
      'nama' => $kategoriLabel[$katId] ?? $katId,
      'kelompok' => $groupKey,
      'items' => $itemsInCat,
    ];
  }
}

// Hitung / ambil pemeringkatan menu unggulan metode SAW (FR-003) untuk ditampilkan di posisi paling atas (A1)
$sawData = ['recommendations' => [], 'scores_by_id' => [], 'source' => 'baseline'];
try {
  $sawData = goodlife_saw_get_recommendations(false, 3);
} catch (Throwable $sawError) {
  error_log('SAW recommendation calculation failed: ' . $sawError->getMessage());
}
$sawRecommendations = $sawData['recommendations'] ?? [];
$sawScoresById = $sawData['scores_by_id'] ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pesan — Good Life Parepare</title>
<link rel="icon" href="/favicon.ico" sizes="any">
<link href="assets/site-motion.css?v=<?php echo @filemtime(dirname(__DIR__, 2) . '/assets/site-motion.css') ?: time(); ?>" rel="stylesheet">

<style>
*{box-sizing:border-box;}
html{scrollbar-gutter:stable;}
html.is-modal-open{overflow:hidden; overscroll-behavior:none;}
body{margin:0; padding-bottom:108px;}
a{color:inherit; text-decoration:none;}
h1,h2,h3{font-family:var(--font-display); margin:0; letter-spacing:-0.015em;}
button{font-family:var(--font-body);}

/* Greeting header — Solid Good Life Green */
.greet{
  position:relative;
  background:var(--green-900);
  color:var(--white);
  padding:2.6rem 1.5rem 2.4rem;
}
.greet__inner{
  position:relative;
  max-width:1180px;
  margin:0 auto;
  display:flex;
  align-items:flex-end;
  justify-content:space-between;
  gap:1.5rem;
  flex-wrap:wrap;
}
.greet__eyebrow{
  font-size:0.74rem;
  font-weight:700;
  text-transform:uppercase;
  letter-spacing:0.1em;
  color:var(--green-200);
  margin:0 0 0.45rem;
}
.greet__title{
  font-size:clamp(1.65rem, 3.2vw, 2.3rem);
  font-weight:700;
  margin-bottom:0.4rem;
  line-height:1.15;
}
.greet__sub{
  color:rgba(244,246,244,0.84);
  font-size:0.96rem;
  line-height:1.55;
  max-width:52ch;
  margin:0;
}
.greet__cek{flex-shrink:0;}

.store-closed-notice{
  max-width:1180px;
  margin:1.25rem auto 0;
  padding:1rem 1.35rem;
  border:1px solid rgba(185,56,46,0.28);
  border-radius:var(--radius);
  background:#FFF5F4;
  color:#842921;
  line-height:1.55;
}
.store-closed-notice strong{display:block; margin-bottom:0.15rem;}
body.is-store-closed .menu-card,
body.has-active-order .menu-card{opacity:.62; cursor:not-allowed;}
.active-order-notice{
  max-width:1180px;
  margin:1.25rem auto 0;
  padding:1rem 1.35rem;
  border:1px solid var(--green-200);
  border-radius:var(--radius);
  background:var(--green-100);
  color:var(--green-900);
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:1rem;
  flex-wrap:wrap;
  line-height:1.5;
}
.active-order-notice strong{display:block; margin-bottom:0.15rem;}

/* Sticky Category Jump Bar (Horizontal Scrollable + Scroll-Spy) */
.menu-jump-wrap{
  position:sticky;
  top:65px;
  z-index:45;
  background:rgba(255,255,255,0.96);
  backdrop-filter:blur(10px);
  -webkit-backdrop-filter:blur(10px);
  border-bottom:1px solid var(--border-subtle);
  padding:0 1.5rem;
}
.menu-jump{
  position:relative;
  max-width:1180px;
  margin:0 auto;
  display:flex;
  align-items:center;
  gap:1.65rem;
  overflow-x:auto;
  scrollbar-width:none;
  -webkit-overflow-scrolling:touch;
  padding:0;
}
.menu-jump::-webkit-scrollbar{display:none;}
.menu-jump button{
  position:relative;
  flex:0 0 auto;
  min-height:48px;
  padding:0.75rem 0.1rem;
  border:0;
  border-radius:0;
  background:transparent;
  color:var(--grey-700);
  text-align:center;
  font-weight:400;
  font-size:0.92rem;
  white-space:nowrap;
  cursor:pointer;
  transition:color 0.22s var(--ease-out);
}
.menu-jump button:hover{
  color:var(--green-900);
}
.menu-jump button.is-active{
  background:transparent;
  color:var(--green-900);
  font-weight:700;
}
.menu-jump__indicator{
  position:absolute;
  left:0;
  bottom:0;
  height:2.5px;
  width:0;
  background:var(--green-900);
  border-radius:2px 2px 0 0;
  pointer-events:none;
  opacity:0;
  transition:transform 0.3s var(--ease-out), width 0.3s var(--ease-out), opacity 0.2s ease;
  will-change:transform, width;
}

/* Catalog wrapper & category sections */
.menu-catalog{
  max-width:1180px;
  margin:0 auto;
  padding:0.5rem 1.5rem 2.5rem;
}
.menu-category{
  padding-top:1.85rem;
  scroll-margin-top:138px;
}
.menu-category--saw{
  padding-top:1.75rem;
}
.menu-category--saw .menu-grid{
  grid-template-columns:repeat(3, minmax(0, 1fr));
}
.menu-category--saw .menu-grid.menu-grid--dual{
  grid-template-columns:1.55fr 1fr;
}
.menu-category--saw .menu-grid.menu-grid--dual .menu-card__media{
  aspect-ratio:auto;
  height:210px;
}
.menu-category--saw .menu-grid.menu-grid--dual .menu-card__image{
  width:100%;
  height:100%;
  object-fit:cover;
}
.menu-category__head{
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:0.75rem;
  margin-bottom:0.95rem;
  flex-wrap:wrap;
}
.menu-category__title-group{
  display:flex;
  flex-direction:column;
  gap:0.2rem;
}
.menu-category__title{
  position:relative;
  font-family:var(--font-body);
  font-size:1.08rem;
  font-weight:700;
  color:var(--green-900);
  padding-left:0.8rem;
  margin:0;
}
.menu-category__title-rough{
  display:inline-block;
  position:relative;
}
.menu-category__title::before{
  content:"";
  position:absolute;
  left:0;
  top:50%;
  transform:translateY(-50%);
  width:3.5px;
  height:1.1em;
  background:var(--green-500);
}
.menu-category__sub{
  font-size:0.82rem;
  color:var(--grey-700);
  padding-left:0.8rem;
  margin:0;
}
.menu-category__count{
  font-size:0.76rem;
  font-weight:700;
  color:var(--grey-700);
  background:var(--surface-alt);
  border:1px solid var(--border-subtle);
  padding:0.2rem 0.6rem;
  border-radius:var(--radius-sm);
}
.menu-grid{
  display:grid;
  grid-template-columns:repeat(auto-fill, minmax(220px, 1fr));
  gap:1.1rem;
  padding:0 0 0.75rem;
}
.menu-category:last-child .menu-grid{padding-bottom:1.5rem;}

/* Menu Card — Sharp Clean Geometry */
.menu-card{
  position:relative;
  min-width:0;
  background:var(--white);
  border:1px solid var(--border-subtle);
  border-radius:var(--radius);
  overflow:hidden;
  cursor:pointer;
  display:flex;
  flex-direction:column;
  box-shadow:var(--shadow-xs);
  transition:transform 0.25s var(--ease-out), border-color 0.2s ease, box-shadow 0.25s var(--ease-out);
}
.menu-card:hover{
  transform:translateY(-3px);
  border-color:var(--green-500);
  box-shadow:var(--shadow);
}
.menu-card.is-unavailable{opacity:0.58; cursor:not-allowed;}
.menu-card.is-unavailable:hover{transform:none; border-color:var(--border-subtle); box-shadow:var(--shadow-xs);}
.menu-card.is-selected{
  border:2px solid var(--green-700);
  box-shadow:0 0 0 2px rgba(35,74,46,0.14), var(--shadow-sm);
}
.menu-card__media{
  position:relative;
  overflow:hidden;
  background:var(--surface-alt);
  aspect-ratio:16 / 10;
}
.menu-card__image{
  display:block;
  width:100%;
  height:100%;
  object-fit:cover;
  transition:transform 0.5s var(--ease-out);
}
.menu-card:hover:not(.is-unavailable) .menu-card__image{
  transform:scale(1.05);
}
.menu-card__badges{
  position:absolute;
  top:0.55rem;
  left:0.55rem;
  display:flex;
  gap:0.35rem;
  flex-wrap:wrap;
  z-index:2;
}
.menu-card__badge{
  font-size:0.68rem;
  letter-spacing:0.04em;
  text-transform:uppercase;
  padding:0.22rem 0.55rem;
  border-radius:var(--radius-sm);
  background:var(--green-900);
  color:var(--white);
  font-weight:700;
  box-shadow:0 2px 6px rgba(0,0,0,0.18);
}
.menu-card__badge--soldout{
  background:rgba(21,28,23,0.88);
  color:var(--white);
}
.menu-card__badge--bestseller{
  background:#16321F;
  color:#FFFFFF;
}
.menu-card__badge--pedas{
  background:#9E2A2B;
  color:#FFFFFF;
}
.menu-card__badge--manis{
  background:#8A5A00;
  color:#FFFFFF;
}
.menu-card__badge--dual{
  background:#16321F;
  color:#FFFFFF;
}
.menu-card__body{
  padding:0.9rem 0.95rem 0.95rem;
  display:flex;
  flex-direction:column;
  gap:0.5rem;
  flex:1;
}
.menu-card__name{
  font-weight:700;
  font-size:0.94rem;
  line-height:1.35;
  color:var(--ink);
}
.menu-card__footer{
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:0.5rem;
  margin-top:auto;
  padding-top:0.35rem;
}
.menu-card__price{
  font-family:var(--font-display);
  font-weight:700;
  font-size:0.98rem;
  color:var(--green-900);
}
.menu-card__add{
  flex-shrink:0;
  width:28px;
  height:28px;
  border-radius:var(--radius-sm);
  background:var(--green-100);
  color:var(--green-900);
  display:inline-flex;
  align-items:center;
  justify-content:center;
  font-size:1.1rem;
  font-weight:700;
  line-height:1;
  transition:background-color 0.2s var(--ease-out), color 0.2s var(--ease-out);
}
.menu-card:hover:not(.is-unavailable) .menu-card__add,
.menu-card.is-selected .menu-card__add{
  background:var(--green-900);
  color:var(--white);
}

@media (max-width:600px){
  .greet{padding:2rem 1rem 1.85rem;}
  .menu-jump-wrap{top:58px; padding:0 1rem;}
  .menu-jump{gap:1.25rem;}
  .menu-catalog{padding:0.25rem 1rem 2rem;}
  .menu-category{padding-top:1.45rem; scroll-margin-top:124px;}
  .menu-grid{grid-template-columns:repeat(2, minmax(0, 1fr)); gap:0.7rem;}
  .menu-category--saw .menu-grid{grid-template-columns:repeat(2, minmax(0, 1fr)); gap:0.7rem;}
  .menu-category--saw .menu-grid.menu-grid--dual{grid-template-columns:repeat(2, minmax(0, 1fr)); gap:0.7rem;}
  .menu-category--saw .menu-grid.menu-grid--dual .menu-card__media{height:145px;}
  .menu-category--saw .menu-card__body{padding:0.55rem 0.6rem 0.65rem;}
  .menu-category--saw .menu-card__name{font-size:0.8rem;}
  .menu-category--saw .menu-card__price{font-size:0.82rem;}
  .menu-category--saw .menu-card__badge{font-size:0.58rem; padding:0.16rem 0.38rem;}
  .menu-card__body{padding:0.75rem 0.8rem 0.85rem;}
  .menu-card__name{font-size:0.88rem;}
  .menu-card__price{font-size:0.9rem;}
  .menu-card__add{width:26px; height:26px; font-size:0.98rem;}
}

/* Overlay umum */
.overlay-bg{
  position:fixed;
  inset:0;
  background:rgba(14,34,21,0.52);
  backdrop-filter:blur(4px);
  -webkit-backdrop-filter:blur(4px);
  z-index:90;
  display:none;
}
.overlay-bg.is-open{
  display:block;
  animation:glFadeIn 0.2s var(--ease-out);
}

/* Item modal */
.item-modal{
  position:fixed;
  left:50%;
  top:50%;
  transform:translate(-50%,-50%);
  width:min(450px, 92vw);
  max-height:88vh;
  overflow-y:auto;
  overscroll-behavior:contain;
  -webkit-overflow-scrolling:touch;
  background:var(--white);
  border-radius:var(--radius-lg);
  z-index:100;
  display:none;
  box-shadow:var(--shadow-lg);
}
.item-modal.is-open{
  display:block;
  animation:glModalPop 0.26s var(--ease-out);
}
.item-modal__img{
  display:block;
  width:100%;
  height:205px;
  object-fit:cover;
  background:var(--surface-alt);
}
.item-modal__body{
  padding:1.4rem 1.5rem 1.6rem;
  display:flex;
  flex-direction:column;
  gap:1rem;
}
.item-modal__name{font-size:1.25rem; font-weight:700; color:var(--green-900);}
.item-modal__desc{
  font-size:0.85rem;
  color:var(--grey-700);
  line-height:1.5;
  margin:-0.35rem 0 0;
}
.item-modal__row{display:flex; align-items:center; justify-content:space-between; gap:1rem;}
.qty-stepper{
  display:inline-flex;
  align-items:center;
  gap:0.7rem;
  background:var(--surface-alt);
  border:1px solid var(--border-subtle);
  border-radius:var(--radius);
  padding:0.28rem 0.4rem;
}
.qty-stepper button{
  width:30px;
  height:30px;
  border-radius:var(--radius-sm);
  border:none;
  background:var(--white);
  color:var(--green-900);
  font-size:1.05rem;
  font-weight:700;
  cursor:pointer;
  display:flex;
  align-items:center;
  justify-content:center;
  box-shadow:var(--shadow-xs);
  transition:background-color 0.18s ease, color 0.18s ease;
}
.qty-stepper button:hover{background:var(--green-900); color:var(--white);}
.qty-stepper span{min-width:1.5rem; text-align:center; font-weight:700;}
.item-modal__subtotal{
  font-family:var(--font-display);
  font-weight:700;
  color:var(--green-900);
  font-size:1.12rem;
}
.item-toppings{display:flex; flex-direction:column; gap:0.55rem;}
.item-toppings[hidden]{display:none;}
.item-toppings__title{font-size:0.85rem; font-weight:700; color:var(--green-900);}
#imToppingOptions{display:flex; flex-direction:column; gap:0.45rem;}
.item-toppings__option{
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:0.75rem;
  padding:0.68rem 0.85rem;
  border:1.5px solid var(--border-subtle);
  border-radius:var(--radius);
  background:var(--white);
  cursor:pointer;
  transition:border-color 0.2s ease, background-color 0.2s ease;
}
.item-toppings__option:hover{border-color:var(--green-500);}
.item-toppings__option:has(input:checked){
  border-color:var(--green-700);
  background:var(--green-100);
}
.item-toppings__option span{display:flex; align-items:center; gap:0.6rem; font-size:0.9rem;}
.item-toppings__option input{accent-color:var(--green-700); width:17px; height:17px;}
.item-toppings__price{font-size:0.84rem; font-weight:700; color:var(--green-700); white-space:nowrap;}
.item-modal__row label{font-size:0.84rem; font-weight:700; color:var(--green-900); display:block; margin-bottom:0.4rem;}
.item-modal textarea{
  width:100%;
  border:1.5px solid var(--border-subtle);
  border-radius:var(--radius);
  padding:0.7rem 0.85rem;
  font-family:var(--font-body);
  font-size:0.9rem;
  background:var(--surface-alt);
  resize:vertical;
  transition:border-color 0.2s ease, background-color 0.2s ease;
}
.item-modal textarea:focus{
  outline:2px solid var(--green-500);
  outline-offset:2px;
  background:var(--white);
  border-color:var(--green-500);
  box-shadow:0 0 0 3px rgba(62,122,79,0.16);
}
.item-modal__close{
  position:absolute;
  top:0.8rem;
  right:0.8rem;
  background:rgba(255,255,255,0.94);
  border:1px solid var(--border-strong);
  color:var(--green-900);
  width:32px;
  height:32px;
  border-radius:var(--radius);
  cursor:pointer;
  font-size:1.15rem;
  display:inline-flex;
  align-items:center;
  justify-content:center;
  z-index:2;
  transition:background-color 0.2s ease, color 0.2s ease;
}
.item-modal__close:hover{
  background:var(--green-900);
  color:var(--white);
}

/* Floating Cart Dock — Clean Rectangular Bar */
.cart-bar{
  position:fixed;
  left:50%;
  bottom:1rem;
  transform:translateX(-50%);
  width:min(640px, calc(100vw - 1.5rem));
  z-index:70;
  background:var(--green-900);
  color:var(--white);
  padding:0.78rem 0.9rem 0.78rem 1.25rem;
  border-radius:var(--radius-lg);
  border:1px solid rgba(255,255,255,0.14);
  display:none;
  align-items:center;
  justify-content:space-between;
  gap:1rem;
  box-shadow:0 16px 38px rgba(14,34,21,0.34);
  cursor:pointer;
}
.cart-bar.is-visible{
  display:flex;
  animation:glCartDockIn 0.28s var(--ease-out);
}
.cart-bar__info{display:flex; flex-direction:column; gap:0.1rem;}
.cart-bar__count{font-size:0.74rem; color:var(--green-200); font-weight:700; letter-spacing:0.05em; text-transform:uppercase;}
.cart-bar__total{font-weight:700; font-size:1.12rem; font-family:var(--font-display); line-height:1.15; display:inline-block; transform-origin:left center;}
.cart-bar__total.is-bumping{animation:glCartBump 0.3s var(--ease-out);}
.cart-bar .btn{position:relative; z-index:2; padding:0.68rem 1.25rem;}
@media (max-width:760px){
  body{padding-bottom:calc(168px + env(safe-area-inset-bottom, 0px));}
  .cart-bar{bottom:calc(74px + env(safe-area-inset-bottom, 0px));}
}

/* Cart drawer */
.cart-drawer{
  position:fixed;
  right:0;
  top:0;
  bottom:0;
  width:min(430px, 100vw);
  background:var(--surface-alt);
  z-index:100;
  transform:translateX(100%);
  transition:transform 0.32s var(--ease-out);
  display:flex;
  flex-direction:column;
  box-shadow:-14px 0 40px rgba(14,34,21,0.2);
}
.cart-drawer.is-open{transform:translateX(0);}
.cart-drawer__head{
  padding:1.25rem 1.5rem;
  background:var(--white);
  border-bottom:1px solid var(--border-subtle);
  display:flex;
  align-items:center;
  justify-content:space-between;
}
.cart-drawer__head h3{color:var(--green-900); font-size:1.22rem; font-weight:700;}
.cart-drawer__body{flex:1; overflow-y:auto; padding:1rem 1.25rem;}
.cart-drawer__foot{
  padding:1.2rem 1.5rem 1.5rem;
  background:var(--white);
  border-top:1px solid var(--border-subtle);
}
.cart-drawer__empty{color:var(--grey-500); text-align:center; padding:3.5rem 1rem; font-size:0.92rem;}

.cart-line{
  display:flex;
  gap:0.9rem;
  padding:0.9rem;
  margin-bottom:0.75rem;
  background:var(--white);
  border:1px solid var(--border-subtle);
  border-radius:var(--radius);
}
.cart-line__thumb{width:56px; height:56px; border-radius:var(--radius-sm); background:var(--surface-alt); object-fit:cover; flex-shrink:0;}
.cart-line__body{flex:1; display:flex; flex-direction:column; gap:0.25rem; min-width:0;}
.cart-line__top{display:flex; justify-content:space-between; gap:0.5rem;}
.cart-line__name{font-weight:700; font-size:0.92rem; color:var(--ink);}
.cart-line__note{font-size:0.76rem; color:var(--grey-700); font-style:italic;}
.cart-line__bottom{display:flex; align-items:center; justify-content:space-between; margin-top:0.4rem;}
.cart-line__subtotal{font-weight:700; font-size:0.92rem; color:var(--green-900);}
.cart-line__remove{
  align-self:flex-start;
  background:none;
  border:none;
  padding:0;
  margin-top:0.2rem;
  color:var(--grey-500);
  font-size:0.76rem;
  cursor:pointer;
  text-decoration:underline;
}
.cart-line__remove:hover{color:var(--red-500);}
.qty-stepper--sm{gap:0.45rem; padding:0.2rem 0.3rem;}
.qty-stepper--sm button{width:24px; height:24px; font-size:0.92rem;}

.grand-total-row{display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem; font-size:0.98rem; color:var(--grey-700);}
.grand-total-row strong{font-family:var(--font-display); color:var(--green-900); font-size:1.25rem;}

/* Cek Pesanan & CAPTCHA modal */
.cek-modal{
  position:fixed;
  left:50%;
  top:50%;
  transform:translate(-50%,-50%);
  width:min(500px, 92vw);
  max-height:88vh;
  overflow-y:auto;
  background:var(--white);
  border-radius:var(--radius-lg);
  z-index:110;
  display:none;
  box-shadow:var(--shadow-lg);
}
.cek-modal.is-open{
  display:block;
  animation:glModalPop 0.26s var(--ease-out);
}
.cek-modal__head{
  padding:1.25rem 1.5rem 0.85rem;
  display:flex;
  align-items:center;
  justify-content:space-between;
  border-bottom:1px solid var(--border-subtle);
}
.cek-modal__head h3{color:var(--green-900); font-size:1.2rem; font-weight:700;}
.cek-modal__title-wrap{display:flex; flex-direction:column; gap:0.18rem;}
.cek-modal__subid{font-size:0.76rem; font-family:monospace; color:var(--grey-700); font-weight:700; margin:0;}
.cek-modal__body{padding:1.15rem 1.5rem 1.6rem;}
.cek-qris-wrap{
  margin-top:0.95rem;
  padding-top:0.95rem;
  border-top:1px solid var(--border-subtle);
  display:flex;
  flex-direction:column;
  align-items:center;
  gap:0.6rem;
  text-align:center;
}
.cek-qris-box{
  width:100%;
  background:var(--white);
  border:1.5px solid var(--border-subtle);
  border-radius:var(--radius);
  padding:1rem;
  display:flex;
  flex-direction:column;
  align-items:center;
  gap:0.55rem;
}
.cek-qris-box[hidden]{display:none;}
.cek-qris-amount{font-family:var(--font-display); font-size:1.3rem; font-weight:700; color:var(--green-900); margin:0;}
.cek-qris-unique{font-size:0.78rem; font-weight:700; color:var(--green-700); margin:0;}
.cek-qris-canvas{background:#fff; padding:0.65rem; border:1px solid var(--border-subtle); border-radius:var(--radius);}
.cek-qris-canvas canvas, .cek-qris-canvas img{display:block; width:196px; height:196px;}
.cek-qris-timer{font-size:0.82rem; font-weight:700; color:var(--green-900); background:var(--surface-alt); border:1px solid var(--border-subtle); padding:0.28rem 0.75rem; border-radius:var(--radius);}
.rule-modal__actions{display:flex; gap:0.65rem; margin-top:0.4rem;}
.rule-modal__actions .btn{flex:1;}

.store-closed-modal{
  position:fixed;
  inset:0;
  z-index:200;
  display:grid;
  place-items:center;
  padding:1rem;
  background:rgba(14,34,21,0.62);
  backdrop-filter:blur(5px);
  -webkit-backdrop-filter:blur(5px);
}
.store-closed-modal[hidden]{display:none;}
.store-closed-modal__card{
  width:min(440px,100%);
  padding:2rem 1.75rem;
  border-radius:var(--radius-lg);
  background:var(--white);
  box-shadow:var(--shadow-lg);
  text-align:center;
}
.store-closed-modal__card h2{margin:0 0 0.7rem; color:var(--green-900);}
.store-closed-modal__card p{margin:0; color:var(--grey-700); line-height:1.6;}
.store-closed-modal__action{margin-top:1.4rem;}

.cek-search{display:flex; gap:0.6rem; margin-bottom:0.5rem;}
.cek-search input{
  flex:1;
  border:1.5px solid var(--border-subtle);
  border-radius:var(--radius);
  padding:0.72rem 0.95rem;
  font-family:var(--font-body);
  font-size:0.92rem;
  background:var(--surface-alt);
  transition:border-color 0.2s ease, background-color 0.2s ease;
}
.cek-search input:focus{
  outline:2px solid var(--green-500);
  outline-offset:2px;
  background:var(--white);
  border-color:var(--green-500);
  box-shadow:0 0 0 3px rgba(62,122,79,0.16);
}
.cek-hint{font-size:0.78rem; color:var(--grey-500); margin:0 0 1.2rem;}
.cek-msg{font-size:0.88rem; color:var(--grey-700); text-align:center; padding:1.2rem 0;}
.cek-msg.is-error{color:var(--red-500); font-weight:700;}

.cek-result{
  border:1px solid var(--border-subtle);
  background:var(--surface-alt);
  border-radius:var(--radius);
  padding:1.2rem;
  margin-bottom:1rem;
}
.cek-result__head{display:flex; justify-content:space-between; align-items:center; gap:0.5rem; margin-bottom:0.3rem;}
.cek-result__id{font-family:var(--font-display); font-size:1.08rem; color:var(--green-900);}
.cek-result__date{font-size:0.76rem; color:var(--grey-500); margin-bottom:0.9rem;}
.cek-pay-badge{font-size:0.72rem; padding:0.22rem 0.55rem; border-radius:var(--radius-sm); font-weight:700; white-space:nowrap;}
.cek-pay-badge--lunas{background:#d1e7dd; color:#0f5132;}
.cek-pay-badge--pending{background:#e9eeea; color:var(--green-900);}
.cek-result__items{font-size:0.85rem; color:var(--grey-700); margin:0 0 0.9rem; padding-left:1.1rem;}
.cek-result__items li{margin-bottom:0.25rem;}
.cek-result__total{
  display:flex;
  justify-content:space-between;
  font-size:0.95rem;
  font-weight:700;
  color:var(--green-900);
  border-top:1px solid var(--border-subtle);
  padding-top:0.75rem;
}
.cek-result__meta{display:grid; gap:0.45rem; margin:0.9rem 0; font-size:0.84rem;}
.cek-result__meta div{display:flex; justify-content:space-between; gap:1rem;}
.cek-result__meta dt{color:var(--grey-700);}
.cek-result__meta dd{margin:0; text-align:right; font-weight:700; color:var(--ink);}
.cek-results{margin-top:1rem;}

/* Order Progress Tracker */
.order-tracker{
  position:relative;
  display:flex;
  gap:0.4rem;
  margin:1rem 0 1.2rem;
}
.order-tracker::before{
  content:"";
  position:absolute;
  top:8px;
  left:12%;
  right:12%;
  height:2px;
  background:var(--grey-300);
  z-index:0;
}
.order-tracker__step{
  position:relative;
  z-index:1;
  flex:1;
  min-width:0;
  text-align:center;
  color:var(--grey-500);
  font-size:0.72rem;
}
.order-tracker__dot{
  width:18px;
  height:18px;
  margin:0 auto 0.4rem;
  border-radius:50%;
  background:var(--grey-300);
  border:3px solid var(--surface-alt);
}
.order-tracker__step.is-complete{color:var(--green-700); font-weight:700;}
.order-tracker__step.is-complete .order-tracker__dot{background:var(--green-500);}
.order-tracker__step.is-current{color:var(--green-900); font-weight:700;}
.order-tracker__step.is-current .order-tracker__dot{
  background:var(--green-900);
  animation:glPulseDot 2s ease-in-out infinite;
}

.order-review{border-top:1px solid var(--border-subtle); padding-top:1rem; margin-top:0.85rem; display:grid; gap:0.65rem;}
.order-review label{font-size:0.82rem; font-weight:700; color:var(--green-900);}
.order-review input,.order-review select,.order-review textarea{
  width:100%;
  border:1.5px solid var(--border-subtle);
  border-radius:var(--radius);
  padding:0.65rem 0.8rem;
  font:inherit;
  background:var(--white);
}
.order-review textarea{min-height:76px; resize:vertical;}
.order-review__message{margin:0; font-size:0.85rem;}
.order-review__message.is-error{color:var(--red-500);}
.order-review__message.is-ok{color:var(--green-700); font-weight:700;}
.cek-refresh{font-size:0.74rem; color:var(--grey-500); text-align:right; margin:0.4rem 0;}
</style>
</head>
<body class="<?php echo trim(($storeIsOpen ? '' : 'is-store-closed') . ($activeDeviceOrder ? ' has-active-order' : '')); ?>">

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
      <li><a href="pesan.php" class="is-active">Pesan</a></li>
      <li><a href="faq.php">FAQ</a></li>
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
  <a href="pesan.php" class="gl-bottom-nav__item is-active" aria-current="page">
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

<!-- GREETING HEADER -->
<section class="greet">
  <div class="greet__inner">
    <div>
      <p class="greet__eyebrow">Menu Segar Good Life Parepare</p>
      <h1 class="greet__title"><?php echo $sapaan; ?>! Mau pesan apa hari ini?</h1>
      <p class="greet__sub"><?php echo $sub; ?></p>
    </div>
    <button type="button" class="btn btn--outline-light greet__cek" id="btnCekPesanan">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
      Cek Pesanan
    </button>
  </div>
</section>

<?php if (!$storeIsOpen): ?>
<aside class="store-closed-notice" role="status">
  <strong>Toko sedang tutup sementara</strong>
  <span><?php echo htmlspecialchars($storeActivity, ENT_QUOTES, 'UTF-8'); ?>. Kami belum menerima pesanan baru saat ini.</span>
</aside>
<?php endif; ?>

<?php if ($activeDeviceOrder !== null): ?>
<aside class="active-order-notice" role="status">
  <div>
    <strong>Kamu masih memiliki pesanan aktif (<?php echo htmlspecialchars($activeDeviceOrder['order_code'], ENT_QUOTES, 'UTF-8'); ?>)</strong>
    <span>Status pembayaran: <b><?php echo htmlspecialchars($activeDeviceOrder['status_pembayaran'], ENT_QUOTES, 'UTF-8'); ?></b>. Kamu bisa memesan lagi setelah pembayaran pesanan ini ditandai lunas oleh kasir.</span>
  </div>
  <button type="button" class="btn btn--solid" id="btnCekActiveOrder">Cek Pesanan Aktif</button>
</aside>
<?php endif; ?>

<!-- NAVIGASI KATEGORI MENU (1 HALAMAN + AUTO SCROLL-SPY) -->
<div class="menu-jump-wrap">
  <nav class="menu-jump" id="categoryJumpNav" aria-label="Navigasi kategori menu">
    <?php if (!empty($sawRecommendations)): ?>
      <button type="button" class="is-active" data-cat-target="cat-unggulan-saw" aria-current="true">Menu Unggulan</button>
    <?php endif; ?>
    <?php foreach ($orderedCategories as $catIndex => $cat): ?>
      <?php $isFirstActive = empty($sawRecommendations) && $catIndex === 0; ?>
      <button type="button"<?php echo $isFirstActive ? ' class="is-active" aria-current="true"' : ''; ?> data-cat-target="cat-<?php echo htmlspecialchars($cat['id'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($cat['nama'], ENT_QUOTES, 'UTF-8'); ?></button>
    <?php endforeach; ?>
    <span class="menu-jump__indicator" id="categoryJumpIndicator" aria-hidden="true"></span>
  </nav>
</div>

<!-- KATALOG MENU 1 HALAMAN: PEMERINGKATAN SAW (A1) -> KATEGORI MAKANAN -> KATEGORI MINUMAN -->
<main class="menu-catalog">
  <?php if (!empty($sawRecommendations)): ?>
    <?php
      $hasDualTier = count($sawRecommendations) === 2 && !empty(array_filter($sawRecommendations, static fn($r) => !empty($r['is_dual_tier'])));
    ?>
    <section class="menu-category menu-category--saw" id="cat-unggulan-saw" data-cat-section="cat-unggulan-saw">
      <div class="menu-category__head">
        <div class="menu-category__title-group">
          <h2 class="menu-category__title"><span id="sawTitleRough" class="menu-category__title-rough">Menu Unggulan</span></h2>
        </div>
        <span class="menu-category__count" id="sawCountRough"><?php echo count($sawRecommendations); ?> peringkat teratas</span>
      </div>
      <div class="menu-grid<?php echo $hasDualTier ? ' menu-grid--dual' : ''; ?>">
        <?php foreach ($sawRecommendations as $rec): ?>
          <?php
            $recKelompok = $rec['kelompok'] ?? ($categoryGroupById[$rec['kategori']] ?? 'makanan');
            $recImage = !empty($rec['gambar'])
              ? $rec['gambar']
              : ($kategoriGambar[$rec['kategori']] ?? ($recKelompok === 'makanan'
                ? 'https://images.unsplash.com/photo-1573080496219-bb080dd4f877?auto=format&fit=crop&w=640&q=80'
                : 'https://images.unsplash.com/photo-1544145945-f90425340c7e?auto=format&fit=crop&w=640&q=80'));
            $recLabel = $rec['label_rekomendasi'] ?: 'Prioritas';
            $isDualCard = !empty($rec['is_dual_tier']) || strpos($recLabel, '&') !== false;
            $recBadgeClass = 'menu-card__badge';
            if ($isDualCard) {
              $recBadgeClass .= ' menu-card__badge--dual';
            } elseif ($recLabel === 'Best Seller') {
              $recBadgeClass .= ' menu-card__badge--bestseller';
            } elseif ($recLabel === 'Menu Pedas') {
              $recBadgeClass .= ' menu-card__badge--pedas';
            } elseif ($recLabel === 'Menu Manis') {
              $recBadgeClass .= ' menu-card__badge--manis';
            }
          ?>
          <div class="menu-card<?php echo !empty($rec['tersedia']) ? '' : ' is-unavailable'; ?><?php echo $isDualCard ? ' menu-card--dual' : ''; ?>"
               role="button"
               tabindex="<?php echo !empty($rec['tersedia']) ? '0' : '-1'; ?>"
               data-id="<?php echo htmlspecialchars($rec['id'], ENT_QUOTES, 'UTF-8'); ?>"
               data-nama="<?php echo htmlspecialchars($rec['nama'], ENT_QUOTES, 'UTF-8'); ?>"
               data-harga="<?php echo (int)$rec['harga']; ?>"
               data-image="<?php echo htmlspecialchars($recImage, ENT_QUOTES, 'UTF-8'); ?>"
               data-available="<?php echo !empty($rec['tersedia']) ? '1' : '0'; ?>"
               data-topping-type="<?php echo htmlspecialchars($recKelompok, ENT_QUOTES, 'UTF-8'); ?>"
               data-toppings="<?php echo htmlspecialchars(json_encode(array_map(function ($topping) { return ['id' => $topping['id'], 'nama' => $topping['nama'], 'harga' => (int)$topping['harga']]; }, $opsiTopping[$recKelompok] ?? []), JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8'); ?>"
               data-desc="<?php echo htmlspecialchars($kategoriLabel[$rec['kategori']] ?? 'Rekomendasi Menu', ENT_QUOTES, 'UTF-8'); ?>">
            <div class="menu-card__media">
              <div class="menu-card__badges">
                <span class="<?php echo $recBadgeClass; ?>"><?php echo htmlspecialchars($recLabel, ENT_QUOTES, 'UTF-8'); ?></span>
              </div>
              <img class="menu-card__image" src="<?php echo htmlspecialchars($recImage, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($rec['nama'], ENT_QUOTES, 'UTF-8'); ?>" loading="eager" fetchpriority="high">
            </div>
            <div class="menu-card__body">
              <span class="menu-card__name"><?php echo htmlspecialchars($rec['nama'], ENT_QUOTES, 'UTF-8'); ?></span>
              <div class="menu-card__footer">
                <span class="menu-card__price">Rp<?php echo number_format((int)$rec['harga'], 0, ',', '.'); ?></span>
                <span class="menu-card__add" aria-hidden="true">+</span>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <?php if (empty($orderedCategories)): ?>
    <p class="cek-msg">Belum ada menu yang tersedia saat ini.</p>
  <?php else: ?>
    <?php foreach ($orderedCategories as $cat): ?>
      <?php $keyKelompok = $cat['kelompok']; ?>
      <section class="menu-category" id="cat-<?php echo htmlspecialchars($cat['id'], ENT_QUOTES, 'UTF-8'); ?>" data-cat-section="cat-<?php echo htmlspecialchars($cat['id'], ENT_QUOTES, 'UTF-8'); ?>">
        <div class="menu-category__head">
          <h2 class="menu-category__title"><?php echo htmlspecialchars($cat['nama'], ENT_QUOTES, 'UTF-8'); ?></h2>
          <span class="menu-category__count"><?php echo count($cat['items']); ?> menu</span>
        </div>
        <div class="menu-grid">
          <?php foreach ($cat['items'] as $item): ?>
            <?php
              $itemImage = !empty($item['gambar'])
                ? $item['gambar']
                : ($kategoriGambar[$item['kategori']] ?? ($keyKelompok === 'makanan'
                  ? 'https://images.unsplash.com/photo-1573080496219-bb080dd4f877?auto=format&fit=crop&w=640&q=80'
                  : 'https://images.unsplash.com/photo-1544145945-f90425340c7e?auto=format&fit=crop&w=640&q=80'));
              $sawInfo = $sawScoresById[$item['id']] ?? null;
              $sawBadge = ($item['tersedia'] && is_array($sawInfo) && !empty($sawInfo['label_rekomendasi']))
                ? $sawInfo['label_rekomendasi']
                : null;
              $sawBadgeClass = 'menu-card__badge';
              if ($sawBadge === 'Best Seller') {
                $sawBadgeClass .= ' menu-card__badge--bestseller';
              } elseif ($sawBadge === 'Menu Pedas') {
                $sawBadgeClass .= ' menu-card__badge--pedas';
              } elseif ($sawBadge === 'Menu Manis') {
                $sawBadgeClass .= ' menu-card__badge--manis';
              }
            ?>
            <div class="menu-card<?php echo $item['tersedia'] ? '' : ' is-unavailable'; ?>" role="button" tabindex="<?php echo $item['tersedia'] ? '0' : '-1'; ?>" data-id="<?php echo htmlspecialchars($item['id'], ENT_QUOTES, 'UTF-8'); ?>"
                 data-nama="<?php echo htmlspecialchars($item['nama'], ENT_QUOTES, 'UTF-8'); ?>"
                 data-harga="<?php echo (int)$item['harga']; ?>"
                 data-image="<?php echo htmlspecialchars($itemImage, ENT_QUOTES, 'UTF-8'); ?>"
                 data-available="<?php echo $item['tersedia'] ? '1' : '0'; ?>"
                 data-topping-type="<?php echo htmlspecialchars($keyKelompok, ENT_QUOTES, 'UTF-8'); ?>"
                 data-toppings="<?php echo htmlspecialchars(json_encode(array_map(function ($topping) { return ['id' => $topping['id'], 'nama' => $topping['nama'], 'harga' => (int)$topping['harga']]; }, $opsiTopping[$keyKelompok] ?? []), JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8'); ?>"
                 data-desc="<?php echo htmlspecialchars($kategoriLabel[$item['kategori']] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
              <div class="menu-card__media">
                <?php if (!$item['tersedia'] || $sawBadge !== null || !empty($item['favorit'])): ?>
                <div class="menu-card__badges">
                  <?php if (!$item['tersedia']): ?><span class="menu-card__badge menu-card__badge--soldout">Habis</span><?php endif; ?>
                  <?php if ($sawBadge !== null): ?>
                    <span class="<?php echo $sawBadgeClass; ?>"><?php echo htmlspecialchars($sawBadge, ENT_QUOTES, 'UTF-8'); ?></span>
                  <?php elseif (!empty($item['favorit'])): ?>
                    <span class="menu-card__badge">Favorit</span>
                  <?php endif; ?>
                </div>
                <?php endif; ?>
                <img class="menu-card__image" src="<?php echo htmlspecialchars($itemImage, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($item['nama'], ENT_QUOTES, 'UTF-8'); ?>" loading="lazy">
              </div>
              <div class="menu-card__body">
                <span class="menu-card__name"><?php echo htmlspecialchars($item['nama'], ENT_QUOTES, 'UTF-8'); ?></span>
                <div class="menu-card__footer">
                  <span class="menu-card__price">Rp<?php echo number_format((int)$item['harga'], 0, ',', '.'); ?></span>
                  <span class="menu-card__add" aria-hidden="true">+</span>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endforeach; ?>
  <?php endif; ?>
</main>

<!-- OVERLAY UMUM -->
<div class="overlay-bg" id="overlayBg"></div>

<!-- ITEM MODAL -->
<div class="item-modal" id="itemModal" role="dialog" aria-modal="true" aria-labelledby="imName">
  <button type="button" class="item-modal__close" id="itemModalClose" aria-label="Tutup detail menu">&times;</button>
  <div class="item-modal__media" id="imImageWrap">
    <img class="item-modal__img" id="imImage" alt="">
  </div>
  <div class="item-modal__body">
    <h3 class="item-modal__name" id="imName"></h3>
    <p class="item-modal__desc" id="imDesc"></p>

    <div class="item-modal__row">
      <div class="qty-stepper" id="imQtyStepper">
        <button type="button" id="imQtyMinus" aria-label="Kurangi jumlah">−</button>
        <span id="imQtyValue">1</span>
        <button type="button" id="imQtyPlus" aria-label="Tambah jumlah">+</button>
      </div>
      <span class="item-modal__subtotal" id="imSubtotal"></span>
    </div>

    <div class="item-toppings" id="imToppings" hidden>
      <span class="item-toppings__title">Tambah topping (opsional)</span>
      <div id="imToppingOptions"></div>
    </div>

    <div class="item-modal__row" style="display:block;">
      <label for="imNotes">Catatan (opsional)</label>
      <textarea id="imNotes" rows="2" placeholder="Contoh: kurangi gula, banyakin sambal, jangan pedas"></textarea>
    </div>

    <button class="btn btn--solid btn--block" id="imAddBtn">Tambah ke Keranjang</button>
  </div>
</div>

<!-- STICKY CART BAR -->
<div class="cart-bar" id="cartBar">
  <div class="cart-bar__info">
    <span class="cart-bar__count" id="cartBarCount">0 item</span>
    <span class="cart-bar__total" id="cartBarTotal">Rp0</span>
  </div>
  <button class="btn btn--light" id="cartBarViewBtn" style="background:#fff;color:var(--green-900);">Lihat pesanan</button>
</div>

<!-- CART DRAWER -->
<div class="cart-drawer" id="cartDrawer" role="dialog" aria-modal="true" aria-label="Keranjang pesanan">
  <div class="cart-drawer__head">
    <h3>Pesananmu</h3>
    <button type="button" class="item-modal__close" id="cartDrawerClose" aria-label="Tutup keranjang" style="position:static;">&times;</button>
  </div>
  <div class="cart-drawer__body" id="cartDrawerBody"></div>
  <div class="cart-drawer__foot" id="cartDrawerFoot">
    <div class="grand-total-row">
      <span>Total belanja</span>
      <strong id="cartGrandTotal">Rp0</strong>
    </div>
    <button class="btn btn--solid btn--block" id="btnLanjutBayar">Lanjut ke Pembayaran</button>
  </div>
</div>

<!-- CEK PESANAN MODAL -->
<div class="cek-modal" id="cekModal" role="dialog" aria-modal="true" aria-labelledby="cekTitle" hidden>
  <div class="cek-modal__head">
    <div class="cek-modal__title-wrap">
      <h3 id="cekTitle">Cek Pesanan</h3>
      <p class="cek-modal__subid" id="cekActiveId" hidden></p>
    </div>
    <button type="button" class="item-modal__close" id="cekModalClose" aria-label="Tutup" style="position:static;">&times;</button>
  </div>
  <div class="cek-modal__body">
    <form class="cek-search" id="cekForm">
      <input type="text" id="cekLookup" aria-label="Nomor WhatsApp atau ID pesanan" placeholder="Nomor WhatsApp atau ID pesanan" autocomplete="off" required>
      <button type="submit" class="btn btn--solid" id="cekSubmit">Cari</button>
    </form>
    <p class="cek-hint" id="cekHint">Gunakan nomor WhatsApp yang dipakai saat memesan, atau ID pesanan.</p>
    <p class="cek-msg" id="cekMsg" role="status" aria-live="polite" hidden></p>
    <p class="cek-refresh" id="cekRefresh" hidden></p>
    <div class="cek-results" id="cekResults"></div>
  </div>
</div>

<!-- MODAL PEMBERITAHUAN PESAN -->
<div class="cek-modal" id="pesanNoticeModal" role="alertdialog" aria-modal="true" aria-labelledby="pesanNoticeTitle" hidden style="z-index: 115; max-width: 420px;">
  <div class="cek-modal__head">
    <h3 id="pesanNoticeTitle">Pemberitahuan</h3>
    <button type="button" class="item-modal__close" id="pesanNoticeClose" aria-label="Tutup" style="position:static;">&times;</button>
  </div>
  <div class="cek-modal__body">
    <p id="pesanNoticeText" style="margin:0 0 1.25rem; color:var(--ink); font-size:0.93rem; line-height:1.55;"></p>
    <button type="button" class="btn btn--solid btn--block" id="pesanNoticeOk">Mengerti</button>
  </div>
</div>

<!-- MODAL KONFIRMASI ATURAN PEMESANAN -->
<div class="cek-modal" id="checkoutRuleModal" role="dialog" aria-modal="true" aria-labelledby="ruleModalTitle" hidden style="z-index: 105;">
  <div class="cek-modal__head">
    <h3 id="ruleModalTitle">Pastikan pesananmu sudah lengkap</h3>
    <button type="button" class="item-modal__close" id="checkoutRuleClose" aria-label="Tutup" style="position:static;">&times;</button>
  </div>
  <div class="cek-modal__body" style="display:flex; flex-direction:column; gap:1rem;">
    <p style="margin:0; font-size:0.93rem; color:var(--grey-700); line-height:1.6;">
      Setelah pesanan dibuat nanti, kamu belum bisa membuat pesanan baru lagi sampai pembayaran pesanan ini ditandai <strong>lunas</strong> oleh kasir.
    </p>
    <p style="margin:0; font-size:0.9rem; color:var(--grey-700); line-height:1.55;">
      Yuk cek dulu keranjangmu agar tidak ada menu, jumlah porsi, atau topping yang ketinggalan.
    </p>
    <div id="checkoutRuleErr" style="color:var(--red-500); font-size:0.85rem; font-weight:700; display:none;"></div>
    <div class="rule-modal__actions">
      <button type="button" class="btn btn--ghost" id="btnRuleCheckAgain">Cek lagi</button>
      <button type="button" class="btn btn--solid" id="btnRuleContinue">Lanjutkan</button>
    </div>
  </div>
</div>

<div class="store-closed-modal" id="storeClosedModal" hidden>
  <section class="store-closed-modal__card" role="alertdialog" aria-modal="true" aria-labelledby="storeClosedTitle" aria-describedby="storeClosedMessage" tabindex="-1">
    <h2 id="storeClosedTitle">Toko Sedang Tutup</h2>
    <p id="storeClosedMessage"></p>
    <button class="btn btn--solid store-closed-modal__action" id="storeClosedDismiss" type="button">Pesan Nanti</button>
  </section>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script src="https://unpkg.com/rough-notation@0.5.1/lib/rough-notation.iife.js" defer></script>
<script src="assets/site-motion.js?v=<?php echo @filemtime(dirname(__DIR__, 2) . '/assets/site-motion.js') ?: time(); ?>" defer></script>
<script>
document.addEventListener('DOMContentLoaded', function () {

  /* ================= State ================= */
  var cart = []; // { id, nama, harga, qty, notes }
  var storeIsOpen = <?php echo $storeIsOpen ? 'true' : 'false'; ?>;
  var storeActivity = <?php echo json_encode($storeActivity, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
  var activeDeviceOrder = <?php echo json_encode($activeDeviceOrder, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
  var currentItem = null; // item yang lagi dibuka di modal
  var currentQty = 1;
  var currentToppings = [];

  var rupiah = function (n) { return 'Rp' + Math.round(n).toLocaleString('id-ID'); };

  /* ================= Navbar mobile ================= */
  var toggle = document.getElementById('glNavToggle');
  var links = document.getElementById('glNavLinks');
  if (toggle && links) {
    toggle.addEventListener('click', function () {
      var open = links.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  /* ================= Sticky Category Nav + Auto Scroll-Spy ================= */
  var catNav = document.getElementById('categoryJumpNav');
  var catButtons = catNav ? Array.prototype.slice.call(catNav.querySelectorAll('button[data-cat-target]')) : [];
  var catSections = Array.prototype.slice.call(document.querySelectorAll('[data-cat-section]'));
  var scrollSpyLockedUntil = 0;
  var scrollSpyTicking = false;

  function setActiveCategoryChip(targetId) {
    var activeBtn = null;
    catButtons.forEach(function (btn) {
      var isActive = btn.dataset.catTarget === targetId;
      btn.classList.toggle('is-active', isActive);
      if (isActive) {
        btn.setAttribute('aria-current', 'true');
        activeBtn = btn;
      } else {
        btn.removeAttribute('aria-current');
      }
    });
    var indicator = document.getElementById('categoryJumpIndicator');
    if (activeBtn && indicator) {
      indicator.style.width = activeBtn.offsetWidth + 'px';
      indicator.style.transform = 'translateX(' + activeBtn.offsetLeft + 'px)';
      indicator.style.opacity = '1';
    }
    if (activeBtn && catNav) {
      var targetLeft = activeBtn.offsetLeft - (catNav.clientWidth / 2) + (activeBtn.offsetWidth / 2);
      catNav.scrollTo({ left: Math.max(0, targetLeft), behavior: 'smooth' });
    }
  }

  catButtons.forEach(function (button) {
    button.addEventListener('click', function () {
      var targetId = button.dataset.catTarget;
      var targetEl = document.getElementById(targetId);
      if (!targetEl) return;
      scrollSpyLockedUntil = Date.now() + 650;
      setActiveCategoryChip(targetId);
      targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  });

  function updateScrollSpy() {
    scrollSpyTicking = false;
    if (Date.now() < scrollSpyLockedUntil || catSections.length === 0) return;
    var navWrap = document.querySelector('.menu-jump-wrap');
    var navOffset = navWrap ? (navWrap.getBoundingClientRect().bottom + 24) : 150;
    var atBottom = (window.innerHeight + window.scrollY) >= (document.documentElement.scrollHeight - 40);
    var activeId = catSections[0].id;
    if (atBottom) {
      activeId = catSections[catSections.length - 1].id;
    } else {
      for (var i = 0; i < catSections.length; i++) {
        var rect = catSections[i].getBoundingClientRect();
        if (rect.top <= navOffset) {
          activeId = catSections[i].id;
        } else {
          break;
        }
      }
    }
    var currentActive = catNav ? catNav.querySelector('button.is-active') : null;
    if (!currentActive || currentActive.dataset.catTarget !== activeId) {
      setActiveCategoryChip(activeId);
    }
  }

  window.addEventListener('scroll', function () {
    if (!scrollSpyTicking) {
      scrollSpyTicking = true;
      window.requestAnimationFrame(updateScrollSpy);
    }
  }, { passive: true });
  window.addEventListener('resize', function () {
    updateScrollSpy();
    var currentActive = catNav ? catNav.querySelector('button.is-active') : null;
    var indicator = document.getElementById('categoryJumpIndicator');
    if (currentActive && indicator) {
      indicator.style.width = currentActive.offsetWidth + 'px';
      indicator.style.transform = 'translateX(' + currentActive.offsetLeft + 'px)';
      indicator.style.opacity = '1';
    }
  }, { passive: true });
  updateScrollSpy();
  var initActiveBtn = catNav ? catNav.querySelector('button.is-active') : null;
  if (initActiveBtn) {
    setActiveCategoryChip(initActiveBtn.dataset.catTarget);
  }

  var cards = document.querySelectorAll('.menu-card');
  /* ================= Item modal ================= */
  var overlayBg = document.getElementById('overlayBg');
  var itemModal = document.getElementById('itemModal');
  var imImage = document.getElementById('imImage');
  var imName = document.getElementById('imName');
  var imDesc = document.getElementById('imDesc');
  var imQtyValue = document.getElementById('imQtyValue');
  var imSubtotal = document.getElementById('imSubtotal');
  var imNotes = document.getElementById('imNotes');
  var imToppings = document.getElementById('imToppings');
  var imToppingOptions = document.getElementById('imToppingOptions');
  var itemModalScrollLock = null;

  function lockPageScroll() {
    if (itemModalScrollLock) return;
    var body = document.body;
    var scrollY = window.scrollY;
    var scrollBehavior = document.documentElement.style.scrollBehavior;
    document.documentElement.style.scrollBehavior = 'auto';
    window.scrollTo(0, scrollY);
    document.documentElement.style.scrollBehavior = scrollBehavior;
    itemModalScrollLock = {
      scrollY: scrollY,
      position: body.style.position,
      top: body.style.top,
      left: body.style.left,
      right: body.style.right,
      width: body.style.width,
      scrollBehavior: document.documentElement.style.scrollBehavior
    };
    document.documentElement.classList.add('is-modal-open');
    body.style.position = 'fixed';
    body.style.top = '-' + itemModalScrollLock.scrollY + 'px';
    body.style.left = '0';
    body.style.right = '0';
    body.style.width = '100%';
  }

  function unlockPageScroll() {
    if (!itemModalScrollLock) return;
    var body = document.body;
    var previous = itemModalScrollLock;
    itemModalScrollLock = null;
    document.documentElement.classList.remove('is-modal-open');
    body.style.position = previous.position;
    body.style.top = previous.top;
    body.style.left = previous.left;
    body.style.right = previous.right;
    body.style.width = previous.width;
    document.documentElement.style.scrollBehavior = 'auto';
    window.scrollTo(0, previous.scrollY);
    document.documentElement.style.scrollBehavior = previous.scrollBehavior;
  }

  var storeClosedModal = document.getElementById('storeClosedModal');
  var storeClosedMessage = document.getElementById('storeClosedMessage');
  var storeClosedDismiss = document.getElementById('storeClosedDismiss');
  var storeClosedPreviousFocus = null;

  function showStoreClosedNotice(message) {
    storeClosedPreviousFocus = document.activeElement;
    storeClosedMessage.textContent = message || 'Toko sedang tutup sementara (' + storeActivity + ') dan belum menerima pesanan baru. Silakan pesan nanti.';
    storeClosedModal.hidden = false;
    lockPageScroll();
    storeClosedDismiss.focus();
  }

  function closeStoreClosedNotice() {
    storeClosedModal.hidden = true;
    unlockPageScroll();
    if (storeClosedPreviousFocus && storeClosedPreviousFocus.isConnected) {
      storeClosedPreviousFocus.focus();
    }
  }

  storeClosedDismiss.addEventListener('click', closeStoreClosedNotice);
  storeClosedModal.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      event.preventDefault();
      closeStoreClosedNotice();
    } else if (event.key === 'Tab') {
      event.preventDefault();
      storeClosedDismiss.focus();
    }
  });

  function syncSelectedCards() {
    cards.forEach(function (card) {
      var isSelected = cart.some(function (item) { return item.id === card.dataset.id; });
      card.classList.toggle('is-selected', isSelected);
      card.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
    });
  }

  function openOverlay() { overlayBg.classList.add('is-open'); }
  function closeOverlayIfNothingOpen() {
    var ruleModalEl = document.getElementById('checkoutRuleModal');
    if (!itemModal.classList.contains('is-open') &&
        !document.getElementById('cartDrawer').classList.contains('is-open') &&
        !document.getElementById('cekModal').classList.contains('is-open') &&
        !(ruleModalEl && ruleModalEl.classList.contains('is-open'))) {
      overlayBg.classList.remove('is-open');
    }
  }

  function updateItemModalSubtotal() {
    var toppingTotal = currentToppings.reduce(function (sum, topping) { return sum + topping.harga; }, 0);
    imSubtotal.textContent = rupiah((currentItem.harga + toppingTotal) * currentQty);
    imQtyValue.textContent = currentQty;
  }

  function renderToppingOptions(options) {
    imToppingOptions.innerHTML = '';
    imToppings.hidden = options.length === 0;
    currentToppings = [];
    options.forEach(function (topping) {
      var label = document.createElement('label');
      label.className = 'item-toppings__option';
      var nameGroup = document.createElement('span');
      var checkbox = document.createElement('input');
      checkbox.type = 'checkbox';
      checkbox.value = topping.id;
      checkbox.dataset.name = topping.nama;
      checkbox.dataset.price = topping.harga;
      nameGroup.appendChild(checkbox);
      nameGroup.appendChild(document.createTextNode(topping.nama));
      var price = document.createElement('span');
      price.className = 'item-toppings__price';
      price.textContent = '+' + rupiah(topping.harga);
      label.appendChild(nameGroup);
      label.appendChild(price);
      imToppingOptions.appendChild(label);
    });
  }

  imToppingOptions.addEventListener('change', function (event) {
    if (event.target.type !== 'checkbox') return;
    var checkbox = event.target;
    if (checkbox.checked) {
      currentToppings.push({ id: checkbox.value, nama: checkbox.dataset.name, harga: Number(checkbox.dataset.price) });
    } else {
      currentToppings = currentToppings.filter(function (topping) { return topping.id !== checkbox.value; });
    }
    updateItemModalSubtotal();
  });

  function openActiveOrderTracker() {
    if (!activeDeviceOrder || !activeDeviceOrder.order_code) return;
    openCekModalActive(activeDeviceOrder.order_code);
  }

  var btnCekActiveOrder = document.getElementById('btnCekActiveOrder');
  if (btnCekActiveOrder) {
    btnCekActiveOrder.addEventListener('click', openActiveOrderTracker);
  }

  cards.forEach(function (card) {
    card.addEventListener('keydown', function (event) {
      if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        card.click();
      }
    });
    card.addEventListener('click', function () {
      if (!storeIsOpen) {
        showStoreClosedNotice();
        return;
      }
      if (activeDeviceOrder && activeDeviceOrder.order_code) {
        openActiveOrderTracker();
        return;
      }
      if (card.dataset.available === '0') return;
      currentItem = {
        id: card.dataset.id,
        nama: card.dataset.nama,
        harga: parseFloat(card.dataset.harga),
        image: card.dataset.image,
        toppingType: card.dataset.toppingType,
        desc: card.dataset.desc
      };
      currentQty = 1;
      renderToppingOptions(JSON.parse(card.dataset.toppings || '[]'));
      imName.textContent = currentItem.nama;
      imDesc.textContent = currentItem.desc;
      imImage.src = currentItem.image;
      imImage.alt = currentItem.nama;
      if (window.glTrackImageLoading) {
        window.glTrackImageLoading(document.getElementById('imImageWrap'), imImage);
      }
      imNotes.value = '';
      updateItemModalSubtotal();
      lockPageScroll();
      itemModal.classList.add('is-open');
      openOverlay();
    });
  });

  document.getElementById('imQtyMinus').addEventListener('click', function () {
    if (currentQty > 1) { currentQty--; updateItemModalSubtotal(); }
  });
  document.getElementById('imQtyPlus').addEventListener('click', function () {
    currentQty++; updateItemModalSubtotal();
  });

  function closeItemModal() {
    if (!itemModal.classList.contains('is-open')) return;
    itemModal.classList.remove('is-open');
    unlockPageScroll();
    closeOverlayIfNothingOpen();
  }
  document.getElementById('itemModalClose').addEventListener('click', closeItemModal);

  document.getElementById('imAddBtn').addEventListener('click', function () {
    var notes = imNotes.value.trim();
    var toppings = currentToppings.slice();
    var toppingIds = toppings.map(function (topping) { return topping.id; }).sort().join(',');
    var itemPrice = currentItem.harga + toppings.reduce(function (sum, topping) { return sum + topping.harga; }, 0);
    var existing = cart.find(function (c) {
      var existingToppingIds = (c.toppings || []).map(function (topping) { return topping.id; }).sort().join(',');
      return c.id === currentItem.id && c.notes === notes && existingToppingIds === toppingIds;
    });
    if (existing) {
      existing.qty += currentQty;
    } else {
      cart.push({ id: currentItem.id, nama: currentItem.nama, harga: itemPrice, base_harga: currentItem.harga, image: currentItem.image, qty: currentQty, notes: notes, toppings: toppings });
    }
    syncSelectedCards();
    closeItemModal();
    renderCartBar();
  });

  /* ================= Sticky cart bar ================= */
  var cartBar = document.getElementById('cartBar');
  var cartBarCount = document.getElementById('cartBarCount');
  var cartBarTotal = document.getElementById('cartBarTotal');

  function cartTotals() {
    var count = 0, total = 0;
    cart.forEach(function (c) { count += c.qty; total += c.qty * c.harga; });
    return { count: count, total: total };
  }

  function renderCartBar() {
    var t = cartTotals();
    if (t.count > 0) {
      cartBar.classList.add('is-visible');
      cartBarCount.textContent = t.count + ' item';
      cartBarTotal.textContent = rupiah(t.total);
    } else {
      cartBar.classList.remove('is-visible');
    }
  }

  /* ================= Cart drawer ================= */
  var cartDrawer = document.getElementById('cartDrawer');
  var cartDrawerBody = document.getElementById('cartDrawerBody');
  var cartGrandTotal = document.getElementById('cartGrandTotal');

  function renderCartDrawer() {
    cartDrawerBody.innerHTML = '';
    if (cart.length === 0) {
      cartDrawerBody.innerHTML = '<div class="cart-drawer__empty">Keranjang masih kosong, yuk pilih menu dulu.</div>';
    }
    cart.forEach(function (item, idx) {
      var line = document.createElement('div');
      line.className = 'cart-line';
      line.innerHTML =
        '<img class="cart-line__thumb" alt="">' +
        '<div class="cart-line__body">' +
          '<div class="cart-line__top"><span class="cart-line__name"></span></div>' +
          (item.toppings && item.toppings.length ? '<span class="cart-line__note"></span>' : '') +
          (item.notes ? '<span class="cart-line__note"></span>' : '') +
          '<div class="cart-line__bottom">' +
            '<div class="qty-stepper qty-stepper--sm">' +
              '<button type="button" data-act="minus" data-idx="' + idx + '">−</button>' +
              '<span></span>' +
              '<button type="button" data-act="plus" data-idx="' + idx + '">+</button>' +
            '</div>' +
            '<span class="cart-line__subtotal"></span>' +
          '</div>' +
          '<button class="cart-line__remove" data-idx="' + idx + '">Hapus</button>' +
        '</div>';
      line.querySelector('.cart-line__name').textContent = item.nama;
      line.querySelector('.cart-line__thumb').src = item.image;
      line.querySelector('.cart-line__thumb').alt = item.nama;
      var detailNotes = line.querySelectorAll('.cart-line__note');
      if (item.toppings && item.toppings.length) {
        detailNotes[0].textContent = 'Topping: ' + item.toppings.map(function (topping) { return topping.nama; }).join(', ');
      }
      if (item.notes) detailNotes[detailNotes.length - 1].textContent = 'Catatan: ' + item.notes;
      line.querySelector('.qty-stepper span').textContent = item.qty;
      line.querySelector('.cart-line__subtotal').textContent = rupiah(item.qty * item.harga);
      cartDrawerBody.appendChild(line);
    });

    cartDrawerBody.querySelectorAll('[data-act="minus"]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var i = parseInt(btn.dataset.idx, 10);
        cart[i].qty = Math.max(1, cart[i].qty - 1);
        renderCartDrawer(); renderCartBar();
      });
    });
    cartDrawerBody.querySelectorAll('[data-act="plus"]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var i = parseInt(btn.dataset.idx, 10);
        cart[i].qty += 1;
        renderCartDrawer(); renderCartBar();
      });
    });
    cartDrawerBody.querySelectorAll('.cart-line__remove').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var i = parseInt(btn.dataset.idx, 10);
        cart.splice(i, 1);
        syncSelectedCards();
        renderCartDrawer(); renderCartBar();
      });
    });

    cartGrandTotal.textContent = rupiah(cartTotals().total);
  }

  function openCartDrawer() {
    renderCartDrawer();
    cartDrawer.classList.add('is-open');
    openOverlay();
  }
  function closeCartDrawer() {
    cartDrawer.classList.remove('is-open');
    closeOverlayIfNothingOpen();
  }
  document.getElementById('cartDrawerClose').addEventListener('click', closeCartDrawer);

  cartBar.addEventListener('click', function (e) {
    openCartDrawer();
  });

  /* ================= Modal Konfirmasi Aturan Pemesanan ================= */
  var checkoutRuleModal = document.getElementById('checkoutRuleModal');
  var checkoutRuleClose = document.getElementById('checkoutRuleClose');
  var checkoutRuleErr = document.getElementById('checkoutRuleErr');
  var btnRuleCheckAgain = document.getElementById('btnRuleCheckAgain');
  var btnRuleContinue = document.getElementById('btnRuleContinue');
  var btnLanjutBayar = document.getElementById('btnLanjutBayar');

  function openCheckoutRuleModal() {
    checkoutRuleErr.style.display = 'none';
    checkoutRuleErr.textContent = '';
    btnRuleContinue.disabled = false;
    btnRuleContinue.textContent = 'Lanjutkan';
    checkoutRuleModal.hidden = false;
    checkoutRuleModal.classList.add('is-open');
    openOverlay();
  }

  function closeCheckoutRuleModal() {
    checkoutRuleModal.hidden = true;
    checkoutRuleModal.classList.remove('is-open');
    closeOverlayIfNothingOpen();
  }

  if (checkoutRuleClose) {
    checkoutRuleClose.addEventListener('click', closeCheckoutRuleModal);
  }
  if (btnRuleCheckAgain) {
    btnRuleCheckAgain.addEventListener('click', function () {
      closeCheckoutRuleModal();
      openCartDrawer();
    });
  }

  function startCheckoutDirect() {
    btnRuleContinue.disabled = true;
    btnRuleContinue.textContent = 'Memproses...';
    checkoutRuleErr.style.display = 'none';
    fetch('api/start_checkout.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ items: cart })
    })
      .then(function (response) {
        return response.json().then(function (data) {
          if (!response.ok || !data.ok) {
            var error = new Error(data.error || 'Gagal menyiapkan pembayaran.');
            error.status = response.status;
            throw error;
          }
          return data;
        });
      })
      .then(function (data) {
        window.location.href = data.redirect;
      })
      .catch(function (error) {
        btnRuleContinue.disabled = false;
        btnRuleContinue.textContent = 'Lanjutkan';
        if (error.status === 423) {
          closeCheckoutRuleModal();
          storeIsOpen = false;
          document.body.classList.add('is-store-closed');
          showStoreClosedNotice(error.message);
          return;
        }
        checkoutRuleErr.textContent = error.message || 'Terjadi kesalahan, silakan coba lagi.';
        checkoutRuleErr.style.display = 'block';
      });
  }

  if (btnRuleContinue) {
    btnRuleContinue.addEventListener('click', startCheckoutDirect);
  }

  btnLanjutBayar.addEventListener('click', function () {
    if (cart.length === 0) return;
    if (!storeIsOpen) {
      showStoreClosedNotice();
      return;
    }
    closeCartDrawer();
    openCheckoutRuleModal();
  });

  /* ================= Cek pesanan ================= */
  var cekModal = document.getElementById('cekModal');
  var cekTitle = document.getElementById('cekTitle');
  var cekActiveId = document.getElementById('cekActiveId');
  var cekForm = document.getElementById('cekForm');
  var cekHint = document.getElementById('cekHint');
  var cekLookup = document.getElementById('cekLookup');
  var cekSubmit = document.getElementById('cekSubmit');
  var cekMsg = document.getElementById('cekMsg');
  var cekResults = document.getElementById('cekResults');
  var cekRefresh = document.getElementById('cekRefresh');
  var lastLookup = '';
  var refreshTimer = null;
  var activeQrisCountdown = null;
  var activeRegenQris = null; // { orderId, qris_payload, qris_amount, kode_unik, expiresAtMs }
  var reviewSequence = 0;

  function renderRegenQrisIntoBox(orderId, qrisBox, qrisData) {
    if (!qrisBox || !qrisData) return;
    qrisBox.hidden = false;
    qrisBox.innerHTML =
      '<p class="cek-qris-amount">' + rupiah(qrisData.qris_amount) + '</p>' +
      (qrisData.kode_unik > 0 ? '<p class="cek-qris-unique">Termasuk kode unik +Rp' + qrisData.kode_unik + '</p>' : '') +
      '<div class="cek-qris-canvas" data-qris-canvas></div>' +
      '<div class="cek-qris-timer" data-qris-timer></div>' +
      '<button type="button" class="btn btn--ghost" data-qris-dl>Simpan QRIS</button>';

    var canvasWrap = qrisBox.querySelector('[data-qris-canvas]');
    if (typeof QRCode !== 'undefined' && qrisData.qris_payload) {
      new QRCode(canvasWrap, {
        text: qrisData.qris_payload,
        width: 196,
        height: 196,
        colorDark: '#000000',
        colorLight: '#FFFFFF',
        correctLevel: QRCode.CorrectLevel.M
      });
    }
    var dlBtn = qrisBox.querySelector('[data-qris-dl]');
    if (dlBtn) {
      dlBtn.addEventListener('click', function () {
        var canvas = canvasWrap.querySelector('canvas');
        var img = canvasWrap.querySelector('img');
        var dataUrl = canvas ? canvas.toDataURL('image/png') : (img ? img.src : '');
        if (!dataUrl) return;
        var link = document.createElement('a');
        link.download = 'QRIS-' + orderId + '.png';
        link.href = dataUrl;
        link.click();
      });
    }

    var timerEl = qrisBox.querySelector('[data-qris-timer]');
    function updateCountdownLabel() {
      if (!timerEl || !activeRegenQris) return;
      var rem = Math.max(0, Math.ceil((activeRegenQris.expiresAtMs - Date.now()) / 1000));
      var m = String(Math.floor(rem / 60)).padStart(2, '0');
      var s = String(rem % 60).padStart(2, '0');
      timerEl.textContent = rem > 0 ? ('Batas waktu: ' + m + ':' + s) : 'Waktu QRIS habis — klik Buat Ulang';
      if (rem <= 0 && activeQrisCountdown) {
        window.clearInterval(activeQrisCountdown);
        activeQrisCountdown = null;
      }
    }
    updateCountdownLabel();
    if (activeQrisCountdown) window.clearInterval(activeQrisCountdown);
    activeQrisCountdown = window.setInterval(updateCountdownLabel, 1000);
  }

  function setCekMode(isActiveMode, orderCode) {
    if (isActiveMode && orderCode) {
      cekTitle.textContent = 'Pesanan Aktif';
      cekActiveId.textContent = orderCode;
      cekActiveId.hidden = false;
      cekForm.hidden = true;
      if (cekHint) cekHint.hidden = true;
    } else {
      cekTitle.textContent = 'Cek Pesanan';
      cekActiveId.textContent = '';
      cekActiveId.hidden = true;
      cekForm.hidden = false;
      if (cekHint) cekHint.hidden = false;
    }
  }

  function openCekModal() {
    setCekMode(false, '');
    lockPageScroll();
    cekModal.hidden = false;
    cekModal.classList.add('is-open');
    openOverlay();
    cekLookup.focus();
    if (lastLookup) {
      loadOrders(true);
      startOrderPolling();
    }
  }

  function openCekModalActive(orderCode) {
    setCekMode(true, orderCode);
    lockPageScroll();
    cekModal.hidden = false;
    cekModal.classList.add('is-open');
    openOverlay();
    lastLookup = orderCode;
    cekResults.innerHTML = '';
    setCekMessage('Memuat detail pesanan aktif...', false);
    loadOrders(false);
    startOrderPolling();
  }

  function closeCekModal() {
    if (!cekModal.classList.contains('is-open')) return;
    if (refreshTimer) {
      window.clearInterval(refreshTimer);
      refreshTimer = null;
    }
    if (activeQrisCountdown) {
      window.clearInterval(activeQrisCountdown);
      activeQrisCountdown = null;
    }
    cekModal.classList.remove('is-open');
    cekModal.hidden = true;
    unlockPageScroll();
    closeOverlayIfNothingOpen();
  }
  function setCekMessage(message, isError) {
    cekMsg.textContent = message;
    cekMsg.hidden = !message;
    cekMsg.classList.toggle('is-error', Boolean(isError));
  }
  function renderOrder(order) {
    var card = document.createElement('article');
    card.className = 'cek-result';
    var heading = document.createElement('div');
    heading.className = 'cek-result__head';
    var id = document.createElement('strong');
    id.className = 'cek-result__id';
    id.textContent = order.id;
    heading.appendChild(id);
    card.appendChild(heading);
    var statusSequence = order.pengiriman === 'antar'
      ? ['Diterima', 'Diproses', 'Diantarkan', 'Selesai']
      : ['Diterima', 'Diproses', 'Siap Diambil', 'Selesai'];
    var currentStatusIndex = statusSequence.indexOf(order.status);
    var tracker = document.createElement('div');
    tracker.className = 'order-tracker';
    tracker.setAttribute('aria-label', 'Progres pesanan');
    statusSequence.forEach(function (status, index) {
      var step = document.createElement('div');
      step.className = 'order-tracker__step';
      if (currentStatusIndex >= 0 && index < currentStatusIndex) step.classList.add('is-complete');
      if (index === currentStatusIndex) step.classList.add('is-current');
      var dot = document.createElement('div');
      dot.className = 'order-tracker__dot';
      step.appendChild(dot);
      step.appendChild(document.createTextNode(status));
      tracker.appendChild(step);
    });
    card.appendChild(tracker);

    var items = document.createElement('ul');
    items.className = 'cek-result__items';
    order.items.forEach(function (item) {
      var listItem = document.createElement('li');
      var description = item.qty + '× ' + item.nama;
      if (item.toppings && item.toppings.length) {
        description += ' (Topping: ' + item.toppings.map(function (topping) { return topping.nama; }).join(', ') + ')';
      }
      if (item.notes) description += ' — Catatan: ' + item.notes;
      listItem.textContent = description;
      items.appendChild(listItem);
    });
    card.appendChild(items);

    var meta = document.createElement('dl');
    meta.className = 'cek-result__meta';
    [
      ['Tanggal & waktu', order.tanggal],
      ['Status pesanan', order.status],
      ['Status pembayaran', order.status_pembayaran || 'Belum dibayar'],
      ['Metode pembayaran', order.metode_bayar === 'qris' ? 'QRIS' : 'Tunai'],
      ['Pengambilan', order.pengiriman === 'antar' ? 'Diantarkan' : (order.beli_di_outlet ? 'Beli di outlet' : 'Ambil di toko')],
      ...(!order.beli_di_outlet && order.waktu_pengambilan ? [['Perkiraan waktu ambil', order.waktu_pengambilan]] : [])
    ].forEach(function (entry) {
      var row = document.createElement('div');
      var label = document.createElement('dt');
      label.textContent = entry[0];
      var value = document.createElement('dd');
      value.textContent = entry[1];
      row.appendChild(label);
      row.appendChild(value);
      meta.appendChild(row);
    });
    card.appendChild(meta);

    var total = document.createElement('div');
    total.className = 'cek-result__total';
    var totalLabel = document.createElement('span');
    totalLabel.textContent = 'Total pembayaran';
    var totalValue = document.createElement('strong');
    totalValue.textContent = rupiah(order.total);
    total.appendChild(totalLabel);
    total.appendChild(totalValue);
    card.appendChild(total);

    var isActiveUnpaidQris = activeDeviceOrder &&
      activeDeviceOrder.order_code === order.id &&
      order.status_pembayaran !== 'Lunas' &&
      order.status !== 'Ditolak' &&
      order.status !== 'Selesai' &&
      (order.metode_bayar === 'qris' || order.bayar_ongkir === 'qris');

    if (isActiveUnpaidQris) {
      var qrisWrap = document.createElement('div');
      qrisWrap.className = 'cek-qris-wrap';
      var regenBtn = document.createElement('button');
      regenBtn.type = 'button';
      regenBtn.className = 'btn btn--solid btn--block';
      regenBtn.textContent = 'Buat Ulang QRIS Pembayaran';
      var qrisBox = document.createElement('div');
      qrisBox.className = 'cek-qris-box';
      qrisBox.hidden = true;
      qrisWrap.appendChild(regenBtn);
      qrisWrap.appendChild(qrisBox);

      // Pertahankan tampilan QRIS & countdown meskipun polling status 15 detik me-render ulang kartu
      if (activeRegenQris && activeRegenQris.orderId === order.id) {
        renderRegenQrisIntoBox(order.id, qrisBox, activeRegenQris);
      }

      regenBtn.addEventListener('click', function () {
        regenBtn.disabled = true;
        regenBtn.textContent = 'Membuat QRIS baru...';
        fetch('api/regenerate_qris.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ order_id: order.id })
        })
          .then(function (res) {
            return res.json().then(function (data) {
              if (!res.ok || !data.ok) throw new Error(data.error || 'Gagal membuat ulang QRIS.');
              return data;
            });
          })
          .then(function (data) {
            activeRegenQris = {
              orderId: order.id,
              qris_payload: data.qris_payload,
              qris_amount: data.qris_amount,
              kode_unik: data.kode_unik,
              expiresAtMs: Date.now() + (Number(data.qris_expires_in || 900) * 1000)
            };
            renderRegenQrisIntoBox(order.id, qrisBox, activeRegenQris);
            regenBtn.disabled = false;
            regenBtn.textContent = 'Buat Ulang QRIS Pembayaran';
          })
          .catch(function (err) {
            regenBtn.disabled = false;
            regenBtn.textContent = 'Buat Ulang QRIS Pembayaran';
            showPesanNotice('Gagal Membuat Ulang QRIS', err.message || 'Gagal membuat ulang QRIS.');
          });
      });

      card.appendChild(qrisWrap);
    } else if (activeRegenQris && activeRegenQris.orderId === order.id) {
      activeRegenQris = null;
      if (activeQrisCountdown) {
        window.clearInterval(activeQrisCountdown);
        activeQrisCountdown = null;
      }
    }

    if (order.ulasan_tersedia) {
      var reviewForm = document.createElement('form');
      reviewForm.className = 'order-review';
      reviewForm.dataset.reviewOrder = order.id;
      var phoneId = 'reviewPhone' + (++reviewSequence);
      var ratingId = 'reviewRating' + reviewSequence;
      var commentId = 'reviewComment' + reviewSequence;
      reviewForm.innerHTML =
        '<label for="' + phoneId + '">Nomor WhatsApp untuk verifikasi</label>' +
        '<input id="' + phoneId + '" type="tel" inputmode="tel" autocomplete="tel" data-review-field="phone" placeholder="08xxxxxxxxxx" required>' +
        '<label for="' + ratingId + '">Rating</label>' +
        '<select id="' + ratingId + '" data-review-field="rating" required><option value="">Pilih rating</option><option value="5">5 - Sangat puas</option><option value="4">4 - Puas</option><option value="3">3 - Cukup</option><option value="2">2 - Kurang puas</option><option value="1">1 - Tidak puas</option></select>' +
        '<label for="' + commentId + '">Ulasan</label>' +
        '<textarea id="' + commentId + '" data-review-field="comment" maxlength="2000" required placeholder="Ceritakan pengalamanmu"></textarea>' +
        '<button class="btn btn--solid" type="submit">Kirim ulasan</button>' +
        '<p class="order-review__message" data-review-message role="status" aria-live="polite"></p>';
      card.appendChild(reviewForm);
    } else if (order.ulasan_dikirim) {
      var reviewed = document.createElement('p');
      reviewed.className = 'cek-hint';
      reviewed.textContent = 'Terima kasih, ulasan untuk pesanan ini sudah dikirim.';
      card.appendChild(reviewed);
    }
    cekResults.appendChild(card);
  }

  function renderOrders(orders, preserveReviewFields) {
    var savedFields = {};
    var focusedField = document.activeElement;
    var focusedOrder = focusedField && focusedField.closest('[data-review-order]');
    var focusedKey = focusedField && focusedField.dataset ? focusedField.dataset.reviewField : '';
    if (preserveReviewFields) {
      cekResults.querySelectorAll('[data-review-order]').forEach(function (form) {
        var fields = {};
        form.querySelectorAll('[data-review-field]').forEach(function (field) {
          fields[field.dataset.reviewField] = field.value;
        });
        savedFields[form.dataset.reviewOrder] = fields;
      });
    }
    cekResults.innerHTML = '';
    orders.forEach(renderOrder);
    Object.keys(savedFields).forEach(function (orderId) {
      var form = cekResults.querySelector('[data-review-order="' + CSS.escape(orderId) + '"]');
      if (!form) return;
      form.querySelectorAll('[data-review-field]').forEach(function (field) {
        if (Object.prototype.hasOwnProperty.call(savedFields[orderId], field.dataset.reviewField)) {
          field.value = savedFields[orderId][field.dataset.reviewField];
        }
      });
    });
    if (focusedOrder && focusedKey) {
      var focusOrderId = focusedOrder.dataset.reviewOrder;
      var focusForm = cekResults.querySelector('[data-review-order="' + CSS.escape(focusOrderId) + '"]');
      var nextFocus = focusForm && focusForm.querySelector('[data-review-field="' + CSS.escape(focusedKey) + '"]');
      if (nextFocus) nextFocus.focus();
    }
  }

  function loadOrders(quiet) {
    if (!lastLookup || !cekModal.classList.contains('is-open')) return;
    fetch('api/check_order.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ lookup: lastLookup }),
      cache: 'no-store'
    })
      .then(function (response) {
        return response.json().then(function (data) {
          if (!response.ok || !data.ok) throw new Error(data.error || 'Gagal memperbarui status pesanan.');
          return data;
        });
      })
      .then(function (data) {
        renderOrders(data.orders, true);
        cekRefresh.textContent = 'Status diperbarui ' + new Date().toLocaleTimeString('id-ID');
        cekRefresh.hidden = false;
        if (!quiet) setCekMessage('', false);
      })
      .catch(function (error) {
        if (quiet) {
          cekRefresh.textContent = 'Pembaruan gagal: ' + (error.message || 'coba lagi sebentar.');
          cekRefresh.hidden = false;
        } else {
          setCekMessage(error.message || 'Gagal memperbarui status pesanan.', true);
        }
      });
  }

  function startOrderPolling() {
    if (refreshTimer) window.clearInterval(refreshTimer);
    refreshTimer = window.setInterval(function () { loadOrders(true); }, 15000);
  }

  document.getElementById('btnCekPesanan').addEventListener('click', openCekModal);
  document.getElementById('cekModalClose').addEventListener('click', closeCekModal);
  cekForm.addEventListener('submit', function (event) {
    event.preventDefault();
    var lookup = cekLookup.value.trim();
    if (!lookup) {
      setCekMessage('Masukkan nomor WhatsApp atau ID pesanan.', true);
      return;
    }
    cekSubmit.disabled = true;
    cekSubmit.textContent = 'Mencari...';
    cekResults.innerHTML =
      '<div class="cek-skeleton" aria-hidden="true">' +
        '<div class="gl-skel cek-skeleton__bar cek-skeleton__bar--lg"></div>' +
        '<div class="cek-skeleton__dots">' +
          '<div class="gl-skel cek-skeleton__dot"></div>' +
          '<div class="gl-skel cek-skeleton__dot"></div>' +
          '<div class="gl-skel cek-skeleton__dot"></div>' +
          '<div class="gl-skel cek-skeleton__dot"></div>' +
        '</div>' +
        '<div class="gl-skel cek-skeleton__bar cek-skeleton__bar--md"></div>' +
        '<div class="gl-skel cek-skeleton__bar"></div>' +
        '<div class="gl-skel cek-skeleton__bar cek-skeleton__bar--sm"></div>' +
      '</div>';
    setCekMessage('', false);

    lastLookup = lookup;
    fetch('api/check_order.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ lookup: lookup }),
      cache: 'no-store'
    })
      .then(function (response) {
        return response.json().then(function (data) {
          if (!response.ok || !data.ok) throw new Error(data.error || 'Gagal mencari pesanan.');
          return data;
        });
      })
      .then(function (data) {
        setCekMessage('', false);
        renderOrders(data.orders, false);
        cekRefresh.textContent = 'Status diperbarui ' + new Date().toLocaleTimeString('id-ID');
        cekRefresh.hidden = false;
        startOrderPolling();
      })
      .catch(function (error) {
        cekResults.innerHTML = '';
        setCekMessage(error.message || 'Terjadi kesalahan jaringan, coba lagi.', true);
      })
      .finally(function () {
        cekSubmit.disabled = false;
        cekSubmit.textContent = 'Cari';
      });
  });
  cekResults.addEventListener('submit', function (event) {
    var form = event.target.closest('[data-review-order]');
    if (!form) return;
    event.preventDefault();
    var submitButton = form.querySelector('[type="submit"]');
    var message = form.querySelector('[data-review-message]');
    var fields = form.querySelectorAll('[data-review-field]');
    var payload = {
      order_id: form.dataset.reviewOrder,
      whatsapp: fields[0].value,
      rating: fields[1].value,
      komentar: fields[2].value
    };
    submitButton.disabled = true;
    message.className = 'order-review__message';
    message.textContent = 'Mengirim ulasan...';
    fetch('api/submit_review.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    })
      .then(function (response) {
        return response.json().then(function (data) {
          if (!response.ok || !data.ok) throw new Error(data.error || 'Ulasan gagal dikirim.');
          return data;
        });
      })
      .then(function () { loadOrders(true); })
      .catch(function (error) {
        message.className = 'order-review__message is-error';
        message.textContent = error.message || 'Terjadi kesalahan jaringan, coba lagi.';
        submitButton.disabled = false;
      });
  });

  overlayBg.addEventListener('click', function () {
    closeItemModal();
    closeCartDrawer();
    closeCekModal();
    closeCheckoutRuleModal();
  });

  // Auto-buka modal Cek Pesanan jika ada parameter order_id di URL
  try {
    var urlParams = new URLSearchParams(window.location.search);
    var autoOrderId = urlParams.get('order_id');
    if (autoOrderId) {
      cekLookup.value = autoOrderId;
      openCekModal();
      cekForm.dispatchEvent(new Event('submit'));
    }
  } catch (e) {}

  // Auto-refresh halaman Pesan jika pesanan aktif perangkat sudah ditandai Lunas / Selesai / Ditolak oleh admin
  var activeDeviceOrderCode = <?php echo json_encode($activeDeviceOrder ? $activeDeviceOrder['order_code'] : null); ?>;
  if (activeDeviceOrderCode) {
    var activeOrderWatcher = window.setInterval(function () {
      fetch('api/check_order.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ lookup: activeDeviceOrderCode }),
        cache: 'no-store'
      })
        .then(function (response) { return response.json(); })
        .then(function (data) {
          if (!data || !data.ok || !Array.isArray(data.orders) || !data.orders.length) return;
          var current = data.orders[0];
          if (current && (current.status_pembayaran === 'Lunas' || current.status === 'Selesai' || current.status === 'Ditolak')) {
            window.clearInterval(activeOrderWatcher);
            window.location.reload();
          }
        })
        .catch(function () {});
    }, 8000);
  }
  // Polesan visual Rough Notation pada header Menu Unggulan
  var sawTitleEl = document.getElementById('sawTitleRough');
  var sawCountEl = document.getElementById('sawCountRough');
  if (sawTitleEl && window.RoughNotation && typeof window.RoughNotation.annotate === 'function') {
    var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var annotations = [
      window.RoughNotation.annotate(sawTitleEl, {
        type: 'underline',
        color: '#3E7A4F',
        strokeWidth: 2.5,
        padding: 3,
        iterations: 2,
        animate: !reducedMotion,
        animationDuration: 680
      })
    ];
    if (sawCountEl) {
      annotations.push(
        window.RoughNotation.annotate(sawCountEl, {
          type: 'highlight',
          color: 'rgba(207, 226, 212, 0.72)',
          padding: [2, 7],
          iterations: 1,
          animate: !reducedMotion,
          animationDuration: 520
        })
      );
    }
    var runRoughNotation = function () {
      if (typeof window.RoughNotation.annotationGroup === 'function') {
        window.RoughNotation.annotationGroup(annotations).show();
      } else {
        annotations.forEach(function (a) { a.show(); });
      }
    };
    if ('IntersectionObserver' in window) {
      var roughObs = new IntersectionObserver(function (entries) {
        if (entries.some(function (entry) { return entry.isIntersecting; })) {
          roughObs.disconnect();
          window.setTimeout(runRoughNotation, 180);
        }
      }, { threshold: 0.25 });
      roughObs.observe(sawTitleEl);
    } else {
      window.setTimeout(runRoughNotation, 180);
    }
  }
  var pesanNoticeModal = document.getElementById('pesanNoticeModal');
  var pesanNoticeTitle = document.getElementById('pesanNoticeTitle');
  var pesanNoticeText = document.getElementById('pesanNoticeText');
  var pesanNoticeClose = document.getElementById('pesanNoticeClose');
  var pesanNoticeOk = document.getElementById('pesanNoticeOk');

  function showPesanNotice(title, message) {
    if (!pesanNoticeModal) return;
    if (pesanNoticeTitle) pesanNoticeTitle.textContent = title || 'Pemberitahuan';
    if (pesanNoticeText) pesanNoticeText.textContent = message || '';
    pesanNoticeModal.hidden = false;
    openOverlay();
    if (pesanNoticeOk) pesanNoticeOk.focus();
  }
  function closePesanNotice() {
    if (!pesanNoticeModal || pesanNoticeModal.hidden) return;
    pesanNoticeModal.hidden = true;
    closeOverlayIfNothingOpen();
  }
  if (pesanNoticeClose) pesanNoticeClose.addEventListener('click', closePesanNotice);
  if (pesanNoticeOk) pesanNoticeOk.addEventListener('click', closePesanNotice);

  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') return;
    if (pesanNoticeModal && !pesanNoticeModal.hidden) { closePesanNotice(); return; }
    if (checkoutRuleModal && !checkoutRuleModal.hidden) { closeCheckoutRuleModal(); return; }
    if (cekModal && !cekModal.hidden) { closeCekModal(); return; }
    if (itemModal && itemModal.classList.contains('is-open')) { closeItemModal(); return; }
    if (cartDrawer && cartDrawer.classList.contains('is-open')) { closeCartDrawer(); return; }
    closeStoreClosedNotice();
  });
});
</script>
</body>
</html>