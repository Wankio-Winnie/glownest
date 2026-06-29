<?php
session_start();
require_once 'db.php';
header('Content-Type: application/json');

$user_id = requireAuth();
$pdo     = getDB();

$stmt = $pdo->prepare("SELECT * FROM cart WHERE user_id=? ORDER BY added_at DESC");
$stmt->execute([$user_id]);
$items = $stmt->fetchAll();

$total = array_reduce($items, fn($carry, $i) => $carry + ($i['unit_price'] * $i['quantity']), 0);

jsonResponse(true, ['items' => $items, 'total' => $total, 'count' => count($items)]);
