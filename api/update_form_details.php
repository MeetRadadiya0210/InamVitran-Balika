<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
checkAuth(['admin', 'center']);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$form_id = $_POST['form_id'] ?? null;
if (!$form_id) {
    echo json_encode(['success' => false, 'message' => 'Form ID is required.']);
    exit;
}

// Fetch the form to ensure it exists and the user has permission to edit it
$stmt = $pdo->prepare("SELECT center_id FROM forms WHERE id = ?");
$stmt->execute([$form_id]);
$form = $stmt->fetch();

if (!$form) {
    echo json_encode(['success' => false, 'message' => 'Form not found.']);
    exit;
}

if ($_SESSION['role'] === 'center' && $form['center_id'] != $_SESSION['center_id']) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access to this form.']);
    exit;
}

// Sanitize inputs
$applicant_name = trim($_POST['applicant_name'] ?? '');
$father_name = trim($_POST['father_name'] ?? '');
$mother_name = trim($_POST['mother_name'] ?? '');
$mobile = trim($_POST['mobile'] ?? '');
$mother_mobile = trim($_POST['mother_mobile'] ?? '');
$dob = !empty($_POST['dob']) ? $_POST['dob'] : null;
$gender = trim($_POST['gender'] ?? 'Female');
$school_name = trim($_POST['school_name'] ?? '');
$standard = trim($_POST['standard'] ?? '');
$percentage = trim($_POST['percentage'] ?? '');
$grade = trim($_POST['grade'] ?? '');
$rank = trim($_POST['rank'] ?? '');
$mandal_name = trim($_POST['mandal_name'] ?? '');
$sabha_type = trim($_POST['sabha_type'] ?? '');
$contact_area = trim($_POST['contact_area'] ?? '');
$child_member_id = trim($_POST['child_member_id'] ?? '');
$father_member_id = trim($_POST['father_member_id'] ?? '');
$mother_member_id = trim($_POST['mother_member_id'] ?? '');
$father_dob = !empty($_POST['father_dob']) ? $_POST['father_dob'] : null;
$mother_dob = !empty($_POST['mother_dob']) ? $_POST['mother_dob'] : null;
$address = trim($_POST['address'] ?? '');
$remarks = trim($_POST['remarks'] ?? '');

try {
    $updateStmt = $pdo->prepare("
        UPDATE forms SET 
            applicant_name = ?, father_name = ?, mother_name = ?, mobile = ?, mother_mobile = ?, dob = ?, gender = ?,
            school_name = ?, standard = ?, percentage = ?, grade = ?, rank = ?, mandal_name = ?, sabha_type = ?, 
            contact_area = ?, child_member_id = ?, father_member_id = ?, mother_member_id = ?, father_dob = ?, 
            mother_dob = ?, address = ?, remarks = ?
        WHERE id = ?
    ");
    
    $updateStmt->execute([
        $applicant_name, $father_name, $mother_name, $mobile, $mother_mobile, $dob, $gender,
        $school_name, $standard, $percentage, $grade, $rank, $mandal_name, $sabha_type,
        $contact_area, $child_member_id, $father_member_id, $mother_member_id, $father_dob,
        $mother_dob, $address, $remarks, $form_id
    ]);

    echo json_encode(['success' => true, 'message' => 'Details updated successfully.']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
