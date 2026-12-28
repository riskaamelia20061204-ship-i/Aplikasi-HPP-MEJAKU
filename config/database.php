<?php
/**
 * Koneksi Database PDO MySQL + Inisialisasi Skema & Data Contoh Otomatis
 */

function get_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $dsnWithDb = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

    try {
        $pdo = new PDO($dsnWithDb, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        // Jika database belum ada (Unknown database = 1049), buat otomatis
        $errorCode = (int) (isset($e->errorInfo[1]) ? $e->errorInfo[1] : 0);
        if ($errorCode === 1049) {
            try {
                $dsnNoDb = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=' . DB_CHARSET;
                $tmpPdo = new PDO($dsnNoDb, DB_USER, DB_PASS, $options);
                $dbNameSafe = preg_replace('/[^a-zA-Z0-9_]/', '', DB_NAME);
                $tmpPdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbNameSafe}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $pdo = new PDO($dsnWithDb, DB_USER, DB_PASS, $options);
            } catch (PDOException $inner) {
                render_db_error($inner->getMessage());
            }
        } else {
            render_db_error($e->getMessage());
        }
    }

    ensure_database_schema($pdo);

    return $pdo;
}

/**
 * Memastikan seluruh tabel tersedia dan akun admin + data contoh terisi pada instalasi pertama
 */
function ensure_database_schema(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $queries = [
        "CREATE TABLE IF NOT EXISTS `users` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `nama_lengkap` VARCHAR(120) NOT NULL,
            `username` VARCHAR(60) NOT NULL,
            `email` VARCHAR(120) DEFAULT NULL,
            `password` VARCHAR(255) NOT NULL,
            `role` ENUM('admin', 'user') NOT NULL DEFAULT 'user',
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_users_username` (`username`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `produk` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `nama_produk` VARCHAR(150) NOT NULL,
            `jenis_ukuran` VARCHAR(120) NOT NULL,
            `jumlah_diproduksi` INT UNSIGNED NOT NULL DEFAULT 1,
            `tanggal_produksi` DATE NOT NULL,
            `keterangan` VARCHAR(255) DEFAULT NULL,
            `user_id` INT UNSIGNED DEFAULT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_produk_tanggal` (`tanggal_produksi`),
            KEY `idx_produk_user` (`user_id`),
            CONSTRAINT `fk_produk_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `bahan_baku` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `produk_id` INT UNSIGNED NOT NULL,
            `nama_bahan` VARCHAR(120) NOT NULL,
            `satuan` VARCHAR(40) NOT NULL,
            `harga_beli` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `jumlah_digunakan` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `total_biaya` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_bb_produk` (`produk_id`),
            CONSTRAINT `fk_bb_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `bahan_pendukung` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `produk_id` INT UNSIGNED NOT NULL,
            `nama_bahan` VARCHAR(120) NOT NULL,
            `satuan` VARCHAR(40) NOT NULL,
            `harga_beli` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `jumlah_digunakan` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `total_biaya` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_bp_produk` (`produk_id`),
            CONSTRAINT `fk_bp_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `tenaga_kerja` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `produk_id` INT UNSIGNED NOT NULL,
            `jenis_tenaga_kerja` ENUM('BTKL', 'Non-BTKL') NOT NULL DEFAULT 'BTKL',
            `jumlah_pekerja` INT UNSIGNED NOT NULL DEFAULT 0,
            `upah` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `total_biaya` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `keterangan` VARCHAR(255) DEFAULT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_tk_produk` (`produk_id`),
            CONSTRAINT `fk_tk_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `bop` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `produk_id` INT UNSIGNED NOT NULL,
            `biaya_listrik` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `biaya_mesin_potong` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `biaya_mesin_ketam` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `biaya_peralatan_lain` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `biaya_penyusutan_mesin` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `total_bop` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `keterangan` VARCHAR(255) DEFAULT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_bop_produk` (`produk_id`),
            CONSTRAINT `fk_bop_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `penjualan` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `produk_id` INT UNSIGNED NOT NULL,
            `jumlah_terjual` INT UNSIGNED NOT NULL DEFAULT 1,
            `harga_jual` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `total_pendapatan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `tanggal_penjualan` DATE NOT NULL,
            `keterangan` VARCHAR(255) DEFAULT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_jual_produk` (`produk_id`),
            KEY `idx_jual_tanggal` (`tanggal_penjualan`),
            CONSTRAINT `fk_jual_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];

    foreach ($queries as $sql) {
        $pdo->exec($sql);
    }

    // Seed data awal hanya jika tabel users masih kosong
    $userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($userCount === 0) {
        seed_initial_data($pdo);
    }
}

/**
 * Mengisi akun administrator default & contoh data mebel meja kayu yang realistis
 */
