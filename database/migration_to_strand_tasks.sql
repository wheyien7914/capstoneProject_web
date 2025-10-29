-- Migration script to transition from old work_immersion_tasks to new strand-based system
-- Run this AFTER creating the new tables (strand_tasks and student_task_tracking)

-- Step 1: Create backup of existing data
CREATE TABLE work_immersion_tasks_backup AS SELECT * FROM work_immersion_tasks;

-- Step 2: Extract unique tasks per strand from existing data and insert into strand_tasks
-- This assumes adviser_id = 7 (update as needed)
INSERT INTO strand_tasks (strand_id, competency, task_activity, created_by)
SELECT DISTINCT 
    strand_id,
    competency,
    task_activity,
    7 -- Update this to your actual adviser ID
FROM work_immersion_tasks_backup
WHERE competency IS NOT NULL AND task_activity IS NOT NULL;

-- Step 3: Migrate student progress to student_task_tracking
INSERT INTO student_task_tracking (student_id, strand_task_id, time_allotment, actual_schedule, remarks, status)
SELECT 
    wit.student_id,
    st.id as strand_task_id,
    COALESCE(wit.time_allotment, ''),
    COALESCE(wit.actual_schedule, ''),
    COALESCE(wit.remarks, ''),
    CASE 
        WHEN wit.status = 'pending' THEN 'not_started'
        WHEN wit.status = 'in_progress' THEN 'in_progress'  
        WHEN wit.status = 'completed' THEN 'completed'
        ELSE 'not_started'
    END
FROM work_immersion_tasks_backup wit
JOIN strand_tasks st ON wit.strand_id = st.strand_id 
    AND wit.competency = st.competency 
    AND wit.task_activity = st.task_activity;

-- Step 4: Clean up work_immersion_tasks table and restructure for student info
-- Remove task-specific columns and keep only student immersion information
ALTER TABLE work_immersion_tasks 
DROP COLUMN competency,
DROP COLUMN task_activity,
DROP COLUMN time_allotment,
DROP COLUMN actual_schedule,
DROP COLUMN remarks,
DROP COLUMN status;

-- Step 5: Add new columns for student info
ALTER TABLE work_immersion_tasks 
ADD COLUMN grade_section VARCHAR(100),
ADD CONSTRAINT UNIQUE(student_id); -- Ensure one record per student

-- Step 6: Populate student info from backup
-- Keep first record per student for their immersion information
INSERT INTO work_immersion_tasks (
    student_id, strand_id, school, immersion_site, track, 
    duration_of_work_immersion, school_partnerships_focal_person, 
    focal_person_contact, work_immersion_teacher, teacher_contact,
    grade_section
)
SELECT DISTINCT
    student_id,
    strand_id,
    school,
    immersion_site,
    track,
    duration_of_work_immersion,
    school_partnerships_focal_person,
    focal_person_contact,
    work_immersion_teacher,
    teacher_contact,
    CONCAT('Grade 12 - ', (SELECT strand_name FROM strands WHERE id = strand_id)) as grade_section
FROM work_immersion_tasks_backup
GROUP BY student_id;

-- Step 7: Verify migration
SELECT 'Strand Tasks' as table_name, COUNT(*) as count FROM strand_tasks
UNION ALL
SELECT 'Student Task Tracking' as table_name, COUNT(*) as count FROM student_task_tracking
UNION ALL  
SELECT 'Student Info Records' as table_name, COUNT(*) as count FROM work_immersion_tasks;

-- Step 8: Optional - Drop backup table after verification
-- DROP TABLE work_immersion_tasks_backup;