<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
checkAuth(['center']);

$center_id = $_SESSION['center_id'] ?? $_SESSION['user_id'];
$success_msg = '';
$error_msg = '';

// Generate valid standards array
$valid_standards = ['Balvatika', 'Junior KG', 'Senior KG'];
for($i=1; $i<=12; $i++) $valid_standards[] = "Std $i";
for($i=1; $i<=8; $i++) $valid_standards[] = "Sem $i";

// Handle POST request to update standards
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['messy_val']) && isset($_POST['clean_val'])) {
    try {
        $pdo->beginTransaction();
        $updateStmt = $pdo->prepare("UPDATE forms SET standard = ? WHERE standard = ? AND center_id = ?");
        $updated_forms = 0;

        foreach ($_POST['messy_val'] as $index => $messy_value) {
            $clean_value = $_POST['clean_val'][$index] ?? '';
            
            // Only update if a clean value was selected
            if (!empty($clean_value) && in_array($clean_value, $valid_standards)) {
                $updateStmt->execute([$clean_value, $messy_value, $center_id]);
                $updated_forms += $updateStmt->rowCount();
            }
        }
        
        $pdo->commit();
        if ($updated_forms > 0) {
            $success_msg = "Successfully fixed $updated_forms forms!";
        } else {
            $error_msg = "No forms were updated. Please select a valid standard.";
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        $error_msg = "Error updating database: " . $e->getMessage();
    }
}

// Fetch all unrecognized/messy standards from the database
$placeholders = implode(',', array_fill(0, count($valid_standards), '?'));
$stmt = $pdo->prepare("SELECT standard, COUNT(*) as cnt FROM forms WHERE center_id = ? AND standard NOT IN ($placeholders) GROUP BY standard ORDER BY cnt DESC");
$params = array_merge([$center_id], $valid_standards);
$stmt->execute($params);
$messy_records = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Cleanup Tool | Inam-Vitran</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=1.2">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .cleanup-card {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: var(--shadow);
            border: 1px solid #e2e8f0;
            max-width: 900px;
            margin: 0 auto;
        }
        .messy-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem;
            border-bottom: 1px solid #f1f5f9;
            gap: 1rem;
        }
        .messy-row:last-child {
            border-bottom: none;
        }
        .messy-row:hover {
            background: #f8fafc;
        }
        .messy-name {
            font-weight: 700;
            color: #ef4444;
            font-size: 1.1rem;
            background: #fee2e2;
            padding: 4px 12px;
            border-radius: 8px;
            display: inline-block;
        }
        .messy-count {
            color: #64748b;
            font-size: 0.9rem;
            font-weight: 600;
        }
        .clean-select {
            padding: 10px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            color: #1e293b;
            outline: none;
            width: 250px;
            cursor: pointer;
        }
        .clean-select:focus {
            border-color: var(--primary);
        }
        .btn-fix {
            background: var(--primary);
            color: white;
            padding: 14px 28px;
            border: none;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            width: 100%;
            margin-top: 2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: 0 4px 15px rgba(37, 99, 235, 0.2);
        }
        .btn-fix:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(37, 99, 235, 0.3);
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/center_sidebar.php'; ?>

        <div class="main-content">
            <header style="margin-bottom: 2rem;">
                <h1><i class="fas fa-broom" style="color: var(--primary);"></i> Data Cleanup Tool</h1>
                <p style="color: #64748b;">Easily map unrecognized standard names to their correct categories.</p>
            </header>

            <div class="cleanup-card">
                <?php if ($success_msg): ?>
                    <div style="background: #dcfce7; color: #166534; padding: 1rem; border-radius: 10px; font-weight: 600; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-check-circle"></i> <?php echo $success_msg; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error_msg): ?>
                    <div style="background: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 10px; font-weight: 600; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error_msg; ?>
                    </div>
                <?php endif; ?>

                <?php if (empty($messy_records)): ?>
                    <div style="text-align: center; padding: 4rem 2rem;">
                        <i class="fas fa-check-circle" style="font-size: 4rem; color: #10b981; margin-bottom: 1rem;"></i>
                        <h2 style="color: #1e293b; font-family: 'Outfit';">All Data is Clean!</h2>
                        <p style="color: #64748b; font-size: 1.1rem;">There are no unrecognized or messy standard names in your database. Good job!</p>
                        <a href="form_filling_reports.php" class="btn" style="background: #e2e8f0; color: #475569; padding: 10px 20px; border-radius: 10px; font-weight: 600; text-decoration: none; display: inline-block; margin-top: 1.5rem;">Go to Reports</a>
                    </div>
                <?php else: ?>
                    <div style="background: #eff6ff; padding: 1rem 1.5rem; border-radius: 10px; margin-bottom: 2rem; border: 1px solid #bfdbfe;">
                        <h3 style="color: #1d4ed8; margin: 0 0 0.5rem 0; font-family: 'Outfit';"><i class="fas fa-info-circle"></i> Instructions</h3>
                        <p style="color: #1e40af; margin: 0; font-size: 0.95rem;">Below is a list of incorrect standard names found in your submitted forms. For each incorrect name, select the <b>correct standard</b> from the dropdown and click "Fix All Records".</p>
                    </div>

                    <form method="POST" action="">
                        <div style="border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;">
                            <div style="background: #f8fafc; padding: 1rem; display: flex; justify-content: space-between; border-bottom: 2px solid #e2e8f0; font-weight: 700; color: #475569;">
                                <div style="flex: 1;">Incorrect Text Found in Database</div>
                                <div style="width: 250px;">Map to Correct Standard</div>
                            </div>
                            
                            <?php foreach ($messy_records as $idx => $record): ?>
                            <div class="messy-row">
                                <div style="flex: 1;">
                                    <div class="messy-name"><?php echo h($record['standard']); ?></div>
                                    <div class="messy-count">Found in <?php echo $record['cnt']; ?> form(s)</div>
                                    <input type="hidden" name="messy_val[]" value="<?php echo h($record['standard']); ?>">
                                </div>
                                <div>
                                    <select name="clean_val[]" class="clean-select">
                                        <option value="">-- Ignore --</option>
                                        <optgroup label="Pre-Primary">
                                            <option value="Balvatika">Balvatika</option>
                                            <option value="Junior KG">Junior KG</option>
                                            <option value="Senior KG">Senior KG</option>
                                        </optgroup>
                                        <optgroup label="School">
                                            <?php for($i=1; $i<=12; $i++): ?>
                                                <option value="Std <?php echo $i; ?>">Std <?php echo $i; ?></option>
                                            <?php endfor; ?>
                                        </optgroup>
                                        <optgroup label="College">
                                            <?php for($i=1; $i<=8; $i++): ?>
                                                <option value="Sem <?php echo $i; ?>">Sem <?php echo $i; ?></option>
                                            <?php endfor; ?>
                                        </optgroup>
                                    </select>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <button type="submit" class="btn-fix">
                            <i class="fas fa-magic"></i> Fix All Records Automatically
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
