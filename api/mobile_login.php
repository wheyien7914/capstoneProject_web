<?php
header("Access-Control-Allow-Origin: *"); // Or replace * with your app's IP/domain
header("Content-Type: application/json");
header("Access-Control-Allow-Methods: POST");

require_once '../includes/db.php';
$conn = getDBConnection();

// Get raw POST data
$data = json_decode(file_get_contents("php://input"));

if (!isset($data->username) || !isset($data->password)) {
    echo json_encode(["status" => "error", "message" => "Missing fields"]);
    exit();
}

$username = trim($data->username);
$password = $data->password;

$stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();
    
    if (!password_verify($password, $user['password'])) {
        echo json_encode(["status" => "error", "message" => "Incorrect password"]);
        exit();
    }

    if (!$user['is_active']) {
        echo json_encode(["status" => "error", "message" => "Account is deactivated"]);
        exit();
    }

    // Success
    echo json_encode([
        "status" => "success",
        "user_id" => $user['id'],
        "username" => $user['username'],
        "role" => $user['user_role'],
        "fullname" => $user['firstname'] . ' ' . $user['lastname'],
        "message" => "Login successful"
    ]);
} else {
    echo json_encode(["status" => "error", "message" => "User not found"]);
}
