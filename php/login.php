<?php
session_start();
require_once 'db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, null, 'Method not allowed');
}

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

$email    = trim($input['email'] ?? '');
$password = $input['password'] ?? '';

if (!$email || !$password) {
    jsonResponse(false, null, 'Email and password are required.');
}

$pdo  = getDB();
$stmt = $pdo->prepare("SELECT id, full_name, password_hash FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    jsonResponse(false, null, 'Invalid email or password.');
}

$_SESSION['user_id']   = $user['id'];
$_SESSION['full_name'] = $user['full_name'];
$_SESSION['email']     = $email;

jsonResponse(true, [
    'user_id'   => $user['id'],
    'full_name' => $user['full_name'],
]);
