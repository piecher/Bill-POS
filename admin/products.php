<?php
require_once '../includes/config.php';
requireLogin('admin');
$db = getDB();
$msg = ''; $msgType = '';

$UNITS = ['PCS','KG','GRAM','LITRE','ML','POCKET','BOX'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'edit') {
        $id = intval($_POST['product_id']);
        $name = clean($_POST['product_name'] ?? '');
        $unit = in_array($_POST['unit'] ?? '', $UNITS) ? $_POST['unit'] : 'PCS';
        $price = floatval($_POST['selling_price'] ?? 0);
        if (!$name || $price <= 0) { $msg = 'Product name and selling price are required.'; $msgType = 'error'; }
        else {
            $stmt = $db->prepare("UPDATE products SET product_name=?, unit=?, selling_price=? WHERE id=?");
            $stmt->execute([$name,$unit,$price,$id]);
            $msg = 'Product updated!'; $msgType = 'success';
        }
    } elseif ($action === 'toggle') {
        $id = intval($_POST['product_id']); $is = intval($_POST['is_active']);
        $db->prepare("UPDATE products SET is_active=? WHERE id=?")->execute([$is,$id]);
        $msg = 'Product status updated.'; $msgType = 'success';
    }
    // Note: products are created via Purchase Entry, not here — stock and
    // product creation always go together so the two never drift apart.
    // Deleting a product here is intentionally not offered either: it
    // would orphan its purchase/sale history. Deactivate instead.
}
$products = $db->query("SELECT * FROM products ORDER BY is_active DESC, product_name ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Products - Admin</title>
<style>
:root { --bg:#f4ede4;--sidebar:#f1f5f9;--card:#fffaf4;--accent:#8a4b1f;--accent2:#946615;--accent3:#6b4527;--accent4:#356b40;--text:#2c221d;--muted:#5c4a3a;--border:#c2a98a;--red:#b3392a;--gold:#a9762f; }
*{box-sizing:border-box;margin:0;padding:0;}
body{background:var(--bg);color:var(--text);font-family:'Segoe UI',Arial,sans-serif;display:flex;min-height:100vh;font-size:18px;}
.sidebar{width:260px;height:100vh;background:var(--sidebar);border-right:1px solid var(--border);display:flex;flex-direction:column;position:fixed;left:0;top:0;z-index:100;overflow:hidden;}
.sidebar-menu{flex:1;overflow-y:auto;overflow-x:hidden;padding-bottom:10px;}
.sidebar-menu::-webkit-scrollbar{width:6px;}
.sidebar-menu::-webkit-scrollbar-thumb{background:var(--border);border-radius:10px;}
.sidebar-logo{padding:24px 20px;border-bottom:1px solid var(--border);text-align:center;}
.sidebar-logo .icon{font-size:40px;}.sidebar-logo .name{font-size:28px;font-weight:800;color:var(--gold);}
.sidebar-logo .role{font-size:14px;color:var(--red);letter-spacing:2px;text-transform:uppercase;background:rgba(138,75,31,.12);padding:3px 10px;border-radius:12px;display:inline-block;margin-top:4px;}
.nav-section{padding:16px 12px 8px;font-size:10px;color:var(--muted);letter-spacing:2px;text-transform:uppercase;font-weight:700;}
.nav-item{display:flex;align-items:center;gap:12px;padding:12px 20px;color:#3a2e26;text-decoration:none;border-radius:10px;margin:2px 8px;font-size:18px;font-weight:700;transition:.2s;cursor:pointer;}
.nav-item:hover{background:var(--accent);color:#fffaf4;}
.nav-item.active{background:#5a4030;border-left:3px solid var(--gold);padding-left:17px;color:#ffe9c7;}
.nav-item .icon{font-size:18px;min-width:22px;}
.logout-btn{margin:auto 12px 20px;display:flex;align-items:center;gap:10px;padding:12px 16px;background:rgba(248,81,73,.1);color:var(--red);border:1px solid rgba(248,81,73,.25);border-radius:10px;cursor:pointer;font-size:18px;font-weight:600;text-decoration:none;}
.logout-btn:hover{background:#F85149;color:white;}
.main{margin-left:260px;flex:1;display:flex;flex-direction:column;}
.topbar{padding:16px 28px;background:var(--sidebar);border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;}
.topbar h1{font-size:22px;font-weight:800;}
.content{padding:28px;flex:1;}
.card{background:var(--card);border:1px solid var(--border);border-radius:16px;padding:24px;margin-bottom:24px;}
.card-title{font-size:22px;font-weight:800;margin-bottom:20px;}
.form-group{display:flex;flex-direction:column;gap:6px;}
.form-group label{font-size:15px;color:var(--muted);text-transform:uppercase;letter-spacing:1px;font-weight:600;}
.form-group input,.form-group select{padding:12px 14px;background:rgba(255,255,255,.06);border:1.5px solid var(--border);border-radius:10px;color:var(--text);font-size:18px;outline:none;}
.btn{padding:12px 22px;border-radius:10px;border:none;cursor:pointer;font-size:15px;font-weight:700;}
.btn-primary{background:linear-gradient(135deg,var(--accent),var(--accent2));color:#fff;}
.btn-sm{padding:7px 14px;font-size:13px;}
.btn-edit{background:rgba(121,192,255,.15);color:var(--accent3);border:1px solid rgba(121,192,255,.3);}
.btn-toggle-off{background:rgba(248,81,73,.12);color:var(--red);border:1px solid rgba(248,81,73,.25);}
.btn-toggle-on{background:rgba(86,211,100,.12);color:var(--accent4);border:1px solid rgba(86,211,100,.25);}
table{width:100%;border-collapse:collapse;}
th{font-size:14px;color:var(--muted);text-transform:uppercase;letter-spacing:1px;padding:10px 12px;border-bottom:1px solid var(--border);text-align:left;font-weight:700;}
td{padding:13px 12px;border-bottom:1px solid rgba(48,54,61,.5);font-size:17px;}
tr:last-child td{border-bottom:none;}tr:hover td{background:rgba(255,255,255,.02);}
.alert{padding:12px 18px;border-radius:10px;margin-bottom:18px;font-size:14px;font-weight:600;}
.alert-success{background:rgba(86,211,100,.12);border:1px solid rgba(86,211,100,.3);color:var(--accent4);}
.alert-error{background:rgba(248,81,73,.12);border:1px solid rgba(248,81,73,.3);color:var(--red);}
.badge-active{background:rgba(86,211,100,.15);color:var(--accent4);padding:3px 10px;border-radius:12px;font-size:12px;font-weight:700;}
.badge-inactive{background:rgba(248,81,73,.12);color:var(--red);padding:3px 10px;border-radius:12px;font-size:12px;font-weight:700;}
.stock-ok{color:var(--accent4);font-weight:700;}
.stock-low{color:var(--red);font-weight:700;}
.modal{display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,.7);z-index:1000;align-items:center;justify-content:center;}
.modal.open{display:flex;}
.modal-box{background:var(--card);border:1px solid var(--border);border-radius:20px;padding:32px;width:100%;max-width:440px;}
.modal-title{font-size:20px;font-weight:800;margin-bottom:20px;}
</style>
</head>
<body>
<div class="sidebar">
  <div class="sidebar-logo"><div class="icon">🏪</div><div class="name">SHOP</div><div class="role">👑 Admin</div></div>
  <div class="sidebar-menu"><?php include '../includes/admin_menu.php'; ?></div>
  <a class="logout-btn" href="../logout.php">🚪 Logout</a>
</div>
<div class="main">
  <div class="topbar">
    <h1>📦 Products</h1>
    <span style="color:var(--muted);font-size:16px"><?= count($products) ?> product(s) &nbsp;·&nbsp; <?= date('l, d M Y') ?></span>
  </div>
  <div class="content">
    <?php if($msg): ?><div class="alert alert-<?= $msgType ?>"> <?= $msgType==='success'?'✅':'⚠️' ?> <?= $msg ?></div><?php endif; ?>
    <div class="card">
      <p style="color:var(--muted)">New products are created automatically the first time you buy them in <a href="purchase.php" style="color:var(--accent);font-weight:700">Purchase Entry</a>. Use this page to rename a product, change its unit/selling price, or deactivate it.</p>
    </div>
    <div class="card">
      <div class="card-title">📋 All Products</div>
      <div style="overflow-x:auto">
      <table>
        <thead><tr><th>#</th><th>Product Name</th><th>Unit</th><th>Selling Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach($products as $i => $p): ?>
          <tr>
            <td style="color:var(--muted)"><?= $i+1 ?></td>
            <td style="font-weight:700;font-size:16px"><?= clean($p['product_name']) ?></td>
            <td><?= clean($p['unit']) ?></td>
            <td style="font-weight:800;color:var(--accent4);font-size:16px">₹<?= number_format($p['selling_price'],2) ?></td>
            <td class="<?= $p['stock_qty']<=0?'stock-low':'stock-ok' ?>"><?= rtrim(rtrim(number_format($p['stock_qty'],3),'0'),'.') ?></td>
            <td>
              <?php if($p['is_active']): ?><span class="badge-active">● ACTIVE</span>
              <?php else: ?><span class="badge-inactive">● INACTIVE</span><?php endif; ?>
            </td>
            <td style="display:flex;gap:8px;align-items:center">
              <button class="btn btn-sm btn-edit" onclick="openEdit(<?= htmlspecialchars(json_encode($p)) ?>)">✏️ Edit</button>
              <form method="POST" style="display:inline">
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                <input type="hidden" name="is_active" value="<?= $p['is_active'] ? 0 : 1 ?>">
                <button type="submit" class="btn btn-sm <?= $p['is_active'] ? 'btn-toggle-off' : 'btn-toggle-on' ?>"><?= $p['is_active'] ? '🔴 Deactivate' : '🟢 Activate' ?></button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if(empty($products)): ?><tr><td colspan="7" style="text-align:center;color:var(--muted);padding:28px">No products yet — add one via Purchase Entry</td></tr><?php endif; ?>
        </tbody>
      </table>
      </div>
    </div>
  </div>
</div>
<div class="modal" id="editModal">
  <div class="modal-box">
    <div class="modal-title">✏️ Edit Product</div>
    <form method="POST">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="product_id" id="edit_id">
      <div class="form-group" style="margin-bottom:14px"><label>Product Name*</label><input type="text" name="product_name" id="edit_name" required></div>
      <div class="form-group" style="margin-bottom:14px"><label>Unit*</label>
        <select name="unit" id="edit_unit" required>
          <?php foreach($UNITS as $u): ?><option value="<?= $u ?>"><?= $u ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group" style="margin-bottom:20px"><label>Selling Price (₹)*</label><input type="number" name="selling_price" id="edit_price" step="0.01" min="0.01" required></div>
      <div style="display:flex;gap:12px">
        <button type="submit" class="btn btn-primary" style="flex:1">💾 Save Changes</button>
        <button type="button" class="btn" onclick="document.getElementById('editModal').classList.remove('open')" style="background:rgba(255,255,255,.08);flex:1">Cancel</button>
      </div>
    </form>
  </div>
</div>
<script>
function openEdit(p){
  document.getElementById('edit_id').value = p.id;
  document.getElementById('edit_name').value = p.product_name;
  document.getElementById('edit_unit').value = p.unit;
  document.getElementById('edit_price').value = p.selling_price;
  document.getElementById('editModal').classList.add('open');
}
document.getElementById('editModal').addEventListener('click', function(e){ if(e.target===this) this.classList.remove('open'); });
</script>
</body>
</html>
