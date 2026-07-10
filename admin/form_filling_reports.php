<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
checkAuth(['admin']);

// Stats
$total_forms = $pdo->query("SELECT COUNT(*) FROM forms WHERE is_archived = 0")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Global FF Reports | Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/admin_sidebar.php'; ?>

        <div class="main-content">
            <?php if (isset($_GET['form_id'])): 
                // Level 4: Full Details
                $f_id = $_GET['form_id'];
                $stmt = $pdo->prepare("SELECT f.*, v.full_name as v_name, c.center_name FROM forms f JOIN volunteers v ON f.volunteer_id = v.id JOIN centers c ON f.center_id = c.id WHERE f.id = ?");
                $stmt->execute([$f_id]);
                $details = $stmt->fetch();
            ?>
                <header>
                    <h1>Applicant Details</h1>
                    <div style="display: flex; gap: 10px;">
                        <button id="editBtn" onclick="toggleEditMode()" class="btn" style="background: var(--primary); color: white; font-weight: 600; padding: 8px 16px; border-radius: 8px; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;"><i class="fas fa-edit"></i> Edit Details</button>
                        <a href="?vol_id=<?php echo $details['volunteer_id']; ?>" class="btn" style="background: #e2e8f0;">Back to List</a>
                    </div>
                </header>
                
                <form id="editForm" onsubmit="saveDetails(event)">
                    <input type="hidden" name="form_id" value="<?php echo $details['id']; ?>">
                    <div class="stat-card detail-view-card">
                        <div class="details-grid">
                            <!-- Group 1: Personal -->
                            <div>
                                <h4 style="color: var(--primary); margin-bottom: 1.5rem; font-family: 'Outfit'; font-size: 1.2rem; border-bottom: 2px solid #f1f5f9; padding-bottom: 0.5rem;">
                                    <i class="fas fa-user-circle"></i> Personal Info
                                </h4>
                                <div style="display: grid; gap: 0.8rem;">
                                    <p><strong>Full Name:</strong> <span class="editable" data-name="applicant_name"><?php echo h($details['applicant_name']); ?></span></p>
                                    <p><strong>Father Name:</strong> <span class="editable" data-name="father_name"><?php echo h($details['father_name']); ?></span></p>
                                    <p><strong>Mother Name:</strong> <span class="editable" data-name="mother_name"><?php echo h($details['mother_name']); ?></span></p>
                                    <p><strong>Mobile:</strong> <span class="editable" data-name="mobile" style="color: var(--primary); font-weight: 700;"><?php echo h($details['mobile']); ?></span></p>
                                    <p><strong>Date of Birth:</strong> <span class="editable" data-type="date" data-name="dob"><?php echo $details['dob'] ? date('Y-m-d', strtotime($details['dob'])) : ''; ?></span></p>
                                    <p><strong>Gender:</strong> <span class="editable" data-name="gender"><?php echo h($details['gender']); ?></span></p>
                                </div>
                            </div>

                            <!-- Group 2: Education -->
                            <div>
                                <h4 style="color: var(--primary); margin-bottom: 1.5rem; font-family: 'Outfit'; font-size: 1.2rem; border-bottom: 2px solid #f1f5f9; padding-bottom: 0.5rem;">
                                    <i class="fas fa-graduation-cap"></i> Academic Info
                                </h4>
                                <div style="display: grid; gap: 0.8rem;">
                                    <p><strong>School Name:</strong> <span class="editable" data-name="school_name"><?php echo h($details['school_name']); ?></span></p>
                                    <p><strong>Standard:</strong> <span class="editable" data-name="standard"><?php echo h($details['standard']); ?></span></p>
                                    <p><strong>Percentage:</strong> <span class="editable" data-name="percentage"><?php echo h($details['percentage']); ?></span>%</p>
                                    <p><strong>Grade:</strong> <span class="editable" data-name="grade"><?php echo h($details['grade']); ?></span></p>
                                    <p><strong>Rank:</strong> <span class="editable badge badge-success" data-name="rank"><?php echo h($details['rank']); ?></span></p>
                                </div>
                            </div>

                            <!-- Group 3: SMVS & Location -->
                            <div>
                                <h4 style="color: var(--primary); margin-bottom: 1.5rem; font-family: 'Outfit'; font-size: 1.2rem; border-bottom: 2px solid #f1f5f9; padding-bottom: 0.5rem;">
                                    <i class="fas fa-map-marker-alt"></i> SMVS & Location
                                </h4>
                                <div style="display: grid; gap: 0.8rem;">
                                    <p><strong>Center:</strong> <?php echo h($details['center_name']); ?></p>
                                    <p><strong>Volunteer:</strong> <?php echo h($details['v_name']); ?></p>
                                    <p><strong>Mandal Name:</strong> <span class="editable" data-name="mandal_name"><?php echo h($details['mandal_name']); ?></span></p>
                                    <p><strong>Sabha Type:</strong> <span class="editable" data-name="sabha_type"><?php echo h($details['sabha_type']); ?></span></p>
                                    <p><strong>Contact Area:</strong> <span class="editable" data-name="contact_area"><?php echo h($details['contact_area']); ?></span></p>
                                </div>
                            </div>

                            <!-- Group 4: Member IDs -->
                            <div style="grid-column: span 1;">
                                <h4 style="color: var(--primary); margin-bottom: 1.5rem; font-family: 'Outfit'; font-size: 1.2rem; border-bottom: 2px solid #f1f5f9; padding-bottom: 0.5rem;">
                                    <i class="fas fa-id-card"></i> Member Details
                                </h4>
                                <div style="display: grid; gap: 0.8rem;">
                                    <p><strong>Child Member ID:</strong> <span class="editable" data-name="child_member_id"><?php echo h($details['child_member_id']); ?></span></p>
                                    <p><strong>Father Member ID:</strong> <span class="editable" data-name="father_member_id"><?php echo h($details['father_member_id']); ?></span></p>
                                    <p><strong>Mother Member ID:</strong> <span class="editable" data-name="mother_member_id"><?php echo h($details['mother_member_id']); ?></span></p>
                                    <p><strong>Father DOB:</strong> <span class="editable" data-type="date" data-name="father_dob"><?php echo $details['father_dob'] ? date('Y-m-d', strtotime($details['father_dob'])) : ''; ?></span></p>
                                    <p><strong>Mother DOB:</strong> <span class="editable" data-type="date" data-name="mother_dob"><?php echo $details['mother_dob'] ? date('Y-m-d', strtotime($details['mother_dob'])) : ''; ?></span></p>
                                </div>
                            </div>

                            <!-- Group 5: Address & Remarks -->
                            <div style="grid-column: 1 / -1; border-top: 2px dashed #e2e8f0; padding-top: 2rem; margin-top: 1.5rem;">
                                <div class="details-subgrid">
                                    <div style="background: #f8fafc; padding: 1.8rem; border-radius: 16px; border-left: 5px solid var(--accent); box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);">
                                        <h4 style="color: var(--primary); margin: 0 0 1rem 0; font-family: 'Outfit'; font-size: 1.15rem; font-weight: 700; display: flex; align-items: center; gap: 8px;">
                                            <i class="fas fa-map-marked-alt" style="color: var(--accent);"></i> Full Address
                                        </h4>
                                        <p style="line-height: 1.6; color: #334155; font-size: 1.05rem; font-weight: 500; margin: 0;">
                                            <span class="editable" data-type="textarea" data-name="address"><?php echo h($details['address']) ?: ''; ?></span>
                                        </p>
                                    </div>
                                    <div style="background: #fffbeb; padding: 1.8rem; border-radius: 16px; border-left: 5px solid #f59e0b; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);">
                                        <h4 style="color: #b45309; margin: 0 0 1rem 0; font-family: 'Outfit'; font-size: 1.15rem; font-weight: 700; display: flex; align-items: center; gap: 8px;">
                                            <i class="fas fa-comment-dots" style="color: #f59e0b;"></i> Remarks / Notes
                                        </h4>
                                        <p style="line-height: 1.6; color: #451a03; font-size: 1.05rem; font-weight: 500; margin: 0;">
                                            <span class="editable" data-type="textarea" data-name="remarks"><?php echo h($details['remarks']) ?: ''; ?></span>
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Save Button Container (Hidden initially) -->
                            <div id="saveBtnContainer" style="grid-column: 1 / -1; margin-top: 2rem; text-align: center; display: none;">
                                <button type="submit" class="btn btn-primary" style="background: var(--success); padding: 12px 30px; font-size: 1.1rem; border-radius: 12px; border: none; cursor: pointer; font-weight: 700;"><i class="fas fa-save"></i> Save Changes</button>
                                <button type="button" onclick="window.location.reload()" class="btn" style="background: #e2e8f0; color: #475569; padding: 12px 30px; font-size: 1.1rem; border-radius: 12px; border: none; cursor: pointer; font-weight: 700; margin-left: 10px;">Cancel</button>
                            </div>

                            <!-- Form Action Buttons -->
                            <div id="actionBtnsContainer" style="grid-column: 1 / -1; margin-top: 2rem; padding-top: 2rem; border-top: 2px solid #f1f5f9;">
                                <?php if ($details['status'] === 'pending'): ?>
                                    <div style="max-width: 600px; margin: 0 auto;">
                                        <h4 style="margin-bottom: 1rem; color: var(--primary);">Reviewer's Note / Rejection Reason</h4>
                                        <textarea id="rejectionReason" class="form-control" rows="3" placeholder="Enter reason if rejecting, or a note for the volunteer..." style="width: 100%; border-radius: 12px; border: 2px solid #e2e8f0; padding: 1rem; margin-bottom: 1.5rem;"></textarea>
                                        
                                        <div style="display: flex; justify-content: center; gap: 1.5rem;">
                                            <button type="button" onclick="updateStatus(<?php echo $details['id']; ?>, 'approved')" class="btn btn-primary" style="background: var(--success); box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3); padding: 15px 40px; border: none; border-radius: 12px; cursor: pointer; font-weight: 700;">
                                                <i class="fas fa-check-circle"></i> Approve Form
                                            </button>
                                            <button type="button" onclick="updateStatus(<?php echo $details['id']; ?>, 'rejected')" class="btn btn-primary" style="background: var(--danger); box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3); padding: 15px 40px; border: none; border-radius: 12px; cursor: pointer; font-weight: 700;">
                                                <i class="fas fa-times-circle"></i> Reject Form
                                            </button>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div style="display: flex; flex-direction: column; align-items: center; gap: 10px;">
                                        <span class="badge <?php echo $details['status'] === 'approved' ? 'badge-success' : 'badge-danger'; ?>" style="font-size: 1.2rem; padding: 10px 30px;">
                                            <?php echo strtoupper($details['status']); ?>
                                        </span>
                                        <?php if ($details['status'] === 'rejected'): ?>
                                            <p style="color: var(--danger); font-weight: 600; background: #fff1f2; padding: 1rem 2rem; border-radius: 8px; border: 1px solid #fda4af;">
                                                <strong>Reason:</strong> <?php echo h($details['rejection_reason']); ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </form>

                <script>
                    let isEditMode = false;
                    
                    function toggleEditMode() {
                        isEditMode = true;
                        document.getElementById('editBtn').style.display = 'none';
                        document.getElementById('actionBtnsContainer').style.display = 'none';
                        document.getElementById('saveBtnContainer').style.display = 'block';
                        
                        document.querySelectorAll('.editable').forEach(span => {
                            const value = span.innerText.replace('%', '');
                            const name = span.getAttribute('data-name');
                            const type = span.getAttribute('data-type') || 'text';
                            
                            if (type === 'textarea') {
                                span.innerHTML = `<textarea name="${name}" class="form-control" style="width:100%; border-radius:8px; border:1px solid #cbd5e1; padding:8px;">${value}</textarea>`;
                            } else if (type === 'date') {
                                span.innerHTML = `<input type="date" name="${name}" value="${value}" class="form-control" style="width:100%; border-radius:8px; border:1px solid #cbd5e1; padding:8px;">`;
                            } else {
                                span.innerHTML = `<input type="text" name="${name}" value="${value === 'N/A' ? '' : value}" class="form-control" style="width:100%; border-radius:8px; border:1px solid #cbd5e1; padding:8px;">`;
                            }
                            span.classList.remove('badge', 'badge-success');
                        });
                    }
                    
                    async function saveDetails(e) {
                        e.preventDefault();
                        const formData = new FormData(e.target);
                        try {
                            const res = await fetch('../api/update_form_details.php', { method: 'POST', body: formData });
                            const data = await res.json();
                            if (data.success) {
                                location.reload();
                            } else {
                                alert(data.message);
                            }
                        } catch (err) {
                            alert('Failed to save details.');
                        }
                    }

                <script>
                    async function updateStatus(formId, status) {
                        const reasonField = document.getElementById('rejectionReason');
                        const reason = reasonField ? reasonField.value : '';
                        
                        if (status === 'rejected' && !reason) {
                            alert('Please enter a reason for rejection in the note box.');
                            if(reasonField) reasonField.style.borderColor = 'var(--danger)';
                            return;
                        }
                        
                        const formData = new FormData();
                        formData.append('form_id', formId);
                        formData.append('status', status);
                        formData.append('reason', reason);
                        
                        try {
                            const res = await fetch('../api/update_form_status.php', { method: 'POST', body: formData });
                            const data = await res.json();
                            if (data.success) {
                                if (status === 'approved') {
                                    const tokenData = new FormData();
                                    tokenData.append('form_id', formId);
                                    await fetch('../api/generate_token.php', { method: 'POST', body: tokenData });
                                }
                                location.reload();
                            } else {
                                alert(data.message);
                            }
                        } catch (e) {
                            alert('Request failed');
                        }
                    }
                </script>

            <?php elseif (isset($_GET['vol_id'])): 
                // Level 3: Forms by Volunteer
                $v_id = $_GET['vol_id'];
                $v = $pdo->prepare("SELECT full_name, center_id FROM volunteers WHERE id = ?");
                $v->execute([$v_id]);
                $vol = $v->fetch();
                
                $stmt = $pdo->prepare("SELECT * FROM forms WHERE volunteer_id = ? AND is_archived = 0 ORDER BY created_at DESC");
                $stmt->execute([$v_id]);
                $forms = $stmt->fetchAll();
            ?>
                <header>
                    <h1>Forms by <?php echo h($vol['full_name']); ?></h1>
                    <a href="?center_id=<?php echo $vol['center_id']; ?>" class="btn" style="background: #e2e8f0;">Back to Center</a>
                </header>
                <div class="table-container">
                    <table class="data-table">
                        <thead><tr><th>Applicant</th><th>Standard</th><th>Date</th><th>Action</th></tr></thead>
                        <tbody>
                            <?php foreach($forms as $f): ?>
                            <tr>
                                <td><strong><?php echo h($f['applicant_name']); ?></strong></td>
                                <td><?php echo h($f['standard']); ?></td>
                                <td><?php echo date('d M Y', strtotime($f['created_at'])); ?></td>
                                <td><a href="?form_id=<?php echo $f['id']; ?>" class="btn btn-primary" style="padding: 5px 15px; font-size: 0.8rem;">View Details</a></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif (isset($_GET['center_id'])): 
                // Level 2: Volunteers in Center
                $c_id = $_GET['center_id'];
                $c_name = $pdo->prepare("SELECT center_name FROM centers WHERE id = ?");
                $c_name->execute([$c_id]);
                $center_name = $c_name->fetchColumn();
                
                $stmt = $pdo->prepare("SELECT v.*, (SELECT COUNT(*) FROM forms WHERE volunteer_id = v.id AND status = 'approved' AND is_archived = 0) as form_count FROM volunteers v WHERE center_id = ? AND dept_id = 1");
                $stmt->execute([$c_id]);
                $volunteers = $stmt->fetchAll();
            ?>
                <header>
                    <h1>Volunteers at <?php echo h($center_name); ?></h1>
                    <div style="display: flex; gap: 10px;">
                        <a href="../api/export_pdf.php?center_id=<?php echo $c_id; ?>" target="_blank" class="btn" style="background: #ef4444; color: white;"><i class="fas fa-file-pdf"></i> Center PDF</a>
                        <a href="../api/export_forms.php?center_id=<?php echo $c_id; ?>" class="btn btn-primary"><i class="fas fa-file-excel"></i> Export Center Excel</a>
                        <a href="form_filling_reports.php" class="btn" style="background: #e2e8f0;">Back to Centers</a>
                    </div>
                </header>
                <div class="table-container">
                    <table class="data-table">
                        <thead><tr><th>Volunteer Name</th><th>Mandal</th><th>Forms Submitted</th><th>Action</th></tr></thead>
                        <tbody>
                            <?php foreach($volunteers as $v): ?>
                            <tr>
                                <td><strong><?php echo h($v['full_name']); ?></strong></td>
                                <td><span style="font-weight: 700; color: var(--primary);"><?php echo h($v['mandal_name'] ?: 'N/A'); ?></span></td>
                                <td style="font-weight: 700; color: var(--primary);"><?php echo $v['form_count']; ?></td>
                                <td><a href="?vol_id=<?php echo $v['id']; ?>" class="btn btn-primary" style="padding: 5px 15px; font-size: 0.8rem;">View Forms</a></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php else: 
                // Level 1: All Centers
                $centers = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM forms WHERE center_id = c.id AND status = 'approved' AND is_archived = 0) as form_count FROM centers c")->fetchAll();
                $all_centers_list = $pdo->query("SELECT id, center_name FROM centers ORDER BY center_name ASC")->fetchAll();
                $all_mandals_list = $pdo->query("SELECT DISTINCT mandal_name FROM forms WHERE mandal_name IS NOT NULL AND mandal_name != '' AND is_archived = 0 UNION SELECT DISTINCT mandal_name FROM volunteers WHERE mandal_name IS NOT NULL AND mandal_name != '' ORDER BY mandal_name ASC")->fetchAll(PDO::FETCH_COLUMN);
                $mandal_mappings = $pdo->query("SELECT DISTINCT center_id, mandal_name FROM forms WHERE mandal_name IS NOT NULL AND mandal_name != '' AND is_archived = 0 UNION SELECT DISTINCT center_id, mandal_name FROM volunteers WHERE mandal_name IS NOT NULL AND mandal_name != '' ORDER BY mandal_name ASC")->fetchAll(PDO::FETCH_ASSOC);
                
                // Live feed: Get 50 most recent forms submitted globally
                $recentForms = $pdo->query("SELECT f.*, v.full_name as vol_name, c.center_name FROM forms f LEFT JOIN volunteers v ON f.volunteer_id = v.id LEFT JOIN centers c ON f.center_id = c.id WHERE f.is_archived = 0 ORDER BY f.created_at DESC LIMIT 50")->fetchAll();
            ?>
                <header>
                    <h1>Global Form Filling Reports</h1>
                </header>
                <div class="table-container" style="overflow-x: auto;">
                    <div class="table-header"><h3>Center Performance Overview</h3></div>
                    <table class="data-table">
                        <thead><tr><th>Center Name</th><th>Total Forms</th><th style="width: 350px;">Action / Center Downloads</th></tr></thead>
                        <tbody>
                            <?php foreach($centers as $c): ?>
                            <tr>
                                <td><strong><?php echo h($c['center_name']); ?></strong></td>
                                <td style="font-weight: 700; color: var(--primary);"><?php echo $c['form_count']; ?></td>
                                <td>
                                    <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                                        <a href="?center_id=<?php echo $c['id']; ?>" class="btn btn-primary" style="padding: 6px 14px; font-size: 0.8rem; font-weight: 700;"><i class="fas fa-eye"></i> View</a>
                                        <a href="../api/export_pdf.php?center_id=<?php echo $c['id']; ?>" target="_blank" class="btn" style="padding: 6px 14px; font-size: 0.8rem; background: #ef4444; color: white; font-weight: 700;"><i class="fas fa-file-pdf"></i> Center PDF</a>
                                        <a href="../api/export_forms.php?center_id=<?php echo $c['id']; ?>" class="btn" style="padding: 6px 14px; font-size: 0.8rem; background: #10b981; color: white; font-weight: 700;"><i class="fas fa-file-excel"></i> Center Excel</a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Live Global Form Filling Feed -->
                <div class="table-container" style="margin-top: 2.5rem; overflow-x: auto;">
                    <div class="table-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; border-bottom: 1px solid #e2e8f0; padding-bottom: 15px;">
                        <div>
                            <h3 style="font-family: 'Outfit'; font-weight: 800; color: var(--primary); margin: 0; display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-video" style="color: #ef4444; animation: pulse 1.5s infinite;"></i> Real-Time Global Student Monitoring Feed
                            </h3>
                            <p style="font-size: 0.8rem; color: #64748b; margin: 4px 0 0 0;">Monitor and inspect every single student application form submitted globally across all centers in real-time.</p>
                        </div>
                        <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                            <input type="text" id="liveSearchInput" placeholder="Quick search Student / Mobile / Volunteer..." style="padding: 10px 14px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 0.85rem; width: 250px; font-family: 'Inter';" onkeyup="filterLiveFeed()">
                            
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
                                <th>Student Name</th>
                                <th>Center Name</th>
                                <th>Volunteer Name</th>
                                <th>Std / Class</th>
                                <th>Mobile</th>
                                <th>Date Submitted</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($recentForms as $rf): ?>
                            <tr class="feed-row" data-name="<?php echo strtolower(h($rf['applicant_name'] . ' ' . $rf['vol_name'])); ?>" data-mobile="<?php echo h($rf['mobile']); ?>" data-standard="<?php echo strtolower(h($rf['standard'])); ?>" data-center-id="<?php echo h($rf['center_id']); ?>" data-mandal-name="<?php echo strtolower(h($rf['mandal_name'])); ?>">
                                <td>
                                    <strong><?php echo h($rf['applicant_name']); ?></strong>
                                    <div style="font-size: 0.75rem; color: #94a3b8; margin-top: 2px;">Father: <?php echo h($rf['father_name']); ?></div>
                                </td>
                                <td><span style="font-weight: 700; color: #475569;"><?php echo h($rf['center_name']); ?></span></td>
                                <td><span style="font-weight: 600; color: var(--primary);"><i class="fas fa-user-edit"></i> <?php echo h($rf['vol_name']); ?></span></td>
                                <td>
                                    <span class="badge" style="background:#f1f5f9; color:#475569; font-weight:700;">
                                        <?php echo (strpos($rf['standard'], 'College Sem') !== false) ? h($rf['standard']) : 'Std ' . h($rf['standard']); ?>
                                    </span>
                                </td>
                                <td><strong><?php echo h($rf['mobile']); ?></strong></td>
                                <td><span style="font-size:0.8rem; color:#64748b; font-weight: 600;"><?php echo date('d M Y, H:i', strtotime($rf['created_at'])); ?></span></td>
                                <td>
                                    <span class="badge <?php echo $rf['status'] === 'approved' ? 'badge-success' : ($rf['status'] === 'rejected' ? 'badge-danger' : 'badge-warning'); ?>">
                                        <?php echo strtoupper($rf['status']); ?>
                                    </span>
                                    <?php if ($rf['resubmit_count'] > 0): ?>
                                        <div style="margin-top: 6px;">
                                            <span class="badge" style="background: #ffedd5; color: #ea580c; border: 1px solid #fed7aa; font-size: 0.75rem; font-weight: 700;">
                                                <i class="fas fa-redo"></i> Resubmitted: <?php echo $rf['resubmit_count']; ?>
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="?form_id=<?php echo $rf['id']; ?>" class="btn btn-primary" style="padding: 6px 15px; font-size: 0.8rem; font-weight: 700; display: inline-flex; align-items: center; gap: 4px; border-radius: 8px;">
                                        <i class="fas fa-search-plus"></i> Inspect
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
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
                        const mobile = row.getAttribute('data-mobile');
                        const standard = row.getAttribute('data-standard');
                        const centerId = row.getAttribute('data-center-id');
                        const mandalName = row.getAttribute('data-mandal-name');
                        
                        const matchesSearch = name.includes(searchVal) || mobile.includes(searchVal);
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
