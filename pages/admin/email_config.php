<?php
// Email Configuration for Bulk Credential Sending
// Update with your actual Gmail credentials

return [
    // Gmail SMTP Configuration
    'smtp_host' => 'smtp.gmail.com',
    'smtp_port' => 587,
    'smtp_username' => 'wheyien4785@gmail.com', // TODO: Replace with your Gmail address
    'smtp_password' => 'ilrj wjck dlex ragc',     // App Password without spaces
    'from_email' => 'wheyien4785@gmail.com',    // TODO: Replace with your Gmail address
    'from_name' => 'School Administration',
    
    // Email Template Settings
    'subject' => 'Your School Portal Account Credentials',
    'school_name' => 'Can-Asujan National High School',        // TODO: Replace with your school name
    'portal_url' => 'http://localhost/capstoneProject', // TODO: Replace with your portal URL
    
    // Security Settings
    'enable_email_sending' => true, // Set to false to disable email sending
    'clear_temp_password_after_first_login' => true, // Recommended for security
];