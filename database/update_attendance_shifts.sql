-- Migration: Update student_attendance table to support morning/afternoon shifts
-- This adds separate tracking for morning and afternoon attendance

-- Add new columns for shift-based attendance
ALTER TABLE student_attendance
ADD COLUMN morning_time_in TIME NULL AFTER time_out,
ADD COLUMN morning_time_out TIME NULL AFTER morning_time_in,
ADD COLUMN morning_status ENUM('On Time', 'Late', 'Absent') NULL AFTER morning_time_out,
ADD COLUMN afternoon_time_in TIME NULL AFTER morning_status,
ADD COLUMN afternoon_time_out TIME NULL AFTER afternoon_time_in,
ADD COLUMN afternoon_status ENUM('On Time', 'Late', 'Absent') NULL AFTER afternoon_time_in,
ADD COLUMN is_verified TINYINT(1) DEFAULT 0 AFTER attendance_status,
ADD COLUMN supervisor_verification ENUM('Pending', 'Present', 'Absent') DEFAULT 'Pending' AFTER is_verified;

-- Update existing attendance_status enum to remove 'Pending' since verification is separate now
ALTER TABLE student_attendance 
MODIFY COLUMN attendance_status ENUM('Present', 'Absent', 'Late') NULL DEFAULT NULL;

-- Add comment for clarity
ALTER TABLE student_attendance 
COMMENT = 'Student attendance with morning/afternoon shift tracking based on supervisor working hours';

-- Create index for better query performance
CREATE INDEX idx_verification_status ON student_attendance(supervisor_verification, is_verified);
CREATE INDEX idx_shift_times ON student_attendance(morning_time_in, afternoon_time_in, record_date);

-- Notes for migration:
-- 1. Old time_in/time_out fields are kept for backward compatibility but will be deprecated
-- 2. morning_time_in/out and afternoon_time_in/out are the new primary fields
-- 3. morning_status and afternoon_status track lateness per shift
-- 4. supervisor_verification replaces old attendance_status for verification
-- 5. attendance_status now derived from shift statuses after verification
-- 6. Students can clock in/out freely, but records only count if supervisor marks Present
