<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
checkAuth(['center']);

$center_id = $_SESSION['center_id'] ?? $_SESSION['user_id'];

// Stats with department separation
$ffVolunteers = $pdo->prepare("SELECT COUNT(*) FROM volunteers WHERE center_id = ? AND dept_id = 1");
$ffVolunteers->execute([$center_id]);
$ffVCount = $ffVolunteers->fetchColumn();

$distVolunteers = $pdo->prepare("SELECT COUNT(*) FROM volunteers WHERE center_id = ? AND dept_id = 2");
$distVolunteers->execute([$center_id]);
$distVCount = $distVolunteers->fetchColumn();

$formCount = $pdo->prepare("SELECT COUNT(*) FROM forms WHERE center_id = ? AND is_archived = 0");
$formCount->execute([$center_id]);
$fCount = $formCount->fetchColumn();

$approvedForms = $pdo->prepare("SELECT COUNT(*) FROM forms WHERE center_id = ? AND status = 'approved' AND is_archived = 0");
$approvedForms->execute([$center_id]);
$appFCount = $approvedForms->fetchColumn();

$pendingForms = $pdo->prepare("SELECT COUNT(*) FROM forms WHERE center_id = ? AND status = 'pending' AND is_archived = 0");
$pendingForms->execute([$center_id]);
$penFCount = $pendingForms->fetchColumn();

$rejectedForms = $pdo->prepare("SELECT COUNT(*) FROM forms WHERE center_id = ? AND status = 'rejected' AND is_archived = 0");
$rejectedForms->execute([$center_id]);
$rejFCount = $rejectedForms->fetchColumn();

$distRecCount = $pdo->prepare("SELECT COUNT(*) FROM distribution_records WHERE center_id = ? AND is_archived = 0");
$distRecCount->execute([$center_id]);
$dCount = $distRecCount->fetchColumn();

