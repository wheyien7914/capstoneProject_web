<?php
require_once '../../includes/db.php';
require_once '../../includes/auth_functions.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Get user ID from URL parameter
$requestUri = $_SERVER['REQUEST_URI'];
$uriParts = explode('/', trim($requestUri, '/'));
$userId = null;

// Find user ID in URL
foreach ($uriParts as $index => $part) {
    if ($part === 'profile' && isset($uriParts[$index + 1])) {
        $userId = intval($uriParts[$index + 1]);
        break;
    }
}

if (!$userId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'User ID is required']);
    exit;
}

// Verify authentication
$headers = getallheaders();
$token = null;

if (isset($headers['Authorization'])) {
    $authHeader = $headers['Authorization'];
    if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
        $token = $matches[1];
    }
}

if (!$token) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authorization token required']);
    exit;
}

try {
    $conn = getDBConnection();
    
    // Verify token and get user
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    if (!$user) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Get user profile
        unset($user['password']); // Don't send password
        echo json_encode([
            'success' => true,
            'user' => $user
        ]);
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
        // Update user profile
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid JSON data']);
            exit;
        }
        
        // Validate required fields
        $requiredFields = ['username', 'firstname', 'lastname', 'email'];
        foreach ($requiredFields as $field) {
            if (empty($input[$field])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => ucfirst($field) . ' is required']);
                exit;
            }
        }
        
        // Check if username already exists (excluding current user)
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $stmt->bind_param("si", $input['username'], $userId);
        $stmt->execute();
        $existingUser = $stmt->get_result()->fetch_assoc();
        
        if ($existingUser) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Username already exists']);
            exit;
        }
        
        // Check if email already exists (excluding current user)
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->bind_param("si", $input['email'], $userId);
        $stmt->execute();
        $existingEmail = $stmt->get_result()->fetch_assoc();
        
        if ($existingEmail) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Email already exists']);
            exit;
        }
        
        // Update user profile
        $updateFields = [
            'username' => $input['username'],
            'firstname' => $input['firstname'],
            'middlename' => $input['middlename'] ?? '',
            'lastname' => $input['lastname'],
            'email' => $input['email'],
            'contact_number' => $input['contact_number'] ?? '',
            'address' => $input['address'] ?? ''
        ];
        
        $setClause = [];
        $values = [];
        $types = '';
        
        foreach ($updateFields as $field => $value) {
            $setClause[] = "$field = ?";
            $values[] = $value;
            $types .= 's';
        }
        
        $values[] = $userId;
        $types .= 'i';
        
        $sql = "UPDATE users SET " . implode(', ', $setClause) . " WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$values);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to update profile']);
        }
        
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
    
} catch (Exception $e) {
    error_log("Profile API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Internal server error']);
}
?>