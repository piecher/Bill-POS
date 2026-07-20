<?php
// api/get_items.php — Search / list products for cashier billing
// (kept this filename so existing bookmarks/links don't break)
require_once '../includes/config.php';
requireLogin();

$db = getDB();
$q  = trim($_GET['q'] ?? '');

if ($q !== '') {
    $stmt = $db->prepare("SELECT id, product_name AS item_name, unit, selling_price FROM products WHERE is_active=1 AND product_name LIKE ? ORDER BY product_name LIMIT 30");
    $stmt->execute(['%' . $q . '%']);
} else {
    $stmt = $db->query("SELECT id, product_name AS item_name, unit, selling_price FROM products WHERE is_active=1 ORDER BY product_name");
}

jsonResponse($stmt->fetchAll());
