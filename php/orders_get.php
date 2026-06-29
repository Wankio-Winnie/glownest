<?php
session_start();
require_once 'db.php';
header('Content-Type: application/json');

$user_id = requireAuth();
$pdo     = getDB();
$status  = $_GET['status'] ?? '';

$valid = ['unpaid', 'ordered', 'delivered', 'refunded'];
$sql   = "SELECT o.*, GROUP_CONCAT(oi.item_name ORDER BY oi.id SEPARATOR ', ') AS items_summary
          FROM orders o
          LEFT JOIN order_items oi ON oi.order_id = o.id
          WHERE o.user_id = ?";
$params = [$user_id];

if ($status !== '' && in_array($status, $valid)) {
    $sql      .= " AND o.status = ?";
    $params[]  = $status;
}

$sql .= " GROUP BY o.id ORDER BY o.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Attach full items for each order
$iStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id=?");
foreach ($orders as &$order) {
    $iStmt->execute([$order['id']]);
    $order['items'] = $iStmt->fetchAll();
}
unset($order);

jsonResponse(true, $orders);
