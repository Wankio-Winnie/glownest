<?php
session_start();
require_once 'db.php';
header('Content-Type: application/json');

$pdo      = getDB();
$category = $_GET['category'] ?? '';
$search   = $_GET['search'] ?? '';

$sql    = "SELECT * FROM products WHERE 1=1";
$params = [];

if ($category !== '') {
    $sql      .= " AND category = ?";
    $params[]  = $category;
}
if ($search !== '') {
    $sql      .= " AND (name LIKE ? OR description LIKE ?)";
    $params[]  = "%$search%";
    $params[]  = "%$search%";
}

$sql .= " ORDER BY category, name";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

jsonResponse(true, $products);
