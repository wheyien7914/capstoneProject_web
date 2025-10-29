-- Create working hours management table
-- This is a standalone reference table for supervisors to manage student work schedules
-- It does not affect existing time in/out functionality, just provides a reference schedule

CREATE TABLE IF NOT EXISTS working_hours_schedule (
    id INT PRIMARY KEY AUTO_INCREMENT,
    supervisor_id INT NOT NULL,
    schedule_name VARCHAR(100) NOT NULL DEFAULT 'Default Schedule',
    morning_in TIME NOT NULL DEFAULT '08:00:00',
    morning_out TIME NOT NULL DEFAULT '11:00:00',
    afternoon_in TIME NOT NULL DEFAULT '13:00:00',
    afternoon_out TIME NOT NULL DEFAULT '16:00:00',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (supervisor_id) REFERENCES users(id) ON DELETE CASCADE,
    COMMENT 'Working hours schedule reference for students - does not enforce, just displays'
);

-- Create index for faster lookups
CREATE INDEX idx_supervisor_active ON working_hours_schedule(supervisor_id, is_active);

-- Insert default schedules for existing supervisors
INSERT INTO working_hours_schedule (supervisor_id, schedule_name, morning_in, morning_out, afternoon_in, afternoon_out)
SELECT 
    id,
    'Default Work Schedule',
    '08:00:00',
    '11:00:00',
    '13:00:00',
    '16:00:00'
FROM users 
WHERE user_role = 'supervisor'
ON DUPLICATE KEY UPDATE schedule_name = schedule_name;
