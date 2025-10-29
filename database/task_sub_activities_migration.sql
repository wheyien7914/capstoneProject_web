-- Migration: Add support for task sub-activities (e.g., 1.1, 1.2, 1.3, 1.4)
-- This allows each task to have multiple trackable sub-activities that students complete individually

-- Step 1: Add new column to track task number/order
ALTER TABLE strand_tasks 
ADD COLUMN task_number VARCHAR(10) NULL AFTER id,
ADD COLUMN task_title VARCHAR(255) NULL AFTER task_number;

-- Step 2: Create new table for sub-activities
CREATE TABLE IF NOT EXISTS task_sub_activities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    strand_task_id INT NOT NULL,
    sub_number VARCHAR(10) NOT NULL COMMENT 'e.g., 1.1, 1.2, 1.3',
    sub_activity TEXT NOT NULL COMMENT 'Description of the sub-activity',
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_sub_activity_task FOREIGN KEY (strand_task_id) REFERENCES strand_tasks(id) ON DELETE CASCADE,
    INDEX idx_task_sub (strand_task_id, display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Step 3: Modify student_task_tracking to track sub-activities
ALTER TABLE student_task_tracking
ADD COLUMN sub_activity_id INT NULL AFTER strand_task_id,
ADD COLUMN scheduled_date DATE NULL COMMENT 'Date supervisor schedules this activity',
ADD CONSTRAINT fk_stt_sub_activity FOREIGN KEY (sub_activity_id) REFERENCES task_sub_activities(id) ON DELETE CASCADE;

-- Step 4: Remove the UNIQUE constraint to allow multiple tracking records per task (one per sub-activity)
ALTER TABLE student_task_tracking DROP INDEX unique_student_task;

-- Step 5: Add new UNIQUE constraint for student + sub_activity combination
ALTER TABLE student_task_tracking
ADD UNIQUE KEY unique_student_sub_activity (student_id, sub_activity_id);

-- Step 6: Update status enum to match UI
ALTER TABLE student_task_tracking 
MODIFY COLUMN status ENUM('Not Started', 'In Progress', 'Completed') DEFAULT 'Not Started';

-- Example data structure after migration:
-- 
-- strand_tasks:
-- id | task_number | task_title | competency | task_activity (can be null or summary)
-- 1  | 1           | Garment Construction | LO 1. Construct Simple Garments | (overall description)
--
-- task_sub_activities:
-- id | strand_task_id | sub_number | sub_activity | display_order
-- 1  | 1              | 1.1        | Plan garment design | 1
-- 2  | 1              | 1.2        | Take client's body measurement | 2
-- 3  | 1              | 1.3        | Draft basic/block pattern | 3
-- 4  | 1              | 1.4        | Cut pattern | 4
--
-- student_task_tracking:
-- id | student_id | strand_task_id | sub_activity_id | scheduled_date | time_allotment | actual_schedule | status | remarks
-- 1  | 5          | 1              | 1               | 2024-01-15     | 2 hours       | 2024-01-15      | Completed | Done well
-- 2  | 5          | 1              | 2               | 2024-01-16     | 1 hour        | 2024-01-16      | Completed | Good measurements
-- 3  | 5          | 1              | 3               | 2024-01-17     | 3 hours       | NULL            | In Progress | Working on it
-- 4  | 5          | 1              | 4               | 2024-01-18     | 2 hours       | NULL            | Not Started | Scheduled for tomorrow
