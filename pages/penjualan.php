<?php
require_once __DIR__ . '/../config/config.php';
require_login();

$pdo = get_db();
$report = get_hpp_report_data($pdo);
$produkCalcList = $report['items'];
$calcById = [];
foreach ($produkCalcList as $item) {
    $calcById[(int) $item['id']] = $item;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'delete') {
        $id = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
        if ($id > 0) {
            $stmt = $pdo->prepare('DELETE FROM penjualan WHERE id = ?');
            $stmt->execute([$id]);
            set_flash('success', 'Data penjualan berhasil dihapus.');
        }
        redirect('pages/penjualan.php');
    }

    if ($action === 'create' || $action === 'update') {
        $id               = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
        $produkId         = (int) (isset($_POST['produk_id']) ? $_POST['produk_id'] : 0);
        $jumlahTerjual    = (int) (isset($_POST['jumlah_terjual']) ? $_POST['jumlah_terjual'] : 0);
        $hargaJual        = max(0, parse_number(isset($_POST['harga_jual']) ? $_POST['harga_jual'] : 0));
        $tanggalPenjualan = trim(isset($_POST['tanggal_penjualan']) ? $_POST['tanggal_penjualan'] : '');
        $keterangan       = trim(isset($_POST['keterangan']) ? $_POST['keterangan'] : '');
        $totalPendapatan  = round($jumlahTerjual * $hargaJual, 2);

        if ($produkId <= 0 || $jumlahTerjual <= 0 || $hargaJual <= 0 || $tanggalPenjualan === '') {
            set_flash('error', 'Pastikan produk dipilih, jumlah terjual > 0, harga jual > 0, dan tanggal penjualan diisi.');
            redirect('pages/penjualan.php' . ($action === 'update' ? '?edit=' . $id : ''));
        }

        if ($action === 'create') {
            $stmt = $pdo->prepare('INSERT INTO penjualan (produk_id, jumlah_terjual, harga_jual, total_pendapatan, tanggal_penjualan, keterangan) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$produkId, $jumlahTerjual, $hargaJual, $totalPendapatan, $tanggalPenjualan, $keterangan !== '' ? $keterangan : null]);
            set_flash('success', 'Transaksi penjualan berhasil ditambahkan (' . format_rupiah($totalPendapatan) . ').');
        } else {
            $stmt = $pdo->prepare('UPDATE penjualan SET produk_id = ?, jumlah_terjual = ?, harga_jual = ?, total_pendapatan = ?, tanggal_penjualan = ?, keterangan = ? WHERE id = ?');
            $stmt->execute([$produkId, $jumlahTerjual, $hargaJual, $totalPendapatan, $tanggalPenjualan, $keterangan !== '' ? $keterangan : null, $id]);
            set_flash('success', 'Data penjualan berhasil diperbarui (' . format_rupiah($totalPendapatan) . ').');
        }
        redirect('pages/penjualan.php');
    }
}

$editData = null;
$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM penjualan WHERE id = ?');
    $stmt->execute([$editId]);
    $editData = $stmt->fetch() ?: null;
}

