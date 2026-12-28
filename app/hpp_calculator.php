<?php
/**
 * Mesin Perhitungan HPP & Keuntungan HPP MEJAKU
 *
 * Rumus Resmi:
 * 1. Total Biaya Produksi = Biaya Bahan Baku + Biaya Bahan Pendukung + BTKL + BOP
 * 2. HPP per Meja         = Total Biaya Produksi ÷ Jumlah Meja yang Diproduksi
 * 3. Total Pendapatan     = Jumlah Meja Terjual × Harga Jual per Meja
 * 4. Total HPP Terjual    = Jumlah Meja Terjual × HPP per Meja
 * 5. Keuntungan / Rugi    = Total Pendapatan - Total HPP Barang Terjual
 */

/**
 * Mengambil seluruh daftar produk
 */
function get_all_produk(PDO $pdo): array
{
    $sql = 'SELECT p.*, u.nama_lengkap AS pembuat
            FROM produk p
            LEFT JOIN users u ON u.id = p.user_id
            ORDER BY p.tanggal_produksi DESC, p.id DESC';
    return $pdo->query($sql)->fetchAll();
}

/**
 * Menghitung ringkasan HPP dan keuntungan untuk seluruh produk (opsional filter produk_id & tanggal penjualan)
 */
function get_hpp_report_data(PDO $pdo, ?int $filterProdukId = null, ?string $startDate = null, ?string $endDate = null): array
{
    $whereProduk = [];
    $paramsProduk = [];
    if ($filterProdukId !== null && $filterProdukId > 0) {
        $whereProduk[] = 'p.id = ?';
        $paramsProduk[] = $filterProdukId;
    }

    $sqlProduk = 'SELECT p.* FROM produk p';
    if (!empty($whereProduk)) {
        $sqlProduk .= ' WHERE ' . implode(' AND ', $whereProduk);
    }
    $sqlProduk .= ' ORDER BY p.tanggal_produksi DESC, p.id DESC';

    $stmtP = $pdo->prepare($sqlProduk);
    $stmtP->execute($paramsProduk);
    $produkList = $stmtP->fetchAll();

    // Agregasi Bahan Baku per produk
    $bbMap = [];
    foreach ($pdo->query('SELECT produk_id, COALESCE(SUM(total_biaya), 0) AS total FROM bahan_baku GROUP BY produk_id')->fetchAll() as $row) {
        $bbMap[(int) $row['produk_id']] = (float) $row['total'];
    }

    // Agregasi Bahan Pendukung per produk
    $bpMap = [];
    foreach ($pdo->query('SELECT produk_id, COALESCE(SUM(total_biaya), 0) AS total FROM bahan_pendukung GROUP BY produk_id')->fetchAll() as $row) {
        $bpMap[(int) $row['produk_id']] = (float) $row['total'];
    }

    // Agregasi Tenaga Kerja per produk (termasuk status BTKL / Non-BTKL)
    $tkMap = [];
    $tkInfoMap = [];
    $tkRows = $pdo->query('SELECT produk_id, jenis_tenaga_kerja, jumlah_pekerja, total_biaya FROM tenaga_kerja')->fetchAll();
    foreach ($tkRows as $row) {
        $pid = (int) $row['produk_id'];
        if (!isset($tkMap[$pid])) {
            $tkMap[$pid] = 0.0;
            $tkInfoMap[$pid] = [
                'has_btkl'     => false,
                'has_non_btkl' => false,
                'pekerja'      => 0,
            ];
        }
        $tkMap[$pid] += (float) $row['total_biaya'];
        if ($row['jenis_tenaga_kerja'] === 'BTKL') {
            $tkInfoMap[$pid]['has_btkl'] = true;
            $tkInfoMap[$pid]['pekerja'] += (int) $row['jumlah_pekerja'];
        } else {
            $tkInfoMap[$pid]['has_non_btkl'] = true;
        }
    }

    // Agregasi BOP per produk
    $bopMap = [];
    $bopDetailMap = [];
    $bopRows = $pdo->query('SELECT produk_id,
        COALESCE(SUM(biaya_listrik), 0) AS listrik,
        COALESCE(SUM(biaya_mesin_potong), 0) AS mesin_potong,
        COALESCE(SUM(biaya_mesin_ketam), 0) AS mesin_ketam,
        COALESCE(SUM(biaya_peralatan_lain), 0) AS peralatan_lain,
        COALESCE(SUM(biaya_penyusutan_mesin), 0) AS penyusutan_mesin,
        COALESCE(SUM(total_bop), 0) AS total
        FROM bop GROUP BY produk_id')->fetchAll();
    foreach ($bopRows as $row) {
        $pid = (int) $row['produk_id'];
        $bopMap[$pid] = (float) $row['total'];
        $bopDetailMap[$pid] = $row;
    }

    // Agregasi Penjualan per produk (dengan dukungan filter rentang tanggal)
    $jualWhere = [];
    $jualParams = [];
    if ($startDate !== null && $startDate !== '') {
        $jualWhere[] = 'tanggal_penjualan >= ?';
        $jualParams[] = $startDate;
    }
    if ($endDate !== null && $endDate !== '') {
        $jualWhere[] = 'tanggal_penjualan <= ?';
        $jualParams[] = $endDate;
    }
    $sqlJual = 'SELECT produk_id,
        COALESCE(SUM(jumlah_terjual), 0) AS qty_terjual,
        COALESCE(SUM(total_pendapatan), 0) AS total_pendapatan
        FROM penjualan';
    if (!empty($jualWhere)) {
        $sqlJual .= ' WHERE ' . implode(' AND ', $jualWhere);
    }
    $sqlJual .= ' GROUP BY produk_id';

    $stmtJ = $pdo->prepare($sqlJual);
    $stmtJ->execute($jualParams);
    $jualMap = [];
    foreach ($stmtJ->fetchAll() as $row) {
        $jualMap[(int) $row['produk_id']] = [
            'qty_terjual'      => (int) $row['qty_terjual'],
            'total_pendapatan' => (float) $row['total_pendapatan'],
        ];
    }

    // Total penjualan tanpa filter tanggal (untuk hitung sisa stok riil)
    $allJualQty = [];
    foreach ($pdo->query('SELECT produk_id, COALESCE(SUM(jumlah_terjual), 0) AS qty FROM penjualan GROUP BY produk_id')->fetchAll() as $row) {
        $allJualQty[(int) $row['produk_id']] = (int) $row['qty'];
    }

    $items = [];
    $summary = [
        'total_produk'             => count($produkList),
        'total_unit_produksi'      => 0,
        'total_bahan_baku'         => 0.0,
        'total_bahan_pendukung'    => 0.0,
        'total_btkl'               => 0.0,
        'total_bop'                => 0.0,
        'total_biaya_produksi'     => 0.0,
        'rata_hpp_per_meja'        => 0.0,
        'total_unit_terjual'       => 0,
        'total_sisa_stok'          => 0,
        'total_pendapatan'         => 0.0,
        'total_hpp_terjual'        => 0.0,
        'total_keuntungan'         => 0.0,
        'rata_harga_jual'          => 0.0,
        'margin_persen'            => 0.0,
    ];

    foreach ($produkList as $p) {
        $pid         = (int) $p['id'];
        $qtyProduksi = (int) $p['jumlah_diproduksi'];

        $biayaBB  = isset($bbMap[$pid]) ? $bbMap[$pid] : 0.0;
        $biayaBP  = isset($bpMap[$pid]) ? $bpMap[$pid] : 0.0;
        $biayaTK  = isset($tkMap[$pid]) ? $tkMap[$pid] : 0.0;
        $biayaBOP = isset($bopMap[$pid]) ? $bopMap[$pid] : 0.0;

        $totalBiayaProduksi = $biayaBB + $biayaBP + $biayaTK + $biayaBOP;
        $hppPerMeja = $qtyProduksi > 0 ? ($totalBiayaProduksi / $qtyProduksi) : 0.0;

        $qtyTerjual      = isset($jualMap[$pid]) ? $jualMap[$pid]['qty_terjual'] : 0;
        $totalPendapatan = isset($jualMap[$pid]) ? $jualMap[$pid]['total_pendapatan'] : 0.0;
        $hargaJualRata   = $qtyTerjual > 0 ? ($totalPendapatan / $qtyTerjual) : 0.0;

        $totalHppTerjual = $qtyTerjual * $hppPerMeja;
        $keuntungan      = $totalPendapatan - $totalHppTerjual;
        $marginPersen    = $totalPendapatan > 0 ? (($keuntungan / $totalPendapatan) * 100) : 0.0;

        $qtyTerjualAll = isset($allJualQty[$pid]) ? $allJualQty[$pid] : 0;
        $sisaStok      = $qtyProduksi - $qtyTerjualAll;

        $tkLabel = 'Belum Diisi';
        if (isset($tkInfoMap[$pid])) {
            if ($tkInfoMap[$pid]['has_btkl'] && $tkInfoMap[$pid]['has_non_btkl']) {
                $tkLabel = 'Campuran';
            } elseif ($tkInfoMap[$pid]['has_btkl']) {
                $tkLabel = 'BTKL (' . $tkInfoMap[$pid]['pekerja'] . ' pekerja)';
            } else {
                $tkLabel = 'Non-BTKL (Rp 0)';
            }
        }

        $items[] = [
            'id'                   => $pid,
            'nama_produk'          => (string) $p['nama_produk'],
            'jenis_ukuran'         => (string) $p['jenis_ukuran'],
            'jumlah_diproduksi'    => $qtyProduksi,
            'tanggal_produksi'     => (string) $p['tanggal_produksi'],
            'keterangan'           => (string) $p['keterangan'],
            'biaya_bahan_baku'     => $biayaBB,
            'biaya_bahan_pendukung'=> $biayaBP,
            'biaya_tenaga_kerja'   => $biayaTK,
            'label_tenaga_kerja'   => $tkLabel,
            'biaya_bop'            => $biayaBOP,
            'bop_detail'           => isset($bopDetailMap[$pid]) ? $bopDetailMap[$pid] : null,
            'total_biaya_produksi' => $totalBiayaProduksi,
            'hpp_per_meja'         => $hppPerMeja,
            'jumlah_terjual'       => $qtyTerjual,
            'jumlah_terjual_all'   => $qtyTerjualAll,
            'sisa_stok'            => $sisaStok,
            'harga_jual_rata'      => $hargaJualRata,
            'total_pendapatan'     => $totalPendapatan,
            'total_hpp_terjual'    => $totalHppTerjual,
            'keuntungan'           => $keuntungan,
            'margin_persen'        => $marginPersen,
        ];

        $summary['total_unit_produksi']   += $qtyProduksi;
        $summary['total_bahan_baku']      += $biayaBB;
        $summary['total_bahan_pendukung'] += $biayaBP;
        $summary['total_btkl']            += $biayaTK;
        $summary['total_bop']             += $biayaBOP;
        $summary['total_biaya_produksi']  += $totalBiayaProduksi;
        $summary['total_unit_terjual']    += $qtyTerjual;
        $summary['total_sisa_stok']       += max(0, $sisaStok);
        $summary['total_pendapatan']      += $totalPendapatan;
        $summary['total_hpp_terjual']     += $totalHppTerjual;
        $summary['total_keuntungan']      += $keuntungan;
    }

    if ($summary['total_unit_produksi'] > 0) {
        $summary['rata_hpp_per_meja'] = $summary['total_biaya_produksi'] / $summary['total_unit_produksi'];
    }
    if ($summary['total_unit_terjual'] > 0) {
        $summary['rata_harga_jual'] = $summary['total_pendapatan'] / $summary['total_unit_terjual'];
    }
    if ($summary['total_pendapatan'] > 0) {
        $summary['margin_persen'] = ($summary['total_keuntungan'] / $summary['total_pendapatan']) * 100;
    }

    return [
        'items'   => $items,
        'summary' => $summary,
    ];
}

/**
 * Mengambil rincian lengkap biaya 1 produk untuk halaman detail perhitungan HPP
 */
function get_produk_cost_breakdown(PDO $pdo, int $produkId): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM produk WHERE id = ?');
    $stmt->execute([$produkId]);
    $produk = $stmt->fetch();
    if (!$produk) {
        return null;
    }

    $stmtBB = $pdo->prepare('SELECT * FROM bahan_baku WHERE produk_id = ? ORDER BY id ASC');
    $stmtBB->execute([$produkId]);
    $bb = $stmtBB->fetchAll();

    $stmtBP = $pdo->prepare('SELECT * FROM bahan_pendukung WHERE produk_id = ? ORDER BY id ASC');
    $stmtBP->execute([$produkId]);
    $bp = $stmtBP->fetchAll();

    $stmtTK = $pdo->prepare('SELECT * FROM tenaga_kerja WHERE produk_id = ? ORDER BY id ASC');
    $stmtTK->execute([$produkId]);
    $tk = $stmtTK->fetchAll();

    $stmtBOP = $pdo->prepare('SELECT * FROM bop WHERE produk_id = ? ORDER BY id ASC');
    $stmtBOP->execute([$produkId]);
    $bop = $stmtBOP->fetchAll();

    $stmtJual = $pdo->prepare('SELECT * FROM penjualan WHERE produk_id = ? ORDER BY tanggal_penjualan DESC, id DESC');
    $stmtJual->execute([$produkId]);
    $jual = $stmtJual->fetchAll();

    $report = get_hpp_report_data($pdo, $produkId);
    $calc = !empty($report['items']) ? $report['items'][0] : null;

    return [
        'produk'          => $produk,
        'bahan_baku'      => $bb,
        'bahan_pendukung' => $bp,
        'tenaga_kerja'    => $tk,
        'bop'             => $bop,
        'penjualan'       => $jual,
        'calc'            => $calc,
    ];
}
