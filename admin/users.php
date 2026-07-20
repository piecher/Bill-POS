<?php
require_once '../includes/config.php';
requireLogin('admin');
$db = getDB();
$msg=''; $msgType='';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $action = $_POST['action']??'';
    if ($action==='add') {
        $uname = clean($_POST['username']??'');
        $pass  = $_POST['password']??'';
        $role  = in_array($_POST['role']??'', ['admin','cashier']) ? $_POST['role'] : 'cashier';
        $name  = clean($_POST['full_name']??'');
        if (!$uname||!$pass||!$name) { $msg='All fields required.'; $msgType='error'; }
        else {
            try {
                $stmt=$db->prepare("INSERT INTO users (username,password,role,full_name) VALUES (?,?,?,?)");
                $stmt->execute([$uname, password_hash($pass,PASSWORD_BCRYPT), $role, $name]);
                $msg='User created!'; $msgType='success';
            } catch(Exception $e){ $msg='Username already exists.'; $msgType='error'; }
        }
    } elseif($action==='toggle') {
        $db->prepare("UPDATE users SET is_active=? WHERE id=?")->execute([intval($_POST['is_active']),intval($_POST['user_id'])]);
        $msg='User status updated.'; $msgType='success';
    } elseif($action==='reset_pass') {
        $newPass=password_hash($_POST['new_pass'], PASSWORD_BCRYPT);
        $db->prepare("UPDATE users SET password=? WHERE id=?")->execute([$newPass, intval($_POST['user_id'])]);
        $msg='Password reset!'; $msgType='success';
    }
}
$users=$db->query("SELECT * FROM users ORDER BY role, full_name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>User Management - Admin</title>
<style>
:root { --bg:#f4ede4;--sidebar:#f1f5f9;--card:#fffaf4;--accent:#8a4b1f;--accent2:#946615;--accent3:#6b4527;--accent4:#356b40;--text:#2c221d;--muted:#5c4a3a;--border:#c2a98a;--red:#b3392a;--gold:#a9762f; }
*{box-sizing:border-box;margin:0;padding:0;}
body{background:var(--bg);color:var(--text);font-family:'Segoe UI',Arial,sans-serif;display:flex;min-height:100vh;font-size:18px;}
.sidebar{width:260px;height:100vh;background:var(--sidebar);border-right:1px solid var(--border);display:flex;flex-direction:column;position:fixed;left:0;top:0;z-index:100;overflow:hidden;}
.sidebar-logo{padding:24px 20px;border-bottom:1px solid var(--border);text-align:center;}
.sidebar-logo .icon{font-size:40px;}
.sidebar-logo .name{font-size:28px;font-weight:800;color:var(--gold);}
.sidebar-logo .role{font-size:14px;color:var(--red);letter-spacing:2px;text-transform:uppercase;background:rgba(138,75,31,.12);padding:3px 10px;border-radius:12px;display:inline-block;margin-top:4px;}
.nav-section{padding:16px 12px 8px;font-size:10px;color:var(--muted);letter-spacing:2px;text-transform:uppercase;font-weight:700;}
.sidebar-menu{flex:1;overflow-y:auto;overflow-x:hidden;padding-bottom:10px;}
.sidebar-menu::-webkit-scrollbar{width:6px;}
.sidebar-menu::-webkit-scrollbar-thumb{background:var(--border);border-radius:10px;}
.nav-item{display:flex;align-items:center;gap:12px;padding:12px 20px;color:#3a2e26;text-decoration:none;border-radius:10px;margin:2px 8px;font-size:18px;font-weight:700;transition:.2s;cursor:pointer;}
.nav-item:hover{background:var(--accent);color:#fffaf4;}
.nav-item.active{background:#5a4030;border-left:3px solid var(--gold);padding-left:17px;color:#ffe9c7;}
.nav-item .icon{font-size:18px;min-width:22px;}
.logout-btn{margin:auto 12px 20px;display:flex;align-items:center;gap:10px;padding:12px 16px;background:rgba(248,81,73,.1);color:var(--red);border:1px solid rgba(248,81,73,.25);border-radius:10px;cursor:pointer;font-size:18px;font-weight:600;text-decoration:none;}
.main{margin-left:260px;flex:1;}
.topbar{padding:16px 28px;background:var(--sidebar);border-bottom:1px solid var(--border);}
.topbar h1{font-size:22px;font-weight:800;}
.content{padding:24px;}
.card{background:var(--card);border:1px solid var(--border);border-radius:16px;padding:24px;margin-bottom:24px;}
.card-title{font-size:22px;font-weight:800;margin-bottom:20px;}
.form-row{display:grid;grid-template-columns:1fr 1fr 1fr 1fr auto;gap:14px;align-items:end;}
.form-group{display:flex;flex-direction:column;gap:6px;}
.form-group label{font-size:14px;color:var(--muted);text-transform:uppercase;letter-spacing:1px;font-weight:600;}
.form-group input,.form-group select{padding:12px 14px;background:rgba(255,255,255,.06);border:1.5px solid var(--border);border-radius:10px;color:var(--text);font-size:16px;outline:none;}
.btn{padding:12px 20px;border-radius:10px;border:none;cursor:pointer;font-size:14px;font-weight:700;}
.btn-primary{background:linear-gradient(135deg,var(--accent),var(--accent2));color:#fff;}
.btn-sm{padding:7px 14px;font-size:13px;}
.btn-toggle-off{background:rgba(248,81,73,.12);color:var(--red);border:1px solid rgba(248,81,73,.25);}
.btn-toggle-on{background:rgba(86,211,100,.12);color:var(--accent4);border:1px solid rgba(86,211,100,.25);}
.btn-reset{background:rgba(121,192,255,.15);color:var(--accent3);border:1px solid rgba(121,192,255,.3);}
table{width:100%;border-collapse:collapse;}
th{font-size:14px;color:var(--muted);text-transform:uppercase;letter-spacing:1px;padding:10px 12px;border-bottom:1px solid var(--border);text-align:left;font-weight:700;}
td{padding:13px 12px;border-bottom:1px solid rgba(48,54,61,.5);font-size:16px;}
tr:last-child td{border-bottom:none;}
.alert{padding:12px 18px;border-radius:10px;margin-bottom:18px;font-size:14px;font-weight:600;}
.alert-success{background:rgba(86,211,100,.12);border:1px solid rgba(86,211,100,.3);color:var(--accent4);}
.alert-error{background:rgba(248,81,73,.12);border:1px solid rgba(248,81,73,.3);color:var(--red);}
.badge-role{padding:3px 10px;border-radius:12px;font-size:12px;font-weight:700;}
.badge-admin{background:rgba(179,57,42,.15);color:var(--red);}
.badge-cashier{background:rgba(53,107,64,.12);color:var(--accent4);}
.badge-active{background:rgba(86,211,100,.15);color:var(--accent4);padding:3px 10px;border-radius:12px;font-size:12px;font-weight:700;}
.badge-inactive{background:rgba(248,81,73,.12);color:var(--red);padding:3px 10px;border-radius:12px;font-size:12px;font-weight:700;}
</style>
</head>
<body>
<div class="sidebar">
  <div class="sidebar-logo"><div class="icon">🏪</div><div class="name">SHOP</div><div class="role">👑 Admin</div></div>
  <div class="sidebar-menu"><?php include '../includes/admin_menu.php'; ?></div>
  <a class="logout-btn" href="../logout.php">🚪 Logout</a>
</div>
<div class="main">
  <div class="topbar"><h1>👥 User Management</h1></div>
  <div class="content">
    <?php if($msg): ?><div class="alert alert-<?= $msgType ?>"> <?= $msgType==='success'?'✅':'⚠️' ?> <?= $msg ?></div><?php endif; ?>
    <div class="card">
      <div class="card-title">➕ Add User</div>
      <form method="POST">
        <input type="hidden" name="action" value="add">
        <div class="form-row">
          <div class="form-group"><label>Username*</label><input type="text" name="username" placeholder="e.g. cashier3" required></div>
          <div class="form-group"><label>Full Name*</label><input type="text" name="full_name" placeholder="e.g. Ravi Kumar" required></div>
          <div class="form-group"><label>Password*</label><input type="text" name="password" placeholder="Set a password" required></div>
          <div class="form-group"><label>Role*</label>
            <select name="role" required>
              <option value="cashier">Cashier</option>
              <option value="admin">Admin</option>
            </select>
          </div>
          <button type="submit" class="btn btn-primary">➕ ADD</button>
        </div>
      </form>
    </div>
    <div class="card">
      <div class="card-title">📋 All Users</div>
      <table>
        <thead><tr><th>Username</th><th>Full Name</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach($users as $u): ?>
          <tr>
            <td style="font-weight:700"><?= clean($u['username']) ?></td>
            <td><?= clean($u['full_name']) ?></td>
            <td><span class="badge-role badge-<?= $u['role'] ?>"><?= strtoupper($u['role']) ?></span></td>
            <td><?php if($u['is_active']): ?><span class="badge-active">● ACTIVE</span><?php else: ?><span class="badge-inactive">● INACTIVE</span><?php endif; ?></td>
            <td style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
              <form method="POST" style="display:inline">
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                <input type="hidden" name="is_active" value="<?= $u['is_active'] ? 0 : 1 ?>">
                <button type="submit" class="btn btn-sm <?= $u['is_active'] ? 'btn-toggle-off' : 'btn-toggle-on' ?>"><?= $u['is_active'] ? '🔴 Deactivate' : '🟢 Activate' ?></button>
              </form>
              <button type="button" class="btn btn-sm btn-reset" onclick="openReset(<?= $u['id'] ?>,'<?= addslashes(clean($u['full_name'])) ?>')">🔑 Reset Password</button>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<div id="resetModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);align-items:center;justify-content:center;z-index:1000;">
  <div style="background:var(--card);border:1px solid var(--border);border-radius:16px;padding:28px;width:100%;max-width:400px;">
    <h3 style="margin-bottom:16px">Reset Password — <span id="resetName"></span></h3>
    <form method="POST">
      <input type="hidden" name="action" value="reset_pass">
      <input type="hidden" name="user_id" id="resetUserId">
      <input type="text" name="new_pass" placeholder="New password" required style="width:100%;padding:12px;border-radius:10px;border:1.5px solid var(--border);margin-bottom:16px;font-size:16px">
      <div style="display:flex;gap:10px">
        <button type="submit" class="btn btn-primary" style="flex:1">Save</button>
        <button type="button" class="btn" style="flex:1;background:#e7e0d6" onclick="document.getElementById('resetModal').style.display='none'">Cancel</button>
      </div>
    </form>
  </div>
</div>
<script>
function openReset(id,name){
  document.getElementById('resetUserId').value = id;
  document.getElementById('resetName').textContent = name;
  document.getElementById('resetModal').style.display = 'flex';
}
</script>
</body>
</html>
