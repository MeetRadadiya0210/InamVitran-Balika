<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
checkAuth(['center']);

$center_id = $_SESSION['center_id'] ?? $_SESSION['user_id'];

// Get filter parameters
$mandal_filter = $_GET['mandal_name'] ?? '';
$standard_filter = $_GET['standard'] ?? '';
$status_filter = $_GET['gift_status'] ?? ''; // 'all', 'distributed', 'pending'

// Fetch stats
// 1. Total Approved Students
$totalStmt = $pdo->prepare("SELECT COUNT(*) FROM forms WHERE center_id = ? AND status = 'approved' AND is_archived = 0");
$totalStmt->execute([$center_id]);
$total_approved = $totalStmt->fetchColumn();

// 2. Total Distributed
$distStmt = $pdo->prepare("SELECT COUNT(*) FROM forms WHERE center_id = ? AND status = 'approved' AND gift_distributed = 1 AND is_archived = 0");
$distStmt->execute([$center_id]);
$total_distributed = $distStmt->fetchColumn();

// 3. Pending
$total_pending = $total_approved - $total_distributed;

// Fetch unique Mandals for the dropdown filter
$mandalStmt = $pdo->prepare("SELECT DISTINCT mandal_name FROM forms WHERE center_id = ? AND status = 'approved' AND is_archived = 0 AND mandal_name IS NOT NULL AND mandal_name != '' UNION SELECT DISTINCT mandal_name FROM volunteers WHERE center_id = ? AND mandal_name IS NOT NULL AND mandal_name != '' ORDER BY mandal_name ASC");
$mandalStmt->execute([$center_id, $center_id]);
$mandals = $mandalStmt->fetchAll(PDO::FETCH_COLUMN);

// Removed dynamic standard fetch as it's now hardcoded

// Main Query to Fetch Records
$query = "SELECT f.*, v.full_name as dist_volunteer_name, v.mandal_name as vol_mandal 
          FROM forms f 
          LEFT JOIN volunteers v ON f.distributed_by = v.id 
          WHERE f.center_id = ? AND f.status = 'approved' AND f.is_archived = 0";

$params = [$center_id];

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

