<?php
// api/auto_backup.php - Called by Windows Task Scheduler or cron
// Schedule: daily at 23:00 (as set in settings)
// Windows Task: php C:\wamp64\www\cafe_billing\api\auto_backup.php

require_once '../includes/config.php';

$backupDir = __DIR__ . '/../backup/';
if (!is_dir($backupDir)) mkdir($backupDir, 0755, true);

// Remove backups older than 30 days
$files = glob($backupDir . '*.sql');
foreach ($files as $f) {
    if (filemtime($f) < strtotime('-30 days')) {
        unlink($f);
    }
}

$filename = 'auto_backup_' . date('Ymd_His') . '.sql';
$filepath = $backupDir . $filename;

try {
    $db = getDB();
    $sql = "-- Cafe Billing Auto Backup\n-- Date: " . date('Y-m-d H:i:s') . "\n-- DB: " . DB_NAME . "\n\n";
    $sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

    $tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        $create = $db->query("SHOW CREATE TABLE `$table`")->fetch();
        $sql .= "-- Table: $table\n";
        $sql .= "DROP TABLE IF EXISTS `$table`;\n";
        $sql .= $create['Create Table'] . ";\n\n";

        $rows = $db->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($rows)) {
            $cols = '`' . implode('`,`', array_keys($rows[0])) . '`';
            $sql .= "INSERT INTO `$table` ($cols) VALUES\n";
            $vals = [];
            foreach ($rows as $row) {
                $rowVals = array_map(function($v) use ($db) {
                    if ($v === null) return 'NULL';
                    return "'" . addslashes(strval($v)) . "'";
                }, $row);
                $vals[] = '(' . implode(',', $rowVals) . ')';
            }
            $sql .= implode(",\n", $vals) . ";\n\n";
        }
    }

    $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";
    file_put_contents($filepath, $sql);

    $db->prepare("INSERT INTO backup_log (backup_file, backup_type, status) VALUES (?,?,?)")
       ->execute([$filename, 'auto', 'success']);

    echo "✅ Auto backup success: $filename (" . round(filesize($filepath)/1024,1) . " KB)\n";
} catch (Exception $e) {
    try {
        $db = getDB();
        $db->prepare("INSERT INTO backup_log (backup_file, backup_type, status) VALUES (?,?,?)")
           ->execute([$filename, 'auto', 'failed']);
    } catch (Exception $e2) {}
    echo "❌ Auto backup failed: " . $e->getMessage() . "\n";
}
