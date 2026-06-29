<?php
session_start();
require_once 'db.php';
header('Content-Type: application/json');

$user_id = requireAuth();
$input   = json_decode(file_get_contents('php://input'), true) ?? $_POST;

$receiver_id  = (int)($input['receiver_id'] ?? 0);
$message_text = trim($input['message_text'] ?? '');

if (!$receiver_id || !$message_text) {
    jsonResponse(false, null, 'Receiver and message are required.');
}
if (strlen($message_text) > 2000) {
    jsonResponse(false, null, 'Message too long (max 2000 characters).');
}

$pdo = getDB();

// Verify receiver exists as a provider
$stmt = $pdo->prepare("SELECT id FROM providers WHERE id=?");
$stmt->execute([$receiver_id]);
if (!$stmt->fetch()) {
    jsonResponse(false, null, 'Provider not found.');
}

$pdo->prepare("INSERT INTO messages (sender_id, receiver_id, sender_type, message_text) VALUES (?,?,'user',?)")
    ->execute([$user_id, $receiver_id, $message_text]);

jsonResponse(true, ['message' => 'Message sent.']);
