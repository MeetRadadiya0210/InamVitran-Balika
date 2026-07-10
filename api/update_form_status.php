<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Allow both admin and center to update status
checkAuth(['admin', 'center']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form_id = $_POST['form_id'] ?? null;
    $status = $_POST['status'] ?? null; // 'approved' or 'rejected'
    $reason = $_POST['reason'] ?? '';

    if ($form_id && in_array($status, ['approved', 'rejected'])) {
        try {
            $pdo->beginTransaction();

            // Fetch the standard and token_number of the form
            $formStmt = $pdo->prepare("SELECT standard, token_number, center_id FROM forms WHERE id = ?");
            $formStmt->execute([$form_id]);
            $form = $formStmt->fetch();

            $sr_no = null;
            if ($status === 'approved' && $form && empty($form['token_number'])) {
                $sr_no = generateSrNo($pdo, $form['standard'], $form['center_id']);
                $stmt = $pdo->prepare("UPDATE forms SET status = ?, rejection_reason = ?, token_number = ? WHERE id = ?");
                $stmt->execute([$status, $reason, $sr_no, $form_id]);
            } else {
                $stmt = $pdo->prepare("UPDATE forms SET status = ?, rejection_reason = ? WHERE id = ?");
                $stmt->execute([$status, $reason, $form_id]);
            }
            
            logActivity($pdo, $_SESSION['user_id'], $_SESSION['role'], ucfirst($status) . " form ID: $form_id");
            
            $pdo->commit();
            
            $msg = 'Form status updated to ' . $status;
            if ($sr_no) {
                $msg .= '. Assigned SR. NO: ' . $sr_no;
            }
            
            echo json_encode(['success' => true, 'message' => $msg, 'sr_no' => $sr_no]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid data']);
    }
}
