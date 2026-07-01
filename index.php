

<?php
session_start();
require_once 'config/db.php';
require_once 'includes/functions.php';

// Auto-initialize system and all tables
try {
    require_once 'config/db.php';
    // Apply missing columns if they don't exist yet
    try { $pdo->exec("ALTER TABLE forms ADD COLUMN status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending'"); } catch(Exception $e) {}
    try { $pdo->exec("ALTER TABLE activity_logs ADD COLUMN ip_address VARCHAR(45)"); } catch(Exception $e) {}
    
    if (isset($isLocal) && $isLocal && !file_exists(__DIR__ . '/config/.installed_index')) {
        // Create all tables if they don't exist
        $pdo->exec("CREATE TABLE IF NOT EXISTS departments (id INT AUTO_INCREMENT PRIMARY KEY, dept_name VARCHAR(50) NOT NULL)");
        $pdo->exec("INSERT IGNORE INTO departments (id, dept_name) VALUES (1, 'Form Filling'), (2, 'Distributed')");
        
        $pdo->exec("CREATE TABLE IF NOT EXISTS admins (id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(50) UNIQUE NOT NULL, password VARCHAR(255) NOT NULL, full_name VARCHAR(100), email VARCHAR(100), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
        
        $pdo->exec("CREATE TABLE IF NOT EXISTS centers (id INT AUTO_INCREMENT PRIMARY KEY, center_name VARCHAR(100) NOT NULL, username VARCHAR(50) UNIQUE NOT NULL, password VARCHAR(255) NOT NULL, location VARCHAR(255), contact_no VARCHAR(20), status ENUM('active', 'inactive') DEFAULT 'active', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
        
        $pdo->exec("CREATE TABLE IF NOT EXISTS volunteers (id INT AUTO_INCREMENT PRIMARY KEY, center_id INT NOT NULL, dept_id INT NOT NULL, full_name VARCHAR(100) NOT NULL, username VARCHAR(50) UNIQUE NOT NULL, password VARCHAR(255) NOT NULL, phone VARCHAR(20), status ENUM('active', 'inactive') DEFAULT 'active', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
        
        $pdo->exec("CREATE TABLE IF NOT EXISTS forms (id INT AUTO_INCREMENT PRIMARY KEY, volunteer_id INT NOT NULL, center_id INT NOT NULL, applicant_name VARCHAR(100) NOT NULL, father_name VARCHAR(100), mother_name VARCHAR(100), dob DATE, gender VARCHAR(20), mobile VARCHAR(20), address TEXT, mandal_name VARCHAR(100), sabha_type VARCHAR(50), standard VARCHAR(20), school_name VARCHAR(100), percentage VARCHAR(10), grade VARCHAR(10), rank VARCHAR(50), mother_dob DATE, father_dob DATE, child_member_id VARCHAR(50), father_member_id VARCHAR(50), mother_member_id VARCHAR(50), contact_area VARCHAR(100), remarks TEXT, status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
        
        $pdo->exec("CREATE TABLE IF NOT EXISTS distribution_records (id INT AUTO_INCREMENT PRIMARY KEY, volunteer_id INT NOT NULL, center_id INT NOT NULL, receiver_name VARCHAR(100) NOT NULL, receiver_mobile VARCHAR(20), item_name VARCHAR(100), quantity INT, distribution_date DATE, remarks TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
        
        $pdo->exec("CREATE TABLE IF NOT EXISTS activity_logs (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, user_role ENUM('admin', 'center', 'volunteer'), activity TEXT NOT NULL, ip_address VARCHAR(45), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
        
        $pdo->exec("CREATE TABLE IF NOT EXISTS system_settings (id INT AUTO_INCREMENT PRIMARY KEY, setting_key VARCHAR(50) UNIQUE NOT NULL, setting_value TEXT, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)");
        $pdo->exec("INSERT IGNORE INTO system_settings (setting_key, setting_value) VALUES ('org_name', 'Swaminarayan Mandir Vasna Sanstha (SMVS)'), ('system_title', 'Inam-Vitran'), ('contact_email', 'support@inamvitran.com'), ('attendance_card_toggle', '0')");

        // Ensure default admin exists — only INSERT if not present, never overwrite password
        $checkAdmin = $pdo->prepare("SELECT id FROM admins WHERE username = 'admin'");
        $checkAdmin->execute();
        $adminUser = $checkAdmin->fetch();

        if (!$adminUser) {
            $pass = password_hash('admin123', PASSWORD_BCRYPT);
            $pdo->prepare("INSERT INTO admins (username, password, full_name) VALUES ('admin', ?, 'Administrator')")->execute([$pass]);
        }
        file_put_contents(__DIR__ . '/config/.installed_index', time());
    }
} catch (Exception $e) {
    // Silently continue
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Rate limit: max 10 login attempts per IP per 60 seconds
    rateLimit('login', 10, 60);
    // CSRF verification
    verifyCsrf();

    $username = clean($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = clean($_POST['role'] ?? '');

    if ($username && $password && in_array($role, ['admin', 'center', 'volunteer'], true)) {
        try {
            $user = null;
            if ($role === 'admin') {
                $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
                $stmt->execute([$username]);
                $user = $stmt->fetch();
            } elseif ($role === 'center') {
                $stmt = $pdo->prepare("SELECT * FROM centers WHERE username = ? AND status = 'active'");
                $stmt->execute([$username]);
                $user = $stmt->fetch();
            } elseif ($role === 'volunteer') {
                $stmt = $pdo->prepare("SELECT * FROM volunteers WHERE username = ? AND status = 'active'");
                $stmt->execute([$username]);
                $user = $stmt->fetch();
            }

            if ($user && password_verify($password, $user['password'])) {
                // Regenerate session ID on login (prevent session fixation)
                session_regenerate_id(true);

                $_SESSION['user_id']   = $user['id'];
                $_SESSION['username']  = $user['username'];
                $_SESSION['role']      = $role;
                $_SESSION['full_name'] = $user['full_name'] ?? $user['center_name'] ?? $user['username'];
                $_SESSION['_last_regen']  = time();
                $_SESSION['_bound_ua']    = md5(substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 120));

                if ($role === 'volunteer') {
                    $_SESSION['center_id'] = $user['center_id'];
                    $_SESSION['dept_id']   = $user['dept_id'];
                } elseif ($role === 'center') {
                    $_SESSION['center_id'] = $user['id'];
                }

                // Log the activity
                logActivity($pdo, $user['id'], $role, 'Logged In');

                // Redirect based on role
                switch ($role) {
                    case 'admin':     header('Location: admin/dashboard.php');     break;
                    case 'center':    header('Location: center/dashboard.php');    break;
                    case 'volunteer': header('Location: volunteer/dashboard.php'); break;
                }
                exit;
            } else {
                $error = 'Invalid username, password, or account inactive.';
            }
        } catch (PDOException $e) {
            $error = 'System error. Please try again later.';
        }
    } else {
        $error = 'Please fill all fields.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Inam-Vitran</title>
    <!-- Add Favicon -->
    <link rel="icon" type="image/png" href="assets/logo.png">
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            box-sizing: border-box;
        }

        :root {
            --primary: #f59e0b; /* Divine Golden Amber */
            --primary-hover: #d97706;
            --accent: #7c3aed; /* Purple-Indigo */
            --bg-overlay: rgba(9, 13, 22, 0.2);
            --card-bg: rgba(255, 255, 255, 0.85);
            --text-main: #0f172a;
            --text-muted: #475569;
        }

        html, body {
            max-width: 100%;
            overflow-x: hidden;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(rgba(9, 13, 22, 0.15), rgba(9, 13, 22, 0.15)), url('assets/bg.webp');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            position: relative;
            overflow: hidden;
        }

        .org-title {
            font-family: 'Outfit', sans-serif;
            font-size: 2.2rem;
            font-weight: 900;
            text-align: center;
            margin-bottom: 1rem;
            letter-spacing: 0.5px;
            z-index: 10;
            padding: 0 1rem;
            background: linear-gradient(135deg, #f59e0b 0%, #fcd34d 50%, #ffffff 100%);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            filter: drop-shadow(0 4px 10px rgba(0, 0, 0, 0.6));
        }

        /* Mobile Responsive adjustments */
        @media (max-width: 768px) {
            body {
                background-image: linear-gradient(rgba(9, 13, 22, 0.2), rgba(9, 13, 22, 0.2)), url('assets/bg_mobile.webp');
                height: 100vh;
                overflow: hidden;
            }

            .org-title {
                font-size: 1.3rem;
                margin-bottom: 0.8rem;
            }

            .login-container {
                padding: 1.5rem 1.5rem !important;
                border-radius: 1.5rem !important;
                width: 92% !important;
                max-width: 360px;
            }

            .logo {
                font-size: 1.8rem !important;
            }
        }

        /* Decorative Background Elements */
        body::before, body::after {
            content: '';
            position: absolute;
            width: 450px;
            height: 450px;
            border-radius: 50%;
            filter: blur(120px);
            z-index: -1;
            opacity: 0.25;
        }

        body::before {
            background: var(--primary);
            top: -100px;
            left: -100px;
        }

        body::after {
            background: var(--accent);
            bottom: -100px;
            right: -100px;
        }

        .login-container {
            background: var(--card-bg);
            backdrop-filter: blur(25px);
            -webkit-backdrop-filter: blur(25px);
            border: 1px solid rgba(255, 255, 255, 0.6);
            padding: 2rem 2.5rem;
            border-radius: 2.5rem;
            box-shadow: 
                0 10px 30px -10px rgba(9, 13, 22, 0.15),
                0 30px 60px -15px rgba(9, 13, 22, 0.2),
                inset 0 0 0 1px rgba(255, 255, 255, 0.4);
            width: 90%;
            max-width: 440px;
            text-align: center;
            position: relative;
            z-index: 1;
            overflow: visible;
            animation: slideUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) both;
        }

        .login-container::after {
            content: '';
            position: absolute;
            top: -2px; left: -2px; right: -2px; bottom: -2px;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            z-index: -1;
            border-radius: 2.5rem;
            opacity: 0.12;
            filter: blur(12px);
            transition: opacity 0.5s ease;
        }

        .login-container:hover::after {
            opacity: 0.25;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(40px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .logo-section {
            margin-bottom: 1.5rem;
        }

        .logo {
            font-family: 'Outfit', sans-serif;
            font-size: 2.5rem;
            font-weight: 900;
            background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 100%);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.1rem;
            letter-spacing: -1px;
            filter: drop-shadow(0 2px 8px rgba(245, 158, 11, 0.1));
        }

        .subtitle {
            font-family: 'Outfit', sans-serif;
            background: linear-gradient(135deg, #ec4899 0%, #8b5cf6 100%);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: 1.2rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-top: 5px;
        }

        .form-group {
            margin-bottom: 1.5rem;
            text-align: left;
        }

        label {
            display: block;
            margin-bottom: 0.6rem;
            font-size: 0.78rem;
            font-weight: 800;
            color: var(--text-main);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-wrapper i.fa-lock, .input-wrapper i.fa-user {
            position: absolute;
            left: 1.25rem;
            color: var(--text-muted);
            font-size: 1.1rem;
            transition: all 0.3s;
            pointer-events: none;
        }

        .toggle-password {
            position: absolute;
            right: 1.25rem;
            color: var(--text-muted);
            font-size: 1.1rem;
            cursor: pointer;
            transition: all 0.3s;
        }

        .toggle-password:hover {
            color: var(--accent);
        }

        input {
            width: 100%;
            padding: 1.1rem 1.4rem 1.1rem 3.2rem;
            background: rgba(255, 255, 255, 0.75);
            border: 2px solid rgba(241, 245, 249, 0.8);
            border-radius: 1.5rem;
            color: var(--text-main);
            font-size: 1rem;
            font-weight: 500;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-sizing: border-box;
            box-shadow: 0 2px 4px rgba(0,0,0,0.01);
        }

        input:focus {
            outline: none;
            border-color: var(--accent);
            background: white;
            box-shadow: 0 10px 20px -8px var(--accent-glow);
            transform: translateY(-2px);
        }

        input:focus + i.fa-user, input:focus + i.fa-lock {
            color: var(--accent);
            transform: scale(1.15);
        }

        .role-selector {
            display: flex;
            background: #f1f5f9;
            padding: 0.4rem;
            border-radius: 1.5rem;
            gap: 0.3rem;
            margin-bottom: 1.75rem;
            border: 1px solid #e2e8f0;
        }

        .role-option {
            flex: 1;
            cursor: pointer;
            padding: 0.85rem 0.5rem;
            border-radius: 1.2rem;
            font-size: 0.85rem;
            font-weight: 700;
            color: var(--text-muted);
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.1);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .role-option:hover:not(.active) {
            color: var(--text-main);
            background: rgba(255, 255, 255, 0.5);
        }

        .role-option.active {
            background: linear-gradient(135deg, var(--accent) 0%, var(--primary) 100%);
            color: white;
            box-shadow: 0 8px 20px -4px rgba(124, 58, 237, 0.4);
            transform: scale(1.02);
        }

        .btn-login {
            width: 100%;
            padding: 1.25rem;
            background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 100%);
            color: white;
            border: none;
            border-radius: 1.5rem;
            font-size: 1.15rem;
            font-weight: 800;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            margin-top: 1rem;
            box-shadow: 0 10px 25px -5px rgba(124, 58, 237, 0.3);
            text-transform: uppercase;
            letter-spacing: 1.5px;
            position: relative;
            overflow: hidden;
        }

        .btn-login::after {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(
                to bottom right,
                rgba(255, 255, 255, 0) 0%,
                rgba(255, 255, 255, 0.1) 40%,
                rgba(255, 255, 255, 0.4) 50%,
                rgba(255, 255, 255, 0.1) 60%,
                rgba(255, 255, 255, 0) 100%
            );
            transform: rotate(45deg);
            transition: all 0.6s;
            opacity: 0;
        }

        .btn-login:hover::after {
            left: 100%;
            top: 100%;
            opacity: 1;
        }

        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 20px 40px -10px rgba(124, 58, 237, 0.4);
            filter: brightness(1.05);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .error-message {
            background: var(--danger-bg);
            border: 1px solid var(--danger-border);
            color: var(--danger-text);
            padding: 1rem;
            border-radius: 1.2rem;
            margin-bottom: 2rem;
            font-size: 0.9rem;
            font-weight: 600;
            animation: shake 0.5s cubic-bezier(.36,.07,.19,.97) both;
        }

        @keyframes shake {
            10%, 90% { transform: translate3d(-1px, 0, 0); }
            20%, 80% { transform: translate3d(2px, 0, 0); }
            30%, 50%, 70% { transform: translate3d(-4px, 0, 0); }
            40%, 60% { transform: translate3d(4px, 0, 0); }
        }

        input[type="radio"] {
            display: none;
        }

        ::placeholder {
            color: rgba(71, 85, 105, 0.4);
        }
        @media (max-width: 480px) {
            .login-container {
                width: 85% !important;
                padding: 2.2rem 1.5rem !important;
            }
            .logo-section { margin-bottom: 1.2rem; }
            .logo { font-size: 1.8rem !important; margin-bottom: 0; }
            .subtitle { font-size: 0.9rem; margin-top: 0.1rem; }
            .org-title { font-size: 1.2rem; margin-bottom: 0.8rem; line-height: 1.2; }
            .role-selector {
                flex-direction: column !important;
                gap: 5px;
                padding: 6px;
                margin-bottom: 1.2rem;
            }
            .role-option {
                padding: 0.6rem 0.2rem;
                font-size: 0.7rem;
                letter-spacing: 0.5px;
            }
            .form-group {
                margin-bottom: 1.2rem;
            }
            label {
                font-size: 0.7rem;
                margin-bottom: 0.4rem;
            }
            input {
                padding: 0.9rem 1rem 0.9rem 2.8rem;
                font-size: 0.9rem;
            }
            .input-wrapper i.fa-lock, .input-wrapper i.fa-user {
                left: 1.1rem;
                font-size: 0.95rem;
            }
            .toggle-password {
                right: 1.1rem;
                font-size: 0.95rem;
            }
            .btn-login {
                padding: 1rem;
                font-size: 1rem;
                margin-top: 0.8rem;
            }
            .footer-text { font-size: 0.7rem !important; bottom: 12px !important; }
        }
    </style>
</head>
<body>
    <h1 class="org-title">Swaminarayan Mandir Vasna Sanstha (SMVS)</h1>
    <div class="login-container">
        <div class="logo-section">
            <div class="logo">Inam-Vitran</div>
            <p class="subtitle">Balika Mandal</p>
        </div>

        <?php if ($error): ?>
            <div class="error-message"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <?php echo csrfField(); ?>
            <div class="form-group">
                <label>Select Your Role</label>
                <div class="role-selector" id="roleSelector">
                    <label class="role-option" data-role="admin">
                        <input type="radio" name="role" value="admin"> Admin
                    </label>
                    <label class="role-option" data-role="center">
                        <input type="radio" name="role" value="center"> Center
                    </label>
                    <label class="role-option active" data-role="volunteer">
                        <input type="radio" name="role" value="volunteer" checked> Volunteer
                    </label>
                </div>
            </div>

            <div class="form-group">
                <label for="username">Username</label>
                <div class="input-wrapper">
                    <input type="text" id="username" name="username" placeholder="Enter your username" required>
                    <i class="fas fa-user"></i>
                </div>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-wrapper">
                    <input type="password" id="password" name="password" placeholder="••••••••" required>
                    <i class="fas fa-lock"></i>
                    <i class="far fa-eye toggle-password" id="togglePassword"></i>
                </div>
            </div>

            <button type="submit" class="btn-login">Sign In</button>
        </form>
    </div>

    <script>
        document.getElementById('roleSelector').addEventListener('click', (e) => {
            const option = e.target.closest('.role-option');
            if (option) {
                document.querySelectorAll('.role-option').forEach(el => el.classList.remove('active'));
                option.classList.add('active');
                option.querySelector('input').checked = true;
            }
        });

        const togglePassword = document.getElementById('togglePassword');
        const password = document.getElementById('password');

        togglePassword.addEventListener('click', function () {
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });
    </script>
    <div class="footer-text" style="position: absolute; bottom: 20px; left: 0; width: 100%; text-align: center; color: #334155; font-size: 0.85rem; font-weight: 700; letter-spacing: 1px; text-shadow: 0 1px 2px rgba(255,255,255,0.8);">
        &copy; <?php echo date('Y'); ?> SMVS InamVitran. All rights reserved.
    </div>
</body>
</html>
