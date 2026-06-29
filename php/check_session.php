<?php
session_start();
require_once 'db.php';
header('Content-Type: application/json');

if (!empty($_SESSION['user_id'])) {
    jsonResponse(true, [
        'user_id'   => $_SESSION['user_id'],
        'full_name' => $_SESSION['full_name'],
    ]);
} else {
    jsonResponse(false, null, 'unauthenticated');
}
