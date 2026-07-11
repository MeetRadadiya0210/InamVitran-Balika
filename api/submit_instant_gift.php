<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
checkAuth(['volunteer']);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';

    // Verify Password
    if (empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Approval Password is required']);
        exit;
    }

    try {
        $center_id = $_SESSION['center_id'];
        $volunteer_id = $_SESSION['user_id'];

        // 1. Password Verification
        $settingQuery = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'approval_password'");
        $actualPassword = $settingQuery->fetchColumn() ?: 'smvs2026';

        $passValid = false;
        if (strtolower($password) === strtolower($actualPassword)) {
            $passValid = true;
        }

        if (!$passValid) {
            echo json_encode(['success' => false, 'message' => 'Incorrect Approval Password. Authorization failed.']);
            exit;
        }

        // 2. Validate essential fields
        $applicant_first = trim($_POST['applicant_name'] ?? '');
        $father_name_only = trim($_POST['father_name_only'] ?? '');
        $surname = trim($_POST['surname'] ?? '');
        $standard = trim($_POST['standard'] ?? '');
        $dob = $_POST['dob'] ?? '';
        $mobile = trim($_POST['mobile'] ?? '');

        if (empty($applicant_first) || empty($standard) || empty($dob) || empty($mobile)) {
            echo json_encode(['success' => false, 'message' => 'Please fill in all required fields (Balika Name, DOB, Mobile, and Standard)']);
            exit;
        }

        // Combine full name exactly as fill_form.php does
        $applicant_full_name = $applicant_first . ' ' . $father_name_only . ' ' . $surname;

        $father_name = trim($_POST['father_name'] ?? '');
        $mother_name = trim($_POST['mother_name'] ?? '');
        $gender = $_POST['gender'] ?? 'Male';
        
        // Address combine
        $address = trim($_POST['address'] ?? '');
        $address2 = trim($_POST['address2'] ?? '');
        $address3 = trim($_POST['address3'] ?? '');
        $full_address = $address . ($address2 ? ', ' . $address2 : '') . ($address3 ? ', ' . $address3 : '');

        $mandal_name = trim($_POST['mandal_name'] ?? '');
        $sabha_type = $_POST['sabha_type'] ?? 'Bal Sabha';
        $school_name = trim($_POST['school_name'] ?? '');
        
        $father_dob = $_POST['father_dob'] ?: null;
        $mother_dob = $_POST['mother_dob'] ?: null;

        $child_member_id = trim($_POST['child_member_id'] ?? '');
        $father_member_id = trim($_POST['father_member_id'] ?? '');
        $mother_member_id = trim($_POST['mother_member_id'] ?? '');
        $contact_area = trim($_POST['contact_area'] ?? '');
        $remarks = trim($_POST['remarks'] ?? '');

        // Office Use fields
        $percentage = trim($_POST['percentage'] ?? '');
        $grade = trim($_POST['grade'] ?? '');
        $rank = trim($_POST['rank'] ?? '');

        // 3. Start Transaction
        $pdo->beginTransaction();

        // 4. Sequence Token Generation
        $prefix = "";
        if (preg_match('/College Sem (\d+)/i', $standard, $matches)) {
            $sem_num = $matches[1];
            $prefix = "C" . $sem_num;
        } else {
            $prefix = $standard;
        }

        $stmtSeq = $pdo->prepare("SELECT COUNT(*) FROM forms WHERE center_id = ? AND standard = ? AND token_number IS NOT NULL");
        $stmtSeq->execute([$center_id, $standard]);
        $count = $stmtSeq->fetchColumn();
        $next_seq = $count + 1;
        $token_number = $prefix . '0' . $next_seq;

        // 5. Insert approved but NOT distributed form (distributed = 0)
        $formStmt = $pdo->prepare("INSERT INTO forms 
            (volunteer_id, center_id, applicant_name, father_name, mother_name, dob, gender, mobile, address, mandal_name, sabha_type, standard, school_name, percentage, grade, rank, mother_dob, father_dob, child_member_id, father_member_id, mother_member_id, contact_area, remarks, status, token_number, gift_distributed) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'approved', ?, 0)");
        $formStmt->execute([
            $volunteer_id,
            $center_id,
            $applicant_full_name,
            $father_name,
            $mother_name,
            $dob,
            $gender,
            $mobile,
            $full_address,
            $mandal_name,
            $sabha_type,
            $standard,
            $school_name,
            $percentage,
            $grade,
            $rank,
            $mother_dob,
            $father_dob,
            $child_member_id,
            $father_member_id,
            $mother_member_id,
            $contact_area,
            $remarks,
            $token_number
        ]);

        $pdo->commit();
        echo json_encode([
            'success' => true, 
            'message' => 'Instant Form Approved successfully!', 
            'token' => $token_number,
            'name' => $applicant_full_name
        ]);
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
