<?php
require_once __DIR__ . '/../config/config.php';
require_login();

$pdo = get_db();
$selectedProdukId = isset($_GET['produk_id']) ? (int) $_GET['produk_id'] : 0;
$report  = get_hpp_report_data($pdo, $selectedProdukId > 0 ? $selectedProdukId : null);
$items   = $report['items'];
$summary = $report['summary'];
$allProduk = get_all_produk($pdo);

$detail = $selectedProdukId > 0 ? get_produk_cost_breakdown($pdo, $selectedProdukId) : null;

$pageTitle    = 'Perhitungan HPP Otomatis';
$pageSubtitle = 'Total Biaya Produksi = Bahan Baku + Bahan Pendukung + BTKL + BOP • HPP/Meja = Total Biaya ÷ Jumlah Produksi';
$activeMenu   = 'perhitungan_hpp';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Kop Khusus Cetak -->
<div class="print-only print-header">
  <div>
    <h1>HPP MEJAKU — Laporan Perhitungan HPP</h1>
    <p>Harga Pokok Produksi Meja Kayu</p>
  </div>
  <div style="text-align:right; font-size:11px;">
    Dicetak: <?= e(date('d/m/Y H:i')) ?>
  </div>
</div>

<!-- Strip Rumus -->
<div class="formula-strip no-print">
  <div class="formula-box">
    <strong>Rumus 1 — Total Biaya Produksi</strong>
    <span>Biaya Bahan Baku + Biaya Bahan Pendukung + BTKL + BOP</span>
  </div>
  <div class="formula-box">
    <strong>Rumus 2 — HPP per Meja</strong>
    <span>Total Biaya Produksi ÷ Jumlah Meja yang Diproduksi</span>
  </div>
</div>

