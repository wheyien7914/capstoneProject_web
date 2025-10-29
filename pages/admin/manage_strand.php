<?php
require_once '../../includes/db.php';
require_once '../../includes/auth_functions.php';
require_once '../../includes/alerts.php';
$conn = getDBConnection();

// Admin access only
session_start();
requireAdmin();

// Handle add, edit, delete, assign adviser
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_strand'])) {
        $strand_name = trim($_POST['strand_name']);
        $target_hours = (int)$_POST['target_hours'];
        if (!empty($strand_name) && $target_hours > 0) {
            $stmt = $conn->prepare("INSERT INTO strands (strand_name, target_hours) VALUES (?, ?)");
            $stmt->bind_param("si", $strand_name, $target_hours);
            if ($stmt->execute()) {
                setAlert('success', "Strand '{$strand_name}' added successfully!");
            } else {
                setAlert('danger', "Error adding strand: " . $conn->error);
            }
            $stmt->close();
        } else {
            setAlert('warning', "Please provide a valid strand name and target hours.");
        }
    }
    
    if (isset($_POST['edit_strand'])) {
        $strand_id = (int)$_POST['strand_id'];
        $strand_name = trim($_POST['strand_name']);
        $target_hours = (int)$_POST['target_hours'];
        if (!empty($strand_name) && $strand_id > 0 && $target_hours > 0) {
            $stmt = $conn->prepare("UPDATE strands SET strand_name = ?, target_hours = ? WHERE id = ?");
            $stmt->bind_param("sii", $strand_name, $target_hours, $strand_id);
            if ($stmt->execute()) {
                setAlert('success', "Strand '{$strand_name}' updated successfully!");
            } else {
                setAlert('danger', "Error updating strand: " . $conn->error);
            }
            $stmt->close();
        } else {
            setAlert('warning', "Invalid data provided for strand update.");
        }
    }
    
    if (isset($_POST['delete_strand'])) {
        $strand_id = (int)$_POST['strand_id'];
        if ($strand_id > 0) {
            // Check if strand is being used by students
            $check = $conn->prepare("SELECT COUNT(*) as count FROM users WHERE strand_id = ?");
            $check->bind_param("i", $strand_id);
            $check->execute();
            $result = $check->get_result()->fetch_assoc();
            
            if ($result['count'] > 0) {
                setAlert('warning', "Cannot delete strand: It is assigned to " . $result['count'] . " student(s).");
            } else {
                $stmt = $conn->prepare("DELETE FROM strands WHERE id = ?");
                $stmt->bind_param("i", $strand_id);
                if ($stmt->execute()) {
                    setAlert('success', "Strand deleted successfully!");
                } else {
                    setAlert('danger', "Error deleting strand: " . $conn->error);
                }
                $stmt->close();
            }
            $check->close();
        }
    }
    
    if (isset($_POST['assign_adviser'])) {
        $strand_id = (int)$_POST['strand_id'];
        $adviser_id = (int)$_POST['adviser_id'];
        if ($strand_id > 0 && $adviser_id > 0) {
            // Get adviser name for message
            $adviser_query = $conn->prepare("SELECT firstname, lastname FROM users WHERE id = ?");
            $adviser_query->bind_param("i", $adviser_id);
            $adviser_query->execute();
            $adviser_data = $adviser_query->get_result()->fetch_assoc();
            $adviser_name = $adviser_data['firstname'] . ' ' . $adviser_data['lastname'];
            $adviser_query->close();
            
            // First, remove any existing adviser assigned to this strand
            $clear_old = $conn->prepare("UPDATE users SET strand_id = NULL WHERE strand_id = ? AND user_role = 'adviser'");
            $clear_old->bind_param("i", $strand_id);
            $clear_old->execute();
            $clear_old->close();
            
            // Then assign the new adviser to this strand
            $stmt = $conn->prepare("UPDATE users SET strand_id = ? WHERE id = ? AND user_role = 'adviser'");
            $stmt->bind_param("ii", $strand_id, $adviser_id);
            if ($stmt->execute()) {
                setAlert('success', "Adviser '{$adviser_name}' assigned to strand successfully!");
            } else {
                setAlert('danger', "Error assigning adviser: " . $conn->error);
            }
            $stmt->close();
        } else {
            setAlert('warning', "Please select a valid adviser.");
        }
    }
    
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
    <link rel="stylesheet" href="/capstoneProject/assets/css/dashboard-layout.css">
 </head>
<body>

