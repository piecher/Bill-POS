<?php
require_once '../includes/config.php';
requireLogin('cashier');
$user = getCurrentUser();
$db = getDB();
$msg=''; $msgType='';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $printerName = clean($_POST['printer_name']??'');
    if (!$printerName) { $msg='Please select or enter a printer name.'; $msgType='error'; }
    else {
        $stmt = $db->prepare("INSERT INTO printer_settings (user_id,printer_name,is_default) VALUES (?,?,1) ON DUPLICATE KEY UPDATE printer_name=?, is_default=1");
        $stmt->execute([$user['id'], $printerName, $printerName]);
        $msg='Printer "'.$printerName.'" set as default!'; $msgType='success';
    }
}

$currentPrinter = $db->prepare("SELECT printer_name FROM printer_settings WHERE user_id=? AND is_default=1");
$currentPrinter->execute([$user['id']]);
$currentPrinter = $currentPrinter->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Printer Settings - Cashier</title>
<style>
:root{
    --bg:#f4ede4;
    --panel:#f8f1e8;
    --card:#fffaf4;
    --accent:#8a4b1f;
    --accent2:#356b40;
    --accent3:#a9762f;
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
    min-height:100vh;
    font-size:18px;
}
.topbar{
    padding:16px 28px;
    background:var(--panel);
    border-bottom:1px solid var(--border);
    display:flex;
    justify-content:space-between;
    align-items:center;
}

