<?php
require_once '../includes/config.php';
requireLogin('admin');
$db = getDB();

$period = $_GET['period'] ?? 'daily';
$from = $_GET['from'] ?? date('Y-m-d');
$to = $_GET['to'] ?? date('Y-m-d');

// Date range
if ($period === 'daily') { $from = $to = date('Y-m-d'); }
elseif ($period === 'weekly') { $from = date('Y-m-d', strtotime('monday this week')); $to = date('Y-m-d'); }
elseif ($period === 'monthly') { $from = date('Y-m-01'); $to = date('Y-m-d'); }

// Sales Query
$bills = $db->prepare("SELECT b.*, u.full_name as cashier FROM bills b LEFT JOIN users u ON b.created_by=u.id WHERE DATE(b.created_at) BETWEEN ? AND ? AND b.status='completed' ORDER BY b.created_at DESC");
$bills->execute([$from, $to]);
$bills = $bills->fetchAll();

// Bill items for each
$billData = [];
foreach ($bills as $bill) {
    $items = $db->prepare("SELECT * FROM bill_items WHERE bill_id=?");
    $items->execute([$bill['id']]);
    $bill['items'] = $items->fetchAll();
    $billData[] = $bill;
}

// Top 5 items
$top5 = $db->prepare("SELECT bi.item_name, SUM(bi.qty) as total_qty, SUM(bi.total) as total_amt FROM bill_items bi JOIN bills b ON bi.bill_id=b.id WHERE DATE(b.created_at) BETWEEN ? AND ? AND b.status='completed' GROUP BY bi.item_name ORDER BY total_amt DESC LIMIT 5");
$top5->execute([$from, $to]);
$top5 = $top5->fetchAll();

// Payment mode summary
$payMode = $db->prepare("SELECT payment_mode, COUNT(*) as count, SUM(grand_total) as total FROM bills WHERE DATE(created_at) BETWEEN ? AND ? AND status='completed' GROUP BY payment_mode");
$payMode->execute([$from, $to]);
$payMode = $payMode->fetchAll();

$grandTotal = array_sum(array_column($billData, 'grand_total'));
$totalDiscount = array_sum(array_column($billData, 'discount'));

