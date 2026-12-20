<?php
session_start();
require '../config/database.php';
if(!isset($_SESSION['user'])){header('Location: login.php');exit;}

// Nomor WhatsApp admin (format internasional, tanpa +)
$adminWa = '6281539248370';

$oid = (int)($_GET['id'] ?? 0);
$s = $conn->prepare('SELECT * FROM orders WHERE id=? AND user_id=?');
$s->bind_param('ii', $oid, $_SESSION['user']['id']);
$s->execute();
$order = $s->get_result()->fetch_assoc();
if(!$order){header('Location: orders.php');exit;}

$s = $conn->prepare('SELECT p.name, oi.qty, oi.subtotal FROM order_items oi JOIN products p ON p.id=oi.product_id WHERE oi.order_id=?');
$s->bind_param('i', $oid);
$s->execute();
$items = $s->get_result()->fetch_all(MYSQLI_ASSOC);

$method = $order['payment_method'];
$total  = 'Rp ' . number_format($order['total'], 0, ',', '.');

$lines = [];
$lines[] = 'Halo Admin Digosiju, saya ingin konfirmasi pesanan.';
$lines[] = '';
$lines[] = 'Pesanan: #' . $order['id'];
$lines[] = 'Nama: ' . ($_SESSION['user']['name'] ?? '-');
foreach($items as $it){
    $lines[] = '- ' . $it['name'] . ' x' . $it['qty'] . ' (Rp ' . number_format($it['subtotal'], 0, ',', '.') . ')';
}
$lines[] = 'Pengiriman: ' . $order['delivery_method'];
$lines[] = 'Alamat: ' . $order['address'];
$lines[] = 'Metode bayar: ' . $method;
$lines[] = 'Total: ' . $total;
$lines[] = '';
$lines[] = $method === 'COD'
    ? 'Mohon diproses ya, bayar di tempat.'
    : 'Saya sudah melakukan pembayaran, berikut bukti transfernya (saya lampirkan di chat ini).';
$waLink = 'https://wa.me/' . $adminWa . '?text=' . rawurlencode(implode("\n", $lines));
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="icon" type="image/png" href="../uploads/logo-digosiju.png">
<link rel="stylesheet" href="../assets/css/style.css">
<title>Pembayaran Pesanan #<?=$order['id']?> - Digosiju</title>
</head>
<body class="pay-page">
<nav class="nav">
  <a class="brand" href="../index.php"><img src="../uploads/logo-digosiju.png" alt="Logo Digosiju"><span>Digosiju</span></a>
  <div class="navlinks"><a href="../index.php">Beranda</a><a href="orders.php">Pesanan</a><a href="logout.php">Logout</a></div>
</nav>
<div class="container pay-wrap">
  <div class="pay-card">
    <p class="eyebrow">PESANAN #<?=$order['id']?> BERHASIL DIBUAT</p>
    <h1>Selesaikan Pembayaran</h1>
    <p class="pay-total">Total bayar <strong><?=$total?></strong></p>

    <?php if($method === 'QRIS'): ?>
      <p class="pay-note">Scan QRIS di bawah ini lewat aplikasi e-wallet atau mobile banking, lalu kirim bukti pembayaran ke admin.</p>
      <img class="pay-qris" src="../uploads/qris-digosiju.png" alt="QRIS Digosiju">
    <?php elseif($method === 'COD'): ?>
      <p class="pay-note">Pembayaran dilakukan di tempat saat pesanan diterima. Konfirmasi pesananmu ke admin lewat WhatsApp.</p>
    <?php else: ?>
      <p class="pay-note">Metode <?=htmlspecialchars($method)?> dipilih. Hubungi admin lewat WhatsApp untuk mendapatkan detail pembayaran, atau pilih QRIS untuk bayar dengan scan.</p>
    <?php endif; ?>

    <a class="btn pay-wa" href="<?=htmlspecialchars($waLink)?>" target="_blank" rel="noopener">Konfirmasi ke Admin via WhatsApp</a>
    <a class="pay-back" href="orders.php">Lihat riwayat pesanan</a>
  </div>
</div>
</body>
</html>
