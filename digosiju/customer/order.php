<?php
require '../config/database.php';
require '../config/helpers.php';
$user = require_login();

$o = get_order($conn, (int)($_GET['id'] ?? 0));
if (!$o) { flash('Pesanan tidak ditemukan.', 'bad'); redirect('orders.php'); }
$items = order_items($conn, (int)$o['id']);
$logs  = $conn->query('SELECT * FROM order_status_logs WHERE order_id=' . (int)$o['id'] . ' ORDER BY id DESC')->fetch_all(MYSQLI_ASSOC);

$code = order_code($o);
$delivery = is_delivery($o);
$cod = is_cod($o);
$cancelled = $o['status'] === 'cancelled';
$paid = $o['payment_status'] === 'paid';
[$payLabel, $payCls] = pay_state($o);
$subtotal = 0; foreach ($items as $it) $subtotal += $it['subtotal'];

/* ---- stepper ---- */
$st = $o['status'];
$after = fn(array $list) => in_array($st, $list, true);
$steps = [
  ['Pesanan dibuat', true, ''],
  [$cod ? 'Dikonfirmasi' : 'Pembayaran', $cod ? !($st === 'pending') : $paid, (!$cod && has_proof($o) && !$paid) ? 'Menunggu verifikasi' : ''],
  ['Diproses', $after(['processing', 'ready', 'shipped', 'completed']), ''],
  [$delivery ? 'Dikirim' : 'Siap diambil', $delivery ? $after(['shipped', 'completed']) : $after(['ready', 'shipped', 'completed']), ''],
  ['Selesai', $st === 'completed', ''],
];
$cur = null; foreach ($steps as $k => $s) { if (!$s[1]) { $cur = $k; break; } }

$canCancel = !$cancelled && $st === 'pending' && !$paid && !has_proof($o);
$canPay = !$cancelled && !$cod && !$paid;
$pi = PAY_INFO[$o['payment_method']] ?? null;
$wa = 'https://wa.me/' . STORE_WA . '?text=' . rawurlencode('Halo Digosiju, saya ingin menanyakan pesanan ' . $code);

shop_head('Pesanan ' . $code);
?>
<a class="back-link" href="orders.php">← Semua pesanan</a>
<div class="order-head">
  <div>
    <h1 class="page-title" style="margin:0"><?= e($code) ?></h1>
    <div class="muted"><?= date('d M Y, H:i', strtotime($o['created_at'])) ?> • <?= $delivery ? 'Diantar' : 'Ambil sendiri' ?> • <?= e($o['payment_method']) ?></div>
  </div>
  <div class="badges"><span class="badge st-<?= e($st) ?>"><?= e(status_label($st, $delivery)) ?></span><span class="badge pay-<?= $payCls ?>"><?= e($payLabel) ?></span></div>
</div>

<?php if (!empty($_GET['new'])): ?>
  <div class="alert flash-ok">✅ Pesanan berhasil dibuat.
    <?= $cod ? 'Siapkan uang pas saat pesanan diterima.' : 'Selesaikan pembayaran lalu unggah bukti bayar di bawah.' ?></div>
<?php endif; ?>

<?php if ($cancelled): ?>
  <div class="alert flash-bad">Pesanan ini dibatalkan. Stok produk sudah dikembalikan.</div>
<?php else: ?>
<ol class="stepper">
  <?php foreach ($steps as $k => $s): $cls = $s[1] ? 'done' : ($k === $cur ? 'current' : ''); ?>
    <li class="<?= $cls ?>"><span class="dot"><?= $s[1] ? '✓' : $k + 1 ?></span><span class="lbl2"><?= e($s[0]) ?><?php if ($s[2]): ?><small><?= e($s[2]) ?></small><?php endif; ?></span></li>
  <?php endforeach; ?>
</ol>
<?php endif; ?>

