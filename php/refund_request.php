<?php
session_start();
require_once 'db.php';
header('Content-Type: application/json');

$user_id = requireAuth();
$input   = json_decode(file_get_contents('php://input'), true) ?? $_POST;

$order_id = (int)($input['order_id'] ?? 0);
$reason   = trim($input['reason'] ?? '');

if (!$order_id || !$reason) {
    jsonResponse(false, null, 'Order ID and reason are required.');
}

$pdo = getDB();

// Verify order belongs to user
$stmt = $pdo->prepare("SELECT id, status FROM orders WHERE id=? AND user_id=?");
$stmt->execute([$order_id, $user_id]);
$order = $stmt->fetch();
if (!$order) {
    jsonResponse(false, null, 'Order not found.');
}
if ($order['status'] === 'refunded') {
    jsonResponse(false, null, 'This order has already been refunded.');
}

// Check for existing pending refund
$dup = $pdo->prepare("SELECT id FROM refunds WHERE order_id=? AND user_id=? AND status='pending'");
$dup->execute([$order_id, $user_id]);
if ($dup->fetch()) {
    jsonResponse(false, null, 'A refund request for this order is already pending.');
}

$pdo->prepare("INSERT INTO refunds (user_id, order_id, reason) VALUES (?,?,?)")
    ->execute([$user_id, $order_id, $reason]);

// Notify user
$pdo->prepare("INSERT INTO notifications (user_id, message) VALUES (?,?)")
    ->execute([$user_id, "Your refund request for Order #$order_id has been received and is under review."]);

jsonResponse(true, ['message' => 'Refund request submitted successfully.']);
