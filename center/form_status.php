<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
checkAuth(['center']);

$center_id = $_SESSION['center_id'] ?? $_SESSION['user_id'];
$statusFilter = $_GET['status'] ?? 'pending';

if (!in_array($statusFilter, ['approved', 'pending', 'rejected'])) {
    $statusFilter = 'pending';
}

// Fetch forms based on status
$stmt = $pdo->prepare("SELECT f.*, v.full_name as volunteer_name FROM forms f JOIN volunteers v ON f.volunteer_id = v.id WHERE f.center_id = ? AND f.status = ? ORDER BY f.created_at DESC");
$stmt->execute([$center_id, $statusFilter]);
$forms = $stmt->fetchAll();

$title = ucfirst($statusFilter) . " Applications";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $title; ?> | Center</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=1.1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .status-tabs { display: flex; gap: 10px; margin-bottom: 2rem; border-bottom: 1px solid #e2e8f0; padding-bottom: 1rem; }
        .status-tab { padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: 600; color: #64748b; transition: 0.3s; }
        .status-tab.active.pending { background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa; }
        .status-tab.active.approved { background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; }
        .status-tab.active.rejected { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/center_sidebar.php'; ?>

        <div class="main-content">
            <header>
                <div>
                    <h1><?php echo $title; ?></h1>
                    <p style="color: #64748b;">Manage and review applications filtered by status.</p>
                </div>
            </header>

            <div class="status-tabs">
                <a href="?status=pending" class="status-tab pending <?php echo $statusFilter == 'pending' ? 'active' : ''; ?>">Pending</a>
                <a href="?status=approved" class="status-tab approved <?php echo $statusFilter == 'approved' ? 'active' : ''; ?>">Approved</a>
                <a href="?status=rejected" class="status-tab rejected <?php echo $statusFilter == 'rejected' ? 'active' : ''; ?>">Rejected</a>
            </div>

            <?php if (empty($forms)): ?>
                <div class="stat-card" style="text-align: center; padding: 5rem;">
                    <i class="fas fa-folder-open" style="font-size: 4rem; color: #cbd5e1; margin-bottom: 2rem;"></i>
                    <h2>No <?php echo ucfirst($statusFilter); ?> Forms</h2>
                    <p style="color: var(--secondary);">There are no applications with this status at the moment.</p>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Balika Name</th>
                                <th>Volunteer</th>
                                <th>Standard</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($forms as $f): ?>
                            <tr>
                                <td>
                                    <strong><?php echo h($f['applicant_name']); ?></strong>
                                    <div style="font-size: 0.75rem; color: #64748b;">ID: #<?php echo $f['id']; ?></div>
                                </td>
                                <td><?php echo h($f['volunteer_name']); ?></td>
                                <td><?php echo h($f['standard']); ?></td>
                                <td><?php echo date('d M Y', strtotime($f['created_at'])); ?></td>
                                <td>
                                    <a href="form_filling_reports.php?form_id=<?php echo $f['id']; ?>" class="btn btn-primary" style="padding: 8px 20px; font-size: 0.85rem;">
                                        <?php echo $statusFilter == 'pending' ? 'Review & Action' : 'View Details'; ?>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
