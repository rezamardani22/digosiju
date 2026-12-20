<?php
/* =====================================================================
   Helper bersama Digosiju (customer, kurir, admin)
   Pakai:  require __DIR__.'/../config/helpers.php';  (setelah database.php)
===================================================================== */
date_default_timezone_set('Asia/Jakarta');
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

/* ---------- PENGATURAN TOKO (silakan ubah sesuai data asli) ---------- */
const STORE_NAME      = 'Digosiju';
const STORE_WA        = '6281539248370';      // nomor WhatsApp admin, format 62xxxxxxxx tanpa +
const STORE_LAT       = -6.2088;              // lokasi toko / dapur (untuk peta pelacakan)
const STORE_LNG       = 106.8456;
const STORE_ADDRESS   = 'Jl. Bumur 2, Jatisampurna, Bekasi';
const DELIVERY_COST   = 10000;                // ongkir antar
const MAX_PROOF_BYTES = 3 * 1024 * 1024;      // batas ukuran bukti bayar (3 MB)

/* Rekening / tujuan pembayaran yang tampil di halaman pesanan */
const PAY_INFO = [
    'Transfer Bank' => ['title' => 'Transfer Bank BCA',  'number' => '1234567890',  'holder' => 'a.n. Digosiju'],
    'DANA'          => ['title' => 'DANA',               'number' => '081234567890', 'holder' => 'a.n. Digosiju'],
    'QRIS'          => ['title' => 'QRIS GoPay Merchant', 'number' => '',            'holder' => 'a.n. REZA MARDANI, DIGITAL & K • NMID: ID1025424327936'],
];
const QRIS_IMAGE = 'uploads/qris.png';      // gambar QRIS (relatif dari folder proyek)
/* Contact person yang tampil di bagian "Hubungi Kami" (ubah sesuai data asli).
   wa = format 62xxxxxxxx tanpa tanda + */
const STORE_EMAIL     = 'halo@digosiju.test';
const STORE_HOURS     = 'Setiap hari, 08.00 – 20.00 WIB';
const STORE_INSTAGRAM = 'digosiju';
const CONTACT_PERSONS = [
    ['name' => 'Admin Digosiju', 'role' => 'Pemesanan & pertanyaan produk', 'wa' => '6281539248370', 'phone' => '0815-3924-8370'],
    ['name' => 'Kurir Digosiju', 'role' => 'Pengiriman & lokasi antar',      'wa' => '6281300000000', 'phone' => '0813-0000-0000'],
];
const PAYMENT_METHODS  = ['Transfer Bank', 'QRIS', 'DANA', 'COD'];
const DELIVERY_METHODS = ['Antar', 'Pickup'];

/* ---------- Umum ---------- */
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function rupiah($n): string { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }

function flash(?string $msg = null, string $type = 'info') {
    if ($msg !== null) { $_SESSION['flash'] = ['m' => $msg, 't' => $type]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}
function redirect(string $url): void { header('Location: ' . $url); exit; }

/* ---------- CSRF ---------- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_verify(): void {
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $sess = (string)($_SESSION['csrf'] ?? '');
    if ($sess === '' || !hash_equals($sess, (string)$t)) {
        http_response_code(400);
        if (wants_json()) { header('Content-Type: application/json'); echo json_encode(['ok' => false, 'msg' => 'Sesi kedaluwarsa, muat ulang halaman.']); exit; }
        exit('Permintaan tidak valid (token keamanan salah). Silakan kembali dan muat ulang halaman.');
    }
}
function wants_json(): bool {
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest' || !empty($_POST['ajax']);
}

/** Versi aset (waktu ubah style.css) agar browser selalu memuat CSS/JS terbaru. */
function asset_v(): string { return (string)@filemtime(__DIR__ . '/../assets/css/style.css'); }

/* ---------- Login ---------- */
/** Simpan pengguna ke sesi (tanpa hash password) dan ganti ID sesi. */
function login_user(array $u): void {
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int)$u['id'], 'name' => $u['name'], 'email' => $u['email'],
        'role' => $u['role'], 'phone' => $u['phone'] ?? null, 'address' => $u['address'] ?? null,
    ];
}
function valid_phone(string $s): bool { return (bool)preg_match('/^[0-9+\-\s]{8,20}$/', $s); }

