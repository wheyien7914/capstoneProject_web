<?php
/**
 * Immersion helper functions centralizing complex aggregation logic.
 * All functions expect a valid mysqli $conn and return associative arrays or scalar numeric values.
 */
require_once __DIR__ . '/db.php';

if (!function_exists('getStudentHours')) {
    function getStudentHours(mysqli $conn, int $studentId): array {
        $sql = "SELECT 
                    SUM(COALESCE(hours_worked, 0)) as total_hours,
                    COUNT(*) as records
                FROM student_attendance WHERE student_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $studentId);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        $hours = (float)($res['total_hours'] ?? 0);
        // Include hour adjustments (add/subtract) if table exists
        $adjHours = 0.0;
        if ($conn->query("SHOW TABLES LIKE 'immersion_hour_adjustments'")?->num_rows) {
            $stmtAdj = $conn->prepare("SELECT COALESCE(SUM(CASE WHEN adjustment_type='add' THEN hours WHEN adjustment_type='subtract' THEN -hours END),0) AS adj FROM immersion_hour_adjustments WHERE student_id=?");
            $stmtAdj->bind_param('i',$studentId);
            $stmtAdj->execute();
            $adjHours = (float)($stmtAdj->get_result()->fetch_assoc()['adj'] ?? 0);
        }
        $totalWithAdj = $hours + $adjHours;
        // Default required hours; could be moved to configuration later
        $required = 80; 
        $progress = $required > 0 ? min(100, round(($totalWithAdj / $required) * 100, 1)) : 0;
        return [
            'hours' => round($hours, 2),
            'adjustments' => round($adjHours,2),
            'total_with_adjustments' => round($totalWithAdj,2),
            'required_hours' => $required,
            'progress_percent' => $progress,
            'records' => (int)$res['records']
        ];
    }
}

