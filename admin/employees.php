<?php
// admin/employees.php
require_once '../includes/config.php';
requireLogin('admin');
$db = getDB();
$msg=''; $msgType='';

// ---------- POST HANDLERS ----------
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_emp') {
        $name = clean($_POST['emp_name'] ?? '');
        $desig = clean($_POST['designation'] ?? '');
        $salary = floatval($_POST['salary'] ?? 0);
        $jdate = $_POST['joining_date'] ?? date('Y-m-d');
        if (!$name || !$desig || $salary <= 0) { $msg='All employee fields are required.'; $msgType='error'; }
        else {
            $stmt = $db->prepare("INSERT INTO employees (emp_name,designation,salary,joining_date) VALUES (?,?,?,?)");
            $stmt->execute([$name,$desig,$salary,$jdate]);
            $msg='Employee added successfully!'; $msgType='success';
        }
    } elseif ($action === 'toggle_emp') {
        $db->prepare("UPDATE employees SET is_active=? WHERE id=?")->execute([intval($_POST['is_active']), intval($_POST['emp_id'])]);
        $msg='Employee status updated.'; $msgType='success';
    } elseif ($action === 'delete_emp') {
        $db->prepare("DELETE FROM employees WHERE id=?")->execute([intval($_POST['emp_id'])]);
        $msg='Employee deleted.'; $msgType='success';
    } elseif ($action === 'add_salary') {
        $empId = intval($_POST['emp_id'] ?? 0);
        $basic = floatval($_POST['basic_salary'] ?? 0);
        $paid  = floatval($_POST['paid_amount'] ?? 0);
        $pdate = $_POST['payment_date'] ?? date('Y-m-d');
        $remarks = clean($_POST['remarks'] ?? '');
        if (!$empId || $paid <= 0) { $msg='Select employee and enter a valid paid amount.'; $msgType='error'; }
        else {
            $emp = $db->prepare("SELECT emp_name FROM employees WHERE id=?");
            $emp->execute([$empId]);
            $empName = $emp->fetchColumn();
            if (!$empName) { $msg='Employee not found.'; $msgType='error'; }
            else {
                $stmt = $db->prepare("INSERT INTO salary_payments (emp_id,emp_name,basic_salary,paid_amount,payment_date,remarks) VALUES (?,?,?,?,?,?)");
                $stmt->execute([$empId,$empName,$basic,$paid,$pdate,$remarks]);
                $msg='Salary entry saved for '.$empName.'!'; $msgType='success';
            }
        }
    } elseif ($action === 'delete_salary') {
        $db->prepare("DELETE FROM salary_payments WHERE id=?")->execute([intval($_POST['salary_id'])]);
        $msg='Salary entry deleted.'; $msgType='success';
    }
}

