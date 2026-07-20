<?php
// api/cancel_bill.php — Cancel a bill (cashier only action)
require_once '../includes/config.php';
require_once '../includes/stock_engine.php';
requireLogin();

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || empty($data['reason'])) {
    jsonResponse(['error' => 'Cancellation reason is required'], 400);
}

$db         = getDB();
$billNo     = clean($data['bill_no'] ?? '');
$reason     = clean($data['reason']  ?? '');
$cashierId  = intval($data['cashier_id'] ?? ($_SESSION['user_id'] ?? 0));

if (!$billNo) {
    // Bill was never saved (empty new bill) — nothing to do
    jsonResponse(['success' => true, 'note' => 'Bill not yet saved']);
}

try {
    $db->beginTransaction();

    // Need the bill's id (not just bill_no) to reverse its stock deduction
    $find = $db->prepare("SELECT id FROM bills WHERE bill_no=? AND status='completed' FOR UPDATE");
    $find->execute([$billNo]);
    $billRow = $find->fetch();

    if (!$billRow) {
        $db->commit();
        // Might not exist yet (brand new bill never completed)
        jsonResponse(['success' => true, 'note' => 'No saved bill to cancel']);
    }

    $billId = (int)$billRow['id'];

    $stmt = $db->prepare("
        UPDATE bills
        SET status='cancelled', cancel_reason=?, cancelled_by=?
        WHERE id=?
    ");
    $stmt->execute([$reason, $cashierId, $billId]);

    // Items are no longer considered sold — give the stock back.
    reverseStockForBill($db, $billId, $cashierId);

    $db->commit();
    jsonResponse(['success' => true]);

} catch (Exception $e) {
    if ($db->inTransaction()) $db->rollBack();
    logError($cashierId, 'CANCEL_BILL', $e->getMessage(), 'api/cancel_bill.php');
    jsonResponse(['error' => 'Failed to cancel bill: ' . $e->getMessage()], 500);
}
