<?php
/* Kerangka halaman admin (sidebar, flash, penutup). Dipakai semua halaman admin. */
require_once __DIR__ . '/../config/helpers.php';

const ADMIN_NAV = [
    'index'        => ['Dashboard',    'index.php'],
    'products'     => ['Produk',       'products.php'],
    'categories'   => ['Kategori',     'categories.php'],
    'orders'       => ['Pesanan',      'orders.php'],
    'stock'        => ['Stok',         'stock.php'],
    'customers'    => ['Pelanggan',    'customers.php'],
    'finance'      => ['Keuangan',     'finance.php'],
    'contacts'     => ['Pesan Masuk',  'contacts.php'],
    'testimonials' => ['Ulasan',       'testimonials.php'],
];

function admin_head(string $title, string $active = ''): void {
    $f = flash();
    ?><!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="icon" type="image/png" href="../uploads/logo-digosiju.png">
<link rel="stylesheet" href="../assets/css/style.css?v=<?= asset_v() ?>"><title><?= e($title) ?> - Digosiju</title></head>
<body>
<aside class="sidebar"><h2>DIGOSIJU</h2>
<?php foreach (ADMIN_NAV as $key => [$label, $href]): ?>
<a href="<?= $href ?>"<?= $key === $active ? ' class="active"' : '' ?>><?= e($label) ?></a>
<?php endforeach; ?>
<a href="../index.php">Lihat Website</a>
<a href="../customer/logout.php">Logout</a>
</aside>
<main class="main"><div class="topbar"><h1><?= e($title) ?></h1></div>
<?php if ($f): ?><div class="alert flash-<?= e($f['t']) ?>"><?= e($f['m']) ?></div><?php endif;
}

function admin_foot(): void { ?></main></body></html><?php }

/** Tombol POST kecil (hapus, dsb.) lengkap dengan token CSRF. */
function admin_post_button(string $action, int $id, string $label, string $confirm = '', string $class = 'link-danger', array $extra = []): string {
    $h = '<form method="post" class="inline-form"' . ($confirm !== '' ? ' onsubmit="return confirm(' . e(json_encode($confirm)) . ')"' : '') . '>'
       . csrf_field() . '<input type="hidden" name="act" value="' . e($action) . '"><input type="hidden" name="id" value="' . $id . '">';
    foreach ($extra as $k => $v) $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    return $h . '<button class="' . e($class) . '">' . e($label) . '</button></form>';
}
