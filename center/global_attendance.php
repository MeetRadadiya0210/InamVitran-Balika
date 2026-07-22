<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
checkAuth(['center']);

$center_id = $_SESSION['center_id'] ?? $_SESSION['user_id'];

// Get settings for attendance card download
$settingQuery = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'attendance_card_toggle'");
$settingQuery->execute();
$attendanceToggle = (bool)$settingQuery->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Global Attendance | Center Panel</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;600;700;800;900&display=swap">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/global-attendance.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/center_sidebar.php'; ?>

        <div class="main-content">
            <header>
                <div>
                    <h1>Global Attendance Records</h1>
                    <p style="color: #64748b; font-weight: 500;">Manage and view approved attendance records for your center.</p>
                </div>
                <div style="display: flex; gap: 10px;">
                    <button class="btn" style="background: #10b981; color: white;" onclick="openImportModal()">
                        <i class="fas fa-file-excel"></i> Bulk Update (Excel)
                    </button>
                    <!-- Center can also add manual records if required -->
                    <button class="btn btn-primary" onclick="openAddModal()">
                        <i class="fas fa-plus-circle"></i> Add New Record
                    </button>
                </div>
            </header>

            <!-- Table Container -->
            <div class="table-container fade-in" style="margin-top: 1.5rem; padding: 2rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                    <h3 style="font-family: 'Outfit'; font-weight: 700;">Approved Attendance List</h3>
                    <div>
                        <input type="text" id="searchInput" placeholder="Search by name, ID or mandal..." class="modern-input" style="width: 280px;">
                    </div>
                </div>
                
                <div class="excel-table-wrapper">
                    <table class="excel-table" id="attendanceTable">
                        <thead>
                            <tr>
                                <th>Volunteer Name</th>
                                <th>Balika Name</th>
                                <th>Mother Name</th>
                                <th>Father Name</th>
                                <th>Balika ID</th>
                                <th>Mother ID</th>
                                <th>Father ID</th>
                                <th>Status</th>
                                <th class="center-col">Action</th>
                            </tr>
                        </thead>
                        <tbody id="attendanceTableBody">
                            <!-- Data populated via AJAX -->
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination / Loader -->
                <div id="loader" style="text-align: center; padding: 2rem; color: #64748b; display: none;">
                    <i class="fas fa-spinner fa-spin" style="font-size: 2rem; margin-bottom: 10px;"></i>
                    <p>Loading records...</p>
                </div>
                
                <!-- Pagination Controls -->
                <div id="paginationContainer" style="text-align: center; margin-top: 1.5rem;"></div>
            </div>
        </div>
    </div>

    <!-- Add / Edit Modal -->
    <div id="recordModal" class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Add New Record</h3>
                <button class="modal-close" onclick="closeModal()"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <form id="recordForm">
                    <input type="hidden" id="recordId" name="id">
                    <input type="hidden" id="recordSource" name="source" value="manual">
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Mandal Name *</label>
                            <input type="text" id="mandal_name" name="mandal_name" required>
                        </div>
                        <div class="form-group">
                            <label>Volunteer ID *</label>
                            <input type="number" id="volunteer_id" name="volunteer_id" placeholder="Volunteer DB ID" required>
                        </div>
                    </div>

                    <div class="form-group" style="margin-top: 15px;">
                        <label>Balika Name *</label>
                        <input type="text" id="child_name" name="child_name" required>
                    </div>

                    <div class="form-grid" style="margin-top: 15px;">
                        <div class="form-group">
                            <label>Mother Name *</label>
                            <input type="text" id="mother_name" name="mother_name" required>
                        </div>
                        <div class="form-group">
                            <label>Father Name *</label>
                            <input type="text" id="father_name" name="father_name" required>
                        </div>
                    </div>
                    
                    <div class="form-grid" style="margin-top: 15px;">
                        <div class="form-group">
                            <label>Balika Member ID</label>
                            <input type="text" id="child_smvs_id" name="child_smvs_id">
                        </div>
                        <div class="form-group">
                            <label>Mother Member ID</label>
                            <input type="text" id="mother_smvs_id" name="mother_smvs_id">
                        </div>
                        <div class="form-group">
                            <label>Father Member ID</label>
                            <input type="text" id="father_smvs_id" name="father_smvs_id">
                        </div>
                    </div>
                    
                    <div class="form-group" style="margin-top: 15px;">
                        <label>Status</label>
                        <select id="status" name="status">
                            <option value="approved">Approved</option>
                            <option value="pending">Pending</option>
                        </select>
                    </div>

                    <div style="margin-top: 25px; text-align: right;">
                        <button type="button" class="btn" style="background:#f1f5f9; color:#475569; margin-right:10px;" onclick="closeModal()">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="saveBtn">Save Record</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Card Preview Modal -->
    <div id="previewModal" class="modal-overlay">
        <div class="modal-content" style="max-width: 650px;">
            <div class="modal-header">
                <h3>Card Preview</h3>
                <button class="modal-close" onclick="closePreviewModal()"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body" style="text-align: center; background: #f8fafc; overflow: auto; max-height: 80vh;">
                <div id="cardPreviewContainer" style="display: block; width: 100%; border-radius: 8px; overflow: hidden;">
                    <!-- Generated Canvas will be appended here -->
                </div>
                <div style="margin-top: 20px; text-align: center;">
                    <a id="downloadCardLink" onclick="downloadPatrikaCard(this, event)" class="btn btn-primary" style="padding: 12px 30px; font-size: 1.1rem; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; cursor: pointer;">
                        <i class="fas fa-download"></i> Download Card
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Import CSV Modal -->
    <div id="importModal" class="modal-overlay">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h3>Bulk Update Member IDs</h3>
                <button class="modal-close" onclick="closeImportModal()"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <p style="margin-bottom: 15px; color: #64748b; font-size: 0.9rem;">
                    Upload the modified Excel (.xlsx) file to update Member IDs in bulk. Make sure you do not change the "Record ID" or "Source" columns.
                </p>
                <form id="importForm">
                    <div class="form-group">
                        <label>Select Excel File *</label>
                        <input type="file" id="csv_file" name="csv_file" accept=".xlsx" required style="padding: 10px; border: 2px dashed #cbd5e1; border-radius: 8px; width: 100%;">
                    </div>
                    
                    <!-- Progress / Error messages container -->
                    <div id="importMessage" style="margin-top: 15px; font-weight: 600; font-size: 0.9rem;"></div>

                    <div style="margin-top: 25px; text-align: right;">
                        <button type="button" class="btn" style="background:#f1f5f9; color:#475569; margin-right:10px;" onclick="closeImportModal()">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="importBtn" style="background: #10b981; border: none;">
                            <i class="fas fa-upload"></i> Upload & Update
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Hidden HTML2Canvas Settings -->
    <?php
    $patrikaBgUrl = '../assets/Balikamandal.webp';
    if (!file_exists(__DIR__ . '/../assets/Balikamandal.webp')) {
        $patrikaBgUrl = '../assets/Balikamandal.jpg';
    }
    ?>
    <script>
        const CARD_GENERATION_ENABLED = <?php echo $attendanceToggle ? 'true' : 'false'; ?>;
        const PATRIKA_BG_URL = '<?php echo $patrikaBgUrl; ?>';
    </script>
    <script defer src="https://html2canvas.hertzen.com/dist/html2canvas.min.js"></script>
    <script>const CENTER_ID = <?php echo $center_id; ?>;</script>
    <script defer src="../assets/js/global-attendance.js"></script>
</body>
</html>

