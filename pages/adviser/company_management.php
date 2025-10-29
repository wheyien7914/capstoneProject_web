<?php
require_once __DIR__ . '/../../includes/auth_functions.php';
require_once __DIR__ . '/../../includes/db.php';
requireAdviser();
if (!isset($conn) || !$conn instanceof mysqli) { $conn = getDBConnection(); }

$adviser_id = $_SESSION['user_id'];
$messages = ['success'=>null,'error'=>null];

// Handle update supervisor/company details
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    if ($action === 'update_supervisor') {
        $supervisor_id = (int)($_POST['supervisor_id'] ?? 0);
        $company_name = trim($_POST['company_name'] ?? '');
        $company_address = trim($_POST['company_address'] ?? '');
        $company_capacity = strlen($_POST['company_capacity'] ?? '') ? (int)$_POST['company_capacity'] : null;
        $contact_number = trim($_POST['contact_number'] ?? '');
        $firstname = trim($_POST['firstname'] ?? '');
        $lastname = trim($_POST['lastname'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        if ($supervisor_id && $company_name && $firstname && $lastname && $email) {
            // Update user details
            $userStmt = $conn->prepare("UPDATE users SET 
                contact_number=?, firstname=?, lastname=?, email=?, is_active=? 
                WHERE id=? AND user_role='supervisor'");
            $userStmt->bind_param('ssssii', 
                $contact_number, $firstname, $lastname, $email, $is_active, $supervisor_id);
            
            // Update/Insert company details
            $companyStmt = $conn->prepare("INSERT INTO companies (company_name, company_address, capacity, supervisor_id) 
                VALUES (?, ?, ?, ?) 
                ON DUPLICATE KEY UPDATE 
                company_name = VALUES(company_name), 
                company_address = VALUES(company_address), 
                capacity = VALUES(capacity)");
            $companyStmt->bind_param('ssii', $company_name, $company_address, $company_capacity, $supervisor_id);
            
            if ($userStmt->execute() && $companyStmt->execute()) {
                $messages['success'] = 'Supervisor/Company details updated successfully.';
            } else {
                $messages['error'] = 'Update failed: ' . $conn->error;
            }
            $userStmt->close();
            $companyStmt->close();
        } else {
            $messages['error'] = 'All required fields must be filled.';
        }
    }
}

// Fetch supervisors with company information and placement counts
$supervisors = $conn->query("
    SELECT u.*, c.company_name, c.company_address, c.capacity as company_capacity,
           COUNT(p.id) as total_placements,
           COUNT(CASE WHEN p.status = 'active' THEN 1 END) as active_placements
    FROM users u 
    LEFT JOIN companies c ON u.id = c.supervisor_id
    LEFT JOIN immersion_placements p ON u.id = p.supervisor_id 
    WHERE u.user_role = 'supervisor' 
    GROUP BY u.id 
    ORDER BY u.is_active DESC, c.company_name ASC, u.lastname ASC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Company Management | Adviser</title>
<link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
<style>
.badge-cap { font-size:.65rem; }
.table-sm td { vertical-align: middle; }
.company-card {
  border: 1px solid #dee2e6;
  border-radius: 8px;
  margin-bottom: 1rem;
  transition: box-shadow 0.2s;
}
.company-card:hover {
  box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}
.status-badge {
  position: absolute;
  top: 10px;
  right: 10px;
}
</style>
</head>
<body>
<?php include_once '../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/navbar.php'; ?>

<link rel="stylesheet" href="/capstoneProject/assets/css/dashboard-layout.css">
<div class="main-content" id="mainContent">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h2 mb-0">Company & Supervisor Management</h1>
    <div class="text-muted">
      <small>Companies are managed through supervisor accounts in User Management</small>
    </div>
  </div>
      
      <?php if ($messages['success']): ?>
        <div class="alert alert-success alert-dismissible fade show">
          <?= htmlspecialchars($messages['success']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>
      
      <?php if ($messages['error']): ?>
        <div class="alert alert-danger alert-dismissible fade show">
          <?= htmlspecialchars($messages['error']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <div class="row">
        <?php if ($supervisors && $supervisors->num_rows > 0): ?>
          <?php while ($sup = $supervisors->fetch_assoc()): ?>
            <div class="col-md-6 col-lg-4 mb-4">
              <div class="company-card p-3 position-relative">
                <span class="status-badge badge bg-<?= $sup['is_active'] ? 'success' : 'secondary' ?>">
                  <?= $sup['is_active'] ? 'Active' : 'Inactive' ?>
                </span>
                
                <h5 class="card-title text-primary mb-2">
                  <?= htmlspecialchars($sup['company_name'] ?: 'No Company Name') ?>
                </h5>
                
                <div class="mb-3">
                  <h6 class="text-muted mb-1">Supervisor</h6>
                  <strong><?= htmlspecialchars($sup['firstname'] . ' ' . $sup['lastname']) ?></strong><br>
                  <small class="text-muted">
                    <i class="bi bi-envelope"></i> <?= htmlspecialchars($sup['email']) ?><br>
                    <?php if ($sup['contact_number']): ?>
                      <i class="bi bi-telephone"></i> <?= htmlspecialchars($sup['contact_number']) ?><br>
                    <?php endif; ?>
                    <i class="bi bi-person-badge"></i> Username: <?= htmlspecialchars($sup['username']) ?>
                  </small>
                </div>

                <?php if ($sup['company_address']): ?>
                  <div class="mb-3">
                    <h6 class="text-muted mb-1">Address</h6>
                    <small><?= htmlspecialchars($sup['company_address']) ?></small>
                  </div>
                <?php endif; ?>

                <div class="row text-center mb-3">
                  <div class="col-4">
                    <div class="border-end">
                      <strong class="d-block text-primary"><?= $sup['company_capacity'] ?: '—' ?></strong>
                      <small class="text-muted">Capacity</small>
                    </div>
                  </div>
                  <div class="col-4">
                    <div class="border-end">
                      <strong class="d-block text-success"><?= (int)$sup['active_placements'] ?></strong>
                      <small class="text-muted">Active</small>
                    </div>
                  </div>
                  <div class="col-4">
                    <strong class="d-block text-info"><?= (int)$sup['total_placements'] ?></strong>
                    <small class="text-muted">Total</small>
                  </div>
                </div>

                <div class="d-flex gap-2">
                  <button class="btn btn-sm btn-outline-primary flex-fill" 
                          data-bs-toggle="modal" 
                          data-bs-target="#supervisorModal" 
                          data-supervisor='<?= json_encode($sup, JSON_HEX_APOS|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_QUOT) ?>'>
                    <i class="bi bi-pencil"></i> Edit Details
                  </button>
                </div>
              </div>
            </div>
          <?php endwhile; ?>
        <?php else: ?>
          <div class="col-12">
            <div class="text-center py-5">
              <i class="bi bi-building text-muted" style="font-size: 3rem;"></i>
              <h4 class="text-muted mt-3">No Companies/Supervisors Found</h4>
              <p class="text-muted">Companies are created when supervisor accounts are added in User Management.</p>
              <a href="/capstoneProject/pages/admin/manage_users.php" class="btn btn-primary">
                <i class="bi bi-plus"></i> Add Supervisor
              </a>
            </div>
          </div>
        <?php endif; ?>
      </div>
</div>

<!-- Supervisor/Company Edit Modal -->
<div class="modal fade" id="supervisorModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form method="post">
        <input type="hidden" name="action" value="update_supervisor">
        <input type="hidden" name="supervisor_id" id="sup_id">
        
        <div class="modal-header">
          <h5 class="modal-title">Edit Supervisor & Company Details</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        
        <div class="modal-body">
          <div class="row g-3">
            <!-- Company Information -->
            <div class="col-12">
              <h6 class="text-primary border-bottom pb-2 mb-3">
                <i class="bi bi-building"></i> Company Information
              </h6>
            </div>
            
            <div class="col-md-8">
              <label class="form-label">Company Name *</label>
              <input class="form-control" name="company_name" id="sup_company_name" required>
            </div>
            
            <div class="col-md-4">
              <label class="form-label">Capacity</label>
              <input type="number" min="1" class="form-control" name="company_capacity" id="sup_company_capacity">
              <small class="text-muted">Max students</small>
            </div>
            
            <div class="col-12">
              <label class="form-label">Company Address</label>
              <textarea class="form-control" name="company_address" id="sup_company_address" rows="2" placeholder="Full company address"></textarea>
            </div>

            <!-- Supervisor Information -->
            <div class="col-12 mt-4">
              <h6 class="text-success border-bottom pb-2 mb-3">
                <i class="bi bi-person-badge"></i> Supervisor Details
              </h6>
            </div>
            
            <div class="col-md-6">
              <label class="form-label">First Name *</label>
              <input class="form-control" name="firstname" id="sup_firstname" required>
            </div>
            
            <div class="col-md-6">
              <label class="form-label">Last Name *</label>
              <input class="form-control" name="lastname" id="sup_lastname" required>
            </div>
            
            <div class="col-md-6">
              <label class="form-label">Email *</label>
              <input type="email" class="form-control" name="email" id="sup_email" required>
            </div>
            
            <div class="col-md-6">
              <label class="form-label">Contact Number</label>
              <input class="form-control" name="contact_number" id="sup_contact" placeholder="09xxxxxxxxx">
            </div>

            <!-- Account Status -->
            <div class="col-12 mt-4">
              <h6 class="text-warning border-bottom pb-2 mb-3">
                <i class="bi bi-gear"></i> Account Status
              </h6>
            </div>
            
            <div class="col-12">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="is_active" id="sup_is_active">
                <label class="form-check-label" for="sup_is_active">
                  <strong>Account Active</strong>
                  <br><small class="text-muted">Uncheck to disable supervisor account and company</small>
                </label>
              </div>
            </div>

            <!-- Read-only Information -->
            <div class="col-12 mt-4">
              <div class="bg-light p-3 rounded">
                <h6 class="text-muted mb-2">Account Information</h6>
                <div class="row">
                  <div class="col-md-6">
                    <small class="text-muted">Username:</small><br>
                    <span id="sup_username_display">—</span>
                  </div>
                  <div class="col-md-6">
                    <small class="text-muted">Created:</small><br>
                    <span id="sup_created_display">—</span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">
            <i class="bi bi-check"></i> Update Details
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
<script>
const supervisorModal = document.getElementById('supervisorModal');
supervisorModal?.addEventListener('show.bs.modal', e => {
  const btn = e.relatedTarget;
  if (!btn) return;
  
  const raw = btn.getAttribute('data-supervisor');
  let data = {};
  try { 
    data = JSON.parse(raw); 
  } catch(e) {
    console.error('Error parsing supervisor data:', e);
    return;
  }
  
  // Fill form fields
  document.getElementById('sup_id').value = data.id || '';
  document.getElementById('sup_company_name').value = data.company_name || '';
  document.getElementById('sup_company_capacity').value = data.company_capacity || '';
  document.getElementById('sup_company_address').value = data.company_address || '';
  document.getElementById('sup_firstname').value = data.firstname || '';
  document.getElementById('sup_lastname').value = data.lastname || '';
  document.getElementById('sup_email').value = data.email || '';
  document.getElementById('sup_contact').value = data.contact_number || '';
  document.getElementById('sup_is_active').checked = data.is_active == 1;
  
  // Display read-only information
  document.getElementById('sup_username_display').textContent = data.username || '—';
  
  // Format created date
  let createdDate = '—';
  if (data.created_at) {
    try {
      createdDate = new Date(data.created_at).toLocaleDateString();
    } catch(e) {
      createdDate = data.created_at;
    }
  }
  document.getElementById('sup_created_display').textContent = createdDate;
});
</script>
</body>
</html>