<?php include_once '../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/navbar.php'; ?>
<div class="main-content" id="mainContent">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Manage Strands</h1>
    </div>

    <!-- Alert Messages -->
    <?php displayAlert(); ?>

    <!-- Navigation Pills -->
    <div class="row mb-4">
        <div class="col-12">
            <ul class="nav nav-pills mb-3 justify-content-center" id="pills-tab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="pills-manage-tab" data-bs-toggle="pill" data-bs-target="#pills-manage" type="button" role="tab" aria-controls="pills-manage" aria-selected="true">
                        <i class="bi bi-pencil-square me-1"></i> Manage Strands
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="pills-assign-tab" data-bs-toggle="pill" data-bs-target="#pills-assign" type="button" role="tab" aria-controls="pills-assign" aria-selected="false">
                        <i class="bi bi-person-plus me-1"></i> Assign Advisers
                    </button>
                </li>
            </ul>
        </div>
    </div>

    <div class="tab-content" id="pills-tabContent">
        <!-- Manage Strands Tab -->
        <div class="tab-pane fade show active" id="pills-manage" role="tabpanel" aria-labelledby="pills-manage-tab">
            <!-- Add New Strand -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <i class="bi bi-plus-circle me-2"></i>Add New Strand
                </div>
                <div class="card-body">
                    <form method="POST" class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Strand Name</label>
                            <input type="text" name="strand_name" class="form-control" placeholder="Enter strand name" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Target Hours</label>
                            <input type="number" name="target_hours" class="form-control" value="80" min="1" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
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
                                    <th>Target Hours</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $strands->data_seek(0); // Reset pointer
                                $i = 1; 
                                while ($strand = $strands->fetch_assoc()): 
                                ?>
                                <tr>
                                    <td><?= $i++ ?></td>
                                    <td><strong><?= htmlspecialchars($strand['strand_name']) ?></strong></td>
                                    <td><?= (int)$strand['target_hours'] ?> hours</td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <!-- Edit Button Modal Trigger -->
                                            <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editModal<?= $strand['id'] ?>">
                                                <i class="bi bi-pencil-square me-1"></i>Edit
                                            </button>
                                            
                                            <!-- Delete form -->
                                            <form method="POST" onsubmit="return confirm('Are you sure you want to delete this strand?');" class="d-inline">
                                                <input type="hidden" name="strand_id" value="<?= $strand['id'] ?>">
                                                <button type="submit" name="delete_strand" class="btn btn-danger btn-sm">
                                                    <i class="bi bi-trash me-1"></i>Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                
                                <!-- Edit Modal -->
                                <div class="modal fade" id="editModal<?= $strand['id'] ?>" tabindex="-1" aria-labelledby="editModalLabel<?= $strand['id'] ?>" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header bg-warning">
                                                <h5 class="modal-title" id="editModalLabel<?= $strand['id'] ?>">
                                                    <i class="bi bi-pencil-square me-2"></i>Edit Strand
                                                </h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <form method="POST">
                                                <div class="modal-body">
                                                    <input type="hidden" name="strand_id" value="<?= $strand['id'] ?>">
                                                    <div class="mb-3">
                                                        <label class="form-label">Strand Name</label>
                                                        <input type="text" name="strand_name" class="form-control" value="<?= htmlspecialchars($strand['strand_name']) ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Target Hours</label>
                                                        <input type="number" name="target_hours" class="form-control" value="<?= (int)$strand['target_hours'] ?>" min="1" required>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" name="edit_strand" class="btn btn-warning">
                                                        <i class="bi bi-save me-2"></i>Save Changes
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Assign Advisers Tab -->
        <div class="tab-pane fade" id="pills-assign" role="tabpanel" aria-labelledby="pills-assign-tab">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <i class="bi bi-person-plus me-2"></i>Assign Advisers to Strands
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Strand Name</th>
                                    <th>Current Adviser</th>
                                    <th>Assign New Adviser</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $strands->data_seek(0); // Reset pointer
                                $i = 1; 
                                while ($strand = $strands->fetch_assoc()): 
                                ?>
                                <tr>
                                    <td><?= $i++ ?></td>
                                    <td><strong><?= htmlspecialchars($strand['strand_name']) ?></strong></td>
                                    <td>
                                        <?php if (isset($adviser_map[$strand['id']])): ?>
                                            <span class="badge bg-info text-dark">
                                                <i class="bi bi-person-check me-1"></i>
                                                <?= htmlspecialchars($adviser_map[$strand['id']]['lastname'] . ', ' . $adviser_map[$strand['id']]['firstname']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">
                                                <i class="bi bi-person-x me-1"></i>None assigned
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="POST" class="d-flex align-items-center">
                                            <input type="hidden" name="strand_id" value="<?= $strand['id'] ?>">
                                            <select name="adviser_id" class="form-select me-2" style="max-width: 250px;" required>
                                                <option value="" disabled selected>Select Adviser</option>
                                                <?php
                                                $advisers_opt = $conn->query("SELECT id, firstname, lastname, strand_id FROM users WHERE user_role = 'adviser'");
                                                while ($opt = $advisers_opt->fetch_assoc()):
                                                    $current_strand = $opt['strand_id'] ? " (Currently: Strand " . $opt['strand_id'] . ")" : "";
                                                ?>
                                                    <option value="<?= $opt['id'] ?>">
                                                        <?= htmlspecialchars($opt['lastname'] . ', ' . $opt['firstname'] . $current_strand) ?>
                                                    </option>
                                                <?php endwhile; ?>
                                            </select>
                                            <button type="submit" name="assign_adviser" class="btn btn-success btn-sm">
                                                <i class="bi bi-check-lg me-1"></i>Assign
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Hover-reveal sidebar logic
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('mainContent');
    let sidebarTimeout;
    // Show sidebar when mouse is at left edge
    document.body.addEventListener('mousemove', function(e) {
        if (e.clientX <= 10) {
            sidebar.classList.add('open');
            mainContent.classList.add('open');
        }
    });
    // Hide sidebar when mouse leaves sidebar
    sidebar.addEventListener('mouseleave', function() {
        sidebarTimeout = setTimeout(() => {
            sidebar.classList.remove('open');
            mainContent.classList.remove('open');
        }, 200);
    });
    sidebar.addEventListener('mouseenter', function() {
        if (sidebarTimeout) clearTimeout(sidebarTimeout);
    });
    </script>
</body>
</html>