if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $paymentTotals = [];
    $paymentCounts = [];
    $itemSales = [];
    $itemAmounts = [];
    $categoryTotals = [];
    $cashTotal = 0;
    $cardTotal = 0;
    $upiTotal = 0;
    $otherPaymentTotal = 0;
    $subtotalTotal = array_sum(array_column($billData, 'subtotal'));

    foreach ($billData as $b) {
        $mode = strtoupper(trim((string)($b['payment_mode'] ?? 'UNKNOWN')));
        $paymentTotals[$mode] = ($paymentTotals[$mode] ?? 0) + (float)$b['grand_total'];
        $paymentCounts[$mode] = ($paymentCounts[$mode] ?? 0) + 1;

        if ($mode === 'CASH') {
            $cashTotal += (float)$b['grand_total'];
        } elseif ($mode === 'CARD') {
            $cardTotal += (float)$b['grand_total'];
        } elseif ($mode === 'UPI') {
            $upiTotal += (float)$b['grand_total'];
        } else {
            $otherPaymentTotal += (float)$b['grand_total'];
        }

        foreach ($b['items'] as $bi) {
            $itemName = trim((string)($bi['item_name'] ?? 'Unknown Item'));
            $itemSales[$itemName] = ($itemSales[$itemName] ?? 0) + (float)$bi['qty'];
            $itemAmounts[$itemName] = ($itemAmounts[$itemName] ?? 0) + (float)$bi['total'];
        }
    }

    arsort($itemSales);
    arsort($paymentTotals);

    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="sales_report_'.$from.'_to_'.$to.'.xls"');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo "<table border='1'>";
    echo "<tr><th colspan='2'>Sales Summary</th></tr>";
    echo "<tr><td>From Date</td><td>" . htmlspecialchars($from) . "</td></tr>";
    echo "<tr><td>To Date</td><td>" . htmlspecialchars($to) . "</td></tr>";
    echo "<tr><td>Total Orders</td><td>" . count($billData) . "</td></tr>";
    echo "<tr><td>Subtotal Total</td><td>" . number_format($subtotalTotal, 2, '.', '') . "</td></tr>";
    echo "<tr><td>Total Discount</td><td>" . number_format($totalDiscount, 2, '.', '') . "</td></tr>";
    echo "<tr><td>Grand Total Sales</td><td>" . number_format($grandTotal, 2, '.', '') . "</td></tr>";
    echo "<tr><td>Cash Total</td><td>" . number_format($cashTotal, 2, '.', '') . "</td></tr>";
    echo "<tr><td>Card Total</td><td>" . number_format($cardTotal, 2, '.', '') . "</td></tr>";
    echo "<tr><td>UPI Total</td><td>" . number_format($upiTotal, 2, '.', '') . "</td></tr>";
    echo "<tr><td>Other Payment Total</td><td>" . number_format($otherPaymentTotal, 2, '.', '') . "</td></tr>";
    echo "</table><br>";

    echo "<table border='1'>";
    echo "<tr><th colspan='3'>Payment Mode Summary</th></tr>";
    echo "<tr><th>Payment Mode</th><th>Bill Count</th><th>Total Amount</th></tr>";
    foreach ($paymentTotals as $mode => $total) {
        echo "<tr><td>" . htmlspecialchars($mode) . "</td><td>" . (int)$paymentCounts[$mode] . "</td><td>" . number_format($total, 2, '.', '') . "</td></tr>";
    }
    echo "</table><br>";

    echo "<table border='1'>";
    echo "<tr><th colspan='3'>Item-wise Sales Summary</th></tr>";
    echo "<tr><th>Item Name</th><th>Qty Sold</th><th>Total Amount</th></tr>";
    foreach ($itemSales as $itemName => $qty) {
        echo "<tr><td>" . htmlspecialchars($itemName) . "</td><td>" . number_format($qty, 2, '.', '') . "</td><td>" . number_format($itemAmounts[$itemName] ?? 0, 2, '.', '') . "</td></tr>";
    }
    echo "</table><br>";

    echo "<table border='1'>";
    echo "<tr><th colspan='9'>Detailed Bill Items</th></tr>";
    echo "<tr><th>Bill No</th><th>Item Name</th><th>Qty</th><th>Price</th><th>Total</th><th>Discount</th><th>Grand Total</th><th>Payment Mode</th><th>Date</th></tr>";

    foreach ($billData as $b) {
        foreach ($b['items'] as $bi) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($b['bill_no']) . "</td>";
            echo "<td>" . htmlspecialchars($bi['item_name']) . "</td>";
            echo "<td>" . number_format((float)$bi['qty'], 2, '.', '') . "</td>";
            echo "<td>" . number_format((float)$bi['price'], 2, '.', '') . "</td>";
            echo "<td>" . number_format((float)$bi['total'], 2, '.', '') . "</td>";
            echo "<td>" . number_format((float)$b['discount'], 2, '.', '') . "</td>";
            echo "<td>" . number_format((float)$b['grand_total'], 2, '.', '') . "</td>";
            echo "<td>" . htmlspecialchars($b['payment_mode']) . "</td>";
            echo "<td>" . date('d/m/Y H:i', strtotime($b['created_at'])) . "</td>";
            echo "</tr>";
        }
    }

    echo "</table>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sales Report - Admin</title>
