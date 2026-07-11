<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
checkAuth(['admin']);

// Global Stats for Admin
$totalCenters = $pdo->query("SELECT COUNT(*) FROM centers")->fetchColumn();
$totalVolunteers = $pdo->query("SELECT COUNT(*) FROM volunteers")->fetchColumn();
$totalForms = $pdo->query("SELECT COUNT(*) FROM forms WHERE is_archived = 0")->fetchColumn();
$approvedForms = $pdo->query("SELECT COUNT(*) FROM forms WHERE status = 'approved' AND is_archived = 0")->fetchColumn();
$pendingForms = $pdo->query("SELECT COUNT(*) FROM forms WHERE status = 'pending' AND is_archived = 0")->fetchColumn();
$totalDistributions = $pdo->query("SELECT COUNT(*) FROM distribution_records WHERE is_archived = 0")->fetchColumn();

// Get settings
$settingQuery = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'attendance_card_toggle'");
$settingQuery->execute();
$attendanceToggle = $settingQuery->fetchColumn();

// Recent Activity from all centers
$recentForms = $pdo->query("SELECT f.*, c.center_name FROM forms f JOIN centers c ON f.center_id = c.id WHERE f.is_archived = 0 ORDER BY f.created_at DESC LIMIT 5")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Command Center | SMVS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/admin_sidebar.php'; ?>

        <div class="main-content">
            <header>
                <div>
                    <h1>Admin Dashboard</h1>
                    <p style="color: #64748b; font-weight: 500;">Overview of all centers and global performance.</p>
                </div>
                <div style="display: flex; gap: 1rem;">
                    <div style="text-align: right;">
                        <div style="font-weight: 700; font-family: 'Outfit';">Master Admin</div>
                        <div style="font-size: 0.8rem; color: var(--primary); font-weight: 600;">Full System Access</div>
                    </div>
                    <div style="width: 48px; height: 48px; background: linear-gradient(135deg, var(--primary), var(--accent)); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: white;">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                </div>
            </header>

            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Centers</h3>
                    <div class="value"><?php echo $totalCenters; ?></div>
                    <div style="margin-top: 10px; font-size: 0.8rem; color: var(--primary); font-weight: 600;">Active Locations</div>
                </div>
                <div class="stat-card">
                    <h3>Global Volunteers</h3>
                    <div class="value"><?php echo $totalVolunteers; ?></div>
                    <div style="margin-top: 10px; font-size: 0.8rem; color: var(--success); font-weight: 600;">Across All Depts</div>
                </div>
                <div class="stat-card">
                    <h3>Total Applications</h3>
                    <div class="value"><?php echo $totalForms; ?></div>
                    <div style="margin-top: 10px; display: flex; gap: 10px; font-size: 0.8rem; font-weight: 600;">
                        <span style="color: var(--success);"><?php echo $approvedForms; ?> Approved</span>
                        <span style="color: var(--primary);"><?php echo $pendingForms; ?> Pending</span>
                    </div>
                </div>
                <div class="stat-card">
                    <h3>Total Distributed</h3>
                    <div class="value"><?php echo $totalDistributions; ?></div>
                    <div style="margin-top: 10px; font-size: 0.8rem; color: var(--warning); font-weight: 600;">Global Records</div>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2.5rem;">
                <div class="table-container">
                    <div class="table-header">
                        <h3>Recent Global Activity</h3>
                        <a href="reports.php" class="btn btn-primary" style="padding: 8px 16px; font-size: 0.8rem;">View All Reports</a>
                    </div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Balika</th>
                                <th>Center</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($recentForms as $rf): ?>
                            <tr>
                                <td><strong><?php echo h($rf['applicant_name']); ?></strong></td>
                                <td><span style="color: var(--primary); font-weight: 600;"><?php echo h($rf['center_name']); ?></span></td>
                                <td><?php echo date('d M Y', strtotime($rf['created_at'])); ?></td>
                                <td>
                                    <span class="badge <?php echo $rf['status'] === 'approved' ? 'badge-success' : ($rf['status'] === 'rejected' ? 'badge-danger' : 'badge-warning'); ?>">
                                        <?php echo strtoupper($rf['status'] ?: 'pending'); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="table-container hide-mobile" style="padding: 2rem;">
                    <h3 style="font-family: 'Outfit'; font-weight: 700; margin-bottom: 1.5rem;">System Health</h3>
                    <div style="margin-bottom: 1.5rem;">
                        <div style="display: flex; justify-content: space-between; font-size: 0.85rem; margin-bottom: 8px;">
                            <span style="font-weight: 600;">Server Status</span>
                            <span style="color: var(--success); font-weight: 700;">Optimal</span>
                        </div>
                        <div style="width: 100%; height: 8px; background: #f1f5f9; border-radius: 4px; overflow: hidden;">
                            <div style="width: 95%; height: 100%; background: var(--success);"></div>
                        </div>
                    </div>

                    <!-- Attendance Card Toggle Controller -->
                    <div style="margin-bottom: 1.5rem; padding: 1.5rem; background: white; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <div style="width: 40px; height: 40px; background: linear-gradient(135deg, var(--primary), var(--accent)); border-radius: 8px; display: flex; align-items: center; justify-content: center; color: white;">
                                    <i class="fas fa-id-card"></i>
                                </div>
                                <div>
                                    <h4 style="margin: 0; font-family: 'Outfit'; font-size: 1rem; color: #1e293b;">Card Generation</h4>
                                    <span style="font-size: 0.75rem; color: #64748b;">Global Attendance</span>
                                </div>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" id="attendanceToggleBtn" <?php echo $attendanceToggle ? 'checked' : ''; ?>>
                                <span class="slider round"></span>
                            </label>
                        </div>
                        <p style="font-size: 0.8rem; color: #64748b; line-height: 1.5; margin: 0;">Enable or disable attendance card downloading across all volunteer and center dashboards.</p>
                    </div>
                    <div>
                        <div style="display: flex; justify-content: space-between; font-size: 0.85rem; margin-bottom: 8px;">
                            <span style="font-weight: 600;">Database Sync</span>
                            <span style="color: var(--primary); font-weight: 700;">Synced</span>
                        </div>
                        <div style="width: 100%; height: 8px; background: #f1f5f9; border-radius: 4px; overflow: hidden;">
                            <div style="width: 100%; height: 100%; background: var(--primary);"></div>
                        </div>
                    </div>
                    <div style="margin-top: 2rem; padding: 1rem; background: #f8fafc; border-radius: 1rem; border: 1px dashed #cbd5e1;">
                        <p style="font-size: 0.8rem; color: #64748b; line-height: 1.5;">Admin Panel is now synced with all centers in real-time.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <style>
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 46px;
            height: 24px;
        }
        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #cbd5e1;
            transition: .4s;
        }
        .slider:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: .4s;
        }
        input:checked + .slider {
            background-color: var(--primary);
        }
        input:focus + .slider {
            box-shadow: 0 0 1px var(--primary);
        }
        input:checked + .slider:before {
            transform: translateX(22px);
        }
        .slider.round {
            border-radius: 24px;
        }
        .slider.round:before {
            border-radius: 50%;
        }
    </style>

    <script>
        document.getElementById('attendanceToggleBtn').addEventListener('change', async function() {
            const isChecked = this.checked ? 1 : 0;
            try {
                const formData = new FormData();
                formData.append('toggle', isChecked);
                
                const res = await fetch('ajax/toggle-setting.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await res.json();
                if(!data.success) {
                    alert('Failed to update settings');
                    this.checked = !isChecked; // revert
                }
            } catch (err) {
                alert('An error occurred');
                this.checked = !isChecked; // revert
            }
        });
    </script>
</body>
</html>
