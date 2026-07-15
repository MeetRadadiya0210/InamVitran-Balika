<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
checkAuth(['center']);

$center_id = $_SESSION['center_id'] ?? $_SESSION['user_id'];

$groupBy = $_GET['group_by'] ?? 'std';

if ($groupBy === 'mandal') {
    $query = "SELECT * FROM forms WHERE center_id = ? AND status = 'approved' AND is_archived = 0 ORDER BY mandal_name ASC, (CASE WHEN standard = 'Balvatika' THEN 0 WHEN standard = 'Junior KG' THEN 1 WHEN standard = 'Senior KG' THEN 2 WHEN standard LIKE 'Std %' THEN 10 + CAST(SUBSTRING(standard, 5) AS UNSIGNED) WHEN standard LIKE 'Sem %' THEN 30 + CAST(SUBSTRING(standard, 5) AS UNSIGNED) ELSE 99 END) ASC, (CASE WHEN CAST(NULLIF(TRIM(percentage), '') AS DECIMAL(10,2)) <= 10 THEN CAST(NULLIF(TRIM(percentage), '') AS DECIMAL(10,2)) * 10 ELSE CAST(NULLIF(TRIM(percentage), '') AS DECIMAL(10,2)) END) DESC";
} else {
    $query = "SELECT * FROM forms WHERE center_id = ? AND status = 'approved' AND is_archived = 0 ORDER BY (CASE WHEN standard = 'Balvatika' THEN 0 WHEN standard = 'Junior KG' THEN 1 WHEN standard = 'Senior KG' THEN 2 WHEN standard LIKE 'Std %' THEN 10 + CAST(SUBSTRING(standard, 5) AS UNSIGNED) WHEN standard LIKE 'Sem %' THEN 30 + CAST(SUBSTRING(standard, 5) AS UNSIGNED) ELSE 99 END) ASC, (CASE WHEN CAST(NULLIF(TRIM(percentage), '') AS DECIMAL(10,2)) <= 10 THEN CAST(NULLIF(TRIM(percentage), '') AS DECIMAL(10,2)) * 10 ELSE CAST(NULLIF(TRIM(percentage), '') AS DECIMAL(10,2)) END) DESC";
}
$stmt = $pdo->prepare($query);
$stmt->execute([$center_id]);
$students = $stmt->fetchAll();

