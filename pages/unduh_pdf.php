<?php
/**
 * Unduh Laporan PDF Asli (Pure PHP PDF 1.4 — 100% Offline)
 * Mendukung: ?type=keuntungan dan ?type=hpp
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/pdf_generator.php';
require_login();

$pdo = get_db();
$type           = isset($_GET['type']) && $_GET['type'] === 'hpp' ? 'hpp' : 'keuntungan';
$filterProdukId = isset($_GET['produk_id']) ? (int) $_GET['produk_id'] : 0;
$startDate      = trim(isset($_GET['start_date']) ? $_GET['start_date'] : '');
$endDate        = trim(isset($_GET['end_date']) ? $_GET['end_date'] : '');

$report  = get_hpp_report_data($pdo, $filterProdukId > 0 ? $filterProdukId : null, $startDate ?: null, $endDate ?: null);
$items   = $report['items'];
$summary = $report['summary'];

$profitGreen = [20, 108, 67];
$lossRed     = [176, 42, 55];
$brownDark   = [62, 39, 35];
$brownMid    = [93, 58, 26];

$periodeLabel = 'Semua Periode';
if ($startDate !== '' || $endDate !== '') {
    $periodeLabel = ($startDate ? format_tanggal($startDate) : 'Awal') . ' s/d ' . ($endDate ? format_tanggal($endDate) : 'Sekarang');
}

if ($type === 'hpp') {
    $pdf = new SimplePdf('L', 'Laporan Perhitungan HPP - HPP MEJAKU');
    $pdf->drawHeaderBanner(
        'LAPORAN PERHITUNGAN HPP',
        'Harga Pokok Produksi Meja Kayu (Bahan Baku + Bahan Pendukung + BTKL + BOP)',
        'Produk: ' . ($filterProdukId > 0 && !empty($items) ? $items[0]['nama_produk'] : 'Semua Produk')
    );

    $pdf->drawSummaryCards([
        ['label' => 'TOTAL BAHAN BAKU', 'value' => format_rupiah($summary['total_bahan_baku']), 'sub' => 'Kayu, tekot, papan, pelat kayu', 'color' => $brownDark],
        ['label' => 'BAHAN PENDUKUNG', 'value' => format_rupiah($summary['total_bahan_pendukung']), 'sub' => 'Paku, cat, amplas, dll', 'color' => $brownMid],
        ['label' => 'BTKL + BOP', 'value' => format_rupiah($summary['total_btkl'] + $summary['total_bop']), 'sub' => 'BTKL ' . format_rupiah($summary['total_btkl']), 'color' => [156, 102, 68]],
        ['label' => 'RATA-RATA HPP / MEJA', 'value' => format_rupiah($summary['rata_hpp_per_meja']), 'sub' => $summary['total_unit_produksi'] . ' unit diproduksi', 'color' => $brownDark, 'bg' => [243, 232, 216]],
    ]);

    $columns = [
        ['label' => 'No', 'width' => 26, 'align' => 'C'],
        ['label' => 'Nama Produk Meja', 'width' => 152, 'align' => 'L'],
        ['label' => 'Bahan Baku', 'width' => 86, 'align' => 'R'],
        ['label' => 'Pendukung', 'width' => 80, 'align' => 'R'],
        ['label' => 'Tenaga Kerja', 'width' => 84, 'align' => 'R'],
        ['label' => 'BOP', 'width' => 76, 'align' => 'R'],
        ['label' => 'Total Biaya', 'width' => 94, 'align' => 'R'],
        ['label' => 'Qty', 'width' => 44, 'align' => 'C'],
        ['label' => 'HPP / Meja', 'width' => 127.89, 'align' => 'R'],
    ];

    $onNewPage = function ($doc) use ($columns) {
        $doc->drawTableHeader($columns);
    };
    $pdf->drawTableHeader($columns);

    foreach ($items as $idx => $row) {
        $pdf->drawTableRow($columns, [
            (string) ($idx + 1),
            $row['nama_produk'],
            format_rupiah($row['biaya_bahan_baku']),
            format_rupiah($row['biaya_bahan_pendukung']),
            format_rupiah($row['biaya_tenaga_kerja']),
            format_rupiah($row['biaya_bop']),
            ['text' => format_rupiah($row['total_biaya_produksi']), 'bold' => true],
            $row['jumlah_diproduksi'] . ' unit',
            ['text' => format_rupiah($row['hpp_per_meja']), 'bold' => true, 'color' => $brownMid],
        ], $idx % 2 === 1, 21, $onNewPage);
    }

    $pdf->drawTableFooter($columns, [
        '',
        'TOTAL KESELURUHAN',
        format_rupiah($summary['total_bahan_baku']),
        format_rupiah($summary['total_bahan_pendukung']),
        format_rupiah($summary['total_btkl']),
        format_rupiah($summary['total_bop']),
        format_rupiah($summary['total_biaya_produksi']),
        $summary['total_unit_produksi'] . ' unit',
        format_rupiah($summary['rata_hpp_per_meja']),
    ]);

    $pdf->download('Laporan_HPP_MEJAKU_' . date('Ymd_His') . '.pdf');
}

// Default: Laporan Keuntungan
$isProfit = $summary['total_keuntungan'] >= 0;
$statusColor = $isProfit ? $profitGreen : $lossRed;
$statusBg    = $isProfit ? [230, 244, 236] : [252, 234, 234];

$pdf = new SimplePdf('L', 'Laporan Keuntungan - HPP MEJAKU');
$pdf->drawHeaderBanner(
    'LAPORAN KEUNTUNGAN USAHA',
    'Rumus: Keuntungan = Total Pendapatan - Total HPP Barang Terjual',
    'Periode: ' . $periodeLabel
);

$pdf->drawSummaryCards([
    ['label' => 'TOTAL BIAYA PRODUKSI', 'value' => format_rupiah($summary['total_biaya_produksi']), 'sub' => $summary['total_unit_produksi'] . ' unit diproduksi', 'color' => $brownDark],
    ['label' => 'TOTAL PENDAPATAN', 'value' => format_rupiah($summary['total_pendapatan']), 'sub' => $summary['total_unit_terjual'] . ' unit terjual', 'color' => $brownMid],
    ['label' => 'TOTAL HPP TERJUAL', 'value' => format_rupiah($summary['total_hpp_terjual']), 'sub' => 'Qty terjual x HPP / meja', 'color' => [156, 102, 68]],
    ['label' => $isProfit ? 'TOTAL KEUNTUNGAN' : 'TOTAL KERUGIAN', 'value' => format_rupiah($summary['total_keuntungan']), 'sub' => 'Margin ' . format_angka($summary['margin_persen'], 1) . '%', 'color' => $statusColor, 'bg' => $statusBg, 'border' => $statusColor],
]);

$columns = [
    ['label' => 'No', 'width' => 24, 'align' => 'C'],
    ['label' => 'Nama Produk', 'width' => 136, 'align' => 'L'],
    ['label' => 'Biaya Produksi', 'width' => 84, 'align' => 'R'],
    ['label' => 'HPP / Meja', 'width' => 80, 'align' => 'R'],
    ['label' => 'Harga Jual', 'width' => 78, 'align' => 'R'],
    ['label' => 'Terjual', 'width' => 45, 'align' => 'C'],
    ['label' => 'Pendapatan', 'width' => 84, 'align' => 'R'],
    ['label' => 'HPP Terjual', 'width' => 82, 'align' => 'R'],
    ['label' => 'Untung / Rugi', 'width' => 92, 'align' => 'R'],
    ['label' => 'Status', 'width' => 64.89, 'align' => 'C'],
];

$onNewPage = function ($doc) use ($columns) {
    $doc->drawTableHeader($columns);
};
$pdf->drawTableHeader($columns);

foreach ($items as $idx => $row) {
    $hasSale   = $row['jumlah_terjual'] > 0;
    $rowProfit = $row['keuntungan'] >= 0;
    $rowColor  = $hasSale ? ($rowProfit ? $profitGreen : $lossRed) : [120, 96, 80];
    $rowStatus = !$hasSale ? 'Belum Terjual' : ($rowProfit ? 'Keuntungan' : 'Kerugian');

    $pdf->drawTableRow($columns, [
        (string) ($idx + 1),
        $row['nama_produk'],
        format_rupiah($row['total_biaya_produksi']),
        format_rupiah($row['hpp_per_meja']),
        $hasSale ? format_rupiah($row['harga_jual_rata']) : '-',
        $row['jumlah_terjual'] . ' unit',
        format_rupiah($row['total_pendapatan']),
        format_rupiah($row['total_hpp_terjual']),
        ['text' => $hasSale ? format_rupiah($row['keuntungan']) : 'Rp 0', 'bold' => $hasSale, 'color' => $rowColor],
        ['text' => $rowStatus, 'bold' => $hasSale, 'color' => $rowColor],
    ], $idx % 2 === 1, 21, $onNewPage);
}

$pdf->drawTableFooter($columns, [
    '',
    'TOTAL KESELURUHAN',
    format_rupiah($summary['total_biaya_produksi']),
    format_rupiah($summary['rata_hpp_per_meja']),
    $summary['total_unit_terjual'] > 0 ? format_rupiah($summary['rata_harga_jual']) : '-',
    $summary['total_unit_terjual'] . ' unit',
    format_rupiah($summary['total_pendapatan']),
    format_rupiah($summary['total_hpp_terjual']),
    ['text' => format_rupiah($summary['total_keuntungan']), 'color' => $statusColor],
    ['text' => $isProfit ? 'UNTUNG' : 'RUGI', 'color' => $statusColor],
]);

$pdf->moveY(26);
$pdf->ensureSpace(50);
$ySign = $pdf->getY();
$pdf->text(570, $ySign, 'Mengetahui, Pemilik Usaha Mebel', 8.5, 'normal', $brownDark, 'C', 210);
$pdf->line(595, $ySign + 42, 755, $ySign + 42, $brownDark, 0.7);
$pdf->text(570, $ySign + 46, current_user()['nama_lengkap'], 8.5, 'bold', $brownDark, 'C', 210);

$pdf->download('Laporan_Keuntungan_HPP_MEJAKU_' . date('Ymd_His') . '.pdf');
