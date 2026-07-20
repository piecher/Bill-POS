<?php
// api/generate_bill_no.php — Preview the likely next bill number.
// This does NOT reserve a number (called on every page load / new
// tab / refresh — reserving here would burn numbers for bills that
// never get saved, leaving gaps). The real, guaranteed-unique number
// is only assigned server-side at actual save time, in save_bill.php.
require_once '../includes/config.php';
requireLogin();
jsonResponse(['bill_no' => peekNextBillNo()]);