$query .= " ORDER BY f.gift_distributed DESC, f.distributed_at DESC, (CASE WHEN f.standard = 'Balvatika' THEN 0 WHEN f.standard = 'Junior KG' THEN 1 WHEN f.standard = 'Senior KG' THEN 2 WHEN f.standard LIKE 'Std %' THEN 10 + CAST(SUBSTRING(f.standard, 5) AS UNSIGNED) WHEN f.standard LIKE 'Sem %' THEN 30 + CAST(SUBSTRING(f.standard, 5) AS UNSIGNED) ELSE 99 END) ASC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$records = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Distributed Reports | Center</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=1.2">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .filter-card {
            background: white;
            padding: 1.5rem;
            border-radius: 16px;
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
            border: 1px solid #e2e8f0;
        }
        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.2rem;
            align-items: flex-end;
        }
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        .filter-group label {
            font-weight: 700;
            color: #475569;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .filter-control {
            width: 100%;
            padding: 10px 14px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 0.95rem;
            font-weight: 600;
            color: #1e293b;
            background-color: #f8fafc;
            outline: none;
            transition: all 0.3s;
        }
        .filter-control:focus {
            border-color: var(--primary);
            background-color: white;
        }
        .btn-filter {
            background: var(--primary);
            color: white;
            border: none;
            padding: 11px 24px;
            border-radius: 10px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 0.95rem;
        }
        .btn-filter:hover {
            transform: translateY(-1px);
            opacity: 0.9;
        }
        .btn-reset {
            background: #e2e8f0;
            color: #475569;
            border: none;
            padding: 11px 24px;
            border-radius: 10px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 0.95rem;
        }
        .btn-reset:hover {
            background: #cbd5e1;
        }
        .badge {
            padding: 6px 12px;
            border-radius: 9999px;
            font-size: 0.8rem;
            font-weight: 700;
            display: inline-block;
        }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-amber { background: #fef3c7; color: #92400e; }
        
        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: var(--shadow);
            border: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 1.2rem;
        }
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
        }
        .stat-info { display: flex; flex-direction: column; }
        .stat-info span { color: #64748b; font-size: 0.85rem; font-weight: 600; }
        .stat-info strong { font-size: 1.6rem; color: #1e293b; font-weight: 800; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/center_sidebar.php'; ?>

        <div class="main-content">
            <header>
                <div>
                    <h1>Gift Distribution Reports</h1>
                    <p style="color: #64748b;">Detailed overview of students and physical gift distribution status.</p>
                </div>
                <div style="display: flex; gap: 10px;">
                    <a href="../api/export_dist_pdf.php?mandal_name=<?php echo urlencode($mandal_filter); ?>&standard=<?php echo urlencode($standard_filter); ?>&gift_status=<?php echo urlencode($status_filter); ?>" target="_blank" class="btn" style="background: #ef4444; color: white; display: inline-flex; align-items: center; gap: 8px; font-weight: 700; border-radius: 10px;">
                        <i class="fas fa-file-pdf"></i> Export PDF Report
                    </a>
                </div>
            </header>

            <!-- Stats Overview -->
            <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
                <div class="stat-card">
                    <div class="stat-icon" style="background: #e0f2fe; color: #0284c7;">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <div class="stat-info">
                        <span>Approved Students</span>
                        <strong><?php echo $total_approved; ?></strong>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background: #dcfce7; color: #166534;">
                        <i class="fas fa-gift"></i>
                    </div>
                    <div class="stat-info">
                        <span>Gifts Distributed</span>
                        <strong><?php echo $total_distributed; ?></strong>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background: #fef3c7; color: #b45309;">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <span>Pending Distribution</span>
                        <strong><?php echo $total_pending; ?></strong>
                    </div>
                </div>
            </div>

            <!-- Filters Section -->
            <div class="filter-card">
                <form method="GET" action="">
                    <div class="filter-grid">
                        <!-- Mandal Filter (Balmandal) -->
                        <div class="filter-group">
                            <label><i class="fas fa-place-of-worship"></i> Balmandal Wise</label>
                            <select name="mandal_name" class="filter-control">
                                <option value="">-- All Mandals --</option>
                                <?php foreach($mandals as $m): ?>
                                    <option value="<?php echo h($m); ?>" <?php echo $mandal_filter === $m ? 'selected' : ''; ?>>
                                        <?php echo h($m); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Standard Filter -->
                        <div class="filter-group">
                            <label><i class="fas fa-graduation-cap"></i> Standard</label>
                            <select name="standard" class="filter-control">
                                <option value="">-- All Standards --</option>
                                <optgroup label="Pre-Primary">
                                    <option value="Balvatika" <?php echo $standard_filter === 'Balvatika' ? 'selected' : ''; ?>>Balvatika</option>
                                    <option value="Junior KG" <?php echo $standard_filter === 'Junior KG' ? 'selected' : ''; ?>>Junior KG</option>
                                    <option value="Senior KG" <?php echo $standard_filter === 'Senior KG' ? 'selected' : ''; ?>>Senior KG</option>
                                </optgroup>
                                <optgroup label="School">
                                    <?php for($i=1; $i<=12; $i++): ?>
                                        <option value="Std <?php echo $i; ?>" <?php echo $standard_filter === "Std $i" ? 'selected' : ''; ?>>Std <?php echo $i; ?></option>
                                    <?php endfor; ?>
                                </optgroup>
                                <optgroup label="College">
                                    <?php for($i=1; $i<=8; $i++): ?>
                                        <option value="Sem <?php echo $i; ?>" <?php echo $standard_filter === "Sem $i" ? 'selected' : ''; ?>>Sem <?php echo $i; ?></option>
                                    <?php endfor; ?>
                                </optgroup>
                            </select>
                        </div>

                        <!-- Status Filter -->
                        <div class="filter-group">
                            <label><i class="fas fa-info-circle"></i> Gift Status</label>
                            <select name="gift_status" class="filter-control">
                                <option value="">-- All Status --</option>
                                <option value="distributed" <?php echo $status_filter === 'distributed' ? 'selected' : ''; ?>>Distributed</option>
                                <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            </select>
                        </div>

                        <!-- Buttons Group -->
                        <div style="display: flex; gap: 10px; width: 100%;">
                            <button type="submit" class="btn-filter" style="flex: 1;">
                                <i class="fas fa-filter"></i> Apply
                            </button>
                            <a href="distributed_reports.php" class="btn-reset" style="text-decoration: none;">
                                <i class="fas fa-sync-alt"></i> Reset
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Detailed Table Section -->
            <div class="table-container">
                <div style="padding: 1.5rem 2rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                    <h3 style="font-weight: 700; margin: 0; color: var(--primary);">Distribution Audit Records</h3>
                    <span style="font-size: 0.85rem; font-weight: 700; color: #64748b;">Showing <?php echo count($records); ?> students</span>
                </div>
                <div style="overflow-x: auto;">
                    <table class="data-table" style="box-shadow: none; border-radius: 0;">
                        <thead>
                            <tr>
                                <th>Student Name</th>
                                <th>Mandal Name</th>
                                <th>Std</th>
                                <th>Token Number</th>
                                <th>Gift Status</th>
                                <th>Distributed By</th>
                                <th>Distribution Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($records)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 3rem; color: #64748b;">
                                    <i class="fas fa-folder-open" style="font-size: 2.5rem; color: #cbd5e1; margin-bottom: 1rem;"></i>
                                    <p style="font-weight: 600; margin: 0;">No matching records found.</p>
                                </td>
                            </tr>
                            <?php else: ?>
                                <?php foreach($records as $r): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo (count(explode(' ', trim($r['applicant_name']))) >= 3) ? h($r['applicant_name']) : h($r['applicant_name'] . ' ' . ($r['father_name'] ?? '')); ?></strong>
                                    </td>
                                    <td>
                                        <span style="font-weight: 600; color: var(--primary);"><?php echo h($r['mandal_name']); ?></span>
                                    </td>
                                    <td style="font-weight: 700; color: #475569;">
                                        <?php echo h($r['standard']); ?>
                                    </td>
                                    <td style="font-family: monospace; font-size: 1rem; font-weight: 700; color: #0284c7;">
                                        <?php echo h($r['token_number']) ?: '<span style="color:#94a3b8; font-family: sans-serif; font-size:0.8rem; font-weight:500;">Not Gen</span>'; ?>
                                    </td>
                                    <td>
                                        <?php if ($r['gift_distributed'] == 1): ?>
                                            <span class="badge badge-success"><i class="fas fa-check-circle"></i> Distributed</span>
                                        <?php else: ?>
                                            <span class="badge badge-amber"><i class="fas fa-clock"></i> Pending</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-weight: 600; color: #475569;">
                                        <?php 
                                        if (!empty($r['dist_volunteer_name'])) {
                                            echo h($r['dist_volunteer_name']);
                                            if (!empty($r['vol_mandal'])) {
                                                echo ' <span style="font-size:0.8rem; color:#64748b; font-weight:500;">(' . h($r['vol_mandal']) . ')</span>';
                                            }
                                        } else {
                                            echo '<span style="color:#94a3b8; font-weight:500;">N/A</span>';
                                        }
                                        ?>
                                    </td>
                                    <td style="font-weight: 600; color: #64748b; font-size: 0.85rem;">
                                        <?php echo $r['distributed_at'] ? date('d M Y h:i A', strtotime($r['distributed_at'])) : '<span style="color:#94a3b8; font-weight:500;">N/A</span>'; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>


        </div>
    </div>
</body>
</html>
