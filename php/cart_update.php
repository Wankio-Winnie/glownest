<?php
session_start();
require_once 'db.php';
header('Content-Type: application/json');

$user_id = requireAuth();
$input   = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$cart_id = (int)($input['cart_id'] ?? 0);
$quantity = max(1, (int)($input['quantity'] ?? 1));

if (!$cart_id) {
    jsonResponse(false, null, 'Invalid cart item ID.');
}

$pdo  = getDB();
$stmt = $pdo->prepare("UPDATE cart SET quantity=? WHERE id=? AND user_id=?");
$stmt->execute([$quantity, $cart_id, $user_id]);

if ($stmt->rowCount() === 0) {
    jsonResponse(false, null, 'Item not found or unauthorized.');
}

jsonResponse(true, ['message' => 'Cart updated.']);