if (!function_exists('getPortfolioCompletion')) {
    function getPortfolioCompletion(mysqli $conn, int $studentId): array {
        // Use the same calculation as the main SQL query for consistency
        $sql = "SELECT 
                    CASE 
                        WHEN ip.id IS NULL THEN 0
                        ELSE (
                            -- Count non-empty fields for accurate completion (SAME AS MAIN QUERY)
                            (
                                CASE WHEN ip.name IS NOT NULL AND ip.name != '' THEN 1 ELSE 0 END +
                                CASE WHEN ip.date_of_birth IS NOT NULL THEN 1 ELSE 0 END +
                                CASE WHEN ip.parents_guardian_name IS NOT NULL AND ip.parents_guardian_name != '' THEN 1 ELSE 0 END +
                                CASE WHEN ip.current_address IS NOT NULL AND ip.current_address != '' THEN 1 ELSE 0 END +
                                CASE WHEN ip.email_address IS NOT NULL AND ip.email_address != '' THEN 1 ELSE 0 END +
                                CASE WHEN ip.cellphone_number IS NOT NULL AND ip.cellphone_number != '' THEN 1 ELSE 0 END +
                                CASE WHEN ip.religion IS NOT NULL AND ip.religion != '' THEN 1 ELSE 0 END +
                                CASE WHEN ip.health_issues_allergies IS NOT NULL AND ip.health_issues_allergies != '' THEN 1 ELSE 0 END +
                                CASE WHEN ip.hobbies_pastime IS NOT NULL AND ip.hobbies_pastime != '' THEN 1 ELSE 0 END +
                                CASE WHEN ip.skills_talents IS NOT NULL AND ip.skills_talents != '' THEN 1 ELSE 0 END +
                                CASE WHEN ip.support_group_home_companions IS NOT NULL AND ip.support_group_home_companions != '' THEN 1 ELSE 0 END +
                                CASE WHEN ip.favorites IS NOT NULL AND ip.favorites != '' THEN 1 ELSE 0 END +
                                CASE WHEN ip.one_word_describes_self IS NOT NULL AND ip.one_word_describes_self != '' THEN 1 ELSE 0 END +
                                CASE WHEN ip.feel_about_school IS NOT NULL AND ip.feel_about_school != '' THEN 1 ELSE 0 END +
                                CASE WHEN ip.memorable_subject_class IS NOT NULL AND ip.memorable_subject_class != '' THEN 1 ELSE 0 END +
                                CASE WHEN ip.plans_after_shs IS NOT NULL AND ip.plans_after_shs != '' THEN 1 ELSE 0 END +
                                CASE WHEN ip.career_path IS NOT NULL AND ip.career_path != '' THEN 1 ELSE 0 END +
                                CASE WHEN ip.philosophy_life IS NOT NULL AND ip.philosophy_life != '' THEN 1 ELSE 0 END +
                                CASE WHEN ip.dreams_ambitions IS NOT NULL AND ip.dreams_ambitions != '' THEN 1 ELSE 0 END +
                                CASE WHEN ip.plan_achieve_goals IS NOT NULL AND ip.plan_achieve_goals != '' THEN 1 ELSE 0 END +
                                CASE WHEN ip.expectations_apprehensions_immersion IS NOT NULL AND ip.expectations_apprehensions_immersion != '' THEN 1 ELSE 0 END +
                                CASE WHEN ip.pre_activity_1_immersion IS NOT NULL AND ip.pre_activity_1_immersion != '' THEN 1 ELSE 0 END +
                                CASE WHEN ip.pre_activity_2_dos_donts IS NOT NULL AND ip.pre_activity_2_dos_donts != '[]' THEN 1 ELSE 0 END +
                                CASE WHEN ip.pre_activity_3_conflict_resolution IS NOT NULL AND ip.pre_activity_3_conflict_resolution != '' THEN 1 ELSE 0 END +
                                CASE WHEN ip.proper_activity_1_activities_performed IS NOT NULL AND ip.proper_activity_1_activities_performed != '[]' THEN 1 ELSE 0 END +
                                CASE WHEN ip.proper_activity_1_attachments IS NOT NULL AND ip.proper_activity_1_attachments != '[]' THEN 1 ELSE 0 END +
                                CASE WHEN ip.proper_activity_2_specialization IS NOT NULL AND ip.proper_activity_2_specialization != '' THEN 1 ELSE 0 END +
                                CASE WHEN ip.proper_activity_2_area IS NOT NULL AND ip.proper_activity_2_area != '' THEN 1 ELSE 0 END +
                                CASE WHEN ip.proper_activity_2_tracking_start IS NOT NULL THEN 1 ELSE 0 END +
                                CASE WHEN ip.proper_activity_2_tracking_end IS NOT NULL THEN 1 ELSE 0 END +
                                CASE WHEN ip.proper_activity_2_daily_tasks IS NOT NULL AND ip.proper_activity_2_daily_tasks != '[]' THEN 1 ELSE 0 END +
                                CASE WHEN ip.proper_activity_3_work_artifacts IS NOT NULL AND ip.proper_activity_3_work_artifacts != '[]' THEN 1 ELSE 0 END +
                                CASE WHEN ip.proper_activity_4_personal_traits_1 IS NOT NULL AND ip.proper_activity_4_personal_traits_1 != '[]' THEN 1 ELSE 0 END +
                                CASE WHEN ip.proper_activity_5_personal_traits_2 IS NOT NULL AND ip.proper_activity_5_personal_traits_2 != '[]' THEN 1 ELSE 0 END +
                                CASE WHEN ip.post_activity_1_collage IS NOT NULL AND ip.post_activity_1_collage != '[]' THEN 1 ELSE 0 END +
                                CASE WHEN ip.post_activity_2_accomplishment_report IS NOT NULL AND ip.post_activity_2_accomplishment_report != '' THEN 1 ELSE 0 END +
                                CASE WHEN ip.post_activity_3_highlights IS NOT NULL AND ip.post_activity_3_highlights != '' THEN 1 ELSE 0 END +
                                CASE WHEN ip.post_activity_4_reflection IS NOT NULL AND ip.post_activity_4_reflection != '' THEN 1 ELSE 0 END +
                                CASE WHEN ip.completion_certificate_path IS NOT NULL AND ip.completion_certificate_path != '' THEN 1 ELSE 0 END +
                                CASE WHEN ip.photo_collage IS NOT NULL AND ip.photo_collage != '[]' THEN 1 ELSE 0 END
                            ) * 100.0 / 40
                        )
                    END as completion_percent,
                    COALESCE(ip.status, 'none') as status
                FROM immersion_portfolio ip 
                WHERE ip.student_id = ? 
                LIMIT 1";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $studentId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        
        if (!$row) {
            return [
                'has_portfolio' => false,
                'status' => 'none',
                'completion_percent' => 0.0
            ];
        }
        
        return [
            'has_portfolio' => true,
            'status' => $row['status'],
            'completion_percent' => (float)$row['completion_percent']
        ];
    }
}

if (!function_exists('getEvaluationAverage')) {
    function getEvaluationAverage(mysqli $conn, int $studentId): float {
        // Use current rating columns from work_immersion_evaluations
        $sql = "SELECT AVG((
            productivity_rating + cooperation_rating + follow_instructions_rating + get_along_people_rating + initiative_rating + attendance_rating + quality_work_rating + appearance_rating + dependability_rating + competencies_rating
        )/10) as avg_score FROM work_immersion_evaluations WHERE student_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $studentId);
        $stmt->execute();
        $avg = $stmt->get_result()->fetch_assoc()['avg_score'] ?? null;
        return $avg !== null ? round((float)$avg, 2) : 0.0;
    }
}

if (!function_exists('getAssignmentsProgress')) {
    function getAssignmentsProgress(mysqli $conn, int $studentId): array {
        // If immersion_assignments table exists, compute progress; otherwise return defaults.
        $exists = $conn->query("SHOW TABLES LIKE 'immersion_assignments'");
        if ($exists && $exists->num_rows > 0) {
            $sql = "SELECT 
                        COUNT(*) as total,
                        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
                    FROM immersion_assignments WHERE student_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('i', $studentId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $total = (int)($row['total'] ?? 0);
            $completed = (int)($row['completed'] ?? 0);
            $percent = $total > 0 ? round(($completed / $total) * 100, 1) : 0;
            return [
                'total' => $total,
                'completed' => $completed,
                'percent' => $percent
            ];
        }
        return ['total' => 0, 'completed' => 0, 'percent' => 0];
    }
}

?>