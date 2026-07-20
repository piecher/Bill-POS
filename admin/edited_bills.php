<?php
require_once '../includes/config.php';
requireLogin('admin');
$db = getDB();

$from = $_GET['from'] ?? date('Y-m-d');
$to   = $_GET['to']   ?? date('Y-m-d');

$logs = $db->prepare("SELECT l.*, b.status as bill_status, u.full_name as edited_by_name
    FROM bill_edit_log l
    LEFT JOIN bills b ON l.bill_id = b.id
    LEFT JOIN users u ON l.edited_by = u.id
    WHERE DATE(l.edited_at) BETWEEN ? AND ?
    ORDER BY l.edited_at DESC");
$logs->execute([$from, $to]);
$logs = $logs->fetchAll();

$totalEdits = count($logs);
$netAmountChange = array_sum(array_map(function($l){ return $l['new_total'] - $l['old_total']; }, $logs));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edited Bills - Admin</title>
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
.sidebar-menu::-webkit-scrollbar{width:6px;}
.sidebar-menu::-webkit-scrollbar-thumb{background:var(--border);border-radius:10px;}
.sidebar-menu::-webkit-scrollbar-track{background:transparent;}
.nav-item:hover{background:var(--accent);color:#fffaf4;}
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
.logout-btn:hover{background:#F85149;color:#fff;}
.main{margin-left:260px;flex:1;}
.topbar{
    padding:16px 28px;
    background:#f8f1e8;
    border-bottom:1px solid var(--border);
    display:flex;
    justify-content:space-between;
    align-items:center;
}
.topbar h1{font-size:26px;font-weight:800;}
.content{padding:24px;}
.card{
    background:var(--card);
    border:1px solid var(--border);
    border-radius:16px;
    padding:22px;
    margin-bottom:20px;
    box-shadow:0 8px 20px rgba(76,50,36,.08);
    transition:.2s;
    position:relative;
    overflow:hidden;
}
.card:hover{transform:translateY(-3px);box-shadow:0 12px 30px rgba(0,0,0,.12);}
.card::before{
    content:"";
    position:absolute;
    left:0;right:0;top:0;
    height:3px;
    background:var(--gold);
}
.filter-row{display:flex;gap:12px;align-items:end;flex-wrap:wrap;}
.fg{display:flex;flex-direction:column;gap:6px;}
.fg label{font-size:15px;font-weight:700;}
.fg input{padding:14px 16px;font-size:17px;border-radius:10px;}
.fg input:focus{border-color:var(--accent);}
.btn{padding:12px 22px;font-size:17px;border-radius:10px;font-weight:700;}
.btn-primary{background:linear-gradient(135deg,var(--accent),var(--accent2));color:#fff;}
.sum-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:14px;margin-bottom:20px;}
.sum-card{
    background:var(--card);
    border:1px solid var(--border);
    border-radius:16px;
    padding:22px;
    text-align:center;
    position:relative;
    overflow:hidden;
}
.sum-card::before{
    content:"";
    position:absolute;
    top:0;left:0;right:0;
    height:3px;
    background:var(--gold);
}
.sum-label{font-size:15px;font-weight:800;}
.sum-val{font-size:34px;font-weight:900;}
table{width:100%;border-collapse:collapse;}
th{font-size:14px;color:var(--muted);text-transform:uppercase;letter-spacing:1px;padding:9px 10px;border-bottom:1px solid var(--border);text-align:left;font-weight:700;}
td{padding:13px 12px;border-bottom:1px solid rgba(48,54,61,.5);font-size:16px;vertical-align:top;}
tr:last-child td{border-bottom:none;}
tr:hover td{background:rgba(255,255,255,.02);}
.reason{font-size:12px;color:var(--red);max-width:180px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.changes{font-size:13px;color:var(--muted);white-space:pre-line;max-width:260px;}
.badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:800;}
.badge-up{background:rgba(255,71,87,.12);color:var(--red);}
.badge-down{background:rgba(0,255,136,.12);color:var(--accent4);}
.badge-same{background:rgba(148,102,21,.12);color:var(--accent2);}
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
  <div class="topbar"><h1>✏️ Edited Bills</h1><span style="color:var(--muted);font-size:13px">Admin Only View</span></div>
  <div class="content">
    <div class="card">
      <form method="GET" class="filter-row">
        <div class="fg"><label>From Date</label><input type="date" name="from" value="<?= $from ?>"></div>
        <div class="fg"><label>To Date</label><input type="date" name="to" value="<?= $to ?>"></div>
        <button type="submit" class="btn btn-primary" style="align-self:end">🔍 Filter</button>
      </form>
    </div>
    <div class="sum-grid">
      <div class="sum-card"><div class="sum-label">Total Edits</div><div class="sum-val" style="color:var(--accent2)"><?= $totalEdits ?></div></div>
      <div class="sum-card">
        <div class="sum-label">Net Amount Change</div>
        <div class="sum-val" style="color:<?= $netAmountChange < 0 ? 'var(--red)' : 'var(--accent4)' ?>">
          <?= $netAmountChange >= 0 ? '+' : '-' ?>₹<?= number_format(abs($netAmountChange),2) ?>
        </div>
      </div>
    </div>
    <div class="card">
      <div style="font-size:16px;font-weight:800;margin-bottom:16px">Bill Edit History</div>
      <div style="background:rgba(255,184,0,.08);border:1px solid rgba(255,184,0,.25);border-radius:10px;padding:12px 16px;margin-bottom:16px;font-size:13px;color:var(--muted)">
        ℹ️ Every time a <strong style="color:var(--text)">Cashier</strong> edits a bill's items/qty via the Edit Bill screen, it's logged here — including edits that resulted in a full cancellation (also visible on the <a href="cancelled_bills.php" style="color:var(--accent)">Cancelled Bills</a> page).
      </div>
      <div style="overflow-x:auto">
      <table>
        <thead><tr><th>Bill No</th><th>Edited By</th><th>Old Total</th><th>New Total</th><th>Change</th><th>Bill Status Now</th><th>What Changed</th><th>Reason</th><th>Date/Time</th></tr></thead>
        <tbody>
          <?php foreach($logs as $l):
              $diff = $l['new_total'] - $l['old_total'];
              $badgeClass = $diff > 0 ? 'badge-up' : ($diff < 0 ? 'badge-down' : 'badge-same');
              $diffLabel = $diff > 0 ? ('+₹'.number_format($diff,2)) : ($diff < 0 ? ('-₹'.number_format(abs($diff),2)) : '₹0.00');
          ?>
          <tr>
            <td style="font-weight:700;color:var(--accent)"><?= clean($l['bill_no']) ?></td>
            <td style="color:var(--accent2)"><?= clean($l['edited_by_name'] ?? 'Unknown') ?></td>
            <td>₹<?= number_format($l['old_total'],2) ?></td>
            <td style="font-weight:700">₹<?= number_format($l['new_total'],2) ?></td>
            <td><span class="badge <?= $badgeClass ?>"><?= $diffLabel ?></span></td>
            <td>
              <?php if(($l['bill_status'] ?? '') === 'cancelled'): ?>
                <span class="badge badge-up">CANCELLED</span>
              <?php else: ?>
                <span class="badge badge-same"><?= strtoupper(clean($l['bill_status'] ?? '-')) ?></span>
              <?php endif; ?>
            </td>
            <td class="changes"><?= nl2br(clean($l['changes'] ?? '-')) ?></td>
            <td class="reason" title="<?= clean($l['reason'] ?? '') ?>"><?= clean($l['reason'] ?? '-') ?></td>
            <td style="color:var(--muted);white-space:nowrap"><?= date('d/m/Y h:i A', strtotime($l['edited_at'])) ?></td>
          </tr>
          <?php endforeach; ?>
          <?php if(empty($logs)): ?><tr><td colspan="9" style="text-align:center;color:var(--muted);padding:32px">✅ No bill edits for this period</td></tr><?php endif; ?>
        </tbody>
      </table>
      </div>
    </div>
  </div>
</div>
</body>
</html>
