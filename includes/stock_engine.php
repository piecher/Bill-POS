<?php
// includes/stock_engine.php
//
// Single place that knows how stock moves. Nothing else should touch
// products.stock_qty or stock_ledger directly — call these functions
// instead, so the ledger and the balance never drift apart.
//
// Simple purchase-based model: a purchase adds stock to a product, a
// sale deducts stock from that same product directly (qty sold, no
// recipe/BOM multiplication in between).

/**
 * Deduct product stock for everything sold on a bill. Safe to call
 * multiple times — it only ever runs once per bill (guarded by
 * bill_stock_deductions) until reverseStockForBill() is called to
 * "unlock" it again (used when a bill is edited/cancelled).
 *
 * Deliberately does NOT block or throw if stock goes negative — the
 * till must keep working even if a product was sold before its stock
 * was set up correctly.
 */
function deductStockForBill(PDO $db, int $billId, ?int $userId = null): void
{
    $already = $db->prepare("SELECT bill_id FROM bill_stock_deductions WHERE bill_id=?");
    $already->execute([$billId]);
    if ($already->fetch()) return; // already deducted, do nothing

    $itemsStmt = $db->prepare("SELECT product_id, qty FROM bill_items WHERE bill_id=? AND product_id IS NOT NULL");
    $itemsStmt->execute([$billId]);
    $soldItems = $itemsStmt->fetchAll();

    $updStock  = $db->prepare("UPDATE products SET stock_qty = stock_qty - ? WHERE id=?");
    $logLedger = $db->prepare("INSERT INTO stock_ledger (product_id, change_qty, reason, ref_type, ref_id, note, created_by) VALUES (?,?,'SALE','bill',?,?,?)");

    foreach ($soldItems as $sold) {
        $qty = (float)$sold['qty'];
        if ($qty <= 0) continue;
        $updStock->execute([$qty, $sold['product_id']]);
        $logLedger->execute([$sold['product_id'], -$qty, $billId, "Sale on bill #$billId", $userId]);
    }

    $db->prepare("INSERT INTO bill_stock_deductions (bill_id) VALUES (?)")->execute([$billId]);
}

/**
 * Undo whatever deductStockForBill() did for this bill (adds the exact
 * quantities back), then removes the guard so the bill can be deducted
 * again fresh — used right before re-applying stock after an edit, and
 * as the final step when a bill is cancelled outright.
 *
 * Safe to call on a bill that was never deducted — it just does nothing.
 */
function reverseStockForBill(PDO $db, int $billId, ?int $userId = null): void
{
    $guard = $db->prepare("SELECT bill_id FROM bill_stock_deductions WHERE bill_id=?");
    $guard->execute([$billId]);
    if (!$guard->fetch()) return; // nothing was ever deducted for this bill

    $ledgerStmt = $db->prepare("
        SELECT product_id, SUM(change_qty) AS total_change
        FROM stock_ledger
        WHERE ref_type='bill' AND ref_id=? AND reason='SALE'
        GROUP BY product_id
    ");
    $ledgerStmt->execute([$billId]);
    $toReverse = $ledgerStmt->fetchAll();

    $updStock  = $db->prepare("UPDATE products SET stock_qty = stock_qty + ? WHERE id=?");
    $logLedger = $db->prepare("INSERT INTO stock_ledger (product_id, change_qty, reason, ref_type, ref_id, note, created_by) VALUES (?,?,'SALE_REVERSAL','bill',?,?,?)");

    foreach ($toReverse as $row) {
        $restoreQty = abs((float)$row['total_change']); // stored negative, restore positive
        if ($restoreQty <= 0) continue;
        $updStock->execute([$restoreQty, $row['product_id']]);
        $logLedger->execute([$row['product_id'], $restoreQty, $billId, "Reversal for bill #$billId", $userId]);
    }

    $db->prepare("DELETE FROM bill_stock_deductions WHERE bill_id=?")->execute([$billId]);
}

/**
 * Apply a purchase to stock: increases stock_qty and recomputes
 * cost_per_unit as a weighted average of what was already in stock
 * and what was just bought (more accurate than "last purchase price"
 * once stock carries over multiple purchases).
 */
function applyPurchaseToStock(PDO $db, int $productId, float $purchaseQty, float $purchasePrice, int $purchaseId, ?int $userId = null): void
{
    if ($purchaseQty <= 0) return;

    $stmt = $db->prepare("SELECT stock_qty, cost_per_unit FROM products WHERE id=? FOR UPDATE");
    $stmt->execute([$productId]);
    $prod = $stmt->fetch();
    if (!$prod) return;

    $oldQty  = (float)$prod['stock_qty'];
    $oldCost = (float)$prod['cost_per_unit'];
    $unitPrice = $purchaseQty > 0 ? $purchasePrice / $purchaseQty : 0;

    $newQtyTotal = $oldQty + $purchaseQty;
    // Weighted average cost. If existing stock was already negative
    // (unrecorded usage caught up with unrecorded purchases), fall back
    // to the new purchase price alone rather than producing a nonsense average.
    if ($oldQty > 0 && $newQtyTotal > 0) {
        $newCost = (($oldQty * $oldCost) + ($purchaseQty * $unitPrice)) / $newQtyTotal;
    } else {
        $newCost = $unitPrice;
    }

    $db->prepare("UPDATE products SET stock_qty = stock_qty + ?, purchase_price=?, purchase_qty=?, cost_per_unit=? WHERE id=?")
       ->execute([$purchaseQty, $purchasePrice, $purchaseQty, round($newCost,4), $productId]);

    $db->prepare("INSERT INTO stock_ledger (product_id, change_qty, reason, ref_type, ref_id, note, created_by) VALUES (?,?,'PURCHASE','purchase',?,?,?)")
       ->execute([$productId, $purchaseQty, $purchaseId, "Purchase entry #$purchaseId", $userId]);
}

/**
 * Undo a purchase's effect on stock — used when a purchase entry is
 * deleted or edited. Subtracts the exact quantity that purchase had
 * added, and logs the reversal.
 *
 * Note: this only reverses the quantity, not cost_per_unit — since
 * cost_per_unit is a running weighted average, un-averaging a single
 * past purchase out of it isn't exact. The qty (and therefore the
 * live stock balance) is always kept exactly right; cost_per_unit
 * will simply reflect a fresh average from whatever purchases remain
 * going forward, which is normal and expected after an edit/delete.
 */
function reversePurchaseStock(PDO $db, int $purchaseId, ?int $userId = null): void
{
    $stmt = $db->prepare("SELECT product_id, qty FROM purchases WHERE id=?");
    $stmt->execute([$purchaseId]);
    $purchase = $stmt->fetch();
    if (!$purchase || !$purchase['product_id']) return; // never linked to stock, nothing to undo

    $qty = (float)$purchase['qty'];
    if ($qty <= 0) return;

    $db->prepare("UPDATE products SET stock_qty = stock_qty - ? WHERE id=?")
       ->execute([$qty, $purchase['product_id']]);

    $db->prepare("INSERT INTO stock_ledger (product_id, change_qty, reason, ref_type, ref_id, note, created_by) VALUES (?,?,'ADJUSTMENT','purchase_reversal',?,?,?)")
       ->execute([$purchase['product_id'], -$qty, $purchaseId, "Purchase entry #$purchaseId deleted/edited", $userId]);
}
