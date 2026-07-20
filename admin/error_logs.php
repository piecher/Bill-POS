<?php
require_once '../includes/config.php';
requireLogin('admin');
$db = getDB();

if (isset($_POST['resolve'])) {
    $db->prepare("UPDATE error_logs SET is_resolved=1 WHERE id=?")->execute([intval($_POST['error_id'])]);
}
if (isset($_POST['resolve_all'])) {
    $db->query("UPDATE error_logs SET is_resolved=1");
}

$filter = $_GET['filter'] ?? 'unresolved';
$where = $filter === 'all' ? '' : "WHERE is_resolved=0";
$errors = $db->query("SELECT e.*, u.full_name FROM error_logs e LEFT JOIN users u ON e.user_id=u.id $where ORDER BY e.created_at DESC LIMIT 200")->fetchAll();
$unresolvedCount = $db->query("SELECT COUNT(*) FROM error_logs WHERE is_resolved=0")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Error Logs - Admin</title>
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
.nav-badge{margin-left:auto;background:var(--red);color:#fff;border-radius:10px;padding:1px 7px;font-size:11px;font-weight:700;}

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
    justify-content:space-between;
    align-items:center;
}

.topbar h1{
    font-size:26px;
    font-weight:800;
}
.content{padding:24px;}

.card{
    background:var(--card);
    border:1px solid var(--border);
    border-radius:16px;
    padding:22px;
    position:relative;
    overflow:hidden;
    box-shadow:0 8px 20px rgba(76,50,36,.08);
}

.card::before{
    content:"";
    position:absolute;
    top:0;
    left:0;
    right:0;
    height:3px;
    background:var(--gold);
}
.filter-row{display:flex;gap:10px;align-items:center;margin-bottom:18px;flex-wrap:wrap;}

.filter-btn{
    padding:10px 20px;
    border-radius:22px;
    border:1px solid var(--border);
    font-size:16px;
    font-weight:700;
    color:var(--text);
    background:#fffaf4;
}

.filter-btn.active,
.filter-btn:hover{
    background:var(--accent);
    color:#fff;
    border-color:var(--accent);
}

.btn{
    padding:12px 20px;
    font-size:16px;
    font-weight:700;
    border-radius:10px;
}

.btn-resolve{
    padding:8px 16px;
    font-size:14px;
}

.btn-resolve-all{background:rgba(86,211,100,.12);color:var(--accent4);border:1px solid rgba(86,211,100,.3);}

table{width:100%;border-collapse:collapse;}
th{font-size:14px;color:var(--muted);text-transform:uppercase;letter-spacing:1px;padding:9px 10px;border-bottom:1px solid var(--border);text-align:left;font-weight:700;}
td{padding:13px 12px;border-bottom:1px solid rgba(48,54,61,.5);font-size:16px;vertical-align:top;}
tr:last-child td{border-bottom:none;}
.error-msg{
    color:var(--red);
    font-size:15px;
    max-width:320px;
    word-break:break-word;
}
.type-badge{padding:3px 10px;border-radius:10px;font-size:11px;font-weight:700;background:rgba(255,71,87,.1);color:var(--red);}
.resolved-row td{opacity:.45;}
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
  <div class="topbar"><h1>🔴 Error Logs</h1><span style="color:var(--red);font-weight:700"><?= $unresolvedCount ?> Unresolved</span></div>
  <div class="content">
    <div class="filter-row">
      <a class="filter-btn <?= $filter==='unresolved'?'active':'' ?>" href="?filter=unresolved">🔴 Unresolved (<?= $unresolvedCount ?>)</a>
      <a class="filter-btn <?= $filter==='all'?'active':'' ?>" href="?filter=all">📋 All Logs</a>
      <?php if($unresolvedCount>0): ?>
      <form method="POST" style="margin-left:auto">
        <input type="hidden" name="resolve_all" value="1">
        <button type="submit" class="btn btn-resolve-all" onclick="return confirm('Mark all as resolved?')">✅ Resolve All</button>
      </form>
      <?php endif; ?>
    </div>
    <div class="card">
      <table>
        <thead><tr><th>#</th><th>Type</th><th>Message</th><th>Page</th><th>User</th><th>Time</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach($errors as $e): ?>
          <tr class="<?= $e['is_resolved']?'resolved-row':'' ?>">
            <td style="color:var(--muted)"><?= $e['id'] ?></td>
            <td><span class="type-badge"><?= clean($e['error_type']) ?></span></td>
            <td class="error-msg"><?= clean(substr($e['error_message'],0,200)) ?><?= strlen($e['error_message'])>200?'...':'' ?></td>
            <td style="color:var(--muted);font-size:11px"><?= clean(basename($e['page_url']??'')) ?></td>
            <td style="color:var(--accent3)"><?= clean($e['full_name']??'System') ?></td>
            <td style="color:var(--muted);white-space:nowrap"><?= date('d/m H:i', strtotime($e['created_at'])) ?></td>
            <td>
              <?php if(!$e['is_resolved']): ?>
              <form method="POST">
                <input type="hidden" name="error_id" value="<?= $e['id'] ?>">
                <input type="hidden" name="resolve" value="1">
                <button type="submit" class="btn btn-resolve">✅ Resolve</button>
              </form>
              <?php else: ?>
              <span style="color:var(--accent4);font-size:12px">✓ Resolved</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if(empty($errors)): ?><tr><td colspan="7" style="text-align:center;color:var(--muted);padding:32px">✅ No errors logged!</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</body>
</html>
