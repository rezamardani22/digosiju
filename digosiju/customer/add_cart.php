<?php
require '../config/database.php';
require '../config/helpers.php';

$ajax = wants_json();
if ($_SERVER['REQUEST_METHOD'] === 'POST') csrf_verify();   // GET tetap didukung untuk tautan lama

$id  = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
$qty = max(1, (int)($_POST['qty'] ?? 1));
$s = $conn->prepare('SELECT id,name,stock FROM products WHERE id=? AND active=1');
$s->bind_param('i', $id); $s->execute();
$p = $s->get_result()->fetch_assoc();

$ok = false; $msg = 'Produk tidak ditemukan.';
if ($p) {
    $cur = (int)($_SESSION['cart'][$id] ?? 0);
    if ($p['stock'] <= 0) $msg = $p['name'] . ' sedang habis.';
    elseif ($cur >= $p['stock']) $msg = 'Jumlah ' . $p['name'] . ' di keranjang sudah mencapai stok (' . $p['stock'] . ').';
    else {
        $_SESSION['cart'][$id] = min($cur + $qty, (int)$p['stock']);
        $ok = true; $msg = $p['name'] . ' ditambahkan ke keranjang.';
    }
}

if ($ajax) {
    header('Content-Type: application/json');
    echo json_encode(['ok' => $ok, 'msg' => $msg, 'count' => cart_count()]);
    exit;
}
flash($msg, $ok ? 'ok' : 'bad');
redirect('cart.php');
