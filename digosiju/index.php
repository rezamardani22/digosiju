<?php
require 'config/database.php';
require 'config/helpers.php';

$products = $conn->query('SELECT p.*, c.name category FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.active=1 ORDER BY p.id DESC');
$reviews  = $conn->query('SELECT t.rating, t.message, t.created_at, u.name FROM testimonials t LEFT JOIN users u ON u.id=t.user_id WHERE t.active=1 ORDER BY t.created_at DESC LIMIT 12');
$reviewMsg = $_SESSION['review_message'] ?? ''; unset($_SESSION['review_message']);

$me         = $_SESSION['user'] ?? null;
$isCustomer = $me && ($me['role'] ?? '') === 'customer';
$cartCount  = cart_count();
?><!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Digosiju - Dimsum Goreng Isi Keju</title>
<link rel="icon" type="image/png" href="uploads/logo-digosiju.png">
<link rel="stylesheet" href="assets/css/style.css?v=<?= asset_v() ?>"></head>
<body class="<?= $isCustomer ? 'customer-home' : '' ?>">

<nav class="nav">
  <a class="brand" href="index.php"><img src="uploads/logo-digosiju.png" alt="Logo Digosiju"><span>Digosiju</span></a>
  <div class="navlinks">
    <a href="#produk">Produk</a><a href="#ulasan">Ulasan</a><a href="#kontak">Kontak</a>
    <a href="customer/cart.php">Keranjang<span class="cart-badge" id="cartBadge"<?= $cartCount ? '' : ' hidden' ?>><?= $cartCount ?></span></a>
    <?php if ($me): ?>
      <a href="customer/orders.php">Pesanan</a><a href="customer/profile.php">Profil</a>
      <?php if (($me['role'] ?? '') === 'admin'): ?><a href="admin/index.php">Admin</a><?php endif; ?>
      <a href="customer/logout.php">Logout</a>
    <?php else: ?><a href="customer/login.php">Login</a><?php endif; ?>
  </div>
</nav>

