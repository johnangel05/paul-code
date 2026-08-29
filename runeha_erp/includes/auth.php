<?php
/**
 * Authentication and Authorization Helper
 * This file should be included at the top of pages that need authentication
 */

// Check if already loaded to prevent duplicate declaration
if (!function_exists('checkAuth')) {

    require_once __DIR__ . '/../config/database.php';

    // ============================================
    // AUTHENTICATION FUNCTIONS
    // ============================================

    function checkAuth() {
        if (!isLoggedIn()) {
            header('Location: ' . APP_URL . 'login.php');
            exit();
        }
    }

    function checkDepartment($allowed_departments = []) {
        checkAuth();
        if (empty($allowed_departments)) return true;
        if (isAdmin()) return true;
        if (in_array($_SESSION['department'], $allowed_departments)) return true;
        
        header('HTTP/1.0 403 Forbidden');
        die('Access Denied. You do not have permission to view this page.');
    }

    function requireRole($role) {
        checkAuth();
        if ($_SESSION['role'] !== $role && !isAdmin()) {
            header('HTTP/1.0 403 Forbidden');
            die('Access Denied. You need ' . $role . ' permissions.');
        }
    }

    // ============================================
    // PERMISSION CHECK FUNCTIONS
    // ============================================

    function canViewModule($module) {
        if (!isLoggedIn()) return false;
        if (isAdmin()) return true;
        
        $allowed = [
            'procurement' => ['procurement'],
            'engineering' => ['engineering'],
            'accounting' => ['accounting'],
            'warehouse' => ['warehouse']
        ];
        
        $user_dept = $_SESSION['department'];
        return in_array($user_dept, $allowed[$module] ?? []);
    }

    function canEdit() {
        if (!isLoggedIn()) return false;
        if (isAdmin()) return true;
        return $_SESSION['role'] === 'manager';
    }

    function canDelete() {
        if (!isLoggedIn()) return false;
        if (isAdmin()) return true;
        return $_SESSION['role'] === 'manager';
    }

    // ============================================
    // USER INFO FUNCTIONS
    // ============================================

    function getCurrentUserFullName() {
        return $_SESSION['full_name'] ?? 'User';
    }

    function getCurrentUserDepartment() {
        return $_SESSION['department'] ?? 'unknown';
    }

    function getCurrentUserRole() {
        return $_SESSION['role'] ?? 'staff';
    }

    function isUserActive() {
        if (!isLoggedIn()) return false;
        global $pdo;
        try {
            $stmt = $pdo->prepare("SELECT status FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();
            return $user && $user['status'] === 'active';
        } catch(PDOException $e) {
            return false;
        }
    }
}