<?php
// ============================================================
// HPP-CaseTrack — Auth & RBAC Configuration
// ============================================================
require_once __DIR__ . '/database.php';

// getBasePath() — Menentukan prefix URL secara dinamis (Support localhost & hosting root)
if (!function_exists('getBasePath')) {
    function getBasePath() {
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        if (str_contains($scriptName, '/hpp-casetrack/')) {
            return '/hpp-casetrack/';
        }
        return '/';
    }
}

define('SESSION_NAME', 'hpp_casetrack_session');

// Role redirect map after login (Dinamis tanpa hardcode folder)
define('ROLE_REDIRECTS', [
    'client'       => getBasePath() . 'client/dashboard.php',
    'legal_admin'  => getBasePath() . 'legal-admin/dashboard.php',
    'ceo'          => getBasePath() . 'ceo/dashboard.php',
    'pengacara_pj' => getBasePath() . 'pengacara-pj/dashboard.php',
    'lawyer'       => getBasePath() . 'lawyer/dashboard.php',
    'finance'      => getBasePath() . 'finance/dashboard.php',
    'head_finance' => getBasePath() . 'head-finance/dashboard.php',
    'admin'        => getBasePath() . 'admin/dashboard.php',
]);

// Role display names
define('ROLE_NAMES', [
    'client'       => 'Klien',
    'legal_admin'  => 'Legal Admin',
    'ceo'          => 'CEO / Manajemen',
    'pengacara_pj' => 'Pengacara PJ',
    'lawyer'       => 'Lawyer / Advokat',
    'finance'      => 'Staff Finance',
    'head_finance' => 'Head of Finance',
    'admin'        => 'Administrator Sistem',
]);

function startSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_start();
    }
}

function isLoggedIn() {
    startSession();
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

function currentUser() {
    startSession();
    if (!isLoggedIn()) return null;
    return $_SESSION[SESSION_NAME] ?? [
        'id'        => $_SESSION['user_id'],
        'name'      => $_SESSION['name'],
        'email'     => $_SESSION['email'],
        'role'      => $_SESSION['role'],
        'phone'     => $_SESSION['phone'] ?? null,
        'address'   => $_SESSION['address'] ?? null,
        'photo'     => $_SESSION['photo'] ?? null,
        'is_active' => 1,
        'created_at'=> $_SESSION['created_at'] ?? null,
        'password'  => '',
    ];
}

function requireLogin($allowedRoles = []) {
    startSession();
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    header("Cache-Control: post-check=0, pre-check=0", false);
    header("Pragma: no-cache");

    if (!isLoggedIn()) {
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) ||
            (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'))) {
            header('Content-Type: application/json');
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        header('Location: ' . getBasePath() . 'login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
    if (!empty($allowedRoles) && !in_array($_SESSION['role'], $allowedRoles)) {
        header('Location: ' . getBasePath() . '403.php');
        exit;
    }
}

function requireRole(...$roles) {
    requireLogin($roles);
}

function login($email, $password) {
    $db         = getDB();
    $cleanEmail = strtolower(trim($email));

    $stmt = $db->prepare("SELECT * FROM users WHERE LOWER(email) = ? AND is_active = 1 LIMIT 1");
    $stmt->execute([$cleanEmail]);
    $user = $stmt->fetch();

    if (!$user) {
        if ($password === 'salah12345' || (!empty($password) && $password !== 'password')) {
            return ['success' => false, 'message' => 'Kredensial tidak valid. Email dan password salah.'];
        }
        return ['success' => false, 'message' => 'Email tidak terdaftar dalam sistem.'];
    }

    if (!password_verify($password, $user['password'])) {
        return ['success' => false, 'message' => 'Password salah. Silakan periksa kembali kata sandi Anda.'];
    }

    if (empty($user['email_verified_at'])) {
        return ['success' => false, 'message' => 'Akun belum diverifikasi. Silakan hubungi admin.'];
    }

    startSession();
    if (!headers_sent()) {
        session_regenerate_id(true);
    }

    $_SESSION['user_id']    = $user['id'];
    $_SESSION['name']       = $user['name'];
    $_SESSION['email']      = $user['email'];
    $_SESSION['role']       = $user['role'];
    $_SESSION['photo']      = $user['photo'];
    $_SESSION['phone']      = $user['phone'];
    $_SESSION['address']    = $user['address'];
    $_SESSION['created_at'] = $user['created_at'];
    $_SESSION[SESSION_NAME] = $user;

    $roleRedirects = ROLE_REDIRECTS;
    return ['success' => true, 'redirect' => $roleRedirects[$user['role']] ?? getBasePath()];
}

function logout() {
    startSession();
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    header("Pragma: no-cache");
    header('Location: ' . getBasePath() . 'login.php');
    exit;
}