<!-- Filter & Tombol Cetak / Unduh PDF -->
<div class="card no-print">
  <div class="card-body" style="padding:16px 20px;">
    <form method="get" action="" style="display:flex; align-items:flex-end; justify-content:space-between; gap:14px; flex-wrap:wrap;">
      <div class="form-group" style="margin-bottom:0; min-width:260px; flex:1; max-width:400px;">
        <label for="produk_id">Pilih Produk untuk Rincian Lengkap</label>
        <select id="produk_id" name="produk_id" onchange="this.form.submit()">
          <option value="0">Semua Produk (Rekap Keseluruhan)</option>
          <?php foreach ($allProduk as $p): ?>
            <option value="<?= (int) $p['id'] ?>" <?= $selectedProdukId === (int) $p['id'] ? 'selected' : '' ?>>
              <?= e($p['nama_produk']) ?> — <?= e($p['jenis_ukuran']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="btn-group">
        <?php if ($selectedProdukId > 0): ?>
          <a href="<?= e(app_url('pages/perhitungan_hpp.php')) ?>" class="btn btn-cream">Lihat Semua</a>
        <?php endif; ?>
        <button type="button" class="btn btn-cream" onclick="window.print()">
          <?= svg_icon('print', 'icon-sm') ?> Cetak HPP
        </button>
        <a href="<?= e(app_url('pages/unduh_pdf.php?type=hpp' . ($selectedProdukId > 0 ? '&produk_id=' . $selectedProdukId : ''))) ?>" class="btn btn-primary">
          <?= svg_icon('download', 'icon-sm') ?> Unduh PDF HPP
        </a>
      </div>
    </form>
  </div>
</div>

<!-- Kartu Ringkasan -->
<div class="stats-grid">
  <div class="stat-card stat-dark">
    <div class="stat-top"><span class="stat-label">Biaya Bahan Baku</span></div>
    <div class="stat-value" style="font-size:19px;"><?= e(format_rupiah($summary['total_bahan_baku'])) ?></div>
    <div class="stat-sub">Kayu, tekot, papan, pelat kayu</div>
  </div>
  <div class="stat-card stat-warm">
    <div class="stat-top"><span class="stat-label">Biaya Bahan Pendukung</span></div>
    <div class="stat-value" style="font-size:19px;"><?= e(format_rupiah($summary['total_bahan_pendukung'])) ?></div>
    <div class="stat-sub">Paku, cat, amplas, dll</div>
  </div>
  <div class="stat-card stat-gold">
    <div class="stat-top"><span class="stat-label">BTKL &amp; BOP</span></div>
    <div class="stat-value" style="font-size:19px;"><?= e(format_rupiah($summary['total_btkl'] + $summary['total_bop'])) ?></div>
    <div class="stat-sub">BTKL <?= e(format_rupiah($summary['total_btkl'])) ?> + BOP <?= e(format_rupiah($summary['total_bop'])) ?></div>
  </div>
  <div class="stat-card stat-dark">
    <div class="stat-top"><span class="stat-label"><?= $selectedProdukId > 0 ? 'HPP per Meja' : 'Rata-rata HPP / Meja' ?></span></div>
    <div class="stat-value" style="font-size:19px; color:var(--brown-700);"><?= e(format_rupiah($summary['rata_hpp_per_meja'])) ?></div>
    <div class="stat-sub">Total Biaya <?= e(format_rupiah($summary['total_biaya_produksi'])) ?> ÷ <?= (int) $summary['total_unit_produksi'] ?> unit</div>
  </div>
</div>

<!-- Tabel Rekapitulasi HPP -->
<div class="card">
  <div class="card-header">
    <div>
      <h3>Rekapitulasi Perhitungan HPP</h3>
      <p>Seluruh angka dihitung otomatis langsung dari database</p>
    </div>
  </div>
  <div class="card-body" style="padding-top:10px;">
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>No</th>
            <th>Nama Produk &amp; Ukuran</th>
            <th class="text-right">Bahan Baku</th>
            <th class="text-right">Bahan Pendukung</th>
            <th class="text-right">Tenaga Kerja</th>
            <th class="text-right">BOP</th>
            <th class="text-right">Total Biaya Produksi</th>
            <th class="text-center">Jumlah Meja</th>
            <th class="text-right">HPP / Meja</th>
            <th class="text-center no-print">Rincian</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($items)): ?>
            <tr data-empty="1">
              <td colspan="10"><div class="empty-state"><strong>Belum ada data produk untuk dihitung</strong></div></td>
            </tr>
          <?php else: ?>
            <?php foreach ($items as $i => $row): ?>
              <tr>
                <td><?= $i + 1 ?></td>
                <td>
                  <strong><?= e($row['nama_produk']) ?></strong>
                  <div class="text-muted" style="font-size:11.5px;"><?= e($row['jenis_ukuran']) ?> • <?= e(format_tanggal($row['tanggal_produksi'])) ?></div>
                </td>
                <td class="text-right nowrap"><?= e(format_rupiah($row['biaya_bahan_baku'])) ?></td>
                <td class="text-right nowrap"><?= e(format_rupiah($row['biaya_bahan_pendukung'])) ?></td>
                <td class="text-right nowrap">
                  <?= e(format_rupiah($row['biaya_tenaga_kerja'])) ?>
                  <div class="text-muted" style="font-size:10.5px;"><?= e($row['label_tenaga_kerja']) ?></div>
                </td>
                <td class="text-right nowrap"><?= e(format_rupiah($row['biaya_bop'])) ?></td>
                <td class="text-right nowrap fw-bold"><?= e(format_rupiah($row['total_biaya_produksi'])) ?></td>
                <td class="text-center nowrap"><?= (int) $row['jumlah_diproduksi'] ?> unit</td>
                <td class="text-right nowrap fw-bold" style="color:var(--brown-700); background:#F7EFE4;">
                  <?= e(format_rupiah($row['hpp_per_meja'])) ?>
                </td>
                <td class="text-center no-print">
                  <a href="<?= e(app_url('pages/perhitungan_hpp.php?produk_id=' . $row['id'])) ?>" class="btn btn-cream btn-sm">Detail</a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
        <?php if (!empty($items)): ?>
          <tfoot>
            <tr>
              <td colspan="2" class="text-right">TOTAL KESELURUHAN:</td>
              <td class="text-right nowrap"><?= e(format_rupiah($summary['total_bahan_baku'])) ?></td>
              <td class="text-right nowrap"><?= e(format_rupiah($summary['total_bahan_pendukung'])) ?></td>
              <td class="text-right nowrap"><?= e(format_rupiah($summary['total_btkl'])) ?></td>
              <td class="text-right nowrap"><?= e(format_rupiah($summary['total_bop'])) ?></td>
              <td class="text-right nowrap"><?= e(format_rupiah($summary['total_biaya_produksi'])) ?></td>
              <td class="text-center nowrap"><?= (int) $summary['total_unit_produksi'] ?> unit</td>
              <td class="text-right nowrap"><?= e(format_rupiah($summary['rata_hpp_per_meja'])) ?></td>
              <td class="no-print"></td>
            </tr>
          </tfoot>
        <?php endif; ?>
      </table>
    </div>
  </div>