// Group by standard or mandal
$groupedStudents = [];
foreach($students as $s) {
    $key = ($groupBy === 'mandal') ? trim($s['mandal_name'] ?: 'No Mandal') : trim($s['standard']);
    
    // Standardize casing to prevent duplicate sections (e.g. 'Balvatika ' vs 'Balvatika')
    $key = ucwords(strtolower($key));
    
    $groupedStudents[$key][] = $s;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ranked Balika List | Center</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=1.1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .std-section { margin-bottom: 3rem; background: white; border-radius: 16px; overflow-x: auto; box-shadow: var(--shadow); border: 1px solid #e2e8f0; }
        .std-header { background: var(--dark); color: white; padding: 15px 25px; display: flex; justify-content: space-between; align-items: center; }
        .std-header h2 { font-family: 'Outfit'; font-size: 1.2rem; margin: 0; }
        
        .rank-medal { width: 22px; height: 22px; display: inline-flex; align-items: center; justify-content: center; border-radius: 50%; font-size: 0.65rem; font-weight: 800; color: white; margin-right: 8px; }
        .rank-1 { background: linear-gradient(135deg, #ffd700, #b8860b); }
        .rank-2 { background: linear-gradient(135deg, #c0c0c0, #708090); }
        .rank-3 { background: linear-gradient(135deg, #cd7f32, #8b4513); }
        
        /* Premium CSS enhancements for student list buttons */
        .group-toggle-btn {
            padding: 8px 16px;
            font-size: 0.9rem;
            font-weight: 700;
            border-radius: 8px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
        }
        .group-toggle-btn.active {
            background: var(--primary);
            color: white;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
        }
        .group-toggle-btn:not(.active) {
            background: transparent;
            color: #64748b;
        }
        .group-toggle-btn:not(.active):hover {
            background: #cbd5e1;
            color: #1e293b;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/center_sidebar.php'; ?>

        <div class="main-content">
            <header>
                <div>
                    <h1>Ranked Balika List <span style="font-size: 1.4rem; color: var(--primary); font-weight: 600;">| <?php echo h($_SESSION['full_name']); ?></span></h1>
                    <p style="color: #64748b;">Overview of approved students grouped by <?php echo $groupBy === 'mandal' ? 'Mandal' : 'Standard'; ?> and ranked by performance.</p>
                </div>
                <div style="display: flex; align-items: center; gap: 15px;">
                    <a href="../api/export_ranked_pdf.php?group_by=<?php echo $groupBy; ?>" target="_blank" class="btn" style="background: #ef4444; color: white; padding: 10px 20px; font-weight: 700; display: inline-flex; align-items: center; gap: 8px; border-radius: 12px; text-decoration: none; font-size: 0.9rem;">
                        <i class="fas fa-file-pdf"></i> Download PDF Report
                    </a>
                </div>
            </header>

            <!-- Grouping Segmented Control -->
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; background: white; padding: 12px 20px; border-radius: 16px; box-shadow: var(--shadow); border: 1px solid #e2e8f0; flex-wrap: wrap; gap: 15px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span style="font-weight: 700; color: #475569; font-size: 0.95rem;"><i class="fas fa-filter"></i> Group View:</span>
                    <div style="display: flex; background: #f1f5f9; padding: 4px; border-radius: 10px; border: 1px solid #cbd5e1;">
                        <a href="?group_by=std" class="group-toggle-btn <?php echo $groupBy === 'std' ? 'active' : ''; ?>">
                            <i class="fas fa-graduation-cap"></i> Std Wise
                        </a>
                        <a href="?group_by=mandal" class="group-toggle-btn <?php echo $groupBy === 'mandal' ? 'active' : ''; ?>">
                            <i class="fas fa-users"></i> Mandal Wise
                        </a>
                    </div>
                </div>
                
                <!-- Quick Search Input -->
                <div style="position: relative; max-width: 300px; width: 100%;">
                    <input type="text" id="quickSearchInput" onkeyup="filterStudents()" placeholder="Quick Search Student..." style="width: 100%; padding: 10px 15px 10px 38px; border-radius: 10px; border: 1px solid #cbd5e1; font-size: 0.9rem; font-family: 'Inter', sans-serif;">
                    <i class="fas fa-search" style="position: absolute; left: 14px; top: 13px; color: #94a3b8; font-size: 0.9rem;"></i>
                </div>
            </div>

            <?php if (empty($groupedStudents)): ?>
                <div class="stat-card" style="text-align: center; padding: 5rem;">
                    <i class="fas fa-user-graduate" style="font-size: 4rem; color: #cbd5e1; margin-bottom: 2rem;"></i>
                    <h2>No Approved Balikas</h2>
                    <p style="color: var(--secondary);">Once applications are approved, they will appear here.</p>
                </div>
            <?php else: ?>
                <?php foreach($groupedStudents as $std => $stdStudents): ?>
                <div class="std-section">
                    <div class="std-header">
                        <h2><?php echo $groupBy === 'mandal' ? 'Mandal' : 'Standard'; ?>: <?php echo h($std); ?></h2>
                        <span style="font-size: 0.85rem; opacity: 0.8;"><?php echo count($stdStudents); ?> Balikas</span>
                    </div>
                    <table class="data-table" style="box-shadow: none; border-radius: 0;">
                        <thead>
                            <tr>
                                <th style="width: 5%; text-align: center;">#</th>
                                <th style="width: 35%;">Balika Name</th>
                                <th><?php echo $groupBy === 'mandal' ? 'Standard' : 'Mandal'; ?></th>
                                <th>% / CGPA</th>
                                <th>Assigned Rank</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $counter = 1;
                            foreach($stdStudents as $s): ?>
                            <tr>
                                <td style="text-align: center; font-weight: 600; color: #64748b;"><?php echo $counter; ?></td>
                                <td>
                                    <?php if($groupBy === 'std' && $counter <= 3): ?>
                                        <span class="rank-medal rank-<?php echo $counter; ?>"><?php echo $counter; ?></span>
                                    <?php endif; ?>
                                    <strong><?php echo (count(explode(' ', trim($s['applicant_name']))) >= 3) ? h($s['applicant_name']) : h($s['applicant_name'] . ' ' . ($s['father_name'] ?? '')); ?></strong>
                                </td>
                                <td>
                                    <span style="font-weight: 600; color: var(--primary);">
                                        <?php echo $groupBy === 'mandal' ? h($s['standard']) : h($s['mandal_name']); ?>
                                    </span>
                                </td>
                                <td style="font-weight: 800; color: #2563eb;"><?php echo h((is_numeric($s['percentage']) && $s['percentage'] > 0 && $s['percentage'] <= 10) ? ((float)$s['percentage'] * 10) : $s['percentage']); ?>%</td>
                                <td style="font-weight: 700; color: var(--slate);"><?php echo h($s['rank']) ?: '-'; ?></td>
                            </tr>
                            <?php 
                            $counter++;
                            endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function filterStudents() {
            const query = document.getElementById('quickSearchInput').value.toLowerCase().trim();
            const sections = document.querySelectorAll('.std-section');
            
            sections.forEach(section => {
                const rows = section.querySelectorAll('tbody tr');
                let visibleRows = 0;
                
                rows.forEach(row => {
                    const name = row.querySelector('td strong').innerText.toLowerCase();
                    const groupVal = row.querySelector('td:nth-child(2)').innerText.toLowerCase();
                    
                    if (name.includes(query) || groupVal.includes(query)) {
                        row.style.display = '';
                        visibleRows++;
                    } else {
                        row.style.display = 'none';
                    }
                });
                
                // Hide standard section if no student is matching
                if (visibleRows > 0) {
                    section.style.display = '';
                    const counterBadge = section.querySelector('.std-header span');
                    if (query !== '') {
                        counterBadge.innerText = visibleRows + ' Matching';
                    } else {
                        counterBadge.innerText = rows.length + ' Students';
                    }
                } else {
                    section.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>
