<?php
// api/log_error.php — JS-side error logging
require_once '../includes/config.php';
// Don't require login — log even unauthenticated errors
$data   = json_decode(file_get_contents('php://input'), true);
$userId = $_SESSION['user_id'] ?? 0;
logError(
    $userId,
    clean($data['type']    ?? 'JS_ERROR'),
    clean($data['message'] ?? 'Unknown'),
    clean($data['url']     ?? '')
);
jsonResponse(['success' => true]);
