<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<div class="nav-section">Main</div>

<a class="nav-item <?= $currentPage=='dashboard.php'?'active':'' ?>" href="dashboard.php"><span class="icon">📊</span> Dashboard</a>
<a class="nav-item <?= $currentPage=='purchase.php'?'active':'' ?>" href="purchase.php"><span class="icon">🛒</span> Purchase Entry</a>
<a class="nav-item <?= $currentPage=='products.php'?'active':'' ?>" href="products.php"><span class="icon">📦</span> Products</a>
<a class="nav-item <?= $currentPage=='employees.php'?'active':'' ?>" href="employees.php"><span class="icon">🧑</span> Employee Details</a>
<a class="nav-item <?= $currentPage=='expenses.php'?'active':'' ?>" href="expenses.php"><span class="icon">💰</span> Expenses</a>

<div class="nav-section">Reports</div>

<a class="nav-item <?= $currentPage=='profit_loss.php'?'active':'' ?>" href="profit_loss.php"><span class="icon">📉</span> Profit &amp; Loss</a>
<a class="nav-item <?= $currentPage=='purchase_report.php'?'active':'' ?>" href="purchase_report.php"><span class="icon">📦</span> Purchase Report</a>
<a class="nav-item <?= $currentPage=='reports.php'?'active':'' ?>" href="reports.php"><span class="icon">📈</span> Sales Reports</a>
<a class="nav-item <?= $currentPage=='stock_report.php'?'active':'' ?>" href="stock_report.php"><span class="icon">📋</span> Stock Report</a>
<a class="nav-item <?= $currentPage=='thermal_report.php'?'active':'' ?>" href="thermal_report.php"><span class="icon">🖨️</span> Thermal Print</a>

<div class="nav-section">System</div>

<a class="nav-item <?= $currentPage=='cancelled_bills.php'?'active':'' ?>" href="cancelled_bills.php"><span class="icon">❌</span> Cancelled Bills</a>
<a class="nav-item <?= $currentPage=='edited_bills.php'?'active':'' ?>" href="edited_bills.php"><span class="icon">✏️</span> Edited Bills</a>
<a class="nav-item <?= $currentPage=='users.php'?'active':'' ?>" href="users.php"><span class="icon">👥</span> User Management</a>
<a class="nav-item <?= $currentPage=='settings.php'?'active':'' ?>" href="settings.php"><span class="icon">⚙️</span> Settings</a>
<a class="nav-item <?= $currentPage=='error_logs.php'?'active':'' ?>" href="error_logs.php"><span class="icon">🔴</span> Error Logs</a>
<a class="nav-item <?= $currentPage=='backup.php'?'active':'' ?>" href="backup.php"><span class="icon">💾</span> Backup</a>