function require_login(string $root = '../'): array {
    if (!isset($_SESSION['user'])) redirect($root . 'customer/login.php');
    return $_SESSION['user'];
}
function require_admin(): array {
    if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') redirect('../customer/login.php');
    return $_SESSION['user'];
}
function is_admin(): bool { return ($_SESSION['user']['role'] ?? '') === 'admin'; }

/* ---------- Produk & keranjang ---------- */
function product_img(array $p): string {
    $img = basename(trim($p['image'] ?? '')); $nm = strtolower($p['name'] ?? '');
    $dir = __DIR__ . '/../uploads/';
    if (!$img || !is_file($dir . $img) || $img === 'dimsum.jpg') {
        if (strpos($nm, 'udang') !== false) $img = 'dimsum-udang.jpeg';
        elseif (strpos($nm, 'ayam') !== false) $img = 'dimsum-ayam.jpeg';
        elseif (strpos($nm, 'original') !== false || preg_match('/\bog\b/', $nm)) $img = 'dimsum-original.jpeg';
        elseif (strpos($nm, 'keju') !== false) $img = 'dimsum-keju.jpeg';
    }
    return ($img && is_file($dir . $img)) ? $img : '';
}

function cart_count(): int { return array_sum(array_map('intval', $_SESSION['cart'] ?? [])); }

/** Muat keranjang + sinkronkan dengan stok terbaru. */
function cart_load(mysqli $conn): array {
    $cart = $_SESSION['cart'] ?? []; $items = []; $subtotal = 0; $changed = false;
    if ($cart) {
        $ids = implode(',', array_map('intval', array_keys($cart)));
        $r = $conn->query("SELECT * FROM products WHERE id IN ($ids) AND active=1");
        $found = [];
        while ($p = $r->fetch_assoc()) {
            $found[$p['id']] = true;
            $qty = (int)$cart[$p['id']];
            if ($p['stock'] <= 0) { unset($_SESSION['cart'][$p['id']]); $changed = true; continue; }
            if ($qty > $p['stock']) { $qty = (int)$p['stock']; $_SESSION['cart'][$p['id']] = $qty; $changed = true; }
            $p['qty'] = $qty; $p['subtotal'] = $p['price'] * $qty; $subtotal += $p['subtotal'];
            $items[] = $p;
        }
        foreach ($cart as $id => $q) if (empty($found[$id])) { unset($_SESSION['cart'][$id]); $changed = true; }
        if (empty($_SESSION['cart'])) unset($_SESSION['cart'], $_SESSION['voucher']);
    }
    return ['items' => $items, 'subtotal' => $subtotal, 'changed' => $changed];
}

/** Hitung diskon voucher. Mengembalikan ['ok','discount','msg','code']. */
function voucher_calc(mysqli $conn, float $subtotal, ?string $code): array {
    $code = strtoupper(trim((string)$code));
    if ($code === '') return ['ok' => false, 'discount' => 0, 'msg' => '', 'code' => ''];
    $s = $conn->prepare('SELECT * FROM vouchers WHERE code=? AND active=1 AND (expires_at IS NULL OR expires_at >= NOW())');
    $s->bind_param('s', $code); $s->execute();
    $v = $s->get_result()->fetch_assoc();
    if (!$v) return ['ok' => false, 'discount' => 0, 'msg' => 'Kode voucher tidak valid atau sudah kedaluwarsa.', 'code' => $code];
    if ($subtotal < (float)$v['min_order'])
        return ['ok' => false, 'discount' => 0, 'msg' => 'Minimal belanja ' . rupiah($v['min_order']) . ' untuk voucher ini.', 'code' => $code];
    if ($v['type'] === 'percent') {
        $d = $subtotal * (float)$v['value'] / 100;
        if ($v['max_discount'] !== null) $d = min($d, (float)$v['max_discount']);
    } else $d = (float)$v['value'];
    $d = floor(min($d, $subtotal));
    return ['ok' => true, 'discount' => $d, 'msg' => 'Voucher ' . $code . ' terpasang.', 'code' => $code];
}

