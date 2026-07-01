<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
checkAuth(['admin', 'center']);

$role = $_SESSION['role'];
$center_id = $_SESSION['center_id'] ?? $_SESSION['user_id'];

// Get filter parameters
$mandal_filter = $_GET['mandal_name'] ?? '';
$standard_filter = $_GET['standard'] ?? '';
$status_filter = $_GET['gift_status'] ?? ''; // 'all', 'distributed', 'pending'

// Build Query matching the report
$query = "SELECT f.*, c.center_name, v.full_name as dist_volunteer_name 
          FROM forms f 
          LEFT JOIN centers c ON f.center_id = c.id
          LEFT JOIN volunteers v ON f.distributed_by = v.id 
          WHERE f.status = 'approved' AND f.is_archived = 0";

$params = [];

if ($role === 'center') {
    $query .= " AND f.center_id = ?";
    $params[] = $center_id;
}

if (!empty($mandal_filter)) {
    $query .= " AND f.mandal_name = ?";
    $params[] = $mandal_filter;
}

if (!empty($standard_filter)) {
    $query .= " AND f.standard = ?";
    $params[] = $standard_filter;
}

if ($status_filter === 'distributed') {
    $query .= " AND f.gift_distributed = 1";
} elseif ($status_filter === 'pending') {
    $query .= " AND f.gift_distributed = 0";
}

if ($sortBy === 'standard') {
    $query .= " ORDER BY (CASE WHEN f.standard = 'Balvatika' THEN 0 WHEN f.standard = 'Junior KG' THEN 1 WHEN f.standard = 'Senior KG' THEN 2 WHEN f.standard LIKE 'Std %' THEN 10 + CAST(SUBSTRING(f.standard, 5) AS UNSIGNED) WHEN f.standard LIKE 'Sem %' THEN 30 + CAST(SUBSTRING(f.standard, 5) AS UNSIGNED) ELSE 99 END) ASC, f.gift_distributed DESC, f.distributed_at DESC";
} else {
    $query .= " ORDER BY f.gift_distributed DESC, f.distributed_at DESC, (CASE WHEN f.standard = 'Balvatika' THEN 0 WHEN f.standard = 'Junior KG' THEN 1 WHEN f.standard = 'Senior KG' THEN 2 WHEN f.standard LIKE 'Std %' THEN 10 + CAST(SUBSTRING(f.standard, 5) AS UNSIGNED) WHEN f.standard LIKE 'Sem %' THEN 30 + CAST(SUBSTRING(f.standard, 5) AS UNSIGNED) ELSE 99 END) ASC";
}
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$data = $stmt->fetchAll();

// Get Center Name for display
$center_name = 'All Centers';
if ($role === 'center') {
    $cStmt = $pdo->prepare("SELECT center_name FROM centers WHERE id = ?");
    $cStmt->execute([$center_id]);
    $center_name = $cStmt->fetchColumn() ?: 'Center';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Distribution PDF | Inam-Vitran</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; padding: 20px; color: #333; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #ef4444; padding-bottom: 10px; }
        .header h1 { margin: 0; color: #ef4444; font-size: 24px; }
        .header p { margin: 5px 0; color: #64748b; font-size: 14px; font-weight: 600; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 11px; }
        th, td { border: 1px solid #ddd; padding: 10px 8px; text-align: left; }
        th { background-color: #f3f4f6; font-weight: bold; color: #374151; }
        .no-print { margin-bottom: 20px; text-align: right; }
        .btn { padding: 10px 20px; background: #ef4444; color: white; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; font-size: 14px; font-weight: bold; }
        .badge {
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: bold;
        }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-amber { background: #fef3c7; color: #92400e; }
        @media print { .no-print { display: none; } body { padding: 0; } }
    </style>
</head>
<body onload="window.print()">
    <div class="no-print">
        <button onclick="window.print()" class="btn">Print / Save as PDF</button>
        <a href="javascript:history.back()" class="btn" style="background: #666;">Go Back</a>
    </div>

    <div class="header">
        <h1>SMVS Inam Vitran - Distribution Report</h1>
        <p>Center: <?php echo h($center_name); ?> | Date: <?php echo date('d M Y'); ?></p>
        <?php if(!empty($mandal_filter) || !empty($standard_filter) || !empty($status_filter)): ?>
            <p style="font-size:12px; color:#475569;">
                Filters applied: 
                <?php 
                $applied = [];
                if(!empty($mandal_filter)) $applied[] = "Mandal: " . h($mandal_filter);
                if(!empty($standard_filter)) $applied[] = "Standard: " . h($standard_filter);
                if(!empty($status_filter)) $applied[] = "Status: " . ucfirst(h($status_filter));
                echo implode(" | ", $applied);
                ?>
            </p>
        <?php endif; ?>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 25%;">Student Name</th>
                <th style="width: 20%;">Mandal Name</th>
                <th style="width: 10%;">Std</th>
                <th style="width: 15%;">Token Number</th>
                <th style="width: 10%;">Status</th>
                <th style="width: 20%;">Distributed By</th>
            </tr>
        </thead>
        <tbody>
            <?php if(empty($data)): ?>
            <tr>
                <td colspan="6" style="text-align: center; padding: 20px; color: #64748b;">No records found.</td>
            </tr>
            <?php else: ?>
                <?php foreach($data as $row): ?>
                <tr>
                    <td><strong><?php echo (count(explode(' ', trim($row['applicant_name']))) >= 3) ? h($row['applicant_name']) : h($row['applicant_name'] . ' ' . ($row['father_name'] ?? '')); ?></strong></td>
                    <td><?php echo h($row['mandal_name']); ?></td>
                    <td><?php echo h($row['standard']); ?></td>
                    <td style="font-family: monospace; font-weight: bold; color: #0284c7;">
                        <?php echo h($row['token_number']) ?: 'N/A'; ?>
                    </td>
                    <td>
                        <?php if ($row['gift_distributed'] == 1): ?>
                            <span class="badge badge-success">Distributed</span>
                        <?php else: ?>
                            <span class="badge badge-amber">Pending</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php echo h($row['dist_volunteer_name']) ?: 'N/A'; ?>
                        <?php if($row['distributed_at']): ?>
                            <br><small style="color:#64748b; font-size:9px;"><?php echo date('d/m/y H:i', strtotime($row['distributed_at'])); ?></small>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
