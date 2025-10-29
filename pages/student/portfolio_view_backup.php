<?php
require_once __DIR__ . '/../../includes/auth_functions.php';
require_once __DIR__ . '/../../includes/db.php';
requireStudent();

if (!isset($conn) || !$conn instanceof mysqli) { 
    $conn = getDBConnection(); 
}

$student_id = $_SESSION['user_id'];

// Get student info
$student_stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$student_stmt->bind_param('i', $student_id);
$student_stmt->execute();
$student_result = $student_stmt->get_result();
$student = $student_result->fetch_assoc();
$student_stmt->close();

// Get portfolio data
$portfolio_stmt = $conn->prepare("SELECT * FROM immersion_portfolio WHERE student_id = ?");
$portfolio_stmt->bind_param('i', $student_id);
$portfolio_stmt->execute();
$portfolio_result = $portfolio_stmt->get_result();
$portfolio = $portfolio_result->fetch_assoc();
$portfolio_stmt->close();

if (!$portfolio) {
    header('Location: portfolio_form.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Portfolio</title>
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/capstoneProject/assets/css/dashboard-layout.css">
    <style>
        .section-card {
            border-left: 4px solid #0d6efd;
            margin-bottom: 20px;
        }
        .info-label {
            font-weight: 600;
            color: #6c757d;
            font-size: 0.875rem;
            text-transform: uppercase;
            margin-bottom: 0.25rem;
        }
        .info-value {
            margin-bottom: 1rem;
            padding: 0.5rem;
            background: #f8f9fa;
            border-radius: 4px;
        }
        .section-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 8px 8px 0 0;
            margin-bottom: 1.5rem;
        }
        .activity-section {
            background: #ffffff;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        .activity-title {
            color: #495057;
            font-weight: 600;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #e9ecef;
        }
        table.data-table {
            font-size: 0.9rem;
        }
        table.data-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #495057;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            .section-card {
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>
<?php include_once '../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/navbar.php'; ?>

<div class="main-content" id="mainContent">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4 no-print">
            <h1 class="h2 mb-0"><i class="bi bi-eye"></i> Portfolio Overview</h1>
            <div>
                <a href="portfolio_form.php" class="btn btn-primary me-2">
                    <i class="bi bi-pencil"></i> Edit Portfolio
                </a>
                <a href="dashboard.php" class="btn btn-outline-secondary me-2">
                    <i class="bi bi-arrow-left"></i> Back
                </a>
                <button onclick="window.print()" class="btn btn-success">
                    <i class="bi bi-printer"></i> Print
                </button>
            </div>
        </div>

        <!-- Student Information Section -->
        <div class="card section-card shadow-sm">
            <div class="section-header">
                <h3 class="mb-0"><i class="bi bi-person-circle"></i> Student Information Sheet</h3>
            </div>
            <div class="card-body">
                <!-- Header with Name and Photo -->
                <div class="row mb-4">
                    <div class="col-md-9">
                        <div class="form-group mb-3">
                            <label class="form-label fw-bold">Name:</label>
                            <div class="form-control-plaintext border-bottom border-dark"><?= htmlspecialchars($portfolio['name'] ?? '') ?></div>
                        </div>
                        <div class="form-group mb-3">
                            <label class="form-label fw-bold">Date of Birth:</label>
                            <div class="form-control-plaintext border-bottom border-dark"><?= htmlspecialchars($portfolio['date_of_birth'] ?? '') ?></div>
                        </div>
                        <div class="form-group mb-3">
                            <label class="form-label fw-bold">Parent's/Guardian's Name:</label>
                            <div class="form-control-plaintext border-bottom border-dark"><?= htmlspecialchars($portfolio['parents_guardian_name'] ?? '') ?></div>
                        </div>
                    </div>
                    <div class="col-md-3 text-center">
                        <div class="border border-2 border-dark" style="width: 120px; height: 150px; margin: 0 auto; display: flex; align-items: center; justify-content: center; background-color: #f9f9f9;">
                            <?php if (!empty($portfolio['profile_picture'])): ?>
                                <img src="/capstoneProject/uploads/portfolio/<?= basename($portfolio['profile_picture']) ?>" 
                                     style="width: 100%; height: 100%; object-fit: cover;" 
                                     alt="2x2 Photo">
                            <?php else: ?>
                                <div class="text-center">
                                    <div style="font-size: 40px;">👤</div>
                                    <small class="text-muted">2x2 Photo</small>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-12">
                    <div class="col-md-6">
                        <div class="info-label">Date of Birth</div>
                        <div class="info-value"><?= htmlspecialchars($portfolio['date_of_birth'] ?? 'N/A') ?></div>
                    </div>
                    <div class="col-md-12">
                        <div class="info-label">Parent's/Guardian's Name</div>
                        <div class="info-value"><?= htmlspecialchars($portfolio['parents_guardian_name'] ?? 'N/A') ?></div>
                    </div>
                    <div class="col-md-12">
                        <div class="info-label">Current Address</div>
                        <div class="info-value"><?= nl2br(htmlspecialchars($portfolio['current_address'] ?? 'N/A')) ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-label">Email Address</div>
                        <div class="info-value"><?= htmlspecialchars($portfolio['email_address'] ?? 'N/A') ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-label">Cellphone Number</div>
                        <div class="info-value"><?= htmlspecialchars($portfolio['cellphone_number'] ?? 'N/A') ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-label">Religion</div>
                        <div class="info-value"><?= htmlspecialchars($portfolio['religion'] ?? 'N/A') ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-label">Health Issues/Allergies</div>
                        <div class="info-value"><?= htmlspecialchars($portfolio['health_issues_allergies'] ?? 'N/A') ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-label">Hobbies/Pastime</div>
                        <div class="info-value"><?= htmlspecialchars($portfolio['hobbies_pastime'] ?? 'N/A') ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-label">Skills/Talents</div>
                        <div class="info-value"><?= htmlspecialchars($portfolio['skills_talents'] ?? 'N/A') ?></div>
                    </div>
                    <div class="col-md-12">
                        <div class="info-label">Support Group/Home Companions</div>
                        <div class="info-value"><?= htmlspecialchars($portfolio['support_group_home_companions'] ?? 'N/A') ?></div>
                    </div>
                    <div class="col-md-12">
                        <div class="info-label">Favorites</div>
                        <div class="info-value"><?= htmlspecialchars($portfolio['favorites'] ?? 'N/A') ?></div>
                    </div>
                    <div class="col-md-12">
                        <div class="info-label">One Word That Describes Yourself</div>
                        <div class="info-value"><?= htmlspecialchars($portfolio['one_word_describes_self'] ?? 'N/A') ?></div>
                    </div>
                </div>

                <h5 class="mt-4 mb-3 text-primary">Reflection Questions</h5>
                <div class="row">
                    <div class="col-12">
                        <div class="info-label">How do you feel about the school?</div>
                        <div class="info-value"><?= nl2br(htmlspecialchars($portfolio['feel_about_school'] ?? 'N/A')) ?></div>
                    </div>
                    <div class="col-12">
                        <div class="info-label">Memorable Subject/Class</div>
                        <div class="info-value"><?= nl2br(htmlspecialchars($portfolio['memorable_subject_class'] ?? 'N/A')) ?></div>
                    </div>
                    <div class="col-12">
                        <div class="info-label">Plans After Senior High School</div>
                        <div class="info-value"><?= nl2br(htmlspecialchars($portfolio['plans_after_shs'] ?? 'N/A')) ?></div>
                    </div>
                    <div class="col-12">
                        <div class="info-label">Career Path</div>
                        <div class="info-value"><?= nl2br(htmlspecialchars($portfolio['career_path'] ?? 'N/A')) ?></div>
                    </div>
                    <div class="col-12">
                        <div class="info-label">Philosophy in Life</div>
                        <div class="info-value"><?= nl2br(htmlspecialchars($portfolio['philosophy_life'] ?? 'N/A')) ?></div>
                    </div>
                    <div class="col-12">
                        <div class="info-label">Dreams and Ambitions</div>
                        <div class="info-value"><?= nl2br(htmlspecialchars($portfolio['dreams_ambitions'] ?? 'N/A')) ?></div>
                    </div>
                    <div class="col-12">
                        <div class="info-label">Plan to Achieve Goals</div>
                        <div class="info-value"><?= nl2br(htmlspecialchars($portfolio['plan_achieve_goals'] ?? 'N/A')) ?></div>
                    </div>
                    <div class="col-12">
                        <div class="info-label">Expectations and Apprehensions for Immersion</div>
                        <div class="info-value"><?= nl2br(htmlspecialchars($portfolio['expectations_apprehensions_immersion'] ?? 'N/A')) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pre-Immersion Section -->
        <div class="card section-card shadow-sm">
            <div class="section-header" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);">
                <h3 class="mb-0"><i class="bi bi-clipboard-check"></i> Pre-Immersion Activities</h3>
            </div>
            <div class="card-body">
                <div class="activity-section">
                    <h6 class="activity-title">Activity 1: The Immersion</h6>
                    <div class="info-value"><?= nl2br(htmlspecialchars($portfolio['pre_activity_1_immersion'] ?? 'Not yet filled')) ?></div>
                </div>

                <div class="activity-section">
                    <h6 class="activity-title">Activity 2: Do's and Don'ts</h6>
                    <?php
                    $dosdonts = [];
                    if (!empty($portfolio['pre_activity_2_dos_donts'])) {
                        $dosdonts = json_decode($portfolio['pre_activity_2_dos_donts'], true) ?: [];
                    }
                    if (!empty($dosdonts)):
                    ?>
                    <table class="table table-bordered data-table">
                        <thead>
                            <tr>
                                <th width="50%">Do's</th>
                                <th width="50%">Don'ts</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($dosdonts as $item): ?>
                            <tr>
                                <td><?= nl2br(htmlspecialchars($item['dos'] ?? '')) ?></td>
                                <td><?= nl2br(htmlspecialchars($item['donts'] ?? '')) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <p class="text-muted">Not yet filled</p>
                    <?php endif; ?>
                </div>

                <div class="activity-section">
                    <h6 class="activity-title">Activity 3: Conflict Resolution</h6>
                    <div class="info-value"><?= nl2br(htmlspecialchars($portfolio['pre_activity_3_conflict_resolution'] ?? 'Not yet filled')) ?></div>
                </div>
            </div>
        </div>

        <!-- Immersion Proper Section -->
        <div class="card section-card shadow-sm">
            <div class="section-header" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                <h3 class="mb-0"><i class="bi bi-briefcase"></i> Immersion Proper Activities</h3>
            </div>
            <div class="card-body">
                <div class="activity-section">
                    <h6 class="activity-title">Activity 1: Activities Performed</h6>
                    <?php
                    $activities = [];
                    if (!empty($portfolio['proper_activity_1_activities_performed'])) {
                        $activities = json_decode($portfolio['proper_activity_1_activities_performed'], true) ?: [];
                    }
                    if (!empty($activities)):
                    ?>
                    <table class="table table-bordered data-table">
                        <thead>
                            <tr>
                                <th width="15%">Date</th>
                                <th width="55%">Activities Done</th>
                                <th width="30%">Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activities as $item): ?>
                            <tr>
                                <td><?= htmlspecialchars($item['date'] ?? '') ?></td>
                                <td><?= nl2br(htmlspecialchars($item['activities_done'] ?? '')) ?></td>
                                <td><?= htmlspecialchars($item['remarks'] ?? '') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <p class="text-muted">Not yet filled</p>
                    <?php endif; ?>
                    
                    <?php
                    $attachments = [];
                    if (!empty($portfolio['proper_activity_1_attachments'])) {
                        $attachments = json_decode($portfolio['proper_activity_1_attachments'], true) ?: [];
                    }
                    if (!empty($attachments)):
                    ?>
                    <h6 class="mt-4 mb-2">Attachments/Documents:</h6>
                    <div class="row g-2">
                        <?php foreach ($attachments as $file): 
                            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                            $is_image = in_array($ext, ['jpg', 'jpeg', 'png']);
                        ?>
                        <div class="col-md-3">
                            <?php if ($is_image): ?>
                            <a href="/capstoneProject/uploads/portfolio/<?= basename($file) ?>" target="_blank">
                                <img src="/capstoneProject/uploads/portfolio/<?= basename($file) ?>" class="img-fluid rounded shadow-sm" alt="Attachment">
                            </a>
                            <?php else: ?>
                            <a href="/capstoneProject/uploads/portfolio/<?= basename($file) ?>" target="_blank" class="btn btn-outline-primary btn-sm w-100">
                                <i class="bi bi-file-earmark-pdf"></i> <?= basename($file) ?>
                            </a>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="activity-section">
                    <h6 class="activity-title">Activity 2: Task Tracking Sheet</h6>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="info-label">Specialization</div>
                            <div class="info-value"><?= htmlspecialchars($portfolio['proper_activity_2_specialization'] ?? 'N/A') ?></div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-label">Area</div>
                            <div class="info-value"><?= htmlspecialchars($portfolio['proper_activity_2_area'] ?? 'N/A') ?></div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-label">Tracking Start Date</div>
                            <div class="info-value"><?= htmlspecialchars($portfolio['proper_activity_2_tracking_start'] ?? 'N/A') ?></div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-label">Tracking End Date</div>
                            <div class="info-value"><?= htmlspecialchars($portfolio['proper_activity_2_tracking_end'] ?? 'N/A') ?></div>
                        </div>
                    </div>

                    <h6 class="mb-2">Daily Tasks:</h6>
                    <?php
                    $dailytasks = [];
                    if (!empty($portfolio['proper_activity_2_daily_tasks'])) {
                        $dailytasks = json_decode($portfolio['proper_activity_2_daily_tasks'], true) ?: [];
                    }
                    if (!empty($dailytasks)):
                    ?>
                    <table class="table table-bordered data-table">
                        <thead>
                            <tr>
                                <th width="35%">Daily Task</th>
                                <th width="15%">Start</th>
                                <th width="15%">End</th>
                                <th width="35%">Comments</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($dailytasks as $item): ?>
                            <tr>
                                <td><?= htmlspecialchars($item['daily_task'] ?? '') ?></td>
                                <td><?= htmlspecialchars($item['start'] ?? '') ?></td>
                                <td><?= htmlspecialchars($item['end'] ?? '') ?></td>
                                <td><?= htmlspecialchars($item['comments'] ?? '') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <p class="text-muted">Not yet filled</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Post-Immersion Section -->
        <div class="card section-card shadow-sm">
            <div class="section-header" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                <h3 class="mb-0"><i class="bi bi-check2-circle"></i> Post-Immersion Activities</h3>
            </div>
            <div class="card-body">
                <div class="activity-section">
                    <h6 class="activity-title">Activity 1: Photo Collage</h6>
                    <?php
                    $collage = [];
                    if (!empty($portfolio['post_activity_1_collage'])) {
                        $collage = json_decode($portfolio['post_activity_1_collage'], true) ?: [];
                    }
                    if (!empty($collage)):
                    ?>
                    <div class="row g-3">
                        <?php foreach ($collage as $photo): ?>
                        <div class="col-md-4 col-sm-6">
                            <a href="/capstoneProject/uploads/portfolio/<?= basename($photo) ?>" target="_blank">
                                <img src="/capstoneProject/uploads/portfolio/<?= basename($photo) ?>" class="img-fluid rounded shadow" alt="Immersion Photo" style="width: 100%; height: 200px; object-fit: cover;">
                            </a>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <p class="text-muted">No photos uploaded yet</p>
                    <?php endif; ?>
                </div>

                <div class="activity-section">
                    <h6 class="activity-title">Activity 2: Accomplishment Report</h6>
                    <div class="info-value"><?= nl2br(htmlspecialchars($portfolio['post_activity_2_accomplishment_report'] ?? 'Not yet filled')) ?></div>
                </div>

                <div class="activity-section">
                    <h6 class="activity-title">Activity 3: Immersion Highlights</h6>
                    <div class="info-value"><?= nl2br(htmlspecialchars($portfolio['post_activity_3_highlights'] ?? 'Not yet filled')) ?></div>
                </div>

                <div class="activity-section">
                    <h6 class="activity-title">Activity 4: Reflection</h6>
                    <div class="info-value"><?= nl2br(htmlspecialchars($portfolio['post_activity_4_reflection'] ?? 'Not yet filled')) ?></div>
                </div>
                
                <?php if (!empty($portfolio['completion_certificate_path'])): ?>
                <div class="activity-section">
                    <h6 class="activity-title">Completion Certificate</h6>
                    <?php 
                    $cert_ext = strtolower(pathinfo($portfolio['completion_certificate_path'], PATHINFO_EXTENSION));
                    $is_cert_image = in_array($cert_ext, ['jpg', 'jpeg', 'png']);
                    ?>
                    <?php if ($is_cert_image): ?>
                    <a href="/capstoneProject/uploads/portfolio/<?= basename($portfolio['completion_certificate_path']) ?>" target="_blank">
                        <img src="/capstoneProject/uploads/portfolio/<?= basename($portfolio['completion_certificate_path']) ?>" class="img-fluid rounded shadow" alt="Certificate" style="max-width: 600px;">
                    </a>
                    <?php else: ?>
                    <a href="/capstoneProject/uploads/portfolio/<?= basename($portfolio['completion_certificate_path']) ?>" target="_blank" class="btn btn-primary">
                        <i class="bi bi-file-earmark-pdf"></i> View Certificate
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<script src="/capstoneProject/assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
