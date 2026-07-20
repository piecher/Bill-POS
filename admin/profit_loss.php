<?php
// admin/profit_loss.php
require_once '../includes/config.php';
requireLogin('admin');
$db = getDB();

// ---------- DATE FILTER ----------
$pFrom = $_GET['pfrom'] ?? date('Y-m-01');
$pTo   = $_GET['pto']   ?? date('Y-m-d');

// ---------- SALES (completed bills only) ----------
$salesStmt = $db->prepare("SELECT COALESCE(SUM(grand_total),0) AS total, COUNT(*) AS cnt FROM bills WHERE status='completed' AND DATE(created_at) BETWEEN ? AND ?");
$salesStmt->execute([$pFrom,$pTo]);
$salesRow = $salesStmt->fetch();
$totalSales = floatval($salesRow['total']);
$salesCount = intval($salesRow['cnt']);

// ---------- EXPENSES ----------
$expStmt = $db->prepare("SELECT COALESCE(SUM(amount),0) AS total, COUNT(*) AS cnt FROM expenses WHERE expense_date BETWEEN ? AND ?");
$expStmt->execute([$pFrom,$pTo]);
$expRow = $expStmt->fetch();
$totalExpense = floatval($expRow['total']);
$expCount = intval($expRow['cnt']);

// ---------- EMPLOYEE SALARY ----------
$salStmt = $db->prepare("SELECT COALESCE(SUM(paid_amount),0) AS total, COUNT(*) AS cnt FROM salary_payments WHERE payment_date BETWEEN ? AND ?");
$salStmt->execute([$pFrom,$pTo]);
$salRow = $salStmt->fetch();
$totalSalary = floatval($salRow['total']);
$salCount = intval($salRow['cnt']);

// ---------- PURCHASE ----------
$purStmt = $db->prepare("SELECT COALESCE(SUM(total),0) AS total, COUNT(*) AS cnt FROM purchases WHERE purchase_date BETWEEN ? AND ?");
$purStmt->execute([$pFrom,$pTo]);
$purRow = $purStmt->fetch();
$totalPurchase = floatval($purRow['total']);
$purCount = intval($purRow['cnt']);

