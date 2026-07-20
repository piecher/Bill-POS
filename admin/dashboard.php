<?php
require_once '../includes/config.php';
requireLogin('admin');
$user = getCurrentUser();
$db = getDB();

// Quick stats
$today = date('Y-m-d');
$todaySales = $db->query("SELECT COALESCE(SUM(grand_total),0) FROM bills WHERE DATE(created_at)='$today' AND status='completed'")->fetchColumn();
$todayOrders = $db->query("SELECT COUNT(*) FROM bills WHERE DATE(created_at)='$today' AND status='completed'")->fetchColumn();
$totalItems = $db->query("SELECT COUNT(*) FROM products WHERE is_active=1")->fetchColumn();
$lowStockCount = $db->query("SELECT COUNT(*) FROM products WHERE is_active=1 AND stock_qty<=0")->fetchColumn();
$cancelledToday = $db->query("SELECT COUNT(*) FROM bills WHERE DATE(created_at)='$today' AND status='cancelled'")->fetchColumn();
$unresolvedErrors = $db->query("SELECT COUNT(*) FROM error_logs WHERE is_resolved=0")->fetchColumn();

// Recent bills
$recentBills = $db->query("SELECT b.*, u.full_name as cashier_name FROM bills b LEFT JOIN users u ON b.created_by=u.id ORDER BY b.created_at DESC LIMIT 8")->fetchAll();

// Top items today
$topItems = $db->query("SELECT bi.item_name, SUM(bi.qty) as total_qty, SUM(bi.total) as total_amt FROM bill_items bi JOIN bills b ON bi.bill_id=b.id WHERE DATE(b.created_at)='$today' AND b.status='completed' GROUP BY bi.item_name ORDER BY total_amt DESC LIMIT 5")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard - Cafe Billing</title>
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
* { box-sizing: border-box; margin: 0; padding: 0; }
body { 
    background: var(--bg); 
    color: var(--text); 
    font-family: 'Segoe UI', Arial, sans-serif; 
    display: flex; 
    min-height: 100vh; 
    font-size: 18px; }
