<?php
session_start();
require_once 'db.php';
header('Content-Type: application/json');

$user_id = requireAuth();
$pdo     = getDB();

// Fetch cart items
$stmt = $pdo->prepare("SELECT * FROM cart WHERE user_id=?");
$stmt->execute([$user_id]);
$items = $stmt->fetchAll();

if (empty($items)) {
    jsonResponse(false, null, 'Your cart is empty.');
}

$total = array_reduce($items, fn($c, $i) => $c + ($i['unit_price'] * $i['quantity']), 0);

try {
    $pdo->beginTransaction();

    // Create order
    $pdo->prepare("INSERT INTO orders (user_id, total_amount, status) VALUES (?,?,'ordered')")
        ->execute([$user_id, $total]);
    $order_id = (int)$pdo->lastInsertId();

    // Insert order items
    $iStmt = $pdo->prepare("INSERT INTO order_items (order_id, item_type, item_id, item_name, quantity, unit_price) VALUES (?,?,?,?,?,?)");
    foreach ($items as $item) {
        $iStmt->execute([$order_id, $item['item_type'], $item['item_id'], $item['item_name'], $item['quantity'], $item['unit_price']]);
    }

    // Clear cart
    $pdo->prepare("DELETE FROM cart WHERE user_id=?")->execute([$user_id]);

    // Add notification
    $pdo->prepare("INSERT INTO notifications (user_id, message) VALUES (?,?)")
        ->execute([$user_id, "Your order #$order_id has been placed successfully! Total: KSh " . number_format($total, 2)]);

    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    jsonResponse(false, null, 'Order creation failed: ' . $e->getMessage());
}

jsonResponse(true, ['order_id' => $order_id, 'total' => $total, 'message' => 'Order placed successfully!']);
