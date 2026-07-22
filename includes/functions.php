<?php
/**
 * Utility functions — Inam-Vitran
 * Sanitization, Rate Limiting, Helpers
 */

// ── CSRF Token Functions ─────────────────────────────────
function csrfToken() {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrfField() {
    return '<input type="hidden" name="_csrf_token" value="' . csrfToken() . '">';
}

function verifyCsrf() {
    $token = $_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals($_SESSION['_csrf_token'] ?? '', $token)) {
        http_response_code(403);
        die(json_encode(['success' => false, 'message' => 'Invalid CSRF token. Please refresh and try again.']));
    }
}

// ── Output Sanitization ──────────────────────────────────
function h($string) {
    return htmlspecialchars((string)($string ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

// ── Safe integer cast ────────────────────────────────────
function intval_safe($val) {
    return (int) filter_var($val, FILTER_SANITIZE_NUMBER_INT);
}

// ── Safe string input (strip tags + trim) ───────────────
function clean($val) {
    return trim(strip_tags((string)($val ?? '')));
}

// ── Format date for display ──────────────────────────────
function formatDate($date) {
    if (!$date) return 'N/A';
    return date('d M Y', strtotime($date));
}

// ── Log activity to database ─────────────────────────────
function logActivity($pdo, $user_id, $role, $activity) {
    try {
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, user_role, activity, ip_address) VALUES (?, ?, ?, ?)");
        $stmt->execute([
            (int)$user_id,
            $role,
            substr(clean($activity), 0, 500),
            $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'
        ]);
    } catch (Exception $e) {
        // Non-critical — don't crash on log failure
        error_log("[logActivity] " . $e->getMessage());
    }
}

// ── Rate Limiter (file-based, no Redis needed) ───────────
// Prevents brute-force on login / API endpoints
// Usage: rateLimit('login', 5, 60) → max 5 attempts per 60 seconds per IP
function rateLimit($action, $maxAttempts = 10, $windowSeconds = 60) {
    $ip      = preg_replace('/[^a-zA-Z0-9_\-\.]/', '', $_SERVER['REMOTE_ADDR'] ?? '0');
    $dir     = sys_get_temp_dir() . '/inam_rl/';
    $file    = $dir . md5($action . '_' . $ip) . '.json';

    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }

    $now  = time();
    $data = ['count' => 0, 'window_start' => $now];

    if (file_exists($file)) {
        $raw = @json_decode(file_get_contents($file), true);
        if ($raw && isset($raw['window_start'])) {
            if ($now - $raw['window_start'] < $windowSeconds) {
                $data = $raw;
            }
            // else: window expired — reset
        }
    }

    $data['count']++;
    @file_put_contents($file, json_encode($data), LOCK_EX);

    if ($data['count'] > $maxAttempts) {
        http_response_code(429);
        die(json_encode([
            'success' => false,
            'message' => 'Too many requests. Please wait ' . $windowSeconds . ' seconds and try again.'
        ]));
    }
}

// ── Validate standard range ──────────────────────────────
function isStandardInRange($standard, $std_range) {
    if (!$std_range || $std_range === 'all') return true;

    $standard = trim((string)$standard);

    $ranges = [
        'range_1_2'  => ['Junior KG', 'Senior KG', '1', '2'],
        'range_3_7'  => ['3', '4', '5', '6', '7'],
        'range_8_10' => ['8', '9', '10'],
    ];

    if (isset($ranges[$std_range])) {
        return in_array($standard, $ranges[$std_range], true);
    }

    if ($std_range === 'range_11_up') {
        return in_array($standard, ['11', '12'], true) || stripos($standard, 'College') !== false;
    }

    return true;
}

// ── Generate SR. NO (Token) ──────────────────────────────
function getStandardPrefix($standard) {
    $std = trim((string)$standard);
    if (strcasecmp($std, 'Balvatika') === 0) return 'BV';
    if (strcasecmp($std, 'Senior KG') === 0) return 'S.KG';
    if (strcasecmp($std, 'Junior KG') === 0) return 'J.KG';
    if (preg_match('/^Std\s+(\d+)$/i', $std, $matches)) return $matches[1];
    if (preg_match('/^Sem\s+(\d+)$/i', $std, $matches)) return 'SE' . $matches[1];
    return 'UNK';
}

function generateSrNo($pdo, $standard, $center_id) {
    $prefix = getStandardPrefix($standard);
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM forms WHERE center_id = ? AND standard = ? AND status = 'approved'");
    $stmt->execute([$center_id, $standard]);
    $count = $stmt->fetchColumn();
    
    $seq = intval($count) + 1;
    
    while(true) {
        $sr_no = $prefix . sprintf('%02d', $seq);
        $check = $pdo->prepare("SELECT 1 FROM forms WHERE token_number = ? AND center_id = ?");
        $check->execute([$sr_no, $center_id]);
        if (!$check->fetchColumn()) {
            return $sr_no;
        }
        $seq++;
    }
}

// ── JSON response helper ─────────────────────────────────
function jsonResponse($success, $message = '', $data = []) {
    header('Content-Type: application/json');
    $response = ['success' => (bool)$success, 'message' => $message];
    if (!empty($data)) $response = array_merge($response, $data);
    echo json_encode($response);
    exit;
}

// ── Dynamic Center-Specific Patrika Background Image Helper ──
function getPatrikaBgUrl($pdo, $center_id = null, $defaultName = 'Balikamandal') {
    if (!$center_id && isset($_SESSION['center_id'])) {
        $center_id = $_SESSION['center_id'];
    } elseif (!$center_id && isset($_SESSION['role']) && $_SESSION['role'] === 'center' && isset($_SESSION['user_id'])) {
        $center_id = $_SESSION['user_id'];
    }

    $center_name = '';
    if ($center_id && $pdo) {
        try {
            $stmt = $pdo->prepare("SELECT center_name FROM centers WHERE id = ?");
            $stmt->execute([$center_id]);
            $center_name = trim($stmt->fetchColumn() ?: '');
        } catch (Exception $e) {}
    }

    $possibleExtensions = ['webp', 'jpg', 'jpeg', 'png'];
    $assetsDir = __DIR__ . '/../assets/';

    if ($center_name !== '') {
        $sanitizedCenterName = trim(preg_replace('/(?:\s+Center|\s+Mandal)$/i', '', $center_name));
        $candidates = array_unique([
            $center_name,
            $sanitizedCenterName,
            strtolower($center_name),
            strtolower($sanitizedCenterName),
            ucfirst(strtolower($sanitizedCenterName))
        ]);

        foreach ($candidates as $candidate) {
            if (empty($candidate)) continue;
            foreach ($possibleExtensions as $ext) {
                if (file_exists($assetsDir . $candidate . '.' . $ext)) {
                    return '../assets/' . $candidate . '.' . $ext;
                }
            }
        }
    }

    foreach ($possibleExtensions as $ext) {
        if (file_exists($assetsDir . $defaultName . '.' . $ext)) {
            return '../assets/' . $defaultName . '.' . $ext;
        }
    }

    return '../assets/' . $defaultName . '.webp';
}
