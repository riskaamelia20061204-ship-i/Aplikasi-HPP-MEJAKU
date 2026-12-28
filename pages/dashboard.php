<?php
require_once __DIR__ . '/../config/config.php';
require_login();

$pdo = get_db();
$report  = get_hpp_report_data($pdo);
$items   = $report['items'];
$summary = $report['summary'];
$user    = current_user();

// Persentase komposisi biaya produksi
$totalBiaya = $summary['total_biaya_produksi'];
$pctBB  = $totalBiaya > 0 ? ($summary['total_bahan_baku'] / $totalBiaya) * 100 : 0;
$pctBP  = $totalBiaya > 0 ? ($summary['total_bahan_pendukung'] / $totalBiaya) * 100 : 0;
$pctTK  = $totalBiaya > 0 ? ($summary['total_btkl'] / $totalBiaya) * 100 : 0;
$pctBOP = $totalBiaya > 0 ? ($summary['total_bop'] / $totalBiaya) * 100 : 0;

// Data chart batang (maks 6 produk terbaru)
$chartItems = array_slice(array_reverse($items), -6);
$chartLabels = [];
$chartBiaya  = [];
$chartPend   = [];
foreach ($chartItems as $ci) {
    $chartLabels[] = $ci['nama_produk'];
    $chartBiaya[]  = round($ci['total_biaya_produksi'], 2);
    $chartPend[]   = round($ci['total_pendapatan'], 2);
}

