<?php
// switch-role.php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/ams.php';
require_once __DIR__ . '/includes/roles.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['user_id'])) {
    header('Location: index.php?error=access');
    exit;
}

$userId      = (int)$_SESSION['user_id'];
$amsId       = (string)($_SESSION['ams_id'] ?? '');
$targetRole  = strtoupper(trim((string)($_POST['target_role'] ?? '')));

if ($amsId !== '' && !is_ams_member_active($ams, $amsId)) {
    session_unset();
    session_destroy();
    header('Location: index.php?error=ams_inactive');
    exit;
}

if (!user_has_role($conn, $userId, $targetRole)) {
    header('Location: ' . role_home((string)($_SESSION['role'] ?? 'STUDENT')) . '?error=role_denied');
    exit;
}

$_SESSION['role']  = $targetRole;
$_SESSION['roles'] = get_user_roles($conn, $userId);

header('Location: ' . role_home($targetRole));
exit;