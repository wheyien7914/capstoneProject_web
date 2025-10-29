-- Fix column order in student_attendance table
-- The afternoon columns are in wrong order: afternoon_time_in, afternoon_status, afternoon_time_out
-- Should be: afternoon_time_in, afternoon_time_out, afternoon_status

-- Step 1: Create temporary columns with correct order
ALTER TABLE student_attendance
ADD COLUMN afternoon_time_out_temp TIME NULL AFTER afternoon_time_in,
ADD COLUMN afternoon_status_temp VARCHAR(20) NULL AFTER afternoon_time_out_temp;

-- Step 2: Copy data to correct positions
UPDATE student_attendance
SET 
    afternoon_time_out_temp = afternoon_time_out,
    afternoon_status_temp = afternoon_status;

-- Step 3: Drop old columns in wrong order
ALTER TABLE student_attendance
DROP COLUMN afternoon_status,
DROP COLUMN afternoon_time_out;

-- Step 4: Rename temporary columns to correct names
ALTER TABLE student_attendance
CHANGE COLUMN afternoon_time_out_temp afternoon_time_out TIME NULL,
CHANGE COLUMN afternoon_status_temp afternoon_status VARCHAR(20) NULL;

-- Verify the result
SELECT id, student_id, record_date,
       morning_time_in, morning_time_out, morning_status,
       afternoon_time_in, afternoon_time_out, afternoon_status,
       attendance_status, supervisor_verification
FROM student_attendance
WHERE record_date = CURDATE()
ORDER BY id DESC;
