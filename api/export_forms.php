<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

require_once '../includes/auth.php';
checkAuth(['admin', 'center']);

$filename = "Inam_Vitran_Forms_" . date('Y-m-d') . ".xls";
header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=$filename");
header("Expires: 0");
header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
header("Cache-Control: private", false);

// Fetch filters
$center_id_filter = $_GET['center_id'] ?? null;
$mandal_filter    = $_GET['mandal_name'] ?? '';
$standard_filter  = $_GET['standard'] ?? '';
$status_filter    = $_GET['status'] ?? '';

// Build Query — ORDER BY mandal_name first, then created_at
$query = "SELECT f.*, c.center_name, v.full_name as volunteer_name 
          FROM forms f 
          LEFT JOIN centers c ON f.center_id = c.id 
          LEFT JOIN volunteers v ON f.volunteer_id = v.id 
          WHERE f.is_archived = 0";
$params = [];

if ($_SESSION['role'] === 'center') {
    $center_id = $_SESSION['center_id'] ?? $_SESSION['user_id'];
    $query .= " AND f.center_id = ?";
    $params[] = $center_id;
} else {
    if (!empty($center_id_filter)) {
        $query .= " AND f.center_id = ?";
        $params[] = $center_id_filter;
    }
}

if (!empty($mandal_filter)) {
    $query .= " AND f.mandal_name = ?";
    $params[] = $mandal_filter;
}

if (!empty($standard_filter)) {
    $query .= " AND f.standard = ?";
    $params[] = $standard_filter;
}

if ($status_filter === 'approved') {
    $query .= " AND f.status = 'approved'";
} elseif ($status_filter === 'pending') {
    $query .= " AND f.status = 'pending'";
} elseif ($status_filter === 'rejected') {
    $query .= " AND f.status = 'rejected'";
}

// Sort by mandal first, then date
$query .= " ORDER BY f.mandal_name ASC, f.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group data by mandal
$grouped = [];
foreach ($data as $row) {
    $mandal = $row['mandal_name'] ?: 'Unknown Mandal';
    $grouped[$mandal][] = $row;
}

$totalCols = 23; // total number of <th> columns
?>
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <style>
        .text { mso-number-format: "\@"; }
        th {
            background-color: #f59e0b;
            color: #ffffff;
            font-weight: bold;
            height: 35px;
            font-family: 'Segoe UI', sans-serif;
            font-size: 13px;
        }
        td {
            height: 30px;
            vertical-align: middle;
            font-family: 'Segoe UI', sans-serif;
            font-size: 12px;
        }
        .mandal-title {
            background-color: #1e40af;
            color: #ffffff;
            font-weight: bold;
            font-size: 14px;
            font-family: 'Segoe UI', sans-serif;
            height: 38px;
            text-align: left;
            padding-left: 10px;
        }
        .mandal-spacer {
            height: 12px;
        }
    </style>
</head>
<body>
    <table border="1">
        <?php foreach ($grouped as $mandal => $rows): ?>
            <!-- Mandal Title Row -->
            <tr>
                <td colspan="<?php echo $totalCols; ?>" class="mandal-title">
                    &#9670; Mandal: <?php echo htmlspecialchars($mandal); ?> &nbsp;(<?php echo count($rows); ?> records)
                </td>
            </tr>
            <!-- Column Headers -->
            <tr>
                <th width="40">#</th>
                <th width="200">Applicant Name</th>
                <th width="200">Father Name</th>
                <th width="200">Mother Name</th>
                <th width="120">DOB</th>
                <th width="80">Gender</th>
                <th width="150">Father Mobile</th>
                <th width="150">Mother Mobile</th>
                <th width="350">Address</th>
                <th width="120">Sabha</th>
                <th width="100">Standard</th>
                <th width="200">School</th>
                <th width="100">Percentage</th>
                <th width="80">Grade</th>
                <th width="80">Rank</th>
                <th width="120">Mother DOB</th>
                <th width="120">Father DOB</th>
                <th width="120">Child ID</th>
                <th width="120">Father ID</th>
                <th width="120">Mother ID</th>
                <th width="150">Area</th>
                <th width="150">Center</th>
                <th width="150">Volunteer</th>
                <th width="180">Submission Date</th>
            </tr>
            <!-- Data Rows -->
            <?php $sr = 1; foreach ($rows as $row): ?>
            <tr>
                <td><?php echo $sr++; ?></td>
                <td><?php echo h($row['applicant_name']); ?></td>
                <td><?php echo h($row['father_name']); ?></td>
                <td><?php echo h($row['mother_name']); ?></td>
                <td class="text"><?php echo h($row['dob'] ?: 'N/A'); ?></td>
                <td><?php echo h($row['gender']); ?></td>
                <td class="text"><?php echo h($row['mobile']); ?></td>
                <td class="text"><?php echo h($row['mother_mobile'] ?? 'N/A'); ?></td>
                <td><?php echo h($row['address']); ?></td>
                <td><?php echo h($row['sabha_type'] ?: 'N/A'); ?></td>
                <td><?php echo h($row['standard']); ?></td>
                <td><?php echo h($row['school_name'] ?: 'N/A'); ?></td>
                <td><?php echo h($row['percentage'] ?: 'N/A'); ?></td>
                <td><?php echo h($row['grade'] ?: 'N/A'); ?></td>
                <td><?php echo h($row['rank'] ?: 'N/A'); ?></td>
                <td class="text"><?php echo h($row['mother_dob'] ?: 'N/A'); ?></td>
                <td class="text"><?php echo h($row['father_dob'] ?: 'N/A'); ?></td>
                <td class="text"><?php echo h($row['child_member_id'] ?: 'N/A'); ?></td>
                <td class="text"><?php echo h($row['father_member_id'] ?: 'N/A'); ?></td>
                <td class="text"><?php echo h($row['mother_member_id'] ?: 'N/A'); ?></td>
                <td><?php echo h($row['contact_area'] ?: 'N/A'); ?></td>
                <td><?php echo h($row['center_name'] ?: 'N/A'); ?></td>
                <td><?php echo h($row['volunteer_name'] ?: 'Center'); ?></td>
                <td class="text"><?php echo date('d M Y h:i A', strtotime($row['created_at'])); ?></td>
            </tr>
            <?php endforeach; ?>
            <!-- Spacer row between mandals -->
            <tr><td colspan="<?php echo $totalCols; ?>" class="mandal-spacer"></td></tr>
        <?php endforeach; ?>
    </table>
</body>
</html>
