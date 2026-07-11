<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
checkAuth(['center']);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'Failed to upload file. Please try again.']);
    exit;
}

$fileTmpPath = $_FILES['csv_file']['tmp_name'];
$fileName = $_FILES['csv_file']['name'];
$fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

if ($fileExtension !== 'xlsx') {
    echo json_encode(['success' => false, 'message' => 'Invalid file format. Only Excel (.xlsx) files are allowed.']);
    exit;
}

require_once '../../includes/SimpleXLSX.php';

$xlsx = \Shuchkin\SimpleXLSX::parse($fileTmpPath);
if (!$xlsx) {
    echo json_encode(['success' => false, 'message' => 'Could not read Excel file: ' . \Shuchkin\SimpleXLSX::parseError()]);
    exit;
}

$rows = $xlsx->rows();
if (count($rows) < 2) {
    echo json_encode(['success' => false, 'message' => 'File is empty or missing data.']);
    exit;
}

$headers = $rows[0];

// Clean headers and remove BOM
$headers = array_map(function($h) {
    $clean = preg_replace('/[\x00-\x1F\x80-\xFF"]/', '', $h);
    // Strip HTML tags in case SimpleXLSXGen outputting styled headers retains tags
    $clean = strip_tags($clean);
    return trim(strtolower($clean));
}, $headers);

// Find column indices
$idIndex = array_search('record id', $headers);
$sourceIndex = array_search('source', $headers);
$childIdIndex = array_search('balika smvs id', $headers);
$motherIdIndex = array_search('mother smvs id', $headers);
$fatherIdIndex = array_search('father smvs id', $headers);

if ($idIndex === false || $sourceIndex === false || $childIdIndex === false || $motherIdIndex === false || $fatherIdIndex === false) {
    echo json_encode(['success' => false, 'message' => "Invalid Excel format. Missing required columns. Found headers: " . implode(", ", $headers)]);
    exit;
}

$successCount = 0;
$errorCount = 0;

$pdo->beginTransaction();

try {
    $updateFormStmt = $pdo->prepare("UPDATE forms SET child_member_id = ?, mother_member_id = ?, father_member_id = ? WHERE id = ?");
    $updateManualStmt = $pdo->prepare("UPDATE global_attendance SET child_smvs_id = ?, mother_smvs_id = ?, father_smvs_id = ? WHERE id = ?");

    // Loop from index 1 to skip headers
    for ($i = 1; $i < count($rows); $i++) {
        $row = $rows[$i];
        
        if (empty($row[$idIndex]) || empty($row[$sourceIndex])) {
            continue; // Skip empty rows or rows without ID
        }

        $recordId = $row[$idIndex];
        $source = strtolower(trim($row[$sourceIndex]));
        $childId = trim($row[$childIdIndex] ?? '');
        $motherId = trim($row[$motherIdIndex] ?? '');
        $fatherId = trim($row[$fatherIdIndex] ?? '');

        if ($source === 'form') {
            $updateFormStmt->execute([$childId, $motherId, $fatherId, $recordId]);
            $successCount++;
        } elseif ($source === 'manual') {
            $updateManualStmt->execute([$childId, $motherId, $fatherId, $recordId]);
            $successCount++;
        } else {
            $errorCount++;
        }
    }

    $pdo->commit();
    echo json_encode([
        'success' => true,
        'message' => "Successfully updated $successCount records. " . ($errorCount > 0 ? "$errorCount errors." : "")
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Database error during update: ' . $e->getMessage()]);
}
