<?php
require '../config/database.php';
require '../config/helpers.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../index.php#kontak');
csrf_verify();
$set = fn($m, $t) => $_SESSION['contact_message'] = [$m, $t];
$name = trim($_POST['name'] ?? ''); $email = trim($_POST['email'] ?? ''); $msg = trim($_POST['message'] ?? '');
if (!empty($_POST['website'])) { $set('Terima kasih!', 'ok'); redirect('../index.php#kontak'); }   // honeypot anti-bot
if (time() - ($_SESSION['last_contact'] ?? 0) < 30) { $set('Mohon tunggu sebentar sebelum mengirim pesan lagi.', 'bad'); redirect('../index.php#kontak'); }
if (mb_strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($msg) < 5 || mb_strlen($msg) > 1000) {
    $set('Nama, email, atau pesan belum valid. Silakan periksa kembali.', 'bad'); redirect('../index.php#kontak');
}
try {
    $s = $conn->prepare('INSERT INTO contacts(name,email,message) VALUES(?,?,?)');
    $s->bind_param('sss', $name, $email, $msg); $s->execute();
    $_SESSION['last_contact'] = time();
    $set('Pesanmu terkirim. Terima kasih, kami akan segera membalas!', 'ok');
} catch (mysqli_sql_exception $e) {
    $set('Pesan belum berhasil dikirim. Coba lagi.', 'bad');
}
redirect('../index.php#kontak');
