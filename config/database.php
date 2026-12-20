<?php
/* Koneksi database — ubah kredensial sesuai server. */
$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'db_digosiju';

// Error MySQL dilempar sebagai exception (perilaku sama di semua versi PHP).
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($host, $user, $pass, $db);
    $conn->set_charset('utf8mb4');
    $conn->query("SET time_zone = '+07:00'");   // selaras dengan Asia/Jakarta di helpers.php
} catch (mysqli_sql_exception $e) {
    error_log('Digosiju DB: ' . $e->getMessage());
    http_response_code(500);
    exit('Koneksi database gagal. Periksa config/database.php dan pastikan MySQL sudah berjalan.');
}

// Perbarui struktur database lama secara otomatis bila ada kolom/tabel yang kurang.
require_once __DIR__ . '/schema.php';
auto_migrate($conn);
