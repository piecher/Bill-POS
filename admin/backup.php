<?php
require_once '../includes/config.php';
requireLogin('admin');
$db = getDB();
$msg=''; $msgType='';

// Manual backup trigger
if (isset($_POST['do_backup'])) {
    $backupDir = __DIR__ . '/../backup/';
    if (!is_dir($backupDir)) mkdir($backupDir, 0755, true);
    $filename = 'backup_' . date('Ymd_His') . '.sql';
    $filepath = $backupDir . $filename;

    // Use mysqldump
    $cmd = sprintf(
        'mysqldump --host=%s --user=%s --password=%s %s > %s 2>&1',
        escapeshellarg(DB_HOST),
        escapeshellarg(DB_USER),
        escapeshellarg(DB_PASS),
        escapeshellarg(DB_NAME),
        escapeshellarg($filepath)
    );
    exec($cmd, $output, $returnCode);

    if ($returnCode === 0 && file_exists($filepath) && filesize($filepath) > 100) {
        $db->prepare("INSERT INTO backup_log (backup_file, backup_type, status) VALUES (?,?,?)")->execute([$filename,'manual','success']);
        $msg = "✅ Backup created: $filename"; $msgType='success';
    } else {
        // Fallback: PHP-based SQL dump
        $sql = "-- Cafe Billing Backup\n-- Date: " . date('Y-m-d H:i:s') . "\n\n";
        $tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        foreach($tables as $table){
            $create = $db->query("SHOW CREATE TABLE `$table`")->fetch();
            $sql .= "DROP TABLE IF EXISTS `$table`;\n";
            $sql .= $create['Create Table'] . ";\n\n";
            $rows = $db->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
            foreach($rows as $row){
                $vals = array_map(fn($v)=> $v===null?'NULL':("'".$db->quote(strval($v))."'"), $row);
                $sql .= "INSERT INTO `$table` VALUES(".implode(',',$vals).");\n";
            }
            $sql .= "\n";
        }
        file_put_contents($filepath, $sql);
        $db->prepare("INSERT INTO backup_log (backup_file, backup_type, status) VALUES (?,?,?)")->execute([$filename,'manual','success']);
        $msg = "✅ Backup created (PHP method): $filename"; $msgType='success';
    }
}

// Download backup
if (isset($_GET['download'])) {
    $file = basename($_GET['download']);
    $path = __DIR__ . '/../backup/' . $file;
    if (file_exists($path) && pathinfo($file, PATHINFO_EXTENSION) === 'sql') {
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="'.$file.'"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }
}

// List backups
$backupDir = __DIR__ . '/../backup/';
$backupFiles = [];
if (is_dir($backupDir)) {
    $files = glob($backupDir . '*.sql');
    rsort($files);
    foreach ($files as $f) {
        $backupFiles[] = ['name'=>basename($f),'size'=>filesize($f),'time'=>filemtime($f)];
    }
}

$logs = $db->query("SELECT * FROM backup_log ORDER BY created_at DESC LIMIT 20")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Backup - Admin</title>
<style>
:root {
    --bg:#f4ede4;
    --sidebar:#f1f5f9;
    --card:#fffaf4;
    --accent:#8a4b1f;
    --accent2:#946615;
    --accent3:#6b4527;
    --accent4:#356b40;
    --text:#2c221d;
    --muted:#5c4a3a;
    --border:#c2a98a;
    --red:#b3392a;
    --gold:#a9762f;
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
.content{padding:24px;max-width:900px;}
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
    top:0;
    left:0;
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

.btn{
    padding:14px 24px;
    font-size:18px;
    font-weight:700;
    border-radius:10px;
}

.btn-primary{
    background:linear-gradient(135deg,var(--accent),var(--accent2));
    color:#fff;
}

.btn-dl{
    padding:8px 16px;
    font-size:15px;
    border-radius:8px;
}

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
    line-height:1.8;
    color:var(--text);
}
table{width:100%;border-collapse:collapse;}
th{font-size:14px;color:var(--muted);text-transform:uppercase;letter-spacing:1px;padding:9px 10px;border-bottom:1px solid var(--border);text-align:left;font-weight:700;}
td{padding:13px 12px;border-bottom:1px solid rgba(48,54,61,.5);font-size:17px;}
tr:last-child td{border-bottom:none;}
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
  <div class="topbar"><h1>💾 Database Backup</h1></div>
  <div class="content">
    <?php if($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>
    <div class="card">
      <div class="card-title">⚡ Manual Backup</div>
      <div class="info-box">
        Backups are saved as <strong>.sql</strong> files inside:<br>
        <code style="color:var(--accent3)">cafe_billing/backup/</code><br><br>
        <strong>Auto Backup:</strong> Set backup time in Settings, then add a Windows Task Scheduler to call:<br>
        <code style="color:var(--accent2)">php C:\wamp64\www\cafe_billing\api\auto_backup.php</code><br><br>
        To restore: open phpMyAdmin → Import the .sql file.
      </div>
      <form method="POST">
        <input type="hidden" name="do_backup" value="1">
        <button type="submit" class="btn btn-primary">💾 Create Backup Now</button>
      </form>
    </div>
    <?php if(!empty($backupFiles)): ?>
    <div class="card">
      <div class="card-title">📂 Backup Files (<?= count($backupFiles) ?>)</div>
      <table>
        <thead><tr><th>File Name</th><th>Size</th><th>Created</th><th>Download</th></tr></thead>
        <tbody>
          <?php foreach($backupFiles as $f): ?>
          <tr>
            <td style="font-weight:600;color:var(--accent3)"><?= clean($f['name']) ?></td>
            <td><?= round($f['size']/1024,1) ?> KB</td>
            <td style="color:var(--muted)"><?= date('d/m/Y H:i', $f['time']) ?></td>
            <td><a href="?download=<?= urlencode($f['name']) ?>" class="btn btn-dl">⬇️ Download</a></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
    <div class="card">
      <div class="card-title">📋 Backup Log</div>
      <table>
        <thead><tr><th>File</th><th>Type</th><th>Status</th><th>Date</th></tr></thead>
        <tbody>
          <?php foreach($logs as $l): ?>
          <tr>
            <td><?= clean($l['backup_file']) ?></td>
            <td><?= ucfirst($l['backup_type']) ?></td>
            <td style="color:<?= $l['status']==='success'?'var(--accent4)':'var(--red)' ?>;font-weight:700"><?= strtoupper($l['status']) ?></td>
            <td style="color:var(--muted)"><?= date('d/m/Y H:i',strtotime($l['created_at'])) ?></td>
          </tr>
          <?php endforeach; ?>
          <?php if(empty($logs)): ?><tr><td colspan="4" style="text-align:center;color:var(--muted);padding:24px">No backups yet</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</body>
</html>
