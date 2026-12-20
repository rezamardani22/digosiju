# Update Digosiju — fitur pelanggan baru

## Cara pasang
1. Timpa folder proyek lama dengan isi zip ini.
2. **Database lama:** buka sekali `http://localhost/digosiju/migrate.php` (menambah kolom & tabel baru, aman diulang), lalu **hapus migrate.php**.
   **Instal baru:** cukup impor `database.sql` (sudah termasuk semua tabel baru).
3. Edit `config/helpers.php` bagian "PENGATURAN TOKO": nomor WhatsApp, rekening BCA/DANA, koordinat dapur (STORE_LAT/STORE_LNG), ongkir.
4. Gambar QRIS ada di `uploads/qris.png` (nama file diatur lewat `QRIS_IMAGE` di `config/helpers.php`). Untuk mengganti, timpa file tersebut.
5. Pastikan folder `uploads/proofs/` bisa ditulis oleh PHP.

## Alur baru
Pelanggan: keranjang (+/−/hapus, voucher) → checkout → halaman pesanan (instruksi bayar) → unggah bukti → muncul **Pesanan Terpesan + bukti pesanan (cetak/PDF)** → pantau status → **Cek Lokasi Kurir**.
Admin (Pesanan → Kelola): lihat bukti → Konfirmasi Lunas / Tolak → isi nama kurir → salin **tautan kurir** → kirim ke HP kurir.
Kurir: buka tautan di HP → "Mulai Antar" → GPS terkirim otomatis ke peta pelanggan → "Pesanan Sudah Diterima".

## Catatan penting
- Berbagi GPS dari HP kurir butuh **HTTPS** di hosting (di localhost tanpa HTTPS tetap jalan).
- Peta memakai Leaflet + OpenStreetMap (butuh internet).
- Voucher contoh: `DIGO10` (10%, min Rp20.000, maks Rp15.000) dan `HEMAT5K` (Rp5.000, min Rp30.000). Tambah/ubah langsung di tabel `vouchers`.
- Bukti bayar disimpan di `uploads/proofs/` (diblokir langsung lewat .htaccess, hanya bisa dibuka lewat `customer/proof.php` oleh pemilik pesanan/admin).

## Perapian & perbaikan (v3)
- **Admin:** semua halaman memakai kerangka bersama `admin/_layout.php` (sidebar seragam + menu aktif). Hapus/ubah data kini lewat POST + token CSRF (sebelumnya hapus lewat tautan GET).
- **Hapus produk** yang pernah dipesan tidak lagi error — produk otomatis disembunyikan (ada centang "Tampil di toko" di form produk).
- **Stok & keuangan:** refresh halaman tidak lagi menambah stok/pengeluaran dua kali; input divalidasi. Perubahan stok dari form produk tercatat di `stock_logs`.
- **Pesanan:** pesanan yang sudah dibatalkan tidak bisa diubah statusnya lagi (stok sudah dikembalikan); aksi admin dicek di sisi server.
- **Pickup:** alamat pesanan pickup selalu "Ambil sendiri (pickup)", tidak lagi terisi alamat profil.
- **Login/daftar:** ada CSRF, sesi diganti saat login, hash password tidak disimpan di sesi, validasi daftar di sisi server, email ganda ditangani.
- **Zona waktu** PHP & MySQL diset Asia/Jakarta (WIB) agar "lokasi kurir X menit lalu" akurat.
- **Dashboard & Keuangan** sama-sama menghitung pendapatan dari pesanan yang **sudah lunas** dan tidak dibatalkan.
- `migrate.php` kini hanya bisa dijalankan admin yang sedang login.
- Instal baru: akun admin `admin@digosiju.test` / kata sandi `admin123` — **segera ganti** lewat Profil.
- Butuh PHP 7.4+.
