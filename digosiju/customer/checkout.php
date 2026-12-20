<?php
require '../config/database.php';
require '../config/helpers.php';
$user = require_login();

$c = cart_load($conn);
$items = $c['items']; $subtotal = $c['subtotal'];
if (!$items) { flash('Keranjang masih kosong.', 'info'); redirect('cart.php'); }

$voucher = voucher_calc($conn, (float)$subtotal, $_SESSION['voucher'] ?? '');
if (!$voucher['ok'] && !empty($_SESSION['voucher'])) { unset($_SESSION['voucher']); flash($voucher['msg'], 'bad'); }
$discount = $voucher['ok'] ? $voucher['discount'] : 0;

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $method   = $_POST['payment'] ?? '';
    $delivery = $_POST['delivery'] ?? '';
    $address  = trim($_POST['address'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $note     = mb_substr(trim($_POST['note'] ?? ''), 0, 300);
    $lat = is_numeric($_POST['dest_lat'] ?? '') ? (float)$_POST['dest_lat'] : null;
    $lng = is_numeric($_POST['dest_lng'] ?? '') ? (float)$_POST['dest_lng'] : null;
    if ($lat === null || $lng === null || abs($lat) > 90 || abs($lng) > 180) { $lat = $lng = null; }

    if (!in_array($method, PAYMENT_METHODS, true) || !in_array($delivery, DELIVERY_METHODS, true)) $err = 'Metode pembayaran atau pengiriman tidak valid.';
    elseif ($delivery === 'Antar' && mb_strlen($address) < 8) $err = 'Alamat pengiriman wajib diisi lengkap.';
    elseif (!valid_phone($phone)) $err = 'Nomor HP/WhatsApp tidak valid (agar kurir bisa menghubungi).';

    if (!$err) {
        $dc = $delivery === 'Antar' ? DELIVERY_COST : 0;
        $grand = $subtotal - $discount + $dc;
        if ($delivery === 'Pickup') { $lat = $lng = null; $address = 'Ambil sendiri (pickup)'; }   // abaikan alamat tersembunyi di form
        $vcode = $voucher['ok'] ? $voucher['code'] : null;
        $uid = (int)$user['id'];
        $conn->begin_transaction();
        try {
            $s = $conn->prepare('INSERT INTO orders(user_id,total,payment_method,delivery_method,delivery_cost,address,note,discount,voucher_code,dest_lat,dest_lng) VALUES(?,?,?,?,?,?,?,?,?,?,?)');
            $s->bind_param('idssdssdsdd', $uid, $grand, $method, $delivery, $dc, $address, $note, $discount, $vcode, $lat, $lng);
            $s->execute();
            $oid = $conn->insert_id;

            $it  = $conn->prepare('INSERT INTO order_items(order_id,product_id,qty,price,subtotal) VALUES(?,?,?,?,?)');
            $up  = $conn->prepare('UPDATE products SET stock=stock-? WHERE id=? AND stock>=? AND active=1');
            $log = $conn->prepare("INSERT INTO stock_logs(product_id,type,qty,note) VALUES(?,'out',?,?)");
            $lnote = 'Penjualan #' . $oid;
            foreach ($items as $p) {
                $pid = (int)$p['id']; $q = (int)$p['qty'];
                $up->bind_param('iii', $q, $pid, $q); $up->execute();
                if ($up->affected_rows < 1) throw new Exception('Stok "' . $p['name'] . '" tidak mencukupi. Silakan periksa keranjang.');
                $it->bind_param('iiidd', $oid, $pid, $q, $p['price'], $p['subtotal']); $it->execute();
                $log->bind_param('iis', $pid, $q, $lnote); $log->execute();
            }
            $pay = $conn->prepare("INSERT INTO payments(order_id,method,amount,status) VALUES(?,?,?,'pending')");
            $pay->bind_param('isd', $oid, $method, $grand); $pay->execute();

            // simpan HP (dan alamat bila profil masih kosong)
            $u2 = $conn->prepare('UPDATE users SET phone=?, address=IF(address IS NULL OR address=\'\', ?, address) WHERE id=?');
            $addrSave = $delivery === 'Antar' ? $address : '';
            $u2->bind_param('ssi', $phone, $addrSave, $uid); $u2->execute();

            order_log($conn, $oid, 'pending', 'Pesanan dibuat');
            $conn->commit();
            $_SESSION['user']['phone'] = $phone;
            if (empty($_SESSION['user']['address']) && $addrSave) $_SESSION['user']['address'] = $addrSave;
            unset($_SESSION['cart'], $_SESSION['voucher']);
            redirect('order.php?id=' . $oid . '&new=1');
        } catch (Throwable $e) {
            $conn->rollback();
            $err = $e->getMessage();
        }
    }
}

$total0 = $subtotal - $discount;
shop_head('Checkout');
?>
<h1 class="page-title">Checkout</h1>
<?php if ($err): ?><div class="alert flash-bad"><?= e($err) ?></div><?php endif; ?>
<form method="post" class="cart-layout" id="checkoutForm">
  <?= csrf_field() ?>
  <section class="panel">
    <h3 class="sec-title">1. Pengiriman</h3>
    <div class="choice-grid">
      <label class="choice"><input type="radio" name="delivery" value="Antar" <?= (($_POST['delivery'] ?? 'Antar') === 'Antar') ? 'checked' : '' ?>><span><b>🛵 Diantar kurir</b><small>Ongkir <?= rupiah(DELIVERY_COST) ?> • bisa dilacak</small></span></label>
      <label class="choice"><input type="radio" name="delivery" value="Pickup" <?= (($_POST['delivery'] ?? '') === 'Pickup') ? 'checked' : '' ?>><span><b>🏪 Ambil sendiri</b><small>Gratis ongkir</small></span></label>
    </div>

    <div id="addrBox">
      <label class="lbl" for="address">Alamat pengiriman</label>
      <textarea id="address" name="address" rows="3" placeholder="Nama jalan, nomor rumah, RT/RW, patokan"><?= e($_POST['address'] ?? ($user['address'] ?? '')) ?></textarea>
      <div class="pin-row">
        <button type="button" class="btn secondary" id="pinBtn">📍 Tandai lokasi saya di peta</button>
        <span class="muted" id="pinStatus"><?= (!empty($_POST['dest_lat'])) ? 'Lokasi tersimpan ✓' : 'Opsional — membantu kurir menemukan rumahmu.' ?></span>
      </div>
      <input type="hidden" name="dest_lat" id="dest_lat" value="<?= e($_POST['dest_lat'] ?? '') ?>">
      <input type="hidden" name="dest_lng" id="dest_lng" value="<?= e($_POST['dest_lng'] ?? '') ?>">
    </div>

    <label class="lbl" for="phone">No. HP / WhatsApp</label>
    <input id="phone" name="phone" inputmode="tel" placeholder="08xxxxxxxxxx" value="<?= e($_POST['phone'] ?? ($user['phone'] ?? '')) ?>" required>

    <label class="lbl" for="note">Catatan pesanan <span class="muted">(opsional)</span></label>
    <input id="note" name="note" maxlength="300" placeholder="Mis. dimsum dikirim dalam keadaan frozen / sambal dipisah" value="<?= e($_POST['note'] ?? '') ?>">

    <h3 class="sec-title">2. Pembayaran</h3>
    <div class="choice-grid">
      <?php $pm = $_POST['payment'] ?? 'Transfer Bank'; foreach ([['Transfer Bank','🏦','Transfer BCA'],['QRIS','📱','Scan QRIS'],['DANA','💙','E-wallet DANA'],['COD','💵','Bayar di tempat']] as [$v,$ic,$sub]): ?>
      <label class="choice"><input type="radio" name="payment" value="<?= $v ?>" <?= $pm === $v ? 'checked' : '' ?>><span><b><?= $ic ?> <?= e($v) ?></b><small><?= $sub ?></small></span></label>
      <?php endforeach; ?>
    </div>
    <p class="muted small" id="payHint">Setelah pesanan dibuat, kamu akan melihat detail pembayaran dan bisa mengunggah bukti bayar.</p>
  </section>

  <aside class="panel summary">
    <h3>Pesananmu</h3>
    <?php foreach ($items as $i): ?>
      <div class="sum-item"><span><?= (int)$i['qty'] ?>× <?= e($i['name']) ?></span><b><?= rupiah($i['subtotal']) ?></b></div>
    <?php endforeach; ?>
    <hr>
    <div class="sum-row"><span>Subtotal</span><b><?= rupiah($subtotal) ?></b></div>
    <?php if ($discount): ?><div class="sum-row disc"><span>Voucher <?= e($voucher['code']) ?></span><b>− <?= rupiah($discount) ?></b></div><?php endif; ?>
    <div class="sum-row"><span>Ongkir</span><b id="shipAmt"><?= rupiah(DELIVERY_COST) ?></b></div>
    <div class="sum-row total"><span>Total</span><b id="grandAmt"><?= rupiah($total0 + DELIVERY_COST) ?></b></div>
    <button class="btn block" type="submit">Buat Pesanan</button>
    <a class="back-link" href="cart.php">← Ubah keranjang</a>
  </aside>
</form>
<?php
$js = '<script>
(function(){
  var base=' . (int)$total0 . ',ship=' . (int)DELIVERY_COST . ';
  var f=document.getElementById("checkoutForm"),fmt=function(n){return "Rp "+n.toLocaleString("id-ID");};
  function upd(){
    var d=f.delivery.value==="Antar";
    document.getElementById("addrBox").style.display=d?"block":"none";
    document.getElementById("address").required=d;
    document.getElementById("shipAmt").textContent=fmt(d?ship:0);
    document.getElementById("grandAmt").textContent=fmt(base+(d?ship:0));
    var cod=f.payment.value==="COD";
    document.getElementById("payHint").textContent=cod
      ? "Bayar tunai saat pesanan diterima (atau saat diambil). Tidak perlu unggah bukti bayar."
      : "Setelah pesanan dibuat, kamu akan melihat detail pembayaran dan bisa mengunggah bukti bayar.";
  }
  f.addEventListener("change",upd);upd();
  document.getElementById("pinBtn").addEventListener("click",function(){
    var st=document.getElementById("pinStatus");
    if(!navigator.geolocation){st.textContent="Browser tidak mendukung lokasi.";return;}
    st.textContent="Mencari lokasi…";
    navigator.geolocation.getCurrentPosition(function(p){
      document.getElementById("dest_lat").value=p.coords.latitude.toFixed(7);
      document.getElementById("dest_lng").value=p.coords.longitude.toFixed(7);
      st.textContent="Lokasi tersimpan ✓ (akurasi ±"+Math.round(p.coords.accuracy)+" m)";
    },function(){st.textContent="Tidak bisa mengambil lokasi. Izinkan akses lokasi atau isi alamat saja.";},{enableHighAccuracy:true,timeout:12000});
  });
})();
</script>';
shop_foot('../', $js);
