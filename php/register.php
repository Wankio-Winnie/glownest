<?php
session_start();
require_once 'db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, null, 'Method not allowed');
}

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

$full_name = trim($input['full_name'] ?? '');
$email     = trim($input['email'] ?? '');
$password  = $input['password'] ?? '';
$confirm   = $input['confirm_password'] ?? '';

if (!$full_name || !$email || !$password) {
    jsonResponse(false, null, 'All fields are required.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(false, null, 'Invalid email address.');
}
if (strlen($password) < 6 || strlen($password) > 8) {
    jsonResponse(false, null, 'Password must be 6–8 characters.');
}
if ($password !== $confirm) {
    jsonResponse(false, null, 'Passwords do not match.');
}

$pdo = getDB();
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    jsonResponse(false, null, 'An account with this email already exists.');
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("INSERT INTO users (full_name, email, password_hash) VALUES (?, ?, ?)");
$stmt->execute([$full_name, $email, $hash]);

jsonResponse(true, ['message' => 'Registration successful. Please log in.']);