<style>
:root {
    --bg: #f4ede4;
    --sidebar: #f1f5f9;
    --card: #fffaf4;
    --accent: #8a4b1f;
    --accent2: #946615;
    --accent3: #6b4527;
    --accent4: #356b40;
    --text: #2c221d;
    --muted: #5c4a3a;
    --border: #c2a98a;
    --red: #b3392a;
    --gold: #a9762f;
}
*{box-sizing:border-box;margin:0;padding:0;}
body{
    background:var(--bg);
    color:var(--text);
    font-family:'Segoe UI',Arial,sans-serif;
    display:flex;
    min-height:100vh;
    font-size:18px;
}
.sidebar{
    width:260px;
    height:100vh;
    background:var(--sidebar);
    border-right:1px solid var(--border);
    display:flex;
    flex-direction:column;
    position:fixed;
    left:0;
    top:0;
    z-index:100;
    overflow:hidden;
}
.sidebar-logo{padding:24px 20px;border-bottom:1px solid var(--border);text-align:center;}
.sidebar-logo .icon{font-size:40px;}
.sidebar-logo .name{
    font-size:28px;
    font-weight:800;
    color:var(--gold);
    margin-top:4px;
}

.sidebar-logo .role{
    font-size:14px;
    color:var(--red);
    letter-spacing:2px;
    text-transform:uppercase;
    background:rgba(138,75,31,.12);
    padding:3px 10px;
    border-radius:12px;
    display:inline-block;
    margin-top:4px;
}
.nav-section{padding:16px 12px 8px;font-size:10px;color:var(--muted);letter-spacing:2px;text-transform:uppercase;font-weight:700;}
.sidebar-menu{
    flex:1;
    overflow-y:auto;
    overflow-x:hidden;
    padding-bottom:10px;
}

.sidebar-menu::-webkit-scrollbar{
    width:6px;
}

.sidebar-menu::-webkit-scrollbar-thumb{
    background:var(--border);
    border-radius:10px;
}

.sidebar-menu::-webkit-scrollbar-track{
    background:transparent;
}
.nav-item{
    display:flex;
    align-items:center;
    gap:12px;
    padding:12px 20px;
    color:#3a2e26;
    text-decoration:none;
    border-radius:10px;
    margin:2px 8px;
    font-size:18px;
    font-weight:700;
    transition:.2s;
    cursor:pointer;
}
.nav-item:hover{
    background:var(--accent);
    color:#fffaf4;
}

.nav-item.active{
    background:#5a4030;
    border-left:3px solid var(--gold);
    padding-left:17px;
    color:#ffe9c7;
}
.nav-item .icon{font-size:18px;min-width:22px;}
.logout-btn{
    margin:auto 12px 20px;
    display:flex;
    align-items:center;
    gap:10px;
    padding:12px 16px;
    background:rgba(248,81,73,.1);
    color:var(--red);
    border:1px solid rgba(248,81,73,.25);
    border-radius:10px;
    cursor:pointer;
    font-size:18px;
    font-weight:600;
    text-decoration:none;
    transition:.2s;
}

.logout-btn:hover{
    background:#F85149;
    color:#fff;
}
.main{margin-left:260px;flex:1;}
.topbar{padding:16px 28px;background:var(--sidebar);border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;}
.topbar h1{
    font-size:26px;
    font-weight:800;
}
.content{padding:24px;}
.filter-card{background:var(--card);border:1px solid var(--border);border-radius:14px;padding:20px;margin-bottom:20px;}
.filter-row{display:flex;gap:12px;align-items:end;flex-wrap:wrap;}
.filter-group{display:flex;flex-direction:column;gap:6px;}
.filter-group label{font-size:15px;color:var(--muted);text-transform:uppercase;letter-spacing:1px;font-weight:600;}
.filter-group select,.filter-group input{padding:10px 14px;background:rgba(255,255,255,.06);border:1.5px solid var(--border);border-radius:10px;color:var(--text);font-size:17px;outline:none;padding:14px 16px;}
.filter-group select:focus,.filter-group input:focus{border-color:var(--accent);}
.btn{padding:10px 20px;border-radius:10px;border:none;cursor:pointer;font-size:17px;font-weight:700;transition:all .2s;padding:12px 22px;}
.btn-primary{background:linear-gradient(135deg,var(--accent),var(--accent2));color:#fff;}
.btn-excel{background:rgba(86,211,100,.15);color:var(--accent4);border:1px solid rgba(86,211,100,.3);}
.btn-pdf{background:rgba(248,81,73,.12);color:var(--red);border:1px solid rgba(248,81,73,.25);}
.btn-thermal{background:rgba(255,215,0,.12);color:var(--gold);border:1px solid rgba(255,215,0,.25);}
.summary-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:14px;margin-bottom:20px;}
.sum-card{background:var(--card);border:1px solid var(--border);border-radius:14px;padding:18px;text-align:center;}
.sum-label{font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:1px;margin-bottom:6px;}
.sum-val{font-size:24px;font-weight:900;}
.card{background:var(--card);border:1px solid var(--border);border-radius:16px;padding:20px;margin-bottom:20px;}
.card-title{
font-size:24px;
font-weight:800;
color:var(--text);
}
table{width:100%;border-collapse:collapse;}
th{font-size:14px;color:var(--muted);text-transform:uppercase;letter-spacing:1px;padding:9px 10px;border-bottom:1px solid var(--border);text-align:left;font-weight:600;}
td{padding:11px 10px;border-bottom:1px solid rgba(48,54,61,.5);font-size:17px;}
tr:last-child td{border-bottom:none;}tr:hover td{background:rgba(255,255,255,.02);}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
@media(max-width:1000px){.row2{grid-template-columns:1fr;}}
</style>
</head>
<body>
<div class="sidebar">
  <div class="sidebar-logo"><div class="icon">🏪</div><div class="name">SHOP</div><div class="role">👑 Admin</div></div>
  <div class="sidebar-menu">
  <?php include '../includes/admin_menu.php'; ?>
  </div>
  <a class="logout-btn" href="../logout.php">🚪 Logout</a>