<div class="container">
  <section class="hero">
    <div class="hero-badge">✨ PO Digosiju • Fresh dibuat setelah dipesan</div>
    <h1>Dimsum Goreng Isi Keju 🧀</h1>
    <p>Camilan gurih dan renyah dari Digosiju. Pesan dengan mudah melalui website.</p>
    <a class="btn" href="#produk">Lihat Produk</a>
  </section>

  <h2 id="produk">Produk Kami</h2>
  <div class="product-carousel">
    <button class="carousel-btn" type="button" id="productPrev" aria-label="Produk sebelumnya">&#8249;</button>
    <div class="product-track" id="productTrack">
      <?php while ($p = $products->fetch_assoc()): $img = product_img($p); ?>
      <div class="card product-card">
        <div class="product-img"><?php if ($img): ?><img src="uploads/<?= e($img) ?>" alt="<?= e($p['name']) ?>" loading="lazy"><?php else: ?>Foto Produk<?php endif; ?></div>
        <h3><?= e($p['name']) ?></h3>
        <p><?= e($p['description']) ?></p>
        <div class="price"><?= rupiah($p['price']) ?></div>
        <p>Stok: <?= (int)$p['stock'] ?></p>
        <?php if ((int)$p['stock'] > 0): ?>
          <a class="btn js-add" data-id="<?= (int)$p['id'] ?>" href="customer/add_cart.php?id=<?= (int)$p['id'] ?>">+ Tambah ke Keranjang</a>
        <?php else: ?><span class="btn secondary disabled">Stok Habis</span><?php endif; ?>
      </div>
      <?php endwhile; ?>
    </div>
    <button class="carousel-btn" type="button" id="productNext" aria-label="Produk berikutnya">&#8250;</button>
  </div>

  <section id="ulasan" class="reviews-section">
    <div class="reviews-heading"><div><p class="eyebrow">CERITA PELANGGAN</p><h2>Ulasan Pelanggan ⭐</h2><p class="reviews-intro">Pendapat pelanggan membantu Digosiju menjadi lebih baik.</p></div></div>
    <?php if ($reviewMsg): ?><div class="alert"><?= e($reviewMsg) ?></div><?php endif; ?>
    <div class="reviews-grid">
      <div class="review-list">
        <?php if ($reviews->num_rows): while ($r = $reviews->fetch_assoc()): $rt = max(0, min(5, (int)$r['rating'])); $who = $r['name'] ?: 'Pelanggan Digosiju'; ?>
        <article class="review-card">
          <div class="review-stars"><?= str_repeat('★', $rt) . str_repeat('☆', 5 - $rt) ?></div>
          <p><?= nl2br(e($r['message'])) ?></p>
          <div class="review-author"><span class="review-avatar"><?= e(mb_strtoupper(mb_substr($who, 0, 1))) ?></span>
            <div><strong><?= e($who) ?></strong><small><?= date('d M Y', strtotime($r['created_at'])) ?></small></div></div>
        </article>
        <?php endwhile; else: ?><div class="review-empty">Belum ada ulasan. Jadilah pelanggan pertama yang berbagi pengalaman!</div><?php endif; ?>
      </div>
      <div class="review-form-card"><h3>Tulis Ulasanmu</h3><p>Bagikan pengalamanmu setelah mencoba Digosiju.</p>
        <?php if ($isCustomer): ?>
        <form class="review-form" method="post" action="customer/submit_testimonial.php"><?= csrf_field() ?>
          <label for="rating">Rating</label>
          <select id="rating" name="rating" required>
            <option value="">Pilih rating</option>
            <option value="5">★★★★★ — Sangat puas</option><option value="4">★★★★☆ — Puas</option><option value="3">★★★☆☆ — Cukup</option>
            <option value="2">★★☆☆☆ — Kurang puas</option><option value="1">★☆☆☆☆ — Tidak puas</option>
          </select>
          <label for="review-message">Ulasan</label>
          <textarea id="review-message" name="message" rows="4" minlength="5" maxlength="1000" placeholder="Ceritakan pengalamanmu..." required></textarea>
          <button class="btn" type="submit">Kirim Ulasan</button>
        </form>
        <?php elseif (!$me): ?>
          <p class="review-login-note">Silakan login sebagai pelanggan untuk menulis ulasan.</p><a class="btn" href="customer/login.php">Login untuk Mengulas</a>
        <?php else: ?><p class="review-login-note">Akun admin digunakan untuk mengelola ulasan pelanggan.</p><?php endif; ?>
      </div>
    </div>
  </section>

  <section id="kontak" class="contact-simple">
    <h2>Hubungi Kami</h2>
    <div class="contact-simple-card">
      <ul class="contact-list">
        <li><?= e(STORE_HOURS) ?></li>
        <li><?= e(STORE_ADDRESS) ?></li>
        <li><a href="mailto:<?= e(STORE_EMAIL) ?>"><?= e(STORE_EMAIL) ?></a></li>
        <?php if (STORE_INSTAGRAM): ?><li><a href="https://instagram.com/<?= e(STORE_INSTAGRAM) ?>" target="_blank" rel="noopener">@<?= e(STORE_INSTAGRAM) ?></a></li><?php endif; ?>
      </ul>
      <div class="contact-btns">
        <?php foreach (CONTACT_PERSONS as $cp): ?>
        <a class="btn" href="https://wa.me/<?= e($cp['wa']) ?>?text=<?= rawurlencode('Halo ' . $cp['name'] . ', saya ingin bertanya tentang Digosiju') ?>" target="_blank" rel="noopener"><?= e($cp['name']) ?></a>
        <?php endforeach; ?>
      </div>
      <div class="contact-map">
        <iframe title="Lokasi Digosiju" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen
          src="https://www.google.com/maps?q=<?= rawurlencode(STORE_ADDRESS) ?>&amp;output=embed"></iframe>
      </div>
      <div class="contact-btns">
        <a class="btn secondary" href="https://www.google.com/maps/search/?api=1&amp;query=<?= rawurlencode(STORE_ADDRESS) ?>" target="_blank" rel="noopener">📍 Buka di Google Maps</a>
        <a class="btn secondary" href="https://www.google.com/maps/dir/?api=1&amp;destination=<?= rawurlencode(STORE_ADDRESS) ?>" target="_blank" rel="noopener">🧭 Petunjuk Arah</a>
      </div>
    </div>
  </section>

  <a class="wa-float" href="https://wa.me/<?= e(CONTACT_PERSONS[0]['wa']) ?>?text=<?= rawurlencode('Halo Digosiju, saya ingin bertanya') ?>" target="_blank" rel="noopener" aria-label="Chat WhatsApp">💬</a>
</div>

<div class="toast-wrap" id="toastWrap" aria-live="polite"></div>
<footer class="footer">© <?= date('Y') ?> Digosiju — UMKM Dimsum Goreng Isi Keju</footer>
<script>window.DGS = {csrf: <?= json_encode(csrf_token()) ?>, root: ''};</script>
<script src="assets/js/app.js?v=<?= asset_v() ?>"></script>
<script>
(function () {
  var track = document.getElementById('productTrack'), prev = document.getElementById('productPrev'), next = document.getElementById('productNext');
  if (!track || !prev || !next) return;
  var step = function () { return Math.max(track.clientWidth * 0.8, 260); };
  prev.addEventListener('click', function () { track.scrollBy({left: -step(), behavior: 'smooth'}); });
  next.addEventListener('click', function () { track.scrollBy({left: step(), behavior: 'smooth'}); });
})();
</script>
</body></html>
