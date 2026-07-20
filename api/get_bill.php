<?php
require_once '../includes/config.php';
requireLogin('cashier');

header('Content-Type: application/json');
$db = getDB();

$billId = isset($_GET['bill_id']) ? (int)$_GET['bill_id'] : 0;
$billNo = isset($_GET['bill_no']) ? trim($_GET['bill_no']) : '';

if (!$billId && $billNo === '') {
    echo json_encode(['success' => false, 'error' => 'bill_id or bill_no required']);
    exit;
}

if ($billId) {
    $stmt = $db->prepare("SELECT * FROM bills WHERE id = ?");
    $stmt->execute([$billId]);
} else {
    $stmt = $db->prepare("SELECT * FROM bills WHERE bill_no = ?");
    $stmt->execute([$billNo]);
}
$bill = $stmt->fetch();

if (!$bill) {
    echo json_encode(['success' => false, 'error' => 'Bill not found']);
    exit;
}

if ($bill['status'] === 'cancelled') {
    echo json_encode(['success' => false, 'error' => 'This bill is already cancelled and cannot be edited']);
    exit;
}

$itemsStmt = $db->prepare("SELECT id, product_id, item_name, qty, price, total FROM bill_items WHERE bill_id = ? ORDER BY id ASC");
$itemsStmt->execute([$bill['id']]);
$items = $itemsStmt->fetchAll();

echo json_encode([
    'success' => true,
    'bill'    => $bill,
    'items'   => $items
]);