// Fetch settings
$settingsQuery = $pdo->prepare("SELECT allow_volunteer_card_download FROM centers WHERE id = ?");
$settingsQuery->execute([$center_id]);
$allow_volunteer_download = $settingsQuery->fetchColumn();
if ($allow_volunteer_download === false) $allow_volunteer_download = 1;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premium Dashboard | SMVS Center</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/center_sidebar.php'; ?>

        <div class="main-content">
            <header>
                <div>
                    <h1>Center Overview</h1>
                    <p style="color: #64748b; font-weight: 500;">Welcome back! Here's a summary of your center's performance.</p>
                </div>
                <div style="display: flex; gap: 1rem;">
                    <div style="text-align: right;">
                        <div style="font-weight: 700; font-family: 'Outfit';"><?php echo h($_SESSION['full_name']); ?></div>
                        <div style="font-size: 0.8rem; color: var(--primary); font-weight: 600;">Center Administrator</div>
                    </div>
                    <div style="width: 48px; height: 48px; background: linear-gradient(135deg, var(--primary), var(--accent)); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: white; box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);">
                        <i class="fas fa-user-tie"></i>
                    </div>
                </div>
            </header>

            <div class="stats-grid">
                <div class="stat-card">
                    <h3>FF Volunteers</h3>
                    <div class="value"><?php echo $ffVCount; ?></div>
                    <div style="margin-top: 10px; font-size: 0.8rem; color: var(--primary); font-weight: 600;">Form Filling Dept</div>
                </div>
                <div class="stat-card">
                    <h3>Applications</h3>
                    <div class="value"><?php echo $fCount; ?></div>
                    <div style="margin-top: 10px; display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 5px; font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">
                        <div style="color: var(--success);"><i class="fas fa-check"></i> <?php echo $appFCount; ?></div>
                        <div style="color: var(--primary);"><i class="fas fa-clock"></i> <?php echo $penFCount; ?></div>
                        <div style="color: var(--danger);"><i class="fas fa-times"></i> <?php echo $rejFCount; ?></div>
                    </div>
                </div>
                <div class="stat-card">
                    <h3>Dist. Volunteers</h3>
                    <div class="value"><?php echo $distVCount; ?></div>
                    <div style="margin-top: 10px; font-size: 0.8rem; color: var(--accent); font-weight: 600;">Distribution Dept</div>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2.5rem;">
                <div class="table-container">
                    <div class="table-header">
                        <h3>Recent Form Filling Activity</h3>
                        <a href="view_forms.php" class="btn btn-primary" style="padding: 8px 16px; font-size: 0.8rem;">View All Forms</a>
                    </div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Balika Name</th>
                                <th>Standard</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $recentForms = $pdo->prepare("SELECT * FROM forms WHERE center_id = ? ORDER BY created_at DESC LIMIT 5");
                            $recentForms->execute([$center_id]);
                            while($rf = $recentForms->fetch()): ?>
                            <tr>
                                <td><strong><?php echo h($rf['applicant_name']); ?></strong></td>
                                <td><?php echo h($rf['standard']); ?></td>
                                <td>
                                    <span class="badge <?php echo $rf['status'] === 'approved' ? 'badge-success' : ($rf['status'] === 'rejected' ? 'badge-danger' : 'badge-warning'); ?>">
                                        <?php echo strtoupper($rf['status']); ?>
                                    </span>
                                </td>
                                <td><a href="form_filling_reports.php?form_id=<?php echo $rf['id']; ?>" class="btn-text">View</a></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

                <div class="table-container hide-mobile" style="padding: 2rem;">
                    <h3 style="font-family: 'Outfit'; font-weight: 700; margin-bottom: 1.5rem;">Department Health</h3>
                    <div style="margin-bottom: 1.5rem;">
                        <div style="display: flex; justify-content: space-between; font-size: 0.85rem; margin-bottom: 8px;">
                            <span style="font-weight: 600;">Form Filling</span>
                            <span style="color: var(--primary); font-weight: 700;">Active</span>
                        </div>
                        <div style="width: 100%; height: 8px; background: #f1f5f9; border-radius: 4px; overflow: hidden;">
                            <div style="width: 85%; height: 100%; background: var(--primary);"></div>
                        </div>
                    </div>
                    <div>
                        <div style="display: flex; justify-content: space-between; font-size: 0.85rem; margin-bottom: 8px;">
                            <span style="font-weight: 600;">Distribution</span>
                            <span style="color: var(--accent); font-weight: 700;">Active</span>
                        </div>
                        <div style="width: 100%; height: 8px; background: #f1f5f9; border-radius: 4px; overflow: hidden;">
                            <div style="width: 70%; height: 100%; background: var(--accent);"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Settings Panel -->
            <div class="table-container" style="margin-top: 2.5rem; padding: 2rem;">
                <h3 style="font-family: 'Outfit'; font-weight: 700; margin-bottom: 1.5rem;">Center Settings</h3>
                <div style="display: flex; align-items: center; justify-content: space-between; padding: 15px; border: 1px solid #e2e8f0; border-radius: 12px; background: #f8fafc;">
                    <div>
                        <h4 style="margin: 0; font-family: 'Outfit'; color: #1e293b;">Allow Volunteers to Download Cards</h4>
                        <p style="margin: 5px 0 0 0; font-size: 0.85rem; color: #64748b;">If enabled, form-filling volunteers will be able to see and download Attendance and Gift cards from their dashboard.</p>
                    </div>
                    <button id="toggleDownloadBtn" onclick="toggleVolunteerDownload()" style="background: <?php echo $allow_volunteer_download ? 'var(--success)' : '#94a3b8'; ?>; color: white; border: none; padding: 10px 20px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s;">
                        <?php echo $allow_volunteer_download ? '<i class="fas fa-toggle-on"></i> Enabled' : '<i class="fas fa-toggle-off"></i> Disabled'; ?>
                    </button>
                </div>
            </div>

            <!-- DANGER ZONE: CAMPAIGN RESET settings panel -->
            <div class="table-container" style="margin-top: 2.5rem; border: 2px dashed #f87171; background: #fff5f5; padding: 2rem; border-radius: 16px;">
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 1rem;">
                    <div style="width: 45px; height: 45px; background: #fee2e2; border-radius: 10px; display: flex; align-items: center; justify-content: center; color: #ef4444; font-size: 1.3rem; box-shadow: 0 4px 10px rgba(239, 68, 68, 0.1);">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div>
                        <h3 style="font-family: 'Outfit'; font-weight: 800; color: #b91c1c; margin: 0;">Danger Zone (Campaign Reset)</h3>
                        <p style="font-size: 0.85rem; color: #991b1b; margin: 2px 0 0 0; font-weight: 500;">Clear and archive all campaign data to start fresh for a new event.</p>
                    </div>
                </div>

                <div style="background: white; border: 1px solid #fee2e2; padding: 1.25rem; border-radius: 12px; display: flex; flex-direction: column; gap: 15px; justify-content: space-between; align-items: flex-start; margin-top: 1.5rem;">
                    <div style="max-width: 800px; text-align: left;">
                        <h4 style="color: #991b1b; font-family: 'Outfit'; margin-bottom: 5px;"><i class="fas fa-archive"></i> Archive & Reset All Center Data</h4>
                        <p style="font-size: 0.85rem; color: #4b5563; line-height: 1.5; margin: 0;">
                            This action will **hide all active student forms and physical gift distribution records** from active views and reports for this center. 
                            However, **all records will be securely saved in the database history** under the archived campaigns list for future reference and audits.
                        </p>
                    </div>
                    
                    <button onclick="confirmResetCampaign();" style="background: linear-gradient(135deg, #ef4444, #b91c1c); color: white; padding: 12px 24px; border-radius: 10px; font-weight: 700; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3); transition: all 0.3s; font-size: 0.95rem;">
                        <i class="fas fa-trash-restore"></i> Reset & Archive Campaign Data
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
    async function confirmResetCampaign() {
        const conf1 = confirm("⚠️ WARNING: This will archive all student forms, tokens, and gift distribution records for this center. They will be removed from active reports, but saved securely in historical archives.\n\nAre you sure you want to continue?");
        if (!conf1) return;

        const password = prompt("🔒 PASSWORD REQUIRED: Enter the master admin password to authorize this action:");
        if (!password) return;

        const formData = new FormData();
        formData.append('password', password);

        try {
            const res = await fetch('../api/reset_center_campaign.php', {
                method: 'POST',
                body: formData
            });
            const data = await res.json();

            if (data.success) {
                alert("🎉 Success! " + data.message);
                window.location.reload();
            } else {
                alert("❌ Error: " + data.message);
            }
        } catch (e) {
            alert("Failed to connect to server. Please try again.");
            console.error(e);
        }
    }

    async function toggleVolunteerDownload() {
        const btn = document.getElementById('toggleDownloadBtn');
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
        btn.disabled = true;

        try {
            const res = await fetch('../api/toggle_volunteer_download.php');
            const data = await res.json();
            
            if (data.success) {
                if (data.new_status == 1) {
                    btn.style.background = 'var(--success)';
                    btn.innerHTML = '<i class="fas fa-toggle-on"></i> Enabled';
                } else {
                    btn.style.background = '#94a3b8';
                    btn.innerHTML = '<i class="fas fa-toggle-off"></i> Disabled';
                }
            } else {
                alert('Error: ' + data.message);
                window.location.reload();
            }
        } catch (e) {
            console.error(e);
            alert('Failed to toggle setting');
        }
        btn.disabled = false;
    }
    </script>
</body>
</html>