</div>
<div class="main">
  <div class="topbar"><h1>📈 Sales Report</h1><span style="color:var(--muted);font-size:13px"><?= date('d M Y',strtotime($from)) ?> – <?= date('d M Y',strtotime($to)) ?></span></div>
  <div class="content">
    <!-- Filter -->
    <div class="filter-card">
      <form method="GET" class="filter-row">
        <div class="filter-group">
          <label>Period</label>
          <select name="period" onchange="this.form.submit()">
            <option value="daily" <?= $period==='daily'?'selected':'' ?>>Today</option>
            <option value="weekly" <?= $period==='weekly'?'selected':'' ?>>This Week</option>
            <option value="monthly" <?= $period==='monthly'?'selected':'' ?>>This Month</option>
            <option value="custom" <?= $period==='custom'?'selected':'' ?>>Custom Range</option>
          </select>
        </div>
        <?php if($period==='custom'||$period==='monthly'): ?>
        <div class="filter-group"><label>From Date</label><input type="date" name="from" value="<?= $from ?>"></div>
        <div class="filter-group"><label>To Date</label><input type="date" name="to" value="<?= $to ?>"></div>
        <button type="submit" class="btn btn-primary" style="align-self:end">🔍 Filter</button>
        <?php endif; ?>
        <div style="flex:1"></div>
        <a href="?period=<?= $period ?>&from=<?= $from ?>&to=<?= $to ?>&export=excel" class="btn btn-excel">📊 Download Excel</a>
        <a href="export_pdf.php?type=sales&from=<?= $from ?>&to=<?= $to ?>" class="btn btn-pdf" target="_blank">📄 Download PDF</a>
        <a href="thermal_report.php?date=<?= $from ?>" class="btn btn-thermal">🖨️ Thermal</a>
      </form>
    </div>
    <!-- Summary -->
    <div class="summary-grid">
      <div class="sum-card"><div class="sum-label">Total Sales</div><div class="sum-val" style="color:var(--accent4)">₹<?= number_format($grandTotal,2) ?></div></div>
      <div class="sum-card"><div class="sum-label">Total Orders</div><div class="sum-val" style="color:var(--accent3)"><?= count($billData) ?></div></div>
      <div class="sum-card"><div class="sum-label">Total Discount</div><div class="sum-val" style="color:var(--red)">₹<?= number_format($totalDiscount,2) ?></div></div>
      <div class="sum-card"><div class="sum-label">Avg Order Value</div><div class="sum-val" style="color:var(--accent2)">₹<?= count($billData)?number_format($grandTotal/count($billData),2):'0.00' ?></div></div>
    </div>
    <!-- Main table -->
    <div class="card">
      <div class="card-title">🧾 Bill-wise Sales</div>
      <div style="overflow-x:auto">
      <table>
        <thead><tr><th>Bill No</th><th>Items</th><th>Subtotal</th><th>Discount</th><th>Grand Total</th><th>Payment</th><th>Cashier</th><th>Time</th></tr></thead>
        <tbody>
          <?php foreach($billData as $b): ?>
          <tr>
            <td style="font-weight:700;color:var(--accent3)"><?= clean($b['bill_no']) ?></td>
            <td style="font-size:12px;max-width:200px">
              <?php foreach($b['items'] as $bi): ?>
              <div><?= clean($bi['item_name']) ?> ×<?= $bi['qty'] ?> = ₹<?= number_format($bi['total'],2) ?></div>
              <?php endforeach; ?>
            </td>
            <td>₹<?= number_format($b['subtotal'],2) ?></td>
            <td style="color:var(--red)"><?= $b['discount']>0?'-₹'.number_format($b['discount'],2):'-' ?></td>
            <td style="font-weight:800;color:var(--accent4)">₹<?= number_format($b['grand_total'],2) ?></td>
            <td><span style="padding:3px 9px;border-radius:10px;font-size:12px;font-weight:700;background:<?= $b['payment_mode']==='CASH'?'rgba(255,215,0,.15)':'rgba(139,92,246,.15)' ?>;color:<?= $b['payment_mode']==='CASH'?'var(--gold)':'#a78bfa' ?>"><?= $b['payment_mode'] ?></span></td>
            <td style="color:var(--muted)"><?= clean($b['cashier'] ?? '-') ?></td>
            <td style="color:var(--muted)"><?= date('h:i A',strtotime($b['created_at'])) ?></td>
          </tr>
          <?php endforeach; ?>
          <?php if(empty($billData)): ?><tr><td colspan="8" style="text-align:center;color:var(--muted);padding:32px">No sales data for this period</td></tr><?php endif; ?>
        </tbody>
        <tfoot>
          <tr style="font-weight:800;background:rgba(255,255,255,.03)">
            <td colspan="4" style="color:var(--muted)">TOTAL</td>
            <td>₹<?= number_format(array_sum(array_column($billData,'subtotal')),2) ?></td>
            <td style="color:var(--red)">-₹<?= number_format($totalDiscount,2) ?></td>
            <td style="color:var(--accent4)">₹<?= number_format($grandTotal,2) ?></td>
            <td colspan="3"></td>
          </tr>
        </tfoot>
      </table>
      </div>
    </div>
    <!-- Bottom analytics -->
    <div class="row2">
      <div class="card">
        <div class="card-title">🏆 Top 5 Items</div>
        <table>
          <thead><tr><th>#</th><th>Item</th><th>Qty Sold</th><th>Amount</th></tr></thead>
          <tbody>
            <?php foreach($top5 as $i=>$item): ?>
            <tr><td style="color:var(--gold);font-weight:800"><?= $i+1 ?></td><td><?= clean($item['item_name']) ?></td><td><?= $item['total_qty'] ?></td><td style="color:var(--accent4);font-weight:700">₹<?= number_format($item['total_amt'],2) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="card">
        <div class="card-title">💳 Payment Mode Summary</div>
        <table>
          <thead><tr><th>Mode</th><th>Count</th><th>Total</th></tr></thead>
          <tbody>
            <?php foreach($payMode as $pm): ?>
            <tr><td style="font-weight:700"><?= $pm['payment_mode'] ?></td><td><?= $pm['count'] ?></td><td style="color:var(--accent4);font-weight:700">₹<?= number_format($pm['total'],2) ?></td></tr>
            <?php endforeach; ?>
            <tr style="font-weight:800;border-top:1px solid var(--border)"><td>GRAND TOTAL</td><td><?= count($billData) ?></td><td style="color:var(--accent4)">₹<?= number_format($grandTotal,2) ?></td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
</body>
</html>
