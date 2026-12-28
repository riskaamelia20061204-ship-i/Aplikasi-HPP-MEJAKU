<?php
require_once __DIR__ . '/../config/config.php';
require_login();

$pdo = get_db();
$allProduk = get_all_produk($pdo);

$filterProdukId = isset($_GET['produk_id']) ? (int) $_GET['produk_id'] : 0;
$startDate      = trim(isset($_GET['start_date']) ? $_GET['start_date'] : '');
$endDate        = trim(isset($_GET['end_date']) ? $_GET['end_date'] : '');

$report  = get_hpp_report_data($pdo, $filterProdukId > 0 ? $filterProdukId : null, $startDate ?: null, $endDate ?: null);
$items   = $report['items'];
$summary = $report['summary'];

$isProfit = $summary['total_keuntungan'] >= 0;

$pdfQuery = http_build_query([
    'type'       => 'keuntungan',
    'produk_id'  => $filterProdukId,
    'start_date' => $startDate,
    'end_date'   => $endDate,
]);

$pageTitle    = 'Laporan Keuntungan';
$pageSubtitle = 'Keuntungan = Total Pendapatan - Total HPP Barang Terjual (Hijau = Untung, Merah = Rugi)';
$activeMenu   = 'laporan_keuntungan';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Kop Khusus Cetak -->
<div class="print-only print-header">
  <div>
    <h1>HPP MEJAKU — Laporan Keuntungan Usaha</h1>
    <p>Analisis Harga Pokok Produksi, Pendapatan, dan Laba / Rugi Penjualan Meja Kayu</p>
  </div>
  <div style="text-align:right; font-size:11px;">
    <?php if ($startDate || $endDate): ?>
      Periode: <?= e($startDate ? format_tanggal($startDate) : 'Awal') ?> s/d <?= e($endDate ? format_tanggal($endDate) : 'Sekarang') ?><br>
    <?php endif; ?>
    Dicetak: <?= e(date('d/m/Y H:i')) ?>
  </div>
</div>

