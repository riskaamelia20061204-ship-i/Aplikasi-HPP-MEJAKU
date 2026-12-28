<?php
/**
 * Layout Header & Sidebar Navigasi Utama (11 Menu HPP MEJAKU)
 */
$pageTitle    = isset($pageTitle) ? $pageTitle : 'Dashboard';
$pageSubtitle = isset($pageSubtitle) ? $pageSubtitle : APP_SUBTITLE;
$activeMenu   = isset($activeMenu) ? $activeMenu : 'dashboard';
$user         = current_user();
$userInitial  = $user ? strtoupper(mb_substr($user['nama_lengkap'], 0, 1, 'UTF-8')) : 'U';

$menuGroups = [
    'Utama' => [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'url' => 'pages/dashboard.php', 'icon' => 'dashboard'],
        ['key' => 'produk', 'label' => 'Data Produk', 'url' => 'pages/produk.php', 'icon' => 'produk'],
    ],
    'Komponen Biaya' => [
        ['key' => 'bahan_baku', 'label' => 'Data Bahan Baku', 'url' => 'pages/bahan_baku.php', 'icon' => 'bahan'],
        ['key' => 'bahan_pendukung', 'label' => 'Data Bahan Pendukung', 'url' => 'pages/bahan_pendukung.php', 'icon' => 'pendukung'],
        ['key' => 'tenaga_kerja', 'label' => 'Data Tenaga Kerja', 'url' => 'pages/tenaga_kerja.php', 'icon' => 'tenaga'],
        ['key' => 'bop', 'label' => 'Biaya Overhead Pabrik (BOP)', 'url' => 'pages/bop.php', 'icon' => 'bop'],
    ],
    'Kalkulasi & Laporan' => [
        ['key' => 'perhitungan_hpp', 'label' => 'Perhitungan HPP', 'url' => 'pages/perhitungan_hpp.php', 'icon' => 'calc'],
        ['key' => 'penjualan', 'label' => 'Data Penjualan', 'url' => 'pages/penjualan.php', 'icon' => 'penjualan'],
        ['key' => 'laporan_keuntungan', 'label' => 'Laporan Keuntungan', 'url' => 'pages/laporan_keuntungan.php', 'icon' => 'laporan'],
    ],
    'Sistem' => [
        ['key' => 'manajemen_pengguna', 'label' => 'Manajemen Pengguna', 'url' => 'pages/manajemen_pengguna.php', 'icon' => 'users'],
    ],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>
  <link rel="stylesheet" href="<?= e(app_url('assets/css/style.css')) ?>">
</head>
<body>
<div class="app-layout">
  <div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleSidebar()"></div>

  <aside class="sidebar" id="appSidebar" aria-label="Menu Navigasi">
    <a href="<?= e(app_url('pages/dashboard.php')) ?>" class="sidebar-brand">
      <div class="brand-mark">HM</div>
      <div class="brand-text">
        <strong><?= e(APP_NAME) ?></strong>
        <small>Harga Pokok Produksi Meja</small>
      </div>
    </a>

    <nav class="sidebar-nav">
      <?php foreach ($menuGroups as $groupLabel => $items): ?>
        <div class="nav-section-label"><?= e($groupLabel) ?></div>
        <?php foreach ($items as $item): ?>
          <a href="<?= e(app_url($item['url'])) ?>"
             class="nav-link <?= $activeMenu === $item['key'] ? 'active' : '' ?>">
            <?= svg_icon($item['icon']) ?>
            <span><?= e($item['label']) ?></span>
          </a>
        <?php endforeach; ?>
      <?php endforeach; ?>

      <a href="<?= e(app_url('logout.php')) ?>"
         class="nav-link nav-logout"
         data-confirm="Yakin ingin keluar dari aplikasi HPP MEJAKU?">
        <?= svg_icon('logout') ?>
        <span>Logout</span>
      </a>
    </nav>

    <div class="sidebar-footer">
      <span>Usaha Mebel Kayu</span>
      <span>v<?= e(APP_VERSION) ?></span>
    </div>
  </aside>

  <div class="main-wrapper">
    <header class="topbar">
      <div class="topbar-left">
        <button type="button" class="sidebar-toggle" onclick="toggleSidebar()" aria-label="Buka Menu">
          <?= svg_icon('menu') ?>
        </button>
        <div class="page-title-wrap">
          <h1><?= e($pageTitle) ?></h1>
          <p><?= e($pageSubtitle) ?></p>
        </div>
      </div>

      <div class="topbar-right">
        <span class="date-chip"><?= e(format_tanggal(date('Y-m-d'), false)) ?></span>
        <?php if ($user): ?>
          <div class="user-chip">
            <div class="user-avatar"><?= e($userInitial) ?></div>
            <div class="user-meta">
              <strong><?= e($user['nama_lengkap']) ?></strong>
              <span><?= e($user['role'] === 'admin' ? 'Admin' : 'Pengguna') ?></span>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </header>

    <main class="content-area">
      <?= render_flashes() ?>
