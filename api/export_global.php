<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
checkAuth(['center', 'admin']);

$center_id = $_GET['center_id'] ?? $_SESSION['center_id'] ?? null;
if (!$center_id && $_SESSION['role'] !== 'admin') {
    $center_id = $_SESSION['user_id'];
}

$mandal_filter = $_GET['mandal_name'] ?? '';
$is_admin = ($_SESSION['role'] === 'admin');

$params = [];

$formWhere = "f.status = 'approved' AND f.is_archived = 0";
$gaWhere   = "ga.is_archived = 0";

if (!$is_admin && $center_id) {
    $formWhere .= " AND f.center_id = ?";
    $gaWhere   .= " AND ga.center_id = ?";
    $params[] = $center_id;
    $params[] = $center_id;
} elseif ($is_admin && !empty($_GET['center_id'])) {
    $formWhere .= " AND f.center_id = ?";
    $gaWhere   .= " AND ga.center_id = ?";
    $params[] = $_GET['center_id'];
    $params[] = $_GET['center_id'];
}

if (!empty($mandal_filter)) {
    $formWhere .= " AND f.mandal_name = ?";
    $gaWhere   .= " AND ga.mandal_name = ?";
    $params[] = $mandal_filter;
    $params[] = $mandal_filter;
}

$query = "
    SELECT
        f.id               AS record_id,
        'form'             AS source,
        f.mandal_name,
        v.full_name        AS volunteer_name,
        c.center_name,
        f.applicant_name   AS child_name,
        f.mother_name,
        f.father_name,
        f.child_member_id  AS child_smvs_id,
        f.mother_member_id AS mother_smvs_id,
        f.father_member_id AS father_smvs_id,
        f.created_at
    FROM forms f
    LEFT JOIN volunteers v ON f.volunteer_id = v.id
    LEFT JOIN centers c ON f.center_id = c.id
    WHERE $formWhere

    UNION ALL

    SELECT
        ga.id              AS record_id,
        'manual'           AS source,
        ga.mandal_name,
        v.full_name        AS volunteer_name,
        c.center_name,
        ga.child_name,
        ga.mother_name,
        ga.father_name,
        ga.child_smvs_id,
        ga.mother_smvs_id,
        ga.father_smvs_id,
        ga.created_at
    FROM global_attendance ga
    LEFT JOIN volunteers v ON ga.volunteer_id = v.id
    LEFT JOIN centers c ON ga.center_id = c.id
    WHERE $gaWhere

    ORDER BY mandal_name ASC, created_at DESC
";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$records = $stmt->fetchAll();

require_once '../includes/SimpleXLSXGen.php';

// Define Excel headers
$headers = [
    "Record ID",
    "Source",
    "Mandal Name",
    "Center",
    "Volunteer Name",
    "Child Name",
    "Mother Name",
    "Father Name",
    "Child SMVS ID",
    "Mother SMVS ID",
    "Father SMVS ID",
    "Created At"
];

if (!$is_admin) {
    // Remove Center column if not admin
    unset($headers[3]);
    $headers = array_values($headers);
}

// Make header row bold and colored
$headerRow = [];
foreach ($headers as $h) {
    $headerRow[] = '<b><style bgcolor="#f59e0b" color="#ffffff">' . $h . '</style></b>';
}

$excelData = [];
$excelData[] = $headerRow;

foreach ($records as $row) {
    $excelRow = [
        $row['record_id'],
        $row['source'],
        $row['mandal_name'] ?? '',
        $row['center_name'] ?? '',
        $row['volunteer_name'] ?? '',
        $row['child_name'] ?? '',
        $row['mother_name'] ?? '',
        $row['father_name'] ?? '',
        $row['child_smvs_id'] ?? '',
        $row['mother_smvs_id'] ?? '',
        $row['father_smvs_id'] ?? '',
        $row['created_at'] ?? ''
    ];
    
    if (!$is_admin) {
        unset($excelRow[3]);
        $excelRow = array_values($excelRow);
    }
    
    $excelData[] = $excelRow;
}

$xlsx = \Shuchkin\SimpleXLSXGen::fromArray($excelData);
$xlsx->downloadAs("Global_Attendance_Export_" . date('Y-m-d') . ".xlsx");
exit;

