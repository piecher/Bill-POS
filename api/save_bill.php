<?php
// api/save_bill.php — Save completed bill and all its items
require_once '../includes/config.php';
require_once '../includes/stock_engine.php';
requireLogin();

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data || empty($data['items'])) {
    jsonResponse(['error' => 'Invalid request data'], 400);
}

$db = getDB();

try {
    $db->beginTransaction();

    // The bill number is always assigned HERE, atomically, right at the
    // moment of saving — never trust whatever preview number the client
    // was showing on screen. This is what guarantees uniqueness AND
    // means an abandoned/refreshed bill never wastes a number: the
    // counter only ever advances when a bill is actually saved.
    $billNo = generateBillNo();

    $subtotal   = floatval($data['subtotal']    ?? 0);
    $discount   = floatval($data['discount']    ?? 0);
    $grandTotal = floatval($data['grand_total'] ?? 0);
    $payMode    = in_array($data['payment_mode'] ?? '', ['CASH','UPI']) ? $data['payment_mode'] : 'CASH';
    $recvCash   = floatval($data['received_cash']  ?? 0);
    $change     = floatval($data['change_given']   ?? 0);
    $cashierId  = intval($data['cashier_id']       ?? 0);

    // Insert bill
    $stmt = $db->prepare("
        INSERT INTO bills
            (bill_no, subtotal, discount, grand_total,
             payment_mode, received_cash, change_given, status,
             created_by, completed_at)
        VALUES (?,?,?,?,?,?,?,'completed',?,NOW())
    ");
    $stmt->execute([
        $billNo,
        $subtotal, $discount, $grandTotal,
        $payMode, $recvCash, $change,
        $cashierId
    ]);
    $billId = (int)$db->lastInsertId();

    // Insert bill items
    $iStmt = $db->prepare("
        INSERT INTO bill_items (bill_id, product_id, item_name, qty, price, total)
        VALUES (?,?,?,?,?,?)
    ");
    $findProduct = $db->prepare("SELECT id FROM products WHERE product_name = ? LIMIT 1");

    foreach ($data['items'] as $item) {
        $itemName = clean($item['name'] ?? '');
        $qty      = floatval($item['qty']   ?? 1);
        $price    = floatval($item['price'] ?? 0);
        $total    = round($qty * $price, 2);

        $findProduct->execute([$itemName]);
        $productRow = $findProduct->fetch();
        $productId  = $productRow ? $productRow['id'] : null;

        $iStmt->execute([$billId, $productId, $itemName, $qty, $price, $total]);
    }

    // Deduct product stock directly for each sold item.
    // Negative stock is never blocking — see stock_engine.php.
    deductStockForBill($db, $billId, $cashierId);

    $db->commit();
    jsonResponse(['success' => true, 'bill_id' => $billId, 'bill_no' => $billNo]);

} catch (Exception $e) {
    if ($db->inTransaction()) $db->rollBack();
    logError($data['cashier_id'] ?? 0, 'SAVE_BILL', $e->getMessage(), 'api/save_bill.php');
    jsonResponse(['error' => 'Failed to save bill: ' . $e->getMessage()], 500);
}
