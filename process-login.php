<?php
// process-login.php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/ams.php';
require_once __DIR__ . '/includes/roles.php';
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$loginId  = trim((string)($_POST['login_id'] ?? $_POST['email'] ?? ''));
$password = (string)($_POST['password'] ?? '');

if ($loginId === '' || $password === '') {
    header('Location: index.php?error=empty');
    exit;
}

// 1. Authenticate against external/mock AMS database ($ams)
$amsMember = verify_ams_credentials($ams, $loginId, $password);
if ($amsMember === null) {
    if (function_exists('log_access')) {
        log_access($conn, null, 'LOGIN', 'ams_member', null, 'FAILED', 'Invalid AMS credentials for: ' . $loginId);
    }
    header('Location: index.php?error=invalid');
    exit;
}

$amsId = (string)$amsMember['ams_id'];

// 2. Require an existing, ACTIVE Trace profile linked to this AMS ID
$stmt = $conn->prepare(
    "SELECT user_id, first_name, last_name, email, role, account_status
     FROM user_account
     WHERE (admission_no = ? OR identity_ref = ? OR email = ?)
     LIMIT 1"
);
$stmt->bind_param('sss', $amsId, $amsId, $amsMember['email']);
$stmt->execute();
$traceUser = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$traceUser || $traceUser['account_status'] !== 'ACTIVE') {
    if (function_exists('log_access')) {
        log_access($conn, null, 'LOGIN', 'user_account', null, 'DENIED', 'No active Trace profile for AMS ID: ' . $amsId);
    }
    header('Location: index.php?error=no_profile');
    exit;
}

$userId = (int)$traceUser['user_id'];
$roles  = get_user_roles($conn, $userId);
if (empty($roles)) {
    $roles = [$traceUser['role']];
}

// Pick highest-priority role from ordered list
$activeRole = $roles[0];

session_regenerate_id(true);
$_SESSION['user_id']    = $userId;
$_SESSION['ams_id']     = $amsId;
$_SESSION['full_name']  = trim($traceUser['first_name'] . ' ' . $traceUser['last_name']);
$_SESSION['role']       = $activeRole;
$_SESSION['roles']      = $roles;

if (function_exists('log_access')) {
    log_access($conn, $userId, 'LOGIN', 'user_account', $userId, 'SUCCESS', 'Logged in via AMS as ' . $activeRole);
}

header('Location: ' . role_home($activeRole));
exit;