/* ---------- Pesanan ---------- */
const STATUS_LABEL = [
    'pending' => 'Menunggu', 'confirmed' => 'Dikonfirmasi', 'processing' => 'Diproses',
    'ready' => 'Siap', 'shipped' => 'Dikirim', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan',
];
function status_label(string $s, bool $delivery = true): string {
    if ($s === 'ready') return $delivery ? 'Siap dikirim' : 'Siap diambil';
    return STATUS_LABEL[$s] ?? $s;
}
function order_code(array $o): string { return 'DGS-' . date('ymd', strtotime($o['created_at'])) . '-' . str_pad($o['id'], 4, '0', STR_PAD_LEFT); }
function is_delivery(array $o): bool { return ($o['delivery_method'] ?? '') !== 'Pickup'; }
function is_cod(array $o): bool { return ($o['payment_method'] ?? '') === 'COD'; }
function has_proof(array $o): bool { return !empty($o['payment_proof']); }

/** Label + kelas CSS untuk status pembayaran. */
function pay_state(array $o): array {
    if ($o['status'] === 'cancelled') return ['Dibatalkan', 'bad'];
    if ($o['payment_status'] === 'paid') return ['Lunas', 'ok'];
    if (is_cod($o)) return ['Bayar di tempat', 'info'];
    if (has_proof($o)) return ['Menunggu verifikasi', 'wait'];
    return ['Belum dibayar', 'bad'];
}

/** Bukti pesanan baru terbit setelah pembayaran dikirim/diterima (atau COD). */
function receipt_ready(array $o): bool {
    return $o['status'] !== 'cancelled' && ($o['payment_status'] === 'paid' || has_proof($o) || is_cod($o));
}

function order_log(mysqli $conn, int $oid, string $status, string $note = ''): void {
    $s = $conn->prepare('INSERT INTO order_status_logs(order_id,status,note) VALUES(?,?,?)');
    $s->bind_param('iss', $oid, $status, $note); $s->execute();
}

/** Ambil pesanan; pelanggan hanya boleh melihat miliknya, admin semua. */
function get_order(mysqli $conn, int $id): ?array {
    $u = $_SESSION['user'] ?? null; if (!$u) return null;
    if (is_admin()) { $s = $conn->prepare('SELECT * FROM orders WHERE id=?'); $s->bind_param('i', $id); }
    else { $s = $conn->prepare('SELECT * FROM orders WHERE id=? AND user_id=?'); $uid = (int)$u['id']; $s->bind_param('ii', $id, $uid); }
    $s->execute();
    return $s->get_result()->fetch_assoc() ?: null;
}
function order_items(mysqli $conn, int $oid): array {
    $s = $conn->prepare('SELECT oi.*, p.name, p.image FROM order_items oi JOIN products p ON p.id=oi.product_id WHERE oi.order_id=?');
    $s->bind_param('i', $oid); $s->execute();
    return $s->get_result()->fetch_all(MYSQLI_ASSOC);
}

