<?php
require '../config/database.php';
require '../config/helpers.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('orders.php');
csrf_verify();
$o = get_order($conn, (int)($_POST['id'] ?? 0));
if (!$o) redirect('orders.php');
$added = 0; $skipped = 0;
foreach (order_items($conn, (int)$o['id']) as $it) {
    $s = $conn->prepare('SELECT stock FROM products WHERE id=? AND active=1');
    $s->bind_param('i', $it['product_id']); $s->execute();
    $p = $s->get_result()->fetch_assoc();
    if (!$p || $p['stock'] <= 0) { $skipped++; continue; }
    $cur = (int)($_SESSION['cart'][$it['product_id']] ?? 0);
    $_SESSION['cart'][$it['product_id']] = min($cur + (int)$it['qty'], (int)$p['stock']);
    $added++;
}
flash($added ? 'Isi pesanan ' . order_code($o) . ' dimasukkan ke keranjang.' . ($skipped ? " ($skipped produk sedang habis dilewati)" : '') : 'Produk pada pesanan ini sedang tidak tersedia.', $added ? 'ok' : 'bad');
redirect('cart.php');
