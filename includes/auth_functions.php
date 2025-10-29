<?php
// /includes/auth_functions.php

function startSessionIfNotActive() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function isLoggedIn() {
    startSessionIfNotActive();
    return !empty($_SESSION['user_id']);
}

function isAdmin() {
    return isLoggedIn() && (!empty($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin');
}

function isAdviser() {
    return isLoggedIn() && (!empty($_SESSION['user_role']) && $_SESSION['user_role'] === 'adviser');
}

function isStudent() {
    return isLoggedIn() && (!empty($_SESSION['user_role']) && $_SESSION['user_role'] === 'student');
}

function isSupervisor() {
    return isLoggedIn() && (!empty($_SESSION['user_role']) && $_SESSION['user_role'] === 'supervisor');
}

function requireLogin() {
    startSessionIfNotActive();
    
    if (!isLoggedIn()) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header("Location: /capstoneProject/auth/login.php");
        exit();
    }
}

function requireAdmin() {
    requireLogin();
    
    if (!isAdmin()) {
        error_log("Unauthorized admin access attempt by user ID: " . ($_SESSION['user_id'] ?? 'unknown'));
        header("Location: /capstoneProject/errors/unauthorized.php");
        exit();
    }
}

function requireAdviser() {
    requireLogin();
    if (!isAdviser()) {
        error_log("Unauthorized adviser access attempt by user ID: " . ($_SESSION['user_id'] ?? 'unknown'));
        header("Location: /capstoneProject/errors/unauthorized.php");
        exit();
    }
}


function requireSupervisor() {
    requireLogin();
    if (!isSupervisor()) {
        header("Location: /capstoneProject/errors/unauthorized.php");
        exit();
    }
}

function requireStudent() {
    requireLogin();
    if (!isStudent()) {
        error_log("Unauthorized student access attempt by user ID: " . ($_SESSION['user_id'] ?? 'unknown'));
        header("Location: /capstoneProject/errors/unauthorized.php");
        exit();
    }
}