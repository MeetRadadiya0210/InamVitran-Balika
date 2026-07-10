<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
checkAuth(['admin', 'center']);

$center_id = $_SESSION['center_id'] ?? $_SESSION['user_id'];
$role = $_SESSION['role'];

// Fetch data
$center_id_filter = $_GET['center_id'] ?? null;
$mandal_filter = $_GET['mandal_name'] ?? '';
$standard_filter = $_GET['standard'] ?? '';
$status_filter = $_GET['status'] ?? '';

$query = "SELECT f.*, c.center_name, v.full_name as volunteer_name 
          FROM forms f 
          LEFT JOIN centers c ON f.center_id = c.id 
          LEFT JOIN volunteers v ON f.volunteer_id = v.id 
          WHERE f.is_archived = 0";
$params = [];

if ($role == 'center') {
    $query .= " AND f.center_id = ?";
    $params[] = $center_id;
} else {
    if ($center_id_filter) {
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
    $query .= " AND (f.status = 'rejected' OR (f.status = 'pending' AND f.resubmit_count > 0))";
}

$query .= " ORDER BY f.mandal_name ASC, f.created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group by Mandal
$groupedData = [];
foreach($data as $row) {
    $mandal = $row['mandal_name'] ?: 'No Mandal';
    $groupedData[$mandal][] = $row;
}
$center_name = !empty($data) ? ($data[0]['center_name'] ?? 'All Centers') : ($role == 'center' ? $_SESSION['full_name'] : 'All Centers');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>PDF Export | Inam Vitran</title>
    <style>
        :root {
            --primary: #f59e0b;
            --primary-dark: #d97706;
            --secondary: #1e293b;
            --bg: #f8fafc;
            --surface: #ffffff;
            --text: #334155;
            --border: #e2e8f0;
        }
        @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800&family=Inter:wght@400;500;600&display=swap');
        
        body { font-family: 'Inter', sans-serif; padding: 20px; color: var(--text); background: var(--bg); margin: 0; }
        
        /* Attractive Header */
        .report-header {
            background: var(--surface);
            border-radius: 16px;
            padding: 30px;
            text-align: center;
            box-shadow: 0 10px 25px rgba(0,0,0,0.05);
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
            border: 1px solid var(--border);
        }
        .report-header::before {
            content: '';
            position: absolute;
            top: 0; left: 0; width: 100%; height: 8px;
            background: linear-gradient(90deg, var(--primary), #ef4444);
        }
        .report-title {
            font-family: 'Outfit', sans-serif;
            font-size: 2.2rem;
            font-weight: 800;
            color: var(--secondary);
            margin: 0 0 10px 0;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        .report-meta {
            font-size: 1.1rem;
            font-weight: 600;
            color: #64748b;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }
        .report-meta span.divider { color: var(--border); }
        .mandal-badge {
            background: #fffbeb;
            color: var(--primary-dark);
            padding: 4px 12px;
            border-radius: 20px;
            font-weight: 700;
            border: 1px solid #fde68a;
        }
        
        /* Table Styles */
        .mandal-section { margin-bottom: 40px; page-break-inside: avoid; }
        .mandal-header {
            font-family: 'Outfit', sans-serif;
            font-size: 1.4rem;
            font-weight: 700;
            background: var(--secondary);
            color: white;
            padding: 12px 20px;
            border-radius: 12px 12px 0 0;
            margin: 0;
            display: flex;
            justify-content: space-between;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: var(--surface);
            box-shadow: 0 4px 6px rgba(0,0,0,0.02);
            border-radius: 0 0 12px 12px;
            overflow: hidden;
        }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid var(--border); }
        th {
            background-color: #f1f5f9;
            font-weight: 700;
            color: var(--secondary);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        td { font-size: 0.95rem; font-weight: 500; }
        tr:last-child td { border-bottom: none; }
        tr:nth-child(even) { background-color: #f8fafc; }
        
        .status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 700;
            text-align: center;
            min-width: 70px;
        }
        .status-approved { background: #dcfce7; color: #166534; }
        .status-rejected { background: #fee2e2; color: #991b1b; }
        .status-pending { background: #fef3c7; color: #b45309; }
        
        /* Print Controls */
        .no-print {
            position: sticky;
            top: 20px;
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            margin-bottom: 30px;
            z-index: 100;
        }
        .btn {
            font-family: 'Outfit', sans-serif;
            padding: 12px 24px;
            background: linear-gradient(135deg, var(--primary), #ef4444);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 700;
            font-size: 1rem;
            box-shadow: 0 4px 15px rgba(245, 158, 11, 0.3);
            transition: transform 0.2s;
        }
        .btn:hover { transform: translateY(-2px); }
        .btn-secondary {
            background: var(--surface);
            color: var(--text);
            border: 1px solid var(--border);
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        
        @media print {
            .no-print { display: none; }
            body { padding: 0; background: white; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .report-header { border: none; box-shadow: none; margin-bottom: 20px; padding: 10px 0; }
            table { box-shadow: none; border: 1px solid var(--border); border-radius: 0; }
            .mandal-header { border-radius: 0; padding: 8px 15px; }
            th, td { padding: 8px 10px; font-size: 0.8rem; border: 1px solid var(--border); }
            th { font-size: 0.75rem; }
            .status-badge { border: 1px solid currentColor; }
        }
    </style>
</head>
<body onload="window.print()">
    <div class="no-print">
        <a href="javascript:window.history.back()" class="btn btn-secondary">Back</a>
        <button onclick="window.print()" class="btn">Print / Save as PDF</button>
    </div>

    <div class="report-header">
        <h1 class="report-title">SMVS INAM VITRAN 2026</h1>
        <div class="report-meta">
            <span>CENTER: <?php echo strtoupper(h($center_name)); ?></span>
            <span class="divider">|</span>
            <span>DATE: <?php echo date('d M Y'); ?></span>
            <span class="divider">|</span>
            <span class="mandal-badge">BALIKA MANDAL</span>
        </div>
        <?php if(!empty($mandal_filter) || !empty($standard_filter) || !empty($status_filter)): ?>
            <p style="font-size: 0.9rem; color: #94a3b8; font-weight: 600; margin-top: 15px;">
                Filters Applied: 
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

    <?php if (empty($groupedData)): ?>
        <div style="text-align: center; padding: 50px; background: white; border-radius: 12px; border: 1px solid var(--border);">
            <h3 style="color: #64748b; font-family: 'Outfit';">No forms found for the selected criteria.</h3>
        </div>
    <?php else: ?>
        <?php foreach($groupedData as $mandal => $forms): ?>
            <div class="mandal-section">
                <h2 class="mandal-header">
                    <span>Mandal: <?php echo h($mandal); ?></span>
                    <span style="font-size: 1rem; opacity: 0.9; font-weight: 500;"><?php echo count($forms); ?> Forms</span>
                </h2>
                <table>
                    <thead>
                        <tr>
                            <th style="width: 5%">#</th>
                            <th style="width: 25%">Student Name</th>
                            <th style="width: 10%; text-align: center;">Percentage</th>
                            <th style="width: 15%">Standard</th>
                            <th style="width: 15%">Mobile</th>
                            <th style="width: 10%; text-align: center;">Status</th>
                            <th style="width: 10%">Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $counter = 1; foreach($forms as $row): 
                            $nameParts = explode(' ', trim($row['applicant_name']));
                            $fullName = (count($nameParts) >= 3) ? $row['applicant_name'] : trim($row['applicant_name'] . ' ' . ($row['father_name'] ?? ''));
                        ?>
                        <tr>
                            <td style="color: #64748b; font-weight: 600;"><?php echo $counter++; ?></td>
                            <td><strong style="color: var(--secondary);"><?php echo h($fullName); ?></strong></td>
                            <td style="text-align: center; font-weight: 700; color: var(--primary-dark);"><?php echo h($row['percentage']); ?>%</td>
                            <td><?php echo h($row['standard']); ?></td>
                            <td><?php echo h($row['mobile']); ?></td>
                            <td style="text-align: center;">
                                <?php 
                                $statusClass = 'status-pending';
                                if ($row['status'] === 'approved') $statusClass = 'status-approved';
                                elseif ($row['status'] === 'rejected') $statusClass = 'status-rejected';
                                ?>
                                <span class="status-badge <?php echo $statusClass; ?>">
                                    <?php echo ucfirst(h($row['status'])); ?>
                                </span>
                            </td>
                            <td style="color: #64748b;"><?php echo date('d/m/y', strtotime($row['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
