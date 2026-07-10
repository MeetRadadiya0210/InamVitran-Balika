<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
checkAuth(['center']);

$center_id = $_SESSION['center_id'] ?? $_SESSION['user_id'];
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = $_POST['full_name'];
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $dept_id = $_POST['dept_id'];
    $phone = $_POST['phone'];

    try {
        $stmt = $pdo->prepare("INSERT INTO volunteers (center_id, dept_id, full_name, username, password, phone) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$center_id, $dept_id, $full_name, $username, $password, $phone]);
        header("Location: manage_volunteers.php?msg=added");
        exit;
    } catch (PDOException $e) {
        $msg = "Error: Username already exists or database error.";
    }
}

// Fetch departments
$depts = $pdo->query("SELECT * FROM departments")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Volunteer | Center</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/center_sidebar.php'; ?>
        <div class="main-content">
            <header>
                <h1>Add New Volunteer</h1>
                <a href="manage_volunteers.php" class="btn" style="background: #e2e8f0;">Back to List</a>
            </header>

            <div style="background: white; border-radius: 16px; padding: 2.5rem; box-shadow: 0 10px 25px rgba(0,0,0,0.05); max-width: 600px; margin: 2rem auto; border: 1px solid #e2e8f0;">
                <h2 style="margin-bottom: 1.5rem; color: var(--primary); font-family: 'Outfit', sans-serif; border-bottom: 2px solid #f1f5f9; padding-bottom: 10px;"><i class="fas fa-user-plus"></i> Volunteer Details</h2>
                <?php if($msg): ?><div style="color:red; margin-bottom:1rem;"><?php echo $msg; ?></div><?php endif; ?>
                <form method="POST">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label style="font-weight: 600; color: #475569; margin-bottom: 8px; display: block;">Password</label>
                        <div style="position: relative;">
                            <input type="password" name="password" id="passwordField" class="form-control" style="padding-right: 40px; border-radius: 8px; border: 1px solid #cbd5e1;" required>
                            <i class="fas fa-eye toggle-password" style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #94a3b8;" onclick="togglePassword('passwordField', this)"></i>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="text" name="phone" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Department</label>
                        <select name="dept_id" class="form-control" required>
                            <?php foreach($depts as $d): ?>
                            <option value="<?php echo $d['id']; ?>"><?php echo h($d['dept_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1rem;">Create Volunteer Account</button>
                </form>
            </div>
        </div>
    </div>
</body>
<script>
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
</script>
</html>
