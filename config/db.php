<?php
// ─── Auto-detect: Local (XAMPP) or Live (InfinityFree) ───────────────────────
$isLocal = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1', '::1'])
           || str_starts_with($_SERVER['HTTP_HOST'] ?? '', 'localhost');

if ($isLocal) {
    // ── Local XAMPP config ──
    $host    = 'localhost';
    $db      = 'inam_vitran_balika';
    $user    = 'root';
    $pass    = '';
} else {
    // ── InfinityFree Live config ──
    // Aapko InfinityFree ke "MySQL Databases" section me jaakar exact Host Name check karna hoga
    $host    = 'sql300.infinityfree.com'; // ise change kare agar host alag ho
    $db      = 'if0_42256575_inam_vitran_balika'; // Ye database aapko cPanel me create karna hoga
    $user    = 'if0_42256575';
    // NICHE APNA EXACT INFINITYFREE vPANEL PASSWORD DALEIN (abhi maine Shreeji0810 kar diya hai)
    $pass    = 'Shreeji0810';
}

$charset = 'utf8mb4';

// ─── Singleton PDO connection ─────────────────────────────────────────────────
if (!isset($GLOBALS['_pdo_instance'])) {
    try {
        $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => true,
            PDO::ATTR_PERSISTENT         => false,
        ];

        if ($isLocal) {
            $options[PDO::MYSQL_ATTR_INIT_COMMAND] = "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci";
            // Local: try to create DB if not exists
            try {
                $pdo = new PDO($dsn, $user, $pass, $options);
            } catch (\PDOException $e) {
                $pdoBase = new PDO("mysql:host=$host;charset=$charset", $user, $pass, $options);
                $pdoBase->exec("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                unset($pdoBase);
                $pdo = new PDO($dsn, $user, $pass, $options);
            }
        } else {
            $options[PDO::MYSQL_ATTR_INIT_COMMAND] = "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci";
            // Live: direct connect (DB already exists on InfinityFree)
            $pdo = new PDO($dsn, $user, $pass, $options);
        }

        $GLOBALS['_pdo_instance'] = $pdo;

    } catch (\PDOException $e) {
        http_response_code(503);
        error_log("[DB ERROR] " . $e->getMessage());
        die(json_encode(['success' => false, 'message' => 'DB Error: ' . $e->getMessage()]));
    }
} else {
    $pdo = $GLOBALS['_pdo_instance'];
}

