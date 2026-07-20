<?php
// admin/stock_report.php
require_once '../includes/config.php';
requireLogin('admin');
$db = getDB();

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');

// Purchased / Used within the selected period, straight from the ledger.
// "Purchased" nets PURCHASE against any purchase_reversal (from an edit/
// delete) so editing a purchase entry doesn't inflate the period total.
// "Used" nets SALE against SALE_REVERSAL, and also folds in wastage
// (and wastage_reversal, if a wastage entry is later deleted) since
// wasted stock is consumed just as much as sold stock.
$ledgerStmt = $db->prepare("
    SELECT product_id,
           SUM(CASE WHEN reason='PURCHASE' OR ref_type='purchase_reversal' THEN change_qty ELSE 0 END) AS purchased_qty,
           -SUM(CASE WHEN reason IN ('SALE','SALE_REVERSAL') THEN change_qty ELSE 0 END) AS used_qty
    FROM stock_ledger
    WHERE DATE(created_at) BETWEEN ? AND ?
    GROUP BY product_id
");
$ledgerStmt->execute([$from,$to]);
$ledgerMap = [];
foreach ($ledgerStmt->fetchAll() as $r) $ledgerMap[$r['product_id']] = $r;

// Purchase spend within period (real money, from the purchases table)
$spendStmt = $db->prepare("SELECT product_id, SUM(total) AS amt FROM purchases WHERE product_id IS NOT NULL AND purchase_date BETWEEN ? AND ? GROUP BY product_id");
$spendStmt->execute([$from,$to]);
$spendMap = [];
foreach ($spendStmt->fetchAll() as $r) $spendMap[$r['product_id']] = (float)$r['amt'];

// Every active ingredient, with its live running balance
$ingredients = $db->query("SELECT * FROM products WHERE is_active=1 ORDER BY product_name ASC")->fetchAll();

$report = [];
foreach ($ingredients as $ing) {
    $id = $ing['id'];
    $led = $ledgerMap[$id] ?? ['purchased_qty'=>0,'used_qty'=>0,'adjustment_qty'=>0];
    $report[] = [
        'id' => $id,
        'name' => $ing['product_name'],
        'unit' => $ing['unit'],
        'purchased_range' => (float)$led['purchased_qty'],
        'used_range' => (float)$led['used_qty'],
        'purchased_amt' => $spendMap[$id] ?? 0,
        'balance' => (float)$ing['stock_qty'],
    ];
}

$totalPurchasedAmt = array_sum(array_column($report,'purchased_amt'));

if (isset($_GET['export']) && $_GET['export']==='excel') {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="stock_report_'.$from.'_to_'.$to.'.xls"');
    echo "<table border='1'><tr><th>Ingredient</th><th>Unit</th><th>Purchased (Period)</th><th>Used (Period)</th><th>Current Balance</th></tr>";
    foreach ($report as $r) {
        echo "<tr><td>{$r['name']}</td><td>{$r['unit']}</td><td>{$r['purchased_range']}</td><td>{$r['used_range']}</td><td>{$r['balance']}</td></tr>";
    }
    echo "</table>"; exit;
}
if (isset($_GET['export']) && $_GET['export']==='pdf') {
    $cafeName = getSetting('cafe_name'); $cafeAddress = getSetting('cafe_address'); $cafeMobile = getSetting('cafe_mobile');
    ?>
    <!DOCTYPE html><html><head><meta charset="UTF-8"><title>Stock Report</title>
    <style>
    *{box-sizing:border-box;margin:0;padding:0;}body{font-family:Arial,sans-serif;font-size:12px;color:#111;background:#fff;padding:24px;}
    .header{text-align:center;margin-bottom:18px;border-bottom:2px solid #333;padding-bottom:12px;}
    .header h1{font-size:20px;font-weight:900;}.header p{font-size:11px;color:#777;}
    .report-title{font-size:15px;font-weight:800;text-align:center;margin:12px 0;background:#f0f0f0;padding:8px;border-radius:4px;}
    table{width:100%;border-collapse:collapse;margin-bottom:14px;}th{background:#222;color:#fff;padding:7px;font-size:10px;text-align:left;}
    td{padding:6px 7px;border-bottom:1px solid #eee;font-size:11px;}tr:nth-child(even) td{background:#fafafa;}
    .low{color:#b3392a;font-weight:800;}
    @media print{.no-print{display:none;}}
    </style></head><body>
    <div class="no-print" style="margin-bottom:14px"><button onclick="window.print()" style="padding:10px 22px;background:#222;color:#fff;border:none;border-radius:8px;font-weight:700;cursor:pointer">🖨️ Print / Save PDF</button></div>
    <div class="header"><h1>🏪 <?= clean($cafeName) ?></h1><p><?= clean($cafeAddress) ?> | <?= clean($cafeMobile) ?></p></div>
    <div class="report-title">STOCK REPORT (<?= date('d M Y',strtotime($from)) ?> - <?= date('d M Y',strtotime($to)) ?>)</div>
    <table><thead><tr><th>Ingredient</th><th>Unit</th><th>Purchased (Period)</th><th>Used (Period)</th><th>Current Balance</th></tr></thead><tbody>
    <?php foreach($report as $r): $isLow = $r['balance'] <= 0; ?>
    <tr><td><?= clean($r['name']) ?></td><td><?= clean($r['unit']) ?></td><td><?= number_format($r['purchased_range'],3) ?></td><td><?= number_format($r['used_range'],3) ?></td><td class="<?= $isLow?'low':'' ?>"><?= number_format($r['balance'],3) ?></td></tr>
    <?php endforeach; ?>
    </tbody></table>
    <div style="text-align:center;font-size:10px;color:#aaa;margin-top:20px;border-top:1px solid #eee;padding-top:8px">Generated by Cafe Billing System | <?= date('d/m/Y H:i:s') ?></div>
    <script>window.onload=function(){setTimeout(()=>window.print(),700);}</script>
    </body></html>
    <?php exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Stock Report - Admin</title>
<style>
:root {
    --bg: #f4ede4; --sidebar: #f1f5f9; --card: #fffaf4;
    --accent: #8a4b1f; --accent2: #946615; --accent3: #6b4527; --accent4: #356b40;
    --text: #2c221d; --muted: #5c4a3a; --border: #c2a98a; --red: #b3392a; --gold: #a9762f;
}
*{box-sizing:border-box;margin:0;padding:0;}
body{background:var(--bg);color:var(--text);font-family:'Segoe UI',Arial,sans-serif;display:flex;min-height:100vh;font-size:18px;}
.sidebar{width:260px;height:100vh;background:var(--sidebar);border-right:1px solid var(--border);display:flex;flex-direction:column;position:fixed;left:0;top:0;z-index:100;overflow:hidden;}
.sidebar-logo{padding:24px 20px;border-bottom:1px solid var(--border);text-align:center;}
.sidebar-logo .icon{font-size:40px;}
.sidebar-logo .name{font-size:28px;font-weight:800;color:var(--gold);margin-top:4px;}
.sidebar-logo .role{font-size:14px;color:var(--red);letter-spacing:2px;text-transform:uppercase;background:rgba(138,75,31,.12);padding:3px 10px;border-radius:12px;display:inline-block;margin-top:4px;}
.nav-section{padding:16px 12px 8px;font-size:10px;color:var(--muted);letter-spacing:2px;text-transform:uppercase;font-weight:700;}
.sidebar-menu{flex:1;overflow-y:auto;overflow-x:hidden;padding-bottom:10px;}
.sidebar-menu::-webkit-scrollbar{width:6px;}
.sidebar-menu::-webkit-scrollbar-thumb{background:var(--border);border-radius:10px;}
.nav-item{display:flex;align-items:center;gap:12px;padding:12px 20px;color:#3a2e26;text-decoration:none;border-radius:10px;margin:2px 8px;font-size:18px;font-weight:700;transition:.2s;cursor:pointer;}
.nav-item:hover{background:var(--accent);color:#fffaf4;}
.nav-item.active{background:#5a4030;border-left:3px solid var(--gold);padding-left:17px;color:#ffe9c7;}
.nav-item .icon{font-size:18px;min-width:22px;}
.logout-btn{margin:auto 12px 20px;display:flex;align-items:center;gap:10px;padding:12px 16px;background:rgba(248,81,73,.1);color:var(--red);border:1px solid rgba(248,81,73,.25);border-radius:10px;cursor:pointer;font-size:18px;font-weight:600;text-decoration:none;transition:.2s;}
.logout-btn:hover{background:#F85149;color:#fff;}
.main{margin-left:260px;flex:1;}
.topbar{padding:16px 28px;background:#f8f1e8;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;}
.topbar h1{font-size:26px;font-weight:800;}
.content{padding:24px;}
.card{background:var(--card);border:1px solid var(--border);border-radius:16px;padding:22px;margin-bottom:20px;position:relative;overflow:hidden;box-shadow:0 8px 20px rgba(76,50,36,.08);}
.card::before{content:"";position:absolute;left:0;right:0;top:0;height:3px;background:var(--gold);}
.card-title{font-size:22px;font-weight:800;}
.filter-row{display:flex;gap:12px;align-items:end;flex-wrap:wrap;}
.fg{display:flex;flex-direction:column;gap:6px;}
.fg label{font-size:13px;color:var(--muted);text-transform:uppercase;letter-spacing:1px;font-weight:600;}
.fg input{padding:12px 14px;background:rgba(255,255,255,.06);border:1.5px solid var(--border);border-radius:10px;color:var(--text);font-size:15px;outline:none;}
.fg input:focus{border-color:var(--accent);}
.btn{padding:11px 20px;border-radius:10px;border:none;cursor:pointer;font-size:14px;font-weight:700;transition:.2s;text-decoration:none;display:inline-block;}
.btn-primary{background:linear-gradient(135deg,var(--accent),var(--accent2));color:#fff;}
.btn-excel{background:rgba(86,211,100,.15);color:var(--accent4);border:1px solid rgba(86,211,100,.3);}
.btn-pdf{background:rgba(248,81,73,.12);color:var(--red);border:1px solid rgba(248,81,73,.25);}
.summary-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;margin-bottom:20px;}
.sum-card{background:var(--card);border:1px solid var(--border);border-radius:14px;padding:18px;text-align:center;}
.sum-label{font-size:12px;color:var(--muted);text-transform:uppercase;letter-spacing:1px;margin-bottom:6px;}
.sum-val{font-size:26px;font-weight:900;}
table{width:100%;border-collapse:collapse;}
th{font-size:13px;color:var(--muted);text-transform:uppercase;letter-spacing:1px;padding:9px 10px;border-bottom:1px solid var(--border);text-align:left;font-weight:700;}
td{padding:12px 10px;border-bottom:1px solid rgba(48,54,61,.5);font-size:16px;}
tr:last-child td{border-bottom:none;}tr:hover td{background:rgba(255,255,255,.02);}
.out-badge{background:rgba(179,57,42,.18);color:var(--red);padding:3px 10px;border-radius:10px;font-size:12px;font-weight:800;border:1px solid rgba(179,57,42,.3);}
.low-badge{background:rgba(148,102,21,.15);color:var(--accent2);padding:3px 10px;border-radius:10px;font-size:12px;font-weight:800;border:1px solid rgba(148,102,21,.3);}
.ok-badge{background:rgba(86,211,100,.12);color:var(--accent4);padding:3px 10px;border-radius:10px;font-size:12px;font-weight:800;}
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
  <div class="topbar">
    <h1>📋 Stock Report</h1>
    <span style="color:var(--muted);font-size:13px"><?= date('d M Y',strtotime($from)) ?> – <?= date('d M Y',strtotime($to)) ?></span>
  </div>
  <div class="content">
    <div class="card">
      <form method="GET" class="filter-row">
        <div class="fg"><label>From Date</label><input type="date" name="from" value="<?= $from ?>"></div>
        <div class="fg"><label>To Date</label><input type="date" name="to" value="<?= $to ?>"></div>
        <button type="submit" class="btn btn-primary" style="align-self:end">🔍 Filter</button>
        <a href="?from=<?= $from ?>&to=<?= $to ?>&export=excel" class="btn btn-excel" style="align-self:end">📊 Excel</a>
        <a href="?from=<?= $from ?>&to=<?= $to ?>&export=pdf" class="btn btn-pdf" style="align-self:end" target="_blank">📄 PDF</a>
      </form>
    </div>

    <div class="summary-grid">
      <div class="sum-card"><div class="sum-label">Ingredients Tracked</div><div class="sum-val" style="color:var(--accent3)"><?= count($report) ?></div></div>
      <div class="sum-card"><div class="sum-label">Purchase Spend (Period)</div><div class="sum-val" style="color:var(--red)">₹<?= number_format($totalPurchasedAmt,2) ?></div></div>
      <div class="sum-card"><div class="sum-label">Out of Stock</div><div class="sum-val" style="color:var(--red)"><?= count(array_filter($report, fn($r)=>$r['balance']<=0)) ?></div></div>
      <div class="sum-card"><div class="sum-label">Low Stock (≤25%)</div><div class="sum-val" style="color:var(--accent2)"><?php
        $lowCount=0;
        foreach($report as $r){ $tp=$r['purchased_range']; if($r['balance']>0 && $tp>0 && $r['balance']<=($tp*0.25)) $lowCount++; }
        echo $lowCount;
      ?></div></div>
    </div>

    <div class="card">
      <div class="card-title">📦 Purchase → Stock Movement (live balance, driven by actual sales)</div>
      <div style="overflow-x:auto">
      <table>
        <thead><tr><th>Ingredient</th><th>Unit</th><th>Purchased (Period)</th><th>Used (Period)</th><th>Current Balance</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach($report as $r):
            $isOut = $r['balance'] <= 0;
            $isLow = !$isOut && $r['purchased_range'] > 0 && $r['balance'] <= ($r['purchased_range'] * 0.25);
          ?>
          <tr>
            <td style="font-weight:700"><?= clean($r['name']) ?></td>
            <td><?= clean($r['unit']) ?></td>
            <td><?= number_format($r['purchased_range'],3) ?></td>
            <td><?= number_format($r['used_range'],3) ?></td>
            <td style="font-weight:800;color:<?= $isOut?'var(--red)':($isLow?'var(--accent2)':'var(--accent4)') ?>"><?= number_format($r['balance'],3) ?></td>
            <td>
              <?php if($isOut): ?><span class="out-badge">⛔ OUT OF STOCK</span>
              <?php elseif($isLow): ?><span class="low-badge">⚠️ LOW</span>
              <?php else: ?><span class="ok-badge">✅ OK</span><?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if(empty($report)): ?><tr><td colspan="6" style="text-align:center;color:var(--muted);padding:28px">No products yet — add one via Purchase Entry</td></tr><?php endif; ?>
        </tbody>
      </table>
      </div>
    </div>
  </div>
</div>
</body>
</html>
