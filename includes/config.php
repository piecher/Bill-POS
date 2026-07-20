<?php
// ============================================================
// CONFIG.PHP - Database & App Configuration
// ============================================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'shop_billing');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost/Projects/Bill/');

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Error reporting — OFF in production
error_reporting(0);
ini_set('display_errors', 0);

// Session config
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', 28800); // 8 hours
    session_set_cookie_params(28800);
    session_start();
}

// Global PHP error handler — logs to DB
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    $userId = $_SESSION['user_id'] ?? 0;
    $page   = basename($errfile) . ':' . $errline;
    $msg    = "[$errno] $errstr";
    logError($userId, 'PHP_ERROR', $msg, $page);
    return true;
});

set_exception_handler(function($e) {
    $userId = $_SESSION['user_id'] ?? 0;
    logError($userId, 'EXCEPTION', $e->getMessage(), $e->getFile() . ':' . $e->getLine());
    if (php_sapi_name() !== 'cli') {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Server error. Please contact admin.']);
    }
});

// ============================================================
// DB Connection (singleton)
// ============================================================
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_PERSISTENT         => false,
            ]);
            // Keep connection alive setting
            $pdo->exec("SET time_zone='+05:30'");
        } catch (PDOException $e) {
            error_log("DB Connection failed: " . $e->getMessage());
            if (php_sapi_name() !== 'cli') {
                http_response_code(503);
                die(json_encode(['error' => 'Database unavailable. Check if WAMP/MySQL is running.']));
            }
        }
    }
    return $pdo;
}

// ============================================================
// Auth Helpers
// ============================================================
function requireLogin($role = null) {
    if (!isset($_SESSION['user_id'])) {
        if (isAjax()) {
            jsonResponse(['error' => 'Session expired. Please login again.'], 401);
        }
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }
    if ($role && $_SESSION['role'] !== $role && $_SESSION['role'] !== 'admin') {
        if (isAjax()) {
            jsonResponse(['error' => 'Unauthorized'], 403);
        }
        header('Location: ' . BASE_URL . 'unauthorized.php');
        exit;
    }
}

function isAjax() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) ||
           (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false);
}

function getCurrentUser() {
    return [
        'id'   => $_SESSION['user_id'] ?? 0,
        'name' => $_SESSION['full_name'] ?? 'Guest',
        'role' => $_SESSION['role'] ?? 'guest',
    ];
}

// ============================================================
// Bill / Purchase Number Generators
//
// Race-safe: uses the `counters` table with INSERT ... ON DUPLICATE
// KEY UPDATE ... LAST_INSERT_ID(), which takes an InnoDB row lock on
// that day's counter row. If two cashiers call this at the same
// instant, the second one simply waits a few milliseconds for the
// lock and is guaranteed the next number — they can never both get
// the same one. (The old version used COUNT(*) on the bills table,
// which two concurrent requests could both read *before* either had
// saved a row, handing out the same "next" number to both.)
// ============================================================
function nextCounterValue(string $counterKey): int {
    $db = getDB();
    $stmt = $db->prepare("
        INSERT INTO counters (counter_key, last_no) VALUES (?, 1)
        ON DUPLICATE KEY UPDATE last_no = LAST_INSERT_ID(last_no + 1)
    ");
    $stmt->execute([$counterKey]);
    return (int)$db->lastInsertId();
}

function generateBillNo() {
    $date = date('dmy');
    $n = nextCounterValue('BILL-' . $date);
    return $date . str_pad($n, 4, '0', STR_PAD_LEFT);
}

// Read-only preview — shows what the NEXT bill number would probably be,
// without reserving it. Safe to call as often as you like (page load,
// new tab, refresh, ...) since it never advances the counter. The real
// number is only ever assigned by generateBillNo() at the moment a bill
// is actually saved (see api/save_bill.php) — so an abandoned/refreshed
// bill leaves no gap in the sequence. Because this doesn't reserve
// anything, two cashiers can briefly see the same preview number on
// screen at once; that's harmless, it's cosmetic only.
function peekNextBillNo() {
    $db = getDB();
    $date = date('dmy');
    $stmt = $db->prepare("SELECT last_no FROM counters WHERE counter_key = ?");
    $stmt->execute(['BILL-' . $date]);
    $last = $stmt->fetchColumn();
    $n = ($last === false ? 0 : (int)$last) + 1;
    return $date . str_pad($n, 4, '0', STR_PAD_LEFT);
}

function generatePurchaseId() {
    $date = date('dmy');
    $n = nextCounterValue('PUR-' . $date);
    return 'PUR' . $date . str_pad($n, 4, '0', STR_PAD_LEFT);
}

// ============================================================
// Utilities
// ============================================================
function logError($userId, $type, $message, $url = '') {
    static $logging = false;
    if ($logging) return; // prevent recursive logging
    $logging = true;
    try {
        $db   = getDB();
        $stmt = $db->prepare("INSERT INTO error_logs (user_id, error_type, error_message, page_url) VALUES (?,?,?,?)");
        $stmt->execute([$userId ?: 0, $type, $message, $url]);
    } catch (Exception $e) {
        error_log("logError failed: " . $e->getMessage());
    }
    $logging = false;
}

function getSetting($key) {
    static $cache = null;
    if ($cache === null) {
        try {
            $db   = getDB();
            $rows = $db->query("SELECT setting_key, setting_value FROM settings")->fetchAll();
            $cache = [];
            foreach ($rows as $r) $cache[$r['setting_key']] = $r['setting_value'];
        } catch (Exception $e) {
            return '';
        }
    }
    return $cache[$key] ?? '';
}

function clean($val) {
    return htmlspecialchars(strip_tags(trim((string)$val)), ENT_QUOTES, 'UTF-8');
}

function jsonResponse($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function formatMoney($amount) {
    return '₹' . number_format((float)$amount, 2);
}
