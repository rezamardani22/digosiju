<?php
/* Menyajikan bukti pembayaran hanya untuk pemilik pesanan atau admin. */
require '../config/database.php';
require '../config/helpers.php';
require_login();
$o = get_order($conn, (int)($_GET['id'] ?? 0));
if (!$o || !has_proof($o)) { http_response_code(404); exit('Bukti tidak ditemukan.'); }
$path = __DIR__ . '/../uploads/proofs/' . basename($o['payment_proof']);
if (!is_file($path)) { http_response_code(404); exit('File bukti tidak ditemukan.'); }
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=300');
readfile($path);
