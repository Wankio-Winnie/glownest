<?php
session_start();
require_once 'db.php';
header('Content-Type: application/json');

$user_id    = requireAuth();
$pdo        = getDB();
$mark_read  = isset($_GET['mark_read']) && $_GET['mark_read'] === '1';

$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 50");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll();

$unread = count(array_filter($notifications, fn($n) => !$n['is_read']));

if ($mark_read) {
    $pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$user_id]);
}

jsonResponse(true, ['notifications' => $notifications, 'unread' => $unread]);
