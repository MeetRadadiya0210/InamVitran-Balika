<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
checkAuth(['admin']);

// Get search/filters
$search = trim($_GET['search'] ?? '');
$std_filter = $_GET['standard'] ?? '';
$center_filter = $_GET['center_id'] ?? '';

// Build Query
$query = "SELECT f.*, v.full_name as vol_name, c.center_name FROM forms f 
          LEFT JOIN volunteers v ON f.volunteer_id = v.id 
          LEFT JOIN centers c ON f.center_id = c.id 
          WHERE f.is_archived = 1";
$params = [];

if ($search !== '') {
    $query .= " AND (f.applicant_name LIKE ? OR f.mobile LIKE ? OR f.token_number LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($std_filter !== '') {
    $query .= " AND f.standard = ?";
    $params[] = $std_filter;
}

if ($center_filter !== '') {
    $query .= " AND f.center_id = ?";
    $params[] = $center_filter;
}

$query .= " ORDER BY f.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$archived_students = $stmt->fetchAll();

// Get centers for dropdown filter
$centers = $pdo->query("SELECT * FROM centers ORDER BY center_name ASC")->fetchAll();

// Get stats
$totalArchived = count($archived_students);
$totalGifts = 0;
foreach ($archived_students as $student) {
    if ($student['gift_distributed'] == 1) {
        $totalGifts++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Global Campaign History | Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/admin_sidebar.php'; ?>

        <div class="main-content">
            <header>
                <div>
                    <h1>Global Campaign History Archive</h1>
                    <p style="color: #64748b; font-weight: 500;">Access all historical, archived records and past events distribution data globally.</p>
                </div>
                <div style="background: var(--primary-light); padding: 8px 16px; border-radius: 8px; border: 1px solid var(--primary-border); display: flex; align-items: center; gap: 8px; color: var(--primary); font-weight: 700; font-size: 0.9rem;">
                    <i class="fas fa-archive"></i> Global Vault Mode
                </div>
            </header>

            <!-- Stats Block -->
            <div class="stats-grid" style="margin-bottom: 2rem;">
                <div class="stat-card" style="border-left: 5px solid #64748b;">
                    <h3>Total Archived Students</h3>
                    <div class="value" style="color: #475569;"><?php echo $totalArchived; ?></div>
                    <div style="margin-top: 10px; font-size: 0.8rem; color: #64748b; font-weight: 600;">Global Historical Archive</div>
                </div>
                <div class="stat-card" style="border-left: 5px solid var(--success);">
                    <h3>Gifts Distributed (Past)</h3>
                    <div class="value" style="color: var(--success);"><?php echo $totalGifts; ?></div>
                    <div style="margin-top: 10px; font-size: 0.8rem; color: #10b981; font-weight: 600;">Successfully Handed Over</div>
                </div>
                <div class="stat-card" style="border-left: 5px solid var(--warning);">
                    <h3>Campaign Vaults</h3>
                    <div class="value" style="color: var(--warning); font-size: 1.8rem; padding: 5px 0;">CENTRAL ARCHIVE</div>
                    <div style="margin-top: 10px; font-size: 0.8rem; color: var(--slate); font-weight: 600;">Syncing all center resets</div>
                </div>
            </div>

            <!-- Filters -->
            <div class="table-container" style="padding: 1.5rem; margin-bottom: 2rem;">
                <form method="GET" style="display: flex; gap: 15px; flex-wrap: wrap; align-items: center;">
                    <div style="flex: 1; min-width: 250px;">
                        <input type="text" name="search" value="<?php echo h($search); ?>" placeholder="Search student name, mobile, token..." style="width:100%; padding:10px; border-radius:8px; border:1px solid #cbd5e1; font-family:'Inter';">
                    </div>
                    <div style="min-width: 180px;">
                        <select name="center_id" style="width:100%; padding:10px; border-radius:8px; border:1px solid #cbd5e1;">
                            <option value="">-- Center (All) --</option>
                            <?php foreach($centers as $c): ?>
                                <option value="<?php echo $c['id']; ?>" <?php echo $center_filter == $c['id'] ? 'selected' : ''; ?>><?php echo h($c['center_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="min-width: 180px;">
                        <select name="standard" style="width:100%; padding:10px; border-radius:8px; border:1px solid #cbd5e1;">
                            <option value="">-- Standard (All) --</option>
                            <?php for($i=1; $i<=12; $i++): ?>
                                <option value="<?php echo $i; ?>" <?php echo $std_filter == $i ? 'selected' : ''; ?>>Standard <?php echo $i; ?></option>
                            <?php endfor; ?>
                            <?php for($s=1; $s<=8; $s++): ?>
                                <option value="College Sem <?php echo $s; ?>" <?php echo $std_filter === "College Sem $s" ? 'selected' : ''; ?>>College Sem <?php echo $s; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary" style="padding: 10px 24px; font-weight:700;"><i class="fas fa-search"></i> Filter Vault</button>
                    <a href="campaign_history.php" class="btn" style="background:#f1f5f9; color:#475569; padding: 10px 20px;">Clear</a>
                </form>
            </div>

            <!-- Archived Data Grid -->
            <div class="table-container" style="overflow-x: auto;">
                <div class="table-header">
                    <h3>Vaulted Campaigns & Distribution History</h3>
                </div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Balika Name</th>
                            <th>Center</th>
                            <th>Standard</th>
                            <th>Mobile</th>
                            <th>Created Date</th>
                            <th>Token No</th>
                            <th>Gift Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($archived_students)): ?>
                            <tr>
                                <td colspan="8" style="text-align: center; color: #64748b; padding: 3rem;">
                                    <i class="fas fa-box-open" style="font-size: 3rem; color: #cbd5e1; margin-bottom: 1rem; display: block;"></i>
                                    No historical/archived campaign data found.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($archived_students as $student): ?>
                            <tr>
                                <td>
                                    <strong><?php echo h($student['applicant_name']); ?></strong>
                                    <div style="font-size:0.75rem; color:#94a3b8; margin-top:2px;">Father: <?php echo h($student['father_name']); ?></div>
                                </td>
                                <td><span style="font-weight: 700; color: var(--primary);"><?php echo h($student['center_name']); ?></span></td>
                                <td><span class="badge" style="background: #f1f5f9; color: #475569;"><?php echo h($student['standard']); ?></span></td>
                                <td><strong><?php echo h($student['mobile']); ?></strong></td>
                                <td><?php echo date('d M Y', strtotime($student['created_at'])); ?></td>
                                <td>
                                    <span style="font-family:'Outfit'; font-weight:700; color:var(--primary); background:var(--primary-light); padding:3px 8px; border-radius:6px; border:1px solid var(--primary-border);">
                                        <?php echo h($student['token_number'] ?: 'N/A'); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($student['gift_distributed'] == 1): ?>
                                        <span class="badge badge-success"><i class="fas fa-check-circle"></i> Distributed</span>
                                        <div style="font-size: 0.7rem; color: #64748b; margin-top: 4px; word-break: break-word;">
                                            <?php echo $student['distributed_at'] ? date('d/m/y H:i', strtotime($student['distributed_at'])) : ''; ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="badge badge-warning"><i class="fas fa-clock"></i> Not Distributed</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button onclick="viewHistoryDetails(<?php echo htmlspecialchars(json_encode($student)); ?>)" class="btn" style="padding:5px 12px; font-size:0.8rem; background:var(--primary); color:white; border:none; border-radius:6px; cursor:pointer;">
                                        <i class="fas fa-info-circle"></i> Details
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal for Detailed Vault View -->
    <div id="detailsModal" class="modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.6); align-items: center; justify-content: center; backdrop-filter: blur(5px);">
        <div class="modal-content" style="background: white; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.25); max-width: 700px; width: 90%; padding: 2rem; border: none; text-align: left; position: relative;">
            <span onclick="closeDetailsModal()" style="position: absolute; right: 20px; top: 15px; font-size: 28px; font-weight: bold; color: #94a3b8; cursor: pointer; transition: color 0.2s;" onmouseover="this.style.color='#ef4444'" onmouseout="this.style.color='#94a3b8'">&times;</span>
            
            <h3 style="color: var(--primary); font-family: 'Outfit'; font-size: 1.4rem; margin-bottom: 1.5rem; border-bottom: 2px solid #e2e8f0; padding-bottom: 8px;">
                <i class="fas fa-box-archive"></i> Vaulted Student Details
            </h3>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                <div>
                    <p style="margin: 6px 0;"><strong>Balika Name:</strong> <span id="mName"></span></p>
                    <p style="margin: 6px 0;"><strong>Father Name:</strong> <span id="mFather"></span></p>
                    <p style="margin: 6px 0;"><strong>Mother Name:</strong> <span id="mMother"></span></p>
                    <p style="margin: 6px 0;"><strong>DOB:</strong> <span id="mDob"></span></p>
                    <p style="margin: 6px 0;"><strong>Gender:</strong> <span id="mGender"></span></p>
                    <p style="margin: 6px 0;"><strong>Mobile:</strong> <span id="mMobile"></span></p>
                    <p style="margin: 6px 0;"><strong>Address:</strong> <span id="mAddress"></span></p>
                </div>
                <div>
                    <p style="margin: 6px 0;"><strong>Center:</strong> <span id="mCenter" style="font-weight:700; color:var(--primary);"></span></p>
                    <p style="margin: 6px 0;"><strong>Standard:</strong> <span id="mStandard" class="badge" style="background:#f1f5f9; color:#475569;"></span></p>
                    <p style="margin: 6px 0;"><strong>School/College:</strong> <span id="mSchool"></span></p>
                    <p style="margin: 6px 0;"><strong>Percentage:</strong> <span id="mPercent"></span></p>
                    <p style="margin: 6px 0;"><strong>Grade:</strong> <span id="mGrade"></span></p>
                    <p style="margin: 6px 0;"><strong>Rank:</strong> <span id="mRank"></span></p>
                    <p style="margin: 6px 0;"><strong>Sabha Type:</strong> <span id="mSabha"></span></p>
                    <p style="margin: 6px 0;"><strong>Mandal Name:</strong> <span id="mMandal"></span></p>
                </div>
            </div>

            <div style="background: #f8fafc; border-radius: 12px; border: 1px solid #e2e8f0; padding: 1rem; margin-top: 15px;">
                <h4 style="margin-top:0; color:var(--primary); font-size:0.95rem; font-family:'Outfit';"><i class="fas fa-qrcode"></i> Token & Distribution Info</h4>
                <div style="display: flex; gap: 20px; align-items: center; flex-wrap: wrap;">
                    <div style="flex: 1;">
                        <p style="margin: 4px 0;"><strong>Token:</strong> <span id="mToken" style="font-weight:700; color:var(--primary);"></span></p>
                        <p style="margin: 4px 0;"><strong>Volunteer:</strong> <span id="mVol"></span></p>
                        <p style="margin: 4px 0;"><strong>Remarks:</strong> <span id="mRemarks"></span></p>
                    </div>
                    <div style="border-left: 2px dashed #cbd5e1; padding-left: 20px; min-width: 200px;">
                        <p style="margin: 4px 0;"><strong>Gift Handover:</strong> <span id="mGift"></span></p>
                        <p style="margin: 4px 0;"><strong>Handed Over At:</strong> <span id="mGiftTime"></span></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    function viewHistoryDetails(data) {
        document.getElementById('mName').innerText = data.applicant_name;
        document.getElementById('mFather').innerText = data.father_name || 'N/A';
        document.getElementById('mMother').innerText = data.mother_name || 'N/A';
        document.getElementById('mDob').innerText = data.dob || 'N/A';
        document.getElementById('mGender').innerText = data.gender || 'N/A';
        document.getElementById('mMobile').innerText = data.mobile || 'N/A';
        document.getElementById('mAddress').innerText = data.address || 'N/A';
        
        document.getElementById('mCenter').innerText = data.center_name || 'N/A';
        document.getElementById('mStandard').innerText = data.standard || 'N/A';
        document.getElementById('mSchool').innerText = data.school_name || 'N/A';
        document.getElementById('mPercent').innerText = data.percentage ? data.percentage + '%' : 'N/A';
        document.getElementById('mGrade').innerText = data.grade || 'N/A';
        document.getElementById('mRank').innerText = data.rank || 'N/A';
        document.getElementById('mSabha').innerText = data.sabha_type || 'N/A';
        document.getElementById('mMandal').innerText = data.mandal_name || 'N/A';
        
        document.getElementById('mToken').innerText = data.token_number || 'N/A';
        document.getElementById('mVol').innerText = data.vol_name || 'N/A';
        document.getElementById('mRemarks').innerText = data.remarks || 'N/A';
        
        const distributed = parseInt(data.gift_distributed) === 1;
        document.getElementById('mGift').innerHTML = distributed 
            ? '<span class="badge badge-success">COMPLETED</span>' 
            : '<span class="badge badge-warning">PENDING</span>';
        document.getElementById('mGiftTime').innerText = distributed && data.distributed_at ? data.distributed_at : 'N/A';

        document.getElementById('detailsModal').style.display = 'flex';
    }

    function closeDetailsModal() {
        document.getElementById('detailsModal').style.display = 'none';
    }

    // Close when clicking outside content
    window.onclick = function(event) {
        const modal = document.getElementById('detailsModal');
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }
    </script>
</body>
</html>
