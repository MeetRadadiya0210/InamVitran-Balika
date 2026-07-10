<?php
require_once '../config/db.php';

echo "<h2>Fixing Names Formatting in Database...</h2>";

try {
    $formatName = function($str) {
        return ucwords(strtolower(trim($str)));
    };

    // --- 1. Update forms table ---
    $stmt = $pdo->query("SELECT id, applicant_name, father_name, mother_name, mandal_name, school_name, address FROM forms");
    $forms = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $updatedForms = 0;
    $updateStmt = $pdo->prepare("UPDATE forms SET applicant_name = ?, father_name = ?, mother_name = ?, mandal_name = ?, school_name = ?, address = ? WHERE id = ?");

    foreach ($forms as $f) {
        $applicant = $formatName($f['applicant_name'] ?? '');
        $father = $formatName($f['father_name'] ?? '');
        $mother = $formatName($f['mother_name'] ?? '');
        $mandal = $formatName($f['mandal_name'] ?? '');
        $school = $formatName($f['school_name'] ?? '');
        $address = $formatName($f['address'] ?? '');

        if ($applicant !== $f['applicant_name'] || $father !== $f['father_name'] || $mother !== $f['mother_name'] || $mandal !== $f['mandal_name'] || $school !== $f['school_name'] || $address !== $f['address']) {
            $updateStmt->execute([$applicant, $father, $mother, $mandal, $school, $address, $f['id']]);
            $updatedForms++;
        }
    }
    
    // --- 2. Update global_attendance table ---
    $stmtGA = $pdo->query("SELECT id, child_name, mother_name, father_name, mandal_name FROM global_attendance");
    $gaRecords = $stmtGA->fetchAll(PDO::FETCH_ASSOC);
    $updatedGA = 0;
    $updateGAStmt = $pdo->prepare("UPDATE global_attendance SET child_name = ?, mother_name = ?, father_name = ?, mandal_name = ? WHERE id = ?");

    foreach ($gaRecords as $g) {
        $child = $formatName($g['child_name'] ?? '');
        $mother = $formatName($g['mother_name'] ?? '');
        $father = $formatName($g['father_name'] ?? '');
        $mandal = $formatName($g['mandal_name'] ?? '');

        if ($child !== $g['child_name'] || $mother !== $g['mother_name'] || $father !== $g['father_name'] || $mandal !== $g['mandal_name']) {
            $updateGAStmt->execute([$child, $mother, $father, $mandal, $g['id']]);
            $updatedGA++;
        }
    }
    
    // --- 3. Update volunteers table ---
    $stmtVol = $pdo->query("SELECT id, full_name FROM volunteers");
    $vols = $stmtVol->fetchAll(PDO::FETCH_ASSOC);
    $updatedVols = 0;
    $updateVolStmt = $pdo->prepare("UPDATE volunteers SET full_name = ? WHERE id = ?");

    foreach ($vols as $v) {
        $name = $formatName($v['full_name'] ?? '');
        if ($name !== $v['full_name']) {
            $updateVolStmt->execute([$name, $v['id']]);
            $updatedVols++;
        }
    }

    echo "<p style='color: green; font-weight: bold;'>Successfully updated {$updatedForms} form records, {$updatedGA} attendance records, and {$updatedVols} volunteer names to use Title Case formatting!</p>";

} catch (PDOException $e) {
    echo "<p style='color: red;'>Error updating database: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<p><a href='dashboard.php' style='padding: 10px 20px; background: blue; color: white; text-decoration: none; border-radius: 5px;'>Back to Dashboard</a></p>";
?>
