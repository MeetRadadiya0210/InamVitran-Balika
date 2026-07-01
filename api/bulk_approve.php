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

// Build query
$query = "UPDATE forms SET status = 'approved' WHERE center_id = ? AND status = 'pending' AND is_archived = 0";
$params = [$center_id];

if (!empty($mandal)) {
    $query .= " AND mandal_name = ?";
    $params[] = $mandal;
}

if (!empty($standard)) {
    $query .= " AND standard = ?";
    $params[] = $standard;
}

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $count = $stmt->rowCount();
    
    echo json_encode(['success' => true, 'message' => "$count forms approved successfully."]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error approving forms.']);
}
