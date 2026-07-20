<?php
// api/get_settings.php — Public settings (cafe name/slogan for login page etc.)
require_once '../includes/config.php';

$db   = getDB();
$rows = $db->query("SELECT setting_key, setting_value FROM settings")->fetchAll();
$out  = [];
$skip = ['serial_key', 'serial_verified']; // Never expose these
foreach ($rows as $r) {
    if (!in_array($r['setting_key'], $skip)) {
        $out[$r['setting_key']] = $r['setting_value'];
    }
}
jsonResponse($out);
