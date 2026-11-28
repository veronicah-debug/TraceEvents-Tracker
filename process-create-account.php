<?php
// process-create-account.php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/ams.php';
require_once __DIR__ . '/includes/roles.php';
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: create-account.php');
    exit;
}

$amsInput        = trim((string)($_POST['ams_id'] ?? ''));
$amsPassword     = (string)($_POST['ams_password'] ?? '');
$tracePassword   = (string)($_POST['trace_password'] ?? '');
$confirmPassword = (string)($_POST['confirm_password'] ?? '');

if ($amsInput === '' || $amsPassword === '' || $tracePassword === '' || $confirmPassword === '') {
    header('Location: create-account.php?error=empty');
    exit;
}

if ($tracePassword !== $confirmPassword) {
    header('Location: create-account.php?error=mismatch');
    exit;
}

if (strlen($tracePassword) < 8) {
    header('Location: create-account.php?error=short_pass');
    exit;
}

// 1. Verify identity against ams_mock
$amsMember = verify_ams_credentials($ams, $amsInput, $amsPassword);
if ($amsMember === null) {
    header('Location: create-account.php?error=ams_invalid');
    exit;
}

$amsId     = (string)$amsMember['ams_id'];
$email     = (string)$amsMember['email'];
$firstName = (string)$amsMember['first_name'];
$lastName  = (string)$amsMember['last_name'];

// 2. Check that no Trace profile already exists for this AMS ID or email
$chk = $conn->prepare(
    "SELECT user_id FROM user_account WHERE admission_no = ? OR identity_ref = ? OR email = ? LIMIT 1"
);
$chk->bind_param('sss', $amsId, $amsId, $email);
$chk->execute();
$existing = $chk->get_result()->fetch_assoc();
$chk->close();

if ($existing) {
    header('Location: create-account.php?error=exists');
    exit;
}

// 3. Create Trace profile with default STUDENT role
$passwordHash = password_hash($tracePassword, PASSWORD_DEFAULT);
$defaultRole  = 'STUDENT';

$conn->begin_transaction();
try {
    $ins = $conn->prepare(
        "INSERT INTO user_account (identity_ref, admission_no, first_name, last_name, email, password_hash, role, account_status)
         VALUES (?, ?, ?, ?, ?, ?, ?, 'ACTIVE')"
    );
    $ins->bind_param('sssssss', $amsId, $amsId, $firstName, $lastName, $email, $passwordHash, $defaultRole);
    $ins->execute();
    $newUserId = (int)$conn->insert_id;
    $ins->close();

    $roleStmt = $conn->prepare("INSERT INTO user_role (user_id, role) VALUES (?, ?)");
    $roleStmt->bind_param('is', $newUserId, $defaultRole);
    $roleStmt->execute();
    $roleStmt->close();

    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    error_log('Account creation failed: ' . $e->getMessage());
    header('Location: create-account.php?error=db');
    exit;
}

if (function_exists('log_access')) {
    log_access($conn, $newUserId, 'CREATE_ACCOUNT', 'user_account', $newUserId, 'SUCCESS', 'Self-service account created via AMS ' . $amsId);
}

session_regenerate_id(true);
$_SESSION['user_id']   = $newUserId;
$_SESSION['ams_id']    = $amsId;
$_SESSION['full_name'] = trim($firstName . ' ' . $lastName);
$_SESSION['role']      = $defaultRole;
$_SESSION['roles']     = [$defaultRole];

header('Location: ' . role_home($defaultRole));
exit;