<!-- Filter & Tombol Cetak / PDF -->
<div class="card no-print">
  <div class="card-body" style="padding:16px 20px;">
    <form method="get" action="" style="display:flex; align-items:flex-end; gap:12px; flex-wrap:wrap;">
      <div class="form-group" style="margin-bottom:0; min-width:200px; flex:1.3;">
        <label for="produk_id">Filter Produk</label>
        <select id="produk_id" name="produk_id">
          <option value="0">Semua Produk</option>
          <?php foreach ($allProduk as $p): ?>
            <option value="<?= (int) $p['id'] ?>" <?= $filterProdukId === (int) $p['id'] ? 'selected' : '' ?>>
              <?= e($p['nama_produk']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group" style="margin-bottom:0; min-width:155px; flex:1;">
        <label for="start_date">Penjualan Dari</label>
        <input type="date" id="start_date" name="start_date" value="<?= e($startDate) ?>">
      </div>
      <div class="form-group" style="margin-bottom:0; min-width:155px; flex:1;">
        <label for="end_date">Sampai Tanggal</label>
        <input type="date" id="end_date" name="end_date" value="<?= e($endDate) ?>">
      </div>
      <div class="btn-group">
        <button type="submit" class="btn btn-secondary">Terapkan</button>
        <?php if ($filterProdukId > 0 || $startDate !== '' || $endDate !== ''): ?>
          <a href="<?= e(app_url('pages/laporan_keuntungan.php')) ?>" class="btn btn-cream">Reset</a>
        <?php endif; ?>
        <button type="button" class="btn btn-cream" onclick="window.print()">
          <?= svg_icon('print', 'icon-sm') ?> Cetak
        </button>
        <a href="<?= e(app_url('pages/unduh_pdf.php?' . $pdfQuery)) ?>" class="btn btn-primary">
          <?= svg_icon('download', 'icon-sm') ?> Unduh PDF
        </a>
      </div>
    </form>
  </div>
</div>

<!-- Kartu Ringkasan Laba Rugi -->
<div class="stats-grid">
  <div class="stat-card stat-dark">
    <div class="stat-top"><span class="stat-label">Total Biaya Produksi</span></div>
    <div class="stat-value" style="font-size:19px;"><?= e(format_rupiah($summary['total_biaya_produksi'])) ?></div>
    <div class="stat-sub"><?= (int) $summary['total_unit_produksi'] ?> unit diproduksi</div>
  </div>
  <div class="stat-card stat-warm">
    <div class="stat-top"><span class="stat-label">Total Pendapatan</span></div>
    <div class="stat-value" style="font-size:19px;"><?= e(format_rupiah($summary['total_pendapatan'])) ?></div>
    <div class="stat-sub"><?= (int) $summary['total_unit_terjual'] ?> unit terjual</div>
  </div>
  <div class="stat-card stat-gold">
    <div class="stat-top"><span class="stat-label">Total HPP Barang Terjual</span></div>
    <div class="stat-value" style="font-size:19px;"><?= e(format_rupiah($summary['total_hpp_terjual'])) ?></div>
    <div class="stat-sub">Jumlah terjual × HPP per meja</div>
  </div>
  <div class="stat-card <?= $isProfit ? 'stat-profit' : 'stat-loss' ?>">
    <div class="stat-top">
      <span class="stat-label"><?= $isProfit ? 'Total Keuntungan' : 'Total Kerugian' ?></span>
      <span class="badge <?= $isProfit ? 'badge-profit' : 'badge-loss' ?>"><?= $isProfit ? 'Untung' : 'Rugi' ?></span>
    </div>
    <div class="stat-value" style="font-size:20px;"><?= e(format_rupiah($summary['total_keuntungan'])) ?></div>
    <div class="stat-sub">Margin <?= e(format_angka($summary['margin_persen'], 1)) ?>% dari pendapatan</div>
  </div>
</div>

<!-- Rumus Penjelasan -->
<div class="formula-box no-print" style="margin-bottom:20px;">
  <strong>Rumus Laporan Keuntungan</strong>
  <span>
    Keuntungan = Total Pendapatan − Total HPP Barang Terjual
    &nbsp;|&nbsp;
    <span class="text-profit">Warna Hijau = Keuntungan (&ge; Rp 0)</span>
    &nbsp;|&nbsp;
    <span class="text-loss">Warna Merah = Kerugian (&lt; Rp 0)</span>
  </span>
</div>

<!-- Tabel Laporan Keuntungan Lengkap -->
<div class="card">
  <div class="card-header">
    <div>
      <h3>Rincian Laporan Keuntungan per Produk</h3>
      <p>Menampilkan total biaya produksi, HPP/meja, harga jual/meja, jumlah terjual, pendapatan, HPP terjual, dan laba/rugi</p>
    </div>
  </div>
  <div class="card-body" style="padding-top:10px;">
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>No</th>
            <th>Produk Meja</th>
            <th class="text-right">Total Biaya Produksi</th>
            <th class="text-right">HPP / Meja</th>
            <th class="text-right">Harga Jual / Meja</th>
            <th class="text-center">Jml Terjual</th>
            <th class="text-right">Total Pendapatan</th>
            <th class="text-right">Total HPP Terjual</th>
            <th class="text-right">Keuntungan / Rugi</th>
            <th class="text-center">Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($items)): ?>
            <tr data-empty="1">
              <td colspan="10"><div class="empty-state"><strong>Belum ada data untuk ditampilkan</strong></div></td>
            </tr>
          <?php else: ?>
            <?php foreach ($items as $i => $row): ?>
              <?php
                $hasSale = $row['jumlah_terjual'] > 0;
                $rowProfit = $row['keuntungan'] >= 0;
              ?>
              <tr>
                <td><?= $i + 1 ?></td>
                <td>
                  <strong><?= e($row['nama_produk']) ?></strong>
                  <div class="text-muted" style="font-size:11px;"><?= e($row['jenis_ukuran']) ?></div>
                </td>
                <td class="text-right nowrap"><?= e(format_rupiah($row['total_biaya_produksi'])) ?></td>
                <td class="text-right nowrap"><?= e(format_rupiah($row['hpp_per_meja'])) ?></td>
                <td class="text-right nowrap"><?= $hasSale ? e(format_rupiah($row['harga_jual_rata'])) : '-' ?></td>
                <td class="text-center nowrap"><?= (int) $row['jumlah_terjual'] ?> unit</td>
                <td class="text-right nowrap"><?= e(format_rupiah($row['total_pendapatan'])) ?></td>
                <td class="text-right nowrap"><?= e(format_rupiah($row['total_hpp_terjual'])) ?></td>
                <td class="text-right nowrap <?= $hasSale ? ($rowProfit ? 'text-profit' : 'text-loss') : 'text-muted' ?>"
                    style="<?= $hasSale ? ($rowProfit ? 'background:#ECF8F1;' : 'background:#FDF0F0;') : '' ?>">
                  <?= $hasSale ? e(format_rupiah($row['keuntungan'])) : 'Rp 0' ?>
                </td>
                <td class="text-center">
                  <?php if (!$hasSale): ?>
                    <span class="badge badge-neutral">Belum Terjual</span>
                  <?php elseif ($rowProfit): ?>
                    <span class="badge badge-profit">Keuntungan</span>
                  <?php else: ?>
                    <span class="badge badge-loss">Kerugian</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
        <?php if (!empty($items)): ?>
          <tfoot>
            <tr>
              <td colspan="2" class="text-right">TOTAL KESELURUHAN:</td>
              <td class="text-right nowrap"><?= e(format_rupiah($summary['total_biaya_produksi'])) ?></td>
              <td class="text-right nowrap"><?= e(format_rupiah($summary['rata_hpp_per_meja'])) ?></td>
              <td class="text-right nowrap"><?= $summary['total_unit_terjual'] > 0 ? e(format_rupiah($summary['rata_harga_jual'])) : '-' ?></td>
              <td class="text-center nowrap"><?= (int) $summary['total_unit_terjual'] ?> unit</td>
              <td class="text-right nowrap"><?= e(format_rupiah($summary['total_pendapatan'])) ?></td>
              <td class="text-right nowrap"><?= e(format_rupiah($summary['total_hpp_terjual'])) ?></td>
              <td class="text-right nowrap <?= $isProfit ? 'text-profit' : 'text-loss' ?>">
                <?= e(format_rupiah($summary['total_keuntungan'])) ?>
              </td>
              <td class="text-center">
                <span class="badge <?= $isProfit ? 'badge-profit' : 'badge-loss' ?>"><?= $isProfit ? 'Untung' : 'Rugi' ?></span>
              </td>
            </tr>
          </tfoot>
        <?php endif; ?>
      </table>
    </div>
  </div>
</div>

<!-- Area Tanda Tangan Cetak -->
<div class="print-only" style="margin-top:32px;">
  <div style="display:flex; justify-content:flex-end;">
    <div style="text-align:center; width:220px;">
      <div><?= e(format_tanggal(date('Y-m-d'), false)) ?></div>
      <div style="margin-bottom:54px;">Pemilik Usaha Mebel</div>
      <div style="border-top:1px solid #3E2723; padding-top:4px; font-weight:700;"><?= e(current_user()['nama_lengkap']) ?></div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
