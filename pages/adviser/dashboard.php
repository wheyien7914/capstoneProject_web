<?php 
require_once '../../includes/db.php';
require_once '../../includes/auth_functions.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireAdviser();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adviser Dashboard</title>
    <link rel="stylesheet" href="/capstoneProject/assets/css/adviser.css">
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="/capstoneProject/assets/icons/bootstrap-icons.css" rel="stylesheet">
    <script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
</head>
<body>
    <?php
        include_once '../../includes/header.php';
        include __DIR__ . '/../../includes/navbar.php';
    ?>
</body>
</html>