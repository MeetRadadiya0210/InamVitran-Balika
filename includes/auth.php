<?php
/**
 * Auth — Session security hardening
 * Inam-Vitran
 */

function checkAuth($allowedRoles) {
    if (session_status() === PHP_SESSION_NONE) {
        // Secure session settings before starting
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_strict_mode', 1);
        ini_set('session.cookie_samesite', 'Lax');
        ini_set('session.gc_maxlifetime', 7200);   // 2 hours session lifetime
        ini_set('session.use_only_cookies', 1);
        session_start();
    }

    // ── Session Fixation Protection ──────────────────────
    // Initial generation handled during login. Periodic regeneration removed due to concurrent request logouts.

    // ── User-Agent Binding ───────────────────────────
    // Detect session hijacking: if UA changes mid-session, kill it. (IP binding removed to prevent dynamic IP logouts)
    $currentUA = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 120);

    if (!isset($_SESSION['_bound_ua'])) {
        $_SESSION['_bound_ua'] = md5($currentUA);
    } elseif (
        $_SESSION['_bound_ua'] !== md5($currentUA)
    ) {
        // Possible session hijack — destroy and redirect
        session_unset();
        session_destroy();
        header('Location: ../index.php?err=session');
        exit;
    }

    // ── Authentication Check ─────────────────────────────
    if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
        header('Location: ../index.php');
        exit;
    }

    // ── Role Authorization ───────────────────────────────
    if (!in_array($_SESSION['role'] ?? '', $allowedRoles, true)) {
        http_response_code(403);
        die("403 — Unauthorized access.");
    }
}
?>
