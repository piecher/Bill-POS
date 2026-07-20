<?php
require_once '../includes/config.php';
requireLogin('cashier');
$user = getCurrentUser();
$db = getDB();

// Check printer setting
$printerStmt = $db->prepare("SELECT printer_name FROM printer_settings WHERE user_id=? AND is_default=1");
$printerStmt->execute([$user['id']]);
$printerSetting = $printerStmt->fetch();

$cafeName = getSetting('cafe_name');
$cafeAddress = getSetting('cafe_address');
$cafeMobile = getSetting('cafe_mobile');
$cafeSlogan = getSetting('cafe_slogan');

// Fetch all active products
$products = $db->query("SELECT id, product_name, unit, selling_price FROM products WHERE is_active=1 ORDER BY product_name ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cashier - Billing</title>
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
    font-family:'Tahoma','Segoe UI',Arial,sans-serif;
    height:100vh;
    overflow:hidden;
    display:flex;
    flex-direction:column;
    font-size:19px;
}
.topbar{
    padding:14px 24px;
    background:var(--panel);
    border-bottom:1px solid var(--border);
    display:flex;
    align-items:center;
    justify-content:space-between;
}
.topbar-logo{display:flex;align-items:center;gap:10px;}
.topbar-logo span{font-size:23px;font-weight:900;color:var(--accent);}
.topbar-meta{color:var(--muted);font-size:14px;}
.live-info{display:flex;align-items:center;gap:16px;}
.clock{font-size:21px;font-weight:800;color:var(--accent2);}

.main-layout{
    display:grid;
    grid-template-columns:minmax(280px, 1.4fr) minmax(400px, 1.6fr) minmax(300px, 1fr);
    gap:8px;
    flex:1;
    overflow:hidden;
    padding:8px;
    height:calc(100vh - 70px);
}

/* LEFT: Product Grid */
.item-panel{
    display:flex;
    flex-direction:column;
    background:var(--card);
    border:1px solid var(--border);
    border-radius:16px;
    padding:18px;
    overflow:hidden;
}

.search-bar{position:relative;margin-bottom:12px;}

.search-bar input{
    width:100%;
    height:46px;
    padding:0 16px 0 42px;
    font-size:19px;
    font-weight:500;
    border-radius:10px;
    font-family:'Tahoma','Segoe UI',Arial,sans-serif;
}
.search-bar .search-icon{position:absolute;left:14px;top:50%;transform:translateY(-50%);font-size:20px;color:var(--muted);}

.item-grid{
    flex:1;
    overflow-y:auto;
    display:grid;
    grid-template-columns:repeat(auto-fill,minmax(130px,1fr));
    gap:8px;
    align-content:start;
}

.item-grid::-webkit-scrollbar{width:6px;}.item-grid::-webkit-scrollbar-track{background:transparent;}.item-grid::-webkit-scrollbar-thumb{background:var(--border);border-radius:3px;}

