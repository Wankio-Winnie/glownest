<?php
session_start();
require_once 'db.php';
header('Content-Type: application/json');

$pdo       = getDB();
$specialty = $_GET['specialty'] ?? '';
$gender    = $_GET['gender'] ?? '';

$sql    = "SELECT id, full_name, specialty, gender, bio, profile_image, rating FROM providers WHERE 1=1";
$params = [];

if ($specialty !== '') {
    $sql      .= " AND specialty = ?";
    $params[]  = $specialty;
}
if ($gender !== '') {
    $sql      .= " AND gender = ?";
    $params[]  = $gender;
}

$sql .= " ORDER BY rating DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$providers = $stmt->fetchAll();

jsonResponse(true, $providers);
