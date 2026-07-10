<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

// Bypass session auth and use a simple secret key
$secret_key = 'smvs2026';
if (!isset($_GET['key']) || $_GET['key'] !== $secret_key) {
    http_response_code(403);
    die(json_encode(['success' => false, 'message' => 'Unauthorized. Invalid secret key.']));
}

header('Content-Type: application/json');

try {
    $pdo->beginTransaction();

    // Reset all token_numbers to NULL for a clean slate for all forms
    $stmt = $pdo->prepare("UPDATE forms SET token_number = NULL");
    $stmt->execute();

    // Get all approved forms ordered by center_id, standard and then created_at
    $stmt = $pdo->prepare("SELECT id, standard, center_id FROM forms WHERE status = 'approved' ORDER BY center_id ASC, standard ASC, created_at ASC");
    $stmt->execute();
    $forms = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $counters = [];

    $updateStmt = $pdo->prepare("UPDATE forms SET token_number = ? WHERE id = ?");

    $count = 0;
    foreach ($forms as $form) {
        $std = $form['standard'];
        $cid = $form['center_id'];
        $counter_key = $cid . '_' . $std;
        
        if (!isset($counters[$counter_key])) {
            $counters[$counter_key] = 1;
        }

        $prefix = getStandardPrefix($std);
        $sr_no = $prefix . sprintf('%02d', $counters[$counter_key]);
        
        // Ensure no collision just in case for this center
        while (true) {
            $check = $pdo->prepare("SELECT 1 FROM forms WHERE token_number = ? AND center_id = ?");
            $check->execute([$sr_no, $cid]);
            if (!$check->fetchColumn()) {
                break;
            }
            $counters[$counter_key]++;
            $sr_no = $prefix . sprintf('%02d', $counters[$counter_key]);
        }

        $updateStmt->execute([$sr_no, $form['id']]);
        $counters[$counter_key]++;
        $count++;
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => "Successfully updated and reformatted SR. NO for $count forms!"]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
