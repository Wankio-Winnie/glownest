<?php
session_start();
require_once 'db.php';
header('Content-Type: application/json');

$user_id = requireAuth();
$input   = json_decode(file_get_contents('php://input'), true) ?? $_POST;

$provider_id = (int)($input['provider_id'] ?? 0);
$order_id    = (int)($input['order_id'] ?? 0);
$rating      = (int)($input['rating'] ?? 0);
$comment     = trim($input['comment'] ?? '');

if (!$provider_id || !$order_id || $rating < 1 || $rating > 5) {
    jsonResponse(false, null, 'Invalid review data.');
}

$pdo = getDB();

// Verify the order belongs to the user and is delivered
$stmt = $pdo->prepare("SELECT id FROM orders WHERE id=? AND user_id=? AND status='delivered'");
$stmt->execute([$order_id, $user_id]);
if (!$stmt->fetch()) {
    jsonResponse(false, null, 'You can only review delivered orders.');
}

// Prevent duplicate review
$dup = $pdo->prepare("SELECT id FROM reviews WHERE user_id=? AND order_id=? AND provider_id=?");
$dup->execute([$user_id, $order_id, $provider_id]);
if ($dup->fetch()) {
    jsonResponse(false, null, 'You have already reviewed this order.');
}

$pdo->prepare("INSERT INTO reviews (user_id, provider_id, order_id, rating, comment) VALUES (?,?,?,?,?)")
    ->execute([$user_id, $provider_id, $order_id, $rating, $comment]);

// Update provider avg rating
$avg = $pdo->prepare("SELECT AVG(rating) as avg_r FROM reviews WHERE provider_id=?");
$avg->execute([$provider_id]);
$avgRating = $avg->fetchColumn();
$pdo->prepare("UPDATE providers SET rating=? WHERE id=?")->execute([$avgRating, $provider_id]);

jsonResponse(true, ['message' => 'Review submitted. Thank you!']);
