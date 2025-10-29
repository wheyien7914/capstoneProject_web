# Alert System Implementation Guide

## Overview
A unified alert system has been implemented across the Capstone Project to provide consistent success/error feedback to users after database operations.

## Features
✅ **Floating Alerts** - Appears at top-right corner  
✅ **Auto-dismiss** - Automatically closes after 5 seconds  
✅ **Animated** - Smooth slide-in and slide-out animations  
✅ **Icon Support** - Different icons for each alert type  
✅ **Session-based** - Persists across page redirects  

## Alert Types
- `success` - Green alert with checkmark (✓)
- `danger` - Red alert with exclamation triangle (⚠)
- `warning` - Yellow alert with exclamation circle (!)
- `info` - Blue alert with info circle (ℹ)

## How to Use

### Step 1: Include the Alert System
Add this line after including `auth_functions.php`:
```php
require_once '../../includes/alerts.php';
```

### Step 2: Set Alert Messages in PHP
Replace old alert code with the new `setAlert()` function:

**OLD CODE:**
```php
$alertMessage = "User added successfully!";
$alertType = "success";
```

**NEW CODE:**
```php
setAlert('success', "User added successfully!");
```

### Step 3: Display Alerts in HTML
Replace the old alert display code with:

**OLD CODE:**
```php
<?php if (!empty($alertMessage)): ?>
    <div class="alert alert-<?= $alertType ?> alert-dismissible fade show">
        <?= $alertMessage ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
```

**NEW CODE:**
```php
<?php displayAlert(); ?>
```

## Complete Example

```php
<?php
require_once '../../includes/db.php';
require_once '../../includes/auth_functions.php';
require_once '../../includes/alerts.php'; // Add this line

$conn = getDBConnection();
session_start();
requireAdmin();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_item'])) {
        $name = trim($_POST['name']);
        
        if (!empty($name)) {
            $stmt = $conn->prepare("INSERT INTO items (name) VALUES (?)");
            $stmt->bind_param("s", $name);
            
            if ($stmt->execute()) {
                setAlert('success', "Item '{$name}' added successfully!");
            } else {
                setAlert('danger', "Error adding item: " . $conn->error);
            }
            $stmt->close();
        } else {
            setAlert('warning', "Please provide a valid name.");
        }
        
        // Redirect to avoid form resubmission
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Page</title>
    <link href="/capstoneProject/assets/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <div class="container">
        <h1>My Page</h1>
        
        <!-- Display alert here -->
        <?php displayAlert(); ?>
        
        <form method="POST">
            <input type="text" name="name" class="form-control" required>
            <button type="submit" name="add_item" class="btn btn-primary">Add Item</button>
        </form>
    </div>
</body>
</html>
```

## Pages Already Updated
✅ `admin/manage_strand.php` - Fully implemented  
✅ `admin/manage_users.php` - Fully implemented  

## Pages That Need Updates

### Admin Pages
- [ ] `admin/dashboard.php`
- [ ] `admin/profile.php`
- [ ] `admin/bulk_upload_students.php`
- [ ] `admin/view_users.php`
- [ ] `admin/login_logs.php`

### Adviser Pages
- [ ] `adviser/dashboard.php`
- [ ] `adviser/profile.php`
- [ ] `adviser/task_management.php`
- [ ] `adviser/task_tracking.php`
- [ ] `adviser/immersion_management.php`
- [ ] `adviser/immersion_portfolio.php`
- [ ] `adviser/performance_evaluation.php`
- [ ] `adviser/company_management.php`
- [ ] `adviser/daily_performance.php`
- [ ] `adviser/view_students.php`
- [ ] `adviser/student_performance.php`
- [ ] `adviser/student_task_tracking.php`
- [ ] `adviser/reports.php`

### Supervisor Pages
- [ ] `supervisor/dashboard.php`
- [ ] `supervisor/profile.php`
- [ ] `supervisor/task_tracking.php`
- [ ] `supervisor/student_tasks.php`
- [ ] `supervisor/attendance_verification.php`
- [ ] `supervisor/verify_attendance.php`
- [ ] `supervisor/daily_performance.php`
- [ ] `supervisor/performance_evaluation.php`
- [ ] `supervisor/student_performance.php`
- [ ] `supervisor/student_verification.php`
- [ ] `supervisor/student_attendance_details.php`
- [ ] `supervisor/save_working_hours.php`

### Student Pages
- [ ] `student/dashboard.php`
- [ ] `student/profile.php`
- [ ] `student/task_tracking.php`
- [ ] `student/weekly_diary.php`
- [ ] `student/portfolio_view.php`
- [ ] `student/portfolio_form.php`
- [ ] `student/remove_attachment.php`
- [ ] `student/export_to_word.php`

## Alert Message Best Practices

### ✅ DO:
```php
// Be specific about what was done
setAlert('success', "Student 'John Doe' added successfully!");

// Include relevant details
setAlert('danger', "Cannot delete strand: It is assigned to 5 student(s).");

// Provide actionable information
setAlert('warning', "Please fill in all required fields before submitting.");
```

### ❌ DON'T:
```php
// Too vague
setAlert('success', "Success!");

// Technical jargon users won't understand
setAlert('danger', "mysqli_sql_exception in line 42");

// All caps or excessive punctuation
setAlert('warning', "WARNING!!! ERROR DETECTED!!!");
```

## Customization

### Change Auto-Dismiss Time
Edit line in `/includes/alerts.php`:
```javascript
}, 5000); // Change 5000 (5 seconds) to your preferred time
```

### Add Custom Alert Types
Add to the `$icons` array in `/includes/alerts.php`:
```php
$icons = [
    'success' => 'bi-check-circle-fill',
    'danger' => 'bi-exclamation-triangle-fill',
    'warning' => 'bi-exclamation-circle-fill',
    'info' => 'bi-info-circle-fill',
    'custom' => 'bi-star-fill' // Add your custom type
];
```

## Troubleshooting

**Alert not showing?**
1. Check if `displayAlert()` is called in HTML
2. Verify `require_once '../../includes/alerts.php';` is included
3. Make sure `setAlert()` is called BEFORE any `header()` redirects
4. Check browser console for JavaScript errors

**Alert showing wrong message?**
1. Make sure you're calling `setAlert()` not setting `$alertMessage`
2. Clear browser cache
3. Check if session is started properly

**Multiple alerts appearing?**
1. Only call `displayAlert()` once per page
2. Make sure you redirect after setting alert to prevent form resubmission

## Support
For issues or questions about the alert system, contact the development team.
