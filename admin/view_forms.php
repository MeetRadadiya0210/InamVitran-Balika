<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
checkAuth(['admin']);

$stmt = $pdo->prepare("SELECT f.*, c.center_name, v.full_name as volunteer_name FROM forms f JOIN centers c ON f.center_id = c.id JOIN volunteers v ON f.volunteer_id = v.id ORDER BY f.created_at DESC");
$stmt->execute();
$forms = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Applications | Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/admin_sidebar.php'; ?>
        <div class="main-content">
            <header style="display: flex; justify-content: space-between; align-items: center;">
                <h1>Global Applications View</h1>
                <div style="display: flex; gap: 10px;">
                    <a href="../api/export_forms.php" class="btn btn-primary"><i class="fas fa-file-excel"></i> Export to Excel</a>
                    <a href="../api/export_global.php" class="btn" style="background: #10b981; color: white;"><i class="fas fa-globe"></i> Export Global</a>
                </div>
            </header>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Balika</th>
                            <th>Center</th>
                            <th>Volunteer</th>
                            <th>Standard</th>
                            <th>Rank</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($forms as $f): ?>
                        <tr>
                            <td>#<?php echo $f['id']; ?></td>
                            <td><?php echo h($f['applicant_name']); ?></td>
                            <td><?php echo h($f['center_name']); ?></td>
                            <td><?php echo h($f['volunteer_name']); ?></td>
                            <td><?php echo h($f['standard']); ?></td>
                            <td><?php echo h($f['rank']); ?></td>
                            <td><?php echo date('d M Y', strtotime($f['created_at'])); ?></td>
                            <td><a href="form_filling_reports.php?form_id=<?php echo $f['id']; ?>" class="btn btn-primary" style="padding: 5px 15px; font-size: 0.8rem;">View Details</a></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