.sidebar {
    width: 260px;
    height: 100vh;
    background: var(--sidebar);
    border-right: 1px solid var(--border);
    display: flex;
    flex-direction: column;
    position: fixed;
    left: 0;
    top: 0;
    z-index: 100;
    transition: width 0.3s;
    overflow: hidden;
}
.sidebar-logo { padding: 24px 20px; border-bottom: 1px solid var(--border); text-align: center; }
.sidebar-logo .icon { font-size: 40px; }
.sidebar-logo .name { font-size: 28px; font-weight: 800; color: var(--gold); margin-top: 4px; }
.sidebar-logo .role { font-size: 14px; color: var(--red); letter-spacing: 2px; text-transform: uppercase; background: rgba(138,75,31,0.12); padding: 3px 10px; border-radius: 12px; display: inline-block; margin-top: 4px; }
.nav-section { padding: 16px 12px 8px; font-size: 10px; color: var(--muted); letter-spacing: 2px; text-transform: uppercase; font-weight: 700; }
.sidebar-menu {
    flex: 1;
    overflow-y: auto;
    overflow-x: hidden;
    padding-bottom: 10px;
}
.sidebar-menu::-webkit-scrollbar {
    width: 6px;
}
.sidebar-menu::-webkit-scrollbar-thumb {
    background: var(--border);
    border-radius: 10px;
}
.sidebar-menu::-webkit-scrollbar-track {
    background: transparent;
}
.nav-item { display: flex; align-items: center; gap: 12px; padding: 12px 20px; color: #3a2e26; text-decoration: none; border-radius: 10px; margin: 2px 8px; font-size: 18px; font-weight: 700; transition: all 0.2s; cursor: pointer; }
.nav-item:hover {
    background: var(--accent);
    color: #fffaf4;
}
.nav-item.active {
    background: #5a4030;
    border-left: 3px solid var(--gold);
    padding-left: 17px;
    color: #ffe9c7;
}
.nav-item .icon { font-size: 18px; min-width: 22px; }
.nav-badge { margin-left: auto; background: var(--red); color: #fff; border-radius: 10px; padding: 1px 7px; font-size: 11px; font-weight: 700; }
.logout-btn { margin: auto 12px 20px; display: flex; align-items: center; gap: 10px; padding: 12px 16px; background: rgba(248,81,73,0.1); color: var(--red); border: 1px solid rgba(248,81,73,0.25); border-radius: 10px; cursor: pointer; font-size: 18px; font-weight: 600; text-decoration: none; transition: all 0.2s; }
.logout-btn:hover { background: #F85149; }
.main { margin-left: 260px; flex: 1; display: flex; flex-direction: column; min-height: 100vh; }
.topbar { padding: 16px 28px; background: #f8f1e8; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; }
.topbar h1 { font-size: 22px; font-weight: 800; }
.topbar .meta { color: var(--muted); font-size: 16px; }
.content { padding: 28px; flex: 1; }
.stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 18px; margin-bottom: 28px; }
.stat-card { background: var(--card); border: 1px solid var(--border); border-radius: 16px; padding: 22px; display: flex; flex-direction: column; gap: 8px; transition: transform 0.2s, box-shadow: 0 8px 20px rgba(76, 50, 36, 0.08); position: relative; overflow: hidden; }
.stat-card:hover { transform: translateY(-3px); box-shadow: 0 12px 32px rgba(0,0,0,0.4); }
.stat-card::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px; }
.stat-card.green::before { background: var(--accent4); }
.stat-card.blue::before { background: var(--accent3); }
.stat-card.orange::before { background: var(--accent2); }
.stat-card.red::before { background: var(--red); }
.stat-card.gold::before { background: var(--gold); }
.stat-label  { font-size: 16px; color: #231815; text-transform: uppercase; letter-spacing: 1px; font-weight: 800; }
.stat-val { font-size: 32px; font-weight: 900; }
.stat-val.green { color: var(--accent4); }
.stat-val.blue { color: var(--accent3); }
.stat-val.orange { color: var(--accent2); }
.stat-val.red { color: var(--red); }
.stat-val.gold { color: var(--gold); }
.stat-icon { position: absolute; right: 20px; top: 20px; font-size: 36px; opacity: 0.15; }
.row2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
@media(max-width:1100px){ .row2 { grid-template-columns: 1fr; } }
.card { background: var(--card); border: 1px solid var(--border); border-radius: 16px; padding: 22px; }
.card-title { font-size: 24px; font-weight: 800; margin-bottom: 16px; display: flex; align-items: center; gap: 8px; }
table { width: 100%; border-collapse: collapse; }
th { font-size: 14px; color: var(--muted); text-transform: uppercase; letter-spacing: 1px; padding: 8px 10px; border-bottom: 1px solid var(--border); text-align: left; font-weight: 600; }
td { padding: 11px 10px; border-bottom: 1px solid rgba(48,54,61,0.5); font-size: 14px; }
tr:last-child td { border-bottom: none; }
tr:hover td { background: rgba(255,255,255,0.03); }
.status { padding: 3px 10px; border-radius: 12px; font-size: 11px; font-weight: 700; letter-spacing: 1px; }
.status-completed { background: rgba(86,211,100,0.15); color: var(--accent4); }
.status-open { background: rgba(255,166,87,0.15); color: var(--accent2); }
.status-cancelled { background: rgba(248,81,73,0.15); color: var(--red); }
.error-alert { background: rgba(248,81,73,0.1); border: 1px solid rgba(248,81,73,0.3); border-radius: 12px; padding: 14px 18px; margin-bottom: 20px; display: flex; align-items: center; gap: 12px; }
.live-clock { font-size: 26px; color: #b3392a; font-weight: 800; }
</style>
</head>
<body>
<div class="sidebar">
  <div class="sidebar-logo">
    <div class="icon">🏪</div>
    <div class="name" >SHOP</div>
    <div class="role">👑 Admin</div>
  </div>
  <div class="sidebar-menu">
  <?php include '../includes/admin_menu.php'; ?>
  </div>
  <a class="logout-btn" href="../logout.php">🚪 Logout</a>
</div>
<div class="main">
  <div class="topbar">
    <div>
      <h1>📊 ADMIN - Dashboard</h1>
      <div class="meta">Welcome back, <?= clean($user['name']) ?> &nbsp;|&nbsp; <?= date('l, d M Y') ?></div>
    </div>
    <div class="live-clock" id="liveClock"></div>
  </div>
  <div class="content">
    <?php if($unresolvedErrors > 0): ?>
    <div class="error-alert">
      <span style="font-size:22px">⚠️</span>
      <span><strong>System Alert:</strong> <?= $unresolvedErrors ?> unresolved error(s) reported. <a href="error_logs.php" style="color:var(--accent);text-decoration:none;font-weight:700">View Errors →</a></span>
    </div>
    <?php endif; ?>
    <div class="stats-grid">
      <div class="stat-card green">
        <div class="stat-icon">💰</div>
        <div class="stat-label">Today's Sales</div>
        <div class="stat-val green">₹<?= number_format($todaySales, 2) ?></div>
      </div>
      <div class="stat-card blue">
        <div class="stat-icon">🧾</div>
        <div class="stat-label">Today's Orders</div>
        <div class="stat-val blue"><?= $todayOrders ?></div>
      </div>
      <div class="stat-card orange">
        <div class="stat-icon">⚠️</div>
        <div class="stat-label">Out of Stock</div>
        <div class="stat-val orange"><?= $lowStockCount ?></div>
      </div>
      <div class="stat-card red">
        <div class="stat-icon">❌</div>
        <div class="stat-label">Cancelled Today</div>
        <div class="stat-val red"><?= $cancelledToday ?></div>
      </div>
      <div class="stat-card gold">
        <div class="stat-icon">📦</div>
        <div class="stat-label">Active Products</div>
        <div class="stat-val gold"><?= $totalItems ?></div>
      </div>
    </div>
    <div class="row2">
      <div class="card">
        <div class="card-title">🧾 Recent Bills</div>
        <table>
          <thead><tr><th>Bill No</th><th>Total</th><th>Status</th><th>Time</th></tr></thead>
          <tbody>
            <?php foreach($recentBills as $b): ?>
            <tr>
              <td style="font-weight:700;color:var(--accent3)"><?= clean($b['bill_no']) ?></td>
              <td style="font-weight:700">₹<?= number_format($b['grand_total'],2) ?></td>
              <td><span class="status status-<?= $b['status'] ?>"><?= strtoupper($b['status']) ?></span></td>
              <td style="color:var(--muted)"><?= date('h:i A', strtotime($b['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($recentBills)): ?><tr><td colspan="4" style="text-align:center;color:var(--muted);padding:24px">No bills today</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
      <div class="card">
        <div class="card-title">🏆 Top Items Today</div>
        <table>
          <thead><tr><th>#</th><th>Item</th><th>Qty</th><th>Amount</th></tr></thead>
          <tbody>
            <?php foreach($topItems as $i => $item): ?>
            <tr>
              <td style="color:var(--gold);font-weight:800"><?= $i+1 ?></td>
              <td style="font-weight:600"><?= clean($item['item_name']) ?></td>
              <td><?= $item['total_qty'] ?></td>
              <td style="color:var(--accent4);font-weight:700">₹<?= number_format($item['total_amt'],2) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($topItems)): ?><tr><td colspan="4" style="text-align:center;color:var(--muted);padding:24px">No sales yet</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<script>
function updateClock(){
  const now = new Date();
  document.getElementById('liveClock').textContent = now.toLocaleTimeString('en-IN',{hour:'2-digit',minute:'2-digit',second:'2-digit'});
}
setInterval(updateClock, 1000); updateClock();
fetch('../api/get_settings.php').then(r=>r.json()).then(d=>{ if(d.cafe_name) document.getElementById('sidebarCafeName').textContent = d.cafe_name.toUpperCase(); });
</script>
</body>
</html>
