<?php
require_once '../includes/config.php';
require_once '../includes/stock_engine.php';
requireLogin('cashier');
$user = getCurrentUser();

header('Content-Type: application/json');
$db = getDB();

$input = json_decode(file_get_contents('php://input'), true);

$billId = isset($input['bill_id']) ? (int)$input['bill_id'] : 0;
$items  = isset($input['items']) && is_array($input['items']) ? $input['items'] : [];
$discount = isset($input['discount']) ? (float)$input['discount'] : null;
$reason = isset($input['reason']) ? trim($input['reason']) : '';
$paymentMode = isset($input['payment_mode']) ? $input['payment_mode'] : null;
$receivedCash = isset($input['received_cash']) ? (float)$input['received_cash'] : null;

if (!$billId) {
    echo json_encode(['success' => false, 'error' => 'bill_id required']);
    exit;
}
if ($reason === '') {
    echo json_encode(['success' => false, 'error' => 'A reason for the edit is required']);
    exit;
}

try {
    $db->beginTransaction();

    // Lock the bill row so two cashiers can't edit it at once
    $stmt = $db->prepare("SELECT * FROM bills WHERE id = ? FOR UPDATE");
    $stmt->execute([$billId]);
    $bill = $stmt->fetch();

    if (!$bill) {
        $db->rollBack();
        echo json_encode(['success' => false, 'error' => 'Bill not found']);
        exit;
    }
    if ($bill['status'] === 'cancelled') {
        $db->rollBack();
        echo json_encode(['success' => false, 'error' => 'This bill is already cancelled']);
        exit;
    }

    // Load existing items for the audit log diff
    $oldItemsStmt = $db->prepare("SELECT item_name, qty FROM bill_items WHERE bill_id = ?");
    $oldItemsStmt->execute([$billId]);
    $oldItems = $oldItemsStmt->fetchAll();
    $oldSummary = [];
    foreach ($oldItems as $oi) {
        $oldSummary[$oi['item_name']] = (float)$oi['qty'];
    }

    // Validate + normalise incoming items
    $cleanItems = [];
    foreach ($items as $it) {
        $qty = isset($it['qty']) ? (float)$it['qty'] : 0;
        $price = isset($it['price']) ? (float)$it['price'] : 0;
        $name = isset($it['item_name']) ? trim($it['item_name']) : '';
        if ($name === '' || $qty <= 0) continue; // skip invalid/zeroed rows
        $cleanItems[] = [
            'product_id' => isset($it['product_id']) ? (int)$it['product_id'] : null,
            'item_name'  => $name,
            'qty'        => $qty,
            'price'      => $price,
            'total'      => round($qty * $price, 2)
        ];
    }

    $newSummary = [];
    foreach ($cleanItems as $ci) {
        $newSummary[$ci['item_name']] = ($newSummary[$ci['item_name']] ?? 0) + $ci['qty'];
    }

    // Build a short human-readable diff for the audit log
    $changesLines = [];
    $allNames = array_unique(array_merge(array_keys($oldSummary), array_keys($newSummary)));
    foreach ($allNames as $name) {
        $oldQty = $oldSummary[$name] ?? 0;
        $newQty = $newSummary[$name] ?? 0;
        if ($oldQty == $newQty) continue;
        if ($oldQty == 0) {
            $changesLines[] = "+ Added {$name} x{$newQty}";
        } elseif ($newQty == 0) {
            $changesLines[] = "- Removed {$name} (was x{$oldQty})";
        } else {
            $changesLines[] = "~ {$name}: {$oldQty} -> {$newQty}";
        }
    }
    $itemsActuallyChanged = count($changesLines) > 0;
    $changesText = $itemsActuallyChanged ? implode("\n", $changesLines) : 'No item changes (totals/discount only)';

    // Fully empty bill after edit = treat as a cancellation.
    // IMPORTANT: when cancelling, we deliberately do NOT touch bill_items
    // or zero the totals — an admin "view cancelled bills" screen needs
    // to see exactly what was originally ordered and what it would have
    // been worth. The bill is excluded from sales purely via `status`,
    // not by destroying its data.
    $isNowCancelled = count($cleanItems) === 0;

    if ($isNowCancelled) {
        $subtotal = (float)$bill['subtotal'];
        $finalDiscount = (float)$bill['discount'];
        $grandTotal = (float)$bill['grand_total'];
        $finalPaymentMode = $bill['payment_mode'];
        $finalReceivedCash = (float)$bill['received_cash'];
        $changeGiven = (float)$bill['change_given'];
        // bill_items left untouched — original order stays on record

        // Items are no longer considered sold — give the stock back.
        reverseStockForBill($db, $billId, $user['id']);
    } else {
        $subtotal = 0;
        foreach ($cleanItems as $ci) $subtotal += $ci['total'];

        $finalDiscount = $discount !== null ? $discount : (float)$bill['discount'];
        $grandTotal = max(0, round($subtotal - $finalDiscount, 2));

        $finalPaymentMode = $paymentMode ?: $bill['payment_mode'];
        $finalReceivedCash = $receivedCash !== null ? $receivedCash : (float)$bill['received_cash'];
        $changeGiven = $finalPaymentMode === 'CASH' ? max(0, round($finalReceivedCash - $grandTotal, 2)) : 0;

        // Replace item rows only when the bill is still live
        $db->prepare("DELETE FROM bill_items WHERE bill_id = ?")->execute([$billId]);
        $insertItem = $db->prepare("INSERT INTO bill_items (bill_id, product_id, item_name, qty, price, total) VALUES (?,?,?,?,?,?)");
        foreach ($cleanItems as $ci) {
            $insertItem->execute([$billId, $ci['product_id'], $ci['item_name'], $ci['qty'], $ci['price'], $ci['total']]);
        }

        // Stock was deducted against the OLD item list — if the items
        // actually changed, undo that and deduct fresh against the new list.
        if ($itemsActuallyChanged) {
            reverseStockForBill($db, $billId, $user['id']);
            deductStockForBill($db, $billId, $user['id']);
        }
    }

    $newStatus = $isNowCancelled ? 'cancelled' : $bill['status'];

    $update = $db->prepare("UPDATE bills SET
        subtotal = ?, discount = ?, grand_total = ?,
        payment_mode = ?, received_cash = ?, change_given = ?,
        status = ?,
        cancel_reason = ?, cancelled_by = ?,
        updated_at = NOW()
        WHERE id = ?");
    $update->execute([
        $subtotal, $finalDiscount, $grandTotal,
        $finalPaymentMode, $finalReceivedCash, $changeGiven,
        $newStatus,
        $isNowCancelled ? $reason : $bill['cancel_reason'],
        $isNowCancelled ? $user['id'] : $bill['cancelled_by'],
        $billId
    ]);

    // Audit log entry
    $log = $db->prepare("INSERT INTO bill_edit_log (bill_id, bill_no, edited_by, old_total, new_total, changes, reason) VALUES (?,?,?,?,?,?,?)");
    $log->execute([
        $billId, $bill['bill_no'], $user['id'],
        $bill['grand_total'], $grandTotal,
        $changesText, $reason
    ]);

    $db->commit();

    // Return the fresh bill + items so the frontend can reprint immediately
    $freshBill = $db->prepare("SELECT * FROM bills WHERE id = ?");
    $freshBill->execute([$billId]);
    $updatedBill = $freshBill->fetch();

    $freshItems = $db->prepare("SELECT product_id, item_name, qty, price, total FROM bill_items WHERE bill_id = ?");
    $freshItems->execute([$billId]);
    $updatedItems = $freshItems->fetchAll();

    echo json_encode([
        'success' => true,
        'cancelled' => $isNowCancelled,
        'bill' => $updatedBill,
        'items' => $updatedItems
    ]);

} catch (Exception $e) {
    if ($db->inTransaction()) $db->rollBack();
    echo json_encode(['success' => false, 'error' => 'Update failed: ' . $e->getMessage()]);
}
