<?php
// Email Configuration for Bulk Credential Sending
// Copy this file to email_config.php and update with your Gmail credentials

return [
    // Gmail SMTP Configuration
    'smtp_host' => 'smtp.gmail.com',
    'smtp_port' => 587,
    'smtp_username' => 'your-email@gmail.com', // Replace with your Gmail address
   'smtp_password' => 'your-app-password',     // Replace with your Gmail App Password
    // Email Template Settings
    'subject' => 'Your School Portal Account Credentials',
    'school_name' => 'Your School Name',
    'portal_url' => 'https://your-school-portal.com', // Replace with your portal URL
    
    // Security Settings
    'enable_email_sending' => true, // Set to false to disable email sending
    'clear_temp_password_after_first_login' => true, // Recommended for security
];

/*
SETUP INSTRUCTIONS:

1. Enable Gmail App Passwords:
   - Go to your Google Account settings
   - Security → 2-Step Verification (enable if not already)
   - App passwords → Generate new app password
   - Use this app password, not your regular Gmail password

2. Copy this file:
   - Copy email_config_template.php to email_config.php
   - Update the email credentials above
   - Make sure email_config.php is in the same directory as manage_users.php

3. Test the functionality:
   - Create a test user
   - Try sending credentials to verify everything works

SECURITY NOTES:
- Never commit email_config.php to version control
- Use environment variables in production
- Temp passwords are cleared after first login for security
- Only admins can trigger bulk email sending
*/