<?php
// admin/expenses.php
require_once '../includes/config.php';
requireLogin('admin');
$db = getDB();
$msg=''; $msgType='';

// ---------- POST HANDLERS ----------
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_category') {
        $name = clean($_POST['category_name'] ?? '');
        if (!$name) { $msg='Category name is required.'; $msgType='error'; }
        else {
            $chk = $db->prepare("SELECT id FROM expense_categories WHERE category_name=?");
            $chk->execute([$name]);
            if ($chk->fetch()) { $msg='This category already exists.'; $msgType='error'; }
            else {
                $db->prepare("INSERT INTO expense_categories (category_name) VALUES (?)")->execute([$name]);
                $msg='Expense category added successfully!'; $msgType='success';
            }
        }
    } elseif ($action === 'toggle_category') {
        $db->prepare("UPDATE expense_categories SET is_active=? WHERE id=?")->execute([intval($_POST['is_active']), intval($_POST['cat_id'])]);
        $msg='Category status updated.'; $msgType='success';
    } elseif ($action === 'delete_category') {
        $catId = intval($_POST['cat_id']);
        $used = $db->prepare("SELECT COUNT(*) FROM expenses WHERE category_id=?");
        $used->execute([$catId]);
        if ($used->fetchColumn() > 0) { $msg='Cannot delete: this category has expense entries. Deactivate it instead.'; $msgType='error'; }
        else {
            $db->prepare("DELETE FROM expense_categories WHERE id=?")->execute([$catId]);
            $msg='Category deleted.'; $msgType='success';
        }
    } elseif ($action === 'add_expense') {
        $catId = intval($_POST['category_id'] ?? 0);
        $amount = floatval($_POST['amount'] ?? 0);
        $edate = $_POST['expense_date'] ?? date('Y-m-d');
        $remarks = clean($_POST['remarks'] ?? '');
        if (!$catId || $amount <= 0) { $msg='Select category and enter a valid amount.'; $msgType='error'; }
        else {
            $cat = $db->prepare("SELECT category_name FROM expense_categories WHERE id=?");
            $cat->execute([$catId]);
            $catName = $cat->fetchColumn();
            if (!$catName) { $msg='Category not found.'; $msgType='error'; }
            else {
                $stmt = $db->prepare("INSERT INTO expenses (category_id,category_name,amount,expense_date,remarks) VALUES (?,?,?,?,?)");
                $stmt->execute([$catId,$catName,$amount,$edate,$remarks]);
                $msg='Expense entry saved under '.$catName.'!'; $msgType='success';
            }
        }
    } elseif ($action === 'delete_expense') {
        $db->prepare("DELETE FROM expenses WHERE id=?")->execute([intval($_POST['exp_id'])]);
        $msg='Expense entry deleted.'; $msgType='success';
    }
}

