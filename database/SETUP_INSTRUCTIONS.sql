-- Instructions for setting up the strand-specific task management system

-- Step 1: Run this migration to create the necessary tables
-- Copy and paste the following SQL commands into your phpMyAdmin or MySQL command line

-- Create table for strand-specific work immersion tasks/activities
CREATE TABLE IF NOT EXISTS strand_tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    strand_id INT NOT NULL,
    competency VARCHAR(255) NOT NULL,
    task_activity TEXT NOT NULL,
    time_allotment VARCHAR(100) DEFAULT '',
    actual_schedule VARCHAR(100) DEFAULT '',
    remarks TEXT DEFAULT '',
    created_by INT NOT NULL, -- adviser who created the task
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active TINYINT(1) DEFAULT 1,
    FOREIGN KEY (strand_id) REFERENCES strands(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_strand_id (strand_id),
    INDEX idx_created_by (created_by)
);

-- Create table to track student task assignments and progress
CREATE TABLE IF NOT EXISTS student_task_tracking (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    strand_task_id INT NOT NULL,
    time_allotment VARCHAR(100) DEFAULT '',
    actual_schedule VARCHAR(100) DEFAULT '',
    remarks TEXT DEFAULT '',
    status ENUM('not_started', 'in_progress', 'completed') DEFAULT 'not_started',
    completion_date DATE NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (strand_task_id) REFERENCES strand_tasks(id) ON DELETE CASCADE,
    UNIQUE KEY unique_student_task (student_id, strand_task_id),
    INDEX idx_student_id (student_id),
    INDEX idx_strand_task_id (strand_task_id)
);

-- Step 2: Insert sample tasks for each strand
-- You'll need to check your strands table to get the correct strand_id values
-- First, let's see what strands you have:
-- SELECT id, strand_name FROM strands;

-- Example: Insert tasks for Dressmaking strand (replace strand_id with your actual ID)
-- Assuming dressmaking strand_id is 1 (update this based on your strands table)
INSERT INTO strand_tasks (strand_id, competency, task_activity, created_by) VALUES
(1, 'Draft and cut pattern', '1.1. Plan garment design\n1.2. Take client\'s body measurement\n1.3. Draft basic/ block pattern\n1.4. Cut pattern', 1),
(1, 'Prepare and cut materials', '2.1 Prepare materials\n2.2 Lay-out and mark pattern on material\n2.3 Cut material', 1),
(1, 'Assemble garment parts', '3.1 Prepare cut parts\n3.2 Sew and assemble garments', 1),
(1, 'Apply finishing touches', '4.1 Apply finishing touches\n4.2 Press finished garment\n4.3 Pack finished garment', 1);

-- Step 3: Create tasks for other strands as needed
-- For example, if you have a Cooking strand with id=2:
-- INSERT INTO strand_tasks (strand_id, competency, task_activity, created_by) VALUES
-- (2, 'Food preparation', '1.1. Plan menu\n1.2. Prepare ingredients\n1.3. Check food safety', 1),
-- (2, 'Cooking techniques', '2.1. Apply cooking methods\n2.2. Monitor cooking process\n2.3. Plate presentation', 1);

-- Step 4: Verify the setup
-- Check if tables were created successfully:
-- SHOW TABLES LIKE '%task%';

-- Check strand tasks:
-- SELECT st.*, s.strand_name FROM strand_tasks st JOIN strands s ON st.strand_id = s.id;

-- Step 5: Test the system
-- 1. Login as an adviser
-- 2. Go to Task Management page (/pages/adviser/task_management.php)
-- 3. Add/edit tasks for your strand
-- 4. Login as a student to test the mobile app task tracking feature

-- Notes:
-- - Make sure to update strand_id values based on your actual strands table
-- - Update created_by to match an actual adviser user ID
-- - The system automatically filters tasks by the adviser's assigned strand
-- - Students will only see tasks for their assigned strand