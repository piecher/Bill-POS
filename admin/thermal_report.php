<?php
require_once '../includes/config.php';
requireLogin('admin');
$db = getDB();

$cafeName    = getSetting('cafe_name');
$cafeAddress = getSetting('cafe_address');
$cafeMobile  = getSetting('cafe_mobile');

$range      = ($_GET['range'] ?? 'today') === 'custom' ? 'custom' : 'today';
$reportType = $_GET['report_type'] ?? 'sales';
$validTypes = ['sales','purchase','expense','pl','stock'];
if (!in_array($reportType, $validTypes)) $reportType = 'sales';

if ($range === 'custom') {
    $from = $_GET['from'] ?? date('Y-m-01');
    $to   = $_GET['to']   ?? date('Y-m-d');
} else {
    $from = $to = date('Y-m-d');
}

// ============================================================
// SALES
// ============================================================
$billsStmt = $db->prepare("SELECT b.* FROM bills b WHERE DATE(b.created_at) BETWEEN ? AND ? AND b.status='completed' ORDER BY b.created_at ASC");
$billsStmt->execute([$from,$to]);
$bills = $billsStmt->fetchAll();

$totalSales = 0; $totalDiscount = 0; $totalOrders = count($bills);
$itemSummary = [];
foreach ($bills as $b) {
    $totalSales += $b['grand_total'];
    $totalDiscount += $b['discount'];
    $items = $db->prepare("SELECT * FROM bill_items WHERE bill_id=?");
    $items->execute([$b['id']]);
    foreach ($items->fetchAll() as $bi) {
        if (!isset($itemSummary[$bi['item_name']])) $itemSummary[$bi['item_name']] = ['qty'=>0,'amt'=>0];
        $itemSummary[$bi['item_name']]['qty'] += $bi['qty'];
        $itemSummary[$bi['item_name']]['amt'] += $bi['total'];
    }
}
arsort($itemSummary);
$cashTotal = array_sum(array_map(fn($b)=>$b['payment_mode']==='CASH'?$b['grand_total']:0, $bills));
$upiTotal  = array_sum(array_map(fn($b)=>$b['payment_mode']==='UPI' ?$b['grand_total']:0, $bills));
$grossSales = array_sum(array_column($bills,'subtotal'));

// ============================================================
// PURCHASE
// ============================================================
$purchaseStmt = $db->prepare("SELECT * FROM purchases WHERE purchase_date BETWEEN ? AND ? ORDER BY purchase_date ASC, id ASC");
$purchaseStmt->execute([$from,$to]);
$purchases = $purchaseStmt->fetchAll();
$totalPurchaseAmt = array_sum(array_column($purchases,'total'));

// ============================================================
// EXPENSE
// ============================================================
$expenseStmt = $db->prepare("SELECT category_name, SUM(amount) AS amt, COUNT(*) AS cnt FROM expenses WHERE expense_date BETWEEN ? AND ? GROUP BY category_name ORDER BY amt DESC");
$expenseStmt->execute([$from,$to]);
$expenseRows = $expenseStmt->fetchAll();
$totalExpenseAmt = array_sum(array_column($expenseRows,'amt'));

// ============================================================
// PROFIT & LOSS
// ============================================================
$plSalesStmt = $db->prepare("SELECT COALESCE(SUM(grand_total),0) AS total FROM bills WHERE status='completed' AND DATE(created_at) BETWEEN ? AND ?");
$plSalesStmt->execute([$from,$to]);
$plSales = (float)$plSalesStmt->fetchColumn();

$plExpenseStmt = $db->prepare("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date BETWEEN ? AND ?");
$plExpenseStmt->execute([$from,$to]);
$plExpense = (float)$plExpenseStmt->fetchColumn();

$plSalaryStmt = $db->prepare("SELECT COALESCE(SUM(paid_amount),0) FROM salary_payments WHERE payment_date BETWEEN ? AND ?");
$plSalaryStmt->execute([$from,$to]);
$plSalary = (float)$plSalaryStmt->fetchColumn();

$plPurchaseStmt = $db->prepare("SELECT COALESCE(SUM(total),0) FROM purchases WHERE purchase_date BETWEEN ? AND ?");
$plPurchaseStmt->execute([$from,$to]);
$plPurchase = (float)$plPurchaseStmt->fetchColumn();

