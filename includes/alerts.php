<?php
/**
 * Alert System for Capstone Project
 * 
 * Usage:
 * 1. Set alert in PHP: setAlert('success', 'User added successfully!');
 * 2. Include this file: include 'includes/alerts.php';
 * 3. Display alert: displayAlert();
 * 
 * Alert Types: success, danger, warning, info
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Set an alert message
 * @param string $type Alert type (success, danger, warning, info)
 * @param string $message Alert message
 */
function setAlert($type, $message) {
    $_SESSION['alert'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Display alert if exists
 * @return void
 */
function displayAlert() {
    if (isset($_SESSION['alert'])) {
        $alert = $_SESSION['alert'];
        $type = htmlspecialchars($alert['type']);
        $message = htmlspecialchars($alert['message']);
        
        // Icon mapping
        $icons = [
            'success' => 'bi-check-circle-fill',
            'danger' => 'bi-exclamation-triangle-fill',
            'warning' => 'bi-exclamation-circle-fill',
            'info' => 'bi-info-circle-fill'
        ];
        
        $icon = $icons[$type] ?? 'bi-info-circle-fill';
        
        echo <<<HTML
        <div class="alert alert-{$type} alert-dismissible fade show floating-alert" role="alert" id="systemAlert">
            <div class="d-flex align-items-center">
                <i class="bi {$icon} me-2 fs-5"></i>
                <div>{$message}</div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <style>
        .floating-alert {
            position: fixed;
            top: 80px;
            right: 20px;
            z-index: 9999;
            min-width: 350px;
            max-width: 500px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            animation: slideInRight 0.3s ease-out;
        }
        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        @keyframes slideOutRight {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }
        .floating-alert.hiding {
            animation: slideOutRight 0.3s ease-out forwards;
        }
        </style>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            var alert = document.getElementById('systemAlert');
            if (alert) {
                // Auto-dismiss after 5 seconds
                setTimeout(function() {
                    alert.classList.add('hiding');
                    setTimeout(function() {
                        var bsAlert = bootstrap.Alert.getInstance(alert);
                        if (bsAlert) {
                            bsAlert.close();
                        }
                    }, 300);
                }, 5000);
            }
        });
        </script>
HTML;
        
        // Clear alert after displaying
        unset($_SESSION['alert']);
    }
}

/**
 * Check if alert exists
 * @return bool
 */
function hasAlert() {
    return isset($_SESSION['alert']);
}
