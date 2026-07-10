<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
checkAuth(['center']);

// TEMP SCRIPT TO FIX MANDAL NAMES
if (isset($_GET['fix_mandal'])) {
    $pdo->exec("UPDATE forms SET mandal_name = 'Kishori Mandal' WHERE mandal_name IN ('Kishori Sanchalak', 'Kishori Sanchalak Diptiben')");
    $pdo->exec("UPDATE volunteers SET mandal_name = 'Kishori Mandal' WHERE mandal_name IN ('Kishori Sanchalak', 'Kishori Sanchalak Diptiben')");
    echo "<script>alert('All duplicate mandal names merged to Kishori Mandal!'); window.location.href='form_filling_reports.php';</script>";
    exit;
}
// Run migration dynamically to ensure resubmit_count exists
try {
    $pdo->exec("ALTER TABLE forms ADD COLUMN resubmit_count INT DEFAULT 0");
} catch (PDOException $e) {
    // Ignore error if column already exists
}

$center_id = $_SESSION['center_id'] ?? $_SESSION['user_id'];

// Get filter parameters
$mandal_filter = $_GET['mandal_name'] ?? '';
$standard_filter = $_GET['standard'] ?? '';
$status_filter = $_GET['status'] ?? ''; // 'all', 'approved', 'pending', 'rejected'

// Fetch stats for Form Filling
// 1. Total Submitted Forms
$totalStmt = $pdo->prepare("SELECT COUNT(*) FROM forms WHERE center_id = ? AND is_archived = 0");
$totalStmt->execute([$center_id]);
$total_forms = $totalStmt->fetchColumn();

// 2. Approved Forms
$approvedStmt = $pdo->prepare("SELECT COUNT(*) FROM forms WHERE center_id = ? AND status = 'approved' AND is_archived = 0");
$approvedStmt->execute([$center_id]);
$total_approved = $approvedStmt->fetchColumn();

// 3. Pending Forms
$pendingStmt = $pdo->prepare("SELECT COUNT(*) FROM forms WHERE center_id = ? AND status = 'pending' AND is_archived = 0");
$pendingStmt->execute([$center_id]);
$total_pending = $pendingStmt->fetchColumn();

// 4. Rejected Forms
$rejectedStmt = $pdo->prepare("SELECT COUNT(*) FROM forms WHERE center_id = ? AND status = 'rejected' AND is_archived = 0");
$rejectedStmt->execute([$center_id]);
$total_rejected = $rejectedStmt->fetchColumn();

// Fetch unique Mandals for the dropdown filter
$mandalStmt = $pdo->prepare("SELECT DISTINCT mandal_name FROM forms WHERE center_id = ? AND is_archived = 0 AND mandal_name IS NOT NULL AND mandal_name != '' UNION SELECT DISTINCT mandal_name FROM volunteers WHERE center_id = ? AND mandal_name IS NOT NULL AND mandal_name != '' ORDER BY mandal_name ASC");
$mandalStmt->execute([$center_id, $center_id]);
$mandals = $mandalStmt->fetchAll(PDO::FETCH_COLUMN);

// Removed dynamic standard fetch as it's now hardcoded

// Main Query to Fetch Records
$query = "SELECT f.*, v.full_name as vol_name, v.mandal_name as vol_mandal 
          FROM forms f 
          LEFT JOIN volunteers v ON f.volunteer_id = v.id 
          WHERE f.center_id = ? AND f.is_archived = 0";
$params = [$center_id];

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
    $query .= " AND f.status = 'rejected'";
}

// --- Pagination Logic ---
$countQuery = "SELECT COUNT(*) FROM forms f WHERE f.center_id = ? AND f.is_archived = 0";
$countParams = [$center_id];
if (!empty($mandal_filter)) { $countQuery .= " AND f.mandal_name = ?"; $countParams[] = $mandal_filter; }
if (!empty($standard_filter)) { $countQuery .= " AND f.standard = ?"; $countParams[] = $standard_filter; }
if ($status_filter === 'approved') { $countQuery .= " AND f.status = 'approved'"; }
elseif ($status_filter === 'pending') { $countQuery .= " AND f.status = 'pending'"; }
elseif ($status_filter === 'rejected') { $countQuery .= " AND f.status = 'rejected'"; }

$countStmt = $pdo->prepare($countQuery);
$countStmt->execute($countParams);
$total_records_filtered = $countStmt->fetchColumn();