// ---------- EXPORTS ----------
if (isset($_GET['export'])) {
    $ex = $_GET['export'];
    if ($ex === 'cat_excel') {
        $categories = $db->query("SELECT * FROM expense_categories ORDER BY is_active DESC, category_name")->fetchAll();
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="expense_categories_'.date('Ymd').'.xls"');
        echo "<table border='1'><tr><th>Sno</th><th>Category</th><th>Status</th></tr>";
        foreach ($categories as $i=>$c) {
            echo "<tr><td>".($i+1)."</td><td>{$c['category_name']}</td><td>".($c['is_active']?'Active':'Inactive')."</td></tr>";
        }
        echo "</table>"; exit;
    }
    if ($ex === 'exp_excel') {
        $from = $_GET['from'] ?? date('Y-m-01'); $to = $_GET['to'] ?? date('Y-m-d');
        $stmt = $db->prepare("SELECT * FROM expenses WHERE expense_date BETWEEN ? AND ? ORDER BY expense_date DESC, id DESC");
        $stmt->execute([$from,$to]);
        $rows = $stmt->fetchAll();
        $total = array_sum(array_column($rows,'amount'));
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="expense_report_'.$from.'_to_'.$to.'.xls"');
        echo "<table border='1'><tr><th>Sno</th><th>Category</th><th>Amount</th><th>Date</th><th>Remarks</th></tr>";
        foreach ($rows as $i=>$r) {
            echo "<tr><td>".($i+1)."</td><td>{$r['category_name']}</td><td>{$r['amount']}</td><td>{$r['expense_date']}</td><td>{$r['remarks']}</td></tr>";
        }
        echo "<tr><td colspan='2'><b>TOTAL</b></td><td><b>$total</b></td><td colspan='2'></td></tr>";
        echo "</table>"; exit;
    }
    if ($ex === 'cat_pdf' || $ex === 'exp_pdf') {
        $cafeName = getSetting('cafe_name'); $cafeAddress = getSetting('cafe_address'); $cafeMobile = getSetting('cafe_mobile');
        if ($ex === 'cat_pdf') {
            $rows = $db->query("SELECT * FROM expense_categories ORDER BY is_active DESC, category_name")->fetchAll();
            $title = 'EXPENSE CATEGORY LIST';
        } else {
            $from = $_GET['from'] ?? date('Y-m-01'); $to = $_GET['to'] ?? date('Y-m-d');
            $stmt = $db->prepare("SELECT * FROM expenses WHERE expense_date BETWEEN ? AND ? ORDER BY expense_date DESC, id DESC");
            $stmt->execute([$from,$to]);
            $rows = $stmt->fetchAll();
            $title = 'EXPENSE REPORT ('.date('d M Y',strtotime($from)).' - '.date('d M Y',strtotime($to)).')';
        }
        ?>
        <!DOCTYPE html><html><head><meta charset="UTF-8"><title><?= $title ?></title>
        <style>
        *{box-sizing:border-box;margin:0;padding:0;}body{font-family:Arial,sans-serif;font-size:12px;color:#111;background:#fff;padding:24px;}
        .header{text-align:center;margin-bottom:18px;border-bottom:2px solid #333;padding-bottom:12px;}
        .header h1{font-size:20px;font-weight:900;}.header p{font-size:11px;color:#777;}
        .report-title{font-size:15px;font-weight:800;text-align:center;margin:12px 0;background:#f0f0f0;padding:8px;border-radius:4px;}
        table{width:100%;border-collapse:collapse;margin-bottom:14px;}th{background:#222;color:#fff;padding:7px;font-size:10px;text-align:left;}
        td{padding:6px 7px;border-bottom:1px solid #eee;font-size:11px;}tr:nth-child(even) td{background:#fafafa;}
        @media print{.no-print{display:none;}}
        </style></head><body>
        <div class="no-print" style="margin-bottom:14px">
          <button onclick="window.print()" style="padding:10px 22px;background:#222;color:#fff;border:none;border-radius:8px;font-weight:700;cursor:pointer">🖨️ Print / Save PDF</button>
        </div>
        <div class="header"><h1>🏪 <?= clean($cafeName) ?></h1><p><?= clean($cafeAddress) ?> | <?= clean($cafeMobile) ?></p></div>
        <div class="report-title"><?= $title ?></div>
        <?php if($ex==='cat_pdf'): ?>
        <table><thead><tr><th>Sno</th><th>Category</th><th>Status</th></tr></thead><tbody>
        <?php foreach($rows as $i=>$c): ?>
        <tr><td><?= $i+1 ?></td><td><?= clean($c['category_name']) ?></td><td><?= $c['is_active']?'Active':'Inactive' ?></td></tr>
        <?php endforeach; ?>
        </tbody></table>
        <?php else: $total=array_sum(array_column($rows,'amount')); ?>
        <table><thead><tr><th>Sno</th><th>Category</th><th>Amount</th><th>Date</th><th>Remarks</th></tr></thead><tbody>
        <?php foreach($rows as $i=>$r): ?>
        <tr><td><?= $i+1 ?></td><td><?= clean($r['category_name']) ?></td><td>₹<?= number_format($r['amount'],2) ?></td><td><?= date('d/m/Y',strtotime($r['expense_date'])) ?></td><td><?= clean($r['remarks']) ?></td></tr>
        <?php endforeach; ?>
        <tr style="font-weight:800;background:#f0f0f0"><td colspan="2">TOTAL</td><td>₹<?= number_format($total,2) ?></td><td colspan="2"><?= count($rows) ?> entries</td></tr>
        </tbody></table>
        <?php endif; ?>
        <div style="text-align:center;font-size:10px;color:#aaa;margin-top:20px;border-top:1px solid #eee;padding-top:8px">Generated by Cafe Billing System | <?= date('d/m/Y H:i:s') ?></div>
        <script>window.onload=function(){setTimeout(()=>window.print(),700);}</script>
        </body></html>
        <?php exit;
    }
}

// ---------- DATA FOR PAGE ----------
$categories = $db->query("SELECT * FROM expense_categories ORDER BY is_active DESC, category_name ASC")->fetchAll();
$activeCategories = array_filter($categories, fn($c)=>$c['is_active']==1);

$expFrom = $_GET['efrom'] ?? date('Y-m-01');
$expTo   = $_GET['eto']   ?? date('Y-m-d');
$expStmt = $db->prepare("SELECT * FROM expenses WHERE expense_date BETWEEN ? AND ? ORDER BY expense_date DESC, id DESC");
$expStmt->execute([$expFrom,$expTo]);
$expenses = $expStmt->fetchAll();
$totalExpense = array_sum(array_column($expenses,'amount'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Expenses - Admin</title>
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
.topbar{padding:16px 28px;background:#f8f1e8;border-bottom:1px solid var(--border);display:flex;align-items:center;}
.topbar h1{font-size:26px;font-weight:800;}
.content{padding:24px;}
.two-col{display:grid;grid-template-columns:1fr 1fr;gap:22px;align-items:start;}
@media(max-width:1150px){.two-col{grid-template-columns:1fr;}}
.card{background:var(--card);border:1px solid var(--border);border-radius:16px;padding:22px;margin-bottom:20px;position:relative;overflow:hidden;box-shadow:0 8px 20px rgba(76,50,36,.08);transition:.2s;}
.card::before{content:"";position:absolute;left:0;right:0;top:0;height:3px;background:var(--gold);}
.card:hover{transform:translateY(-3px);box-shadow:0 12px 30px rgba(0,0,0,.12);}
.card-title{font-size:20px;font-weight:800;margin-bottom:16px;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;}
.form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;}
.fg{display:flex;flex-direction:column;gap:6px;}
.fg label{font-size:13px;color:var(--muted);text-transform:uppercase;letter-spacing:1px;font-weight:600;}
.fg input,.fg select,.fg textarea{padding:11px 13px;background:rgba(255,255,255,.06);border:1.5px solid var(--border);border-radius:10px;color:var(--text);font-size:15px;outline:none;}
.fg input:focus,.fg select:focus{border-color:var(--accent);}
.btn{padding:11px 20px;border-radius:10px;border:none;cursor:pointer;font-size:14px;font-weight:700;transition:.2s;text-decoration:none;display:inline-block;}
.btn-primary{background:linear-gradient(135deg,var(--accent),var(--accent2));color:#fff;}
.btn-excel{background:rgba(86,211,100,.15);color:var(--accent4);border:1px solid rgba(86,211,100,.3);}
.btn-pdf{background:rgba(248,81,73,.12);color:var(--red);border:1px solid rgba(248,81,73,.25);}
.btn-sm{padding:7px 13px;font-size:12px;}
.btn-toggle-off{background:rgba(248,81,73,.12);color:var(--red);border:1px solid rgba(248,81,73,.25);}
.btn-toggle-on{background:rgba(86,211,100,.12);color:var(--accent4);border:1px solid rgba(86,211,100,.25);}
.btn-del{background:rgba(248,81,73,.12);color:var(--red);border:1px solid rgba(248,81,73,.25);}
.alert{padding:12px 18px;border-radius:10px;margin-bottom:18px;font-size:14px;font-weight:600;}
.alert-success{background:rgba(86,211,100,.12);border:1px solid rgba(86,211,100,.3);color:var(--accent4);}
.alert-error{background:rgba(248,81,73,.12);border:1px solid rgba(248,81,73,.3);color:var(--red);}
table{width:100%;border-collapse:collapse;}
th{font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:1px;padding:8px 8px;border-bottom:1px solid var(--border);text-align:left;font-weight:700;}
td{padding:9px 8px;border-bottom:1px solid rgba(48,54,61,.5);font-size:14px;}
tr:last-child td{border-bottom:none;}tr:hover td{background:rgba(255,255,255,.02);}
.badge-active{background:rgba(86,211,100,.15);color:var(--accent4);padding:3px 9px;border-radius:12px;font-size:11px;font-weight:700;}
.badge-inactive{background:rgba(248,81,73,.12);color:var(--red);padding:3px 9px;border-radius:12px;font-size:11px;font-weight:700;}
.export-row{display:flex;gap:8px;}
.cat-info-box{background:#fcf7ef;border:1px solid var(--border);border-left:4px solid var(--gold);border-radius:10px;padding:12px 14px;font-size:14px;margin-top:4px;display:none;}
.cat-info-box.show{display:block;}
.tbl-wrap{overflow-x:auto;max-height:340px;overflow-y:auto;}
.filter-row{display:flex;gap:10px;align-items:end;flex-wrap:wrap;margin-bottom:14px;}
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
  <div class="topbar"><h1>💰 Expenses</h1></div>
  <div class="content">
    <?php if($msg): ?><div class="alert alert-<?= $msgType ?>"> <?= $msgType==='success'?'✅':'⚠️' ?> <?= $msg ?></div><?php endif; ?>

    <div class="two-col">
      <!-- LEFT COLUMN: EXPENSE CATEGORY -->
      <div>
        <div class="card">
          <div class="card-title">➕ Expense Category</div>
          <form method="POST">
            <input type="hidden" name="action" value="add_category">
            <div class="form-grid">
              <div class="fg" style="grid-column:1/-1"><label>Category Name*</label><input type="text" name="category_name" placeholder="e.g. Electricity Bill / Rent / Maintenance" required></div>
            </div>
            <div style="margin-top:14px"><button type="submit" class="btn btn-primary">💾 Save Category</button></div>
          </form>
        </div>

        <div class="card">
          <div class="card-title">
            📋 Category List (<?= count($categories) ?>)
            <div class="export-row">
              <a href="?export=cat_excel" class="btn btn-excel btn-sm">📊 Excel</a>
              <a href="?export=cat_pdf" class="btn btn-pdf btn-sm" target="_blank">📄 PDF</a>
            </div>
          </div>
          <div class="tbl-wrap">
          <table>
            <thead><tr><th>Sno</th><th>Category</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              <?php foreach($categories as $i=>$c): ?>
              <tr>
                <td style="color:var(--muted)"><?= $i+1 ?></td>
                <td style="font-weight:700"><?= clean($c['category_name']) ?></td>
                <td><?php if($c['is_active']): ?><span class="badge-active">ACTIVE</span><?php else: ?><span class="badge-inactive">INACTIVE</span><?php endif; ?></td>
                <td style="display:flex;gap:6px;flex-wrap:wrap">
                  <form method="POST" style="display:inline">
                    <input type="hidden" name="action" value="toggle_category">
                    <input type="hidden" name="cat_id" value="<?= $c['id'] ?>">
                    <input type="hidden" name="is_active" value="<?= $c['is_active']?0:1 ?>">
                    <button type="submit" class="btn btn-sm <?= $c['is_active']?'btn-toggle-off':'btn-toggle-on' ?>"><?= $c['is_active']?'🔴 Off':'🟢 On' ?></button>
                  </form>
                  <form method="POST" style="display:inline" onsubmit="return confirm('Delete this category permanently?')">
                    <input type="hidden" name="action" value="delete_category">
                    <input type="hidden" name="cat_id" value="<?= $c['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-del">🗑️</button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if(empty($categories)): ?><tr><td colspan="4" style="text-align:center;color:var(--muted);padding:24px">No expense categories added yet</td></tr><?php endif; ?>
            </tbody>
          </table>
          </div>
        </div>
      </div>

      <!-- RIGHT COLUMN: EXPENSE ENTRY -->
      <div>
        <div class="card">
          <div class="card-title">🧾 Expense Entry</div>
          <form method="POST">
            <input type="hidden" name="action" value="add_expense">
            <div class="form-grid">
              <div class="fg" style="grid-column:1/-1">
                <label>Expense Category*</label>
                <select name="category_id" id="catSelect" required onchange="fillCatInfo()">
                  <option value="">-- Choose Category --</option>
                  <?php foreach($activeCategories as $c): ?>
                  <option value="<?= $c['id'] ?>"><?= clean($c['category_name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="fg"><label>Amount (₹)*</label><input type="number" name="amount" id="expAmount" step="0.01" min="0.01" placeholder="0.00" required></div>
              <div class="fg"><label>Expense Date*</label><input type="date" name="expense_date" id="expDate" value="<?= date('Y-m-d') ?>" required></div>
              <div class="fg" style="grid-column:1/-1"><label>Remarks</label><input type="text" name="remarks" placeholder="e.g. July month electricity bill"></div>
            </div>
            <div class="cat-info-box" id="catInfoBox"></div>
            <div style="margin-top:14px"><button type="submit" class="btn btn-primary">💾 Save Expense Entry</button></div>
          </form>
        </div>

        <div class="card">
          <div class="card-title">📋 Expense Entry List</div>
          <form method="GET" class="filter-row">
            <div class="fg"><label>From</label><input type="date" name="efrom" value="<?= $expFrom ?>"></div>
            <div class="fg"><label>To</label><input type="date" name="eto" value="<?= $expTo ?>"></div>
            <button type="submit" class="btn btn-primary">🔍 Filter</button>
            <a href="?export=exp_excel&from=<?= $expFrom ?>&to=<?= $expTo ?>" class="btn btn-excel">📊 Excel</a>
            <a href="?export=exp_pdf&from=<?= $expFrom ?>&to=<?= $expTo ?>" class="btn btn-pdf" target="_blank">📄 PDF</a>
          </form>
          <div style="font-size:14px;color:var(--muted);margin-bottom:10px">Total Expense: <strong style="color:var(--red)">₹<?= number_format($totalExpense,2) ?></strong> (<?= count($expenses) ?> entries)</div>
          <div class="tbl-wrap">
          <table>
            <thead><tr><th>Sno</th><th>Category</th><th>Amount</th><th>Date</th><th>Remarks</th><th></th></tr></thead>
            <tbody>
              <?php foreach($expenses as $i=>$e): ?>
              <tr>
                <td style="color:var(--muted)"><?= $i+1 ?></td>
                <td style="font-weight:700"><?= clean($e['category_name']) ?></td>
                <td style="font-weight:700;color:var(--red)">₹<?= number_format($e['amount'],2) ?></td>
                <td><?= date('d/m/Y',strtotime($e['expense_date'])) ?></td>
                <td style="color:var(--muted)"><?= clean($e['remarks']) ?></td>
                <td>
                  <form method="POST" onsubmit="return confirm('Delete this expense entry?')">
                    <input type="hidden" name="action" value="delete_expense">
                    <input type="hidden" name="exp_id" value="<?= $e['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-del">🗑️</button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if(empty($expenses)): ?><tr><td colspan="6" style="text-align:center;color:var(--muted);padding:24px">No expense entries for this period</td></tr><?php endif; ?>
            </tbody>
          </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
function fillCatInfo(){
  const sel = document.getElementById('catSelect');
  const opt = sel.options[sel.selectedIndex];
  const box = document.getElementById('catInfoBox');
  if(!opt.value){ box.classList.remove('show'); return; }
  document.getElementById('expDate').value = new Date().toISOString().split('T')[0];
  box.innerHTML = '📁 Category selected: <strong>'+opt.text+'</strong>';
  box.classList.add('show');
}
</script>
</body>
</html>
