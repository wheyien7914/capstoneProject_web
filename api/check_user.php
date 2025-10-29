<?php
require_once __DIR__ . '/../includes/db.php';
$conn = getDBConnection();

$type = $_GET['type'] ?? '';
$value = trim($_GET['value'] ?? '');

$response = ['exists' => false];

if ($type === 'username' && $value !== '') {
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->bind_param("s", $value);
    $stmt->execute();
    $stmt->store_result();
    $response['exists'] = $stmt->num_rows > 0;
    $stmt->close();
} elseif ($type === 'email' && $value !== '') {
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $value);
    $stmt->execute();
    $stmt->store_result();
    $response['exists'] = $stmt->num_rows > 0;
    $stmt->close();
}

header('Content-Type: application/json');
echo json_encode($response);