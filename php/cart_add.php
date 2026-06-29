<?php
session_start();
require_once 'db.php';
header('Content-Type: application/json');

$user_id = requireAuth();
$input   = json_decode(file_get_contents('php://input'), true) ?? $_POST;

$item_type  = $input['item_type'] ?? '';
$item_id    = (int)($input['item_id'] ?? 0);
$item_name  = trim($input['item_name'] ?? '');
$unit_price = (float)($input['unit_price'] ?? 0);
$quantity   = max(1, (int)($input['quantity'] ?? 1));

if (!in_array($item_type, ['service', 'product']) || !$item_id || !$item_name || $unit_price <= 0) {
    jsonResponse(false, null, 'Invalid cart item data.');
}

$pdo  = getDB();
// Check if item already in cart — update quantity instead
$stmt = $pdo->prepare("SELECT id, quantity FROM cart WHERE user_id=? AND item_type=? AND item_id=?");
$stmt->execute([$user_id, $item_type, $item_id]);
$existing = $stmt->fetch();

if ($existing) {
    $newQty = $existing['quantity'] + $quantity;
    $pdo->prepare("UPDATE cart SET quantity=? WHERE id=?")->execute([$newQty, $existing['id']]);
} else {
    $pdo->prepare("INSERT INTO cart (user_id, item_type, item_id, item_name, quantity, unit_price) VALUES (?,?,?,?,?,?)")
        ->execute([$user_id, $item_type, $item_id, $item_name, $quantity, $unit_price]);
}

jsonResponse(true, ['message' => 'Item added to cart.']);
