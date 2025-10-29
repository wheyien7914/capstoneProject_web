-- Create table for strand-specific work immersion tasks/activities
-- This allows advisers to manage tasks specific to their strand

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

-- Insert default tasks for dressmaking strand (example)
-- Note: You'll need to update the strand_id to match your actual strand IDs
INSERT INTO strand_tasks (strand_id, competency, task_activity, created_by) VALUES
-- Assuming strand_id 1 is for dressmaking - update this accordingly
(1, 'Draft and cut pattern', '1.1. Plan garment design\n1.2. Take client\'s body measurement\n1.3. Draft basic/ block pattern\n1.4. Cut pattern', 1),
(1, 'Prepare and cut materials', '2.1 Prepare materials\n2.2 Lay-out and mark pattern on material\n2.3 Cut material', 1),
(1, 'Assemble garment parts', '3.1 Prepare cut parts\n3.2 Sew and assemble garments', 1),
(1, 'Apply finishing touches', '4.1 Apply finishing touches\n4.2 Press finished garment\n4.3 Pack finished garment', 1);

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