/** Batalkan pesanan dan kembalikan stok. Aman dipanggil sekali (cek status). */
function cancel_order(mysqli $conn, int $oid, string $note): bool {
    $conn->begin_transaction();
    try {
        $s = $conn->prepare("UPDATE orders SET status='cancelled' WHERE id=? AND status<>'cancelled' AND status<>'completed'");
        $s->bind_param('i', $oid); $s->execute();
        if ($s->affected_rows < 1) { $conn->rollback(); return false; }
        $items = order_items($conn, $oid);
        $up = $conn->prepare('UPDATE products SET stock=stock+? WHERE id=?');
        $lg = $conn->prepare("INSERT INTO stock_logs(product_id,type,qty,note) VALUES(?,'in',?,?)");
        $n = 'Pembatalan #' . $oid;
        foreach ($items as $it) {
            $q = (int)$it['qty']; $pid = (int)$it['product_id'];
            $up->bind_param('ii', $q, $pid); $up->execute();
            $lg->bind_param('iis', $pid, $q, $n); $lg->execute();
        }
        $conn->query('UPDATE payments SET status=\'failed\' WHERE order_id=' . (int)$oid . " AND status='pending'");
        order_log($conn, $oid, 'cancelled', $note);
        $conn->commit();
        return true;
    } catch (Throwable $e) { $conn->rollback(); return false; }
}

/** Tandai lunas (dipakai admin & kurir COD). */
function mark_paid(mysqli $conn, int $oid, string $note): void {
    $conn->query("UPDATE orders SET payment_status='paid', paid_at=COALESCE(paid_at,NOW()) WHERE id=" . (int)$oid);
    $conn->query("UPDATE payments SET status='paid', paid_at=NOW() WHERE order_id=" . (int)$oid);
    order_log($conn, $oid, 'paid', $note);
}

function haversine_km(float $lat1, float $lng1, float $lat2, float $lng2): float {
    $r = 6371; $dLat = deg2rad($lat2 - $lat1); $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    return 2 * $r * asin(min(1, sqrt($a)));
}

/* ---------- Layout halaman pelanggan ---------- */
function shop_head(string $title, string $root = '../', string $extraHead = ''): void {
    $u = $_SESSION['user'] ?? null; $cnt = cart_count();
    ?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?> - Digosiju</title><link rel="icon" type="image/png" href="<?= $root ?>uploads/logo-digosiju.png">
<link rel="stylesheet" href="<?= $root ?>assets/css/style.css?v=<?= asset_v() ?>"><?= $extraHead ?></head>
<body class="customer-home shop"><nav class="nav"><a class="brand" href="<?= $root ?>index.php"><img src="<?= $root ?>uploads/logo-digosiju.png" alt="Logo Digosiju"><span>Digosiju</span></a>
<div class="navlinks"><a href="<?= $root ?>index.php#produk">Produk</a><a href="<?= $root ?>index.php#kontak">Kontak</a>
<a href="<?= $root ?>customer/cart.php">Keranjang<span class="cart-badge" id="cartBadge"<?= $cnt ? '' : ' hidden' ?>><?= $cnt ?></span></a>
<?php if ($u): ?><a href="<?= $root ?>customer/orders.php">Pesanan</a><a href="<?= $root ?>customer/profile.php">Profil</a>
<?php if (($u['role'] ?? '') === 'admin'): ?><a href="<?= $root ?>admin/index.php">Admin</a><?php endif; ?>
<a href="<?= $root ?>customer/logout.php">Logout</a><?php else: ?><a href="<?= $root ?>customer/login.php">Login</a><?php endif; ?></div></nav>
<div class="container"><?php
    if ($f = flash()) echo '<div class="alert flash-' . e($f['t']) . '">' . e($f['m']) . '</div>';
}
function shop_foot(string $root = '../', string $extraScript = ''): void {
    ?></div><div class="toast-wrap" id="toastWrap" aria-live="polite"></div>
<footer class="footer">© <?= date('Y') ?> Digosiju — UMKM Dimsum Goreng Isi Keju</footer>
<script>window.DGS={csrf:<?= json_encode(csrf_token()) ?>,root:<?= json_encode($root) ?>};</script>
<script src="<?= $root ?>assets/js/app.js?v=<?= asset_v() ?>"></script><?= $extraScript ?></body></html><?php
}
