<?php
/* Aksi keranjang: inc (+), dec (-), remove, clear, voucher, voucher_remove */
require '../config/database.php';
require '../config/helpers.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('cart.php');
csrf_verify();

$action = $_POST['action'] ?? '';
$id = (int)($_POST['id'] ?? 0);

if (in_array($action, ['inc', 'dec', 'remove'], true) && isset($_SESSION['cart'][$id])) {
    if ($action === 'remove') {
        unset($_SESSION['cart'][$id]);
    } elseif ($action === 'dec') {
        if (--$_SESSION['cart'][$id] <= 0) unset($_SESSION['cart'][$id]);
    } else {
        $s = $conn->prepare('SELECT stock FROM products WHERE id=? AND active=1');
        $s->bind_param('i', $id); $s->execute();
        $p = $s->get_result()->fetch_assoc();
        if (!$p) { unset($_SESSION['cart'][$id]); }
        elseif ($_SESSION['cart'][$id] >= $p['stock']) flash('Stok produk ini hanya ' . $p['stock'] . '.', 'bad');
        else $_SESSION['cart'][$id]++;
    }
} elseif ($action === 'clear') {
    unset($_SESSION['cart'], $_SESSION['voucher']);
} elseif ($action === 'voucher') {
    $c = cart_load($conn);
    $v = voucher_calc($conn, (float)$c['subtotal'], $_POST['code'] ?? '');
    if ($v['ok']) { $_SESSION['voucher'] = $v['code']; flash($v['msg'], 'ok'); }
    else flash($v['msg'] ?: 'Masukkan kode voucher.', 'bad');
} elseif ($action === 'voucher_remove') {
    unset($_SESSION['voucher']);
    flash('Voucher dilepas.', 'info');
}
redirect('cart.php');
