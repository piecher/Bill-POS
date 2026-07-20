<?php
// admin/purchase.php
// Purchase entry doubles as product creation: the first time you buy a
// product it's added to the product list automatically; every later
// purchase of the same name+unit just tops up its stock.
require_once '../includes/config.php';
require_once '../includes/stock_engine.php';
requireLogin('admin');
$db = getDB();
$msg=''; $msgType='';

// PCS first, then the rest of the inventory unit types.
$UNITS = ['PCS','KG','GRAM','LITRE','ML','POCKET','BOX'];

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $action = $_POST['action'] ?? 'save';

    if ($action === 'delete_purchase') {
        $delId = intval($_POST['purchase_id_pk'] ?? 0);
        try {
            $db->beginTransaction();
            reversePurchaseStock($db, $delId, $_SESSION['user_id']);
            $db->prepare("DELETE FROM purchases WHERE id=?")->execute([$delId]);
            $db->commit();
            $msg = 'Purchase entry deleted and stock adjusted back.';
            $msgType = 'success';
        } catch (Exception $e) {
            if ($db->inTransaction()) $db->rollBack();
            $msg = 'Error deleting purchase: '.$e->getMessage();
            $msgType = 'error';
        }
    } else {
        // action is 'save' (new entry) or editing an existing entry (edit_purchase_id set)
        $editId = intval($_POST['edit_purchase_id'] ?? 0);
        $productId = intval($_POST['product_id'] ?? 0);
        $newProductName = clean($_POST['new_product_name'] ?? '');
        $unit = in_array($_POST['unit'] ?? '', $UNITS) ? $_POST['unit'] : 'PCS';
        $qty = floatval($_POST['qty'] ?? 0);
        $price = floatval($_POST['price'] ?? 0);
        $total = round($qty * $price, 2);
        $sellingPrice = floatval($_POST['selling_price'] ?? 0);
        $purchase_date = $_POST['purchase_date'] ?? date('Y-m-d');
        $purchase_from = clean($_POST['purchase_from'] ?? '');

        if ($qty <= 0 || $price <= 0 || (!$productId && $newProductName === '')) {
            $msg = 'Select a product (or name a new one), and enter a valid quantity & price.';
            $msgType = 'error';
        } else {
            try {
                $db->beginTransaction();

                // "+ Add New Product" was chosen — create it now so this
                // purchase links to a real product like everything else.
                if (!$productId && $newProductName !== '') {
                    $chk = $db->prepare("SELECT id FROM products WHERE product_name=? AND unit=?");
                    $chk->execute([$newProductName, $unit]);
                    $existing = $chk->fetch();
                    if ($existing) {
                        $productId = (int)$existing['id'];
                        if ($sellingPrice > 0) {
                            $db->prepare("UPDATE products SET selling_price=? WHERE id=?")->execute([$sellingPrice, $productId]);
                        }
                    } else {
                        $db->prepare("INSERT INTO products (product_name, unit, selling_price, purchase_price, purchase_qty, cost_per_unit, stock_qty) VALUES (?,?,?,0,1,0,0)")
                           ->execute([$newProductName, $unit, $sellingPrice]);
                        $productId = (int)$db->lastInsertId();
                    }
                } elseif ($productId && $sellingPrice > 0) {
                    // Existing product chosen and a selling price was given — update it.
                    $db->prepare("UPDATE products SET selling_price=? WHERE id=?")->execute([$sellingPrice, $productId]);
                }

                $prodStmt = $db->prepare("SELECT product_name FROM products WHERE id=?");
                $prodStmt->execute([$productId]);
                $prodRow = $prodStmt->fetch();
                if (!$prodRow) throw new Exception('Product not found.');
                $itemName = $prodRow['product_name'];

                if ($editId > 0) {
                    // EDIT: undo what this purchase previously added to stock,
                    // update the row, then re-apply fresh with the new values.
                    reversePurchaseStock($db, $editId, $_SESSION['user_id']);

                    $chkExists = $db->prepare("SELECT purchase_id FROM purchases WHERE id=?");
                    $chkExists->execute([$editId]);
                    $existingRow = $chkExists->fetch();
                    if (!$existingRow) throw new Exception('Purchase entry not found.');
                    $pid = $existingRow['purchase_id'];

                    $db->prepare("UPDATE purchases SET item_name=?, product_id=?, qty=?, unit=?, price=?, total=?, purchase_date=?, purchase_from=? WHERE id=?")
                       ->execute([$itemName,$productId,$qty,$unit,$price,$total,$purchase_date,$purchase_from,$editId]);

                    applyPurchaseToStock($db, $productId, $qty, $total, $editId, $_SESSION['user_id']);
                    $msg = 'Purchase entry updated! ID: '.$pid.' — '.clean($itemName).' stock adjusted.';
                } else {
                    // NEW entry
                    $pid = generatePurchaseId();
                    $chkPid = $db->prepare("SELECT id FROM purchases WHERE purchase_id=?");
                    $tries = 0;
                    while (true) {
                        $chkPid->execute([$pid]);
                        if (!$chkPid->fetch()) break;
                        $pid = generatePurchaseId();
                        $tries++;
                        if ($tries > 20) {
                            $pid = $pid . '-' . substr(uniqid(), -4);
                            break;
                        }
                    }
                    $stmt = $db->prepare("INSERT INTO purchases (purchase_id,item_name,product_id,qty,unit,price,total,purchase_date,purchase_from,created_by) VALUES (?,?,?,?,?,?,?,?,?,?)");
                    $stmt->execute([$pid,$itemName,$productId,$qty,$unit,$price,$total,$purchase_date,$purchase_from,$_SESSION['user_id']]);
                    $purchaseId = (int)$db->lastInsertId();

                    applyPurchaseToStock($db, $productId, $qty, $total, $purchaseId, $_SESSION['user_id']);
                    $msg = 'Purchase saved! ID: '.$pid.' — '.clean($itemName).' added to stock'.($sellingPrice>0?' at ₹'.number_format($sellingPrice,2).' selling price':'').'.';
                }

                $db->commit();
                $msgType = 'success';
            } catch (Exception $e) {
                if ($db->inTransaction()) $db->rollBack();
                $msg = 'Error: '.$e->getMessage();
                $msgType = 'error';
            }
        }
    }
}

