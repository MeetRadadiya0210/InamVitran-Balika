<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
checkAuth(['center']);

$center_id = $_SESSION['center_id'] ?? $_SESSION['user_id'];
$volunteers = $pdo->prepare("SELECT * FROM volunteers WHERE center_id = ? AND dept_id = 1 ORDER BY created_at DESC");
$volunteers->execute([$center_id]);
$volunteers = $volunteers->fetchAll();

// Fetch distinct mandals for autocomplete datalist
$existing_mandals = $pdo->query("SELECT DISTINCT mandal_name FROM forms WHERE mandal_name IS NOT NULL AND mandal_name != '' AND is_archived = 0 ORDER BY mandal_name ASC")->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Balika Sanchalak Volunteer | SMVS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/center_sidebar.php'; ?>

        <div class="main-content">
            <header>
                <div>
                    <h1>Balika Sanchalak Volunteer</h1>
                    <p style="color: #64748b;">Manage volunteers who are responsible for collecting applicant data.</p>
                </div>
                <button class="btn btn-primary" onclick="openModal('addModal')">
                    <i class="fas fa-plus"></i> Add BalSanchalak
                </button>
            </header>

            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Full Name</th>
                            <th>Mandal</th>
                            <th>Username</th>
                            <th>Phone</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($volunteers as $vol): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($vol['full_name']); ?></strong></td>
                            <td><span style="font-weight: 700; color: var(--primary);"><?php echo htmlspecialchars($vol['mandal_name'] ?? 'N/A'); ?></span></td>
                            <td style="color: #64748b;"><?php echo htmlspecialchars($vol['username']); ?></td>
                            <td><?php echo htmlspecialchars($vol['phone']); ?></td>
                            <td>
                                <span class="badge badge-<?php echo $vol['status'] == 'active' ? 'success' : 'danger'; ?>">
                                    <?php echo ucfirst($vol['status']); ?>
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 8px;">
                                    <button class="btn" style="background: #e2e8f0; padding: 6px 12px; font-size: 0.8rem;" onclick='editVol(<?php echo json_encode($vol); ?>)'>Edit</button>
                                    <a href="../api/volunteers.php?action=remove&id=<?php echo $vol['id']; ?>&dept=1" class="btn btn-danger" style="padding: 6px 12px; font-size: 0.8rem;" onclick="return confirm('Delete this volunteer?')">Delete</a>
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
            <h2 style="font-family: 'Outfit'; margin-bottom: 2rem;">Add BalSanchalak</h2>
            <form id="addVolForm">
                <input type="hidden" name="dept_id" value="1">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" class="form-control" placeholder="Enter full name" required>
                </div>
                <div class="form-group">
                    <label>Mandal Name</label>
                    <input type="text" name="mandal_name" class="form-control" placeholder="Enter Mandal name" list="mandalList" required>
                </div>
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" class="form-control" placeholder="Create username" required>
                </div>
                <div class="form-group">
                    <label style="font-weight: 600; color: #475569; margin-bottom: 8px; display: block;">Password</label>
                    <div style="position: relative;">
                        <input type="password" name="password" id="addVolPass" class="form-control" style="padding-right: 40px; border-radius: 8px; border: 1px solid #cbd5e1;" placeholder="Create password" required>
                        <i class="fas fa-eye toggle-password" style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #94a3b8;" onclick="togglePassword('addVolPass', this)"></i>
                    </div>
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone" class="form-control" placeholder="Enter phone number">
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
                    <label>Mandal Name</label>
                    <input type="text" name="mandal_name" id="edit_mandal" class="form-control" list="mandalList" required>
                </div>
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" id="edit_username" class="form-control" required>
                </div>
                <div class="form-group">
                    <label style="font-weight: 600; color: #475569; margin-bottom: 8px; display: block;">New Password (Leave blank to keep same)</label>
                    <div style="position: relative;">
                        <input type="password" name="password" id="editVolPass" class="form-control" style="padding-right: 40px; border-radius: 8px; border: 1px solid #cbd5e1;" placeholder="Enter new password">
                        <i class="fas fa-eye toggle-password" style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #94a3b8;" onclick="togglePassword('editVolPass', this)"></i>
                    </div>
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone" id="edit_phone" class="form-control">
                </div>
                <div class="form-group">
                    <label>Account Status</label>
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

    <datalist id="mandalList">
        <?php foreach ($existing_mandals as $em): ?>
            <option value="<?php echo htmlspecialchars($em); ?>"></option>
        <?php endforeach; ?>
    </datalist>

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
            document.getElementById('edit_mandal').value = vol.mandal_name || '';
            document.getElementById('edit_username').value = vol.username;
            document.getElementById('edit_phone').value = vol.phone;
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
