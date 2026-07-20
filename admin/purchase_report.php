<?php
require_once '../includes/config.php';
requireLogin('admin');
$db = getDB();

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');

$purchases = $db->prepare("SELECT * FROM purchases WHERE purchase_date BETWEEN ? AND ? ORDER BY purchase_date DESC");
$purchases->execute([$from, $to]);
$purchases = $purchases->fetchAll();

$totalQty = array_sum(array_column($purchases, 'qty'));
$totalAmt = array_sum(array_column($purchases, 'total'));

// Excel export
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="purchase_report_'.$from.'_to_'.$to.'.xls"');
    echo "<table border='1'>";
    echo "<tr><th>Purchase ID</th><th>Item Name</th><th>Qty</th><th>Unit</th><th>Price</th><th>Total</th><th>Purchase Date</th><th>Purchase From</th></tr>";
    foreach ($purchases as $p) {
        echo "<tr><td>{$p['purchase_id']}</td><td>{$p['item_name']}</td><td>{$p['qty']}</td><td>{$p['unit']}</td><td>{$p['price']}</td><td>{$p['total']}</td><td>{$p['purchase_date']}</td><td>{$p['purchase_from']}</td></tr>";
    }
    echo "<tr><td colspan='2'><b>TOTAL</b></td><td><b>$totalQty</b></td><td></td><td></td><td><b>$totalAmt</b></td><td colspan='2'></td></tr>";
    echo "</table>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Purchase Report - Admin</title>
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
.topbar h1{font-size:26px;font-weight:800;}
.content{padding:24px;}
.card{background:var(--card);border:1px solid var(--border);border-radius:16px;padding:22px;margin-bottom:20px;}
.card-title{font-size:24px;font-weight:800;color:var(--text);}
.filter-row{display:flex;gap:12px;align-items:end;flex-wrap:wrap;}
.fg{display:flex;flex-direction:column;gap:6px;}
.fg label{font-size:15px;color:var(--muted);text-transform:uppercase;letter-spacing:1px;font-weight:600;}
.fg input{padding:14px 16px;background:rgba(255,255,255,.06);border:1.5px solid var(--border);border-radius:10px;color:var(--text);font-size:17px;outline:none;}
.fg input:focus{border-color:var(--accent);}
.btn{padding:12px 22px;border-radius:10px;border:none;cursor:pointer;font-size:17px;font-weight:700;transition:all .2s;text-decoration:none;display:inline-block;}
.btn-primary{background:linear-gradient(135deg,var(--accent),var(--accent2));color:#fff;}
.btn-excel{background:rgba(86,211,100,.15);color:var(--accent4);border:1px solid rgba(86,211,100,.3);}
.btn-pdf{background:rgba(248,81,73,.12);color:var(--red);border:1px solid rgba(248,81,73,.25);}
.summary-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:14px;margin-bottom:20px;}
.sum-card{background:var(--card);border:1px solid var(--border);border-radius:14px;padding:18px;text-align:center;}
.sum-label{font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:1px;margin-bottom:6px;}.sum-val{font-size:26px;font-weight:900;}
table{width:100%;border-collapse:collapse;}
th{font-size:14px;color:var(--muted);text-transform:uppercase;letter-spacing:1px;padding:9px 10px;border-bottom:1px solid var(--border);text-align:left;font-weight:600;}
td{padding:11px 10px;border-bottom:1px solid rgba(48,54,61,.5);font-size:17px;}
tr:last-child td{border-bottom:none;}tr:hover td{background:rgba(255,255,255,.02);}
tfoot td{font-weight:800;font-size:15px;background:rgba(255,255,255,.03);}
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
    <h1>📦 Purchase Report</h1>
    <span style="color:var(--muted);font-size:13px"><?= date('d M Y',strtotime($from)) ?> – <?= date('d M Y',strtotime($to)) ?></span>
  </div>
  <div class="content">
    <div class="card">
      <form method="GET" class="filter-row">
        <div class="fg"><label>From Date</label><input type="date" name="from" value="<?= $from ?>"></div>
        <div class="fg"><label>To Date</label><input type="date" name="to" value="<?= $to ?>"></div>
        <button type="submit" class="btn btn-primary" style="align-self:end">🔍 Filter</button>
        <a href="?from=<?= $from ?>&to=<?= $to ?>&export=excel" class="btn btn-excel" style="align-self:end">📊 Excel</a>
        <a href="export_pdf.php?type=purchase&from=<?= $from ?>&to=<?= $to ?>" class="btn btn-pdf" style="align-self:end" target="_blank">📄 PDF</a>
      </form>
    </div>
    <div class="summary-grid">
      <div class="sum-card"><div class="sum-label">Total Entries</div><div class="sum-val" style="color:var(--accent3)"><?= count($purchases) ?></div></div>
      <div class="sum-card"><div class="sum-label">Total Qty Purchased</div><div class="sum-val" style="color:var(--accent2)"><?= number_format($totalQty, 3) ?></div></div>
      <div class="sum-card"><div class="sum-label">Total Amount Spent</div><div class="sum-val" style="color:var(--red)">₹<?= number_format($totalAmt, 2) ?></div></div>
    </div>
    <div class="card">
      <div class="card-title">📋 Purchase Entries</div>
      <div style="overflow-x:auto">
      <table>
        <thead><tr><th>Purchase ID</th><th>Item Name</th><th>Qty</th><th>Unit</th><th>Price/Unit</th><th>Total</th><th>Date</th><th>Purchased From</th></tr></thead>
        <tbody>
          <?php foreach($purchases as $p): ?>
          <tr>
            <td style="font-weight:700;color:var(--accent3)"><?= clean($p['purchase_id']) ?></td>
            <td style="font-weight:600"><?= clean($p['item_name']) ?></td>
            <td><?= $p['qty'] ?></td>
            <td><span style="padding:3px 9px;background:rgba(121,192,255,.12);color:var(--accent3);border-radius:8px;font-size:12px;font-weight:700"><?= clean($p['unit']) ?></span></td>
            <td>₹<?= number_format($p['price'],2) ?></td>
            <td style="font-weight:800;color:var(--accent4)">₹<?= number_format($p['total'],2) ?></td>
            <td><?= date('d/m/Y',strtotime($p['purchase_date'])) ?></td>
            <td style="color:var(--muted)"><?= clean($p['purchase_from']) ?></td>
          </tr>
          <?php endforeach; ?>
          <?php if(empty($purchases)): ?><tr><td colspan="8" style="text-align:center;color:var(--muted);padding:28px">No purchases found for this period</td></tr><?php endif; ?>
        </tbody>
        <?php if(!empty($purchases)): ?>
        <tfoot>
          <tr>
            <td colspan="2" style="color:var(--muted)">TOTALS</td>
            <td style="color:var(--accent2)"><?= number_format($totalQty,3) ?></td>
            <td colspan="2"></td>
            <td style="color:var(--accent4)">₹<?= number_format($totalAmt,2) ?></td>
            <td colspan="2"></td>
          </tr>
        </tfoot>
        <?php endif; ?>
      </table>
      </div>
    </div>
  </div>
</div>
</body>
</html>
