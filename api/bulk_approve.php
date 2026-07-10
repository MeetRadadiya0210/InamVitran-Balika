<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
checkAuth(['center']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$center_id = $_SESSION['center_id'] ?? $_SESSION['user_id'];
$mandal = $_POST['mandal_name'] ?? '';
$standard = $_POST['standard'] ?? '';

require_once '../includes/functions.php';

// Build select query
$selQuery = "SELECT id, standard, token_number FROM forms WHERE center_id = ? AND status = 'pending' AND is_archived = 0";
$selParams = [$center_id];

if (!empty($mandal)) {
    $selQuery .= " AND mandal_name = ?";
    $selParams[] = $mandal;
}

if (!empty($standard)) {
    $selQuery .= " AND standard = ?";
    $selParams[] = $standard;
}

try {
    $pdo->beginTransaction();

    $selStmt = $pdo->prepare($selQuery);
    $selStmt->execute($selParams);
    $forms = $selStmt->fetchAll();

    $count = 0;
    foreach($forms as $f) {
        $sr_no = $f['token_number'];
        if (empty($sr_no)) {
            $sr_no = generateSrNo($pdo, $f['standard'], $center_id);
        }
        $updateStmt = $pdo->prepare("UPDATE forms SET status = 'approved', token_number = ? WHERE id = ?");
        $updateStmt->execute([$sr_no, $f['id']]);
        $count++;
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => "$count forms approved successfully."]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => 'Error approving forms: ' . $e->getMessage()]);
}
