<?php
/**
 * Konfigurasi Utama Aplikasi HPP MEJAKU
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Makassar');

define('APP_NAME', 'HPP MEJAKU');
define('APP_FULL_NAME', 'Harga Pokok Produksi Meja');
define('APP_SUBTITLE', 'Sistem Kalkulasi Biaya Produksi & Keuntungan Usaha Mebel');
define('APP_VERSION', '1.0.0');

// Konfigurasi Database MySQL (mendukung override lewat environment variable)
define('DB_HOST', getenv('DB_HOST') !== false ? getenv('DB_HOST') : '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') !== false ? getenv('DB_PORT') : '3306');
define('DB_NAME', getenv('DB_NAME') !== false ? getenv('DB_NAME') : 'hpp_mejaku');
define('DB_USER', getenv('DB_USER') !== false ? getenv('DB_USER') : 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Menghitung base URL aplikasi secara dinamis agar bekerja di subfolder Laragon maupun php -S
 */
if (!defined('BASE_URL')) {
    $scriptName = str_replace('\\', '/', isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '/index.php');
    $dir = str_replace('\\', '/', dirname($scriptName));
    // Jika file berada di dalam /pages atau /api, naik satu level ke root aplikasi
    if (preg_match('#/(pages|api)$#', $dir)) {
        $dir = dirname($dir);
    }
    $dir = rtrim(str_replace('\\', '/', $dir), '/');
    define('BASE_URL', $dir === '' ? '' : $dir);
}

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../app/hpp_calculator.php';
