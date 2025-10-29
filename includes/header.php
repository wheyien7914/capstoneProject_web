<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db.php';

// Use a distinct variable name to avoid clobbering $user in pages that include this header
$sessionUser = $_SESSION['user'] ?? null;

// If user session doesn't exist but user_id does, reconstruct it
if (!$sessionUser && isset($_SESSION['user_id'])) {
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT user_role, firstname, middlename, lastname, profile_picture FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $userData = $result->fetch_assoc();
        $_SESSION['user'] = $userData;
        $sessionUser = $userData;
    }
}

// Only redirect if there's no session at all
if (!$sessionUser && !isset($_SESSION['user_id'])) {
    header("Location: /capstoneProject/auth/login.php");
    exit;
}

$roleTitle = ucfirst($sessionUser['user_role']) . " Dashboard";
$fullName = $sessionUser['firstname'] . ' ' . $sessionUser['middlename'] . ' ' . $sessionUser['lastname'];

$filename = !empty($sessionUser['profile_picture']) ? $sessionUser['profile_picture'] : 'default.png';
$profilePic = '/capstoneProject/assets/uploads/profile/' . $filename;
$profilePictureFile = $_SERVER['DOCUMENT_ROOT'] . '/capstoneProject/assets/uploads/profile/' . $filename;
$hasProfilePicture = !empty($sessionUser['profile_picture']) && 
                     $sessionUser['profile_picture'] !== 'default.png' && 
                     file_exists($profilePictureFile);
?>

<!-- Add this line to link your header.css -->
<link rel="stylesheet" href="/capstoneProject/assets/css/header.css">

<div class="header-container">
    <h1><?= htmlspecialchars($roleTitle) ?></h1>
    <div class="profile-section">
        <div class="text-end">
            <p class="mb-0">Welcome,</p>
            <strong><?= htmlspecialchars($fullName) ?></strong>
        </div>
        <a href="/capstoneProject/pages/<?= htmlspecialchars($sessionUser['user_role']) ?>/profile.php" class="profile-link">
            <?php if ($hasProfilePicture): ?>
                <img src="<?= htmlspecialchars($profilePic) ?>" class="profile-pic" alt="Profile Picture"
                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex'">
                <div class="profile-pic d-none bg-secondary text-white d-flex align-items-center justify-content-center" 
                     style="font-size: 20px;">
                    <i class="bi bi-person-fill"></i>
                </div>
            <?php else: ?>
                <div class="profile-pic bg-secondary text-white d-flex align-items-center justify-content-center" 
                     style="font-size: 20px;">
                    <i class="bi bi-person-fill"></i>
                </div>
            <?php endif; ?>
        </a>
    </div>
</div>