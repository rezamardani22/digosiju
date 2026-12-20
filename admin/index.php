<?php
require '../config/database.php';
require __DIR__ . '/_layout.php';
require_admin();

$one = fn(string $sql) => $conn->query($sql)->fetch_row()[0];
$products  = (int)$one('SELECT COUNT(*) FROM products');
$orders    = (int)$one('SELECT COUNT(*) FROM orders');
$customers = (int)$one("SELECT COUNT(*) FROM users WHERE role='customer'");
$sales     = (float)$one("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid' AND status<>'cancelled'");

admin_head('Dashboard', 'index');
?>
<div class="stats">
  <div class="stat">Produk<br><b><?= $products ?></b></div>
  <div class="stat">Pesanan<br><b><?= $orders ?></b></div>
  <div class="stat">Pelanggan<br><b><?= $customers ?></b></div>
  <div class="stat">Penjualan (lunas)<br><b><?= rupiah($sales) ?></b></div>
</div>
<br>
<div class="card"><h2>Alur</h2><p>Pesanan → Pembayaran → Stok → Pengiriman → Penjualan → Laporan Keuangan</p></div>
<?php admin_foot();
