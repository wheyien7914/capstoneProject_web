<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db.php';

$user = $_SESSION['user'] ?? null;
if (!$user) {
    header("Location: /capstoneProject/auth/login.php");
    exit;
}

$roleTitle = ucfirst($user['user_role']) . " Dashboard";
$fullName = $user['firstname'] . ' ' . $user['middlename'] . ' ' . $user['lastname'];

$filename = !empty($user['profile_picture']) ? $user['profile_picture'] : 'default.png';
$profilePic = '/capstoneProject/assets/uploads/profile/' . $filename;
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
        <img src="<?= htmlspecialchars($profilePic) ?>" class="profile-pic" alt="Profile Picture">
    </div>
</div>
