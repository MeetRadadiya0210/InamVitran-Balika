<?php
require_once '../config/db.php';
require_once '../includes/auth.php';

// Allow center or admin to delete forms
checkAuth(['center', 'admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form_id = $_POST['form_id'] ?? null;
    
    if ($form_id) {
        try {
            // Soft delete by setting is_archived = 1
            $stmt = $pdo->prepare("UPDATE forms SET is_archived = 1 WHERE id = ?");
            $stmt->execute([$form_id]);
            
            echo json_encode(['success' => true, 'message' => 'Form successfully moved to trash/archived.']);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid form ID.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}
