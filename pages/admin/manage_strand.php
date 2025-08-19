<?php
require_once '../../includes/db.php';
require_once '../../includes/auth_functions.php';
$conn = getDBConnection();

// Admin access only
session_start();
requireAdmin();

// Handle add, edit, delete, assign adviser
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // [Keep all your existing POST handling code]
    header("Location: manage_strand.php");
    exit;
}

// Fetch all strands
$strands = $conn->query("SELECT * FROM strands");

// Fetch all advisers
$advisers = $conn->query("SELECT id, firstname, lastname, strand_id FROM users WHERE user_role = 'adviser'");

// Group advisers by strand_id
$adviser_map = [];
while ($adv = $advisers->fetch_assoc()) {
    if ($adv['strand_id']) {
        $adviser_map[$adv['strand_id']] = $adv;
    }
}

// Re-fetch strands (after adviser map)
$strands = $conn->query("SELECT * FROM strands");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Strands | School Portal</title>
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/capstoneProject/assets/css/admin.css">
</head>
<body class="d-flex flex-column min-vh-100">
    <?php include_once '../../includes/header.php'; ?>
    
    <div class="container-fluid flex-grow-1">
        <div class="row">
            <!-- Sidebar Navigation -->
            <?php include __DIR__ . '/../../includes/navbar.php'; ?>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Manage Strands</h1>
                </div>

                <!-- Add New Strand -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <i class="bi bi-plus-circle me-2"></i>Add New Strand
                    </div>
                    <div class="card-body">
                        <form method="POST" class="row g-3">
                            <div class="col-md-8">
                                <input type="text" name="strand_name" class="form-control" placeholder="Enter strand name" required>
                            </div>
                            <div class="col-md-4">
                                <button type="submit" name="add_strand" class="btn btn-primary w-100">
                                    <i class="bi bi-save me-2"></i>Add Strand
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Strands Table -->
                <div class="card">
                    <div class="card-header bg-dark text-white">
                        <i class="bi bi-list-ul me-2"></i>Strand List
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Strand Name</th>
                                        <th>Strand Adviser</th>
                                        <th>Assign Adviser</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $i = 1; while ($strand = $strands->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= $i++ ?></td>
                                        <td><?= htmlspecialchars($strand['strand_name']) ?></td>
                                        <td>
                                            <?php if (isset($adviser_map[$strand['id']])): ?>
                                                <?= htmlspecialchars($adviser_map[$strand['id']]['lastname'] . ', ' . $adviser_map[$strand['id']]['firstname']) ?>
                                            <?php else: ?>
                                                <span class="text-muted">None assigned</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <form method="POST" class="d-flex">
                                                <input type="hidden" name="strand_id" value="<?= $strand['id'] ?>">
                                                <select name="adviser_id" class="form-select me-2" required>
                                                    <option value="" disabled selected>Select Adviser</option>
                                                    <?php
                                                    $advisers_opt = $conn->query("SELECT id, firstname, lastname FROM users WHERE user_role = 'adviser'");
                                                    while ($opt = $advisers_opt->fetch_assoc()):
                                                    ?>
                                                        <option value="<?= $opt['id'] ?>"><?= htmlspecialchars($opt['lastname'] . ', ' . $opt['firstname']) ?></option>
                                                    <?php endwhile; ?>
                                                </select>
                                                <button type="submit" name="assign_adviser" class="btn btn-success">
                                                    <i class="bi bi-person-plus me-1"></i>Assign
                                                </button>
                                            </form>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <!-- Edit form -->
                                                <form method="POST" class="me-2">
                                                    <input type="hidden" name="strand_id" value="<?= $strand['id'] ?>">
                                                    <div class="input-group">
                                                        <input type="text" name="strand_name" class="form-control" value="<?= htmlspecialchars($strand['strand_name']) ?>" required>
                                                        <button type="submit" name="edit_strand" class="btn btn-warning">
                                                            <i class="bi bi-pencil-square"></i>
                                                        </button>
                                                    </div>
                                                </form>
                                                
                                                <!-- Delete form -->
                                                <form method="POST" onsubmit="return confirm('Are you sure you want to delete this strand?');">
                                                    <input type="hidden" name="strand_id" value="<?= $strand['id'] ?>">
                                                    <button type="submit" name="delete_strand" class="btn btn-danger">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <?php include '../../includes/footer.php'; ?>

    <script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>