// ---------- NET P&L ----------
$totalOutgoing = $totalExpense + $totalSalary + $totalPurchase;
$netResult = $totalSales - $totalOutgoing;
$isProfit = $netResult >= 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Profit &amp; Loss - Admin</title>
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
.sidebar-menu::-webkit-scrollbar-track{background:transparent;}
.nav-item{display:flex;align-items:center;gap:12px;padding:12px 20px;color:#3a2e26;text-decoration:none;border-radius:10px;margin:2px 8px;font-size:18px;font-weight:700;transition:.2s;cursor:pointer;}
.nav-item:hover{background:var(--accent);color:#fffaf4;}
.nav-item.active{background:#5a4030;border-left:3px solid var(--gold);padding-left:17px;color:#ffe9c7;}
.nav-item .icon{font-size:18px;min-width:22px;}
.logout-btn{margin:auto 12px 20px;display:flex;align-items:center;gap:10px;padding:12px 16px;background:rgba(248,81,73,.1);color:var(--red);border:1px solid rgba(248,81,73,.25);border-radius:10px;cursor:pointer;font-size:18px;font-weight:600;text-decoration:none;transition:.2s;}
.logout-btn:hover{background:#F85149;color:#fff;}
.main{margin-left:260px;flex:1;}
.topbar{padding:16px 28px;background:#f8f1e8;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;}
.topbar h1{font-size:26px;font-weight:800;}
.content{padding:24px;max-width:820px;margin:0 auto;}
.filter-row{display:flex;gap:10px;align-items:end;flex-wrap:wrap;}
.fg{display:flex;flex-direction:column;gap:6px;}
.fg label{font-size:13px;color:var(--muted);text-transform:uppercase;letter-spacing:1px;font-weight:600;}
.fg input{padding:11px 13px;background:rgba(255,255,255,.06);border:1.5px solid var(--border);border-radius:10px;color:var(--text);font-size:15px;outline:none;}
.fg input:focus{border-color:var(--accent);}
.btn{padding:11px 20px;border-radius:10px;border:none;cursor:pointer;font-size:14px;font-weight:700;transition:.2s;text-decoration:none;display:inline-block;}
.btn-primary{background:linear-gradient(135deg,var(--accent),var(--accent2));color:#fff;}
.card{background:var(--card);border:1px solid var(--border);border-radius:16px;padding:22px;margin-bottom:20px;position:relative;overflow:hidden;box-shadow:0 8px 20px rgba(76,50,36,.08);}
.card::before{content:"";position:absolute;left:0;right:0;top:0;height:3px;background:var(--gold);}
.card-title{font-size:20px;font-weight:800;margin-bottom:16px;}
.pl-row{display:flex;align-items:center;justify-content:space-between;padding:14px 4px;border-bottom:1px solid var(--border);font-size:17px;}
.pl-row:last-of-type{border-bottom:none;}
.pl-row .label{display:flex;align-items:center;gap:10px;font-weight:700;color:var(--text);}
.pl-row .label .sub{font-size:12px;color:var(--muted);font-weight:500;text-transform:none;letter-spacing:0;margin-left:6px;}
.pl-row .amt{font-weight:800;font-size:18px;}
.amt-sales{color:var(--accent4);}
.amt-minus{color:var(--red);}
.pl-divider{border-top:2px dashed var(--border);margin:10px 0;}
.pl-total{display:flex;align-items:center;justify-content:space-between;padding:20px 16px;border-radius:14px;margin-top:10px;font-size:20px;font-weight:900;}
.pl-total.profit{background:rgba(86,211,100,.14);border:1.5px solid rgba(53,107,64,.35);color:var(--accent4);}
.pl-total.loss{background:rgba(248,81,73,.12);border:1.5px solid rgba(179,57,42,.35);color:var(--red);}
.pl-total .amt-big{font-size:30px;}
.pl-badge{font-size:12px;padding:4px 12px;border-radius:20px;font-weight:800;letter-spacing:1px;text-transform:uppercase;margin-left:10px;vertical-align:middle;}
.pl-badge.profit{background:var(--accent4);color:#fff;}
.pl-badge.loss{background:var(--red);color:#fff;}
.period-note{text-align:center;color:var(--muted);font-size:14px;margin-bottom:14px;}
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
    <h1>📉 Profit &amp; Loss</h1>
    <form method="GET" class="filter-row">
      <div class="fg"><label>From</label><input type="date" name="pfrom" value="<?= $pFrom ?>"></div>
      <div class="fg"><label>To</label><input type="date" name="pto" value="<?= $pTo ?>"></div>
      <button type="submit" class="btn btn-primary">🔍 Filter</button>
    </form>
  </div>
  <div class="content">
    <div class="period-note"><?= date('d M Y',strtotime($pFrom)) ?> &nbsp;→&nbsp; <?= date('d M Y',strtotime($pTo)) ?></div>

    <div class="card">
      <div class="card-title">📊 Summary</div>

      <div class="pl-row">
        <div class="label">💵 Sales <span class="sub">(<?= $salesCount ?> completed bill<?= $salesCount==1?'':'s' ?>)</span></div>
        <div class="amt amt-sales">₹<?= number_format($totalSales,2) ?></div>
      </div>

      <div class="pl-row">
        <div class="label">🧾 Expense <span class="sub">(<?= $expCount ?> entr<?= $expCount==1?'y':'ies' ?>)</span></div>
        <div class="amt amt-minus">− ₹<?= number_format($totalExpense,2) ?></div>
      </div>

      <div class="pl-row">
        <div class="label">🧑 Employee Salary <span class="sub">(<?= $salCount ?> payment<?= $salCount==1?'':'s' ?>)</span></div>
        <div class="amt amt-minus">− ₹<?= number_format($totalSalary,2) ?></div>
      </div>

      <div class="pl-row">
        <div class="label">🛒 Purchase <span class="sub">(<?= $purCount ?> entr<?= $purCount==1?'y':'ies' ?>)</span></div>
        <div class="amt amt-minus">− ₹<?= number_format($totalPurchase,2) ?></div>
      </div>

      <div class="pl-divider"></div>

      <div class="pl-total <?= $isProfit?'profit':'loss' ?>">
        <div>
          <?= $isProfit?'✅ NET PROFIT':'⚠️ NET LOSS' ?>
          <span class="pl-badge <?= $isProfit?'profit':'loss' ?>"><?= $isProfit?'PROFIT':'LOSS' ?></span>
        </div>
        <div class="amt-big">₹<?= number_format(abs($netResult),2) ?></div>
      </div>
    </div>

    <div class="card">
      <div class="card-title">🧮 Formula</div>
      <div style="font-size:15px;color:var(--muted);line-height:1.8">
        Sales − (Expense + Employee Salary + Purchase) = <?= $isProfit?'Profit':'Loss' ?><br>
        ₹<?= number_format($totalSales,2) ?> − (₹<?= number_format($totalExpense,2) ?> + ₹<?= number_format($totalSalary,2) ?> + ₹<?= number_format($totalPurchase,2) ?>)
        = <strong style="color:<?= $isProfit?'var(--accent4)':'var(--red)' ?>">₹<?= number_format($netResult,2) ?></strong>
      </div>
    </div>
  </div>
</div>
</body>
</html>
