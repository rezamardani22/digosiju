<?php
require '../config/database.php';
require '../config/helpers.php';
$user = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('orders.php');
csrf_verify();

$oid = (int)($_POST['id'] ?? 0);
$o = get_order($conn, $oid);
if (!$o || (int)$o['user_id'] !== (int)$user['id']) { flash('Pesanan tidak ditemukan.', 'bad'); redirect('orders.php'); }
$back = 'order.php?id=' . $oid . '#bayar';

if ($o['status'] === 'cancelled' || $o['payment_status'] === 'paid' || is_cod($o)) {
    flash('Pesanan ini tidak memerlukan bukti pembayaran.', 'info'); redirect('order.php?id=' . $oid);
}
$f = $_FILES['proof'] ?? null;
if (!$f || $f['error'] !== UPLOAD_ERR_OK) {
    $m = ($f['error'] ?? 0) === UPLOAD_ERR_INI_SIZE || ($f['error'] ?? 0) === UPLOAD_ERR_FORM_SIZE ? 'File terlalu besar (maks 3 MB).' : 'Pilih file bukti pembayaran terlebih dahulu.';
    flash($m, 'bad'); redirect($back);
}
if ($f['size'] > MAX_PROOF_BYTES) { flash('File terlalu besar (maks 3 MB).', 'bad'); redirect($back); }

// Validasi isi file sebenarnya, bukan hanya ekstensi
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
$allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
if (!isset($allowed[$mime])) { flash('Format tidak didukung. Gunakan JPG, PNG, WEBP, atau PDF.', 'bad'); redirect($back); }
if ($mime !== 'application/pdf' && !@getimagesize($f['tmp_name'])) { flash('File gambar tidak valid.', 'bad'); redirect($back); }

$dir = __DIR__ . '/../uploads/proofs/';
if (!is_dir($dir)) mkdir($dir, 0755, true);
if (!is_file($dir . '.htaccess')) file_put_contents($dir . '.htaccess', "Require all denied\n");
$name = 'proof_' . $oid . '_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
if (!move_uploaded_file($f['tmp_name'], $dir . $name)) { flash('Gagal menyimpan file. Coba lagi.', 'bad'); redirect($back); }

$old = $o['payment_proof'];
$s = $conn->prepare('UPDATE orders SET payment_proof=?, payment_proof_at=NOW() WHERE id=?');
$s->bind_param('si', $name, $oid); $s->execute();
if ($old && is_file($dir . basename($old))) @unlink($dir . basename($old));
order_log($conn, $oid, 'proof', $old ? 'Bukti pembayaran diganti pelanggan' : 'Bukti pembayaran diunggah, menunggu verifikasi');

flash('Bukti pembayaran terkirim. Pesananmu sudah tercatat dan menunggu verifikasi admin.', 'ok');
redirect('order.php?id=' . $oid . '#bukti-pesanan');
