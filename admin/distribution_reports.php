<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
checkAuth(['admin']);

// Global stats
$total_dist = $pdo->query("SELECT COUNT(*) FROM distribution_records WHERE is_archived = 0")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Global Distribution Reports | Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/admin_sidebar.php'; ?>

        <div class="main-content">
            <?php if (isset($_GET['vol_id'])): 
                // Level 3: Distribution List by Volunteer
                $v_id = $_GET['vol_id'];
                $v = $pdo->prepare("SELECT full_name, center_id FROM volunteers WHERE id = ?");
                $v->execute([$v_id]);
                $vol = $v->fetch();
                
                $stmt = $pdo->prepare("SELECT dr.*, f.applicant_name FROM distribution_records dr JOIN forms f ON dr.form_id = f.id WHERE dr.volunteer_id = ? AND dr.is_archived = 0 ORDER BY dr.created_at DESC");
                $stmt->execute([$v_id]);
                $records = $stmt->fetchAll();
            ?>
                <header>
                    <h1>Distributions by <?php echo h($vol['full_name']); ?></h1>
                    <a href="?center_id=<?php echo $vol['center_id']; ?>" class="btn" style="background: #e2e8f0;">Back to Center</a>
                </header>
                <div class="table-container">
                    <table class="data-table">
                        <thead><tr><th>Applicant Name</th><th>Item Distributed</th><th>Status</th><th>Date</th></tr></thead>
                        <tbody>
                            <?php foreach($records as $r): ?>
                            <tr>
                                <td><strong><?php echo h($r['applicant_name']); ?></strong></td>
                                <td><?php echo h($r['item_name']); ?></td>
                                <td><span class="badge badge-success"><?php echo h($r['status']); ?></span></td>
                                <td><?php echo date('d M Y', strtotime($r['created_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif (isset($_GET['center_id'])): 
                // Level 2: Dist. Volunteers in Center
                $c_id = $_GET['center_id'];
                $c_name = $pdo->prepare("SELECT center_name FROM centers WHERE id = ?");
                $c_name->execute([$c_id]);
                $center_name = $c_name->fetchColumn();
                
                $stmt = $pdo->prepare("SELECT v.*, (SELECT COUNT(*) FROM distribution_records WHERE volunteer_id = v.id AND is_archived = 0) as dist_count FROM volunteers v WHERE center_id = ? AND dept_id = 2");
                $stmt->execute([$c_id]);
                $volunteers = $stmt->fetchAll();
            ?>
                <header>
                    <h1>Dist. Volunteers at <?php echo h($center_name); ?></h1>
                    <div style="display: flex; gap: 10px;">
                        <a href="../api/export_dist_pdf.php?center_id=<?php echo $c_id; ?>" target="_blank" class="btn" style="background: #ef4444; color: white;"><i class="fas fa-file-pdf"></i> Center PDF</a>
                        <a href="../api/export_distribution.php?center_id=<?php echo $c_id; ?>" class="btn btn-primary"><i class="fas fa-file-excel"></i> Export Center Dist.</a>
                        <a href="distribution_reports.php" class="btn" style="background: #e2e8f0;">Back to Centers</a>
                    </div>
                </header>
                <div class="table-container">
                    <table class="data-table">
                        <thead><tr><th>Volunteer Name</th><th>Mandal</th><th>Items Distributed</th><th>Action</th></tr></thead>
                        <tbody>
                            <?php foreach($volunteers as $v): ?>
                            <tr>
                                <td><strong><?php echo h($v['full_name']); ?></strong></td>
                                <td><span style="font-weight: 700; color: var(--primary);"><?php echo h($v['mandal_name'] ?: 'N/A'); ?></span></td>
                                <td style="font-weight: 700; color: var(--primary);"><?php echo $v['dist_count']; ?></td>
                                <td><a href="?vol_id=<?php echo $v['id']; ?>" class="btn btn-primary" style="padding: 5px 15px; font-size: 0.8rem;">View Distribution</a></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php else: 
                // Level 1: All Centers
                $centers = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM distribution_records WHERE center_id = c.id AND is_archived = 0) as dist_count FROM centers c")->fetchAll();
                $all_centers_list = $pdo->query("SELECT id, center_name FROM centers ORDER BY center_name ASC")->fetchAll();
                $all_mandals_list = $pdo->query("SELECT DISTINCT mandal_name FROM forms WHERE mandal_name IS NOT NULL AND mandal_name != '' AND is_archived = 0 UNION SELECT DISTINCT mandal_name FROM volunteers WHERE mandal_name IS NOT NULL AND mandal_name != '' ORDER BY mandal_name ASC")->fetchAll(PDO::FETCH_COLUMN);
                $mandal_mappings = $pdo->query("SELECT DISTINCT center_id, mandal_name FROM forms WHERE mandal_name IS NOT NULL AND mandal_name != '' AND is_archived = 0 UNION SELECT DISTINCT center_id, mandal_name FROM volunteers WHERE mandal_name IS NOT NULL AND mandal_name != '' ORDER BY mandal_name ASC")->fetchAll(PDO::FETCH_ASSOC);
                
                // Live feed: Get 50 most recent physical distributions registered
                $recentDists = $pdo->query("SELECT f.*, v.full_name as vol_name, c.center_name FROM forms f LEFT JOIN volunteers v ON f.distributed_by = v.id LEFT JOIN centers c ON f.center_id = c.id WHERE f.gift_distributed = 1 AND f.is_archived = 0 ORDER BY f.distributed_at DESC LIMIT 50")->fetchAll();
            ?>
                <header>
                    <h1>Global Distribution Reports</h1>
                </header>
                <div class="table-container">
                    <div class="table-header"><h3>Center Distribution Performance</h3></div>
                    <table class="data-table">
                        <thead><tr><th>Center Name</th><th>Total Distributed</th><th style="width: 350px;">Action / Center Downloads</th></tr></thead>
                        <tbody>
                            <?php foreach($centers as $c): ?>
                            <tr>
                                <td><strong><?php echo h($c['center_name']); ?></strong></td>
                                <td style="font-weight: 700; color: var(--primary);"><?php echo $c['dist_count']; ?></td>
                                <td>
                                    <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                                        <a href="?center_id=<?php echo $c['id']; ?>" class="btn btn-primary" style="padding: 6px 14px; font-size: 0.8rem; font-weight: 700;"><i class="fas fa-eye"></i> View</a>
                                        <a href="../api/export_dist_pdf.php?center_id=<?php echo $c['id']; ?>" target="_blank" class="btn" style="padding: 6px 14px; font-size: 0.8rem; background: #ef4444; color: white; font-weight: 700;"><i class="fas fa-file-pdf"></i> Center PDF</a>
                                        <a href="../api/export_distribution.php?center_id=<?php echo $c['id']; ?>" class="btn" style="padding: 6px 14px; font-size: 0.8rem; background: #10b981; color: white; font-weight: 700;"><i class="fas fa-file-excel"></i> Center Excel</a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Live Global Gift Handover Feed -->
                <div class="table-container" style="margin-top: 2.5rem; overflow-x: auto;">
                    <div class="table-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; border-bottom: 1px solid #e2e8f0; padding-bottom: 15px;">
                        <div>
                            <h3 style="font-family: 'Outfit'; font-weight: 800; color: var(--success); margin: 0; display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-satellite-dish" style="color: #10b981; animation: pulse 1.5s infinite;"></i> Real-Time Gift Handover Monitoring Feed
                            </h3>
                            <p style="font-size: 0.8rem; color: #64748b; margin: 4px 0 0 0;">Inspect even the smallest detail of gifts physically distributed across all centers instantly.</p>
                        </div>
                        <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                            <input type="text" id="liveSearchInput" placeholder="Quick search Student / Token / Volunteer..." style="padding: 10px 14px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 0.85rem; width: 250px; font-family: 'Inter';" onkeyup="filterLiveFeed()">
                            
                            <select id="liveCenterFilter" style="padding: 10px 14px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 0.85rem; font-family: 'Inter';" onchange="updateMandalOptions(); filterLiveFeed()">
                                <option value="">Center (All)</option>
                                <?php foreach($all_centers_list as $cl): ?>
                                    <option value="<?php echo h($cl['id']); ?>"><?php echo h($cl['center_name']); ?></option>
                                <?php endforeach; ?>
                            </select>

                            <select id="liveMandalFilter" style="padding: 10px 14px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 0.85rem; font-family: 'Inter';" onchange="filterLiveFeed()">
                                <option value="">Mandal (All)</option>
                                <?php foreach($all_mandals_list as $ml): ?>
                                    <option value="<?php echo h(strtolower($ml)); ?>"><?php echo h($ml); ?></option>
                                <?php endforeach; ?>
                            </select>

                            <select id="liveStandardFilter" style="padding: 10px 14px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 0.85rem; font-family: 'Inter';" onchange="filterLiveFeed()">
                                <option value="">Standard (All)</option>
                                <?php for($i=1; $i<=12; $i++): ?>
                                    <option value="Std <?php echo $i; ?>">Standard <?php echo $i; ?></option>
                                <?php endfor; ?>
                                <?php for($s=1; $s<=8; $s++): ?>
                                    <option value="Sem <?php echo $s; ?>">College Sem <?php echo $s; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    <table class="data-table" id="liveFeedTable">
                        <thead>
                            <tr>
                                <th>Balika Name</th>
                                <th>Token Number</th>
                                <th>Center Name</th>
                                <th>Distributed By (Volunteer)</th>
                                <th>Std / Class</th>
                                <th>Handover Date/Time</th>
                                <th>Gift Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(empty($recentDists)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; color: #64748b; padding: 2rem;">No gifts distributed yet.</td>
                            </tr>
                            <?php else: ?>
                                <?php foreach($recentDists as $rd): ?>
                                <tr class="feed-row" data-name="<?php echo strtolower(h($rd['applicant_name'] . ' ' . $rd['vol_name'] . ' ' . $rd['token_number'])); ?>" data-standard="<?php echo strtolower(h($rd['standard'])); ?>" data-center-id="<?php echo h($rd['center_id']); ?>" data-mandal-name="<?php echo strtolower(h($rd['mandal_name'])); ?>">
                                    <td>
                                        <strong><?php echo h($rd['applicant_name']); ?></strong>
                                        <div style="font-size: 0.75rem; color: #94a3b8; margin-top: 2px;">Mobile: <?php echo h($rd['mobile']); ?></div>
                                    </td>
                                    <td>
                                        <span style="font-family:'Outfit'; font-weight:700; color:var(--primary); background:var(--primary-light); padding:4px 10px; border-radius:6px; border:1px solid var(--primary-border);">
                                            <?php echo h($rd['token_number']); ?>
                                        </span>
                                    </td>
                                    <td><span style="font-weight: 700; color: #475569;"><?php echo h($rd['center_name']); ?></span></td>
                                    <td><span style="font-weight: 600; color: var(--success);"><i class="fas fa-hand-holding-heart"></i> <?php echo h($rd['vol_name'] ?: 'System'); ?></span></td>
                                    <td>
                                        <span class="badge" style="background:#f1f5f9; color:#475569; font-weight:700;">
                                            <?php echo (strpos($rd['standard'], 'College Sem') !== false) ? h($rd['standard']) : 'Std ' . h($rd['standard']); ?>
                                        </span>
                                    </td>
                                    <td><span style="font-size:0.8rem; color:#64748b; font-weight: 600;"><?php echo date('d M Y, H:i', strtotime($rd['distributed_at'])); ?></span></td>
                                    <td>
                                        <span class="badge badge-success"><i class="fas fa-check-circle"></i> COMPLETED</span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <style>
                @keyframes pulse {
                    0% { transform: scale(1); opacity: 1; }
                    50% { transform: scale(1.1); opacity: 0.4; }
                    100% { transform: scale(1); opacity: 1; }
                }
                </style>

                <script>
                const mandalMappings = <?php echo json_encode($mandal_mappings); ?>;
                const allMandals = <?php echo json_encode($all_mandals_list); ?>;

                function updateMandalOptions() {
                    const centerVal = document.getElementById('liveCenterFilter').value;
                    const mandalSelect = document.getElementById('liveMandalFilter');
                    const currentMandalVal = mandalSelect.value;
                    
                    // Clear options except first
                    mandalSelect.innerHTML = '<option value="">Mandal (All)</option>';
                    
                    let filteredMandals = [];
                    if (centerVal === '') {
                        filteredMandals = allMandals;
                    } else {
                        filteredMandals = mandalMappings
                            .filter(m => String(m.center_id) === String(centerVal))
                            .map(m => m.mandal_name);
                    }
                    
                    // Remove duplicates
                    const uniqueMandals = [...new Set(filteredMandals)];
                    
                    uniqueMandals.forEach(m => {
                        const opt = document.createElement('option');
                        opt.value = m.toLowerCase();
                        opt.textContent = m;
                        if (m.toLowerCase() === currentMandalVal.toLowerCase()) {
                            opt.selected = true;
                        }
                        mandalSelect.appendChild(opt);
                    });
                }

                function filterLiveFeed() {
                    const searchVal = document.getElementById('liveSearchInput').value.toLowerCase();
                    const centerVal = document.getElementById('liveCenterFilter').value;
                    const mandalVal = document.getElementById('liveMandalFilter').value.toLowerCase();
                    const stdVal = document.getElementById('liveStandardFilter').value.toLowerCase().replace('std ', '').replace('sem ', 'college sem ');
                    const rows = document.querySelectorAll('.feed-row');
                    
                    rows.forEach(row => {
                        const name = row.getAttribute('data-name');
                        const standard = row.getAttribute('data-standard');
                        const centerId = row.getAttribute('data-center-id');
                        const mandalName = row.getAttribute('data-mandal-name');
                        
                        const matchesSearch = name.includes(searchVal);
                        const matchesStd = stdVal === '' || standard === stdVal;
                        const matchesCenter = centerVal === '' || centerId === centerVal;
                        const matchesMandal = mandalVal === '' || mandalName === mandalVal;
                        
                        if (matchesSearch && matchesStd && matchesCenter && matchesMandal) {
                            row.style.display = '';
                        } else {
                            row.style.display = 'none';
                        }
                    });
                }
                </script>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
