<?php
require_once '../includes/config.php';
requireLogin('cashier');
$user = getCurrentUser();
$db = getDB();

$cafeName = getSetting('cafe_name');
$cafeAddress = getSetting('cafe_address');
$cafeMobile = getSetting('cafe_mobile');
$cafeSlogan = getSetting('cafe_slogan');

$products = $db->query("SELECT * FROM products WHERE is_active=1 ORDER BY product_name ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Bill</title>
<style>
:root{
    --bg:#f4ede4; --panel:#f8f1e8; --card:#fffaf4;
    --accent:#8a4b1f; --accent2:#356b40; --accent3:#a9762f;
    --text:#2c221d; --muted:#5c4a3a; --border:#c2a98a;
    --red:#b3392a; --gold:#a9762f;
}
*{box-sizing:border-box;margin:0;padding:0;}
body{background:var(--bg);color:var(--text);font-family:'Tahoma','Segoe UI',Arial,sans-serif;min-height:100vh;}
.topbar{padding:14px 24px;background:var(--panel);border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;}
.topbar-title{font-size:22px;font-weight:900;color:var(--accent);}
.topbar a{padding:8px 16px;background:rgba(0,212,255,.1);color:var(--accent);border:1px solid rgba(0,212,255,.25);border-radius:9px;text-decoration:none;font-size:13px;font-weight:700}
.wrap{max-width:820px;margin:24px auto;padding:0 16px;}
.card{background:var(--card);border:1px solid var(--border);border-radius:16px;padding:20px;margin-bottom:16px;}
.search-row{display:flex;gap:10px;}
.search-row input{flex:1;height:48px;padding:0 16px;font-size:18px;border-radius:10px;border:1px solid var(--border);font-family:inherit;}
.btn{padding:12px 20px;border-radius:10px;border:none;cursor:pointer;font-size:15px;font-weight:800;font-family:inherit;}
.btn-load{background:var(--accent);color:#fff;}
.btn-save{background:#11a642;color:#fff;width:100%;padding:14px;font-size:17px;}
.btn-cancel{background:#cf271b;color:#fff;width:100%;padding:14px;font-size:17px;}
.btn-add-row{background:var(--accent2);color:#fff;}
.btn-remove{background:rgba(255,71,87,.12);color:var(--red);border:none;cursor:pointer;border-radius:7px;padding:6px 10px;font-size:14px;}
.bill-meta{display:flex;gap:20px;flex-wrap:wrap;margin-bottom:14px;font-size:15px;color:var(--muted);}
.bill-meta b{color:var(--text);}
.item-row{display:flex;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid var(--border);}
.item-row:last-child{border-bottom:none;}
.item-row .name{flex:1;font-weight:700;}
.qty-ctrl{display:flex;align-items:center;gap:6px;}
.qty-btn{width:30px;height:30px;border-radius:8px;border:none;cursor:pointer;font-size:17px;font-weight:900;}
.qty-minus{background:rgba(255,71,87,.15);color:var(--red);}
.qty-plus{background:rgba(0,255,136,.15);color:var(--accent2);}
.qty-val{width:48px;text-align:center;font-weight:800;font-size:16px;}
.price-disp{min-width:80px;text-align:right;font-weight:800;color:var(--accent2);}
.add-item-box{display:flex;gap:10px;margin-top:14px;position:relative;}
.add-item-box input{flex:1;height:44px;padding:0 14px;border-radius:10px;border:1px solid var(--border);font-family:inherit;font-size:15px;}
.suggest-list{position:absolute;top:48px;left:0;right:0;background:#fff;border:1px solid var(--border);border-radius:10px;max-height:220px;overflow-y:auto;z-index:5;display:none;}
.suggest-item{padding:10px 14px;cursor:pointer;border-bottom:1px solid #eee;}
.suggest-item:hover{background:var(--panel);}
.totals-box{background:#fcf7ef;border:1px solid var(--border);border-radius:14px;padding:14px;margin-top:14px;}
.total-row{display:flex;justify-content:space-between;padding:4px 0;font-size:17px;font-weight:700;}
.total-row.grand{font-size:24px;color:#f53127;border-top:1px solid var(--border);margin-top:6px;padding-top:8px;}
.discount-row{display:flex;align-items:center;gap:10px;margin-top:10px;}
.discount-row input{flex:1;padding:9px;border-radius:8px;border:1px solid var(--border);font-family:inherit;}
.reason-box{width:100%;padding:10px;border-radius:9px;border:1.5px solid var(--border);font-family:inherit;resize:vertical;margin-top:6px;}
.empty-msg{text-align:center;color:var(--muted);padding:30px;}
.badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:700;}
.badge.open{background:rgba(255,184,0,.15);color:#a9762f;}
.badge.completed{background:rgba(0,255,136,.12);color:var(--accent2);}
</style>
</head>
<body>
<div class="topbar">
  <div class="topbar-title">✏️ Edit Bill</div>
  <div style="display:flex;gap:10px">
    <a href="billing.php">← Back to Billing</a>
  </div>
</div>
<div class="wrap">
  <div class="card">
    <div class="search-row">
      <input type="text" id="billNoInput" placeholder="Enter bill number (e.g. TA1024)..." onkeydown="if(event.key==='Enter'){loadBill();}">
      <button class="btn btn-load" onclick="loadBill()">🔍 Load Bill</button>
    </div>
  </div>

  <div id="billArea"></div>
</div>

<script>
const MENU_ITEMS = <?= json_encode(array_map(function($p){
    return ['id'=>(int)$p['id'],'name'=>$p['product_name'],'price'=>(float)$p['selling_price']];
}, $products)) ?>;

let currentBill = null;   // raw bill row from server
let currentItems = [];    // editable working copy [{product_id,item_name,qty,price}]

// Auto-load if arrived via ?bill_no=XXXX
(function(){
    const params = new URLSearchParams(window.location.search);
    const preBillNo = params.get('bill_no');
    if(preBillNo){
        document.addEventListener('DOMContentLoaded', () => {
            document.getElementById('billNoInput').value = preBillNo;
            loadBill();
        });
    }
})();

async function loadBill(){
    const billNo = document.getElementById('billNoInput').value.trim();
    if(!billNo){ alert('Enter a bill number.'); return; }

    try{
        const r = await fetch('../api/get_bill.php?bill_no=' + encodeURIComponent(billNo));
        const d = await r.json();
        if(!d.success){ alert(d.error || 'Bill not found.'); return; }
        currentBill = d.bill;
        currentItems = d.items.map(i => ({
            product_id: i.product_id, item_name: i.item_name,
            qty: parseFloat(i.qty), price: parseFloat(i.price)
        }));
        renderBill();
    }catch(e){
        alert('Could not load bill. Check connection.');
    }
}

function renderBill(){
    const b = currentBill;
    const statusBadge = b.status === 'open'
        ? '<span class="badge open">OPEN</span>'
        : '<span class="badge completed">COMPLETED</span>';

    const isLocked = false;

    let html = `<div class="card">
        <div class="bill-meta">
            <div><b>Bill No:</b> ${b.bill_no}</div>
            <div>${statusBadge}</div>
        </div>
        <div id="itemRows"></div>
        ${!isLocked ? `
        <div class="add-item-box">
            <input type="text" id="addItemSearch" placeholder="Type item name to add..." oninput="filterSuggest(this.value)" onkeydown="if(event.key==='Enter'){event.preventDefault();addFirstSuggestion();}">
            <div class="suggest-list" id="suggestList"></div>
        </div>
        <div class="discount-row">
            <label style="font-weight:700;color:#ed330e">Discount (₹):</label>
            <input type="number" id="discountInput" min="0" value="${parseFloat(b.discount)}" oninput="recalc()">
        </div>` : ''}
        <div class="totals-box" id="totalsBox"></div>
        ${!isLocked ? `
        <div style="margin-top:14px">
            <label style="font-weight:700;font-size:14px;color:var(--muted)">Reason for edit (required):</label>
            <textarea class="reason-box" id="editReason" rows="2" placeholder="e.g. Customer left without ordering fries"></textarea>
        </div>
        <button class="btn btn-save" style="margin-top:16px" onclick="saveAndReprint()">💾 Save &amp; Reprint</button>
		<button class="btn btn-cancel" style="margin-top:16px" onclick="cancelBill()">❌ CANCEL BILL</button>
        ` : ''}
    </div>`;

    document.getElementById('billArea').innerHTML = html;
    renderItemRows(isLocked);
    recalc();
}

function renderItemRows(isLocked){
    const box = document.getElementById('itemRows');
    if(currentItems.length === 0){
        box.innerHTML = '<div class="empty-msg">No items left — saving now will cancel this bill.</div>';
        return;
    }
    if(isLocked){
        box.innerHTML = currentItems.map(it => `
            <div class="item-row">
                <div class="name">${it.item_name}</div>
                <div class="qty-val">x${it.qty}</div>
                <div class="price-disp">₹${(it.qty*it.price).toFixed(2)}</div>
            </div>
        `).join('');
        return;
    }
    box.innerHTML = currentItems.map((it, idx) => `
        <div class="item-row">
            <div class="name">${it.item_name}</div>
            <div class="qty-ctrl">
                <button class="qty-btn qty-minus" onclick="changeQty(${idx},-1)">−</button>
                <div class="qty-val">${it.qty}</div>
                <button class="qty-btn qty-plus" onclick="changeQty(${idx},1)">+</button>
            </div>
            <div class="price-disp">₹${(it.qty*it.price).toFixed(2)}</div>
            <button class="btn-remove" onclick="removeItem(${idx})">✕</button>
        </div>
    `).join('');
}

function changeQty(idx, delta){
    currentItems[idx].qty = Math.max(0, currentItems[idx].qty + delta);
    if(currentItems[idx].qty === 0){
        currentItems.splice(idx,1);
    }
    renderItemRows();
    recalc();
}

function removeItem(idx){
    currentItems.splice(idx,1);
    renderItemRows();
    recalc();
}

function filterSuggest(q){
    q = q.toLowerCase().trim();
    const list = document.getElementById('suggestList');
    if(!q){ list.style.display='none'; list.innerHTML=''; return; }
    const matches = MENU_ITEMS.filter(m => m.name.toLowerCase().includes(q)).slice(0,8);
    if(matches.length === 0){ list.style.display='none'; return; }
    list.innerHTML = matches.map(m =>
        `<div class="suggest-item" onclick="addMenuItem(${m.id})">${m.name} — ₹${m.price.toFixed(2)}</div>`
    ).join('');
    list.style.display='block';
    window.firstSuggestId = matches[0].id;
}

function addFirstSuggestion(){
    if(window.firstSuggestId) addMenuItem(window.firstSuggestId);
}

function addMenuItem(id){
    const m = MENU_ITEMS.find(x => x.id === id);
    if(!m) return;
    const existing = currentItems.find(i => i.product_id === id);
    if(existing){ existing.qty += 1; }
    else { currentItems.push({product_id:id, item_name:m.name, qty:1, price:m.price}); }
    document.getElementById('addItemSearch').value='';
    document.getElementById('suggestList').style.display='none';
    renderItemRows();
    recalc();
}

function recalc(){
    const subtotal = currentItems.reduce((s,i)=>s+(i.qty*i.price),0);
    const discount = parseFloat(document.getElementById('discountInput')?.value || 0);
    const grand = Math.max(0, subtotal - discount);
    document.getElementById('totalsBox').innerHTML = `
        <div class="total-row"><span>Subtotal</span><span>₹${subtotal.toFixed(2)}</span></div>
        <div class="total-row"><span>Discount</span><span>-₹${discount.toFixed(2)}</span></div>
        <div class="total-row grand"><span>TOTAL</span><span>₹${grand.toFixed(2)}</span></div>
    `;
}

async function saveAndReprint(){
    const reason = document.getElementById('editReason').value.trim();
    if(!reason){ alert('Please enter a reason for this edit.'); return; }

    if(currentItems.length === 0){
        if(!confirm('All items removed — this will CANCEL the bill entirely. Continue?')) return;
    }

    const discount = parseFloat(document.getElementById('discountInput').value || 0);

    const payload = {
        bill_id: currentBill.id,
        items: currentItems,
        discount: discount,
        reason: reason
    };

    try{
        const r = await fetch('../api/update_bill.php', {
            method:'POST',
            headers:{'Content-Type':'application/json'},
            body: JSON.stringify(payload)
        });
        const d = await r.json();
        if(!d.success){ alert(d.error || 'Update failed.'); return; }

        if(d.cancelled){
            alert('Bill fully cancelled.');
            document.getElementById('billArea').innerHTML = '';
            document.getElementById('billNoInput').value='';
            return;
        }

        printRevisedBill(d.bill, d.items);
    }catch(e){
        alert('Could not save changes. Check connection.');
    }
}


// Builds the exact same receipt layout/CSS as billing.php's printBill(),
// so a reprinted/revised bill looks identical to the original one —
// just with a small "REVISED COPY" tag so staff/customer can tell it
// was corrected.
function buildRevisedCustomerHtml(bill, items){
    const cafeName = <?= json_encode($cafeName) ?>;
    const cafeAddr = <?= json_encode($cafeAddress) ?>;
    const cafeMob = <?= json_encode($cafeMobile) ?>;
    const cafeSlogan = <?= json_encode($cafeSlogan) ?>;
    const now = new Date();
    const dateStr = now.toLocaleDateString('en-IN');
    const timeStr = now.toLocaleTimeString('en-IN');

    const subtotal = parseFloat(bill.subtotal);
    const discount = parseFloat(bill.discount);
    const grandTotal = parseFloat(bill.grand_total);
    const receivedCash = parseFloat(bill.received_cash);
    const changeGiven = parseFloat(bill.change_given);

    let html = `<style>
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
        .revised-tag{text-align:center;font-weight:900;font-size:14px;background:#000;color:#fff;padding:3px 0;margin-bottom:4px;}
    </style>`;

    html += `<div class="revised-tag">*** REVISED COPY ***</div>`;

    html += `<div class="hdr">`;
    html += `<div class="hdr-name">${cafeName}</div>`;
    if(cafeSlogan) html += `<div class="hdr-line">${cafeSlogan}</div>`;
    if(cafeAddr)   html += `<div class="hdr-line">${cafeAddr}</div>`;
    if(cafeMob)    html += `<div class="hdr-line">📞 ${cafeMob}</div>`;
    html += `</div><hr>`;

    html += `<table class="info-table">
        <tr>
			<td colspan="3" style="text-align:center;font-size:18px;font-weight:bold;">
				*** REVISED BILL ***
			</td>
		</tr>
		<tr><td>Bill No</td><td>:</td><td>${bill.bill_no}</td></tr>
        <tr><td>Date</td><td>:</td><td>${dateStr}</td></tr>
        <tr><td>Time</td><td>:</td><td>${timeStr}</td></tr>
    </table><hr>`;

    html += `<div class="head-row"><span>ITEM</span><span class="qty">QTY</span><span class="amt">AMT</span></div><hr>`;
    items.forEach(i=>{
        html += `<div class="item-row"><span>${i.item_name}</span><span class="qty">${parseFloat(i.qty)}</span><span class="amt">₹${(parseFloat(i.qty)*parseFloat(i.price)).toFixed(2)}</span></div>`;
    });
    html += `<hr><div class="summary-row"><span>Subtotal</span><span>₹${subtotal.toFixed(2)}</span></div>`;
    if(discount>0) html += `<div class="summary-row"><span>Discount</span><span>-₹${discount.toFixed(2)}</span></div>`;
    html += `<div class="grand-row"><span>GRAND TOTAL</span><span>₹${grandTotal.toFixed(2)}</span></div>`;
    html += `<div class="meta-row"><span>Payment</span><span>${bill.payment_mode}</span></div>`;
    if(bill.payment_mode==='CASH'){
        html += `<div class="meta-row"><span>Received</span><span>₹${receivedCash.toFixed(2)}</span></div>`;
        html += `<div class="meta-row"><span>Change</span><span>₹${changeGiven.toFixed(2)}</span></div>`;
    }
    html += `<hr><p style="text-align:center;font-size:17px"><b>THANK YOU! VISIT AGAIN</b></p>`;
    return html;
}

function printRevisedBill(bill, items){
    showLoading("Printing Revised Bill...");
    openPrint(buildRevisedCustomerHtml(bill, items), 'Revised Bill', hideLoading);
}

function showLoading(msg){
    let el = document.getElementById('loadingOverlay');
    if(!el){
        el = document.createElement('div');
        el.id = 'loadingOverlay';
        el.style.cssText = 'display:flex;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,.55);z-index:9999;justify-content:center;align-items:center;';
        el.innerHTML = `<div style="background:#162040;padding:24px 36px;border-radius:14px;text-align:center;color:#fff;min-width:240px;">
            <div style="font-size:34px;">⏳</div>
            <div id="loadingText" style="margin-top:12px;font-size:16px;font-weight:bold;">${msg}</div>
        </div>`;
        document.body.appendChild(el);
    } else {
        el.style.display = 'flex';
        document.getElementById('loadingText').textContent = msg;
    }
}
function hideLoading(){
    const el = document.getElementById('loadingOverlay');
    if(el) el.style.display = 'none';
}

// Same auto-closing print-popup pattern as billing.php's openPrint():
// opens the ticket, triggers print, and closes the window itself once
// printing is done (or after a short safety timeout) — no manual close
// needed by the cashier.
function openPrint(html, label, onDone){
    const w = window.open('', '_blank', 'width=400,height=600');
    const autoClose = `<scr`+`ipt>
        function __doClose(){ try{ window.close(); }catch(e){} }
        window.onafterprint = __doClose;
        setTimeout(__doClose, 1500);
        document.addEventListener('keydown', function(e){
            if(e.key === 'Enter'){ e.preventDefault(); window.print(); }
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
        const checkClosed = setInterval(()=>{
            if(w.closed) finish();
        }, 100);
        const safety = setTimeout(()=>{
            if(!w.closed){ try{ w.close(); }catch(e){} }
            finish();
        }, 2500);
    }, 400);
}
async function cancelBill() {

    if (!currentBill) {
        alert("No bill loaded.");
        return;
    }

    const reason = prompt("Enter cancellation reason:");

    if (reason === null) return;

    if (reason.trim() === "") {
        alert("Cancellation reason is required.");
        return;
    }

    if (!confirm("Are you sure you want to cancel this bill?")) {
        return;
    }

    try {

        const response = await fetch("../api/cancel_bill.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify({
                bill_no: currentBill.bill_no,
                reason: reason
            })
        });

        const result = await response.json();

        if (result.success) {

            alert("Bill cancelled successfully.");

            document.getElementById("billArea").innerHTML = "";
            document.getElementById("billNoInput").value = "";

            currentBill = null;
            currentItems = [];

        } else {

            alert(result.message || result.error || "Unable to cancel bill.");

        }

    } catch (e) {

        alert("Server connection failed.");

    }

}
</script>
</body>
</html>