.item-btn{
    background:#fff;
    border:1px solid var(--border);
    border-radius:12px;
    padding:12px 8px;
    color:var(--text);
    transition:.2s;
}
.item-btn:focus{outline:3px solid var(--accent3);outline-offset:2px;background:#fdf5eb;}
.item-btn:focus:not(:focus-visible){outline:3px solid var(--accent3);}

.item-btn:hover{
    background:#fdf5eb;
    border-color:var(--gold);
    transform:translateY(-2px);
}
.item-btn .item-name{font-size:13px;font-weight:700;margin-bottom:3px;line-height:1.2;color:#2351E8;}
.item-btn .item-price{font-size:14px;font-weight:900;color:#C92A0A;}
.item-btn .item-unit{font-size:11px;color:var(--muted);font-weight:600;}

/* MIDDLE: Bill Panel */
.bill-panel{
    display:flex;
    flex-direction:column;
    background:var(--card);
    border:1px solid var(--border);
    border-radius:16px;
    overflow:hidden;
}

/* Multi-bill tabs */
.bill-tabs{
    display:flex;
    padding:8px 8px 0;
    gap:6px;
    flex-shrink:0;
    flex-wrap:nowrap;
    align-items:center;
    overflow-x:auto;
    overflow-y:hidden;
    white-space:nowrap;
    scrollbar-width:thin;
}
.bill-tabs::-webkit-scrollbar{
    height:6px;
}
.bill-tabs::-webkit-scrollbar-thumb{
    background:var(--border);
    border-radius:10px;
}
.bill-tabs::-webkit-scrollbar-track{
    background:transparent;
}

.bill-tab{
    background:#fff;
    border:1px solid var(--border);
    color:var(--text);
    padding:8px 14px;
    border-radius:10px 10px 0 0;
    cursor:pointer;
    flex:0 0 auto;
    min-width:120px;
    text-align:center;
    white-space:nowrap;
}

.bill-tab.active{
    background:var(--panel);
    color:var(--accent);
    border-top:3px solid var(--gold);
}

.bill-tab .close-tab{margin-left:8px;color:var(--red);font-size:16px;font-weight:900;}
.add-bill-btn{padding:8px 14px;background:rgba(0,212,255,.1);border:1px dashed var(--accent);border-radius:10px 10px 0 0;cursor:pointer;color:var(--accent);font-size:19px;font-weight:900;transition:all .2s;}
.add-bill-btn:hover{background:rgba(0,212,255,.2);}
.bill-content{flex:1;overflow-y:auto;padding:12px;}
.bill-content::-webkit-scrollbar{width:5px;}.bill-content::-webkit-scrollbar-thumb{background:var(--border);}
.bill-no{text-align:center;font-size:15px;color:var(--muted);margin-bottom:12px;}
.bill-no span{color:var(--gold);font-weight:800;}
.bill-items{min-height:100px;}
.bill-item-row{display:flex;align-items:center;gap:8px;padding:10px 0;border-bottom:1px solid rgba(30,58,95,.5);}
.bill-item-row:last-child{border-bottom:none;}
.bil-name{flex:1;font-weight:700;font-size:15px;}
.qty-ctrl{display:flex;align-items:center;gap:4px;}
.qty-btn{width:29px;height:29px;border-radius:8px;border:none;cursor:pointer;font-size:17px;font-weight:900;display:flex;align-items:center;justify-content:center;transition:all .2s;}
.qty-minus{background:rgba(255,71,87,.15);color:var(--red);}
.qty-plus{background:rgba(0,255,136,.15);color:var(--accent2);}

.qty-input{width:54px;text-align:center;background:#fff;border:1px solid var(--border);color:var(--text);font-size:16px;font-weight:700;padding:4px;outline:none;font-family:'Tahoma','Segoe UI',Arial,sans-serif;}
.qty-input:focus{border-color:var(--accent);}
.item-price-disp{min-width:74px;text-align:right;font-weight:800;color:var(--accent2);font-size:16px;}
.remove-item-btn{background:rgba(255,71,87,.12);border:none;color:var(--red);cursor:pointer;border-radius:7px;padding:4px 8px;font-size:15px;}
.empty-bill{text-align:center;padding:40px 20px;color:var(--muted);}
.empty-bill .icon{font-size:48px;margin-bottom:10px;opacity:.5;}

/* RIGHT: Payment Panel */
.payment-panel{
    display:flex;
    flex-direction:column;
    background:var(--card);
    border:1px solid var(--border);
    border-radius:16px;
    overflow:hidden;
}
.payment-panel .bill-footer{display:flex;flex-direction:column;height:100%;padding:12px;overflow-x:hidden;min-width:0;}
.payment-panel .action-btns{margin-top:auto;}

.discount-row{display:flex;align-items:center;gap:8px;margin-bottom:10px;min-width:0;}
.discount-row label{font-size:17px;color:#ed330e;white-space:nowrap;font-weight:700;flex-shrink:0;}

.discount-input{flex:1;min-width:0;padding:9px;background:#fff;border:1px solid var(--border);color:#ed330e;font-size:17px;outline:none;font-weight:700;font-family:'Tahoma','Segoe UI',Arial,sans-serif;}
.discount-input:focus{border-color:var(--accent2);}
.totals-box{
    background:#fcf7ef;
    border:1px solid var(--border);
    border-radius:14px;
    padding:10px 12px;
    margin-bottom:12px;
}
.total-row{
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:3px 0;
    font-size:19px;
    font-weight:800;
}
.total-row.grand{
    font-size:29px;
    font-weight:900;
    color:#f53127;
    border-top:1px solid var(--border);
    margin-top:8px;
    padding-top:10px;
}

.payment-row{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:10px;
    margin-bottom:12px;
}

.pay-btn{
    padding:12px 14px;
    border-radius:10px;
    border:2px solid var(--border);
    background:var(--card);
    color:var(--text);
    font-size:16px;
    font-weight:700;
    cursor:pointer;
    transition:all .2s;
    text-align:center;
}
.pay-btn.selected.cash{border-color:#ffd700;background:#f56ec6;color:#141414;}
.pay-btn.selected.upi{border-color:#8b5cf6;background:#6183f2;color:#141414;}
.pay-btn:focus-visible{outline:2px solid var(--accent2);outline-offset:2px;}

.cash-row{
    margin-bottom:10px;
    display:none;
    align-items:center;
    gap:10px;
    min-width:0;
}

.cash-row input{
    width:100%;
    min-width:0;
    flex:1;
    padding:11px 14px;
    background:#fff;
    border:1.5px solid #2f2f2f;
    border-radius:6px;
    color:#3657f7;
    font-size:25px;
    font-weight:700;
    outline:none;
    font-family:'Tahoma','Segoe UI',Arial,sans-serif;
}

.change-display{
    min-width:120px;
    display:none;
    align-items:center;
    justify-content:center;
    font-size:21px;
    font-weight:700;
}

.action-btns{
    display:flex;
    flex-direction:column;
    gap:6px;
}
.bottom-actions{
    display:flex;
    gap:10px;
}
.bottom-actions .btn-bill{
    flex:1;
}

.btn-bill{padding:14px;border-radius:12px;border:none;cursor:pointer;font-size:18px;font-weight:800;transition:all .2s;letter-spacing:.5px;font-family:'Tahoma','Segoe UI',Arial,sans-serif;}
.btn-print{
    background:#11a642;
    color:#ebf2ed;
}
.btn-print:hover{opacity:.85;transform:translateY(-1px);}
.btn-cancel{
    background:#f7adad;
    color:var(--red);
    border:1px solid #efb8b8;
}
.btn-cancel:hover{background:rgba(255,71,87,.25);}
.btn-reprint{
    background:#e9e2d6;
    color:var(--text);
    border:1px solid var(--border);
}

.printer-warning{background:rgba(255,71,87,.12);border:1px solid rgba(255,71,87,.3);border-radius:10px;padding:10px 14px;font-size:14px;color:var(--red);margin-bottom:10px;display:none;}

/* Modal */
.modal{display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,.8);z-index:1000;align-items:center;justify-content:center;}
.modal.open{display:flex;}
.modal-box{background:var(--card);border:1px solid var(--border);border-radius:20px;padding:28px;width:90%;max-width:420px;}
.modal-title{font-size:19px;font-weight:800;margin-bottom:16px;}
.modal-btns{display:flex;gap:10px;margin-top:18px;}
.cancel-reason{width:100%;padding:10px;background:var(--bg);border:1.5px solid var(--border);border-radius:9px;color:var(--text);font-size:15px;resize:vertical;outline:none;margin-top:10px;font-family:'Tahoma','Segoe UI',Arial,sans-serif;}
.cancel-reason:focus{border-color:var(--red);}

.bill-tab.tab1{background:#f53b4d;color:#fff;}
.bill-tab.tab2{background:#f245f5;color:#fff;}
.bill-tab.tab3{background:#7C3AED;color:#fff;}
.bill-tab.tab4{background:#C2410C;color:#fff;}
.bill-tab.tab5{background:#BE123C;color:#fff;}
.bill-tab.tab6{background:#047857;color:#fff;}
.bill-tab.tab7{background:#0891B2;color:#fff;}
.bill-tab.tab8{background:#A16207;color:#fff;}
.bill-tab.tab9{background:#525252;color:#fff;}
.bill-tab.tab10{background:#4338CA;color:#fff;}

/* ===========================
   PRINT / RECEIPT BILL SETTINGS
=========================== */
@media print{
    @page{
        size:auto;
        margin:0.3cm 0.3cm 0.3cm 0.3cm;
    }
    body{
        font-family:'Tahoma','Segoe UI',Arial,sans-serif !important;
        font-size:15px;
        background:#fff !important;
        color:#000 !important;
        overflow:visible !important;
        height:auto !important;
    }
    .topbar,
    .item-panel,
    .bill-tabs,
    .add-bill-btn,
    .payment-row,
    .cash-row,
    .change-display,
    .action-btns,
    .discount-row,
    .modal{
        display:none !important;
    }
    .bill-panel,
    .bill-content,
    #printBillArea{
        overflow:visible !important;
        background:#fff !important;
        border:none !important;
    }
    .bil-name,
    .item-price-disp,
    .total-row{
        font-size:15px !important;
    }
    .total-row.grand{
        font-size:19px !important;
    }
}
</style>
</head>
<div id="loadingOverlay" style="
display:none;
position:fixed;
top:0;
left:0;
right:0;
bottom:0;
background:rgba(0,0,0,.55);
z-index:9999;
justify-content:center;
align-items:center;
">
<div style="
background:#162040;
padding:30px 40px;
border-radius:15px;
text-align:center;
color:white;
min-width:280px;
">
<div style="font-size:40px;">⏳</div>
<div id="loadingText" style="margin-top:15px;font-size:18px;font-weight:bold;">Saving Bill...</div>
</div>
</div>
<body>
<div class="topbar">
  <div class="topbar-logo">
    <span>🏪</span>
    <div>
      <div style="font-size:25px;font-weight:900;color:var(--accent)"><?= clean($cafeName) ?></div>
      <div style="font-size:16px;color:var(--muted)">CASHIER: <?= clean($user['name']) ?></div>
    </div>
  </div>
  <div class="live-info">
    <div class="clock" id="clock"></div>
    <a href="edit_bill.php" style="padding:8px 16px;background:rgba(0,212,255,.1);color:var(--accent);border:1px solid rgba(0,212,255,.25);border-radius:9px;text-decoration:none;font-size:13px;font-weight:700">✏️ Edit Bill</a>
    <a href="../logout.php" style="padding:8px 16px;background:rgba(255,71,87,.12);color:var(--red);border:1px solid rgba(255,71,87,.3);border-radius:9px;text-decoration:none;font-size:13px;font-weight:700">🚪 Logout</a>
    <a href="printer_settings.php" style="padding:8px 16px;background:rgba(0,212,255,.1);color:var(--accent);border:1px solid rgba(0,212,255,.25);border-radius:9px;text-decoration:none;font-size:13px;font-weight:700">🖨️ Printer</a>
  </div>
</div>
<div class="main-layout">
  <!-- Product Selection Panel -->
  <div class="item-panel">
    <div class="search-bar">
      <span class="search-icon">🔍</span>
      <input type="text" id="itemSearch" placeholder="Search products..." oninput="filterItems(this.value)">
    </div>
    <div class="item-grid" id="itemGrid">
      <?php foreach($products as $idx => $p): ?>
      <div class="item-btn" tabindex="<?= $idx===0 ? 0 : -1 ?>" data-idx="<?= $idx ?>" onclick="addItemToBill(<?= $p['id'] ?>, '<?= addslashes(clean($p['product_name'])) ?>', <?= $p['selling_price'] ?>)" data-name="<?= strtolower(clean($p['product_name'])) ?>">
        <div class="item-name"><?= clean($p['product_name']) ?></div>
        <div class="item-price">₹<?= number_format($p['selling_price'],2) ?></div>
        <div class="item-unit"><?= clean($p['unit']) ?></div>
      </div>
      <?php endforeach; ?>
      <?php if(empty($products)): ?>
      <div style="grid-column:1/-1;text-align:center;color:var(--muted);padding:24px">No products yet — add one via Purchase Entry</div>
      <?php endif; ?>
    </div>
  </div>
  <!-- Bill Panel -->
  <div class="bill-panel">
    <div class="bill-tabs" id="billTabs">
      <div class="bill-tab active" id="tab_1" onclick="switchBill(1)">Sale 1</div>
      <div class="add-bill-btn" onclick="addNewBill()" title="New Bill">+</div>
    </div>
    <div class="bill-content" id="billContent">
      <!-- Dynamically rendered by JS -->
    </div>
  </div>
  <!-- Payment Panel -->
  <div class="payment-panel">
    <div class="bill-footer">
      <div class="printer-warning" id="printerWarning">⚠️ No printer selected! Go to Printer Settings first.</div>
      <div class="discount-row">
        <label>Discount (%):</label>
        <input type="number" class="discount-input" id="discountInput" min="0" max="100" step="1" value="0" oninput="updateDiscount(this.value)">
      </div>
      <div class="totals-box">
        <div class="total-row"><span>Subtotal</span><span id="subtotal">₹0.00</span></div>
        <div class="total-row">
            <span style="color:#8b5e3c">Discount</span>
            <span id="discountDisplay" style="color:#8b5e3c">-₹0.00</span>
        </div>
        <div class="total-row grand"><span>TOTAL</span><span id="grandTotal">₹0.00</span></div>
      </div>
      <div class="payment-row">
        <div class="pay-btn cash" id="payBtnCash" tabindex="0" onclick="setPayment('CASH')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();setPayment('CASH');}">💵 CASH</div>
        <div class="pay-btn upi" id="payBtnUpi" tabindex="0" onclick="setPayment('UPI')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();setPayment('UPI');}">📱 UPI</div>
      </div>
      <div class="cash-row" id="cashRow">
        <input type="number" id="cashReceived" placeholder="Cash received (₹)" oninput="calcChange()" onkeydown="if(event.key==='Enter'){event.preventDefault();completeBill();}" min="0">
        <div class="change-display" id="changeDisplay"></div>
      </div>
      <div class="action-btns">
        <button id="btnCompleteBill" class="btn-bill btn-print" onclick="completeBill()">🖨️ COMPLETE & PRINT</button>
        <div class="bottom-actions">
            <button class="btn-bill btn-reprint" id="btnReprint" onclick="reprintLastBill()">🔄 REPRINT LAST</button>
            <button class="btn-bill btn-cancel" onclick="openCancelModal()">❌ CLEAR BILL</button>
        </div>
      </div>
    </div>
  </div>
</div>
<!-- Cancel Modal -->
<div class="modal" id="cancelModal">
  <div class="modal-box">
    <div class="modal-title" style="color:var(--red)">❌ Clear Bill</div>
    <p style="color:var(--muted);font-size:14px">This will clear the current bill items </p>
    <textarea class="cancel-reason" id="cancelReason" rows="3" placeholder="Reason for cancellation (required)..."></textarea>
    <div class="modal-btns">
      <button onclick="confirmCancel()" style="flex:1;padding:12px;background:var(--red);color:#fff;border:none;border-radius:10px;font-weight:800;cursor:pointer;font-size:15px">Clear Bill</button>
      <button onclick="document.getElementById('cancelModal').classList.remove('open')" style="flex:1;padding:12px;background:rgba(255,255,255,.07);color:var(--text);border:1px solid var(--border);border-radius:10px;font-weight:700;cursor:pointer;font-size:15px">Back</button>
    </div>
  </div>
</div>
<script>
// ===== STATE =====
const MAX_BILLS = 11;

let bills = {};
let activeBill = 1;
let lastPrintedBill = null;

const printerSet = <?= $printerSetting ? 'true' : 'false' ?>;

function createEmptyBill(id){
    return {
        id:id,
        items:[],
        billNo:'',
        paymentMode:'CASH',
        discountPercent:0,
        discount:0,
        cashReceived:0,
        change:0,
        subtotal:0,
        grandTotal:0
    };
}

// ===== INIT =====
window.onload=function(){
    bills[1]=createEmptyBill(1);
    fetchBillNo(1);
    switchBill(1);
    updateClock();
    setInterval(updateClock,1000);
    if(!printerSet)
        document.getElementById("printerWarning").style.display="block";
    document.getElementById("itemSearch").focus();
}

function updateClock(){
  document.getElementById('clock').textContent = new Date().toLocaleTimeString('en-IN',{hour:'2-digit',minute:'2-digit',second:'2-digit'});
}

// ===== BILL MANAGEMENT =====
async function fetchBillNo(billId){
  const r = await fetch('../api/generate_bill_no.php');
  const d = await r.json();
  bills[billId].billNo = d.bill_no;
  if(activeBill==billId){
    renderBillContent();
    restoreBillState();
  }
}

function getBillItemCount(bill){
    return (bill.items||[]).reduce((sum,item)=>sum + (parseFloat(item.qty)||0), 0);
}

function addNewBill(){
    if(Object.keys(bills).length>=MAX_BILLS){
        alert("Maximum " + MAX_BILLS + " bills can be opened.");
        return;
    }
    let newId=null;
    for(let i=1;i<=MAX_BILLS;i++){
        if(!bills[i]){ newId=i; break; }
    }
    bills[newId]=createEmptyBill(newId);
    const tabs=document.getElementById("billTabs");
    const addBtn=tabs.querySelector(".add-bill-btn");
    const tab=document.createElement("div");
    tab.className = "bill-tab tab" + newId;
    tab.id="tab_"+newId;
    tab.onclick=()=>switchBill(newId);
    tab.innerHTML=`Sale ${newId} (Empty) <span class="close-tab" onclick="closeBill(${newId},event)">×</span>`;
    tabs.insertBefore(tab,addBtn);
    fetchBillNo(newId);
    switchBill(newId);
    document.getElementById("itemSearch").focus();
}

function closeBill(id,e){
    e.stopPropagation();
    if(Object.keys(bills).length==1){
        alert("Cannot close the last bill.");
        return;
    }
    if(bills[id].items.length>0){
        if(!confirm("This bill contains "+bills[id].items.length+" item(s).\n\nClose this bill?"))
            return;
    }
    delete bills[id];
    document.getElementById("tab_"+id).remove();
    const remaining = Object.keys(bills).map(Number).sort((a,b)=>a-b);
    switchBill(remaining[0]);
}

function switchBill(id){
    activeBill=id;
    document.querySelectorAll(".bill-tab").forEach(t=>t.classList.remove("active"));
    document.getElementById("tab_"+id)?.classList.add("active");
    renderBillContent();
    restoreBillState();
    recalculate();
    updateBillTabs();
    document.getElementById("itemSearch").focus();
}

function updateBillTabs(){
    Object.values(bills).forEach(function(bill){
        const tab=document.getElementById("tab_"+bill.id);
        if(!tab) return;
        let label="Empty";
        if(bill.items.length>0) label=getBillItemCount(bill);
        tab.innerHTML=`Sale ${bill.id} (${label}) <span class="close-tab" onclick="closeBill(${bill.id},event)">×</span>`;
    });
}

function restoreBillState(){
    const bill=bills[activeBill];
    document.getElementById("discountInput").value = bill.discountPercent || 0;
    document.getElementById("cashReceived").value = bill.cashReceived || "";
    setPayment(bill.paymentMode || "CASH");
    document.getElementById("subtotal").textContent = "₹"+(bill.subtotal||0).toFixed(2);
    document.getElementById("discountDisplay").textContent = "-₹"+(bill.discount||0).toFixed(2);
    document.getElementById("grandTotal").textContent = "₹"+(bill.grandTotal||0).toFixed(2);
    calcChange();
}

function renderBillContent(){
  const bill = bills[activeBill];
  let html='';
  html+=`<div class="bill-no">Bill: <span>${bill.billNo||'Generating...'}</span></div>`;
  html+='<div class="bill-items">';
  if(bill.items.length===0){
    html+='<div class="empty-bill"><div class="icon">🧾</div><div>No items added yet</div><div style="font-size:13px;margin-top:4px">Click products on the left to add</div></div>';
  } else {
    bill.items.forEach((item,idx)=>{
      html+=`<div class="bill-item-row">
        <div class="bil-name">${item.name}</div>
        <div class="qty-ctrl">
          <button class="qty-btn qty-minus" tabindex="-1" onclick="changeQty(${idx},-1)">−</button>
          <input class="qty-input" type="number" tabindex="-1" value="${item.qty}" min="0.5" step="0.5" onchange="setQty(${idx},this.value)">
          <button class="qty-btn qty-plus" tabindex="-1" onclick="changeQty(${idx},1)">+</button>
        </div>
        <div class="item-price-disp">₹${(item.qty*item.price).toFixed(2)}</div>
        <button class="remove-item-btn" tabindex="-1" onclick="removeItem(${idx})">🗑️</button>
      </div>`;
    });
  }
  html+='</div>';
  document.getElementById('billContent').innerHTML=html;
}

function addItemToBill(id,name,price){
  const bill = bills[activeBill];
  const existing = bill.items.findIndex(i => i.id === id);
  if (existing >= 0) {
    bill.items[existing].qty += 1;
  } else {
    bill.items.push({id, name, price, qty:1});
  }
  renderBillContent();
  recalculate();
  updateBillTabs();
  document.getElementById("itemSearch").value = "";
  filterItems("");
  document.getElementById("itemSearch").focus();
  restoreBillState();
}

function changeQty(idx,delta){
    const item=bills[activeBill].items[idx];
    item.qty+=delta;
    if(item.qty<=0){ removeItem(idx); return; }
    renderBillContent();
    recalculate();
    updateBillTabs();
}

function setQty(idx,val){
    const q=parseFloat(val);
    if(q<=0){ removeItem(idx); return; }
    bills[activeBill].items[idx].qty=q;
    renderBillContent();
    recalculate();
    updateBillTabs();
}

function removeItem(idx){
    bills[activeBill].items.splice(idx,1);
    renderBillContent();
    recalculate();
    updateBillTabs();
    document.getElementById("itemSearch").focus();
}

function updateDiscount(value){
    let pct = parseFloat(value)||0;
    if(pct<0) pct=0;
    if(pct>100) pct=100;
    bills[activeBill].discountPercent = pct;
    recalculate();
}

// ===== CALCULATIONS =====
// Grand total is always rounded UP to the next whole rupee if any paise
// remain (e.g. 90.10 -> 91, 90.00 stays 90). Subtotal/discount keep decimals.
function roundTotal(amount){
  return Math.ceil(amount - 1e-9);
}

function recalculate(){
  const bill = bills[activeBill];
  if (bill.items.length === 0) {
    bill.discountPercent = 0;
    bill.discount = 0;
    bill.cashReceived = 0;
    bill.subtotal = 0;
    bill.grandTotal = 0;
    document.getElementById("discountInput").value = 0;
    document.getElementById("cashReceived").value = "";
    document.getElementById("changeDisplay").style.display = "none";
    document.getElementById("subtotal").textContent = '₹0.00';
    document.getElementById("discountDisplay").textContent = '-₹0.00';
    document.getElementById("grandTotal").textContent = '₹0.00';
    return;
  }
  const sub = bill.items.reduce((s,i) => s + (i.qty * i.price), 0);
  const pct = bill.discountPercent || 0;
  const disc = sub * pct / 100;
  const grand = roundTotal(Math.max(0, sub - disc));

  document.getElementById('subtotal').textContent = '₹' + sub.toFixed(2);
  document.getElementById('discountDisplay').textContent = '-₹' + disc.toFixed(2);
  document.getElementById('grandTotal').textContent = '₹' + grand.toFixed(2);

  bill.subtotal = sub;
  bill.discount = disc;
  bill.grandTotal = grand;

  if (bill.paymentMode === 'CASH') calcChange();
}

function calcChange(){
  const received = parseFloat(document.getElementById("cashReceived").value) || 0;
  bills[activeBill].cashReceived = received;
  const grand = bills[activeBill].grandTotal || 0;
  const change = received - grand;
  const el = document.getElementById('changeDisplay');
  if(received > 0){
    el.style.display = 'flex';
    el.style.alignItems = 'center';
    el.style.justifyContent = 'center';
    el.textContent = change >= 0 ? `Change: ₹${change.toFixed(2)}` : `Short by: ₹${Math.abs(change).toFixed(2)}`;
    el.style.background = change >= 0 ? 'rgba(0,255,136,.1)' : 'rgba(255,71,87,.1)';
    el.style.color = change >= 0 ? 'var(--accent2)' : 'var(--red)';
    el.style.borderColor = change >= 0 ? 'rgba(0,255,136,.3)' : 'rgba(255,71,87,.3)';
  } else {
    el.style.display = 'none';
  }
}

// ===== PAYMENT =====
function setPayment(mode){
  bills[activeBill].paymentMode = mode;
  document.getElementById('payBtnCash').classList.remove('selected');
  document.getElementById('payBtnUpi').classList.remove('selected');
  const cr = document.getElementById('cashRow');
  if(mode === 'CASH'){
    document.getElementById('payBtnCash').classList.add('selected','cash');
    cr.style.display = 'flex';
    document.getElementById('changeDisplay').style.display = 'none';
  } else {
    document.getElementById('payBtnUpi').classList.add('selected','upi');
    cr.style.display = 'none';
  }
}

function showLoading(text){
    document.getElementById("loadingText").innerHTML=text;
    document.getElementById("loadingOverlay").style.display="flex";
}
function hideLoading(){
    document.getElementById("loadingOverlay").style.display="none";
}

// ===== COMPLETE BILL =====
async function completeBill(){
    if(!printerSet){
        alert("⚠️ No printer configured.");
        return;
    }
    const bill=bills[activeBill];
    if(bill.items.length===0){
        alert("No items added.");
        return;
    }
    if(!bill.billNo){
        alert("Bill number not ready.");
        return;
    }
    if(bill.paymentMode === 'CASH'){
        const received = parseFloat(document.getElementById('cashReceived').value) || 0;
        if(received <= 0){
            alert("⚠️ Enter the cash received amount before completing the bill.");
            document.getElementById('cashReceived').focus();
            return;
        }
        if(received < bill.grandTotal){
            alert("⚠️ Cash received (₹" + received.toFixed(2) + ") is less than the total (₹" + bill.grandTotal.toFixed(2) + ").");
            document.getElementById('cashReceived').focus();
            return;
        }
    }

    const btn=document.getElementById("btnCompleteBill");
    btn.disabled=true;
    btn.innerHTML="Saving...";
    showLoading("Saving Bill...");

    const payload={
        bill_no:bill.billNo,
        items:bill.items,
        subtotal:bill.subtotal,
        discount:bill.discount,
        grand_total:bill.grandTotal,
        payment_mode:bill.paymentMode,
        received_cash:bill.cashReceived,
        change_given:Math.max(0,bill.cashReceived-bill.grandTotal),
        cashier_id:<?= $user['id'] ?>
    };

    try{
        const r=await fetch("../api/save_bill.php",{
            method:"POST",
            headers:{"Content-Type":"application/json"},
            body:JSON.stringify(payload)
        });
        const d=await r.json();
        if(d.success){
            // Trust the server's saved bill_no, not our local guess —
            // if save_bill.php ever had to resolve a collision, this is
            // the number that's actually sitting in the database.
            payload.bill_no = d.bill_no;
            lastPrintedBill = JSON.parse(JSON.stringify(payload));
            showLoading("Printing Bill...");
            printBill(payload,d.bill_id);

            bills[activeBill]=createEmptyBill(activeBill);
            document.getElementById("discountInput").value=0;
            document.getElementById("cashReceived").value="";
            document.getElementById("changeDisplay").style.display="none";
            setPayment("CASH");
            fetchBillNo(activeBill);
            renderBillContent();
            restoreBillState();
            recalculate();
            updateBillTabs();
            document.getElementById("itemSearch").focus();
        } else {
            alert(d.error);
        }
    } catch(e){
        alert("Unable to save bill.");
    }

    hideLoading();
    btn.disabled=false;
    btn.innerHTML="🖨️ COMPLETE & PRINT";
}

function printBill(bill, billId){
  const shopName = '<?= addslashes($cafeName) ?>';
  const shopAddr = '<?= addslashes($cafeAddress) ?>';
  const shopMob = '<?= addslashes($cafeMobile) ?>';
  const shopSlogan = '<?= addslashes($cafeSlogan) ?>';
  const now = new Date();
  const dateStr = now.toLocaleDateString('en-IN');
  const timeStr = now.toLocaleTimeString('en-IN');

  let customerHtml = `<style>
    *{box-sizing:border-box;margin:0;padding:0;}
    body{font-family:'Tahoma','Segoe UI',Arial,sans-serif;width:78mm;font-size:17px;margin:0 auto;padding:4px;}
    .hdr{text-align:center;line-height:1.25;}
    .hdr-name{font-size:22px;font-weight:900;margin:0;padding:0;line-height:1.2;}
    .hdr-line{font-size:13px;margin:1px 0;padding:0;line-height:1.2;}
    hr{border:none;border-top:1px dashed #000;margin:4px 0;}
    .info-table{width:100%;border-collapse:collapse;font-size:15px;margin:3px 0;}
    .info-table td{padding:1px 0;vertical-align:top;}
    .info-table td:first-child{font-weight:700;white-space:nowrap;padding-right:4px;width:1%;}
    .info-table td:nth-child(2){padding-right:3px;width:1%;white-space:nowrap;}
    .item-row,.head-row{display:grid;grid-template-columns:1fr 42px 78px;column-gap:8px;align-items:start;padding:3px 0;}
    .qty,.amt{text-align:right;}
    .head-row{font-weight:bold;}
    .summary-row{display:grid;grid-template-columns:1fr 110px;column-gap:8px;padding:3px 0;}
    .summary-row span:last-child{text-align:right;}
    .grand-row{display:grid;grid-template-columns:1fr 110px;column-gap:8px;padding:4px 0;font-weight:bold;font-size:19px;}
    .meta-row{display:grid;grid-template-columns:1fr auto;column-gap:8px;padding:3px 0;}
    .meta-row span:last-child{text-align:right;}
  </style>`;

  customerHtml += `<div class="hdr">`;
  customerHtml += `<div class="hdr-name">${shopName}</div>`;
  if(shopSlogan) customerHtml += `<div class="hdr-line">${shopSlogan}</div>`;
  if(shopAddr)   customerHtml += `<div class="hdr-line">${shopAddr}</div>`;
  if(shopMob)    customerHtml += `<div class="hdr-line">📞 ${shopMob}</div>`;
  customerHtml += `</div><hr>`;

  customerHtml += `<table class="info-table">
    <tr><td>Bill No</td><td>:</td><td>${bill.bill_no}</td></tr>
    <tr><td>Date</td><td>:</td><td>${dateStr}</td></tr>
    <tr><td>Time</td><td>:</td><td>${timeStr}</td></tr>
  </table><hr>`;
  customerHtml += `<div class="head-row"><span>ITEM</span><span class="qty">QTY</span><span class="amt">AMT</span></div><hr>`;
  bill.items.forEach(i=>{ customerHtml+=`<div class="item-row"><span>${i.name}</span><span class="qty">${i.qty}</span><span class="amt">₹${(i.qty*i.price).toFixed(2)}</span></div>`; });
  customerHtml += `<hr><div class="summary-row"><span>Subtotal</span><span>₹${bill.subtotal.toFixed(2)}</span></div>`;
  if(bill.discount>0) customerHtml+=`<div class="summary-row"><span>Discount</span><span>-₹${bill.discount.toFixed(2)}</span></div>`;
  customerHtml += `<div class="grand-row"><span>GRAND TOTAL</span><span>₹${bill.grand_total.toFixed(2)}</span></div>`;
  customerHtml += `<div class="meta-row"><span>Payment</span><span>${bill.payment_mode}</span></div>`;
  if(bill.payment_mode==='CASH'){
    customerHtml += `<div class="meta-row"><span>Received</span><span>₹${bill.received_cash.toFixed(2)}</span></div>`;
    customerHtml += `<div class="meta-row"><span>Change</span><span>₹${bill.change_given.toFixed(2)}</span></div>`;
  }
  customerHtml += `<hr><p style="text-align:center;font-size:17px"><b>Note: Product Once sold Cannot Return</b></p>`;
  customerHtml += `<hr><p style="text-align:center;font-size:17px"><b>Note: No Warranty, No Gurantee</b></p>`;
  customerHtml += `<hr><p style="text-align:center;font-size:17px"><b>THANK YOU! VISIT AGAIN</b></p>`;

  openPrint(customerHtml, 'Customer', hideLoading);
}

function reprintLastBill(){
    if(lastPrintedBill==null){
        alert("No previous bill available.");
        return;
    }
    printBill(lastPrintedBill, 0);
}

function openPrint(html, label, onDone){
  const w = window.open('','_blank','width=400,height=600');
  const autoClose = `<scr`+`ipt>
    function __doClose(){ try{ window.close(); }catch(e){} }
    window.onafterprint = __doClose;
    setTimeout(__doClose, 1500);
    document.addEventListener('keydown', function(e){
      if(e.key === 'Enter'){
        e.preventDefault();
        window.print();
      }
    });
  </scr`+`ipt>`;
  w.document.write(html + autoClose);
  w.document.close();
  w.focus();
  setTimeout(()=>{
    w.print();
    let finished = false;
    function finish(){
      if(finished) return;
      finished = true;
      clearInterval(checkClosed);
      clearTimeout(safety);
      if(onDone) onDone();
    }
    const checkClosed = setInterval(()=>{ if(w.closed) finish(); }, 100);
    const safety = setTimeout(()=>{
      if(!w.closed){ try{ w.close(); }catch(e){} }
      finish();
    }, 2500);
  }, 400);
}

// ===== CANCEL BILL =====
function openCancelModal(){ document.getElementById('cancelModal').classList.add('open'); }
function cancelModalClose(){ document.getElementById('cancelModal').classList.remove('open'); }

async function confirmCancel(){
    const reason=document.getElementById("cancelReason").value.trim();
    if(reason==""){
        alert("Please enter cancellation reason.");
        return;
    }
    const bill=bills[activeBill];
    if(bill.items.length==0){
        alert("No items to cancel.");
        return;
    }
    showLoading("Clearing Bill items...");
    try{
        const r=await fetch("../api/cancel_bill.php",{
            method:"POST",
            headers:{"Content-Type":"application/json"},
            body:JSON.stringify({
                bill_no:bill.billNo,
                reason:reason,
                cashier_id:<?= $user['id'] ?>
            })
        });
        const d=await r.json();
        if(d.success){
            bills[activeBill]=createEmptyBill(activeBill);
            fetchBillNo(activeBill);
            renderBillContent();
            restoreBillState();
            recalculate();
            updateBillTabs();
            document.getElementById("itemSearch").focus();
            document.getElementById("cancelReason").value="";
            cancelModalClose();
            document.getElementById("itemSearch").focus();
            alert("Bill Cancelled.");
        } else {
            alert(d.error);
        }
    } catch(e){
        alert("Unable to cancel bill.");
    }
    hideLoading();
}

// ===== SEARCH =====
function filterItems(q){
    q=q.toLowerCase().trim();
    const items=document.querySelectorAll("#itemGrid .item-btn");
    let firstVisible=null;
    items.forEach(function(item){
        const show=item.dataset.name.includes(q);
        item.style.display=show?"":"none";
        item.tabIndex=-1;
        if(show && firstVisible==null) firstVisible=item;
    });
    if(firstVisible) firstVisible.tabIndex=0;
    window.firstSearchItem=firstVisible;
}

// ===== ITEM GRID KEYBOARD NAVIGATION =====
(function(){
  const grid = document.getElementById('itemGrid');
  grid.addEventListener('keydown', function(e){
    const current = e.target.closest('.item-btn');
    if(!current) return;
    const visible = Array.from(grid.querySelectorAll('.item-btn')).filter(el => el.style.display !== 'none');
    const idx = visible.indexOf(current);
    if(idx === -1) return;

    // Work out actual column count from layout so up/down navigation lands correctly.
    const gridWidth = grid.clientWidth;
    const cardWidth = current.offsetWidth + 8;
    const cols = Math.max(1, Math.round(gridWidth / cardWidth));

    let nextIdx = null;
    if(e.key === 'ArrowRight') nextIdx = idx+1;
    else if(e.key === 'ArrowLeft') nextIdx = idx-1;
    else if(e.key === 'ArrowDown') nextIdx = idx+cols;
    else if(e.key === 'ArrowUp') nextIdx = idx-cols;
    else if(e.key === 'Enter' || e.key === ' '){
      e.preventDefault();
      current.click();
      return;
    }
    else return;

    e.preventDefault();
    if(nextIdx!=null && nextIdx>=0 && nextIdx<visible.length){
      current.tabIndex = -1;
      const next = visible[nextIdx];
      next.tabIndex = 0;
      next.focus();
    }
  });
})();

document.getElementById("itemSearch").addEventListener("keydown",function(e){
    if(e.key==="Enter"){
        e.preventDefault();
        if(window.firstSearchItem) window.firstSearchItem.click();
    }
});

document.addEventListener("keydown",function(e){
    if(e.key==="F2"){
        e.preventDefault();
        document.getElementById("itemSearch").focus();
        document.getElementById("itemSearch").select();
    }
    if(e.key==="F4"){
        e.preventDefault();
        completeBill();
    }
    if(e.key==="Escape"){
        document.getElementById("itemSearch").value="";
        filterItems("");
        document.getElementById("itemSearch").focus();
    }
    if(e.ctrlKey && e.key.toLowerCase()=="r"){
        e.preventDefault();
        reprintLastBill();
    }
});
</script>
</body>
</html>
