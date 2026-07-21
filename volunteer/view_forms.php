<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
checkAuth(['volunteer']);

// Fetch forms submitted by this volunteer
$stmt = $pdo->prepare("SELECT * FROM forms WHERE volunteer_id = ? AND is_archived = 0 ORDER BY created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$forms = $stmt->fetchAll();

// Check if card downloading is allowed for this center
$centerQuery = $pdo->prepare("SELECT allow_volunteer_card_download FROM centers WHERE id = (SELECT center_id FROM volunteers WHERE id = ?)");
$centerQuery->execute([$_SESSION['user_id']]);
$allow_volunteer_card_download = $centerQuery->fetchColumn() == '1';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submitted Forms | Inam Vitran</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        body { background: #f8fafc; font-family: 'Inter', sans-serif; }
        .data-table { width: 100%; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); border-collapse: collapse; }
        .data-table th { background: #f1f5f9; padding: 15px; text-align: left; font-family: 'Outfit', sans-serif; font-weight: 600; font-size: 0.85rem; color: #475569; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #e2e8f0; }
        .data-table td { padding: 15px; border-bottom: 1px solid #f1f5f9; color: #1e293b; font-size: 0.95rem; }
        .data-table tr:hover { background: #f8fafc; }
        
        .badge { padding: 4px 10px; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; }
        .badge-bal { background: #dbeafe; color: #1e40af; }
        .badge-kishor { background: #fef3c7; color: #92400e; }
        
        .action-btn { padding: 6px 12px; border-radius: 6px; font-size: 0.85rem; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; transition: 0.2s; }
        .btn-edit { background: #eff6ff; color: #2563eb; }
        .btn-edit:hover { background: #dbeafe; }
        
        .msg-alert { padding: 1rem; border-radius: 0.5rem; margin-bottom: 1.5rem; font-weight: 500; }
        .msg-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.6);
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(5px);
        }
        .modal-content {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.25);
            max-width: 450px;
            width: 90%;
            padding: 2rem;
            border: none;
            text-align: center;
            position: relative;
        }
        .btn {
            background: #2563eb;
            color: white;
            font-weight: 600;
            padding: 10px 20px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/volunteer_sidebar.php'; ?>

        <div class="main-content">
            <header>
                <div>
                    <h1>Submitted Applications</h1>
                    <p style="color: #64748b; margin-top: 5px;">Showing all forms registered by you.</p>
                </div>
                <a href="fill_form.php" class="btn btn-primary"><i class="fas fa-plus"></i> New Application</a>
            </header>

            <?php if (isset($_GET['msg'])): ?>
                <div class="msg-alert msg-success">
                    <?php 
                        if($_GET['msg'] == 'success') echo "Form submitted successfully!"; 
                        if($_GET['msg'] == 'edited') echo "Form updated successfully!"; 
                    ?>
                </div>
            <?php endif; ?>

            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Balika Name</th>
                            <th>Sabha Type</th>
                            <th>Passed Std</th>
                            <th>Mandal Name</th>
                            <th>Date Added</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($forms)): ?>
                            <tr><td colspan="8" style="text-align: center; padding: 40px; color: #64748b;">No forms submitted yet.</td></tr>
                        <?php endif; ?>

                        <?php foreach ($forms as $f): ?>
                        <tr>
                            <td style="font-weight: 700; color: #64748b;">#<?php echo $f['id']; ?></td>
                            <td style="font-weight: 600;"><?php echo h($f['applicant_name']); ?></td>
                            <td>
                                <span class="badge <?php echo strpos($f['sabha_type'], 'Bal') !== false ? 'badge-bal' : 'badge-kishor'; ?>">
                                    <?php echo h($f['sabha_type']); ?>
                                </span>
                            </td>
                            <td style="font-weight: 600; color: #2563eb;"><?php echo h($f['standard']); ?></td>
                            <td><?php echo h($f['mandal_name']); ?></td>
                            <td style="font-size: 0.85rem; color: #64748b;"><?php echo date('d M Y', strtotime($f['created_at'])); ?></td>
                            <td>
                                <span class="badge <?php echo $f['status'] === 'approved' ? 'badge-success' : ($f['status'] === 'rejected' ? 'badge-danger' : 'badge-warning'); ?>" style="padding: 5px 12px;">
                                    <?php echo strtoupper($f['status']); ?>
                                </span>
                                <?php if ($f['status'] === 'rejected'): ?>
                                    <div style="font-size: 0.75rem; color: var(--danger); font-weight: 600; margin-top: 5px; max-width: 150px;">
                                        Reason: <?php echo h($f['rejection_reason']); ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($f['status'] !== 'approved'): ?>
                                    <a href="edit_form.php?id=<?php echo $f['id']; ?>" class="action-btn btn-edit">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                <?php else: ?>
                                    <div style="display: flex; flex-direction: column; gap: 6px; align-items: flex-start;">

                                        <?php if ($allow_volunteer_card_download): ?>
                                        <button type="button" onclick='generatePatrika(<?php echo htmlspecialchars(json_encode($f["father_name"] ?? ""), ENT_QUOTES, "UTF-8"); ?>, <?php echo htmlspecialchars(json_encode($f["standard"]), ENT_QUOTES, "UTF-8"); ?>, <?php echo htmlspecialchars(json_encode($f["token_number"]), ENT_QUOTES, "UTF-8"); ?>, <?php echo htmlspecialchars(json_encode($f["applicant_name"]), ENT_QUOTES, "UTF-8"); ?>, <?php echo htmlspecialchars(json_encode($f["child_member_id"] ?? ""), ENT_QUOTES, "UTF-8"); ?>, <?php echo htmlspecialchars(json_encode($f["father_member_id"] ?? ""), ENT_QUOTES, "UTF-8"); ?>, <?php echo htmlspecialchars(json_encode($f["mother_member_id"] ?? ""), ENT_QUOTES, "UTF-8"); ?>, <?php echo htmlspecialchars(json_encode($f["mandal_name"] ?? ""), ENT_QUOTES, "UTF-8"); ?>)' class="action-btn" style="background: #eff6ff; color: #2563eb; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 4px; padding: 5px 10px; border-radius: 6px;">
                                            <i class="fas fa-image"></i> Digital Patrika
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>



    <script>
        // Store patrika data globally for preview
        let patrikaData = {};

        function formatShortName(fullName) {
            if (!fullName) return '';
            const words = fullName.trim().split(/\s+/);
            
            // If only 1 or 2 words, return as is
            if (words.length <= 2) {
                return fullName;
            }
            
            // Common middle titles in Gujarat
            const titles = ["bhai", "kumar", "ben", "ba", "chandra", "sinh", "singh"];
            const secondWord = words[1].toLowerCase();
            
            if (titles.includes(secondWord)) {
                // If the second word is a title
                if (words.length > 3) {
                    return words[0] + ' ' + words[1] + ' ' + words[words.length - 1];
                } else {
                    return fullName; 
                }
            } else {
                // Otherwise just keep First Word + Last Word
                return words[0] + ' ' + words[words.length - 1];
            }
        }

        function generatePatrika(fatherName, std, token, childName, childId, fatherId, motherId, mandal) {
            fatherName = formatShortName(fatherName);
            
            patrikaData = { fatherName, std, token, childName, childId, fatherId, motherId, mandal };
            
            // Render on screen for preview
            const container = document.getElementById('cardPreviewContainer');
            container.innerHTML = getPatrikaHTML(patrikaData);
            
            // Open modal
            document.getElementById('previewModal').style.display = 'flex';
        }

<?php
$patrikaBgUrl = '../assets/Balikamandal.webp';
if (!file_exists(__DIR__ . '/../assets/Balikamandal.webp')) {
    $patrikaBgUrl = '../assets/Balikamandal.jpg';
}
?>
        function getPatrikaHTML(d) {
            // Using a standard A4-like vertical ratio e.g., 1000x1414
            return `
                <div style="width: 400px; height: 565.6px; margin: 0 auto; overflow: hidden; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
                    <div id="tempPatrikaCard" style="width: 1000px; height: 1414px; position: relative; font-family: 'Outfit', sans-serif; transform-origin: top left; transform: scale(0.4); background-color: #fff; overflow: hidden;">
                        <!-- Background Image (Fix for html2canvas) -->
                        <img src="<?php echo $patrikaBgUrl; ?>" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: 0;" alt="Background">
                        
                        <!-- Vhala Valishri (Father Name) -->
                        <div style="position:absolute; top:33.2%; left:22%; width:32%; height:3%; display:flex; align-items:center; z-index: 1;">
                            <span style="font-size:26px; font-weight:700; color:#1a237e;">${d.fatherName}</span>
                        </div>
                        
                        <!-- STD -->
                        <div style="position:absolute; top:33.2%; left:65%; width:10%; height:3%; display:flex; align-items:center; z-index: 1;">
                            <span style="font-size:26px; font-weight:700; color:#1a237e;">${d.std}</span>
                        </div>

                        <!-- SR.N -->
                        <div style="position:absolute; top:33.2%; left:85%; width:10%; height:3%; display:flex; align-items:center; z-index: 1;">
                            <span style="font-size:26px; font-weight:700; color:#c21a1a;">${d.token}</span>
                        </div>

                        <!-- Vhala Balika (Child Name) -->
                        <div style="position:absolute; top:36.5%; left:45%; width:45%; height:3%; display:flex; align-items:center; z-index: 1;">
                            <span style="font-size:26px; font-weight:700; color:#1a237e;">${d.childName}</span>
                        </div>

                        <!-- Balak Global ID -->
                        <div style="position:absolute; top:69.5%; left:33%; width:60%; height:3%; display:flex; align-items:center; z-index: 1;">
                            <span style="font-size:24px; font-weight:600; color:#1a237e;">${d.childId}</span>
                        </div>

                        <!-- Father Global ID -->
                        <div style="position:absolute; top:73.5%; left:33%; width:60%; height:3%; display:flex; align-items:center; z-index: 1;">
                            <span style="font-size:24px; font-weight:600; color:#1a237e;">${d.fatherId}</span>
                        </div>

                        <!-- Mother Global ID -->
                        <div style="position:absolute; top:77.5%; left:33%; width:60%; height:3%; display:flex; align-items:center; z-index: 1;">
                            <span style="font-size:24px; font-weight:600; color:#1a237e;">${d.motherId}</span>
                        </div>

                        <!-- Bal Mandal Name -->
                        <div style="position:absolute; top:82.5%; left:33%; width:60%; height:3%; display:flex; align-items:center; z-index: 1;">
                            <span style="font-size:28px; font-weight:700; color:#1a237e;">${d.mandal}</span>
                        </div>
                    </div>
                </div>
            `;
        }

        function closePreviewModal() {
            document.getElementById('previewModal').style.display = 'none';
        }

        async function downloadPatrikaCard(btn, e) {
            e.preventDefault();
            const originalBtnText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';
            btn.style.pointerEvents = 'none';

            // Create off-screen container for 1:1 scale rendering
            const container = document.createElement('div');
            container.style.position = 'absolute';
            container.style.left = '-9999px';
            container.style.top = '-9999px';
            
            // Insert HTML without scaling transform so html2canvas renders at full size
            let rawHTML = getPatrikaHTML(patrikaData);
            rawHTML = rawHTML.replace('transform: scale(0.4);', ''); // Remove scale for export
            container.innerHTML = rawHTML;
            document.body.appendChild(container);

            // Preload image before capturing to prevent blank background
            await new Promise((resolve) => {
                let img = new Image();
                img.onload = resolve;
                img.onerror = resolve; // Continue even on error to prevent hanging
                img.src = '<?php echo $patrikaBgUrl; ?>';
            });

            try {
                const cardEl = container.querySelector('#tempPatrikaCard');
                const canvas = await html2canvas(cardEl, { scale: 2, useCORS: true, backgroundColor: null });
                const dataUrl = canvas.toDataURL("image/jpeg", 0.95);
                
                const link = document.createElement('a');
                link.href = dataUrl;
                link.download = `DigitalPatrika_${patrikaData.childName.replace(/\s+/g, '_')}.jpg`;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            } catch (err) {
                console.error("Error generating JPG:", err);
                alert("Failed to generate JPG. Please try again.");
            } finally {
                document.body.removeChild(container);
                btn.innerHTML = originalBtnText;
                btn.style.pointerEvents = 'auto';
            }
        }
    </script>

    <!-- Card Preview Modal for Attendance -->
    <div id="previewModal" class="modal-overlay" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.6); align-items: center; justify-content: center; backdrop-filter: blur(5px);">
        <div class="modal-content" style="background: white; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.25); max-width: 650px; width: 90%; padding: 2rem; border: none; position: relative;">
            <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h3 style="margin: 0;">Card Preview</h3>
                <button class="modal-close" onclick="closePreviewModal()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #94a3b8;">&times;</button>
            </div>
            <div class="modal-body" style="text-align: center; background: #f8fafc; overflow: auto; max-height: 80vh; padding: 20px; border-radius: 12px;">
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

    <script src="https://html2canvas.hertzen.com/dist/html2canvas.min.js"></script>
    <script src="../assets/js/global-attendance.js"></script>
</body>
</html>
