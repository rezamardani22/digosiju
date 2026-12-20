<?php
require '../config/database.php';
require '../config/helpers.php';
require_login();
$o = get_order($conn, (int)($_GET['id'] ?? 0));
if (!$o) { flash('Pesanan tidak ditemukan.', 'bad'); redirect('orders.php'); }
if (!receipt_ready($o)) { flash('Bukti pesanan tersedia setelah pembayaran dikirim.', 'info'); redirect('order.php?id=' . $o['id']); }

$items = order_items($conn, (int)$o['id']);
$cu = $conn->prepare('SELECT name,email,phone FROM users WHERE id=?'); $cu->bind_param('i', $o['user_id']); $cu->execute();
$cust = $cu->get_result()->fetch_assoc();
$subtotal = 0; foreach ($items as $it) $subtotal += $it['subtotal'];
[$payLabel, $payCls] = pay_state($o);
$code = order_code($o);
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Bukti Pesanan <?= e($code) ?></title><link rel="stylesheet" href="../assets/css/style.css?v=<?= asset_v() ?>"></head>
<body class="receipt-page">
<div class="receipt-tools"><a class="btn secondary" href="order.php?id=<?= $o['id'] ?>">← Kembali</a><button class="btn" onclick="window.print()">🖨 Cetak / Simpan PDF</button></div>
<main class="receipt-sheet">
  <header class="rc-head"><img src="../uploads/logo-digosiju.png" alt=""><div><h1>Digosiju</h1><span>Dimsum Goreng Isi Keju</span></div><div class="rc-title">BUKTI PESANAN</div></header>
  <div class="rc-stamp <?= $payCls ?>"><?= $o['payment_status'] === 'paid' ? '✓ LUNAS' : (is_cod($o) ? 'BAYAR DI TEMPAT' : '⏳ PEMBAYARAN DIVERIFIKASI') ?></div>
  <section class="rc-grid">
    <div><small>No. Pesanan</small><b><?= e($code) ?></b></div>
    <div><small>Tanggal Pesan</small><b><?= date('d M Y, H:i', strtotime($o['created_at'])) ?></b></div>
    <div><small>Pelanggan</small><b><?= e($cust['name']) ?></b><span><?= e($cust['phone'] ?: $cust['email']) ?></span></div>
    <div><small>Pembayaran</small><b><?= e($o['payment_method']) ?></b><span><?= e($payLabel) ?><?= $o['paid_at'] ? ' • ' . date('d M Y H:i', strtotime($o['paid_at'])) : '' ?></span></div>
    <div class="wide"><small><?= is_delivery($o) ? 'Alamat Pengiriman' : 'Pengambilan' ?></small><b><?= nl2br(e($o['address'])) ?></b></div>
    <?php if ($o['note']): ?><div class="wide"><small>Catatan</small><b><?= e($o['note']) ?></b></div><?php endif; ?>
  </section>
  <table class="rc-table"><thead><tr><th>Produk</th><th class="r">Harga</th><th class="r">Qty</th><th class="r">Subtotal</th></tr></thead><tbody>
    <?php foreach ($items as $it): ?><tr><td><?= e($it['name']) ?></td><td class="r"><?= rupiah($it['price']) ?></td><td class="r"><?= (int)$it['qty'] ?></td><td class="r"><?= rupiah($it['subtotal']) ?></td></tr><?php endforeach; ?>
  </tbody><tfoot>
    <tr><td colspan="3" class="r">Subtotal</td><td class="r"><?= rupiah($subtotal) ?></td></tr>
    <?php if ($o['discount'] > 0): ?><tr><td colspan="3" class="r">Voucher <?= e($o['voucher_code']) ?></td><td class="r">− <?= rupiah($o['discount']) ?></td></tr><?php endif; ?>
    <tr><td colspan="3" class="r">Ongkir</td><td class="r"><?= rupiah($o['delivery_cost']) ?></td></tr>
    <tr class="grand"><td colspan="3" class="r">TOTAL</td><td class="r"><?= rupiah($o['total']) ?></td></tr>
  </tfoot></table>
  <footer class="rc-foot">Terima kasih sudah memesan di Digosiju 🧡<br><small>Dokumen ini dibuat otomatis oleh sistem dan sah sebagai bukti pemesanan. Dicetak <?= date('d M Y H:i') ?>.</small></footer>
</main></body></html>
