<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Only admins can run this
checkAuth(['admin']);

header('Content-Type: application/json');

try {
    $pdo->beginTransaction();

    // Reset all token_numbers to NULL for a clean slate
    $stmt = $pdo->prepare("UPDATE forms SET token_number = NULL WHERE status = 'approved'");
    $stmt->execute();

    // Get all approved forms ordered by standard and then created_at so older ones get earlier numbers
    $stmt = $pdo->prepare("SELECT id, standard FROM forms WHERE status = 'approved' ORDER BY standard ASC, created_at ASC");
    $stmt->execute();
    $forms = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $counters = [];

    $updateStmt = $pdo->prepare("UPDATE forms SET token_number = ? WHERE id = ?");

    $count = 0;
    foreach ($forms as $form) {
        $std = $form['standard'];
        
        if (!isset($counters[$std])) {
            $counters[$std] = 1;
        }

        $prefix = getStandardPrefix($std);
        $sr_no = $prefix . sprintf('%02d', $counters[$std]);
        
        // Ensure no collision just in case
        while (true) {
            $check = $pdo->prepare("SELECT 1 FROM forms WHERE token_number = ?");
            $check->execute([$sr_no]);
            if (!$check->fetchColumn()) {
                break;
            }
            $counters[$std]++;
            $sr_no = $prefix . sprintf('%02d', $counters[$std]);
        }

        $updateStmt->execute([$sr_no, $form['id']]);
        $counters[$std]++;
        $count++;
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => "Successfully updated and reformatted SR. NO for $count forms!"]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
