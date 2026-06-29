<?php
session_start();
require_once 'db.php';
header('Content-Type: application/json');

$user_id = requireAuth();
$pdo     = getDB();

// Fetch all messages where user is sender or receiver (as 'user' type)
$stmt = $pdo->prepare("
    SELECT m.*,
        CASE WHEN m.sender_type='user' AND m.sender_id=? THEN 'sent' ELSE 'received' END AS direction
    FROM messages m
    WHERE (m.sender_id=? AND m.sender_type='user')
       OR (m.receiver_id=? AND m.sender_type='provider')
    ORDER BY m.sent_at DESC
    LIMIT 100
");
$stmt->execute([$user_id, $user_id, $user_id]);
$messages = $stmt->fetchAll();

// Mark messages to this user as read
$pdo->prepare("UPDATE messages SET is_read=1 WHERE receiver_id=? AND sender_type='provider'")
    ->execute([$user_id]);

jsonResponse(true, $messages);