$plOutgoing = $plExpense + $plSalary + $plPurchase;
$plNet = $plSales - $plOutgoing;

// ============================================================
// STOCK
// ============================================================
$stockLedgerStmt = $db->prepare("
    SELECT product_id,
           SUM(CASE WHEN reason='PURCHASE' OR ref_type='purchase_reversal' THEN change_qty ELSE 0 END) AS purchased_qty,
           -SUM(CASE WHEN reason IN ('SALE','SALE_REVERSAL') THEN change_qty ELSE 0 END) AS used_qty
    FROM stock_ledger
    WHERE DATE(created_at) BETWEEN ? AND ?
    GROUP BY product_id
");
$stockLedgerStmt->execute([$from,$to]);
$stockLedgerMap = [];
foreach ($stockLedgerStmt->fetchAll() as $r) $stockLedgerMap[$r['product_id']] = $r;

$stockIngredients = $db->query("SELECT * FROM products WHERE is_active=1 ORDER BY product_name ASC")->fetchAll();
$stockReport = [];
foreach ($stockIngredients as $ing) {
    $led = $stockLedgerMap[$ing['id']] ?? ['purchased_qty'=>0,'used_qty'=>0];
    $stockReport[] = [
        'name' => $ing['product_name'], 'unit' => $ing['unit'],
        'purchased' => (float)$led['purchased_qty'], 'used' => (float)$led['used_qty'],
        'balance' => (float)$ing['stock_qty']
    ];
}

$reportLabels = [
    'sales'=>'SALES REPORT','purchase'=>'PURCHASE REPORT',
    'expense'=>'EXPENSE REPORT','pl'=>'PROFIT & LOSS REPORT','stock'=>'STOCK REPORT'
];
$rangeLabel = $range==='today' ? date('d M Y', strtotime($from)) : (date('d M Y',strtotime($from)).' – '.date('d M Y',strtotime($to)));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Thermal Daily Report</title>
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
.topbar{
    padding:16px 28px;
    background:#f8f1e8;
    border-bottom:1px solid var(--border);
    display:flex;
    align-items:center;
    justify-content:space-between;
}

.topbar h1{
    font-size:26px;
    font-weight:800;
}
.content{padding:24px;display:flex;gap:24px;align-items:flex-start;}
.preview-wrap{
    background:var(--card);
    border:1px solid var(--border);
    border-radius:16px;
    padding:22px;
    flex:1;
}
.preview-title{
    font-size:24px;
    font-weight:800;
    margin-bottom:18px;
    color:var(--text);
}
.filter-panel{width:280px;flex-shrink:0;}
.filter-card{
    background:var(--card);
    border:1px solid var(--border);
    border-radius:16px;
    padding:22px;
    margin-bottom:20px;

    box-shadow:0 8px 20px rgba(76,50,36,.08);
    transition:transform .2s, box-shadow .2s;

    position:relative;
    overflow:hidden;
}
.filter-card:hover{
    transform:translateY(-3px);
    box-shadow:0 12px 30px rgba(0,0,0,.15);
}

.filter-card::before{
    content:"";
    position:absolute;
    top:0;
    left:0;
    right:0;
    height:3px;
    background:var(--gold);
}
.filter-title{
    font-size:22px;
    font-weight:800;
    color:var(--text);
    margin-bottom:18px;
}
.fg{display:flex;flex-direction:column;gap:6px;margin-bottom:12px;}.fg label{font-size:12px;color:var(--muted);text-transform:uppercase;letter-spacing:1px;font-weight:600;}
.fg input,.fg select{width:100%;max-width:100%;box-sizing:border-box;padding:10px 14px;background:rgba(255,255,255,.06);border:1.5px solid var(--border);border-radius:10px;color:var(--text);font-size:14px;outline:none;}
.fg input:focus,.fg select:focus{border-color:var(--accent);}
.btn{
    width:100%;
    padding:14px;
    border-radius:10px;
    border:none;
    cursor:pointer;
    font-size:18px;
    font-weight:700;
    transition:.2s;
    margin-bottom:10px;
}

.btn-primary{
    background:linear-gradient(135deg,var(--accent),var(--accent2));
    color:#fff;
}

.btn-print{
    background:rgba(169,118,47,.15);
    color:var(--gold);
    border:1px solid rgba(169,118,47,.35);
}
/* Thermal Receipt */
.thermal{
    width:300px;
    margin:0 auto;
    background:#fff;
    color:#000;
    border-radius:8px;
    padding:15px;
    box-shadow:0 6px 18px rgba(0,0,0,.12);
    font-family:Consolas,"Courier New",monospace;
    font-size:13px;
}
.thermal-center{text-align:center;}.thermal-line{border-top:1px dashed #000;margin:6px 0;}
.thermal-row{display:flex;justify-content:space-between;padding:2px 0;}
.thermal h2{font-size:15px;margin-bottom:2px;}.thermal h3{font-size:13px;margin-bottom:2px;}
.thermal-table{
    width:100%;
    border-collapse:collapse;
}
.thermal-table td{
    padding:2px 2px;
    vertical-align:top;
    font-size:13px;
}
/* Label col */
.thermal-table td:first-child{ text-align:left; }
/* Colon col */
.thermal-table td:nth-child(2){ text-align:center; width:12px; padding:2px 3px; }
/* Value col */
.thermal-table td:last-child{ text-align:right; font-weight:bold; }
/* 3-col item table overrides */
.thermal-items td.item-name{ text-align:left; font-weight:normal; width:55%; }
.thermal-items td.item-qty{ text-align:center; width:18%; color:#555; }
.thermal-items td.item-amt{ text-align:right; font-weight:bold; width:27%; }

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
  <div class="topbar"><h1>🖨️ Thermal Report Print</h1>
  <div class="live-info">
    <div class="clock" id="clock"></div>
        <a href="printer_settings.php" style="padding:8px 16px;background:rgba(0,212,255,.1);color:var(--accent);border:1px solid rgba(0,212,255,.25);border-radius:9px;text-decoration:none;font-size:13px;font-weight:700">🖨️ Printer</a>
  </div>
  </div>
  <div class="content">
    <div class="filter-panel">
      <div class="filter-card">
        <div class="filter-title">📅 Report Settings</div>
        <form method="GET" id="filterForm">
          <div class="fg">
            <label>Range</label>
            <select name="range" id="rangeSelect" onchange="toggleCustomRange()">
              <option value="today" <?= $range==='today'?'selected':'' ?>>Today</option>
              <option value="custom" <?= $range==='custom'?'selected':'' ?>>Custom Range</option>
            </select>
          </div>
          <div id="customRangeRow" style="<?= $range==='custom'?'':'display:none' ?>">
            <div class="fg"><label>From</label><input type="date" name="from" value="<?= $from ?>"></div>
            <div class="fg"><label>To</label><input type="date" name="to" value="<?= $to ?>"></div>
          </div>
          <div class="fg">
            <label>Report</label>
            <select name="report_type">
              <option value="sales"    <?= $reportType==='sales'?'selected':'' ?>>Sales</option>
              <option value="purchase" <?= $reportType==='purchase'?'selected':'' ?>>Purchase</option>
              <option value="expense"  <?= $reportType==='expense'?'selected':'' ?>>Expense</option>
              <option value="pl"       <?= $reportType==='pl'?'selected':'' ?>>Profit &amp; Loss</option>
              <option value="stock"    <?= $reportType==='stock'?'selected':'' ?>>Stock</option>
            </select>
          </div>
          <button type="submit" class="btn btn-primary">🔍 Load Report</button>
        </form>
        <button class="btn btn-print" onclick="printThermal()">🖨️ Print Thermal</button>
      </div>
    </div>
    <div class="preview-wrap">
      <div class="preview-title">👁️ Thermal Preview — <?= clean($reportLabels[$reportType]) ?></div>
      <div class="thermal" id="thermalPreview">
        <div class="thermal-center">
          <h2><?= clean($cafeName) ?></h2>
          <div style="font-size:11px"><?= clean($cafeAddress) ?></div>
          <div style="font-size:11px"><?= clean($cafeMobile) ?></div>
        </div>
        <div class="thermal-line"></div>
        <div class="thermal-center"><b><?= clean($reportLabels[$reportType]) ?></b></div>
        <div class="thermal-center" style="font-size:11px"><?= clean($rangeLabel) ?></div>
        <div class="thermal-line"></div>

        <?php if ($reportType === 'sales'): ?>
          <table class="thermal-table">
            <tr><td>Total Orders</td><td>:</td><td><?= $totalOrders ?></td></tr>
            <tr><td>Gross Sales</td><td>:</td><td>₹<?= number_format($grossSales,2) ?></td></tr>
            <tr><td>Discount</td><td>:</td><td>-₹<?= number_format($totalDiscount,2) ?></td></tr>
            <tr style="font-weight:800;font-size:14px"><td>NET TOTAL</td><td>:</td><td>₹<?= number_format($totalSales,2) ?></td></tr>
          </table>
          <div class="thermal-line"></div>
          <div style="font-weight:700;margin-bottom:4px">ITEM SUMMARY</div>
          <table class="thermal-table thermal-items">
            <?php foreach($itemSummary as $name => $data): ?>
            <tr>
              <td class="item-name"><?= clean($name) ?></td>
              <td class="item-qty">x<?= $data['qty'] ?></td>
              <td class="item-amt">₹<?= number_format($data['amt'],2) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($itemSummary)): ?><tr><td colspan="3" style="text-align:center;color:#999">No sales</td></tr><?php endif; ?>
          </table>
          <div class="thermal-line"></div>
          <div style="font-weight:700;margin-bottom:4px">PAYMENT BREAKDOWN</div>
          <table class="thermal-table">
            <tr><td>Cash</td><td>:</td><td>₹<?= number_format($cashTotal,2) ?></td></tr>
            <tr><td>UPI</td><td>:</td><td>₹<?= number_format($upiTotal,2) ?></td></tr>
            <tr style="font-weight:800"><td>TOTAL</td><td>:</td><td>₹<?= number_format($cashTotal+$upiTotal,2) ?></td></tr>
          </table>

        <?php elseif ($reportType === 'purchase'): ?>
          <table class="thermal-table thermal-items">
            <?php foreach($purchases as $p): ?>
            <tr>
              <td class="item-name"><?= clean($p['item_name']) ?></td>
              <td class="item-qty"><?= rtrim(rtrim(number_format($p['qty'],3),'0'),'.') ?><?= clean($p['unit']) ?></td>
              <td class="item-amt">₹<?= number_format($p['total'],2) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($purchases)): ?><tr><td colspan="3" style="text-align:center;color:#999">No purchases</td></tr><?php endif; ?>
          </table>
          <div class="thermal-line"></div>
          <table class="thermal-table">
            <tr><td>Total Entries</td><td>:</td><td><?= count($purchases) ?></td></tr>
            <tr style="font-weight:800;font-size:14px"><td>TOTAL SPEND</td><td>:</td><td>₹<?= number_format($totalPurchaseAmt,2) ?></td></tr>
          </table>

        <?php elseif ($reportType === 'expense'): ?>
          <table class="thermal-table thermal-items">
            <?php foreach($expenseRows as $e): ?>
            <tr>
              <td class="item-name"><?= clean($e['category_name']) ?></td>
              <td class="item-qty">x<?= $e['cnt'] ?></td>
              <td class="item-amt">₹<?= number_format($e['amt'],2) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($expenseRows)): ?><tr><td colspan="3" style="text-align:center;color:#999">No expenses</td></tr><?php endif; ?>
          </table>
          <div class="thermal-line"></div>
          <table class="thermal-table">
            <tr style="font-weight:800;font-size:14px"><td>TOTAL EXPENSE</td><td>:</td><td>₹<?= number_format($totalExpenseAmt,2) ?></td></tr>
          </table>

        <?php elseif ($reportType === 'pl'): ?>
          <table class="thermal-table">
            <tr><td>Sales</td><td>:</td><td>₹<?= number_format($plSales,2) ?></td></tr>
            <tr><td>Expense</td><td>:</td><td>-₹<?= number_format($plExpense,2) ?></td></tr>
            <tr><td>Employee Salary</td><td>:</td><td>-₹<?= number_format($plSalary,2) ?></td></tr>
            <tr><td>Purchase</td><td>:</td><td>-₹<?= number_format($plPurchase,2) ?></td></tr>
          </table>
          <div class="thermal-line"></div>
          <table class="thermal-table">
            <tr style="font-weight:800;font-size:15px"><td><?= $plNet>=0?'NET PROFIT':'NET LOSS' ?></td><td>:</td><td>₹<?= number_format(abs($plNet),2) ?></td></tr>
          </table>

        <?php elseif ($reportType === 'stock'): ?>
          <table style="width:100%;border-collapse:collapse;font-size:14px">
            <thead>
              <tr>
                <th style="text-align:left;border-bottom:1px solid #000;padding:3px 2px">Item</th>
                <th style="text-align:right;border-bottom:1px solid #000;padding:3px 2px">Buy</th>
                <th style="text-align:right;border-bottom:1px solid #000;padding:3px 2px">Used</th>
                <th style="text-align:right;border-bottom:1px solid #000;padding:3px 2px">Bal</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($stockReport as $r): ?>
              <tr>
                <td style="text-align:left;padding:3px 2px;border-bottom:1px dashed #ccc">
                  <?= clean($r['name']) ?> <span style="color:#000">(<?= clean($r['unit']) ?>)</span>
                </td>
                <td style="text-align:right;padding:3px 2px;border-bottom:1px dashed #ccc"><?= rtrim(rtrim(number_format($r['purchased'],3),'0'),'.') ?></td>
                <td style="text-align:right;padding:3px 2px;border-bottom:1px dashed #ccc"><?= rtrim(rtrim(number_format($r['used'],3),'0'),'.') ?></td>
                <td style="text-align:right;padding:3px 2px;border-bottom:1px dashed #ccc;font-weight:700"><?= rtrim(rtrim(number_format($r['balance'],3),'0'),'.') ?></td>
              </tr>
              <?php endforeach; ?>
              <?php if(empty($stockReport)): ?><tr><td colspan="4" style="text-align:center;color:#999;padding:6px">No products set up yet</td></tr><?php endif; ?>
            </tbody>
          </table>
        <?php endif; ?>

        <div class="thermal-line"></div>
        <div class="thermal-center" style="font-size:11px">Generated: <?= date('d/m/Y H:i:s') ?></div>
        <div class="thermal-center" style="font-size:11px">*** Admin Copy ***</div>
      </div>
    </div>
  </div>
