<?php
require '../config/database.php';
require '../config/helpers.php';

$c = cart_load($conn);
$items = $c['items']; $subtotal = $c['subtotal'];
if ($c['changed']) flash('Beberapa jumlah disesuaikan dengan stok terbaru.', 'info');

$voucher = ['ok' => false, 'discount' => 0, 'code' => '', 'msg' => ''];
if (!empty($_SESSION['voucher'])) {
    $voucher = voucher_calc($conn, (float)$subtotal, $_SESSION['voucher']);
    if (!$voucher['ok']) { unset($_SESSION['voucher']); flash($voucher['msg'], 'bad'); }
}
$total = $subtotal - $voucher['discount'];

shop_head('Keranjang');
?>
<h1 class="page-title">Keranjang Belanja</h1>
<?php if (!$items): ?>
  <div class="empty-state"><div class="empty-ico">🛒</div><h2>Keranjang masih kosong</h2>
    <p>Yuk pilih dimsum favoritmu dulu.</p><a class="btn" href="../index.php#produk">Mulai Belanja</a></div>
<?php else: ?>
<div class="cart-layout">
  <section class="panel cart-list">
    <?php foreach ($items as $i): $img = product_img($i); ?>
    <article class="cart-row">
      <div class="cart-thumb"><?php if ($img): ?><img src="../uploads/<?= e($img) ?>" alt="<?= e($i['name']) ?>"><?php else: ?>🥟<?php endif; ?></div>
      <div class="cart-info">
        <h3><?= e($i['name']) ?></h3>
        <div class="muted"><?= rupiah($i['price']) ?> / pcs</div>
        <?php if ($i['qty'] >= $i['stock']): ?><div class="stock-note">Maksimal stok tersedia (<?= (int)$i['stock'] ?>)</div><?php endif; ?>
      </div>
      <div class="cart-side">
        <div class="qty-ctrl" role="group" aria-label="Jumlah <?= e($i['name']) ?>">
          <form method="post" action="cart_update.php"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $i['id'] ?>"><input type="hidden" name="action" value="dec">
            <button class="qty-btn" aria-label="Kurangi" title="Kurangi">−</button></form>
          <span class="qty-num"><?= (int)$i['qty'] ?></span>
          <form method="post" action="cart_update.php"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $i['id'] ?>"><input type="hidden" name="action" value="inc">
            <button class="qty-btn" aria-label="Tambah" title="Tambah" <?= $i['qty'] >= $i['stock'] ? 'disabled' : '' ?>>+</button></form>
        </div>
        <div class="cart-sub"><?= rupiah($i['subtotal']) ?></div>
        <form method="post" action="cart_update.php"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $i['id'] ?>"><input type="hidden" name="action" value="remove">
          <button class="link-danger" onclick="return confirm('Hapus <?= e(addslashes($i['name'])) ?> dari keranjang?')">🗑 Hapus</button></form>
      </div>
    </article>
    <?php endforeach; ?>
    <div class="cart-actions">
      <a class="btn secondary" href="../index.php#produk">+ Tambah produk lain</a>
      <form method="post" action="cart_update.php" onsubmit="return confirm('Kosongkan seluruh keranjang?')"><?= csrf_field() ?><input type="hidden" name="action" value="clear"><button class="link-danger">Kosongkan keranjang</button></form>
    </div>
  </section>

  <aside class="panel summary">
    <h3>Ringkasan</h3>
    <div class="sum-row"><span>Subtotal (<?= cart_count() ?> pcs)</span><b><?= rupiah($subtotal) ?></b></div>
    <?php if ($voucher['ok']): ?>
      <div class="sum-row disc"><span>Voucher <?= e($voucher['code']) ?></span><b>− <?= rupiah($voucher['discount']) ?></b></div>
    <?php endif; ?>
    <div class="sum-row muted"><span>Ongkir</span><span>dihitung saat checkout</span></div>
    <div class="sum-row total"><span>Total</span><b><?= rupiah($total) ?></b></div>

    <?php if ($voucher['ok']): ?>
      <form method="post" action="cart_update.php" class="voucher-ok"><?= csrf_field() ?><input type="hidden" name="action" value="voucher_remove">
        <span>🎟 <?= e($voucher['code']) ?> terpasang</span><button class="link-danger">Lepas</button></form>
    <?php else: ?>
      <form method="post" action="cart_update.php" class="voucher-form"><?= csrf_field() ?><input type="hidden" name="action" value="voucher">
        <input name="code" placeholder="Kode voucher" maxlength="30" autocomplete="off"><button class="btn secondary">Pakai</button></form>
    <?php endif; ?>
    <a class="btn block" href="checkout.php">Lanjut ke Checkout →</a>
  </aside>
</div>
<?php endif; ?>
<?php shop_foot(); ?>
