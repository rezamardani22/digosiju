<?php
require '../config/database.php';
require '../config/helpers.php';

function back_to_reviews(string $msg): void { $_SESSION['review_message'] = $msg; redirect('../index.php#ulasan'); }

if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'customer') back_to_reviews('Silakan login sebagai pelanggan untuk mengirim ulasan.');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../index.php#ulasan');
csrf_verify();

$uid     = (int)$_SESSION['user']['id'];
$rating  = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);
$message = trim($_POST['message'] ?? '');
if (!$rating || $rating < 1 || $rating > 5 || mb_strlen($message) < 5 || mb_strlen($message) > 1000) {
    back_to_reviews('Rating atau isi ulasan tidak valid. Silakan periksa kembali.');
}

$check = $conn->prepare('SELECT id FROM testimonials WHERE user_id=? LIMIT 1');
$check->bind_param('i', $uid); $check->execute();
if ($check->get_result()->fetch_assoc()) back_to_reviews('Kamu sudah pernah mengirim ulasan. Hubungi admin jika ingin memperbaruinya.');

try {
    $s = $conn->prepare('INSERT INTO testimonials(user_id,rating,message,active) VALUES(?,?,?,1)');
    $s->bind_param('iis', $uid, $rating, $message); $s->execute();
    back_to_reviews('Terima kasih! Ulasanmu berhasil dikirim.');
} catch (mysqli_sql_exception $e) {
    back_to_reviews('Ulasan belum berhasil dikirim. Silakan coba lagi.');
}
