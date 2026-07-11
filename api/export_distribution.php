<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

require_once '../includes/auth.php';
checkAuth(['admin', 'center']);

$center_id_filter = $_GET['center_id'] ?? null;
$filename = "Inam_Vitran_Distributions_" . date('Y-m-d') . ".xls";

header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=$filename");

// Fetch Data
if ($_SESSION['role'] == 'admin') {
    if ($center_id_filter) {
        $query = "SELECT dr.*, c.center_name, v.full_name as volunteer_name, f.applicant_name 
                  FROM distribution_records dr 
                  JOIN centers c ON dr.center_id = c.id 
                  JOIN volunteers v ON dr.volunteer_id = v.id 
                  JOIN forms f ON dr.form_id = f.id
                  WHERE dr.center_id = ? AND dr.is_archived = 0
                  ORDER BY dr.created_at DESC";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$center_id_filter]);
    } else {
        $query = "SELECT dr.*, c.center_name, v.full_name as volunteer_name, f.applicant_name 
                  FROM distribution_records dr 
                  JOIN centers c ON dr.center_id = c.id 
                  JOIN volunteers v ON dr.volunteer_id = v.id 
                  JOIN forms f ON dr.form_id = f.id
                  WHERE dr.is_archived = 0
                  ORDER BY dr.created_at DESC";
        $stmt = $pdo->prepare($query);
        $stmt->execute();
    }
} else {
    $center_id = $_SESSION['center_id'] ?? $_SESSION['user_id'];
    $query = "SELECT dr.*, c.center_name, v.full_name as volunteer_name, f.applicant_name 
              FROM distribution_records dr 
              JOIN centers c ON dr.center_id = c.id 
              JOIN volunteers v ON dr.volunteer_id = v.id 
              JOIN forms f ON dr.form_id = f.id
              WHERE dr.center_id = ? AND dr.is_archived = 0
              ORDER BY dr.created_at DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$center_id]);
}
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <style>
        .text { mso-number-format: "\@"; }
        th { background-color: #ef4444; color: #ffffff; font-weight: bold; height: 30px; }
    </style>
</head>
<body>
    <table border="1">
        <thead>
            <tr>
                <th width="200">Balika Name</th>
                <th width="150">Item Name</th>
                <th width="100">Status</th>
                <th width="150">Center Name</th>
                <th width="150">Volunteer Name</th>
                <th width="180">Distribution Date</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($data as $row): ?>
            <tr>
                <td><?php echo h($row['applicant_name']); ?></td>
                <td><?php echo h($row['item_name']); ?></td>
                <td><?php echo h($row['status'] ?? ''); ?></td>
                <td><?php echo h($row['center_name']); ?></td>
                <td><?php echo h($row['volunteer_name']); ?></td>
                <td class="text"><?php echo $row['created_at']; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
