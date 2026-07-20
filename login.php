<?php
require_once 'includes/config.php';

if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'];
    $redirects = ['admin'=>'admin/dashboard.php','cashier'=>'cashier/billing.php'];
    header('Location: ' . BASE_URL . ($redirects[$role] ?? 'login.php'));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($username && $password) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            $redirects = ['admin'=>'admin/dashboard.php','cashier'=>'cashier/billing.php'];
            header('Location: ' . BASE_URL . ($redirects[$user['role']] ?? ''));
            exit;
        } else {
            $error = 'Invalid username or password.';
        }
    } else {
        $error = 'Please enter username and password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cafe Billing - Login</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body{
    min-height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;

    font-family:'Segoe UI',Arial,sans-serif;

    background:#f4ede4;

    background-image:
    radial-gradient(circle at top right,#e6d4be 0%,transparent 35%),
    radial-gradient(circle at bottom left,#d7b893 0%,transparent 40%);
}
  .login-card{

    width:100%;
    max-width:450px;

    background:#fffaf4;

    border:1px solid #c2a98a;

    border-radius:22px;

    padding:45px;

    box-shadow:0 18px 45px rgba(76,50,36,.12);

    text-align:center;
}
  .logo{
    width:90px;
    height:90px;
    margin:0 auto 15px;
    display:flex;
    align-items:center;
    justify-content:center;
}

.logo img{
    width:100%;
    height:100%;
    object-fit:contain;
}
  .cafe-name{

    font-size:34px;

    font-weight:900;

    color:#8a4b1f;

    letter-spacing:2px;

    margin-bottom:6px;
}
  .slogan{

    color:#6b4527;

    font-size:16px;

    margin-bottom:32px;
}
  .form-group { margin-bottom: 18px; text-align: left; }
  .form-group label{

    color:#5c4a3a;

    font-size:15px;

    font-weight:700;

    margin-bottom:8px;
}
  .form-group input{

    width:100%;

    padding:15px 18px;

    border-radius:10px;

    border:1px solid #c2a98a;

    background:#fff;

    color:#2c221d;

    font-size:17px;

    outline:none;
}

.form-group input:focus{

    border-color:#8a4b1f;

    box-shadow:0 0 0 4px rgba(138,75,31,.12);

}

.form-group input::placeholder{

    color:#999;
}
  .btn-login{

    width:100%;

    padding:16px;

    background:linear-gradient(135deg,#8a4b1f,#a9762f);

    color:#fff;

    font-size:19px;

    font-weight:800;

    border:none;

    border-radius:10px;

    cursor:pointer;

    transition:.25s;
}

.btn-login:hover{

    transform:translateY(-2px);

    box-shadow:0 10px 25px rgba(138,75,31,.25);

}
  .btn-login:active { transform: translateY(0); }
  .error-msg{

    background:#fdeaea;

    border:1px solid #f2b5b5;

    color:#b3392a;

    padding:14px;

    border-radius:10px;

    margin-bottom:18px;

    font-size:15px;

}
  .role-badges { display: flex; gap: 8px; justify-content: center; margin-top: 28px; flex-wrap: wrap; }
  .badge{

    padding:7px 14px;

    border-radius:20px;

    font-size:12px;

    font-weight:700;
}

.badge-admin{
    background:#fdeaea;
    color:#b3392a;
}

.badge-cashier{
    background:#eaf7ee;
    color:#356b40;
}

.badge-kitchen{
    background:#fff4df;
    color:#946615;
}

.badge-main{
    background:#efe7dd;
    color:#6b4527;
}
  .version{

    color:#7a6a5d;

    font-size:13px;

    margin-top:20px;
}
</style>
</head>
<body>
<div class="login-card">
  <div class="logo">
    <div style="font-size:60px">🏪</div>
</div>
  <div class="cafe-name" id="cafeName">SHOP</div>
  <div class="slogan" id="cafeSlogan">Shop Billing & Inventory System</div>
  <?php if ($error): ?>
  <div class="error-msg">⚠️ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>
  <form method="POST">
    <div class="form-group">
      <label>Username</label>
      <input type="text" name="username" placeholder="Enter username" required autofocus value="<?= clean($_POST['username'] ?? '') ?>">
    </div>
    <div class="form-group">
      <label>Password</label>
      <input type="password" name="password" placeholder="Enter password" required>
    </div>
    <button type="submit" class="btn-login">🔐 LOGIN</button>
  </form>
  <div class="role-badges">
    <span class="badge badge-admin">ADMIN</span>
    <span class="badge badge-cashier">CASHIER</span>
  </div>
  <div class="version">Shop Billing System v<?= APP_VERSION ?></div>
</div>
<script>
fetch('api/get_settings.php').then(r=>r.json()).then(d=>{
  if(d.cafe_name) document.getElementById('cafeName').textContent = d.cafe_name.toUpperCase();
  if(d.cafe_slogan) document.getElementById('cafeSlogan').textContent = d.cafe_slogan;
}).catch(()=>{});
</script>
</body>
</html>
