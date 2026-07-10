<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
checkAuth(['admin']);

// Fetch all centers for the dropdown
$centers = $pdo->query("SELECT id, center_name FROM centers ORDER BY center_name ASC")->fetchAll();

// Fetch all volunteers with center names
$volunteers = $pdo->query("SELECT v.*, c.center_name 
                          FROM volunteers v 
                          JOIN centers c ON v.center_id = c.id 
                          ORDER BY c.center_name ASC, v.full_name ASC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Global Volunteer Management | Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/admin_sidebar.php'; ?>

        <div class="main-content">
            <header>
                <div>
                    <h1>Manage Volunteers</h1>
                    <p style="color: #64748b;">Control all volunteers across every SMVS center.</p>
                </div>
                <button class="btn btn-primary" onclick="openModal('addModal')">
                    <i class="fas fa-plus"></i> Add New Volunteer
                </button>
            </header>

            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Center</th>
                            <th>Volunteer Name</th>
                            <th>Department</th>
                            <th>Assigned Range</th>
                            <th>Username</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($volunteers as $vol): ?>
                        <tr>
                            <td><span class="badge" style="background: #e2e8f0; color: #1e293b; font-weight: 700;"><?php echo h($vol['center_name']); ?></span></td>
                            <td><strong><?php echo h($vol['full_name']); ?></strong></td>
                            <td><?php echo $vol['dept_id'] == 1 ? 'Form Filling' : 'Distribution'; ?></td>
                            <td>
                                <?php 
                                $rangeVal = $vol['std_range'] ?? 'all';
                                if ($rangeVal === 'range_1_2') {
                                    echo '<span class="badge" style="background:#dbeafe; color:#1e40af; font-weight:700;">Junior KG to Std 2</span>';
                                } elseif ($rangeVal === 'range_3_7') {
                                    echo '<span class="badge" style="background:#fef3c7; color:#92400e; font-weight:700;">Std 3 to Std 7</span>';
                                } elseif ($rangeVal === 'range_8_10') {
                                    echo '<span class="badge" style="background:#e0f2fe; color:#0369a1; font-weight:700;">Std 8 to Std 10</span>';
                                } elseif ($rangeVal === 'range_11_up') {
                                    echo '<span class="badge" style="background:#fae8ff; color:#86198f; font-weight:700;">Std 11 to College All</span>';
                                } else {
                                    echo '<span class="badge" style="background:#f1f5f9; color:#475569; font-weight:700;">All Standards</span>';
                                }
                                ?>
                            </td>
                            <td style="color: #64748b;"><?php echo h($vol['username']); ?></td>
                            <td><span class="badge badge-<?php echo $vol['status'] == 'active' ? 'success' : 'danger'; ?>"><?php echo ucfirst($vol['status']); ?></span></td>
                            <td>
                                <div style="display: flex; gap: 8px;">
                                    <button class="btn" style="background: #e2e8f0; padding: 6px 12px; font-size: 0.8rem;" onclick='editVol(<?php echo json_encode($vol); ?>)'>Edit</button>
                                    <a href="../api/volunteers.php?action=remove&id=<?php echo $vol['id']; ?>&from=admin" class="btn btn-danger" style="padding: 6px 12px; font-size: 0.8rem;" onclick="return confirm('Delete this volunteer?')">Delete</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Add Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <h2 style="font-family: 'Outfit'; margin-bottom: 2rem;">Add Global Volunteer</h2>
            <form id="addVolForm">
                <div class="form-group">
                    <label>Select Center</label>
                    <select name="center_id" class="form-control" required>
                        <option value="">-- Choose Center --</option>
                        <?php foreach($centers as $c): ?>
                        <option value="<?php echo $c['id']; ?>"><?php echo h($c['center_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Department</label>
                    <select name="dept_id" class="form-control" required>
                        <option value="1">Form Filling Dept</option>
                        <option value="2">Distribution Dept</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Assigned Standard Range (Only for Distribution)</label>
                    <select name="std_range" class="form-control" required>
                        <option value="all">All Standards</option>
                        <option value="range_1_2">Junior KG to Std 2</option>
                        <option value="range_3_7">Std 3 to Std 7</option>
                        <option value="range_8_10">Std 8 to Std 10</option>
                        <option value="range_11_up">Std 11 to College All</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" class="form-control" placeholder="Full Name" required>
                </div>
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" class="form-control" placeholder="Username" required>
                </div>
                <div class="form-group">
                    <label style="font-weight: 600; color: #475569; margin-bottom: 8px; display: block;">Password</label>
                    <div style="position: relative;">
                        <input type="password" name="password" id="addVolPass" class="form-control" style="padding-right: 40px; border-radius: 8px; border: 1px solid #cbd5e1;" placeholder="Password" required>
                        <i class="fas fa-eye toggle-password" style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #94a3b8;" onclick="togglePassword('addVolPass', this)"></i>
                    </div>
                </div>
                <div style="display: flex; gap: 1rem; margin-top: 2.5rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 2;">Create Volunteer</button>
                    <button type="button" class="btn" style="flex: 1; background: #f1f5f9;" onclick="closeModal('addModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <h2 style="font-family: 'Outfit'; margin-bottom: 2rem;">Edit Volunteer</h2>
            <form id="editVolForm">
                <input type="hidden" name="id" id="edit_id">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" id="edit_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" id="edit_username" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Assigned Standard Range (Only for Distribution)</label>
                    <select name="std_range" id="edit_std_range" class="form-control" required>
                        <option value="all">All Standards</option>
                        <option value="range_1_2">Junior KG to Std 2</option>
                        <option value="range_3_7">Std 3 to Std 7</option>
                        <option value="range_8_10">Std 8 to Std 10</option>
                        <option value="range_11_up">Std 11 to College All</option>
                    </select>
                </div>
                <div class="form-group">
                    <label style="font-weight: 600; color: #475569; margin-bottom: 8px; display: block;">New Password (Leave blank to keep same)</label>
                    <div style="position: relative;">
                        <input type="password" name="password" id="editVolPass" class="form-control" style="padding-right: 40px; border-radius: 8px; border: 1px solid #cbd5e1;" placeholder="Enter new password">
                        <i class="fas fa-eye toggle-password" style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #94a3b8;" onclick="togglePassword('editVolPass', this)"></i>
                    </div>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="edit_status" class="form-control">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div style="display: flex; gap: 1rem; margin-top: 2.5rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 2;">Update Volunteer</button>
                    <button type="button" class="btn" style="flex: 1; background: #f1f5f9;" onclick="closeModal('editModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal(id) { document.getElementById(id).style.display = 'flex'; }
        function closeModal(id) { document.getElementById(id).style.display = 'none'; }

        function togglePassword(fieldId, icon) {
            const field = document.getElementById(fieldId);
            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
                icon.style.color = 'var(--primary)';
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
                icon.style.color = '#94a3b8';
            }
        }

        function editVol(vol) {
            document.getElementById('edit_id').value = vol.id;
            document.getElementById('edit_name').value = vol.full_name;
            document.getElementById('edit_username').value = vol.username;
            document.getElementById('edit_std_range').value = vol.std_range || 'all';
            document.getElementById('edit_status').value = vol.status;
            openModal('editModal');
        }

        document.getElementById('addVolForm').onsubmit = async (e) => {
            e.preventDefault();
            const res = await fetch('../api/volunteers.php?action=add_new', { method: 'POST', body: new FormData(e.target) });
            const data = await res.json();
            if (data.success) location.reload(); else alert(data.message);
        };

        document.getElementById('editVolForm').onsubmit = async (e) => {
            e.preventDefault();
            const res = await fetch('../api/volunteers.php?action=modify', { method: 'POST', body: new FormData(e.target) });
            const data = await res.json();
            if (data.success) location.reload(); else alert(data.message);
        };
    </script>
</body>
</html>
