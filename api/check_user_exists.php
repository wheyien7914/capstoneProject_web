<?php
require_once '../includes/db.php';
$conn = getDBConnection();

$response = [];

if (isset($_GET['username'])) {
    $username = $_GET['username'];
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();
    $response['username'] = $stmt->num_rows > 0;
    $stmt->close();
}

if (isset($_GET['email'])) {
    $email = $_GET['email'];
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    $response['email'] = $stmt->num_rows > 0;
    $stmt->close();
}

header('Content-Type: application/json');
echo json_encode($response);