$rows = $pdo->query('SELECT j.*, p.nama_produk, p.jenis_ukuran
    FROM penjualan j
    JOIN produk p ON p.id = j.produk_id
    ORDER BY j.tanggal_penjualan DESC, j.id DESC')->fetchAll();

$totalQty = 0;
$totalPend = 0.0;
foreach ($rows as $r) {
    $totalQty += (int) $r['jumlah_terjual'];
    $totalPend += (float) $r['total_pendapatan'];
}

$pageTitle    = 'Data Penjualan';
$pageSubtitle = 'Catat penjualan meja kayu — Total Pendapatan = Jumlah Meja Terjual × Harga Jual';
$activeMenu   = 'penjualan';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="grid-sidebar-form">
  <div class="card">
    <div class="card-header">
      <div>
        <h3><?= $editData ? 'Edit Penjualan' : 'Tambah Data Penjualan' ?></h3>
        <p>Total pendapatan &amp; estimasi laba dihitung otomatis</p>
      </div>
    </div>
    <div class="card-body">
      <?php if (empty($produkCalcList)): ?>
        <div class="alert alert-warning">
          <span class="alert-text">Tambahkan minimal 1 <strong>Data Produk</strong> terlebih dahulu.</span>
        </div>
        <a href="<?= e(app_url('pages/produk.php')) ?>" class="btn btn-primary btn-block">Tambah Data Produk</a>
      <?php else: ?>
        <form method="post" action="">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="<?= $editData ? 'update' : 'create' ?>">
          <?php if ($editData): ?>
            <input type="hidden" name="id" value="<?= (int) $editData['id'] ?>">
          <?php endif; ?>

          <div class="form-group">
            <label for="jual_produk_id">Nama Produk <span class="required">*</span></label>
            <select id="jual_produk_id" name="produk_id" required>
              <option value="" data-hpp="0" data-stok="0" data-produksi="0">-- Pilih Produk Meja --</option>
              <?php foreach ($produkCalcList as $p): ?>
                <?php $selected = $editData && (int) $editData['produk_id'] === (int) $p['id']; ?>
                <option value="<?= (int) $p['id'] ?>"
                        data-hpp="<?= e(round($p['hpp_per_meja'], 2)) ?>"
                        data-stok="<?= (int) $p['sisa_stok'] ?>"
                        data-produksi="<?= (int) $p['jumlah_diproduksi'] ?>"
                        <?= $selected ? 'selected' : '' ?>>
                  <?= e($p['nama_produk']) ?> (HPP: <?= e(format_rupiah($p['hpp_per_meja'])) ?>)
                </option>
              <?php endforeach; ?>
            </select>
            <small class="input-help" id="jual_produk_info">Pilih produk untuk melihat HPP per meja &amp; sisa stok produksi.</small>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label for="jumlah_terjual">Jumlah Meja Terjual <span class="required">*</span></label>
              <input type="number" id="jumlah_terjual" name="jumlah_terjual" min="1" step="1"
                     value="<?= e($editData ? $editData['jumlah_terjual'] : '1') ?>" required>
            </div>
            <div class="form-group">
              <label for="tanggal_penjualan">Tanggal Penjualan <span class="required">*</span></label>
              <input type="date" id="tanggal_penjualan" name="tanggal_penjualan"
                     value="<?= e($editData ? $editData['tanggal_penjualan'] : date('Y-m-d')) ?>" required>
            </div>
          </div>

          <div class="form-group">
            <label for="harga_jual">Harga Jual per Meja (Rp) <span class="required">*</span></label>
            <input type="number" id="harga_jual" name="harga_jual" min="1" step="0.01"
                   value="<?= e($editData ? $editData['harga_jual'] : '') ?>" placeholder="Contoh: 2500000" required>
          </div>

          <div class="form-group">
            <label for="keterangan">Keterangan / Pembeli (opsional)</label>
            <textarea id="keterangan" name="keterangan" placeholder="Nama pembeli atau catatan pesanan"><?= e($editData ? $editData['keterangan'] : '') ?></textarea>
          </div>

          <div class="calc-preview">
            <div>
              <div class="calc-preview-label">Total Pendapatan Otomatis</div>
              <div class="calc-preview-formula">Jumlah Terjual × Harga Jual</div>
            </div>
            <div class="calc-preview-value" id="total_pendapatan_preview">Rp 0</div>
          </div>

          <div id="jual_estimasi_laba" class="alert" style="display:none; font-size:12.5px;"></div>

          <div class="btn-group">
            <button type="submit" class="btn btn-primary" style="flex:1;">
              <?= svg_icon('check', 'icon-sm') ?> <?= $editData ? 'Simpan Perubahan' : 'Simpan Penjualan' ?>
            </button>
            <?php if ($editData): ?>
              <a href="<?= e(app_url('pages/penjualan.php')) ?>" class="btn btn-cream">Batal</a>
            <?php endif; ?>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div>
        <h3>Riwayat Penjualan Meja Kayu</h3>
        <p>Total transaksi tercatat: <?= count($rows) ?> transaksi</p>
      </div>
      <div style="min-width:210px;">
        <input type="text" placeholder="Cari penjualan..." data-table-search="jualTable">
      </div>
    </div>
    <div class="card-body" style="padding-top:10px;">
      <div class="table-responsive">
        <table class="data-table" id="jualTable">
          <thead>
            <tr>
              <th>Tanggal</th>
              <th>Produk</th>
              <th class="text-center">Terjual</th>
              <th class="text-right">Harga Jual</th>
              <th class="text-right">Total Pendapatan</th>
              <th class="text-right">Est. Laba / Rugi</th>
              <th class="text-center">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($rows)): ?>
              <tr data-empty="1">
                <td colspan="7"><div class="empty-state"><strong>Belum ada data penjualan</strong></div></td>
              </tr>
            <?php else: ?>
              <?php foreach ($rows as $r): ?>
                <?php
                  $pid = (int) $r['produk_id'];
                  $hppUnit = isset($calcById[$pid]) ? $calcById[$pid]['hpp_per_meja'] : 0.0;
                  $estProfit = (float) $r['total_pendapatan'] - ((int) $r['jumlah_terjual'] * $hppUnit);
                ?>
                <tr>
                  <td class="nowrap"><?= e(format_tanggal($r['tanggal_penjualan'])) ?></td>
                  <td>
                    <span class="fw-bold"><?= e($r['nama_produk']) ?></span>
                    <div class="text-muted" style="font-size:11.5px;"><?= e($r['keterangan'] ?: $r['jenis_ukuran']) ?></div>
                  </td>
                  <td class="text-center nowrap"><?= (int) $r['jumlah_terjual'] ?> unit</td>
                  <td class="text-right nowrap"><?= e(format_rupiah($r['harga_jual'])) ?></td>
                  <td class="text-right nowrap fw-bold"><?= e(format_rupiah($r['total_pendapatan'])) ?></td>
                  <td class="text-right nowrap <?= $estProfit >= 0 ? 'text-profit' : 'text-loss' ?>">
                    <?= e(format_rupiah($estProfit)) ?>
                  </td>
                  <td class="text-center nowrap">
                    <div class="table-actions">
                      <a href="<?= e(app_url('pages/penjualan.php?edit=' . $r['id'])) ?>" class="btn btn-edit btn-sm btn-icon" title="Edit"><?= svg_icon('edit', 'icon-sm') ?></a>
                      <form method="post" action="" style="display:inline;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm btn-icon" title="Hapus" data-confirm="Hapus data penjualan ini?">
                          <?= svg_icon('trash', 'icon-sm') ?>
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
          <?php if (!empty($rows)): ?>
            <tfoot>
              <tr>
                <td colspan="2" class="text-right">TOTAL:</td>
                <td class="text-center nowrap"><?= $totalQty ?> unit</td>
                <td></td>
                <td class="text-right nowrap"><?= e(format_rupiah($totalPend)) ?></td>
                <td colspan="2"></td>
              </tr>
            </tfoot>
          <?php endif; ?>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