// 5 penjualan terbaru
$recentSales = $pdo->query('SELECT j.*, p.nama_produk, p.jenis_ukuran
    FROM penjualan j
    JOIN produk p ON p.id = j.produk_id
    ORDER BY j.tanggal_penjualan DESC, j.id DESC
    LIMIT 5')->fetchAll();

$isProfit = $summary['total_keuntungan'] >= 0;

$pageTitle    = 'Dashboard';
$pageSubtitle = 'Ringkasan seluruh biaya produksi, HPP, penjualan, dan keuntungan usaha mebel';
$activeMenu   = 'dashboard';

$pageExtraScript = '<script>
document.addEventListener("DOMContentLoaded", function () {
  window.renderBarChart(
    "dashboardChart",
    ' . json_encode($chartLabels, JSON_UNESCAPED_UNICODE) . ',
    ' . json_encode($chartBiaya) . ',
    ' . json_encode($chartPend) . ',
    "Total Biaya Produksi",
    "Total Pendapatan"
  );
});
</script>';

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Banner Sambutan -->
<div class="welcome-banner">
  <div>
    <h2>Halo, <?= e($user['nama_lengkap']) ?>!</h2>
    <p>Pantau seluruh biaya produksi meja kayu, hitung Harga Pokok Produksi (HPP) per meja secara otomatis, dan evaluasi keuntungan usaha dalam satu tempat.</p>
  </div>
  <div class="welcome-actions">
    <a href="<?= e(app_url('pages/produk.php')) ?>" class="btn btn-cream">
      <?= svg_icon('plus', 'icon-sm') ?> Tambah Produk
    </a>
    <a href="<?= e(app_url('pages/laporan_keuntungan.php')) ?>" class="btn btn-outline-light">
      <?= svg_icon('laporan', 'icon-sm') ?> Laporan Keuntungan
    </a>
  </div>
</div>

<!-- Kartu Ringkasan Utama -->
<div class="stats-grid">
  <div class="stat-card stat-dark">
    <div class="stat-top">
      <span class="stat-label">Total Biaya Produksi</span>
      <span class="stat-icon"><?= svg_icon('bahan', 'icon-sm') ?></span>
    </div>
    <div class="stat-value"><?= e(format_rupiah($summary['total_biaya_produksi'])) ?></div>
    <div class="stat-sub"><?= (int) $summary['total_produk'] ?> produk • <?= (int) $summary['total_unit_produksi'] ?> unit meja</div>
  </div>

  <div class="stat-card stat-warm">
    <div class="stat-top">
      <span class="stat-label">Rata-rata HPP / Meja</span>
      <span class="stat-icon"><?= svg_icon('calc', 'icon-sm') ?></span>
    </div>
    <div class="stat-value"><?= e(format_rupiah($summary['rata_hpp_per_meja'])) ?></div>
    <div class="stat-sub">Total biaya ÷ total unit diproduksi</div>
  </div>

  <div class="stat-card stat-gold">
    <div class="stat-top">
      <span class="stat-label">Total Pendapatan</span>
      <span class="stat-icon"><?= svg_icon('penjualan', 'icon-sm') ?></span>
    </div>
    <div class="stat-value"><?= e(format_rupiah($summary['total_pendapatan'])) ?></div>
    <div class="stat-sub"><?= (int) $summary['total_unit_terjual'] ?> unit terjual • Sisa <?= (int) $summary['total_sisa_stok'] ?> unit</div>
  </div>

  <div class="stat-card <?= $isProfit ? 'stat-profit' : 'stat-loss' ?>">
    <div class="stat-top">
      <span class="stat-label"><?= $isProfit ? 'Total Keuntungan' : 'Total Kerugian' ?></span>
      <span class="stat-icon"><?= svg_icon('wallet', 'icon-sm') ?></span>
    </div>
    <div class="stat-value"><?= e(format_rupiah($summary['total_keuntungan'])) ?></div>
    <div class="stat-sub">Margin <?= e(format_angka($summary['margin_persen'], 1)) ?>% dari pendapatan</div>
  </div>
</div>

<!-- Ringkasan 4 Komponen Biaya -->
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-top">
      <span class="stat-label">Biaya Bahan Baku</span>
      <span class="badge badge-brown"><?= e(format_angka($pctBB, 1)) ?>%</span>
    </div>
    <div class="stat-value" style="font-size:18px;"><?= e(format_rupiah($summary['total_bahan_baku'])) ?></div>
    <div class="stat-sub">Kayu, tekot, papan, pelat kayu</div>
  </div>
  <div class="stat-card">
    <div class="stat-top">
      <span class="stat-label">Biaya Bahan Pendukung</span>
      <span class="badge badge-brown"><?= e(format_angka($pctBP, 1)) ?>%</span>
    </div>
    <div class="stat-value" style="font-size:18px;"><?= e(format_rupiah($summary['total_bahan_pendukung'])) ?></div>
    <div class="stat-sub">Paku, cat, amplas, dll</div>
  </div>
  <div class="stat-card">
    <div class="stat-top">
      <span class="stat-label">Tenaga Kerja (BTKL)</span>
      <span class="badge badge-brown"><?= e(format_angka($pctTK, 1)) ?>%</span>
    </div>
    <div class="stat-value" style="font-size:18px;"><?= e(format_rupiah($summary['total_btkl'])) ?></div>
    <div class="stat-sub">Non-BTKL otomatis Rp 0</div>
  </div>
  <div class="stat-card">
    <div class="stat-top">
      <span class="stat-label">Overhead Pabrik (BOP)</span>
      <span class="badge badge-brown"><?= e(format_angka($pctBOP, 1)) ?>%</span>
    </div>
    <div class="stat-value" style="font-size:18px;"><?= e(format_rupiah($summary['total_bop'])) ?></div>
    <div class="stat-sub">Listrik, mesin, penyusutan</div>
  </div>
</div>

<!-- Grafik & Proporsi Biaya -->
<div class="grid-chart">
  <div class="card" style="margin-bottom:0;">
    <div class="card-header">
      <div>
        <h3>Perbandingan Biaya Produksi vs Pendapatan</h3>
        <p>Ringkasan performa masing-masing produk meja kayu</p>
      </div>
      <a href="<?= e(app_url('pages/perhitungan_hpp.php')) ?>" class="btn btn-cream btn-sm">Lihat Rincian HPP</a>
    </div>
    <div class="card-body">
      <div class="chart-wrap">
        <canvas id="dashboardChart"></canvas>
      </div>
    </div>
  </div>

  <div class="card" style="margin-bottom:0;">
    <div class="card-header">
      <div>
        <h3>Proporsi Komponen Biaya</h3>
        <p>Distribusi dari total biaya produksi Rp <?= e(number_format($totalBiaya, 0, ',', '.')) ?></p>
      </div>
    </div>
    <div class="card-body">
      <div class="cost-bar" title="Distribusi Komponen Biaya">
        <div class="seg-bb" style="width: <?= round($pctBB, 2) ?>%;"></div>
        <div class="seg-bp" style="width: <?= round($pctBP, 2) ?>%;"></div>
        <div class="seg-tk" style="width: <?= round($pctTK, 2) ?>%;"></div>
        <div class="seg-bop" style="width: <?= round($pctBOP, 2) ?>%;"></div>
      </div>

      <div class="legend-grid">
        <div class="legend-item">
          <span class="legend-label"><span class="legend-dot seg-bb"></span> Bahan Baku</span>
          <strong><?= e(format_angka($pctBB, 1)) ?>%</strong>
        </div>
        <div class="legend-item">
          <span class="legend-label"><span class="legend-dot seg-bp"></span> Bahan Pendukung</span>
          <strong><?= e(format_angka($pctBP, 1)) ?>%</strong>
        </div>
        <div class="legend-item">
          <span class="legend-label"><span class="legend-dot seg-tk"></span> Tenaga Kerja</span>
          <strong><?= e(format_angka($pctTK, 1)) ?>%</strong>
        </div>
        <div class="legend-item">
          <span class="legend-label"><span class="legend-dot seg-bop"></span> BOP</span>
          <strong><?= e(format_angka($pctBOP, 1)) ?>%</strong>
        </div>
      </div>

      <hr style="border:none; border-top:1px solid var(--border); margin:18px 0;">

      <div style="display:flex; flex-direction:column; gap:9px; font-size:13px;">
        <div style="display:flex; justify-content:space-between;">
          <span class="text-muted">Total HPP Barang Terjual</span>
          <strong><?= e(format_rupiah($summary['total_hpp_terjual'])) ?></strong>
        </div>
        <div style="display:flex; justify-content:space-between;">
          <span class="text-muted">Total Pendapatan Penjualan</span>
          <strong><?= e(format_rupiah($summary['total_pendapatan'])) ?></strong>
        </div>
        <div style="display:flex; justify-content:space-between; padding-top:8px; border-top:1px dashed var(--border-strong);">
          <span class="fw-bold"><?= $isProfit ? 'Total Keuntungan Bersih' : 'Total Kerugian' ?></span>
          <span class="<?= $isProfit ? 'text-profit' : 'text-loss' ?>"><?= e(format_rupiah($summary['total_keuntungan'])) ?></span>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Tabel Rekap HPP Produk -->
<div class="card">
  <div class="card-header">
    <div>
      <h3>Ringkasan HPP &amp; Laba Rugi per Produk</h3>
      <p>Otomatis dihitung dari data biaya bahan baku, bahan pendukung, tenaga kerja, BOP, dan penjualan</p>
    </div>
    <div class="btn-group">
      <a href="<?= e(app_url('pages/unduh_pdf.php?type=keuntungan')) ?>" class="btn btn-primary btn-sm">
        <?= svg_icon('download', 'icon-sm') ?> Unduh PDF Laporan
      </a>
    </div>
  </div>
  <div class="card-body" style="padding-top:10px;">
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Produk Meja</th>
            <th class="text-center">Produksi</th>
            <th class="text-right">Total Biaya</th>
            <th class="text-right">HPP / Meja</th>
            <th class="text-center">Terjual</th>
            <th class="text-right">Pendapatan</th>
            <th class="text-right">Keuntungan / Rugi</th>
            <th class="text-center">Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($items)): ?>
            <tr data-empty="1">
              <td colspan="8">
                <div class="empty-state">
                  <strong>Belum ada data produk</strong>
                  Silakan tambahkan data produk meja kayu terlebih dahulu.
                </div>
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($items as $row): ?>
              <?php
                $hasSale = $row['jumlah_terjual'] > 0;
                $rowProfit = $row['keuntungan'] >= 0;
              ?>
              <tr>
                <td>
                  <a href="<?= e(app_url('pages/perhitungan_hpp.php?produk_id=' . $row['id'])) ?>" class="fw-bold"><?= e($row['nama_produk']) ?></a>
                  <div class="text-muted" style="font-size:11.5px;"><?= e($row['jenis_ukuran']) ?> • <?= e($row['label_tenaga_kerja']) ?></div>
                </td>
                <td class="text-center nowrap"><?= (int) $row['jumlah_diproduksi'] ?> unit</td>
                <td class="text-right nowrap"><?= e(format_rupiah($row['total_biaya_produksi'])) ?></td>
                <td class="text-right nowrap fw-bold"><?= e(format_rupiah($row['hpp_per_meja'])) ?></td>
                <td class="text-center nowrap"><?= (int) $row['jumlah_terjual'] ?> unit</td>
                <td class="text-right nowrap"><?= e(format_rupiah($row['total_pendapatan'])) ?></td>
                <td class="text-right nowrap <?= $hasSale ? ($rowProfit ? 'text-profit' : 'text-loss') : 'text-muted' ?>">
                  <?= $hasSale ? e(format_rupiah($row['keuntungan'])) : '-' ?>
                </td>
                <td class="text-center">
                  <?php if (!$hasSale): ?>
                    <span class="badge badge-neutral">Belum Terjual</span>
                  <?php elseif ($rowProfit): ?>
                    <span class="badge badge-profit">Untung</span>
                  <?php else: ?>
                    <span class="badge badge-loss">Rugi</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Penjualan Terbaru -->
