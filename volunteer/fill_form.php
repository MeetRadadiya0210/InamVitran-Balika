<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
checkAuth(['volunteer']);

if ($_SESSION['dept_id'] != 1) {
    header('Location: dashboard.php');
    exit;
}

$msg = '';

// Fetch center name
$centerStmt = $pdo->prepare("SELECT center_name FROM centers WHERE id = ?");
$centerStmt->execute([$_SESSION['center_id']]);
$center_info = $centerStmt->fetch();
$display_center_name = $center_info['center_name'] ?? 'Shree Swaminarayan Mandir';

// Fetch volunteer's assigned mandal
$volStmt = $pdo->prepare("SELECT mandal_name FROM volunteers WHERE id = ?");
$volStmt->execute([$_SESSION['user_id']]);
$assigned_mandal = $volStmt->fetchColumn() ?: '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $formatName = function($str) {
            return ucwords(strtolower(trim($str)));
        };

        $address = $formatName($_POST['address'] ?? '');
        $address2 = $formatName($_POST['address2'] ?? '');
        $address3 = $formatName($_POST['address3'] ?? '');
        $full_address = $address . ($address2 ? ', ' . $address2 : '') . ($address3 ? ', ' . $address3 : '');
        $full_address = trim(trim($full_address, ', '));

        $applicant_name = $formatName($_POST['applicant_name']) . ' ' . $formatName($_POST['father_name_only'] ?? '') . ' ' . $formatName($_POST['surname'] ?? '');
        $applicant_name = trim(preg_replace('/\s+/', ' ', $applicant_name));

        $stmt = $pdo->prepare("INSERT INTO forms (volunteer_id, center_id, applicant_name, father_name, mother_name, dob, gender, mobile, mother_mobile, address, mandal_name, sabha_type, standard, school_name, percentage, grade, rank, mother_dob, father_dob, child_member_id, father_member_id, mother_member_id, contact_area, remarks) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->execute([
            $_SESSION['user_id'],
            $_SESSION['center_id'],
            $applicant_name,
            $formatName($_POST['father_name']),
            $formatName($_POST['mother_name']),
            $_POST['dob'],
            $_POST['gender'],
            $_POST['mobile'],
            $_POST['mother_mobile'] ?? '',
            $full_address,
            $formatName($_POST['mandal_name']),
            $_POST['sabha_type'],
            $_POST['standard'],
            $formatName($_POST['school_name']),
            str_replace('%', '', trim($_POST['percentage'] ?? '')),
            $_POST['grade'] ?? '',
            $_POST['rank'] ?? '',
            $_POST['mother_dob'] ?: null,
            $_POST['father_dob'] ?: null,
            $_POST['child_member_id'] ?? '',
            $_POST['father_member_id'] ?? '',
            $_POST['mother_member_id'] ?? '',
            $formatName($_POST['contact_area'] ?? ''),
            $_POST['remarks'] ?? ''
        ]);
        $msg = 'Form submitted successfully!';
        header("Location: view_forms.php?msg=success");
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
    <title>Inam Vitran Form 2026 | SMVS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { background: #f8fafc; font-family: 'Inter', sans-serif; }
        .form-outer {
            max-width: 950px;
            margin: 30px auto;
            background: white;
            padding: 50px;
            border: 1px solid #000;
            position: relative;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        }

        .office-use {
            border: 1.5px solid #000;
            width: 200px;
            font-size: 0.75rem;
            text-align: center;
        }
        .office-use table { width: 100%; border-collapse: collapse; }
        .office-use td { border: 1px solid #000; padding: 6px; font-family: 'Outfit', sans-serif; }
        .office-header { background: #000; color: #fff; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; }

        .form-header { text-align: left; }
        .form-header h2 { margin: 0; font-family: 'Outfit', sans-serif; font-weight: 800; font-size: 1.6rem; color: #000; letter-spacing: -0.02em; }
        .form-header p { font-family: 'Outfit', sans-serif; font-weight: 600; margin: 4px 0; font-size: 1.1rem; color: #334155; }
        .form-header h3 { margin: 15px 0 0; font-family: 'Outfit', sans-serif; font-weight: 700; font-size: 1.1rem; border: 2px solid #000; display: inline-block; padding: 6px 25px; border-radius: 4px; text-transform: uppercase; letter-spacing: 1px; }

        .sabha-selection { display: flex; justify-content: flex-start; gap: 25px; margin: 25px 0; font-weight: 600; font-size: 0.9rem; border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0; padding: 15px 0; }
        .sabha-item { display: flex; align-items: center; gap: 8px; cursor: pointer; }

        .mandal-input span { font-weight: 700; font-family: 'Outfit', sans-serif; text-transform: uppercase; font-size: 0.8rem; color: #64748b; }
        .mandal-input input { border: none; border-bottom: 1.5px solid #000; width: 320px; padding: 5px; font-weight: 700; font-size: 1.1rem; color: #000; }

        .main-form-table { width: 100%; border-collapse: collapse; margin-top: 25px; border: 1.5px solid #000; }
        .main-form-table td { padding: 15px; border: 1px solid #000; vertical-align: top; }
        
        .field-num { font-weight: 800; width: 40px; font-family: 'Outfit', sans-serif; font-size: 1.1rem; text-align: center; background: #f1f5f9; }
        .field-label { font-weight: 700; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px; color: #475569; font-family: 'Outfit', sans-serif; }
        
        input[type="text"], input[type="date"], input[type="number"] {
            width: 100%; border: none; border-bottom: 1px dashed #94a3b8; padding: 5px 0; font-size: 1.05rem; font-weight: 500; color: #1e293b; background: transparent; font-family: 'Inter', sans-serif;
        }
        input:focus { outline: none; border-bottom: 2px solid #000; }

        .gender-box { display: inline-flex; border: 1.5px solid #000; padding: 5px 15px; gap: 20px; border-radius: 4px; }
        .gender-label { font-weight: 700; font-family: 'Outfit', sans-serif; text-transform: uppercase; font-size: 0.8rem; color: #64748b; margin-right: 10px; }

        .rules-section { font-size: 0.8rem; border: 1.5px solid #000; padding: 20px; line-height: 1.6; margin-top: 30px; background: #fff; }
        .rules-title { font-weight: 800; text-transform: uppercase; letter-spacing: 1px; font-family: 'Outfit', sans-serif; margin-bottom: 10px; border-bottom: 1px solid #000; display: inline-block; }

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
            <header class="no-print">
                <h1>Fill Application Form</h1>
            </header>

            <?php if ($msg): ?>
                <div class="no-print" style="background: #dcfce7; color: #166534; padding: 1rem; border-radius: 0.5rem; margin-bottom: 1.5rem; border: 1px solid #bbf7d0;">
                    <?php echo $msg; ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="form-outer">
                <div class="form-title-row" style="display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #000; padding-bottom: 20px; margin-bottom: 20px;">
                    <div style="flex: 1;">
                        <h2 style="margin: 0; font-weight: 800; font-size: 1.4rem;">Swaminarayan Mandir Vasna Sanstha (SMVS)</h2>
                        <p style="font-weight: 600; margin: 5px 0; font-size: 1.2rem;"><?php echo h($display_center_name); ?></p>
                        <h3 style="margin: 10px 0 0; font-weight: 700; font-size: 1.1rem; border: 2px solid #000; display: inline-block; padding: 5px 20px; border-radius: 10px;">Inam Vitran Form-2026</h3>
                    </div>
                </div>

                <div class="sabha-selection">
                    <label class="sabha-item"><input type="radio" name="sabha_type" value="Bal Sabha" required> Bal Sabha</label>
                    <label class="sabha-item"><input type="radio" name="sabha_type" value="Kishor Sabha"> Kishor Sabha</label>
                    <label class="sabha-item"><input type="radio" name="sabha_type" value="Yuvak Sabha"> Yuvak Sabha</label>
                    <label class="sabha-item"><input type="radio" name="sabha_type" value="Sanyukta Mandal"> Sanyukta Mandal</label>
                    <label class="sabha-item"><input type="radio" name="sabha_type" value="Area/Gramya"> Area/Gramya</label>
                </div>

                <div class="mandal-gender-row">
                    <div class="mandal-input" style="margin-bottom: 0;">
                        <span>Mandal Name</span><br>
                        <input type="text" name="mandal_name" placeholder="Enter Mandal Name" value="<?php echo htmlspecialchars($assigned_mandal); ?>" required>
                    </div>
                    <div class="gender-section">
                        <span class="gender-label">Gender Selection</span>
                        <div class="gender-box">
                            <label class="sabha-item"><input type="radio" name="gender" value="Male" required> Male</label>
                            <label class="sabha-item"><input type="radio" name="gender" value="Female"> Female</label>
                        </div>
                    </div>
                </div>

                <table class="main-form-table">
                    <tr>
                        <td class="field-num">(1)</td>
                        <td colspan="2">
                            <div class="field-label">Student's Full Name:</div>
                            <div style="display: flex; gap: 10px;">
                                <input type="text" name="applicant_name" placeholder="First Name" required pattern="[A-Za-z\s]+" title="Please write in English only" style="flex: 1;">
                                <input type="text" name="father_name_only" placeholder="Father's Name" pattern="[A-Za-z\s]+" title="Please write in English only" style="flex: 1;">
                                <input type="text" name="surname" placeholder="Surname" pattern="[A-Za-z\s]+" title="Please write in English only" style="flex: 1;">
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="field-num">(2)</td>
                        <td>
                            <div class="field-label">Father's Full Name:</div>
                            <input type="text" name="father_name" required pattern="[A-Za-z\s]+" title="Please write in English only">
                        </td>
                        <td>
                            <div class="field-label">Mother's Full Name:</div>
                            <input type="text" name="mother_name" pattern="[A-Za-z\s]+" title="Please write in English only">
                        </td>
                    </tr>
                    <tr>
                        <td class="field-num">(3)</td>
                        <td>
                            <div class="field-label">Date of Birth (Child):</div>
                            <input type="date" name="dob" required>
                        </td>
                        <td>
                            <div style="display: flex; gap: 15px;">
                                <div style="flex: 1;">
                                    <div class="field-label">Father's Phone No:</div>
                                    <input type="text" name="mobile" required>
                                </div>
                                <div style="flex: 1;">
                                    <div class="field-label">Mother's Phone No:</div>
                                    <input type="text" name="mother_mobile">
                                </div>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="field-num">(4)</td>
                        <td>
                            <div class="field-label">Father's Date of Birth:</div>
                            <input type="date" name="father_dob">
                        </td>
                        <td>
                            <div class="field-label">Mother's Date of Birth:</div>
                            <input type="date" name="mother_dob">
                        </td>
                    </tr>
                    <tr>
                        <td class="field-num">(4)</td>
                        <td colspan="2">
                            <div class="field-label">Residential Address:</div>
                            <input type="text" name="address" placeholder="Line 1" required style="margin-bottom: 5px;">
                            <input type="text" name="address2" placeholder="Line 2" style="margin-bottom: 5px;">
                            <input type="text" name="address3" placeholder="City / Area">
                        </td>
                    </tr>
                    <tr>
                        <td class="field-num">(5)</td>
                        <td style="width: 30%;">
                            <div class="field-label">Passed Standard (Std):</div>
                            <select name="standard" required style="width: 100%; padding: 10px; border: 1px solid #000;">
                                <option value="">Select Standard / Semester</option>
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
                        </td>
                        <td>
                            <div class="field-label">School / College Name:</div>
                            <input type="text" name="school_name" style="border-bottom: 1px solid #000;">
                        </td>
                    </tr>
                    <tr>
                        <td class="field-num">(6)</td>
                        <td colspan="2">
                            <div style="display: flex; gap: 15px;">
                                <div style="flex: 1;">
                                    <div class="field-label">Percentage (%):</div>
                                    <input type="text" name="percentage" style="border-bottom: 1px solid #000;">
                                </div>
                                <div style="flex: 1;">
                                    <div class="field-label">Grade:</div>
                                    <input type="text" name="grade" style="border-bottom: 1px solid #000;">
                                </div>
                                <div style="flex: 1;">
                                    <div class="field-label">Rank:</div>
                                    <input type="text" name="rank" style="border-bottom: 1px solid #000;">
                                </div>
                            </div>
                        </td>
                    </tr>
                </table>

                <div class="rules-section" style="margin-bottom: 20px;">
                    <div class="rules-title">Instructions & Rules:</div>
                    <ul style="padding-left: 20px; margin: 0;">
                        <li>Candidate must be an active member of the designated SMVS Mandal.</li>
                        <li>Original academic marksheets are required for data verification.</li>
                        <li>A minimum of 60% marks in the final examinations is mandatory (Std 1-12).</li>
                        <li>The deadline for form submission is strictly June 21, 2026.</li>
                        <li>Final selection and awarding decisions rest solely with the management committee.</li>
                    </ul>
                </div>

                <!-- SMVS Member ID Box -->
                <div style="margin-top: 25px; border: 1.5px solid #000; padding: 0;">
                    <table class="member-id-table" style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="border: 1px solid #000; padding: 12px; background: #f8fafc; font-weight: 700; width: 40%; font-family: 'Outfit', sans-serif; font-size: 0.85rem; text-transform: uppercase;">Child SMVS Member ID</td>
                            <td style="border: 1px solid #000; padding: 10px;"><input type="text" name="child_member_id" style="border: none; border-bottom: 1px dashed #94a3b8; width: 100%;"></td>
                        </tr>
                        <tr>
                            <td style="border: 1px solid #000; padding: 12px; background: #f8fafc; font-weight: 700; font-family: 'Outfit', sans-serif; font-size: 0.85rem; text-transform: uppercase;">Father SMVS Member ID</td>
                            <td style="border: 1px solid #000; padding: 10px;"><input type="text" name="father_member_id" style="border: none; border-bottom: 1px dashed #94a3b8; width: 100%;"></td>
                        </tr>
                        <tr>
                            <td style="border: 1px solid #000; padding: 12px; background: #f8fafc; font-weight: 700; font-family: 'Outfit', sans-serif; font-size: 0.85rem; text-transform: uppercase;">Mother SMVS Member ID</td>
                            <td style="border: 1px solid #000; padding: 10px;"><input type="text" name="mother_member_id" style="border: none; border-bottom: 1px dashed #94a3b8; width: 100%;"></td>
                        </tr>
                        <tr>
                            <td style="border: 1px solid #000; padding: 12px; background: #f8fafc; font-weight: 700; font-family: 'Outfit', sans-serif; font-size: 0.85rem; text-transform: uppercase;">Contact Area (Sapark Area)</td>
                            <td style="border: 1px solid #000; padding: 10px;"><input type="text" name="contact_area" style="border: none; border-bottom: 1px dashed #94a3b8; width: 100%;"></td>
                        </tr>
                    </table>
                </div>

                <!-- Special Remarks / Notes Section -->
                <div style="margin-top: 25px; border: 2px dashed #f59e0b; background: #fffbeb; padding: 20px; border-radius: 8px;">
                    <div style="font-weight: 800; font-family: 'Outfit', sans-serif; font-size: 1.1rem; color: #d97706; margin-bottom: 10px; text-transform: uppercase;">
                        <i class="fas fa-comment-dots" style="margin-right: 8px;"></i> Special Remarks / Note (Optional)
                    </div>
                    <textarea name="remarks" rows="3" style="width: 100%; border: 1px solid #fcd34d; padding: 12px; font-family: 'Inter', sans-serif; font-size: 1rem; border-radius: 6px; resize: vertical; outline: none; background: #fff; box-sizing: border-box;" placeholder="Write any additional information, notes, or special circumstances here..."></textarea>
                </div>

                <div style="text-align: center; margin-top: 40px;" class="no-print">
                    <button type="submit" class="btn btn-primary" style="padding: 15px 60px; font-size: 1.2rem; font-family: 'Outfit', sans-serif; font-weight: 700; border-radius: 8px; text-transform: uppercase; letter-spacing: 1px;">Confirm & Submit Application</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Real-time Form Draft Autosave & Auto-Recovery Module -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.querySelector('form');
        const storageKey = 'inam_vitran_form_draft_<?php echo $_SESSION['user_id']; ?>';

        // 1. Restore saved form draft on page load
        const savedData = localStorage.getItem(storageKey);
        if (savedData) {
            try {
                const data = JSON.parse(savedData);
                Object.keys(data).forEach(key => {
                    if (key === 'mandal_name') return;
                    const elements = form.elements[key];
                    if (elements) {
                        if (elements.length && elements[0].type === 'radio') {
                            // Handle radio buttons groups
                            Array.from(elements).forEach(radio => {
                                if (radio.value === data[key]) {
                                    radio.checked = true;
                                }
                            });
                        } else if (elements.type === 'checkbox') {
                            elements.checked = data[key];
                        } else {
                            elements.value = data[key];
                        }
                    }
                });
            } catch (e) {
                console.error('Error recovering form draft:', e);
            }
        }

        // 2. Listen to input changes and save draft in real-time
        form.addEventListener('input', saveDraft);
        form.addEventListener('change', saveDraft);

        function saveDraft() {
            const data = {};
            const formData = new FormData(form);
            
            formData.forEach((value, key) => {
                const element = form.elements[key];
                if (element && element.type !== 'password' && key !== 'mandal_name') {
                    data[key] = value;
                }
            });

            // Double check radio buttons explicitly
            form.querySelectorAll('input[type="radio"]:checked').forEach(radio => {
                data[radio.name] = radio.value;
            });

            localStorage.setItem(storageKey, JSON.stringify(data));
        }

        // 3. Clear draft only when form is successfully submitted
        form.addEventListener('submit', function() {
            localStorage.removeItem(storageKey);
        });
    });
    </script>
</body>
</html>