// ---------- EXPORTS ----------
if (isset($_GET['export'])) {
    $ex = $_GET['export'];
    if ($ex === 'emp_excel') {
        $employees = $db->query("SELECT * FROM employees ORDER BY is_active DESC, emp_name")->fetchAll();
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="employees_'.date('Ymd').'.xls"');
        echo "<table border='1'><tr><th>Sno</th><th>Name</th><th>Designation</th><th>Salary</th><th>Joining Date</th><th>Status</th></tr>";
        foreach ($employees as $i=>$e) {
            echo "<tr><td>".($i+1)."</td><td>{$e['emp_name']}</td><td>{$e['designation']}</td><td>{$e['salary']}</td><td>{$e['joining_date']}</td><td>".($e['is_active']?'Active':'Inactive')."</td></tr>";
        }
        echo "</table>"; exit;
    }
    if ($ex === 'sal_excel') {
        $from = $_GET['from'] ?? date('Y-m-01'); $to = $_GET['to'] ?? date('Y-m-d');
        $stmt = $db->prepare("SELECT * FROM salary_payments WHERE payment_date BETWEEN ? AND ? ORDER BY payment_date DESC");
        $stmt->execute([$from,$to]);
        $rows = $stmt->fetchAll();
        $total = array_sum(array_column($rows,'paid_amount'));
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="salary_report_'.$from.'_to_'.$to.'.xls"');
        echo "<table border='1'><tr><th>Sno</th><th>Employee</th><th>Basic Salary</th><th>Paid Amount</th><th>Date</th><th>Remarks</th></tr>";
        foreach ($rows as $i=>$r) {
            echo "<tr><td>".($i+1)."</td><td>{$r['emp_name']}</td><td>{$r['basic_salary']}</td><td>{$r['paid_amount']}</td><td>{$r['payment_date']}</td><td>{$r['remarks']}</td></tr>";
        }
        echo "<tr><td colspan='3'><b>TOTAL</b></td><td><b>$total</b></td><td colspan='2'></td></tr>";
        echo "</table>"; exit;
    }
    if ($ex === 'emp_pdf' || $ex === 'sal_pdf') {
        $cafeName = getSetting('cafe_name'); $cafeAddress = getSetting('cafe_address'); $cafeMobile = getSetting('cafe_mobile');
        if ($ex === 'emp_pdf') {
            $rows = $db->query("SELECT * FROM employees ORDER BY is_active DESC, emp_name")->fetchAll();
            $title = 'EMPLOYEE LIST';
        } else {
            $from = $_GET['from'] ?? date('Y-m-01'); $to = $_GET['to'] ?? date('Y-m-d');
            $stmt = $db->prepare("SELECT * FROM salary_payments WHERE payment_date BETWEEN ? AND ? ORDER BY payment_date DESC");
            $stmt->execute([$from,$to]);
            $rows = $stmt->fetchAll();
            $title = 'SALARY REPORT ('.date('d M Y',strtotime($from)).' - '.date('d M Y',strtotime($to)).')';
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
        <?php if($ex==='emp_pdf'): ?>
        <table><thead><tr><th>Sno</th><th>Name</th><th>Designation</th><th>Salary</th><th>Joining Date</th><th>Status</th></tr></thead><tbody>
        <?php foreach($rows as $i=>$e): ?>
        <tr><td><?= $i+1 ?></td><td><?= clean($e['emp_name']) ?></td><td><?= clean($e['designation']) ?></td><td>₹<?= number_format($e['salary'],2) ?></td><td><?= date('d/m/Y',strtotime($e['joining_date'])) ?></td><td><?= $e['is_active']?'Active':'Inactive' ?></td></tr>
        <?php endforeach; ?>
        </tbody></table>
        <?php else: $total=array_sum(array_column($rows,'paid_amount')); ?>
        <table><thead><tr><th>Sno</th><th>Employee</th><th>Basic</th><th>Paid</th><th>Date</th><th>Remarks</th></tr></thead><tbody>
        <?php foreach($rows as $i=>$r): ?>
        <tr><td><?= $i+1 ?></td><td><?= clean($r['emp_name']) ?></td><td>₹<?= number_format($r['basic_salary'],2) ?></td><td>₹<?= number_format($r['paid_amount'],2) ?></td><td><?= date('d/m/Y',strtotime($r['payment_date'])) ?></td><td><?= clean($r['remarks']) ?></td></tr>
        <?php endforeach; ?>
        <tr style="font-weight:800;background:#f0f0f0"><td colspan="3">TOTAL</td><td>₹<?= number_format($total,2) ?></td><td colspan="2"><?= count($rows) ?> entries</td></tr>
        </tbody></table>
        <?php endif; ?>
        <div style="text-align:center;font-size:10px;color:#aaa;margin-top:20px;border-top:1px solid #eee;padding-top:8px">Generated by Cafe Billing System | <?= date('d/m/Y H:i:s') ?></div>
        <script>window.onload=function(){setTimeout(()=>window.print(),700);}</script>
        </body></html>
        <?php exit;
    }
}

// ---------- DATA FOR PAGE ----------
$employees = $db->query("SELECT * FROM employees ORDER BY is_active DESC, emp_name ASC")->fetchAll();
$activeEmployees = array_filter($employees, fn($e)=>$e['is_active']==1);

$salFrom = $_GET['sfrom'] ?? date('Y-m-01');
$salTo   = $_GET['sto']   ?? date('Y-m-d');
$salStmt = $db->prepare("SELECT * FROM salary_payments WHERE payment_date BETWEEN ? AND ? ORDER BY payment_date DESC, id DESC");
$salStmt->execute([$salFrom,$salTo]);
$salaries = $salStmt->fetchAll();
$totalPaid = array_sum(array_column($salaries,'paid_amount'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Employee &amp; Salary - Admin</title>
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
.emp-info-box{background:#fcf7ef;border:1px solid var(--border);border-left:4px solid var(--gold);border-radius:10px;padding:12px 14px;font-size:14px;margin-top:4px;display:none;}
.emp-info-box.show{display:block;}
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
  <div class="topbar"><h1>🧑‍🍳 Employees &amp; Salary</h1></div>
  <div class="content">
    <?php if($msg): ?><div class="alert alert-<?= $msgType ?>"> <?= $msgType==='success'?'✅':'⚠️' ?> <?= $msg ?></div><?php endif; ?>

    <div class="two-col">
      <!-- LEFT COLUMN: EMPLOYEE DATA ENTRY -->
      <div>
        <div class="card">
          <div class="card-title">➕ Employee Data Entry</div>
          <form method="POST">
            <input type="hidden" name="action" value="add_emp">
            <div class="form-grid">
              <div class="fg"><label>Employee Name*</label><input type="text" name="emp_name" placeholder="e.g. Ravi Kumar" required></div>
              <div class="fg"><label>Designation*</label><input type="text" name="designation" placeholder="e.g. Cashier / Cook" required></div>
              <div class="fg"><label>Salary (₹)*</label><input type="number" name="salary" step="0.01" min="1" placeholder="0.00" required></div>
              <div class="fg"><label>Joining Date*</label><input type="date" name="joining_date" value="<?= date('Y-m-d') ?>" required></div>
            </div>
            <div style="margin-top:14px"><button type="submit" class="btn btn-primary">💾 Save Employee</button></div>
          </form>
        </div>

        <div class="card">
          <div class="card-title">
            📋 Employee List (<?= count($employees) ?>)
            <div class="export-row">
              <a href="?export=emp_excel" class="btn btn-excel btn-sm">📊 Excel</a>
              <a href="?export=emp_pdf" class="btn btn-pdf btn-sm" target="_blank">📄 PDF</a>
            </div>
          </div>
          <div class="tbl-wrap">
          <table>
            <thead><tr><th>Sno</th><th>Name</th><th>Designation</th><th>Salary</th><th>Joined</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              <?php foreach($employees as $i=>$e): ?>
              <tr>
                <td style="color:var(--muted)"><?= $i+1 ?></td>
                <td style="font-weight:700"><?= clean($e['emp_name']) ?></td>
                <td><?= clean($e['designation']) ?></td>
                <td style="font-weight:700;color:var(--accent4)">₹<?= number_format($e['salary'],2) ?></td>
                <td><?= date('d/m/Y',strtotime($e['joining_date'])) ?></td>
                <td><?php if($e['is_active']): ?><span class="badge-active">ACTIVE</span><?php else: ?><span class="badge-inactive">INACTIVE</span><?php endif; ?></td>
                <td style="display:flex;gap:6px;flex-wrap:wrap">
                  <form method="POST" style="display:inline">
                    <input type="hidden" name="action" value="toggle_emp">
                    <input type="hidden" name="emp_id" value="<?= $e['id'] ?>">
                    <input type="hidden" name="is_active" value="<?= $e['is_active']?0:1 ?>">
                    <button type="submit" class="btn btn-sm <?= $e['is_active']?'btn-toggle-off':'btn-toggle-on' ?>"><?= $e['is_active']?'🔴 Off':'🟢 On' ?></button>
                  </form>
                  <form method="POST" style="display:inline" onsubmit="return confirm('Delete this employee permanently?')">
                    <input type="hidden" name="action" value="delete_emp">
                    <input type="hidden" name="emp_id" value="<?= $e['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-del">🗑️</button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if(empty($employees)): ?><tr><td colspan="7" style="text-align:center;color:var(--muted);padding:24px">No employees added yet</td></tr><?php endif; ?>
            </tbody>
          </table>
          </div>
        </div>
      </div>

      <!-- RIGHT COLUMN: SALARY ENTRY -->
      <div>
        <div class="card">
          <div class="card-title">💵 Salary Entry</div>
          <form method="POST">
            <input type="hidden" name="action" value="add_salary">
            <div class="form-grid">
              <div class="fg" style="grid-column:1/-1">
                <label>Select Employee*</label>
                <select name="emp_id" id="empSelect" required onchange="fillEmpInfo()">
                  <option value="">-- Choose Employee --</option>
                  <?php foreach($activeEmployees as $e): ?>
                  <option value="<?= $e['id'] ?>" data-salary="<?= $e['salary'] ?>" data-desig="<?= clean($e['designation']) ?>"><?= clean($e['emp_name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="fg"><label>Basic Salary (₹)</label><input type="number" name="basic_salary" id="basicSalary" step="0.01" readonly style="opacity:.75"></div>
              <div class="fg"><label>Paid Amount (₹)*</label><input type="number" name="paid_amount" id="paidAmount" step="0.01" min="0.01" placeholder="0.00" required></div>
              <div class="fg"><label>Payment Date*</label><input type="date" name="payment_date" id="paymentDate" value="<?= date('Y-m-d') ?>" required></div>
              <div class="fg" style="grid-column:1/-1"><label>Remarks</label><input type="text" name="remarks" placeholder="e.g. Full month / Advance"></div>
            </div>
            <div class="emp-info-box" id="empInfoBox"></div>
            <div style="margin-top:14px"><button type="submit" class="btn btn-primary">💾 Save Salary Entry</button></div>
          </form>
        </div>

        <div class="card">
          <div class="card-title">📋 Salary Payment List</div>
          <form method="GET" class="filter-row">
            <div class="fg"><label>From</label><input type="date" name="sfrom" value="<?= $salFrom ?>"></div>
            <div class="fg"><label>To</label><input type="date" name="sto" value="<?= $salTo ?>"></div>
            <button type="submit" class="btn btn-primary">🔍 Filter</button>
            <a href="?export=sal_excel&from=<?= $salFrom ?>&to=<?= $salTo ?>" class="btn btn-excel">📊 Excel</a>
            <a href="?export=sal_pdf&from=<?= $salFrom ?>&to=<?= $salTo ?>" class="btn btn-pdf" target="_blank">📄 PDF</a>
          </form>
          <div style="font-size:14px;color:var(--muted);margin-bottom:10px">Total Paid: <strong style="color:var(--accent4)">₹<?= number_format($totalPaid,2) ?></strong> (<?= count($salaries) ?> entries)</div>
          <div class="tbl-wrap">
          <table>
            <thead><tr><th>Sno</th><th>Employee</th><th>Basic</th><th>Paid</th><th>Date</th><th>Remarks</th><th></th></tr></thead>
            <tbody>
              <?php foreach($salaries as $i=>$s): ?>
              <tr>
                <td style="color:var(--muted)"><?= $i+1 ?></td>
                <td style="font-weight:700"><?= clean($s['emp_name']) ?></td>
                <td>₹<?= number_format($s['basic_salary'],2) ?></td>
                <td style="font-weight:700;color:var(--accent4)">₹<?= number_format($s['paid_amount'],2) ?></td>
                <td><?= date('d/m/Y',strtotime($s['payment_date'])) ?></td>
                <td style="color:var(--muted)"><?= clean($s['remarks']) ?></td>
                <td>
                  <form method="POST" onsubmit="return confirm('Delete this salary entry?')">
                    <input type="hidden" name="action" value="delete_salary">
                    <input type="hidden" name="salary_id" value="<?= $s['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-del">🗑️</button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if(empty($salaries)): ?><tr><td colspan="7" style="text-align:center;color:var(--muted);padding:24px">No salary entries for this period</td></tr><?php endif; ?>
            </tbody>
          </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
function fillEmpInfo(){
  const sel = document.getElementById('empSelect');
  const opt = sel.options[sel.selectedIndex];
  const box = document.getElementById('empInfoBox');
  if(!opt.value){ box.classList.remove('show'); document.getElementById('basicSalary').value=''; return; }
  const salary = opt.getAttribute('data-salary');
  const desig = opt.getAttribute('data-desig');
  document.getElementById('basicSalary').value = salary;
  document.getElementById('paymentDate').value = new Date().toISOString().split('T')[0];
  box.innerHTML = '👤 <strong>'+opt.text+'</strong> — '+desig+' &nbsp;|&nbsp; Basic Salary: ₹'+parseFloat(salary).toFixed(2);
  box.classList.add('show');
}
</script>
</body>
</html>
