<?php
require '../config/database.php';
require '../config/helpers.php';
$user = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('orders.php');
csrf_verify();
$o = get_order($conn, (int)($_POST['id'] ?? 0));
if (!$o || (int)$o['user_id'] !== (int)$user['id']) { flash('Pesanan tidak ditemukan.', 'bad'); redirect('orders.php'); }
if ($o['status'] !== 'pending' || $o['payment_status'] === 'paid' || has_proof($o)) {
    flash('Pesanan ini tidak bisa dibatalkan sendiri. Hubungi admin lewat WhatsApp.', 'bad'); redirect('order.php?id=' . $o['id']);
}
if (cancel_order($conn, (int)$o['id'], 'Dibatalkan oleh pelanggan')) flash('Pesanan dibatalkan dan stok dikembalikan.', 'ok');
else flash('Pesanan gagal dibatalkan.', 'bad');
redirect('order.php?id=' . $o['id']);
