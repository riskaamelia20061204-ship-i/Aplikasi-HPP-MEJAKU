<?php
/**
 * Endpoint JSON Ringkasan HPP & Keuntungan
 */
require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Silakan login terlebih dahulu.']);
    exit;
}

$pdo = get_db();
$produkId = isset($_GET['produk_id']) ? (int) $_GET['produk_id'] : 0;
$report = get_hpp_report_data($pdo, $produkId > 0 ? $produkId : null);

echo json_encode([
    'ok'      => true,
    'summary' => $report['summary'],
    'items'   => $report['items'],
], JSON_UNESCAPED_UNICODE);
