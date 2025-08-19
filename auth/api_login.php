<?php
// api_login.php
header("Content-Type: application/json");
require_once '../includes/db.php';

$conn = getDBConnection();

$data = json_decode(file_get_contents("php://input"), true);
$username = $data['username'] ?? '';
$password = $data['password'] ?? '';

if (empty($username) || empty($password)) {
    echo json_encode(["status" => "error", "message" => "Please enter both username and password"]);
    exit();
}

$stmt = $conn->prepare("SELECT id, username, password, user_role, firstname, middlename, lastname, profile_picture, is_active 
                        FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();

    if (password_verify($password, $user['password'])) {
        if ($user['is_active']) {
            // Update last login
            $update_stmt = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $update_stmt->bind_param("i", $user['id']);
            $update_stmt->execute();

            echo json_encode([
                "status" => "success",
                "message" => "Login successful",
                "user" => [
                    "id" => $user['id'],
                    "username" => $user['username'],
                    "role" => $user['user_role'],
                    "firstname" => $user['firstname'],
                    "middlename" => $user['middlename'],
                    "lastname" => $user['lastname'],
                    "profile_picture" => $user['profile_picture']
                ]
            ]);
        } else {
            echo json_encode(["status" => "error", "message" => "Your account is deactivated"]);
        }
    } else {
        echo json_encode(["status" => "error", "message" => "Invalid username or password"]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Invalid username or password"]);
}
