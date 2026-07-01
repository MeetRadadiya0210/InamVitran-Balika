<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
checkAuth(['admin', 'center']);

$center_id = $_SESSION['center_id'] ?? $_SESSION['user_id'];
$groupBy = $_GET['group_by'] ?? 'std';

// Fetch approved students grouped by standard/mandal and sorted by percentage
if ($groupBy === 'mandal') {
    $query = "SELECT f.*, c.center_name 
              FROM forms f 
              JOIN centers c ON f.center_id = c.id
              WHERE f.center_id = ? AND f.status = 'approved' AND f.is_archived = 0
              ORDER BY f.mandal_name ASC, (CASE WHEN f.standard = 'Balvatika' THEN 0 WHEN f.standard = 'Junior KG' THEN 1 WHEN f.standard = 'Senior KG' THEN 2 WHEN f.standard LIKE 'Std %' THEN 10 + CAST(SUBSTRING(f.standard, 5) AS UNSIGNED) WHEN f.standard LIKE 'Sem %' THEN 30 + CAST(SUBSTRING(f.standard, 5) AS UNSIGNED) ELSE 99 END) ASC, CAST(f.percentage AS DECIMAL(10,2)) DESC";
} else {
    $query = "SELECT f.*, c.center_name 
              FROM forms f 
              JOIN centers c ON f.center_id = c.id
              WHERE f.center_id = ? AND f.status = 'approved' AND f.is_archived = 0
              ORDER BY (CASE WHEN f.standard = 'Balvatika' THEN 0 WHEN f.standard = 'Junior KG' THEN 1 WHEN f.standard = 'Senior KG' THEN 2 WHEN f.standard LIKE 'Std %' THEN 10 + CAST(SUBSTRING(f.standard, 5) AS UNSIGNED) WHEN f.standard LIKE 'Sem %' THEN 30 + CAST(SUBSTRING(f.standard, 5) AS UNSIGNED) ELSE 99 END) ASC, CAST(f.percentage AS DECIMAL(10,2)) DESC";
}
$stmt = $pdo->prepare($query);
$stmt->execute([$center_id]);
$students = $stmt->fetchAll();

$groupedStudents = [];
foreach($students as $s) {
    $key = ($groupBy === 'mandal') ? ($s['mandal_name'] ?: 'No Mandal') : $s['standard'];
    $groupedStudents[$key][] = $s;
}

$center_name = $students[0]['center_name'] ?? 'SMVS Center';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Ranked Student Report | <?php echo h($center_name); ?></title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;700&display=swap');
        body { font-family: 'Inter', sans-serif; padding: 30px; color: #1e293b; line-height: 1.5; }
        .header { text-align: center; margin-bottom: 40px; border-bottom: 3px solid #f59e0b; padding-bottom: 20px; }
        .header h1 { margin: 0; color: #f59e0b; font-size: 28px; text-transform: uppercase; letter-spacing: 1px; }
        .header p { margin: 8px 0; color: #64748b; font-weight: 600; font-size: 14px; }
        
        .std-section { margin-bottom: 30px; page-break-inside: avoid; }
        .std-title { background: #1e293b; color: white; padding: 10px 15px; font-size: 16px; font-weight: 700; border-radius: 5px; margin-bottom: 10px; }
        
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th, td { border: 1px solid #e2e8f0; padding: 10px; text-align: left; }
        th { background-color: #f8fafc; font-weight: 700; text-transform: uppercase; color: #475569; }
        tr:nth-child(even) { background-color: #f1f5f9; }
        
        .rank-badge { font-weight: 800; color: #f59e0b; }
        .percentage { font-weight: 700; color: #2563eb; }
        
        .no-print { margin-bottom: 30px; text-align: center; }
        .btn { display: inline-block; padding: 12px 25px; background: #f59e0b; color: white; border: none; border-radius: 8px; cursor: pointer; text-decoration: none; font-weight: 700; }
        
        @media print {
            .no-print { display: none; }
            body { padding: 0; }
            .std-section { border: 1px solid #e2e8f0; border-radius: 0; }
        }
    </style>
</head>
<body onload="window.print()">
    <div class="no-print">
        <button onclick="window.print()" class="btn">Download / Print PDF Report</button>
        <a href="../center/student_list.php?group_by=<?php echo $groupBy; ?>" class="btn" style="background: #64748b;">Back to List</a>
    </div>

    <div class="header">
        <h1>SMVS INAM VITRAN - RANKED STUDENT LIST</h1>
        <p>CENTER: <?php echo h($center_name); ?> | REPORT DATE: <?php echo date('d M Y'); ?></p>
        <p>GROUPING: <?php echo $groupBy === 'mandal' ? 'Mandal Wise' : 'Standard Wise'; ?></p>
    </div>

    <?php foreach($groupedStudents as $std => $stdStudents): ?>
    <div class="std-section">
        <div class="std-title"><?php echo $groupBy === 'mandal' ? 'Mandal' : 'Standard'; ?>: <?php echo h($std); ?> (<?php echo count($stdStudents); ?> Students)</div>
        <table>
            <thead>
                <tr>
                    <th style="width: 10%;">Rank</th>
                    <th style="width: 45%;">Student Name</th>
                    <th style="width: 25%;"><?php echo $groupBy === 'mandal' ? 'Standard' : 'Mandal Name'; ?></th>
                    <th style="width: 10%;">Percentage</th>
                    <th style="width: 10%;">Assigned</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $counter = 1;
                foreach($stdStudents as $s): ?>
                <tr>
                    <td class="rank-badge">#<?php echo $counter; ?></td>
                    <td><strong><?php echo (count(explode(' ', trim($s['applicant_name']))) >= 3) ? h($s['applicant_name']) : h($s['applicant_name'] . ' ' . ($s['father_name'] ?? '')); ?></strong></td>
                    <td><?php echo $groupBy === 'mandal' ? h($s['standard']) : h($s['mandal_name']); ?></td>
                    <td class="percentage"><?php echo h($s['percentage']); ?>%</td>
                    <td><?php echo h($s['rank']) ?: '-'; ?></td>
                </tr>
                <?php 
                $counter++;
                endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endforeach; ?>

    <div style="margin-top: 50px; text-align: right; font-size: 12px; color: #64748b;">
        <p>Generated by Inam-Vitran System</p>
    </div>
</body>
</html>