$limit = 50;
$total_pages = ceil($total_records_filtered / $limit);
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
if ($page > $total_pages && $total_pages > 0) $page = $total_pages;
$offset = ($page - 1) * $limit;
// ------------------------

$query .= " ORDER BY f.created_at DESC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$records = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Filling Reports | Center</title>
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
        .badge-danger { background: #fee2e2; color: #991b1b; }
        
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
            <?php if (isset($_GET['form_id'])): 
                // Level 3: View Full Details of a single form
                $f_id = $_GET['form_id'];
                $stmt = $pdo->prepare("SELECT f.*, v.full_name as v_name FROM forms f JOIN volunteers v ON f.volunteer_id = v.id WHERE f.id = ? AND f.center_id = ?");
                $stmt->execute([$f_id, $center_id]);
                $details = $stmt->fetch();
                if (!$details) die("Not found");
            ?>
                <header>
                    <h1>Applicant Details</h1>
                    <div style="display: flex; gap: 10px;">
                        <button id="editBtn" onclick="toggleEditMode()" class="btn" style="background: var(--primary); color: white; font-weight: 600; padding: 8px 16px; border-radius: 8px; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;"><i class="fas fa-edit"></i> Edit Details</button>
                        <a href="javascript:void(0)" onclick="window.history.back();" class="btn" style="background: #e2e8f0; color: #475569; font-weight: 600; padding: 8px 16px; border-radius: 8px; text-decoration: none; display: inline-flex; align-items: center; gap: 8px;"><i class="fas fa-arrow-left"></i> Back to List</a>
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
                                    <p><strong>Father Mobile:</strong> <span class="editable" data-name="mobile" style="color: var(--primary); font-weight: 700;"><?php echo h($details['mobile']); ?></span></p>
                                    <p><strong>Mother Mobile:</strong> <span class="editable" data-name="mother_mobile" style="color: var(--primary); font-weight: 700;"><?php echo h($details['mother_mobile'] ?? 'N/A'); ?></span></p>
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
                                        <?php if ($details['status'] === 'approved'): ?>
                                            <div style="margin-top: 15px; text-align: center;">
                                                      <button type="button" onclick="showToken('<?php echo (count(explode(' ', trim($details['applicant_name']))) >= 3) ? h($details['applicant_name']) : h($details['applicant_name'] . ' ' . ($details['father_name'] ?? '')); ?>', '<?php echo h($details['standard']); ?>', '<?php echo h($details['token_number'] ?? ''); ?>', '<?php echo h($details['mandal_name'] ?? ''); ?>')" class="btn" style="background: var(--primary); color: white; padding: 10px 20px; font-weight: 600; border-radius: 8px; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                                                          <i class="fas fa-image"></i> Gift Card
                                                      </button>
                                                      <button type="button" onclick="generateCard('<?php echo $details['id']; ?>', '<?php echo h($details['applicant_name']); ?>', '<?php echo h($details['mother_name'] ?? ''); ?>', '<?php echo h($details['father_name'] ?? ''); ?>', '<?php echo h($details['child_member_id'] ?? ''); ?>', '<?php echo h($details['mother_member_id'] ?? ''); ?>', '<?php echo h($details['father_member_id'] ?? ''); ?>', '<?php echo h($details['mandal_name']); ?>')" class="btn" style="background: #e0e7ff; color: #4338ca; padding: 10px 20px; font-weight: 600; border-radius: 8px; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; margin-left: 10px;">
                                                          <i class="fas fa-id-card"></i> ID Card
                                                      </button>
                                            </div>

                                            <div style="margin-top: 30px; border-top: 1px dashed #e2e8f0; padding-top: 20px; width: 100%; max-width: 400px; text-align: left;">
                                                <h5 style="color: var(--danger); margin-top: 0; margin-bottom: 10px; font-family: 'Outfit'; font-size: 0.95rem;">Revoke Approval</h5>
                                                <textarea id="rejectionReason" class="form-control" rows="2" placeholder="Enter reason for rejection..." style="width: 100%; border-radius: 8px; border: 2px solid #fee2e2; padding: 10px; margin-bottom: 10px; font-family: 'Inter'; font-size: 0.9rem; resize: none;"></textarea>
                                                <button type="button" onclick="updateStatus(<?php echo $details['id']; ?>, 'rejected')" class="btn" style="background: var(--danger); color: white; padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; width: 100%; display: flex; justify-content: center; align-items: center; gap: 8px;">
                                                    <i class="fas fa-times-circle"></i> Reject Form
                                                </button>
                                            </div>
                                        <?php endif; ?>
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
                            if (data.success) location.reload(); else alert(data.message);
                        } catch (e) {
                            alert('Request failed');
                        }
                    }
                </script>

            <?php else: ?>
                <header>
                    <div>
                        <h1>Form Filling Reports</h1>
                        <p style="color: #64748b;">Detailed overview of students and form submission status.</p>
                    </div>
                    <div style="display: flex; gap: 10px; flex-wrap: wrap;">

                        <a href="../api/export_pdf.php?mandal_name=<?php echo urlencode($mandal_filter); ?>&standard=<?php echo urlencode($standard_filter); ?>&status=<?php echo urlencode($status_filter); ?>" target="_blank" class="btn" style="background: #ef4444; color: white; display: inline-flex; align-items: center; gap: 8px; font-weight: 700; border-radius: 10px;">
                            <i class="fas fa-file-pdf"></i> Export PDF Report
                        </a>
                        <a href="../api/export_forms.php?mandal_name=<?php echo urlencode($mandal_filter); ?>&standard=<?php echo urlencode($standard_filter); ?>&status=<?php echo urlencode($status_filter); ?>" class="btn" style="background: #10b981; color: white; display: inline-flex; align-items: center; gap: 8px; font-weight: 700; border-radius: 10px;">
                            <i class="fas fa-file-excel"></i> Export Excel Report
                        </a>
                        <a href="../api/export_global.php?mandal_name=<?php echo urlencode($mandal_filter); ?>" class="btn" style="background: #3b82f6; color: white; display: inline-flex; align-items: center; gap: 8px; font-weight: 700; border-radius: 10px;">
                            <i class="fas fa-file-excel"></i> Export Global Excel
                        </a>
                    </div>
                </header>

                <!-- Stats Overview -->
                <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: #e0f2fe; color: #0284c7;">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <div class="stat-info">
                            <span>Total Submitted</span>
                            <strong><?php echo $total_forms; ?></strong>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: #dcfce7; color: #166534;">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-info">
                            <span>Approved</span>
                            <strong><?php echo $total_approved; ?></strong>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: #fef3c7; color: #b45309;">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-info">
                            <span>Pending</span>
                            <strong><?php echo $total_pending; ?></strong>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: #fee2e2; color: #991b1b;">
                            <i class="fas fa-times-circle"></i>
                        </div>
                        <div class="stat-info">
                            <span>Rejected</span>
                            <strong><?php echo $total_rejected; ?></strong>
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
                                <label><i class="fas fa-info-circle"></i> Form Status</label>
                                <select name="status" class="filter-control">
                                    <option value="">-- All Status --</option>
                                    <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                </select>
                            </div>

                            <!-- Buttons Group -->
                            <div style="display: flex; gap: 10px; width: 100%;">
                                <button type="submit" class="btn-filter" style="flex: 1;">
                                    <i class="fas fa-filter"></i> Apply
                                </button>
                                <a href="form_filling_reports.php" class="btn-reset" style="text-decoration: none;">
                                    <i class="fas fa-sync-alt"></i> Reset
                                </a>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Detailed Table Section -->
                <div class="table-container">
                    <div style="padding: 1.5rem 2rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                        <h3 style="font-weight: 700; margin: 0; color: var(--primary);">Form Filling Audit Records</h3>
                        <span style="font-size: 0.85rem; font-weight: 700; color: #64748b;">Showing <?php echo count($records); ?> students</span>
                    </div>
                    <div style="overflow-x: auto;">
                        <table class="data-table" style="box-shadow: none; border-radius: 0;">
                            <thead>
                                <tr>
                                    <th>Student Name</th>
                                    <th>Mandal Name</th>
                                    <th>Std</th>
                                    <th>Mobile</th>
                                    <th>Form Status</th>
                                    <th>Submitted By</th>
                                    <th>Submission Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($records)): ?>
                                <tr>
                                    <td colspan="8" style="text-align: center; padding: 3rem; color: #64748b;">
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
                                        <td style="font-weight: 600; color: #475569;">
                                            <?php echo h($r['mobile']); ?>
                                        </td>
                                        <td>
                                            <?php if ($r['status'] === 'approved'): ?>
                                                <span class="badge badge-success"><i class="fas fa-check-circle"></i> Approved</span>
                                            <?php elseif ($r['status'] === 'rejected'): ?>
                                                <span class="badge badge-danger"><i class="fas fa-times-circle"></i> Rejected</span>
                                            <?php else: ?>
                                                <span class="badge badge-amber"><i class="fas fa-clock"></i> Pending</span>
                                            <?php endif; ?>
                                            <?php if ($r['resubmit_count'] > 0): ?>
                                                <div style="margin-top: 6px;">
                                                    <span class="badge" style="background: #ffedd5; color: #ea580c; border: 1px solid #fed7aa; font-size: 0.75rem; font-weight: 700;">
                                                        <i class="fas fa-redo"></i> Resubmitted: <?php echo $r['resubmit_count']; ?>
                                                    </span>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td style="font-weight: 600; color: #475569;">
                                            <?php 
                                            if (!empty($r['vol_name'])) {
                                                echo h($r['vol_name']);
                                                if (!empty($r['vol_mandal'])) {
                                                    echo ' <span style="font-size:0.8rem; color:#64748b; font-weight:500;">(' . h($r['vol_mandal']) . ')</span>';
                                                }
                                            } else {
                                                echo '<span style="color:#94a3b8; font-weight:500;">Center</span>';
                                            }
                                            ?>
                                        </td>
                                        <td style="font-weight: 600; color: #64748b; font-size: 0.85rem;">
                                            <?php echo date('d M Y h:i A', strtotime($r['created_at'])); ?>
                                        </td>
                                        <td style="display: flex; gap: 5px;">
                                            <a href="?form_id=<?php echo $r['id']; ?>" class="btn btn-primary" style="padding: 5px 12px; font-size: 0.8rem; white-space: nowrap;">View Details</a>
                                            <button onclick="deleteForm(<?php echo $r['id']; ?>)" class="btn" style="background: var(--danger); color: white; border: none; padding: 5px 10px; font-size: 0.8rem; border-radius: 6px; cursor: pointer;" title="Delete Form">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination Controls -->
                    <?php if (isset($total_pages) && $total_pages > 1): ?>
                    <div style="padding: 1.5rem; display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #e2e8f0; flex-wrap: wrap; gap: 1rem;">
                        <span style="color: #64748b; font-size: 0.9rem; font-weight: 500;">
                            Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total_records_filtered); ?> of <?php echo $total_records_filtered; ?> entries
                        </span>
                        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                            <?php 
                            $qs = $_GET;
                            unset($qs['page']);
                            $base_url = '?' . http_build_query($qs) . (!empty($qs) ? '&' : '');
                            
                            // Prev Button
                            if ($page > 1) {
                                echo '<a href="' . $base_url . 'page=' . ($page - 1) . '" class="btn" style="background: #f1f5f9; color: #475569; padding: 6px 12px; border-radius: 8px; font-weight: 600; text-decoration: none;">&laquo; Prev</a>';
                            }
                            
                            // Page Numbers
                            $start_page = max(1, $page - 2);
                            $end_page = min($total_pages, $page + 2);
                            
                            if ($start_page > 1) echo '<span style="padding: 6px; color: #94a3b8;">...</span>';
                            
                            for ($i = $start_page; $i <= $end_page; $i++) {
                                $active = $i === $page ? 'background: var(--primary); color: white;' : 'background: #f1f5f9; color: #475569;';
                                echo '<a href="' . $base_url . 'page=' . $i . '" class="btn" style="' . $active . ' padding: 6px 12px; border-radius: 8px; font-weight: 600; text-decoration: none;">' . $i . '</a>';
                            }
                            
                            if ($end_page < $total_pages) echo '<span style="padding: 6px; color: #94a3b8;">...</span>';
                            
                            // Next Button
                            if ($page < $total_pages) {
                                echo '<a href="' . $base_url . 'page=' . ($page + 1) . '" class="btn" style="background: #f1f5f9; color: #475569; padding: 6px 12px; border-radius: 8px; font-weight: 600; text-decoration: none;">Next &raquo;</a>';
                            }
                            ?>
                        </div>
                    </div>
                    <?php endif; ?>

                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Gift Card Print Modal -->
    <div id="qrModal" class="modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.7); align-items: center; justify-content: center; backdrop-filter: blur(5px);">
        <div class="modal-content" style="background: white; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.3); max-width: 720px; width: 95%; padding: 1.5rem; border: none; text-align: center; position: relative;">
            <span onclick="closeQrModal()" style="position: absolute; right: 16px; top: 12px; font-size: 28px; font-weight: bold; color: #94a3b8; cursor: pointer; z-index:10;" onmouseover="this.style.color='#ef4444'" onmouseout="this.style.color='#94a3b8'">&times;</span>
            
            <h3 style="margin: 0 0 1rem 0; color: var(--primary); font-family:'Outfit'; font-size:1.2rem;"><i class="fas fa-gift"></i> Gift Card Preview</h3>

            <!-- Gift Card Preview — landscape 1320×880 ratio = 3:2 -->
            <div id="printableCard" onclick="showCardCoords(event)" style="cursor:crosshair; width: 100%; aspect-ratio: 1320/880; background-image: url('../assets/Gift.webp'); background-size: 100% 100%; border-radius: 12px; position: relative; box-shadow: 0 8px 20px rgba(0,0,0,0.15); overflow: hidden; container-type: inline-size; margin-bottom: 0.5rem;">

                <!-- BALIKA NAME -->
                <div style="position:absolute; top:34.8%; left: 41%; width:40%; height:7%; display:flex; align-items:center; overflow:hidden;">
                    <span id="modalName" style="font-size: 2.5cqw; font-weight:600; color:#1a237e; font-family:sans-serif; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:100%; display:block;"></span>
                </div>

                <!-- STD -->
                <div style="position:absolute; top:44%; left:41%; width:17%; height:7%; display:flex; align-items:center; overflow:hidden;">
                    <span id="modalStd" style="font-size:2.5cqw; font-weight:600; color:#1a237e; font-family:sans-serif; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:100%; display:block;"></span>
                </div>

                <!-- SERIAL NO -->
                <div style="position:absolute; top:52%; left:41%; width:17%; height:7%; display:flex; align-items:center; overflow:hidden;">
                    <span id="modalToken" style="font-size:2.5cqw; font-weight:600; color:#c21a1a; font-family:'Outfit',sans-serif; letter-spacing:0.1cqw; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:100%; display:block;"></span>
                </div>

                <!-- MANDAL NAME -->
                <div style="position:absolute; top:60.8%; left:41%; width:38%; height:7%; display:flex; align-items:center; overflow:hidden;">
                    <span id="modalMandal" style="font-size:2.5cqw; font-weight:600; color:#1a237e; font-family:sans-serif; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:100%; display:block;"></span>
                </div>
            </div>
            <!-- Coordinate display box -->
            <div id="coordBox" style="background:#1e293b; color:#f0f9ff; font-family:monospace; font-size:0.8rem; padding:6px 12px; border-radius:8px; margin-bottom:0.8rem; display:none; text-align:left;">
                🖱️ Click karo card pe — <span id="coordText"></span>
            </div>
            
            <div style="display: flex; gap: 12px;">
                <button onclick="downloadGiftCard()" class="btn" style="flex: 1; background: var(--primary); color: white; font-weight: 600; padding: 12px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; gap: 8px; border: none; cursor: pointer;">
                    <i class="fas fa-download"></i> Download JPG
                </button>
                <button onclick="closeQrModal()" class="btn" style="flex: 1; background: #e2e8f0; color: #475569; font-weight: 600; padding: 12px; border-radius: 12px; border: none; cursor: pointer;">
                    Close
                </button>
            </div>
        </div>
    </div>

    <script>
        async function generateToken(formId) {
            const formData = new FormData();
            formData.append('form_id', formId);
            try {
                const res = await fetch('../api/generate_token.php', { method: 'POST', body: formData });
                const data = await res.json();
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message);
                }
            } catch (e) {
                alert('Request failed');
            }
        }

        function showToken(name, standard, token, mandal) {
            document.getElementById('modalName').innerText   = name    || '';
            document.getElementById('modalStd').innerText    = standard || '';
            document.getElementById('modalToken').innerText  = token   || '';
            document.getElementById('modalMandal').innerText = mandal  || '';
            document.getElementById('qrModal').style.display = 'flex';
        }

        function closeQrModal() {
            document.getElementById('qrModal').style.display = 'none';
        }



        function showCardCoords(e) {
            const card = document.getElementById('printableCard');
            const rect = card.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            const leftPct = ((x / rect.width) * 100).toFixed(1);
            const topPct  = ((y / rect.height) * 100).toFixed(1);
            const box = document.getElementById('coordBox');
            box.style.display = 'block';
            document.getElementById('coordText').innerHTML =
                `<strong>top: ${topPct}%</strong> &nbsp;|&nbsp; <strong>left: ${leftPct}%</strong>`;
        }

        async function deleteForm(formId) {
            if (!confirm('Are you sure you want to delete this form? This action will remove the form from the list.')) return;
            
            const formData = new FormData();
            formData.append('form_id', formId);
            
            try {
                const res = await fetch('../api/delete_form.php', { method: 'POST', body: formData });
                const data = await res.json();
                if (data.success) {
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            } catch (e) {
                alert('Request failed');
            }
        }

        async function downloadGiftCard() {
            const name = document.getElementById('modalName').innerText || 'Gift_Card';
            const std = document.getElementById('modalStd').innerText || '';
            const token = document.getElementById('modalToken').innerText || '';
            const mandal = document.getElementById('modalMandal').innerText || '';
            
            // Add a temporary loading indication
            const btn = document.querySelector('.fa-download').parentNode;
            const originalBtnText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';
            btn.disabled = true;

            // Create off-screen container for perfect pixel rendering
            const container = document.createElement('div');
            container.style.position = 'absolute';
            container.style.left = '-9999px';
            container.style.top = '-9999px';
            
            container.innerHTML = `
                <div id="tempGiftCard" style="width: 1320px; height: 880px; background-image: url('../assets/Gift.webp'); background-size: 100% 100%; position: relative;">
                    <div style="position:absolute; top:34.8%; left: 41%; width:50%; height:7%; display:flex; align-items:center;">
                        <span style="font-size: 34px; font-weight:700; color:#1a237e; font-family:sans-serif;">${name}</span>
                    </div>
                    <div style="position:absolute; top:44%; left:41%; width:20%; height:7%; display:flex; align-items:center;">
                        <span style="font-size:34px; font-weight:700; color:#1a237e; font-family:sans-serif;">${std}</span>
                    </div>
                    <div style="position:absolute; top:52%; left:41%; width:20%; height:7%; display:flex; align-items:center;">
                        <span style="font-size:34px; font-weight:700; color:#c21a1a; font-family:sans-serif; letter-spacing: 2px;">${token}</span>
                    </div>
                    <div style="position:absolute; top:60.8%; left:41%; width:50%; height:7%; display:flex; align-items:center;">
                        <span style="font-size:34px; font-weight:700; color:#1a237e; font-family:sans-serif;">${mandal}</span>
                    </div>
                </div>
            `;
            document.body.appendChild(container);

            try {
                const cardEl = document.getElementById('tempGiftCard');
                // scale 1 is enough for 1320px resolution, makes it faster and fixes memory limits
                const canvas = await html2canvas(cardEl, { scale: 1, useCORS: true, backgroundColor: null });
                const dataUrl = canvas.toDataURL("image/jpeg", 0.95);
                
                const link = document.createElement('a');
                link.href = dataUrl;
                link.download = `GiftCard_${name.replace(/\s+/g, '_')}.jpg`;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            } catch (err) {
                console.error("Error generating JPG:", err);
                alert("Failed to generate JPG. Please try again.");
            } finally {
                document.body.removeChild(container);
                btn.innerHTML = originalBtnText;
                btn.disabled = false;
            }
        }
    </script>

    <!-- Card Preview Modal for Attendance -->
    <div id="previewModal" class="modal-overlay" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.6); align-items: center; justify-content: center; backdrop-filter: blur(5px);">
        <div class="modal-content" style="background: white; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.25); max-width: 650px; width: 90%; padding: 2rem; border: none; position: relative;">
            <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h3 style="margin: 0;">Card Preview</h3>
                <button class="modal-close" onclick="closePreviewModal()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #94a3b8;">&times;</button>
            </div>
            <div class="modal-body" style="text-align: center; background: #f8fafc; overflow: auto; max-height: 80vh; padding: 20px; border-radius: 12px;">
                <div id="cardPreviewContainer" style="display: block; width: 100%; border-radius: 8px; overflow: hidden;">
                    <!-- Generated Canvas will be appended here -->
                </div>
                <div style="margin-top: 20px; text-align: center;">
                    <a id="downloadCardLink" class="btn btn-primary" style="padding: 12px 30px; font-size: 1.1rem; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; cursor: pointer;">
                        <i class="fas fa-download"></i> Download Card
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://html2canvas.hertzen.com/dist/html2canvas.min.js"></script>
    <script src="../assets/js/global-attendance.js"></script>
    <script>
        // Force reload when navigating back to reflect status changes
        window.addEventListener('pageshow', function(event) {
            if (event.persisted) {
                window.location.reload();
            }
        });
    </script>
</body>
</html>