</div>

<!-- Rincian Lengkap 1 Produk (jika dipilih) -->
<?php if ($detail && $detail['calc']): ?>
  <?php $c = $detail['calc']; ?>
  <div class="card">
    <div class="card-header">
      <div>
        <h3>Rincian Komponen Biaya: <?= e($detail['produk']['nama_produk']) ?></h3>
        <p><?= e($detail['produk']['jenis_ukuran']) ?> • Diproduksi <?= (int) $detail['produk']['jumlah_diproduksi'] ?> unit pada <?= e(format_tanggal($detail['produk']['tanggal_produksi'], false)) ?></p>
      </div>
      <div class="btn-group no-print">
        <a href="<?= e(app_url('pages/bahan_baku.php?produk_id=' . $c['id'])) ?>" class="btn btn-cream btn-sm">+ Bahan Baku</a>
        <a href="<?= e(app_url('pages/bahan_pendukung.php?produk_id=' . $c['id'])) ?>" class="btn btn-cream btn-sm">+ Pendukung</a>
        <a href="<?= e(app_url('pages/tenaga_kerja.php?produk_id=' . $c['id'])) ?>" class="btn btn-cream btn-sm">+ Tenaga Kerja</a>
        <a href="<?= e(app_url('pages/bop.php?produk_id=' . $c['id'])) ?>" class="btn btn-cream btn-sm">+ BOP</a>
      </div>
    </div>
    <div class="card-body">
      <div class="breakdown-grid">
        <!-- 1. Bahan Baku -->
        <div>
          <h4 style="margin:0 0 8px; color:var(--brown-900);">1. Biaya Bahan Baku</h4>
          <table class="data-table">
            <thead>
              <tr><th>Bahan</th><th class="text-center">Qty</th><th class="text-right">Total</th></tr>
            </thead>
            <tbody>
              <?php if (empty($detail['bahan_baku'])): ?>
                <tr><td colspan="3" class="text-center text-muted">Belum ada data bahan baku</td></tr>
              <?php else: foreach ($detail['bahan_baku'] as $item): ?>
                <tr>
                  <td><?= e($item['nama_bahan']) ?> <small class="text-muted">(<?= e(format_rupiah($item['harga_beli'])) ?>/<?= e($item['satuan']) ?>)</small></td>
                  <td class="text-center"><?= e(format_angka($item['jumlah_digunakan'])) ?> <?= e($item['satuan']) ?></td>
                  <td class="text-right nowrap"><?= e(format_rupiah($item['total_biaya'])) ?></td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
            <tfoot><tr><td colspan="2" class="text-right">Subtotal</td><td class="text-right"><?= e(format_rupiah($c['biaya_bahan_baku'])) ?></td></tr></tfoot>
          </table>
        </div>

        <!-- 2. Bahan Pendukung -->
        <div>
          <h4 style="margin:0 0 8px; color:var(--brown-900);">2. Biaya Bahan Pendukung</h4>
          <table class="data-table">
            <thead>
              <tr><th>Bahan</th><th class="text-center">Qty</th><th class="text-right">Total</th></tr>
            </thead>
            <tbody>
              <?php if (empty($detail['bahan_pendukung'])): ?>
                <tr><td colspan="3" class="text-center text-muted">Belum ada data bahan pendukung</td></tr>
              <?php else: foreach ($detail['bahan_pendukung'] as $item): ?>
                <tr>
                  <td><?= e($item['nama_bahan']) ?> <small class="text-muted">(<?= e(format_rupiah($item['harga_beli'])) ?>/<?= e($item['satuan']) ?>)</small></td>
                  <td class="text-center"><?= e(format_angka($item['jumlah_digunakan'])) ?> <?= e($item['satuan']) ?></td>
                  <td class="text-right nowrap"><?= e(format_rupiah($item['total_biaya'])) ?></td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
            <tfoot><tr><td colspan="2" class="text-right">Subtotal</td><td class="text-right"><?= e(format_rupiah($c['biaya_bahan_pendukung'])) ?></td></tr></tfoot>
          </table>
        </div>

        <!-- 3. Tenaga Kerja -->
        <div>
          <h4 style="margin:0 0 8px; color:var(--brown-900);">3. Biaya Tenaga Kerja (BTKL / Non-BTKL)</h4>
          <table class="data-table">
            <thead>
              <tr><th>Jenis</th><th class="text-center">Pekerja</th><th class="text-right">Total</th></tr>
            </thead>
            <tbody>
              <?php if (empty($detail['tenaga_kerja'])): ?>
                <tr><td colspan="3" class="text-center text-muted">Belum ada data tenaga kerja</td></tr>
              <?php else: foreach ($detail['tenaga_kerja'] as $item): ?>
                <tr>
                  <td><strong><?= e($item['jenis_tenaga_kerja']) ?></strong> <small class="text-muted"><?= e($item['keterangan']) ?></small></td>
                  <td class="text-center"><?= (int) $item['jumlah_pekerja'] ?> org</td>
                  <td class="text-right nowrap"><?= e(format_rupiah($item['total_biaya'])) ?></td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
            <tfoot><tr><td colspan="2" class="text-right">Subtotal</td><td class="text-right"><?= e(format_rupiah($c['biaya_tenaga_kerja'])) ?></td></tr></tfoot>
          </table>
        </div>

        <!-- 4. BOP -->
        <div>
          <h4 style="margin:0 0 8px; color:var(--brown-900);">4. Biaya Overhead Pabrik (BOP)</h4>
          <table class="data-table">
            <thead>
              <tr><th>Komponen Overhead</th><th class="text-right">Biaya</th></tr>
            </thead>
            <tbody>
              <?php $bd = $c['bop_detail']; ?>
              <tr><td>Biaya Listrik</td><td class="text-right nowrap"><?= e(format_rupiah($bd ? $bd['listrik'] : 0)) ?></td></tr>
              <tr><td>Biaya Mesin Potong</td><td class="text-right nowrap"><?= e(format_rupiah($bd ? $bd['mesin_potong'] : 0)) ?></td></tr>
              <tr><td>Biaya Mesin Ketam</td><td class="text-right nowrap"><?= e(format_rupiah($bd ? $bd['mesin_ketam'] : 0)) ?></td></tr>
              <tr><td>Biaya Peralatan Lainnya</td><td class="text-right nowrap"><?= e(format_rupiah($bd ? $bd['peralatan_lain'] : 0)) ?></td></tr>
              <tr><td>Biaya Penyusutan Mesin</td><td class="text-right nowrap"><?= e(format_rupiah($bd ? $bd['penyusutan_mesin'] : 0)) ?></td></tr>
            </tbody>
            <tfoot><tr><td class="text-right">Subtotal BOP</td><td class="text-right"><?= e(format_rupiah($c['biaya_bop'])) ?></td></tr></tfoot>
          </table>
        </div>
      </div>

      <!-- Ringkasan Akhir Perhitungan -->
      <div class="calc-preview" style="margin-top:20px; margin-bottom:0; padding:18px 22px; flex-wrap:wrap;">
        <div>
          <div class="calc-preview-label">Hasil Perhitungan HPP Akhir</div>
          <div class="calc-preview-formula" style="font-size:13px;">
            Total Biaya Produksi = <?= e(format_rupiah($c['biaya_bahan_baku'])) ?> + <?= e(format_rupiah($c['biaya_bahan_pendukung'])) ?> + <?= e(format_rupiah($c['biaya_tenaga_kerja'])) ?> + <?= e(format_rupiah($c['biaya_bop'])) ?>
            = <strong><?= e(format_rupiah($c['total_biaya_produksi'])) ?></strong><br>
            HPP per Meja = <?= e(format_rupiah($c['total_biaya_produksi'])) ?> ÷ <?= (int) $c['jumlah_diproduksi'] ?> unit
          </div>
        </div>
        <div class="calc-preview-value" style="font-size:24px; color:var(--brown-900);">
          <?= e(format_rupiah($c['hpp_per_meja'])) ?> <small style="font-size:12px; color:var(--text-muted); font-weight:600;">/ meja</small>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
