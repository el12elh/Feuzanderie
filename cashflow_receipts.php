<?php
// cashflow_receipts.php?supplier=<shop>
// Downloads, as one ZIP, every receipt attached to the purchases of a shop (purchases.COMMENT).

// ---- TODO 1: same bootstrap as the page that includes cashflow.php (defines $pdo, starts the session)
include 'db.php';
include 'functions.php';
include 'queries.php';
include 'helpers.php';

// ---- TODO 2: same access check as the cashflow page (this file is reachable by URL on its own)
// if (!is_admin()) { http_response_code(403); exit('Forbidden'); }

// ---- TODO 3: folder that RECEIPT_PATH is relative to (files outside it are never served)
$receipts_dir = realpath(__DIR__ . '/receipts');

if (!class_exists('ZipArchive')) {
    http_response_code(500);
    exit('The PHP zip extension is not enabled.');
}

$supplier = trim((string)($_GET['supplier'] ?? ''));
if ($supplier === '' || $receipts_dir === false) {
    http_response_code(400);
    exit('Missing shop or receipts folder.');
}

$stmt = $pdo->prepare("SELECT p.RECEIPT_PATH, p.CREATED_AT, p.AMOUNT
    FROM purchases p
    WHERE TRIM(p.COMMENT) = :supplier
      AND p.RECEIPT_PATH IS NOT NULL AND p.RECEIPT_PATH <> ''
    ORDER BY p.CREATED_AT");
$stmt->execute([':supplier' => $supplier]);
$rows = $stmt->fetchAll();

$tmp = tempnam(sys_get_temp_dir(), 'rcpt');
$zip = new ZipArchive();
if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
    http_response_code(500);
    exit('Cannot create the archive.');
}

$added = 0;
foreach ($rows as $i => $r) {
    // RECEIPT_PATH is stored as "receipts/<filename>", relative to the project root.
    $relative_path = str_replace('\\', '/', (string)$r['RECEIPT_PATH']);
    if (str_starts_with($relative_path, 'receipts/')) {
        $relative_path = substr($relative_path, strlen('receipts/'));
    }
    $full = realpath($receipts_dir . DIRECTORY_SEPARATOR . ltrim($relative_path, '/'));
    // Path traversal guard: the file must exist and live inside the receipts folder
    if ($full === false || !is_file($full) || strpos($full, $receipts_dir . DIRECTORY_SEPARATOR) !== 0) {
        continue;
    }
    // 2026-10-28_12.50EUR_001_invoice.pdf : date, amount, a counter (avoids collisions), original name
    $name = sprintf('%s_%sEUR_%03d_%s',
        date('Y-m-d', strtotime($r['CREATED_AT'])),
        number_format(abs((float)$r['AMOUNT']), 2, '.', ''),
        $i + 1,
        basename($full));
    $zip->addFile($full, $name);
    $added++;
}
$zip->close();

if ($added === 0) {
    @unlink($tmp);
    http_response_code(404);
    exit('No receipt file found for this shop.');
}

$slug = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string)@iconv('UTF-8', 'ASCII//TRANSLIT', $supplier));
$slug = trim($slug, '_') ?: 'receipts';

header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="receipts_' . $slug . '.zip"');
header('Content-Length: ' . filesize($tmp));
readfile($tmp);
unlink($tmp);
exit;
