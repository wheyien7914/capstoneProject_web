<?php
session_start();
require_once __DIR__ . '/../../includes/auth_functions.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\Style\Font;
use PhpOffice\PhpWord\SimpleType\Jc;

requireStudent();

$student_id = $_SESSION['user_id'];

// Get database connection
$conn = getDBConnection();

// Fetch portfolio data
$stmt = $conn->prepare("SELECT * FROM immersion_portfolio WHERE student_id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
$portfolio = $result->fetch_assoc();

if (!$portfolio) {
    die("No portfolio data found. Please complete your portfolio first.");
}

// Create new PHPWord object
$phpWord = new PhpWord();

// Set document properties
$properties = $phpWord->getDocInfo();
$properties->setCreator($portfolio['name'] ?? 'Student');
$properties->setTitle('Work Immersion Portfolio');
$properties->setSubject('Work Immersion Portfolio');
$properties->setDescription('Complete Work Immersion Portfolio Document');

// Define styles
$phpWord->addFontStyle('headerStyle', array('name' => 'Arial', 'size' => 16, 'bold' => true));
$phpWord->addFontStyle('sectionTitle', array('name' => 'Arial', 'size' => 14, 'bold' => true));
$phpWord->addFontStyle('activityTitle', array('name' => 'Arial', 'size' => 12, 'bold' => true, 'color' => '2c5aa0'));
$phpWord->addFontStyle('labelStyle', array('name' => 'Arial', 'size' => 11, 'bold' => true));
$phpWord->addFontStyle('normalText', array('name' => 'Arial', 'size' => 11));
$phpWord->addFontStyle('italicText', array('name' => 'Arial', 'size' => 10, 'italic' => true, 'color' => '666666'));

$phpWord->addParagraphStyle('centered', array('alignment' => Jc::CENTER));
$phpWord->addParagraphStyle('justified', array('alignment' => Jc::BOTH));

// Table style
$tableStyle = array(
    'borderSize' => 6,
    'borderColor' => '000000',
    'cellMargin' => 80
);
$phpWord->addTableStyle('portfolioTable', $tableStyle);

// Create section
$section = $phpWord->addSection(array(
    'marginLeft' => 1440,
    'marginRight' => 1440,
    'marginTop' => 1440,
    'marginBottom' => 1440
));

// HEADER
$section->addText('WORK IMMERSION PORTFOLIO', 'headerStyle', 'centered');
$section->addText($portfolio['name'] ?? 'Student Name', 'sectionTitle', 'centered');
$section->addTextBreak(1);

// ========================================
// STUDENT INFORMATION SHEET - REDESIGNED HEADER
// ========================================
$section->addText('STUDENT INFORMATION SHEET', 'sectionTitle', 'centered');
$section->addTextBreak(1);

// NEW CLEAN LAYOUT: Name on left, Photo on right without nested tables
$namePhotoTable = $section->addTable(array('width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0));
$namePhotoTable->addRow();

// Left side - Student Information
$leftCell = $namePhotoTable->addCell(7000);
$leftCell->addText('Name: ', 'labelStyle', array('spaceAfter' => 0));
$leftCell->addText($portfolio['name'] ?? '', array('name' => 'Arial', 'size' => 12, 'bold' => true));
$leftCell->addTextBreak();

$leftCell->addText('Date of Birth: ', 'labelStyle', array('spaceAfter' => 0));
$leftCell->addText($portfolio['date_of_birth'] ?? '', 'normalText');
$leftCell->addTextBreak();

$leftCell->addText("Parent's/Guardian's Name: ", 'labelStyle', array('spaceAfter' => 0));
$leftCell->addText($portfolio['parents_guardian_name'] ?? '', 'normalText');
$leftCell->addTextBreak();

$leftCell->addText('Current Address: ', 'labelStyle', array('spaceAfter' => 0));
$leftCell->addText($portfolio['current_address'] ?? '', 'normalText');
$leftCell->addTextBreak();

$leftCell->addText('E-mail Address: ', 'labelStyle', array('spaceAfter' => 0));
$leftCell->addText($portfolio['email_address'] ?? '', 'normalText');

// Right side - 2x2 Photo
$rightCell = $namePhotoTable->addCell(3000);
$rightCell->addText('2x2 Photo', 'normalText', 'centered');
if (!empty($portfolio['profile_picture'])) {
    $imagePath = __DIR__ . '/../../uploads/portfolio/' . $portfolio['profile_picture'];
    if (file_exists($imagePath)) {
        $rightCell->addImage($imagePath, array(
            'width' => 120,
            'height' => 150,
            'alignment' => Jc::CENTER
        ));
    } else {
        $rightCell->addText('(Image not found)', 'italicText', 'centered');
    }
} else {
    $rightCell->addText('(No photo uploaded)', 'italicText', 'centered');
}

$section->addTextBreak();

// KEEP ALL THE REMAINING FIELDS EXACTLY AS THEY WERE
// Remaining fields
$fields = [
    'Active cellphone number' => $portfolio['cellphone_number'] ?? '',
    'Religion' => $portfolio['religion'] ?? '',
    'Health issues/allergies' => $portfolio['health_issues_allergies'] ?? '',
    'Hobbies/ Past Time activities' => $portfolio['hobbies_pastime'] ?? '',
    'Skills/ Talents' => $portfolio['skills_talents'] ?? '',
    'Support group/ home companions' => $portfolio['support_group_home_companions'] ?? '',
    'Favorites' => $portfolio['favorites'] ?? '',
    'One word or object that describes yourself' => $portfolio['one_word_describes_self'] ?? ''
];

foreach ($fields as $label => $value) {
    $section->addText($label . ': ', 'labelStyle', array('spaceAfter' => 0));
    $section->addText($value ?: '___________________________________________', 'normalText');
    $section->addTextBreak(0.5);
}

$section->addTextBreak();

// Reflection Questions
$reflectionQuestions = [
    'How do you feel about the school?' => $portfolio['feel_about_school'] ?? '',
    'What are your memorable subject/class? Why?' => $portfolio['memorable_subject_class'] ?? '',
    'What are your plans after Senior High School?' => $portfolio['plans_after_shs'] ?? '',
    'What is your career path?' => $portfolio['career_path'] ?? '',
    'What is your philosophy in life?' => $portfolio['philosophy_life'] ?? '',
    'What are your dreams and ambitions?' => $portfolio['dreams_ambitions'] ?? '',
    'How do you plan to achieve your ambitions and goals in life?' => $portfolio['plan_achieve_goals'] ?? '',
    'What are your expectations and apprehensions for immersion?' => $portfolio['expectations_apprehensions_immersion'] ?? ''
];

foreach ($reflectionQuestions as $question => $answer) {
    $section->addText($question, 'labelStyle');
    $section->addText($answer ?: '_________________________________________', 'normalText', 'justified');
    $section->addTextBreak();
}

$section->addPageBreak();

// ========================================
// PRE-IMMERSION
// ========================================
$section->addText('PRE – IMMERSION', 'sectionTitle', 'centered');
$section->addTextBreak(1);

// Activity 1
$section->addText('Activity 1. The Immersion', 'activityTitle');
$section->addText('Immersion is on your way. Are you prepared to be immersed? Do you have potential, character, talents, and skills to take up the vigor of being an immersee? What should you possess to become a good immersee? How will you prepare for immersion?', 'italicText', 'justified');
$section->addTextBreak();
$section->addText($portfolio['pre_activity_1_immersion'] ?? '_________________________________________', 'normalText', 'justified');
$section->addTextBreak();

// Activity 2 - Do's and Don'ts
$section->addText('Activity 2. Do\'s and Don\'ts', 'activityTitle');
$section->addText('List the Do\'s and Don\'ts employed in the place of your immersion.', 'italicText', 'justified');
$section->addTextBreak();

if (!empty($portfolio['pre_activity_2_dos_donts'])) {
    $dosdonts = json_decode($portfolio['pre_activity_2_dos_donts'], true);
    if (is_array($dosdonts) && count($dosdonts) > 0) {
        $dosDontsTable = $section->addTable('portfolioTable');
        $dosDontsTable->addRow();
        $dosDontsTable->addCell(4500)->addText('Do\'s', 'labelStyle', 'centered');
        $dosDontsTable->addCell(4500)->addText('Don\'ts', 'labelStyle', 'centered');
        
        foreach ($dosdonts as $index => $item) {
            $dosDontsTable->addRow();
            $dosDontsTable->addCell(4500)->addText(($index + 1) . ') ' . ($item['dos'] ?? ''), 'normalText');
            $dosDontsTable->addCell(4500)->addText(($index + 1) . ') ' . ($item['donts'] ?? ''), 'normalText');
        }
    }
}
$section->addTextBreak();

// Activity 3
$section->addText('Activity 3. Conflict Resolution', 'activityTitle');
$section->addText('Did you ever experience disagreement and conflict with classmate? How did you handle the situation? How would you rate your skills in handling differences of opinion? Please give an example that illustrates that skill.', 'italicText', 'justified');
$section->addTextBreak();
$section->addText($portfolio['pre_activity_3_conflict_resolution'] ?? '_________________________________________', 'normalText', 'justified');
$section->addTextBreak();

$section->addPageBreak();

// ========================================
// IMMERSION PROPER
// ========================================
$section->addText('IMMERSION PROPER', 'sectionTitle', 'centered');
$section->addTextBreak(1);

// Activity 1 - Activities Performed
$section->addText('Activity 1. Report on Activities Performed', 'activityTitle');
$section->addText('State the immersion activities that you have done and how you accomplished it.', 'italicText', 'justified');
$section->addTextBreak();

if (!empty($portfolio['proper_activity_1_activities_performed'])) {
    $activities = json_decode($portfolio['proper_activity_1_activities_performed'], true);
    if (is_array($activities) && count($activities) > 0) {
        $activitiesTable = $section->addTable('portfolioTable');
        $activitiesTable->addRow();
        $activitiesTable->addCell(2000)->addText('Date', 'labelStyle', 'centered');
        $activitiesTable->addCell(4500)->addText('Activities Done', 'labelStyle', 'centered');
        $activitiesTable->addCell(2500)->addText('Remarks', 'labelStyle', 'centered');
        
        foreach ($activities as $activity) {
            $activitiesTable->addRow();
            $activitiesTable->addCell(2000)->addText($activity['date'] ?? '', 'normalText');
            $activitiesTable->addCell(4500)->addText($activity['activitiesDone'] ?? '', 'normalText');
            $activitiesTable->addCell(2500)->addText($activity['remarks'] ?? '', 'normalText');
        }
    }
}
$section->addTextBreak();

// Add attached images for Activity 1
if (!empty($portfolio['proper_activity_1_attachments'])) {
    $attachments = json_decode($portfolio['proper_activity_1_attachments'], true);
    if (is_array($attachments) && count($attachments) > 0) {
        $section->addText('Attached Documents/Pictures:', 'labelStyle');
        $section->addTextBreak();
        
        foreach ($attachments as $index => $attachment) {
            $attachmentPath = __DIR__ . '/../../uploads/portfolio/attachments/' . basename($attachment);
            if (file_exists($attachmentPath)) {
                $extension = strtolower(pathinfo($attachmentPath, PATHINFO_EXTENSION));
                
                // Only add images (jpg, jpeg, png)
                if (in_array($extension, ['jpg', 'jpeg', 'png'])) {
                    $section->addImage($attachmentPath, array(
                        'width' => 400,
                        'height' => 300,
                        'alignment' => Jc::CENTER
                    ));
                    $section->addText('Attachment ' . ($index + 1), 'italicText', 'centered');
                    $section->addTextBreak();
                } else {
                    // For non-image files, just show the filename
                    $section->addText('📄 ' . basename($attachment), 'normalText');
                }
            }
        }
    }
}
$section->addTextBreak();

// Activity 2 - Daily Task Record
$section->addText('Activity 2. Daily Task Record/ Daily Journal', 'activityTitle');
$section->addText('A daily task record is an immersion log that summarizes how an immersee spent his/her time on the immersion process.', 'italicText', 'justified');
$section->addTextBreak();

$section->addText('Specialization: ' . ($portfolio['proper_activity_2_specialization'] ?? '______________________________________________________________________________________'), 'normalText');
$section->addText('Area (Home-based/School-based): ' . ($portfolio['proper_activity_2_area'] ?? '_______________________________________________________________'), 'normalText');
$section->addText('Date of Tracking Started: ' . ($portfolio['proper_activity_2_tracking_start'] ?? '_____________________') . '     Date of Tracking Ended: ' . ($portfolio['proper_activity_2_tracking_end'] ?? '________________________'), 'normalText');
$section->addTextBreak();

if (!empty($portfolio['proper_activity_2_daily_tasks'])) {
    $tasks = json_decode($portfolio['proper_activity_2_daily_tasks'], true);
    if (is_array($tasks) && count($tasks) > 0) {
        $tasksTable = $section->addTable('portfolioTable');
        $tasksTable->addRow();
        $tasksTable->addCell(3500)->addText('Daily Task', 'labelStyle', 'centered');
        $tasksTable->addCell(1500)->addText('Start', 'labelStyle', 'centered');
        $tasksTable->addCell(1500)->addText('End', 'labelStyle', 'centered');
        $tasksTable->addCell(2500)->addText('Comments', 'labelStyle', 'centered');
        
        foreach ($tasks as $task) {
            $tasksTable->addRow();
            $tasksTable->addCell(3500)->addText($task['dailyTask'] ?? $task['task'] ?? '', 'normalText');
            $tasksTable->addCell(1500)->addText($task['start'] ?? '', 'normalText');
            $tasksTable->addCell(1500)->addText($task['end'] ?? '', 'normalText');
            $tasksTable->addCell(2500)->addText($task['comments'] ?? '', 'normalText');
        }
    }
}
$section->addTextBreak();

// Activities 3, 4, 5 - Artefacts with images
$section->addText('Activity 3. Work Performance Artefacts', 'activityTitle');
$section->addText('Attach photos, illustrations, and other evidences (e.g. certificates of awards received) of performed hands-on skills that include knowledge of work and quality of immersion done.', 'italicText', 'justified');
$section->addTextBreak();

if (!empty($portfolio['proper_activity_3_work_artifacts'])) {
    $artifacts = json_decode($portfolio['proper_activity_3_work_artifacts'], true);
    if (is_array($artifacts) && count($artifacts) > 0) {
        foreach ($artifacts as $index => $artifact) {
            $artifactPath = __DIR__ . '/../../uploads/portfolio/artifacts/' . basename($artifact);
            if (file_exists($artifactPath)) {
                $extension = strtolower(pathinfo($artifactPath, PATHINFO_EXTENSION));
                if (in_array($extension, ['jpg', 'jpeg', 'png'])) {
                    $section->addImage($artifactPath, array(
                        'width' => 350,
                        'height' => 250,
                        'alignment' => Jc::CENTER
                    ));
                    $section->addText('Artifact ' . ($index + 1), 'italicText', 'centered');
                    $section->addTextBreak();
                }
            }
        }
    } else {
        $section->addText('(No artifacts uploaded)', 'italicText', 'centered');
    }
} else {
    $section->addText('(No artifacts uploaded)', 'italicText', 'centered');
}
$section->addTextBreak();

$section->addText('Activity 4. Personal Traits 1', 'activityTitle');
$section->addText('Attach photo, illustrations, and other evidences (e.g. certificates of awards received) of good personality traits demonstrated during the immersion period which is based on pleasing appearance, courtesy, conduct, industriousness, and reliability.', 'italicText', 'justified');
$section->addTextBreak();

if (!empty($portfolio['proper_activity_4_personal_traits_1'])) {
    $traits1 = json_decode($portfolio['proper_activity_4_personal_traits_1'], true);
    if (is_array($traits1) && count($traits1) > 0) {
        foreach ($traits1 as $index => $trait) {
            $traitPath = __DIR__ . '/../../uploads/portfolio/traits/' . basename($trait);
            if (file_exists($traitPath)) {
                $extension = strtolower(pathinfo($traitPath, PATHINFO_EXTENSION));
                if (in_array($extension, ['jpg', 'jpeg', 'png'])) {
                    $section->addImage($traitPath, array(
                        'width' => 350,
                        'height' => 250,
                        'alignment' => Jc::CENTER
                    ));
                    $section->addText('Personal Trait Evidence ' . ($index + 1), 'italicText', 'centered');
                    $section->addTextBreak();
                }
            }
        }
    } else {
        $section->addText('(No evidence uploaded)', 'italicText', 'centered');
    }
} else {
    $section->addText('(No evidence uploaded)', 'italicText', 'centered');
}
$section->addTextBreak();

$section->addText('Activity 5. Personal Traits 2', 'activityTitle');
$section->addText('Attach photo, illustrations, and other evidences (e.g. certificates of awards received) of good personality traits demonstrated during the immersion period which is based on sociability, drive and leadership, mental maturity, and stress tolerance.', 'italicText', 'justified');
$section->addTextBreak();

if (!empty($portfolio['proper_activity_5_personal_traits_2'])) {
    $traits2 = json_decode($portfolio['proper_activity_5_personal_traits_2'], true);
    if (is_array($traits2) && count($traits2) > 0) {
        foreach ($traits2 as $index => $trait) {
            $traitPath = __DIR__ . '/../../uploads/portfolio/traits/' . basename($trait);
            if (file_exists($traitPath)) {
                $extension = strtolower(pathinfo($traitPath, PATHINFO_EXTENSION));
                if (in_array($extension, ['jpg', 'jpeg', 'png'])) {
                    $section->addImage($traitPath, array(
                        'width' => 350,
                        'height' => 250,
                        'alignment' => Jc::CENTER
                    ));
                    $section->addText('Personal Trait Evidence ' . ($index + 1), 'italicText', 'centered');
                    $section->addTextBreak();
                }
            }
        }
    } else {
        $section->addText('(No evidence uploaded)', 'italicText', 'centered');
    }
} else {
    $section->addText('(No evidence uploaded)', 'italicText', 'centered');
}
$section->addTextBreak();

$section->addPageBreak();

// ========================================
// POST IMMERSION
// ========================================
$section->addText('POST IMMERSION', 'sectionTitle', 'centered');
$section->addTextBreak(1);

$section->addText('Dear students you are now on the final stretch of your immersion course. At this juncture you need to revisit the things that have been done in the past few days. What are the events that are memorable to you, what are the key learning\'s that you have achieved and lastly you need to evaluate if the experienced gave you more confidence to face what lies ahead.', 'italicText', 'justified');
$section->addTextBreak();

$section->addText('Activity 1. Immersion Collage', 'activityTitle');
$section->addText('Make a collage of your immersion experience.', 'italicText', 'justified');
$section->addTextBreak();

if (!empty($portfolio['post_activity_1_collage'])) {
    $collage = json_decode($portfolio['post_activity_1_collage'], true);
    if (is_array($collage) && count($collage) > 0) {
        foreach ($collage as $index => $photo) {
            $photoPath = __DIR__ . '/../../uploads/portfolio/collage/' . basename($photo);
            if (file_exists($photoPath)) {
                $extension = strtolower(pathinfo($photoPath, PATHINFO_EXTENSION));
                if (in_array($extension, ['jpg', 'jpeg', 'png'])) {
                    $section->addImage($photoPath, array(
                        'width' => 300,
                        'height' => 225,
                        'alignment' => Jc::CENTER
                    ));
                    $section->addText('Collage Photo ' . ($index + 1), 'italicText', 'centered');
                    $section->addTextBreak();
                }
            }
        }
    } else {
        $section->addText('(No collage uploaded)', 'italicText', 'centered');
    }
} else {
    $section->addText('(No collage uploaded)', 'italicText', 'centered');
}
$section->addTextBreak();

$section->addText('Activity 2. Accomplishment Report', 'activityTitle');
$section->addText($portfolio['post_activity_2_accomplishment_report'] ?? '_________________________________________', 'normalText', 'justified');
$section->addTextBreak();

$section->addText('Activity 3. Immersion Highlights', 'activityTitle');
$section->addText($portfolio['post_activity_3_highlights'] ?? '_________________________________________', 'normalText', 'justified');
$section->addTextBreak();

$section->addText('Activity 4. Immersion Reflection', 'activityTitle');
$section->addText('How did the experience change me as a person, and how will it help me in the future?', 'italicText', 'justified');
$section->addTextBreak();
$section->addText($portfolio['post_activity_4_reflection'] ?? '_________________________________________', 'normalText', 'justified');
$section->addTextBreak();

$section->addText('COMPLETION CERTIFICATE', 'activityTitle');
if (!empty($portfolio['completion_certificate_path'])) {
    $certificatePath = __DIR__ . '/../../uploads/portfolio/certificates/' . basename($portfolio['completion_certificate_path']);
    if (file_exists($certificatePath)) {
        $extension = strtolower(pathinfo($certificatePath, PATHINFO_EXTENSION));
        if (in_array($extension, ['jpg', 'jpeg', 'png'])) {
            $section->addImage($certificatePath, array(
                'width' => 500,
                'height' => 375,
                'alignment' => Jc::CENTER
            ));
            $section->addText('Completion Certificate', 'italicText', 'centered');
        } else {
            $section->addText('Certificate: ' . basename($portfolio['completion_certificate_path']), 'normalText');
        }
    } else {
        $section->addText('(Certificate file not found)', 'italicText');
    }
} else {
    $section->addText('(No certificate uploaded)', 'italicText');
}
$section->addTextBreak();

$section->addText('PHOTO COLLAGE OF SENIOR HIGH SCHOOL IMMERSION EXPERIENCE', 'activityTitle');
if (!empty($portfolio['post_activity_1_collage'])) {
    $photoCollage = json_decode($portfolio['post_activity_1_collage'], true);
    if (is_array($photoCollage) && count($photoCollage) > 0) {
        $section->addText('Complete photo gallery included above in Activity 1', 'italicText', 'centered');
    } else {
        $section->addText('(No photo collage uploaded)', 'italicText', 'centered');
    }
} else {
    $section->addText('(No photo collage uploaded)', 'italicText', 'centered');
}

// Footer
$section->addTextBreak(2);
$section->addText('Generated on ' . date('F j, Y \a\t g:i A'), 'italicText', 'centered');

// Save document
$filename = 'Portfolio_' . preg_replace('/[^A-Za-z0-9_]/', '_', $portfolio['name']) . '_' . date('YmdHis') . '.docx';
$filepath = __DIR__ . '/../../uploads/portfolio/' . $filename;

try {
    $objWriter = IOFactory::createWriter($phpWord, 'Word2007');
    $objWriter->save($filepath);
    
    // Download the file
    header('Content-Description: File Transfer');
    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Transfer-Encoding: binary');
    header('Expires: 0');
    header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
    header('Pragma: public');
    header('Content-Length: ' . filesize($filepath));
    
    ob_clean();
    flush();
    readfile($filepath);
    
    // Delete the file after download
    unlink($filepath);
    
    exit;
} catch (Exception $e) {
    die('Error generating Word document: ' . $e->getMessage());
}