</div>
<script>
function toggleCustomRange(){
  const sel = document.getElementById('rangeSelect');
  document.getElementById('customRangeRow').style.display = sel.value === 'custom' ? 'block' : 'none';
}
</script>
<script>
function printThermal(){
  const el = document.getElementById('thermalPreview');
  const w = window.open('','_blank','width=400,height=700');
  w.document.write(`
    <html><head><title>Thermal Report</title>
    <style>
    *{box-sizing:border-box;margin:0;padding:0;}
    body{font-family:Consolas,"Courier New",monospace;font-size:14px;width:280px;margin:0 auto;padding:8px;color:#000;}
    .thermal{width:100%;}
    .thermal-center{text-align:center;}
    .thermal-line{border-top:1px dashed #000;margin:5px 0;}

    /* Summary table — label : value */
    .thermal-table{width:100%;border-collapse:collapse;}
    .thermal-table td{padding:2px 2px;vertical-align:top;}
    .thermal-table td:first-child{text-align:left;width:55%;}
    .thermal-table td:nth-child(2){text-align:center;width:10px;padding:2px 3px;}
    .thermal-table td:last-child{text-align:right;font-weight:bold;}

    /* 3-column item summary */
    .thermal-items td.item-name{text-align:left;font-weight:normal;width:55%;}
    .thermal-items td.item-qty{text-align:center;width:18%;color:#333;}
    .thermal-items td.item-amt{text-align:right;font-weight:bold;width:27%;}

    /* legacy .thermal-row — keep for any other elements */
    .thermal-row{display:flex;justify-content:space-between;align-items:flex-start;width:100%;padding:2px 0;}
    .thermal-row span:first-child{width:60%;}
    .thermal-row span:last-child{width:40%;text-align:right;font-weight:bold;}

    h2{margin:2px 0;font-size:16px;}
    h3{margin:0;font-size:14px;}
    </style>
    </head><body>`);
  w.document.write('<div class="thermal">');
  w.document.write(el.innerHTML);
  w.document.write('</div></body></html>');
  w.document.close();
  w.focus();
  setTimeout(()=>{
    w.print();
    // Auto-close: onafterprint for normal mode, timeout fallback for kiosk
    w.onafterprint = function(){ w.close(); };
    setTimeout(()=>{ w.close(); }, 2000);
  }, 600);
}
</script>
</body>
</html>
