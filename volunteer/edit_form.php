<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
checkAuth(['volunteer']);

// Run migration dynamically to ensure resubmit_count exists
try {
    $pdo->exec("ALTER TABLE forms ADD COLUMN resubmit_count INT DEFAULT 0");
} catch (PDOException $e) {
    // Ignore error if column already exists
}

$form_id = $_GET['id'] ?? null;
if (!$form_id) { header('Location: view_forms.php'); exit; }

// Fetch the form data
$stmt = $pdo->prepare("SELECT * FROM forms WHERE id = ? AND volunteer_id = ?");
$stmt->execute([$form_id, $_SESSION['user_id']]);
$form = $stmt->fetch();

if (!$form) { die("Form not found or access denied."); }

// Parse address into three lines
$addr_parts = explode(', ', $form['address']);
$addr1 = $addr_parts[0] ?? '';
$addr2 = $addr_parts[1] ?? '';
$addr3 = isset($addr_parts[2]) ? implode(', ', array_slice($addr_parts, 2)) : '';

// Fetch center name
$centerStmt = $pdo->prepare("SELECT center_name FROM centers WHERE id = ?");
$centerStmt->execute([$_SESSION['center_id']]);
$center_info = $centerStmt->fetch();
$display_center_name = $center_info['center_name'] ?? 'Shree Swaminarayan Mandir';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $address = trim($_POST['address'] ?? '');
        $address2 = trim($_POST['address2'] ?? '');
        $address3 = trim($_POST['address3'] ?? '');
        $full_address = $address . ($address2 ? ', ' . $address2 : '') . ($address3 ? ', ' . $address3 : '');

        // Determine resubmit count increment
        $current_status = $form['status'] ?? 'pending';
        $resubmit_count = intval($form['resubmit_count'] ?? 0);
        if ($current_status === 'rejected') {
            $resubmit_count += 1;
        }

        $stmt = $pdo->prepare("UPDATE forms SET applicant_name=?, father_name=?, mother_name=?, dob=?, gender=?, mobile=?, mother_mobile=?, address=?, mandal_name=?, sabha_type=?, standard=?, school_name=?, percentage=?, grade=?, rank=?, mother_dob=?, father_dob=?, child_member_id=?, father_member_id=?, mother_member_id=?, contact_area=?, remarks=?, status='pending', rejection_reason='', resubmit_count=? WHERE id=? AND volunteer_id=?");
        
        $stmt->execute([
            $_POST['applicant_name'],
            $_POST['father_name'],
            $_POST['mother_name'],
            $_POST['dob'],
            $_POST['gender'],
            $_POST['mobile'],
            $_POST['mother_mobile'] ?? '',
            $full_address,
            $_POST['mandal_name'],
            $_POST['sabha_type'],
            $_POST['standard'],
            $_POST['school_name'],
            str_replace('%', '', trim($_POST['percentage'] ?? '')),
            $_POST['grade'] ?? '',
            $_POST['rank'] ?? '',
            $_POST['mother_dob'] ?: null,
            $_POST['father_dob'] ?: null,
            $_POST['child_member_id'] ?? '',
            $_POST['father_member_id'] ?? '',
            $_POST['mother_member_id'] ?? '',
            $_POST['contact_area'] ?? '',
            $_POST['remarks'] ?? '',
            $resubmit_count,
            $form_id,
            $_SESSION['user_id']
        ]);
        header("Location: view_forms.php?msg=edited");
        exit;
    } catch (PDOException $e) {
        $msg = 'Error: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Inam Vitran Form | SMVS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        body { background: #f8fafc; font-family: 'Inter', sans-serif; }
        .form-outer { max-width: 950px; margin: 30px auto; background: white; padding: 50px; border: 1px solid #000; position: relative; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1); }
        .office-use { border: 1.5px solid #000; width: 200px; font-size: 0.75rem; text-align: center; }
        .office-use table { width: 100%; border-collapse: collapse; }
        .office-use td { border: 1px solid #000; padding: 6px; font-family: 'Outfit', sans-serif; }
        .office-header { background: #000; color: #fff; font-weight: 700; text-transform: uppercase; }
        .form-header h2 { margin: 0; font-family: 'Outfit', sans-serif; font-weight: 800; font-size: 1.6rem; color: #000; }
        .form-header p { font-family: 'Outfit', sans-serif; font-weight: 600; margin: 4px 0; font-size: 1.1rem; }
        .form-header h3 { margin: 15px 0 0; font-family: 'Outfit', sans-serif; font-weight: 700; font-size: 1.1rem; border: 2px solid #000; display: inline-block; padding: 6px 25px; border-radius: 4px; }
        .sabha-selection { display: flex; gap: 25px; margin: 25px 0; font-weight: 600; font-size: 0.9rem; border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0; padding: 15px 0; }
        .sabha-item { display: flex; align-items: center; gap: 8px; cursor: pointer; }
        .mandal-input span { font-weight: 700; font-family: 'Outfit', sans-serif; text-transform: uppercase; font-size: 0.8rem; color: #64748b; }
        .mandal-input input { border: none; border-bottom: 1.5px solid #000; width: 320px; padding: 5px; font-weight: 700; font-size: 1.1rem; }
        .main-form-table { width: 100%; border-collapse: collapse; margin-top: 25px; border: 1.5px solid #000; }
        .main-form-table td { padding: 15px; border: 1px solid #000; vertical-align: top; }
        .field-num { font-weight: 800; width: 40px; font-family: 'Outfit', sans-serif; font-size: 1.1rem; text-align: center; background: #f1f5f9; }
        .field-label { font-weight: 700; font-size: 0.75rem; text-transform: uppercase; margin-bottom: 8px; color: #475569; font-family: 'Outfit', sans-serif; }
        input[type="text"], input[type="date"], input[type="number"] { width: 100%; border: none; border-bottom: 1px dashed #94a3b8; padding: 5px 0; font-size: 1.05rem; font-weight: 500; background: transparent; font-family: 'Inter', sans-serif; }
        input:focus { outline: none; border-bottom: 2px solid #000; }
        .gender-box { display: inline-flex; border: 1.5px solid #000; padding: 5px 15px; gap: 20px; border-radius: 4px; }
        .gender-label { font-weight: 700; font-family: 'Outfit', sans-serif; text-transform: uppercase; font-size: 0.8rem; color: #64748b; margin-right: 10px; }

        .mandal-gender-row { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; gap: 20px; }
        .gender-section { display: flex; align-items: center; }

        @media print {
            body { background: white; }
            .sidebar, header, .no-print { display: none !important; }
            .main-content { margin: 0 !important; padding: 0 !important; }
            .form-outer { border: 2px solid #000 !important; box-shadow: none !important; margin: 0; padding: 30px; width: 100%; }
        }

        @media (max-width: 768px) {
            .form-outer { padding: 20px 15px; border: none; }
            .form-header h2 { font-size: 1.2rem; }
            .sabha-selection { flex-direction: column; gap: 10px; }
            .mandal-input input { width: 100%; }
            .main-form-table, .main-form-table td { display: block; width: 100% !important; border: none; }
            .main-form-table tr { display: flex; flex-direction: column; border: 1.5px solid #000; margin-bottom: 10px; }
            .field-num { width: 100% !important; text-align: left; padding: 5px 15px !important; }
            .gender-box { width: 100%; justify-content: space-around; }
            .form-title-row { flex-direction: column; gap: 20px; align-items: flex-start !important; }
            .office-use { width: 100%; }
            .mandal-gender-row { flex-direction: column; align-items: flex-start; }
            .mandal-gender-row > div { width: 100%; }
            .gender-section { flex-direction: column; align-items: flex-start; gap: 10px; }
            .member-id-table, .member-id-table tbody, .member-id-table tr, .member-id-table td { display: block; width: 100% !important; }
            .member-id-table td { border-bottom: 1px solid #000; }
        }

        @media (max-width: 576px) {
            .main-form-table td div[style*="display: flex"] {
                flex-direction: column !important;
                gap: 12px !important;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/volunteer_sidebar.php'; ?>

        <div class="main-content">
            <header>
                <h1>Edit Form (ID: #<?php echo $form_id; ?>)</h1>
                <a href="view_forms.php" class="btn" style="background: #e2e8f0;">Back to List</a>
            </header>

            <?php if ($msg): ?>
                <div style="background: #fee2e2; color: #b91c1c; padding: 1rem; border-radius: 0.5rem; margin-bottom: 1.5rem;"><?php echo $msg; ?></div>
            <?php endif; ?>

            <form method="POST" class="form-outer">
                <div class="form-title-row" style="display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #000; padding-bottom: 20px; margin-bottom: 20px;">
                    <div style="flex: 1;">
                        <h2>Swaminarayan Mandir Vasna Sanstha (SMVS)</h2>
                        <p><?php echo h($display_center_name); ?></p>
                        <h3>Inam Vitran Form-2026</h3>
                    </div>
                </div>

                <div class="sabha-selection">
                    <?php $sabhas = ['Bal Sabha', 'Kishor Sabha', 'Yuvak Sabha', 'Sanyukta Mandal', 'Area/Gramya']; ?>
                    <?php foreach ($sabhas as $sabha): ?>
                    <label class="sabha-item">
                        <input type="radio" name="sabha_type" value="<?php echo $sabha; ?>" <?php echo $form['sabha_type'] == $sabha ? 'checked' : ''; ?>> <?php echo $sabha; ?>
                    </label>
                    <?php endforeach; ?>
                </div>

                <div class="mandal-gender-row">
                    <div class="mandal-input">
                        <span>Mandal Name</span><br>
                        <input type="text" name="mandal_name" value="<?php echo h($form['mandal_name']); ?>">
                    </div>
                    <div class="gender-section">
                        <span class="gender-label">Gender Selection</span>
                        <div class="gender-box">
                            <label><input type="radio" name="gender" value="Male" <?php echo $form['gender'] == 'Male' ? 'checked' : ''; ?>> Male</label>
                            <label><input type="radio" name="gender" value="Female" <?php echo $form['gender'] == 'Female' ? 'checked' : ''; ?>> Female</label>
                        </div>
                    </div>
                </div>

                <table class="main-form-table">
                    <tr>
                        <td class="field-num">(1)</td>
                        <td colspan="2">
                            <div class="field-label">Student's Full Name:</div>
                            <input type="text" name="applicant_name" value="<?php echo h($form['applicant_name']); ?>" required>
                        </td>
                    </tr>
                    <tr>
                        <td class="field-num">(2)</td>
                        <td>
                            <div class="field-label">Father's Full Name:</div>
                            <input type="text" name="father_name" value="<?php echo h($form['father_name']); ?>" required>
                        </td>
                        <td>
                            <div class="field-label">Mother's Full Name:</div>
                            <input type="text" name="mother_name" value="<?php echo h($form['mother_name']); ?>">
                        </td>
                    </tr>
                    <tr>
                        <td class="field-num">(3)</td>
                        <td>
                            <div class="field-label">Date of Birth (Child):</div>
                            <input type="date" name="dob" value="<?php echo $form['dob']; ?>" required>
                        </td>
                        <td>
                            <div style="display: flex; gap: 15px;">
                                <div style="flex: 1;">
                                    <div class="field-label">Father's Phone No:</div>
                                    <input type="text" name="mobile" value="<?php echo h($form['mobile']); ?>" required>
                                </div>
                                <div style="flex: 1;">
                                    <div class="field-label">Mother's Phone No:</div>
                                    <input type="text" name="mother_mobile" value="<?php echo h($form['mother_mobile'] ?? ''); ?>">
                                </div>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="field-num">(4)</td>
                        <td>
                            <div class="field-label">Father's Date of Birth:</div>
                            <input type="date" name="father_dob" value="<?php echo $form['father_dob']; ?>">
                        </td>
                        <td>
                            <div class="field-label">Mother's Date of Birth:</div>
                            <input type="date" name="mother_dob" value="<?php echo $form['mother_dob']; ?>">
                        </td>
                    </tr>
                    <tr>
                        <td class="field-num">(5)</td>
                        <td colspan="2">
                            <div class="field-label">Residential Address:</div>
                            <input type="text" name="address" value="<?php echo h($addr1); ?>" placeholder="Line 1" required style="margin-bottom: 5px;">
                            <input type="text" name="address2" value="<?php echo h($addr2); ?>" placeholder="Line 2" style="margin-bottom: 5px;">
                            <input type="text" name="address3" value="<?php echo h($addr3); ?>" placeholder="City / Area">
                        </td>
                    </tr>
                    <tr>
                        <td class="field-num">(6)</td>
                        <td>
                            <div class="field-label">Passed Standard (Std):</div>
                            <select name="standard" required style="width: 100%; padding: 10px; border: 1px solid #000;">
                                <option value="">Select Standard / Semester</option>
                                <optgroup label="Pre-Primary">
                                    <option value="Balvatika" <?php echo $form['standard'] == 'Balvatika' ? 'selected' : ''; ?>>Balvatika</option>
                                    <option value="Junior KG" <?php echo $form['standard'] == 'Junior KG' ? 'selected' : ''; ?>>Junior KG</option>
                                    <option value="Senior KG" <?php echo $form['standard'] == 'Senior KG' ? 'selected' : ''; ?>>Senior KG</option>
                                </optgroup>
                                <optgroup label="School">
                                    <?php for($i=1; $i<=12; $i++): ?>
                                        <option value="Std <?php echo $i; ?>" <?php echo $form['standard'] == "Std $i" ? 'selected' : ''; ?>>Std <?php echo $i; ?></option>
                                    <?php endfor; ?>
                                </optgroup>
                                <optgroup label="College">
                                    <?php for($i=1; $i<=8; $i++): ?>
                                        <option value="Sem <?php echo $i; ?>" <?php echo $form['standard'] == "Sem $i" ? 'selected' : ''; ?>>Sem <?php echo $i; ?></option>
                                    <?php endfor; ?>
                                </optgroup>
                            </select>
                        </td>
                        <td>
                            <div class="field-label">School / College Name:</div>
                            <input type="text" name="school_name" value="<?php echo h($form['school_name']); ?>" style="border-bottom: 1px solid #000;">
                        </td>
                    </tr>
                    <tr>
                        <td class="field-num">(7)</td>
                        <td colspan="2">
                            <div style="display: flex; gap: 15px;">
                                <div style="flex: 1;">
                                    <div class="field-label">Percentage (%):</div>
                                    <input type="text" name="percentage" value="<?php echo h($form['percentage']); ?>" style="border-bottom: 1px solid #000;">
                                </div>
                                <div style="flex: 1;">
                                    <div class="field-label">Grade:</div>
                                    <input type="text" name="grade" value="<?php echo h($form['grade']); ?>" style="border-bottom: 1px solid #000;">
                                </div>
                                <div style="flex: 1;">
                                    <div class="field-label">Rank:</div>
                                    <input type="text" name="rank" value="<?php echo h($form['rank']); ?>" style="border-bottom: 1px solid #000;">
                                </div>
                            </div>
                        </td>
                    </tr>
                </table>

                <div style="margin-top: 25px; border: 1.5px solid #000; padding: 0;">
                    <table class="member-id-table" style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="border: 1px solid #000; padding: 12px; background: #f8fafc; font-weight: 700; width: 40%;">Child SMVS Member ID</td>
                            <td style="border: 1px solid #000; padding: 10px;"><input type="text" name="child_member_id" value="<?php echo h($form['child_member_id']); ?>"></td>
                        </tr>
                        <tr>
                            <td style="border: 1px solid #000; padding: 12px; background: #f8fafc; font-weight: 700;">Father SMVS Member ID</td>
                            <td style="border: 1px solid #000; padding: 10px;"><input type="text" name="father_member_id" value="<?php echo h($form['father_member_id']); ?>"></td>
                        </tr>
                        <tr>
                            <td style="border: 1px solid #000; padding: 12px; background: #f8fafc; font-weight: 700;">Mother SMVS Member ID</td>
                            <td style="border: 1px solid #000; padding: 10px;"><input type="text" name="mother_member_id" value="<?php echo h($form['mother_member_id']); ?>"></td>
                        </tr>
                        <tr>
                            <td style="border: 1px solid #000; padding: 12px; background: #f8fafc; font-weight: 700;">Contact Area (Sapark Area)</td>
                            <td style="border: 1px solid #000; padding: 10px;"><input type="text" name="contact_area" value="<?php echo h($form['contact_area']); ?>"></td>
                        </tr>
                    </table>
                </div>

                <div style="text-align: center; margin-top: 40px;">
                    <button type="submit" class="btn btn-primary" style="padding: 15px 60px; font-weight: 700;">Update & Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
