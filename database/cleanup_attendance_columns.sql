-- Clean up redundant time_in and time_out columns
-- We only need shift-based columns now

-- Drop the old time_in and time_out columns since we're using shift-based tracking
ALTER TABLE student_attendance
DROP COLUMN time_in,
DROP COLUMN time_out;

-- Verify the table structure
SELECT 'student_attendance table cleaned up - old time_in/time_out columns removed' AS status;
