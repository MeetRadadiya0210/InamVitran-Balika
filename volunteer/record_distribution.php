<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
checkAuth(['volunteer']);

if ($_SESSION['dept_id'] != 2) {
    header('Location: dashboard.php');
    exit;
}

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['manual_submit'])) {
    try {
        $stmt = $pdo->prepare("INSERT INTO distribution_records (volunteer_id, center_id, receiver_name, receiver_mobile, item_name, quantity, distribution_date, remarks) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $_SESSION['user_id'],
            $_SESSION['center_id'],
            $_POST['receiver_name'],
            $_POST['receiver_mobile'],
            $_POST['item_name'],
            $_POST['quantity'],
            $_POST['distribution_date'],
            $_POST['remarks']
        ]);
        $msg = 'Distribution recorded successfully!';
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
    <title>Record Distribution | Inam-Vitran</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <style>
        .tabs-header {
            display: flex;
            gap: 10px;
            margin-bottom: 2rem;
            background: #f1f5f9;
            padding: 6px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
        .tab-btn {
            flex: 1;
            padding: 12px 20px;
            border: none;
            background: transparent;
            border-radius: 8px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            color: #64748b;
            font-size: 0.95rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .tab-btn.active {
            background: white;
            color: var(--primary);
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }
        .record-container {
            background: white;
            padding: 2.5rem;
            border-radius: 1.5rem;
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1);
            max-width: 600px;
            margin: 0 auto;
            border: 1px solid #e2e8f0;
        }
        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 600; color: var(--text-dark); }
        .form-group input, .form-group textarea, .form-group select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid var(--border);
            border-radius: 0.75rem;
            font-size: 1rem;
        }
        .btn-scanner {
            background: linear-gradient(135deg, #6366f1, #4f46e5);
            color: white;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.4);
            border: none;
            padding: 12px 24px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }
        .btn-scanner:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(99, 102, 241, 0.5);
        }
        .student-details-card {
            background: #f8fafc;
            border: 2px solid #e2e8f0;
            border-radius: 16px;
            padding: 1.5rem;
            margin-top: 1.5rem;
            display: none;
            text-align: left;
            animation: fadeIn 0.3s ease-in-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .detail-row:last-child { border-bottom: none; }
        .detail-label { color: #64748b; font-weight: 600; }
        .detail-val { color: #1e293b; font-weight: 700; }
        .badge {
            padding: 6px 12px;
            border-radius: 9999px;
            font-size: 0.8rem;
            font-weight: 700;
            display: inline-block;
        }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-danger { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/volunteer_sidebar.php'; ?>

        <div class="main-content">
            <header>
                <h1>Record Distribution</h1>
                <a href="view_distribution.php" style="background: linear-gradient(135deg, var(--primary), #4f46e5); color: white; padding: 10px 20px; border-radius: 10px; font-weight: 700; box-shadow: 0 4px 15px rgba(99, 102, 241, 0.2); display: inline-flex; align-items: center; gap: 8px; text-decoration: none; font-size: 0.9rem;"><i class="fas fa-history"></i> View History</a>
            </header>

            <?php if ($msg): ?>
                <div style="background: #dcfce7; color: #166534; padding: 1rem; border-radius: 0.75rem; margin-bottom: 1.5rem; text-align: center; max-width: 600px; margin-left: auto; margin-right: auto;">
                    <?php echo $msg; ?>
                </div>
            <?php endif; ?>

            <!-- Tabs Selection -->
            <div class="tabs-header">
                <button class="tab-btn active" onclick="switchTab('qr')">
                    <i class="fas fa-search"></i> SR. NO Search
                </button>
                <button class="tab-btn" onclick="switchTab('manual')">
                    <i class="fas fa-gift"></i> Instant Gift
                </button>
            </div>

            <!-- Tab 1: Token Search -->
            <div id="qrTab" class="record-container">
                <h3 style="margin-bottom: 1.5rem; text-align: center; color: var(--primary); font-family: 'Outfit';">SR. NO Search & Distribution</h3>
                
                <!-- Three-Field Search Layout -->
                <div class="search-fields-container" style="display: flex; flex-direction: column; gap: 12px; margin-bottom: 1.5rem; text-align: left;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="font-weight: 700; font-size: 0.85rem; color: #475569; display: block; margin-bottom: 4px;">Search by SR. NO</label>
                        <input type="text" id="searchToken" class="form-control" placeholder="Enter SR. NO (e.g. 201)" style="border-radius: 8px;">
                    </div>
                    
                    <div style="display: flex; align-items: center; justify-content: center; margin: 4px 0;">
                        <span style="background: #e2e8f0; height: 1px; flex: 1;"></span>
                        <span style="padding: 0 10px; font-size: 0.75rem; color: #94a3b8; font-weight: 700; text-transform: uppercase;">OR</span>
                        <span style="background: #e2e8f0; height: 1px; flex: 1;"></span>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label style="font-weight: 700; font-size: 0.85rem; color: #475569; display: block; margin-bottom: 4px;">Search by Name</label>
                            <input type="text" id="searchName" class="form-control" placeholder="Enter Student Name" style="border-radius: 8px;">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label style="font-weight: 700; font-size: 0.85rem; color: #475569; display: block; margin-bottom: 4px;">Search by Mandal Name</label>
                            <input type="text" id="searchMandal" class="form-control" placeholder="Enter Mandal Name" style="border-radius: 8px;">
                        </div>
                    </div>
                    
                    <button onclick="performAdvancedSearch()" class="btn btn-primary" style="width: 100%; border-radius: 10px; background: var(--primary); padding: 12px; font-weight: 700; display: flex; align-items: center; justify-content: center; gap: 8px; border: none; cursor: pointer; color: white;">
                        <i class="fas fa-search"></i> Search Student
                    </button>
                </div>

                <!-- Multiple Results List Container -->
                <div id="searchResultsList" style="display: none; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; padding: 12px; margin-bottom: 1.5rem; max-height: 250px; overflow-y: auto; text-align: left;"></div>

                <!-- Live Student details card -->
                <div id="studentCard" class="student-details-card">
                    <h4 style="color: var(--primary); margin-bottom: 1rem; border-bottom: 2px solid #e2e8f0; padding-bottom: 5px; font-family: 'Outfit';">
                        <i class="fas fa-user-graduate"></i> Student Information
                    </h4>
                    <div class="detail-row">
                        <span class="detail-label">Full Name:</span>
                        <span id="cardName" class="detail-val">-</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Mandal Name:</span>
                        <span id="cardMandal" class="detail-val">-</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Standard / Class:</span>
                        <span id="cardStd" class="detail-val">-</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Mobile:</span>
                        <span id="cardMobile" class="detail-val">-</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Distribution Status:</span>
                        <span id="cardStatus" class="detail-val">-</span>
                    </div>

                    <!-- Full-width warning box for completed distribution -->
                    <div id="completedWarningBox" style="display: none; margin-top: 1.5rem;"></div>

                    <!-- Confirm Action Form -->
                    <div id="submitSection" style="margin-top: 1.5rem; border-top: 1px dashed #cbd5e1; padding-top: 1.5rem;">
                        <input type="hidden" id="verifiedToken" value="">
                        <div class="form-group">
                            <label>Distribution Remarks / Notes (Optional)</label>
                            <textarea id="distributionRemarks" rows="2" placeholder="e.g. Received by brother, Certificate only..."></textarea>
                        </div>
                        <button onclick="submitQrDistribution()" id="confirmBtn" class="btn btn-primary" style="width: 100%; padding: 12px; background: var(--success); font-weight: 700; border-radius: 10px; border: none; cursor: pointer; color: white;">
                            <i class="fas fa-gift"></i> Confirm Gift Distributed
                        </button>
                    </div>
                </div>
            </div>

            <!-- Tab 2: Instant Gift (Instanse Git) last-moment form filling and instant password approval -->
            <div id="manualTab" class="record-container" style="display: none;">
                <h3 style="margin-bottom: 1.5rem; text-align: center; color: var(--primary); font-family: 'Outfit';">Instant Gift Form Filling</h3>
                
                <form id="instantGiftForm" onsubmit="event.preventDefault(); submitInstantGift();">
                    
                    <!-- SECTION 1: SABHA & GENDER -->
                    <div style="background: #f8fafc; padding: 1.25rem; border-radius: 12px; margin-bottom: 1.25rem; border: 1px solid #e2e8f0; text-align: left;">
                        <h4 style="color: var(--primary); margin-bottom: 1rem; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; font-size: 0.95rem; font-family: 'Outfit';">
                            <i class="fas fa-users"></i> 1. Sabha & Mandal Selection
                        </h4>
                        <div class="form-group">
                            <label style="font-weight: 700; font-size: 0.85rem; color: #475569; display: block; margin-bottom: 5px;">Sabha Type <span style="color:red;">*</span></label>
                            <div style="display: flex; flex-wrap: wrap; gap: 15px; margin-top: 5px;">
                                <label style="display: inline-flex; align-items: center; gap: 6px; font-weight: 600; font-size: 0.9rem; cursor: pointer; color: #1e293b;">
                                    <input type="radio" name="instSabhaType" value="Bal Sabha" checked required> Bal Sabha
                                </label>
                                <label style="display: inline-flex; align-items: center; gap: 6px; font-weight: 600; font-size: 0.9rem; cursor: pointer; color: #1e293b;">
                                    <input type="radio" name="instSabhaType" value="Kishor Sabha"> Kishor Sabha
                                </label>
                                <label style="display: inline-flex; align-items: center; gap: 6px; font-weight: 600; font-size: 0.9rem; cursor: pointer; color: #1e293b;">
                                    <input type="radio" name="instSabhaType" value="Yuvak Sabha"> Yuvak Sabha
                                </label>
                                <label style="display: inline-flex; align-items: center; gap: 6px; font-weight: 600; font-size: 0.9rem; cursor: pointer; color: #1e293b;">
                                    <input type="radio" name="instSabhaType" value="Sanyukta Mandal"> Sanyukta Mandal
                                </label>
                                <label style="display: inline-flex; align-items: center; gap: 6px; font-weight: 600; font-size: 0.9rem; cursor: pointer; color: #1e293b;">
                                    <input type="radio" name="instSabhaType" value="Area/Gramya"> Area/Gramya
                                </label>
                            </div>
                        </div>
                        <div class="form-group" style="margin-top: 15px;">
                            <label>Mandal Name</label>
                            <input type="text" id="instMandal" placeholder="e.g. Anand Nagar 1">
                        </div>
                        <div class="form-group" style="margin-top: 15px; margin-bottom: 0;">
                            <label style="font-weight: 700; font-size: 0.85rem; color: #475569; display: block; margin-bottom: 5px;">Gender <span style="color:red;">*</span></label>
                            <div style="display: flex; gap: 20px; margin-top: 5px;">
                                <label style="display: inline-flex; align-items: center; gap: 6px; font-weight: 600; font-size: 0.9rem; cursor: pointer; color: #1e293b;">
                                    <input type="radio" name="instGender" value="Male" checked required> Male
                                </label>
                                <label style="display: inline-flex; align-items: center; gap: 6px; font-weight: 600; font-size: 0.9rem; cursor: pointer; color: #1e293b;">
                                    <input type="radio" name="instGender" value="Female"> Female
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 2: STUDENT DETAILS -->
                    <div style="background: #f8fafc; padding: 1.25rem; border-radius: 12px; margin-bottom: 1.25rem; border: 1px solid #e2e8f0; text-align: left;">
                        <h4 style="color: var(--primary); margin-bottom: 1rem; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; font-size: 0.95rem; font-family: 'Outfit';">
                            <i class="fas fa-user-graduate"></i> 2. Student Identity
                        </h4>
                        <div class="form-group">
                            <label>First Name (Child) <span style="color:red;">*</span></label>
                            <input type="text" id="instName" required placeholder="Student's first name">
                        </div>
                        <div class="form-group" style="margin-top: 12px;">
                            <label>Father's Name (Middle Name)</label>
                            <input type="text" id="instFatherNameOnly" placeholder="Father's first name">
                        </div>
                        <div class="form-group" style="margin-top: 12px;">
                            <label>Surname (Last Name)</label>
                            <input type="text" id="instSurname" placeholder="Family surname">
                        </div>
                        <div class="form-group" style="margin-top: 12px;">
                            <label>Date of Birth (Child) <span style="color:red;">*</span></label>
                            <input type="date" id="instDob" required>
                        </div>
                        <div class="form-group" style="margin-top: 12px; margin-bottom: 0;">
                            <label>Father's Phone Number <span style="color:red;">*</span></label>
                            <input type="text" id="instMobile" required placeholder="10-digit mobile number">
                        </div>
                    </div>

                    <!-- SECTION 3: PARENTS DETAILS -->
                    <div style="background: #f8fafc; padding: 1.25rem; border-radius: 12px; margin-bottom: 1.25rem; border: 1px solid #e2e8f0; text-align: left;">
                        <h4 style="color: var(--primary); margin-bottom: 1rem; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; font-size: 0.95rem; font-family: 'Outfit';">
                            <i class="fas fa-user-friends"></i> 3. Parents Information
                        </h4>
                        <div class="form-group">
                            <label>Father's Full Name</label>
                            <input type="text" id="instFatherName" placeholder="Father's full name">
                        </div>
                        <div class="form-group" style="margin-top: 12px;">
                            <label>Mother's Full Name</label>
                            <input type="text" id="instMotherName" placeholder="Mother's full name">
                        </div>
                        <div class="form-group" style="margin-top: 12px;">
                            <label>Father's Date of Birth</label>
                            <input type="date" id="instFatherDob">
                        </div>
                        <div class="form-group" style="margin-top: 12px; margin-bottom: 0;">
                            <label>Mother's Date of Birth</label>
                            <input type="date" id="instMotherDob">
                        </div>
                    </div>

                    <!-- SECTION 4: ACADEMIC & ADDRESS -->
                    <div style="background: #f8fafc; padding: 1.25rem; border-radius: 12px; margin-bottom: 1.25rem; border: 1px solid #e2e8f0; text-align: left;">
                        <h4 style="color: var(--primary); margin-bottom: 1rem; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; font-size: 0.95rem; font-family: 'Outfit';">
                            <i class="fas fa-book-reader"></i> 4. Academic & Address Details
                        </h4>
                        <div class="form-group">
                            <label>Passed Standard / Sem <span style="color:red;">*</span></label>
                            <select id="instStandard" required style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #cbd5e1;">
                                <option value="">-- Select Standard / Sem --</option>
                                <optgroup label="School Standards">
                                    <option value="Junior KG">Junior KG</option>
                                    <option value="Senior KG">Senior KG</option>
                                    <?php for($i=1; $i<=12; $i++): ?>
                                        <option value="<?php echo $i; ?>">Standard <?php echo $i; ?></option>
                                    <?php endfor; ?>
                                </optgroup>
                                <optgroup label="College Semesters">
                                    <?php for($s=1; $s<=8; $s++): ?>
                                        <option value="College Sem <?php echo $s; ?>">College Sem <?php echo $s; ?></option>
                                    <?php endfor; ?>
                                </optgroup>
                            </select>
                        </div>
                        <div class="form-group" style="margin-top: 12px;">
                            <label>School / College Name</label>
                            <input type="text" id="instSchool" placeholder="School/College Name">
                        </div>
                        <div class="form-group" style="margin-top: 12px; display: flex; gap: 10px;">
                            <div style="flex: 1;">
                                <label style="font-size: 0.8rem; font-weight: 700; color: #475569;">Percentage (%)</label>
                                <input type="text" id="instPercentage" placeholder="e.g. 85.5" style="padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px;">
                            </div>
                            <div style="flex: 1;">
                                <label style="font-size: 0.8rem; font-weight: 700; color: #475569;">Grade</label>
                                <input type="text" id="instGrade" placeholder="e.g. A+" style="padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px;">
                            </div>
                            <div style="flex: 1;">
                                <label style="font-size: 0.8rem; font-weight: 700; color: #475569;">Rank</label>
                                <input type="text" id="instRank" placeholder="e.g. 1st" style="padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px;">
                            </div>
                        </div>
                        <div class="form-group" style="margin-top: 12px;">
                            <label>Residential Address (Line 1) <span style="color:red;">*</span></label>
                            <input type="text" id="instAddress" required placeholder="House number, Flat, Society name">
                        </div>
                        <div class="form-group" style="margin-top: 12px;">
                            <label>Address (Line 2)</label>
                            <input type="text" id="instAddress2" placeholder="Road, landmark name">
                        </div>
                        <div class="form-group" style="margin-top: 12px; margin-bottom: 0;">
                            <label>City / Area <span style="color:red;">*</span></label>
                            <input type="text" id="instAddress3" required placeholder="City or area name">
                        </div>
                    </div>

                    <!-- SECTION 5: MEMBERSHIP IDS -->
                    <div style="background: #f8fafc; padding: 1.25rem; border-radius: 12px; margin-bottom: 1.25rem; border: 1px solid #e2e8f0; text-align: left;">
                        <h4 style="color: var(--primary); margin-bottom: 1rem; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; font-size: 0.95rem; font-family: 'Outfit';">
                            <i class="fas fa-id-badge"></i> 5. SMVS Membership IDs
                        </h4>
                        <div class="form-group">
                            <label>Child SMVS Member ID</label>
                            <input type="text" id="instChildMemberId" placeholder="Child's membership ID">
                        </div>
                        <div class="form-group" style="margin-top: 12px;">
                            <label>Father SMVS Member ID</label>
                            <input type="text" id="instFatherMemberId" placeholder="Father's membership ID">
                        </div>
                        <div class="form-group" style="margin-top: 12px;">
                            <label>Mother SMVS Member ID</label>
                            <input type="text" id="instMotherMemberId" placeholder="Mother's membership ID">
                        </div>
                        <div class="form-group" style="margin-top: 12px; margin-bottom: 0;">
                            <label>Contact Area (Sampark Area)</label>
                            <input type="text" id="instContactArea" placeholder="e.g. Vasna, Bapunagar">
                        </div>
                    </div>

                    <!-- SECTION 6: REMARKS & APPROVAL -->
                    <div style="background: #f8fafc; padding: 1.25rem; border-radius: 12px; margin-bottom: 1.25rem; border: 1px solid #e2e8f0; text-align: left;">
                        <h4 style="color: var(--primary); margin-bottom: 1rem; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; font-size: 0.95rem; font-family: 'Outfit';">
                            <i class="fas fa-lock"></i> 6. Remarks & Approval Password
                        </h4>
                        <div class="form-group">
                            <label>Remarks / Notes (Optional)</label>
                            <textarea id="instRemarks" rows="2" placeholder="Write any specific notes..."></textarea>
                        </div>

                        <div style="background: #fff; border: 2px dashed #fca5a5; padding: 1rem; border-radius: 8px; margin-top: 1rem; margin-bottom: 0;">
                            <p style="font-size: 0.8rem; color: #dc2626; margin-bottom: 8px; font-weight: 700;">
                                <i class="fas fa-exclamation-triangle"></i> Approval Authorization Required
                            </p>
                            <div class="form-group" style="margin-bottom: 0;">
                                <label style="font-size: 0.8rem; font-weight: 700; color: #475569;">Approval Password <span style="color:red;">*</span></label>
                                <input type="password" id="instPassword" required placeholder="Enter Approval Password" style="border-color: #fca5a5;">
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 1.1rem; background: var(--success); border: none; font-weight: 700; border-radius: 10px; color: white; cursor: pointer; font-size: 1.05rem; box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);">
                        <i class="fas fa-check-circle"></i> Verify & Instant Distribute Gift
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Tab switching
        function switchTab(mode) {
            const qrTab = document.getElementById('qrTab');
            const manualTab = document.getElementById('manualTab');
            const tabButtons = document.querySelectorAll('.tab-btn');

            if (mode === 'qr') {
                qrTab.style.display = 'block';
                manualTab.style.display = 'none';
                tabButtons[0].classList.add('active');
                tabButtons[1].classList.remove('active');
            } else {
                qrTab.style.display = 'none';
                manualTab.style.display = 'block';
                tabButtons[0].classList.remove('active');
                tabButtons[1].classList.add('active');
                document.getElementById('searchResultsList').style.display = 'none';
            }
        }

        // Advanced Search function
        async function performAdvancedSearch() {
            const token = document.getElementById('searchToken').value.trim();
            const name = document.getElementById('searchName').value.trim();
            const mandal = document.getElementById('searchMandal').value.trim();

            if (token) {
                await fetchStudentDetails(token, '', '');
            } else {
                if (!name && !mandal) {
                    alert('Please enter SR. NO OR both Name and Mandal Name.');
                    return;
                }
                if (name && !mandal) {
                    alert('Mandal Name is required when searching by Name.');
                    return;
                }
                if (mandal && !name) {
                    alert('Name is required when searching by Mandal Name.');
                    return;
                }
                await fetchStudentDetails('', name, mandal);
            }
        }

        // Fetch Student Details from API
        async function fetchStudentDetails(token, name = '', mandal = '') {
            const list = document.getElementById('searchResultsList');
            list.innerHTML = '';
            list.style.display = 'none';

            try {
                let url = '../api/get_student_by_token.php?';
                if (token) {
                    url += 'token=' + encodeURIComponent(token);
                } else {
                    url += 'name=' + encodeURIComponent(name) + '&mandal=' + encodeURIComponent(mandal);
                }
                const res = await fetch(url);
                const data = await res.json();
                
                if (data.success) {
                    if (data.multiple) {
                        list.innerHTML = `<h5 style="margin-top:0; margin-bottom:10px; color:var(--primary); font-family:'Outfit'; border-bottom:1px solid #e2e8f0; padding-bottom:5px;"><i class="fas fa-list"></i> Select Student (${data.students.length} found):</h5>`;
                        data.students.forEach(st => {
                            const div = document.createElement('div');
                            div.className = 'search-result-item';
                            div.style.padding = '8px 12px';
                            div.style.borderBottom = '1px solid #e2e8f0';
                            div.style.cursor = 'pointer';
                            div.style.display = 'flex';
                            div.style.justifyContent = 'space-between';
                            div.style.alignItems = 'center';
                            div.style.borderRadius = '6px';
                            div.style.transition = 'background 0.2s';
                            
                            const statusText = st.gift_distributed === 1 ? 'Distributed' : 'Pending';
                            const statusColor = st.gift_distributed === 1 ? '#ef4444' : '#10b981';
                            
                            div.innerHTML = `
                                <div>
                                    <div style="font-weight: 700; color: #1e293b; font-size:0.9rem;">${st.applicant_name}</div>
                                    <div style="font-size: 0.75rem; color: #64748b; font-weight:500;">Mandal: ${st.mandal_name} | Std: ${st.standard}</div>
                                </div>
                                <div style="text-align: right;">
                                    <span class="badge" style="background: var(--primary); color: white; font-weight: 700; font-size:0.75rem; padding: 2px 8px; border-radius:4px;">SR. NO: ${st.token_number}</span>
                                    <div style="font-size: 0.75rem; font-weight: 700; color: ${statusColor}; margin-top:2px;">${statusText}</div>
                                </div>
                            `;
                            div.onmouseover = () => div.style.background = '#e2e8f0';
                            div.onmouseout = () => div.style.background = 'transparent';
                            div.onclick = () => {
                                document.getElementById('searchToken').value = st.token_number;
                                document.getElementById('searchName').value = '';
                                document.getElementById('searchMandal').value = '';
                                list.style.display = 'none';
                                fetchStudentDetails(st.token_number, '', '');
                            };
                            list.appendChild(div);
                        });
                        list.style.display = 'block';
                        document.getElementById('studentCard').style.display = 'none';
                    } else {
                        const student = data.student;
                        
                        document.getElementById('cardName').innerText = student.applicant_name;
                        document.getElementById('cardMandal').innerText = student.mandal_name ? student.mandal_name : 'N/A';
                        document.getElementById('cardStd').innerText = student.standard;
                        document.getElementById('cardMobile').innerText = student.mobile ? student.mobile : 'N/A';
                        
                        const statusVal = document.getElementById('cardStatus');
                        const confirmBtn = document.getElementById('confirmBtn');
                        const remarksField = document.getElementById('distributionRemarks');
                        
                        if (student.gift_distributed === 1) {
                            statusVal.innerHTML = '<span class="badge badge-danger" style="font-size: 0.85rem; padding: 4px 10px; background: #ef4444; color: white; display: inline-block;"><i class="fas fa-check-circle"></i> COMPLETED</span>';
                            
                            document.getElementById('completedWarningBox').innerHTML = `
                                <div style="background: #fee2e2; border: 2px solid #fca5a5; padding: 1.25rem; border-radius: 12px; text-align: center; width: 100%; box-sizing: border-box; word-wrap: break-word; word-break: break-word;">
                                    <span class="badge badge-danger" style="font-size: 0.95rem; padding: 6px 16px; background: #ef4444; color: white; display: inline-block; border-radius: 6px;">
                                        <i class="fas fa-check-circle"></i> COMPLETED
                                    </span>
                                    <h3 style="color: #b91c1c; margin-top: 12px; font-family: 'Outfit'; font-size: 1.1rem; margin-bottom: 6px;">GIFT ALREADY DISTRIBUTED</h3>
                                    <p style="color: #7f1d1d; font-weight: 600; font-size: 0.85rem; margin-top: 4px; margin-bottom: 2px; line-height: 1.4;">
                                        <i class="fas fa-user-check"></i> Distributed by: <strong style="color: #1e293b;">${student.distributed_by_name}</strong>
                                    </p>
                                    <p style="color: #7f1d1d; font-weight: 600; font-size: 0.85rem; margin-top: 2px; margin-bottom: 10px; line-height: 1.4;">
                                        <i class="fas fa-clock"></i> On: <strong style="color: #1e293b;">${student.distributed_at}</strong>
                                    </p>
                                    <div style="background: white; padding: 8px; border-radius: 6px; color: #ef4444; font-weight: 700; border: 1px solid #fee2e2; display: inline-flex; align-items: center; gap: 6px; font-size: 0.8rem; width: 100%; justify-content: center; box-sizing: border-box;">
                                        <i class="fas fa-exclamation-triangle"></i> SECOND TIME DISTRIBUTION BLOCKED!
                                    </div>
                                </div>
                            `;
                            document.getElementById('completedWarningBox').style.display = 'block';
                            
                            confirmBtn.style.display = 'none';
                            remarksField.closest('.form-group').style.display = 'none';
                            
                            setTimeout(() => {
                                alert('⚠️ COMPLETED: Gift has already been distributed to this student!\nThey cannot receive a gift a second time.');
                            }, 100);
                        } else {
                            statusVal.innerHTML = '<span class="badge badge-success" style="font-size: 0.85rem; padding: 4px 10px; background: #10b981; color: white; display: inline-block;"><i class="fas fa-gift"></i> Not Distributed Yet</span>';
                            document.getElementById('completedWarningBox').style.display = 'none';
                            
                            confirmBtn.style.display = 'block';
                            remarksField.closest('.form-group').style.display = 'block';
                        }
                        
                        document.getElementById('verifiedToken').value = student.token_number;
                        document.getElementById('studentCard').style.display = 'block';
                        
                        // Auto scroll to details card
                        document.getElementById('studentCard').scrollIntoView({ behavior: 'smooth' });
                    }
                } else {
                    alert(data.message);
                    document.getElementById('studentCard').style.display = 'none';
                }
            } catch (e) {
                alert('Failed to connect to the server');
                console.error(e);
            }
        }

        // Submit QR/Token distribution record
        async function submitQrDistribution() {
            const token = document.getElementById('verifiedToken').value;
            const remarks = document.getElementById('distributionRemarks').value;
            
            if (!token) {
                alert('Invalid SR. NO');
                return;
            }

            const formData = new FormData();
            formData.append('token', token);
            formData.append('remarks', remarks);

            try {
                const res = await fetch('../api/submit_qr_distribution.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();

                if (data.success) {
                    alert('Distribution marked successfully for ' + data.receiver_name + '!');
                    // Reset card & input
                    document.getElementById('studentCard').style.display = 'none';
                    document.getElementById('searchToken').value = '';
                    document.getElementById('searchName').value = '';
                    document.getElementById('searchMandal').value = '';
                    document.getElementById('distributionRemarks').value = '';
                    document.getElementById('verifiedToken').value = '';
                    document.getElementById('searchResultsList').style.display = 'none';
                } else {
                    alert(data.message);
                }
            } catch (e) {
                alert('Failed to submit distribution record');
                console.error(e);
            }
        }



        // Submit Instant Last-Moment Form and Distribution
        async function submitInstantGift() {
            const applicant_name = document.getElementById('instName').value.trim();
            const father_name_only = document.getElementById('instFatherNameOnly').value.trim();
            const surname = document.getElementById('instSurname').value.trim();
            const dob = document.getElementById('instDob').value;
            const mobile = document.getElementById('instMobile').value.trim();
            
            const father_name = document.getElementById('instFatherName').value.trim();
            const mother_name = document.getElementById('instMotherName').value.trim();
            const father_dob = document.getElementById('instFatherDob').value;
            const mother_dob = document.getElementById('instMotherDob').value;
            
            const standard = document.getElementById('instStandard').value;
            const school_name = document.getElementById('instSchool').value.trim();
            const address = document.getElementById('instAddress').value.trim();
            const address2 = document.getElementById('instAddress2').value.trim();
            const address3 = document.getElementById('instAddress3').value.trim();
            
            const child_member_id = document.getElementById('instChildMemberId').value.trim();
            const father_member_id = document.getElementById('instFatherMemberId').value.trim();
            const mother_member_id = document.getElementById('instMotherMemberId').value.trim();
            const contact_area = document.getElementById('instContactArea').value.trim();
            
            // New academic fields
            const percentage = document.getElementById('instPercentage').value.trim();
            const grade = document.getElementById('instGrade').value.trim();
            const rank = document.getElementById('instRank').value.trim();

            const remarks = document.getElementById('instRemarks').value.trim();
            const password = document.getElementById('instPassword').value;

            // Radio selections
            const sabha_type = document.querySelector('input[name="instSabhaType"]:checked').value;
            const gender = document.querySelector('input[name="instGender"]:checked').value;
            const mandal_name = document.getElementById('instMandal').value.trim();

            if (!applicant_name || !dob || !mobile || !standard || !address || !address3 || !password) {
                alert('Please fill in all required fields marked with *');
                return;
            }

            const formData = new FormData();
            formData.append('applicant_name', applicant_name);
            formData.append('father_name_only', father_name_only);
            formData.append('surname', surname);
            formData.append('dob', dob);
            formData.append('mobile', mobile);
            formData.append('father_name', father_name);
            formData.append('mother_name', mother_name);
            formData.append('father_dob', father_dob);
            formData.append('mother_dob', mother_dob);
            formData.append('standard', standard);
            formData.append('school_name', school_name);
            formData.append('address', address);
            formData.append('address2', address2);
            formData.append('address3', address3);
            formData.append('child_member_id', child_member_id);
            formData.append('father_member_id', father_member_id);
            formData.append('mother_member_id', mother_member_id);
            formData.append('contact_area', contact_area);
            formData.append('percentage', percentage);
            formData.append('grade', grade);
            formData.append('rank', rank);
            formData.append('remarks', remarks);
            formData.append('password', password);
            formData.append('sabha_type', sabha_type);
            formData.append('gender', gender);
            formData.append('mandal_name', mandal_name);

            try {
                const res = await fetch('../api/submit_instant_gift.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();

                if (data.success) {
                    alert('🎉 Success! Instant Gift Form Approved!\nGenerated SR. NO: ' + data.token + '\nStudent Name: ' + data.name + '\n\nForm is approved and is now Pending distribution. We will load this student details for confirmation.');
                    document.getElementById('instantGiftForm').reset();
                    
                    // Switch tab back to QR & Manual search view
                    switchTab('qr');
                    
                    // Auto-fill and search the newly created student token!
                    document.getElementById('searchToken').value = data.token;
                    document.getElementById('searchName').value = '';
                    document.getElementById('searchMandal').value = '';
                    fetchStudentDetails(data.token, '', '');
                } else {
                    alert('❌ Error: ' + data.message);
                }
            } catch (e) {
                alert('Failed to connect to server. Please try again.');
                console.error(e);
            }
        }
    </script>
</body>
</html>