$products = $db->query("SELECT id, product_name, unit, selling_price, stock_qty FROM products WHERE is_active=1 ORDER BY product_name ASC")->fetchAll();

$purchases = $db->query("
    SELECT p.*, pr.stock_qty AS current_stock
    FROM purchases p
    LEFT JOIN products pr ON pr.id = p.product_id
    ORDER BY p.created_at DESC LIMIT 50
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Purchase Entry - Admin</title>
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
.topbar{padding:16px 28px;background:var(--sidebar);border-bottom:1px solid var(--border);}
.topbar h1{font-size:22px;font-weight:800;}
.content{padding:24px;}
.card{background:var(--card);border:1px solid var(--border);border-radius:16px;padding:24px;margin-bottom:24px;}
.card-title{font-size:22px;font-weight:800;margin-bottom:20px;}
.form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;}
.form-group{display:flex;flex-direction:column;gap:6px;}
.form-group label{font-size:15px;color:var(--muted);text-transform:uppercase;letter-spacing:1px;font-weight:600;}
.form-group input,.form-group select{padding:12px 14px;background:rgba(255,255,255,.06);border:1.5px solid var(--border);border-radius:10px;color:var(--text);font-size:16px;outline:none;}
.form-group input:focus,.form-group select:focus{border-color:var(--accent);}
.btn{padding:12px 22px;border-radius:10px;border:none;cursor:pointer;font-size:15px;font-weight:700;transition:.2s;}
.btn-primary{background:linear-gradient(135deg,var(--accent),var(--accent2));color:#fff;}
.alert{padding:12px 18px;border-radius:10px;margin-bottom:18px;font-size:14px;font-weight:600;}
.alert-success{background:rgba(86,211,100,.12);border:1px solid rgba(86,211,100,.3);color:var(--accent4);}
.alert-error{background:rgba(248,81,73,.12);border:1px solid rgba(248,81,73,.3);color:var(--red);}
table{width:100%;border-collapse:collapse;}
th{font-size:13px;color:var(--muted);text-transform:uppercase;letter-spacing:1px;padding:9px 10px;border-bottom:1px solid var(--border);text-align:left;font-weight:700;}
td{padding:11px 10px;border-bottom:1px solid rgba(48,54,61,.5);font-size:16px;}
tr:last-child td{border-bottom:none;}tr:hover td{background:rgba(255,255,255,.02);}
.stock-ok{color:var(--accent4);font-weight:700;}
.stock-low{color:var(--red);font-weight:700;}
.new-prod-row{display:none;}
.new-prod-row.show{display:flex;}
.btn-sm{padding:6px 10px;font-size:14px;}
.btn-edit{background:rgba(148,102,21,.15);color:var(--accent2);border:1px solid rgba(148,102,21,.3);}
.btn-del{background:rgba(248,81,73,.12);color:var(--red);border:1px solid rgba(248,81,73,.25);}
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
  <div class="topbar"><h1>🛒 Purchase Entry</h1></div>
  <div class="content">
    <?php if($msg): ?><div class="alert alert-<?= $msgType ?>"> <?= $msgType==='success'?'✅':'⚠️' ?> <?= $msg ?></div><?php endif; ?>
    <div class="card">
      <div class="card-title" id="formTitle">➕ New Purchase Entry</div>
      <p style="color:var(--muted);font-size:14px;margin-top:-12px;margin-bottom:16px">Buying a product for the first time? Pick "+ Add New Product" and set its selling price here — it'll appear on the cashier screen right away.</p>
      <form method="POST" id="purchaseForm">
        <input type="hidden" name="action" id="formAction" value="save">
        <input type="hidden" name="edit_purchase_id" id="editPurchaseId" value="">
        <div class="form-grid">
          <div class="form-group" style="grid-column:1/-1">
            <label>Product*</label>
            <select name="product_id" id="productSelect" onchange="onProductChange()">
              <option value="">-- Choose Product --</option>
              <?php foreach($products as $p): ?>
              <option value="<?= $p['id'] ?>" data-unit="<?= $p['unit'] ?>" data-price="<?= $p['selling_price'] ?>" data-stock="<?= $p['stock_qty'] ?>"><?= clean($p['product_name']) ?> (<?= $p['unit'] ?> · current stock: <?= rtrim(rtrim(number_format($p['stock_qty'],3),'0'),'.') ?>)</option>
              <?php endforeach; ?>
              <option value="__new__">➕ Add New Product…</option>
            </select>
          </div>
          <div class="form-group new-prod-row" id="newProdRow" style="grid-column:1/-1">
            <label>New Product Name</label>
            <input type="text" name="new_product_name" id="newProdName" placeholder="e.g. USB Cable Type-C">
          </div>
          <div class="form-group"><label>Quantity*</label><input type="number" name="qty" id="qty" step="0.001" min="0.001" placeholder="0.000" required oninput="calcTotal()"></div>
          <div class="form-group"><label>Unit</label>
            <select name="unit" id="unitSelect">
              <?php foreach($UNITS as $u): ?><option value="<?= $u ?>"><?= $u ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="form-group"><label>Purchase Price/Unit (₹)*</label><input type="number" name="price" id="price" step="0.01" min="0.01" placeholder="0.00" required oninput="calcTotal()"></div>
          <div class="form-group"><label>Total Paid (₹)</label><input type="number" id="total" readonly style="opacity:.6"></div>
          <div class="form-group"><label>Selling Price (₹)</label><input type="number" name="selling_price" id="sellingPrice" step="0.01" min="0" placeholder="0.00"></div>
          <div class="form-group"><label>Purchase Date*</label><input type="date" name="purchase_date" id="purchaseDate" value="<?= date('Y-m-d') ?>" required></div>
          <div class="form-group"><label>Purchased From</label><input type="text" name="purchase_from" id="purchaseFrom" placeholder="Supplier name"></div>
        </div>
        <div style="margin-top:16px;display:flex;gap:10px">
          <button type="submit" class="btn btn-primary" id="submitBtn">💾 Save Purchase &amp; Update Stock</button>
          <button type="button" class="btn" id="cancelEditBtn" style="display:none;background:#e7e0d6;color:var(--text)" onclick="cancelEdit()">✖ Cancel Edit</button>
        </div>
      </form>
    </div>
    <div class="card">
      <div class="card-title">📋 Recent Purchases</div>
      <div style="overflow-x:auto">
      <table>
        <thead><tr><th>Purchase ID</th><th>Product</th><th>Qty</th><th>Unit</th><th>Price Paid</th><th>Total</th><th>Purchase Date</th><th>From</th><th>Stock Now</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach($purchases as $p): ?>
          <tr>
            <td style="font-weight:700;color:var(--accent3)"><?= clean($p['purchase_id']) ?></td>
            <td><?= clean($p['item_name']) ?></td>
            <td><?= $p['qty'] ?></td>
            <td><?= clean($p['unit']) ?></td>
            <td>₹<?= number_format($p['price'],2) ?></td>
            <td style="font-weight:700;color:var(--accent4)">₹<?= number_format($p['total'],2) ?></td>
            <td><?= date('d/m/Y',strtotime($p['purchase_date'])) ?></td>
            <td style="color:var(--muted)"><?= clean($p['purchase_from']) ?></td>
            <td>
              <?php if($p['product_id']): ?>
                <span class="<?= $p['current_stock']<=0?'stock-low':'stock-ok' ?>"><?= rtrim(rtrim(number_format($p['current_stock'],3),'0'),'.') ?></span>
              <?php else: ?>
                <span style="color:var(--muted);font-size:12px">not linked</span>
              <?php endif; ?>
            </td>
            <td style="white-space:nowrap">
              <?php if($p['product_id']): ?>
              <button type="button" class="btn btn-sm btn-edit"
                onclick="editPurchase(<?= $p['id'] ?>, '<?= $p['product_id'] ?>', '<?= $p['unit'] ?>', '<?= $p['qty'] ?>', '<?= $p['price'] ?>', '<?= $p['purchase_date'] ?>', '<?= addslashes(clean($p['purchase_from'])) ?>')">✏️</button>
              <?php else: ?>
              <span title="Not linked to a product — edit disabled, delete only" style="color:var(--muted);font-size:12px">—</span>
              <?php endif; ?>
              <form method="POST" style="display:inline" onsubmit="return confirm('Delete this purchase entry? Stock will be reduced back by the amount it added.')">
                <input type="hidden" name="action" value="delete_purchase">
                <input type="hidden" name="purchase_id_pk" value="<?= $p['id'] ?>">
                <button type="submit" class="btn btn-sm btn-del">🗑️</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if(empty($purchases)): ?><tr><td colspan="10" style="text-align:center;color:var(--muted);padding:28px">No purchase entries yet</td></tr><?php endif; ?>
        </tbody>
      </table>
      </div>
    </div>
  </div>
</div>
<script>
function calcTotal(){
  const q=parseFloat(document.getElementById('qty').value)||0;
  const p=parseFloat(document.getElementById('price').value)||0;
  document.getElementById('total').value=(q*p).toFixed(2);
}
function onProductChange(){
  const sel = document.getElementById('productSelect');
  const newRow = document.getElementById('newProdRow');
  const newNameInput = document.getElementById('newProdName');
  const unitSelect = document.getElementById('unitSelect');
  const sellingPriceInput = document.getElementById('sellingPrice');

  if (sel.value === '__new__') {
    newRow.classList.add('show');
    newNameInput.required = true;
    unitSelect.disabled = false;
    sellingPriceInput.placeholder = '0.00 (required for a new product)';
  } else {
    newRow.classList.remove('show');
    newNameInput.required = false;
    const opt = sel.options[sel.selectedIndex];
    if (opt && opt.dataset.unit) {
      unitSelect.value = opt.dataset.unit;
      sellingPriceInput.value = opt.dataset.price && opt.dataset.price != '0' ? opt.dataset.price : '';
      sellingPriceInput.placeholder = '0.00 (leave blank to keep current price)';
    }
  }
}

function editPurchase(purchaseId, productId, unit, qty, price, purchaseDate, purchaseFrom){
  document.getElementById('formAction').value = 'save';
  document.getElementById('editPurchaseId').value = purchaseId;
  document.getElementById('productSelect').value = productId;
  document.getElementById('newProdRow').classList.remove('show');
  document.getElementById('newProdName').required = false;
  document.getElementById('unitSelect').value = unit;
  document.getElementById('qty').value = qty;
  document.getElementById('price').value = price;
  document.getElementById('purchaseDate').value = purchaseDate;
  document.getElementById('purchaseFrom').value = purchaseFrom;
  document.getElementById('sellingPrice').value = '';
  document.getElementById('sellingPrice').placeholder = '0.00 (leave blank to keep current price)';
  calcTotal();

  document.getElementById('formTitle').textContent = '✏️ Edit Purchase Entry';
  document.getElementById('submitBtn').textContent = '💾 Update Purchase & Stock';
  document.getElementById('cancelEditBtn').style.display = 'inline-block';

  document.getElementById('purchaseForm').scrollIntoView({behavior:'smooth', block:'start'});
}

function cancelEdit(){
  document.getElementById('purchaseForm').reset();
  document.getElementById('formAction').value = 'save';
  document.getElementById('editPurchaseId').value = '';
  document.getElementById('newProdRow').classList.remove('show');
  document.getElementById('purchaseDate').value = '<?= date('Y-m-d') ?>';
  document.getElementById('total').value = '';

  document.getElementById('formTitle').textContent = '➕ New Purchase Entry';
  document.getElementById('submitBtn').textContent = '💾 Save Purchase & Update Stock';
  document.getElementById('cancelEditBtn').style.display = 'none';
}
</script>
</body>
</html>