.topbar-title{
    font-size:28px;
    font-weight:800;
    color:var(--accent);
}
.content{
    max-width:760px;
    margin:35px auto;
    padding:0 20px;
}
.card{
    background:var(--card);
    border:1px solid var(--border);
    border-radius:16px;
    padding:24px;
    margin-bottom:22px;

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
.card-title{
    font-size:24px;
    font-weight:800;
    color:var(--text);
    margin-bottom:20px;
}
.current-printer{
    background:#eef7ef;
    border:1px solid #b7d9bd;
    border-radius:14px;
    padding:18px 22px;
    margin-bottom:22px;
}
.no-printer{
    background:#fdeaea;
    border:1px solid #efb8b8;
    border-radius:14px;
    padding:18px 22px;
    margin-bottom:22px;
    color:var(--red);
    font-size:17px;
}
.printer-icon{font-size:32px;}
.printer-name{font-size:18px;font-weight:800;color:var(--accent2);}
.printer-label{font-size:12px;color:var(--muted);margin-top:3px;}
.form-group{margin-bottom:16px;}
.form-group label{
    display:block;
    font-size:15px;
    font-weight:700;
    color:var(--text);
    margin-bottom:8px;
}
.form-group input,
.form-group select{

    width:100%;

    padding:14px 16px;

    background:#fff;

    border:1px solid var(--border);

    border-radius:10px;

    color:var(--text);

    font-size:17px;
}

.form-group input:focus,
.form-group select:focus{

    border-color:var(--accent);

    box-shadow:0 0 0 4px rgba(138,75,31,.12);

}
.btn{

    width:100%;

    padding:14px;

    border-radius:10px;

    font-size:18px;

    font-weight:700;
}
.btn-primary{

    background:linear-gradient(135deg,var(--accent),var(--gold));

    color:#fff;
}
.btn-primary:hover{opacity:.85;}
.btn-back{

    background:#fff;

    color:var(--text);

    border:1px solid var(--border);
}
.alert{

    padding:16px 20px;

    border-radius:12px;

    font-size:16px;

    font-weight:700;
}
.alert-success{background:rgba(0,255,136,.1);border:1px solid rgba(0,255,136,.3);color:var(--accent2);}
.alert-error{background:rgba(255,71,87,.1);border:1px solid rgba(255,71,87,.3);color:var(--red);}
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
.divider{

    display:flex;

    align-items:center;

    gap:14px;

    margin:22px 0;

    color:var(--muted);

    font-size:15px;

    font-weight:700;
}
.divider::before,.divider::after{content:'';flex:1;height:1px;background:var(--border);}
</style>
</head>
<body>
<div class="topbar">
  <div class="topbar-title">🖨️ Printer Settings</div>
  <div style="display:flex;gap:10px">
    <a href="billing.php" style="padding:10px 18px;
background:#fff;
color:var(--accent);
border:1px solid var(--border);
border-radius:10px;
text-decoration:none;
font-size:15px;
font-weight:700;">← Back to Billing</a>
    <a href="../logout.php" style="padding:10px 18px;
background:#fdeaea;
color:var(--red);
border:1px solid #efb8b8;
border-radius:10px;
text-decoration:none;
font-size:15px;
font-weight:700;">🚪 Logout</a>
  </div>
</div>
<div class="content">
  <?php if($msg): ?><div class="alert alert-<?= $msgType ?>"><?= $msgType==='success'?'✅':'⚠️' ?> <?= $msg ?></div><?php endif; ?>

  <?php if($currentPrinter): ?>
  <div class="current-printer">
    <div class="printer-icon">🖨️</div>
    <div>
      <div class="printer-name"><?= clean($currentPrinter) ?></div>
      <div class="printer-label">Current Default Printer</div>
    </div>
    <div style="margin-left:auto;color:var(--accent2);font-size:22px">✅</div>
  </div>
  <?php else: ?>
  <div class="no-printer">⚠️ No default printer set! You must set a printer before printing bills.</div>
  <?php endif; ?>

  <div class="card">
    <div class="card-title">⚙️ Select Default Printer</div>
    <div class="info-box">
      Windows printers installed on this computer will appear in the dropdown below.<br>
      If your thermal printer does not appear, type the exact name manually.<br>
      Thermal printer paper width: <strong style="color:var(--text)">3 inch (78mm)</strong>
    </div>
    <form method="POST">
      <div class="form-group">
        <label>Select Printer</label>
        <select
        name="printer_name"
        id="printerSelect"
        onclick="loadPrinters()"
        onchange="selectPrinter()">

		<option value="">Click to load installed printers</option>

		</select>
      </div>
      <div class="divider">OR TYPE MANUALLY</div>
      <div class="form-group">
        <label>Printer Name (manual entry)</label>
        <input type="text" name="printer_name" id="customPrinter" placeholder="e.g. EPSON TM-T20III" value="<?= clean($currentPrinter??'') ?>">
      </div>
      <button type="submit" class="btn btn-primary">🖨️ Set as Default Printer</button>
      <a href="billing.php" class="btn btn-back" style="text-align:center;text-decoration:none;display:block">← Back to Billing</a>
    </form>
  </div>

  <div class="card">
    <div class="card-title">📋 Print Test</div>
    <p style="color:var(--muted);font-size:18px;margin-bottom:16px">Click below to print a test page and verify your thermal printer is working.</p>
    <button class="btn btn-primary" onclick="testPrint()" style="background:linear-gradient(135deg,var(--accent3),#cc4400)">🖨️ Print Test Page</button>
  </div>
</div>
<script>
// Try to populate Windows printer list via browser print dialog detection
// Note: Browser security limits direct printer enumeration; users must type or select
let printersLoaded = false;

async function loadPrinters()
{

    if(printersLoaded)
        return;

    try{

        let response = await fetch("get_printers.php");

        let printers = await response.json();

        let select = document.getElementById("printerSelect");

        select.innerHTML = "";

        if(printers.length==0)
        {
            select.innerHTML =
            "<option>No printers found</option>";

            return;
        }

        printers.forEach(function(printer){

            let option=document.createElement("option");

            option.value=printer;

            option.text=printer;

            select.appendChild(option);

        });

        printersLoaded=true;

    }
    catch(e)
    {
        alert("Unable to load printers.");
    }

}

function selectPrinter()
{

    document.getElementById("customPrinter").value =
    document.getElementById("printerSelect").value;

}
function testPrint(){
  const w=window.open('','_blank','width=350,height=500');
  const now=new Date();
  w.document.write(`
    <html><head><style>body{font-family:monospace;font-size:13px;text-align:center;padding:14px;width:280px;}</style></head>
    <body>
    <h2>🏪 SHOP BILLING</h2>
    <p>🖨️ TEST PRINT</p>
    <hr style="border:1px dashed #000">
    <p>Printer: <?= clean($currentPrinter??'Not set') ?></p>
    <p>Date: ${now.toLocaleDateString('en-IN')}</p>
    <p>Time: ${now.toLocaleTimeString('en-IN')}</p>
    <hr style="border:1px dashed #000">
    <p><b>✅ Printer Working!</b></p>
    <p style="font-size:11px">Cashier: <?= clean($user['name']) ?></p>
    </body></html>
  `);
  w.document.close();
  setTimeout(()=>w.print(), 500);
}
</script>
</body>
</html>