<div class="card">
  <div class="card-header">
    <div>
      <h3>Transaksi Penjualan Terbaru</h3>
      <p>5 transaksi penjualan terakhir yang tercatat</p>
    </div>
    <a href="<?= e(app_url('pages/penjualan.php')) ?>" class="btn btn-cream btn-sm">Kelola Penjualan</a>
  </div>
  <div class="card-body" style="padding-top:10px;">
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Tanggal</th>
            <th>Produk</th>
            <th class="text-center">Jumlah Terjual</th>
            <th class="text-right">Harga Jual / Meja</th>
            <th class="text-right">Total Pendapatan</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($recentSales)): ?>
            <tr data-empty="1">
              <td colspan="5">
                <div class="empty-state"><strong>Belum ada transaksi penjualan</strong></div>
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($recentSales as $sale): ?>
              <tr>
                <td class="nowrap"><?= e(format_tanggal($sale['tanggal_penjualan'])) ?></td>
                <td>
                  <strong><?= e($sale['nama_produk']) ?></strong>
                  <div class="text-muted" style="font-size:11.5px;"><?= e($sale['jenis_ukuran']) ?></div>
                </td>
                <td class="text-center"><?= (int) $sale['jumlah_terjual'] ?> unit</td>
                <td class="text-right nowrap"><?= e(format_rupiah($sale['harga_jual'])) ?></td>
                <td class="text-right nowrap fw-bold"><?= e(format_rupiah($sale['total_pendapatan'])) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
