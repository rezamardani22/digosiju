<?php
/* Pembaruan struktur database otomatis (aman dijalankan berulang).
   Dipanggil dari database.php; hasilnya ditandai di config/.schema_ok agar tidak dicek terus-menerus. */

const SCHEMA_ORDER_COLUMNS = [
    'note' => 'TEXT NULL', 'discount' => 'DECIMAL(12,2) DEFAULT 0', 'voucher_code' => 'VARCHAR(30) NULL',
    'dest_lat' => 'DECIMAL(10,7) NULL', 'dest_lng' => 'DECIMAL(10,7) NULL',
    'payment_proof' => 'VARCHAR(255) NULL', 'payment_proof_at' => 'DATETIME NULL', 'paid_at' => 'DATETIME NULL',
    'courier_name' => 'VARCHAR(80) NULL', 'courier_phone' => 'VARCHAR(30) NULL', 'courier_token' => 'VARCHAR(64) NULL',
    'courier_lat' => 'DECIMAL(10,7) NULL', 'courier_lng' => 'DECIMAL(10,7) NULL', 'courier_updated_at' => 'DATETIME NULL',
];

const SCHEMA_TABLES = [
    'order_status_logs' => 'CREATE TABLE IF NOT EXISTS order_status_logs (id INT AUTO_INCREMENT PRIMARY KEY,order_id INT NOT NULL,status VARCHAR(30) NOT NULL,note VARCHAR(255),created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE)',
    'vouchers' => "CREATE TABLE IF NOT EXISTS vouchers (id INT AUTO_INCREMENT PRIMARY KEY,code VARCHAR(30) UNIQUE NOT NULL,type ENUM('percent','fixed') NOT NULL DEFAULT 'percent',value DECIMAL(12,2) NOT NULL,min_order DECIMAL(12,2) DEFAULT 0,max_discount DECIMAL(12,2) NULL,expires_at DATETIME NULL,active TINYINT(1) DEFAULT 1)",
    'testimonials' => 'CREATE TABLE IF NOT EXISTS testimonials (id INT AUTO_INCREMENT PRIMARY KEY,user_id INT NULL,rating TINYINT,message TEXT,active TINYINT(1) DEFAULT 1,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL)',
    'contacts' => 'CREATE TABLE IF NOT EXISTS contacts (id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(100),email VARCHAR(120),message TEXT,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)',
];

function schema_has_column(mysqli $c, string $table, string $col): bool {
    $r = $c->prepare('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');
    $r->bind_param('ss', $table, $col); $r->execute();
    return (bool)$r->get_result()->fetch_row();
}
function schema_has_table(mysqli $c, string $table): bool {
    $r = $c->prepare('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');
    $r->bind_param('s', $table); $r->execute();
    return (bool)$r->get_result()->fetch_row();
}

/** Tambah kolom/tabel yang kurang. Mengembalikan daftar baris log. */
function ensure_schema(mysqli $c): array {
    $log = ['Kolom tabel orders:'];
    foreach (SCHEMA_ORDER_COLUMNS as $col => $def) {
        if (schema_has_column($c, 'orders', $col)) { $log[] = "  = orders.$col sudah ada"; continue; }
        $c->query("ALTER TABLE `orders` ADD COLUMN `$col` $def");
        $log[] = "  + orders.$col ditambahkan";
    }
    $log[] = ''; $log[] = 'Tabel:';
    foreach (SCHEMA_TABLES as $name => $sql) {
        $existed = schema_has_table($c, $name);
        $c->query($sql);
        if ($name === 'vouchers' && !$existed) {
            $c->query("INSERT IGNORE INTO vouchers(code,type,value,min_order,max_discount) VALUES ('DIGO10','percent',10,20000,15000),('HEMAT5K','fixed',5000,30000,NULL)");
            $log[] = '  voucher contoh DIGO10 & HEMAT5K dibuat';
        }
        $log[] = '  ' . $name . ($existed ? ' sudah ada' : ' dibuat');
    }
    $dir = __DIR__ . '/../uploads/proofs';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    if (is_dir($dir) && !is_file($dir . '/.htaccess')) @file_put_contents($dir . '/.htaccess', "Require all denied\n");
    $log[] = ''; $log[] = 'Folder uploads/proofs siap.';
    return $log;
}

/** Jalankan ensure_schema sekali saja bila struktur belum lengkap. */
function auto_migrate(mysqli $c): void {
    $flag = __DIR__ . '/.schema_ok';
    if (is_file($flag)) return;
    try {
        $missing = false;
        foreach (array_keys(SCHEMA_TABLES) as $t) if (!schema_has_table($c, $t)) { $missing = true; break; }
        if (!$missing) foreach (array_keys(SCHEMA_ORDER_COLUMNS) as $col) if (!schema_has_column($c, 'orders', $col)) { $missing = true; break; }
        if ($missing) ensure_schema($c);
        @file_put_contents($flag, date('c'));
    } catch (Throwable $e) {
        error_log('Digosiju auto_migrate: ' . $e->getMessage());
    }
}