function seed_initial_data(PDO $pdo): void
{
    $stmtUser = $pdo->prepare('INSERT INTO users (nama_lengkap, username, email, password, role) VALUES (?, ?, ?, ?, ?)');
    $stmtUser->execute([
        'Pemilik Mebel',
        'admin',
        'admin@hppmejaku.local',
        password_hash('admin123', PASSWORD_DEFAULT),
        'admin',
    ]);
    $adminId = (int) $pdo->lastInsertId();

    $stmtUser->execute([
        'Staff Produksi',
        'staff',
        'staff@hppmejaku.local',
        password_hash('staff123', PASSWORD_DEFAULT),
        'user',
    ]);

    // Hanya isi data contoh produk jika belum ada produk
    $produkCount = (int) $pdo->query('SELECT COUNT(*) FROM produk')->fetchColumn();
    if ($produkCount > 0) {
        return;
    }

    $stmtProduk = $pdo->prepare('INSERT INTO produk (nama_produk, jenis_ukuran, jumlah_diproduksi, tanggal_produksi, keterangan, user_id) VALUES (?, ?, ?, ?, ?, ?)');
    $stmtBB     = $pdo->prepare('INSERT INTO bahan_baku (produk_id, nama_bahan, satuan, harga_beli, jumlah_digunakan, total_biaya) VALUES (?, ?, ?, ?, ?, ?)');
    $stmtBP     = $pdo->prepare('INSERT INTO bahan_pendukung (produk_id, nama_bahan, satuan, harga_beli, jumlah_digunakan, total_biaya) VALUES (?, ?, ?, ?, ?, ?)');
    $stmtTK     = $pdo->prepare('INSERT INTO tenaga_kerja (produk_id, jenis_tenaga_kerja, jumlah_pekerja, upah, total_biaya, keterangan) VALUES (?, ?, ?, ?, ?, ?)');
    $stmtBOP    = $pdo->prepare('INSERT INTO bop (produk_id, biaya_listrik, biaya_mesin_potong, biaya_mesin_ketam, biaya_peralatan_lain, biaya_penyusutan_mesin, total_bop, keterangan) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $stmtJual   = $pdo->prepare('INSERT INTO penjualan (produk_id, jumlah_terjual, harga_jual, total_pendapatan, tanggal_penjualan, keterangan) VALUES (?, ?, ?, ?, ?, ?)');

    // --- Produk 1: Meja Makan Jati Minimalis (BTKL, Untung) ---
    $stmtProduk->execute(['Meja Makan Jati Minimalis', 'Meja Makan 180 x 90 x 75 cm', 5, '2026-12-05', 'Batch produksi awal bulan Desember', $adminId]);
    $p1 = (int) $pdo->lastInsertId();

    $stmtBB->execute([$p1, 'Kayu', 'm³', 4500000, 0.80, 3600000]);
    $stmtBB->execute([$p1, 'Papan', 'Lembar', 350000, 6.00, 2100000]);
    $stmtBB->execute([$p1, 'Tekot', 'Batang', 85000, 10.00, 850000]);
    $stmtBB->execute([$p1, 'Pelat Kayu', 'Pcs', 25000, 20.00, 500000]);

    $stmtBP->execute([$p1, 'Paku', 'Kg', 28000, 3.00, 84000]);
    $stmtBP->execute([$p1, 'Cat', 'Kaleng', 95000, 4.00, 380000]);
    $stmtBP->execute([$p1, 'Amplas', 'Lembar', 8000, 20.00, 160000]);

    $stmtTK->execute([$p1, 'BTKL', 3, 600000, 1800000, '3 tukang kayu untuk pengerjaan 1 batch']);
    $stmtBOP->execute([$p1, 180000, 120000, 100000, 76000, 150000, 626000, 'Pemakaian workshop meja makan']);
    $stmtJual->execute([$p1, 4, 2850000, 11400000, '2026-12-18', 'Pesanan pelanggan rumah makan']);

    // --- Produk 2: Meja Kerja Kayu Trembesi (Non-BTKL, Untung) ---
    $stmtProduk->execute(['Meja Kerja Kayu Trembesi', 'Meja Kerja 120 x 60 x 75 cm', 4, '2026-12-10', 'Dikerjakan sendiri oleh pemilik usaha', $adminId]);
    $p2 = (int) $pdo->lastInsertId();

    $stmtBB->execute([$p2, 'Kayu', 'Lembar', 520000, 4.00, 2080000]);
    $stmtBB->execute([$p2, 'Pelat Kayu', 'Pcs', 20000, 12.00, 240000]);

    $stmtBP->execute([$p2, 'Paku', 'Bungkus', 35000, 4.00, 140000]);
    $stmtBP->execute([$p2, 'Cat', 'Kaleng', 85000, 3.00, 255000]);

    $stmtTK->execute([$p2, 'Non-BTKL', 0, 0, 0, 'Dikerjakan sendiri oleh pemilik tanpa upah']);
    $stmtBOP->execute([$p2, 95000, 60000, 55000, 35000, 80000, 325000, 'Pemakaian listrik & mesin potong ringan']);
    $stmtJual->execute([$p2, 3, 1150000, 3450000, '2026-12-22', 'Penjualan toko online']);

    // --- Produk 3: Meja Kopi Bundar Mahoni (BTKL, Contoh Rugi) ---
    $stmtProduk->execute(['Meja Kopi Bundar Mahoni', 'Meja Kopi Diameter 70 x 45 cm', 6, '2026-12-14', 'Batch promo akhir tahun', $adminId]);
    $p3 = (int) $pdo->lastInsertId();

    $stmtBB->execute([$p3, 'Papan', 'Lembar', 260000, 6.00, 1560000]);
    $stmtBB->execute([$p3, 'Tekot', 'Batang', 45000, 12.00, 540000]);

    $stmtBP->execute([$p3, 'Cat', 'Kaleng', 90000, 3.00, 270000]);
    $stmtBP->execute([$p3, 'Paku', 'Kg', 25000, 2.00, 50000]);

    $stmtTK->execute([$p3, 'BTKL', 2, 350000, 700000, '2 tukang kayu finishing halus']);
    $stmtBOP->execute([$p3, 80000, 50000, 50000, 40000, 60000, 280000, 'Overhead produksi meja kopi']);
    $stmtJual->execute([$p3, 2, 520000, 1040000, '2026-12-24', 'Harga promo cuci gudang (contoh kerugian)']);
}

/**
 * Menampilkan halaman bantuan yang rapi jika server MySQL belum aktif
 */
function render_db_error(string $detail): void
{
    http_response_code(503);
    $safeDetail = htmlspecialchars($detail, ENT_QUOTES, 'UTF-8');
    $safeHost   = htmlspecialchars(DB_HOST, ENT_QUOTES, 'UTF-8');
    $safePort   = htmlspecialchars(DB_PORT, ENT_QUOTES, 'UTF-8');
    $safeDb     = htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8');
    $safeUser   = htmlspecialchars(DB_USER, ENT_QUOTES, 'UTF-8');

    echo <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Koneksi Database — HPP MEJAKU</title>
  <style>
    body { margin:0; font-family:'Segoe UI',system-ui,sans-serif; background:#F5EDE2; color:#3E2723; display:flex; align-items:center; justify-content:center; min-height:100vh; padding:24px; }
    .card { max-width:600px; width:100%; background:#FFFDF9; border:1px solid #E2D1BC; border-radius:18px; padding:32px; box-shadow:0 20px 50px rgba(62,39,35,0.12); }
    h1 { margin:0 0 8px; font-size:24px; color:#3E2723; }
    p { line-height:1.6; color:#5D4037; }
    .box { background:#FAF3EA; border-left:4px solid #8D5524; padding:14px 16px; border-radius:8px; font-family:monospace; font-size:13px; color:#4E342E; margin:16px 0; overflow-x:auto; }
    ol { padding-left:20px; color:#5D4037; line-height:1.7; }
    .btn { display:inline-block; margin-top:12px; padding:11px 22px; background:#5D3A1A; color:#FFFDF9; text-decoration:none; border-radius:10px; font-weight:600; }
    .btn:hover { background:#3E2723; }
  </style>
</head>
<body>
  <div class="card">
    <h1>Database MySQL Belum Terhubung</h1>
    <p>Aplikasi <strong>HPP MEJAKU</strong> membutuhkan server MySQL yang aktif untuk menyimpan seluruh data produksi, biaya, penjualan, dan pengguna.</p>
    <div class="box">
      Host: {$safeHost}:{$safePort} | Database: {$safeDb} | User: {$safeUser}<br>
      Detail: {$safeDetail}
    </div>
    <ol>
      <li>Buka <strong>Laragon</strong> (atau XAMPP) lalu klik <strong>Start All</strong> untuk menyalakan MySQL.</li>
      <li>Database <code>{$safeDb}</code>, seluruh tabel, serta akun default (<strong>admin / admin123</strong>) akan dibuat otomatis saat halaman ini dimuat ulang.</li>
      <li>Atau impor file <code>database/schema.sql</code> secara manual melalui phpMyAdmin / HeidiSQL.</li>
    </ol>
    <a class="btn" href="">Muat Ulang Halaman</a>
  </div>
</body>
</html>
HTML;
    exit;
}