// ─── Run Migrations (only once per request via flag) ───────────────────────
if (!isset($GLOBALS['_migrations_done'])) {
    $GLOBALS['_migrations_done'] = true;

    if (!file_exists(__DIR__ . '/.installed_db')) {
        // system_settings
        $pdo->exec("CREATE TABLE IF NOT EXISTS system_settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            setting_key VARCHAR(50) UNIQUE NOT NULL,
            setting_value TEXT,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )");

        $check = $pdo->query("SELECT COUNT(*) FROM system_settings")->fetchColumn();
        if ($check == 0) {
            $pdo->exec("INSERT INTO system_settings (setting_key, setting_value) VALUES
                ('org_name', 'Swaminarayan Mandir Vasna Sanstha (SMVS)'),
                ('system_title', 'Inam-Vitran'),
                ('contact_email', 'support@inamvitran.com'),
                ('attendance_card_toggle', '0')");
        }
        
        // Ensure approval_password exists
        $pdo->exec("INSERT IGNORE INTO system_settings (setting_key, setting_value) VALUES ('approval_password', 'smvs2026')");

        // forms table migrations
        $migrations = [
            "ALTER TABLE forms CHANGE submission_date created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP",
            "ALTER TABLE forms ADD COLUMN status ENUM('pending','approved','rejected') DEFAULT 'pending' AFTER created_at",
            "ALTER TABLE forms ADD COLUMN rejection_reason TEXT AFTER status",
            "ALTER TABLE forms ADD COLUMN mother_mobile VARCHAR(20) AFTER mobile",
            "ALTER TABLE forms ADD COLUMN token_number VARCHAR(50) DEFAULT NULL AFTER status",
            "ALTER TABLE forms ADD COLUMN gift_distributed TINYINT DEFAULT 0 AFTER token_number",
            "ALTER TABLE forms ADD COLUMN distributed_at TIMESTAMP NULL DEFAULT NULL AFTER gift_distributed",
            "ALTER TABLE forms ADD COLUMN distributed_by INT DEFAULT NULL AFTER distributed_at",
            "ALTER TABLE forms ADD COLUMN is_archived TINYINT DEFAULT 0",
            "ALTER TABLE forms ADD COLUMN resubmit_count INT DEFAULT 0",
            "ALTER TABLE forms ADD COLUMN mother_name VARCHAR(100) AFTER father_name",
            "ALTER TABLE forms ADD COLUMN mandal_name VARCHAR(100) AFTER city",
            "ALTER TABLE forms ADD COLUMN sabha_type VARCHAR(50) AFTER mandal_name",
            "ALTER TABLE forms ADD COLUMN standard VARCHAR(50)",
            "ALTER TABLE forms ADD COLUMN school_name VARCHAR(255)",
            "ALTER TABLE forms ADD COLUMN percentage DECIMAL(5,2)",
            "ALTER TABLE forms ADD COLUMN grade VARCHAR(10)",
            "ALTER TABLE forms ADD COLUMN rank VARCHAR(50)",
            "ALTER TABLE forms ADD COLUMN mother_dob DATE",
            "ALTER TABLE forms ADD COLUMN father_dob DATE",
            "ALTER TABLE forms ADD COLUMN child_member_id VARCHAR(50)",
            "ALTER TABLE forms ADD COLUMN father_member_id VARCHAR(50)",
            "ALTER TABLE forms ADD COLUMN mother_member_id VARCHAR(50)",
            "ALTER TABLE forms ADD COLUMN contact_area VARCHAR(100)",
            "ALTER TABLE volunteers ADD COLUMN mandal_name VARCHAR(100)",
            "ALTER TABLE distribution_records ADD COLUMN is_archived TINYINT DEFAULT 0",
            "ALTER TABLE centers ADD COLUMN allow_volunteer_card_download TINYINT DEFAULT 1",
            "ALTER TABLE global_attendance ADD COLUMN is_archived TINYINT DEFAULT 0",
            "ALTER TABLE global_attendance ADD COLUMN form_id INT NULL DEFAULT NULL",
        ];

        foreach ($migrations as $sql) {
            try { $pdo->exec($sql); } catch (Exception $e) { /* Column/table already exists — ignore */ }
        }

        // global_attendance table
        $pdo->exec("CREATE TABLE IF NOT EXISTS global_attendance (
            id INT AUTO_INCREMENT PRIMARY KEY,
            center_id INT NOT NULL,
            volunteer_id INT NOT NULL,
            child_name VARCHAR(255) NOT NULL,
            mother_name VARCHAR(255) NOT NULL,
            father_name VARCHAR(255) NOT NULL,
            child_smvs_id VARCHAR(100),
            mother_smvs_id VARCHAR(100),
            father_smvs_id VARCHAR(100),
            mandal_name VARCHAR(255) NOT NULL,
            is_archived TINYINT DEFAULT 0,
            form_id INT NULL DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (center_id) REFERENCES centers(id) ON DELETE CASCADE,
            FOREIGN KEY (volunteer_id) REFERENCES volunteers(id) ON DELETE CASCADE
        )");

        // ─── Performance Indexes (safe — IF NOT EXISTS equivalent via try/catch) ───
        $indexes = [
            "ALTER TABLE forms ADD INDEX idx_forms_center_status (center_id, status, is_archived)",
            "ALTER TABLE forms ADD INDEX idx_forms_volunteer (volunteer_id)",
            "ALTER TABLE forms ADD INDEX idx_forms_mandal (mandal_name)",
            "ALTER TABLE forms ADD INDEX idx_forms_created (created_at)",
            "ALTER TABLE global_attendance ADD INDEX idx_ga_center (center_id, is_archived)",
            "ALTER TABLE global_attendance ADD INDEX idx_ga_mandal (mandal_name)",
            "ALTER TABLE volunteers ADD INDEX idx_vol_center_dept (center_id, dept_id)",
            "ALTER TABLE distribution_records ADD INDEX idx_dist_center (center_id, is_archived)",
        ];
        foreach ($indexes as $sql) {
            try { $pdo->exec($sql); } catch (Exception $e) { /* Index already exists — ignore */ }
        }
        
        file_put_contents(__DIR__ . '/.installed_db', time());
    }
}
?>
