<?php
session_start();

if (!isset($_SESSION['logged-in']) || $_SESSION['logged-in'] !== true
    || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    exit('Access denied.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Method not allowed.');
}

$csrf_token = isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
    ? $_POST['csrf_token']
    : '';
if (!isset($_SESSION['purchase_status_csrf'])
    || !hash_equals($_SESSION['purchase_status_csrf'], $csrf_token)) {
    http_response_code(403);
    exit('Invalid request token.');
}

$purchase_id = isset($_POST['purchase_id']) ? (int)$_POST['purchase_id'] : 0;
$purchase_status = isset($_POST['purchase_status']) && is_string($_POST['purchase_status'])
    ? $_POST['purchase_status']
    : '';

function redirect_purchase_status($result)
{
    header('Location: manage_purchases.php?result=' . rawurlencode($result));
    exit();
}

if ($purchase_id <= 0 || !in_array($purchase_status, ['Approved', 'Declined'], true)) {
    redirect_purchase_status('invalid');
}

include('dbcon.php');

if (!mysqli_begin_transaction($connection)) {
    http_response_code(500);
    exit('Unable to begin the purchase status update.');
}

$select = mysqli_prepare(
    $connection,
    "SELECT p_id FROM purchase_details
     WHERE purchase_id = ? AND purchase_status = 'Pending'
     FOR UPDATE"
);
if (!$select) {
    mysqli_rollback($connection);
    http_response_code(500);
    exit('Unable to check the current purchase status.');
}

mysqli_stmt_bind_param($select, 'i', $purchase_id);
if (!mysqli_stmt_execute($select)) {
    mysqli_stmt_close($select);
    mysqli_rollback($connection);
    http_response_code(500);
    exit('Unable to check the current purchase status.');
}

mysqli_stmt_bind_result($select, $pending_detail_id);
$pending_detail_ids = [];
while (mysqli_stmt_fetch($select)) {
    $pending_detail_ids[] = $pending_detail_id;
}
mysqli_stmt_close($select);

if (count($pending_detail_ids) === 0) {
    mysqli_rollback($connection);
    redirect_purchase_status('already_reviewed');
}

$update = mysqli_prepare(
    $connection,
    "UPDATE purchase_details
     SET purchase_status = ?, payment_status = ?
     WHERE purchase_id = ? AND purchase_status = 'Pending'"
);
if (!$update) {
    mysqli_rollback($connection);
    http_response_code(500);
    exit('Unable to prepare the purchase status update.');
}

mysqli_stmt_bind_param($update, 'ssi', $purchase_status, $purchase_status, $purchase_id);
if (!mysqli_stmt_execute($update) || mysqli_stmt_affected_rows($update) !== count($pending_detail_ids)) {
    mysqli_stmt_close($update);
    mysqli_rollback($connection);
    redirect_purchase_status('update_failed');
}
mysqli_stmt_close($update);

if (!mysqli_commit($connection)) {
    mysqli_rollback($connection);
    http_response_code(500);
    exit('Unable to save the purchase status.');
}

redirect_purchase_status('updated');
