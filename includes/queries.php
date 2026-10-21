<?php
// Get search filters
$country_id = $_GET['country'] ?? null;
$category_id = $_GET['category'] ?? null;

// Get countries and categories
$countries = $pdo->query("SELECT * FROM countries ORDER BY name")->fetchAll();
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Prepare exhibition query
$sql = "SELECT e.*, c.name as country_name, cat.name as category_name 
        FROM exhibitions e 
        LEFT JOIN countries c ON e.country_id = c.id 
        LEFT JOIN categories cat ON e.category_id = cat.id 
        WHERE e.status = 'active'";
$params = [];

if ($country_id) {
    $sql .= " AND e.country_id = ?";
    $params[] = $country_id;
}

if ($category_id) {
    $sql .= " AND e.category_id = ?";
    $params[] = $category_id;
}

$sql .= " ORDER BY e.start_date DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$exhibitions = $stmt->fetchAll();