<?php
/* Menjalankan pembaruan database secara manual dan menampilkan hasilnya.
   Sebenarnya tidak wajib: database.php sudah memperbarui struktur otomatis. Hapus file ini bila tidak dipakai. */
require __DIR__ . '/config/database.php';
require __DIR__ . '/config/helpers.php';
if (!is_admin()) redirect('customer/login.php');   // hanya admin
header('Content-Type: text/plain; charset=utf-8');

echo implode("\n", ensure_schema($conn)) . "\n\nSELESAI. Hapus migrate.php dari server.\n";
