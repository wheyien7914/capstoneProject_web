<?php
// /pages/admin/dashboard.php

require_once '../../includes/db.php';
require_once '../../includes/auth_functions.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verify admin access
requireAdmin();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | School Portal</title>
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/capstoneProject/assets/css/admin.css">
</head>
<body class="d-flex flex-column min-vh-100">
    <?php include_once '../../includes/header.php'; ?>
    
    <div class="container-fluid flex-grow-1">
        <div class="row">
            <?php include __DIR__ . '/../../includes/navbar.php'; ?>
            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Admin Dashboard</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary">Share</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary">Export</button>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle">
                            <span data-feather="calendar"></span> This week
                        </button>
                    </div>
                </div>

                <!-- Dashboard Cards -->
                <div class="row g-4">
                    <div class="col-md-4">
                        <div class="card card-hover h-100">
                            <div class="card-body text-center">
                                <i class="bi bi-people-fill display-4 text-primary mb-3"></i>
                                <h5 class="card-title">Manage Users</h5>
                                <p class="card-text">Create and manage all system users</p>
                                <a href="/capstoneProject/pages/admin/manage_users.php" class="btn btn-primary stretched-link">Go to Users</a>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card card-hover h-100">
                            <div class="card-body text-center">
                                <i class="bi bi-graph-up-arrow display-4 text-info mb-3"></i>
                                <h5 class="card-title">Reports</h5>
                                <p class="card-text">View system reports and analytics</p>
                                <a href="/capstoneProject/pages/admin/reports.php" class="btn btn-info stretched-link">View Reports</a>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card card-hover h-100">
                            <div class="card-body text-center">
                                <i class="bi bi-person-circle display-4 text-success mb-3"></i>
                                <h5 class="card-title">Profile</h5>
                                <p class="card-text">Update your profile and credentials</p>
                                <a href="/capstoneProject/pages/admin/profile.php" class="btn btn-success stretched-link">Go to Profile</a>
                            </div>
                        </div>
                    </div>

                    <!-- Additional Cards -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0">Quick Stats</h5>
                            </div>
                            <div class="card-body">
                                <div class="row text-center">
                                    <div class="col-4">
                                        <h6 class="text-muted">Students</h6>
                                        <h3>245</h3>
                                    </div>
                                    <div class="col-4">
                                        <h6 class="text-muted">Teachers</h6>
                                        <h3>32</h3>
                                    </div>
                                    <div class="col-4">
                                        <h6 class="text-muted">Active</h6>
                                        <h3>12</h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0">Recent Activity</h5>
                            </div>
                            <div class="card-body">
                                <ul class="list-group list-group-flush">
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        New student registration
                                        <span class="badge bg-primary rounded-pill">Just now</span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        Grade submission
                                        <span class="badge bg-primary rounded-pill">2 mins ago</span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        System update
                                        <span class="badge bg-primary rounded-pill">1 hour ago</span>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <?php include '../../includes/footer.php'; ?>

    <script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
    <script src="/capstoneProject/assets/js/admin.js"></script>
</body>
</html>