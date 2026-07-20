<?php
// admin/export_pdf.php - Pure PHP PDF generation using HTML print
require_once '../includes/config.php';
requireLogin('admin');
$db = getDB();

$from = $_GET['from'] ?? date('Y-m-d');
$to   = $_GET['to']   ?? date('Y-m-d');
$type = $_GET['type'] ?? 'sales'; // sales or purchase

$cafeName    = getSetting('cafe_name');
$cafeAddress = getSetting('cafe_address');
$cafeMobile  = getSetting('cafe_mobile');

if ($type === 'sales') {
    $bills = $db->prepare("SELECT b.*, u.full_name as cashier FROM bills b LEFT JOIN users u ON b.created_by=u.id WHERE DATE(b.created_at) BETWEEN ? AND ? AND b.status='completed' ORDER BY b.created_at DESC");
    $bills->execute([$from, $to]);
    $bills = $bills->fetchAll();

    foreach($bills as &$b){
        $items = $db->prepare("SELECT * FROM bill_items WHERE bill_id=?");
        $items->execute([$b['id']]);
        $b['items']=$items->fetchAll();
    }

    $top5 = $db->prepare("SELECT bi.item_name, SUM(bi.qty) as total_qty, SUM(bi.total) as total_amt FROM bill_items bi JOIN bills b ON bi.bill_id=b.id WHERE DATE(b.created_at) BETWEEN ? AND ? AND b.status='completed' GROUP BY bi.item_name ORDER BY total_amt DESC LIMIT 5");
    $top5->execute([$from,$to]);
    $top5=$top5->fetchAll();

    $payMode = $db->prepare("SELECT payment_mode, COUNT(*) as count, SUM(grand_total) as total FROM bills WHERE DATE(created_at) BETWEEN ? AND ? AND status='completed' GROUP BY payment_mode");
    $payMode->execute([$from,$to]);
    $payMode=$payMode->fetchAll();

    $grandTotal = array_sum(array_column($bills,'grand_total'));
    $totalDiscount = array_sum(array_column($bills,'discount'));
} else {
    $purchases = $db->prepare("SELECT * FROM purchases WHERE purchase_date BETWEEN ? AND ? ORDER BY purchase_date DESC");
    $purchases->execute([$from,$to]);
    $purchases=$purchases->fetchAll();
    $totalQty=array_sum(array_column($purchases,'qty'));
    $totalAmt=array_sum(array_column($purchases,'total'));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= $type==='sales'?'Sales':'Purchase' ?> Report PDF</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: Arial, sans-serif; font-size: 12px; color: #111; background: #fff; padding: 24px; }
  .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #333; padding-bottom: 14px; }
  .header h1 { font-size: 22px; font-weight: 900; }
  .header h2 { font-size: 14px; font-weight: 700; color: #555; margin-top: 4px; }
  .header p { font-size: 11px; color: #777; margin-top: 2px; }
  .report-title { font-size: 16px; font-weight: 800; text-align: center; margin: 14px 0; background: #f0f0f0; padding: 8px; border-radius: 4px; }
  .date-range { text-align: center; font-size: 12px; color: #555; margin-bottom: 16px; }
  .summary { display: flex; gap: 12px; margin-bottom: 18px; }
  .sum-box { flex: 1; border: 1px solid #ddd; border-radius: 6px; padding: 10px; text-align: center; }
  .sum-label { font-size: 10px; color: #777; text-transform: uppercase; letter-spacing: 1px; }
  .sum-val { font-size: 18px; font-weight: 900; margin-top: 4px; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
  th { background: #222; color: #fff; padding: 8px 7px; font-size: 10px; text-align: left; letter-spacing: .5px; }
  td { padding: 7px 7px; border-bottom: 1px solid #eee; font-size: 11px; vertical-align: top; }
  tr:nth-child(even) td { background: #fafafa; }
  tfoot td { font-weight: 800; background: #f0f0f0 !important; font-size: 12px; }
  .section-title { font-size: 13px; font-weight: 800; margin: 16px 0 8px; border-left: 4px solid #333; padding-left: 8px; }
  .bottom-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin-top: 10px; }
  .footer { text-align: center; font-size: 10px; color: #aaa; margin-top: 24px; border-top: 1px solid #eee; padding-top: 10px; }
  @media print { .no-print { display: none; } body { padding: 10px; } }
</style>
</head>
<body>
<div class="no-print" style="margin-bottom:16px">
  <button onclick="window.print()" style="padding:10px 22px;background:#222;color:#fff;border:none;border-radius:8px;font-size:14px;font-weight:700;cursor:pointer;margin-right:10px">🖨️ Print / Save PDF</button>
  <button onclick="window.close()" style="padding:10px 22px;background:#eee;border:none;border-radius:8px;font-size:14px;cursor:pointer">✕ Close</button>
</div>
<div class="header">
  <h1>🏪 <?= clean($cafeName) ?></h1>
  <h2><?= clean($cafeAddress) ?></h2>
  <p><?= clean($cafeMobile) ?></p>
</div>
<div class="report-title"><?= $type==='sales'?'SALES REPORT':'PURCHASE REPORT' ?></div>
<div class="date-range">Period: <?= date('d M Y',strtotime($from)) ?> — <?= date('d M Y',strtotime($to)) ?> &nbsp;|&nbsp; Generated: <?= date('d M Y H:i') ?></div>

<?php if($type==='sales'): ?>
<div class="summary">
  <div class="sum-box"><div class="sum-label">Total Orders</div><div class="sum-val"><?= count($bills) ?></div></div>
  <div class="sum-box"><div class="sum-label">Gross Sales</div><div class="sum-val">₹<?= number_format(array_sum(array_column($bills,'subtotal')),2) ?></div></div>
  <div class="sum-box"><div class="sum-label">Total Discount</div><div class="sum-val">₹<?= number_format($totalDiscount,2) ?></div></div>
  <div class="sum-box" style="background:#f0fff0"><div class="sum-label">Net Total</div><div class="sum-val" style="color:#1a7a1a">₹<?= number_format($grandTotal,2) ?></div></div>
</div>
<div class="section-title">Bill-wise Sales</div>
<table>
  <thead><tr><th>Bill No</th><th>Items</th><th>Subtotal</th><th>Discount</th><th>Grand Total</th><th>Payment</th><th>Time</th></tr></thead>
  <tbody>
    <?php foreach($bills as $b): ?>
    <tr>
      <td style="font-weight:700"><?= clean($b['bill_no']) ?></td>
      <td><?php foreach($b['items'] as $i): ?><?= clean($i['item_name']) ?> ×<?= $i['qty'] ?><br><?php endforeach; ?></td>
      <td>₹<?= number_format($b['subtotal'],2) ?></td>
      <td><?= $b['discount']>0?'-₹'.number_format($b['discount'],2):'-' ?></td>
      <td style="font-weight:700">₹<?= number_format($b['grand_total'],2) ?></td>
      <td><?= $b['payment_mode'] ?></td>
      <td><?= date('h:i A',strtotime($b['created_at'])) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if(empty($bills)): ?><tr><td colspan="9" style="text-align:center;padding:18px;color:#999">No data</td></tr><?php endif; ?>
  </tbody>
  <tfoot><tr>
    <td colspan="4">TOTAL</td>
    <td>₹<?= number_format(array_sum(array_column($bills,'subtotal')),2) ?></td>
    <td>-₹<?= number_format($totalDiscount,2) ?></td>
    <td>₹<?= number_format($grandTotal,2) ?></td>
    <td colspan="2"><?= count($bills) ?> bills</td>
  </tr></tfoot>
</table>
<div class="bottom-grid">
  <div>
    <div class="section-title">🏆 Top 5 Items</div>
    <table>
      <thead><tr><th>#</th><th>Item</th><th>Qty Sold</th><th>Amount</th></tr></thead>
      <tbody>
        <?php foreach($top5 as $i=>$item): ?>
        <tr><td><?= $i+1 ?></td><td><?= clean($item['item_name']) ?></td><td><?= $item['total_qty'] ?></td><td>₹<?= number_format($item['total_amt'],2) ?></td></tr>
        <?php endforeach; ?>
        <?php if(empty($top5)): ?><tr><td colspan="4" style="text-align:center">No data</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <div>
    <div class="section-title">💳 Payment Mode Summary</div>
    <table>
      <thead><tr><th>Mode</th><th>Count</th><th>Total</th></tr></thead>
      <tbody>
        <?php foreach($payMode as $pm): ?>
        <tr><td style="font-weight:700"><?= $pm['payment_mode'] ?></td><td><?= $pm['count'] ?></td><td>₹<?= number_format($pm['total'],2) ?></td></tr>
        <?php endforeach; ?>
        <tr style="font-weight:800;background:#f0f0f0"><td>GRAND TOTAL</td><td><?= count($bills) ?></td><td>₹<?= number_format($grandTotal,2) ?></td></tr>
      </tbody>
    </table>
  </div>
</div>

<?php else: ?>
<div class="summary">
  <div class="sum-box"><div class="sum-label">Total Entries</div><div class="sum-val"><?= count($purchases) ?></div></div>
  <div class="sum-box"><div class="sum-label">Total Qty</div><div class="sum-val"><?= number_format($totalQty,3) ?></div></div>
  <div class="sum-box" style="background:#fff0f0"><div class="sum-label">Total Amount</div><div class="sum-val" style="color:#aa1111">₹<?= number_format($totalAmt,2) ?></div></div>
</div>
<table>
  <thead><tr><th>Purchase ID</th><th>Item Name</th><th>Qty</th><th>Unit</th><th>Price/Unit</th><th>Total</th><th>Date</th><th>From</th></tr></thead>
  <tbody>
    <?php foreach($purchases as $p): ?>
    <tr>
      <td style="font-weight:700"><?= clean($p['purchase_id']) ?></td>
      <td><?= clean($p['item_name']) ?></td>
      <td><?= $p['qty'] ?></td>
      <td><?= clean($p['unit']) ?></td>
      <td>₹<?= number_format($p['price'],2) ?></td>
      <td style="font-weight:700">₹<?= number_format($p['total'],2) ?></td>
      <td><?= date('d/m/Y',strtotime($p['purchase_date'])) ?></td>
      <td><?= clean($p['purchase_from']) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if(empty($purchases)): ?><tr><td colspan="8" style="text-align:center;padding:18px;color:#999">No data</td></tr><?php endif; ?>
  </tbody>
  <tfoot><tr>
    <td colspan="2">TOTALS</td>
    <td><?= number_format($totalQty,3) ?></td>
    <td colspan="2"></td>
    <td>₹<?= number_format($totalAmt,2) ?></td>
    <td colspan="2"><?= count($purchases) ?> entries</td>
  </tr></tfoot>
</table>
<?php endif; ?>

<div class="footer">Generated by Cafe Billing System v<?= APP_VERSION ?> &nbsp;|&nbsp; <?= date('d/m/Y H:i:s') ?></div>
<script>window.onload=function(){ setTimeout(()=>window.print(), 800); }</script>
</body>
</html>