<div class="cart-layout">
 <div class="stack">

  <?php if (receipt_ready($o)): ?>
  <section class="panel receipt-ok" id="bukti-pesanan">
    <div class="ok-ico">✓</div>
    <div>
      <h3>Pesanan Terpesan</h3>
      <p class="muted"><?php if ($paid): ?>Pembayaran sudah diterima. Pesananmu masuk antrean produksi.
        <?php elseif ($cod): ?>Pesananmu tercatat dan akan dikonfirmasi admin. Bayar saat pesanan diterima.
        <?php else: ?>Bukti pembayaran sudah kami terima dan sedang diverifikasi admin. Pesananmu sudah tercatat.<?php endif; ?></p>
      <div class="receipt-meta"><span>No. pesanan <b><?= e($code) ?></b></span><span>Total <b><?= rupiah($o['total']) ?></b></span></div>
      <a class="btn" href="receipt.php?id=<?= $o['id'] ?>" target="_blank">🧾 Lihat / Cetak Bukti Pesanan</a>
    </div>
  </section>
  <?php endif; ?>

  <?php if ($canPay): ?>
  <section class="panel" id="bayar">
    <h3 class="sec-title" style="margin-top:0">Pembayaran</h3>
    <div class="pay-box">
      <div class="muted small">Total yang harus dibayar</div>
      <div class="pay-amount"><?= rupiah($o['total']) ?>
        <button type="button" class="copy-btn" data-copy="<?= (int)$o['total'] ?>">Salin</button></div>
      <?php if ($pi): ?>
        <div class="pay-to"><b><?= e($pi['title']) ?></b>
        <?php if ($pi['number']): ?><div class="pay-num"><?= e($pi['number']) ?> <button type="button" class="copy-btn" data-copy="<?= e($pi['number']) ?>">Salin</button></div><?php endif; ?>
        <div class="muted"><?= e($pi['holder']) ?></div>
        <?php if ($o['payment_method'] === 'QRIS' && is_file(__DIR__ . '/../' . QRIS_IMAGE)): ?>
          <a class="qris-link" href="../<?= e(QRIS_IMAGE) ?>" target="_blank" rel="noopener"><img class="qris" src="../<?= e(QRIS_IMAGE) ?>" alt="QRIS Digosiju"></a>
          <div class="muted small">Scan dengan GoPay, BCA, Mandiri, BNI, BRI, DANA, atau aplikasi pembayaran QRIS lainnya. Ketuk gambar untuk memperbesar.</div>
          <a class="btn secondary qris-dl" href="../<?= e(QRIS_IMAGE) ?>" download="QRIS-Digosiju.png">⬇ Simpan QRIS</a><?php endif; ?></div>
      <?php endif; ?>
    </div>

    <?php if (has_proof($o)): ?>
      <div class="proof-state"><b>⏳ Bukti pembayaran terkirim</b>
        <span class="muted"><?= date('d M Y, H:i', strtotime($o['payment_proof_at'])) ?> — menunggu verifikasi admin.</span>
        <?php if (preg_match('/\.(jpe?g|png|webp)$/i', $o['payment_proof'])): ?><a href="proof.php?id=<?= $o['id'] ?>" target="_blank"><img class="proof-thumb" src="proof.php?id=<?= $o['id'] ?>" alt="Bukti pembayaran"></a>
        <?php else: ?><a class="btn secondary" href="proof.php?id=<?= $o['id'] ?>" target="_blank">Buka bukti (PDF)</a><?php endif; ?>
      </div>
    <?php endif; ?>

    <form method="post" action="upload_proof.php" enctype="multipart/form-data" class="proof-form">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>">
      <label class="lbl"><?= has_proof($o) ? 'Ganti bukti pembayaran' : 'Unggah bukti pembayaran' ?> <span class="muted">(JPG/PNG/WEBP/PDF, maks 3 MB)</span></label>
      <label class="dropzone" id="drop"><input type="file" name="proof" id="proofFile" accept="image/jpeg,image/png,image/webp,application/pdf" required>
        <span id="dropText">📎 Pilih file atau foto bukti transfer</span><img id="proofPreview" alt="" hidden></label>
      <button class="btn block">Kirim Bukti Pembayaran</button>
    </form>
  </section>
  <?php elseif ($cod && !$cancelled && !$paid): ?>
  <section class="panel"><h3 class="sec-title" style="margin-top:0">Pembayaran di tempat</h3>
    <p class="muted">Siapkan <b><?= rupiah($o['total']) ?></b> <?= $delivery ? 'untuk kurir saat pesanan sampai' : 'saat mengambil pesanan' ?>. Tidak perlu unggah bukti.</p></section>
  <?php elseif ($paid): ?>
  <section class="panel"><h3 class="sec-title" style="margin-top:0">Pembayaran</h3>
    <p>✅ Lunas<?= $o['paid_at'] ? ' pada ' . date('d M Y, H:i', strtotime($o['paid_at'])) : '' ?>.</p>
    <?php if (has_proof($o)): ?><a class="btn secondary" href="proof.php?id=<?= $o['id'] ?>" target="_blank">Lihat bukti pembayaran</a><?php endif; ?></section>
  <?php endif; ?>

  <?php if ($delivery && !$cancelled): ?>
  <section class="panel">
    <h3 class="sec-title" style="margin-top:0">Pengiriman</h3>
    <p class="muted" style="margin:0 0 8px">📍 <?= nl2br(e($o['address'])) ?></p>
    <?php if ($o['courier_name']): ?>
      <div class="courier-card"><div class="courier-ava">🛵</div><div><b><?= e($o['courier_name']) ?></b><div class="muted small">Kurir Digosiju<?= $o['courier_phone'] ? ' • ' . e($o['courier_phone']) : '' ?></div></div></div>
    <?php else: ?><p class="muted small">Kurir akan ditugaskan setelah pesanan siap dikirim.</p><?php endif; ?>
    <div class="btn-row">
      <?php if ($o['courier_name'] || $st === 'shipped'): ?><a class="btn" href="track.php?id=<?= $o['id'] ?>">🗺 Cek Lokasi Kurir</a><?php endif; ?>
      <?php if ($o['courier_phone']): ?><a class="btn secondary" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $o['courier_phone'])) ?>">📞 Telepon Kurir</a><?php endif; ?>
    </div>
  </section>
  <?php endif; ?>

  <section class="panel">
    <h3 class="sec-title" style="margin-top:0">Riwayat Status</h3>
    <ul class="log-list"><?php foreach ($logs as $l): ?>
      <li><span class="log-time"><?= date('d M, H:i', strtotime($l['created_at'])) ?></span><span><?= e($l['note'] ?: status_label($l['status'], $delivery)) ?></span></li>
    <?php endforeach; ?></ul>
  </section>
 </div>

 <aside class="panel summary">
  <h3>Rincian Pesanan</h3>
  <?php foreach ($items as $it): ?><div class="sum-item"><span><?= (int)$it['qty'] ?>× <?= e($it['name']) ?></span><b><?= rupiah($it['subtotal']) ?></b></div><?php endforeach; ?>
  <hr>
  <div class="sum-row"><span>Subtotal</span><b><?= rupiah($subtotal) ?></b></div>
  <?php if ($o['discount'] > 0): ?><div class="sum-row disc"><span>Voucher <?= e($o['voucher_code']) ?></span><b>− <?= rupiah($o['discount']) ?></b></div><?php endif; ?>
  <div class="sum-row"><span>Ongkir</span><b><?= rupiah($o['delivery_cost']) ?></b></div>
  <div class="sum-row total"><span>Total</span><b><?= rupiah($o['total']) ?></b></div>
  <?php if ($o['note']): ?><div class="note-box"><b>Catatan:</b> <?= e($o['note']) ?></div><?php endif; ?>
  <div class="side-actions">
    <?php if (!$cancelled): ?>
    <form method="post" action="reorder.php"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>"><button class="btn secondary block">🔁 Pesan Lagi</button></form>
    <?php endif; ?>
    <a class="btn secondary block" href="<?= e($wa) ?>" target="_blank" rel="noopener">💬 Chat Admin (WhatsApp)</a>
    <?php if ($canCancel): ?>
    <form method="post" action="cancel_order.php" onsubmit="return confirm('Batalkan pesanan ini?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>"><button class="link-danger">Batalkan pesanan</button></form>
    <?php endif; ?>
  </div>
 </aside>
</div>
<?php
$js = '<script>
document.querySelectorAll(".copy-btn").forEach(function(b){b.addEventListener("click",function(){
  var t=b.dataset.copy;(navigator.clipboard?navigator.clipboard.writeText(t):Promise.reject()).then(function(){toast("Tersalin: "+t)},function(){toast("Gagal menyalin","bad")});});});
var pf=document.getElementById("proofFile");
if(pf){pf.addEventListener("change",function(){
  var f=pf.files[0],pv=document.getElementById("proofPreview"),tx=document.getElementById("dropText");
  if(!f)return;
  if(f.size>' . MAX_PROOF_BYTES . '){toast("Ukuran file maksimal 3 MB","bad");pf.value="";return;}
  tx.textContent="📎 "+f.name;
  if(f.type.indexOf("image/")===0){pv.src=URL.createObjectURL(f);pv.hidden=false;}else{pv.hidden=true;}
});}
</script>';
shop_foot('../', $js);
