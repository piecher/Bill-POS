<?php
require_once '../includes/config.php';
requireLogin('admin');
$db = getDB();
$msg=''; $msgType='';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $keys = ['cafe_name','cafe_slogan','cafe_address','cafe_mobile','backup_time'];
    foreach ($keys as $k) {
        if (isset($_POST[$k])) {
            $val = clean($_POST[$k]);
            $stmt = $db->prepare("INSERT INTO settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=?");
            $stmt->execute([$k,$val,$val]);
        }
    }
    $msg='Settings saved!'; $msgType='success';
}

$settings = [];
$rows = $db->query("SELECT setting_key,setting_value FROM settings")->fetchAll();
foreach($rows as $r) $settings[$r['setting_key']] = $r['setting_value'];
$s = fn($k) => htmlspecialchars($settings[$k] ?? '', ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Settings - Admin</title>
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
}

.topbar h1{
    font-size:26px;
    font-weight:800;
}
.content{padding:24px;max-width:760px;}
.card{
    background:var(--card);
    border:1px solid var(--border);
    border-radius:16px;
    padding:24px;
    margin-bottom:20px;
    position:relative;
    overflow:hidden;
    box-shadow:0 8px 20px rgba(76,50,36,.08);
    transition:.2s;
}

.card::before{
    content:"";
    position:absolute;
    left:0;
    top:0;
    right:0;
    height:3px;
    background:var(--gold);
}

.card:hover{
    transform:translateY(-3px);
    box-shadow:0 12px 30px rgba(0,0,0,.12);
}
.card-title{
    font-size:24px;
    font-weight:800;
    color:var(--text);
    margin-bottom:20px;
}

.fg{display:flex;flex-direction:column;gap:7px;margin-bottom:16px;}
.fg label{
    font-size:15px;
    font-weight:700;
}

.fg input,
.fg select{
    padding:14px 16px;
    font-size:17px;
    border-radius:10px;
}
.fg input:focus{border-color:var(--accent);}
.fg .hint{
    font-size:14px;
    color:var(--muted);
}
.btn{
    padding:14px 26px;
    font-size:18px;
    font-weight:700;
    border-radius:10px;
}
.btn-primary{background:linear-gradient(135deg,var(--accent),var(--accent2));color:#fff;}
.btn-primary:hover{opacity:.85;}
.alert{
    padding:16px 20px;
    border-radius:12px;
    font-size:17px;
    font-weight:700;
}
.alert-success{background:rgba(86,211,100,.12);border:1px solid rgba(86,211,100,.3);color:var(--accent4);}
.info-box{
    background:#fcf7ef;
    border:1px solid var(--border);
    border-left:4px solid var(--gold);
    border-radius:12px;
    padding:18px;
    font-size:16px;
    line-height:1.7;
    color:var(--text);
}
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
  <div class="topbar"><h1>⚙️ System Settings</h1></div>
  <div class="content">
    <?php if($msg): ?><div class="alert alert-success">✅ <?= $msg ?></div><?php endif; ?>
    <form method="POST">
      <div class="card">
        <div class="card-title">🏪 Shop Information</div>
        <div class="fg"><label>Shop Name</label><input type="text" name="cafe_name" value="<?= $s('cafe_name') ?>" placeholder="My Mobile Shop"></div>
        <div class="fg"><label>Slogan / Tagline</label><input type="text" name="cafe_slogan" value="<?= $s('cafe_slogan') ?>" placeholder="Good Food, Good Mood"></div>
        <div class="fg"><label>Address</label><input type="text" name="cafe_address" value="<?= $s('cafe_address') ?>" placeholder="123 Street, City"></div>
        <div class="fg"><label>Mobile / Phone</label><input type="text" name="cafe_mobile" value="<?= $s('cafe_mobile') ?>" placeholder="+91 9876543210"></div>
      </div>
      <div class="card">
        <div class="card-title">💾 Backup Settings</div>
        <div class="fg">
          <label>Auto Backup Time (HH:MM)</label>
          <input type="time" name="backup_time" value="<?= $s('backup_time')?:'23:00' ?>">
          <span class="hint">Daily backup runs at this time (requires cron job setup)</span>
        </div>
      </div>
      <button type="submit" class="btn btn-primary">💾 Save All Settings</button>
    </form>
  </div>
</div>
</body>
</html>
