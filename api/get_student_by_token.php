<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
checkAuth(['volunteer']);

header('Content-Type: application/json');

$token = trim($_GET['token'] ?? '');
$name = trim($_GET['name'] ?? '');
$mandal = trim($_GET['mandal'] ?? '');

if (empty($token) && (empty($name) || empty($mandal))) {
    echo json_encode(['success' => false, 'message' => 'SR. NO or both Name & Mandal are required']);
    exit;
}

try {
    $center_id = $_SESSION['center_id'];
    
    if (!empty($token)) {
        $stmt = $pdo->prepare("SELECT f.*, v.full_name as v_name, 
                               dist_v.full_name as dist_v_name
                               FROM forms f 
                               LEFT JOIN volunteers v ON f.volunteer_id = v.id 
                               LEFT JOIN volunteers dist_v ON f.distributed_by = dist_v.id
                               WHERE f.token_number = ? AND f.center_id = ? AND f.status = 'approved' AND f.is_archived = 0");
        $stmt->execute([$token, $center_id]);
    } else {
        $nameSearch = "%" . $name . "%";
        $mandalSearch = "%" . $mandal . "%";
        $stmt = $pdo->prepare("SELECT f.*, v.full_name as v_name, 
                               dist_v.full_name as dist_v_name
                               FROM forms f 
                               LEFT JOIN volunteers v ON f.volunteer_id = v.id 
                               LEFT JOIN volunteers dist_v ON f.distributed_by = dist_v.id
                               WHERE LOWER(f.applicant_name) LIKE LOWER(?) AND LOWER(f.mandal_name) LIKE LOWER(?) AND f.center_id = ? AND f.status = 'approved' AND f.is_archived = 0");
        $stmt->execute([$nameSearch, $mandalSearch, $center_id]);
    }
    
    $students = $stmt->fetchAll();

    if (empty($students)) {
        echo json_encode(['success' => false, 'message' => 'No approved student found matching your criteria.']);
        exit;
    }

    // Fetch volunteer range assignment
    $vStmt = $pdo->prepare("SELECT std_range FROM volunteers WHERE id = ?");
    $vStmt->execute([$_SESSION['user_id']]);
    $vRange = $vStmt->fetchColumn() ?: 'all';

    if (count($students) > 1) {
        $response_students = [];
        foreach ($students as $st) {
            $response_students[] = [
                'id' => $st['id'],
                'token_number' => $st['token_number'],
                'applicant_name' => (count(explode(' ', trim($st['applicant_name']))) >= 3) ? $st['applicant_name'] : $st['applicant_name'] . ' ' . ($st['father_name'] ?? ''),
                'standard' => $st['standard'],
                'mandal_name' => $st['mandal_name'] ?? 'N/A',
                'mobile' => $st['mobile'] ?? 'N/A',
                'gift_distributed' => intval($st['gift_distributed'])
            ];
        }
        echo json_encode([
            'success' => true,
            'multiple' => true,
            'students' => $response_students
        ]);
        exit;
    }

    // Exactly one student matched
    $student = $students[0];

    if (!isStandardInRange($student['standard'], $vRange)) {
        $rangeName = "All Standards";
        if ($vRange === 'range_1_2') $rangeName = "Junior KG to Std 2";
        elseif ($vRange === 'range_3_7') $rangeName = "Std 3 to Std 7";
        elseif ($vRange === 'range_8_10') $rangeName = "Std 8 to Std 10";
        elseif ($vRange === 'range_11_up') $rangeName = "Std 11 to College All";
        
        echo json_encode([
            'success' => false, 
            'message' => "Access Denied: You are assigned to \"$rangeName\". This student is in Standard " . $student['standard'] . "."
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'multiple' => false,
        'student' => [
            'id' => $student['id'],
            'token_number' => $student['token_number'],
            'applicant_name' => (count(explode(' ', trim($student['applicant_name']))) >= 3) ? $student['applicant_name'] : $student['applicant_name'] . ' ' . ($student['father_name'] ?? ''),
            'standard' => $student['standard'],
            'mandal_name' => $student['mandal_name'] ?? 'N/A',
            'mobile' => $student['mobile'],
            'gift_distributed' => intval($student['gift_distributed']),
            'distributed_at' => $student['distributed_at'] ? date('d M Y h:i A', strtotime($student['distributed_at'])) : null,
            'distributed_by_name' => $student['dist_v_name'] ?? 'N/A'
        ]
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
