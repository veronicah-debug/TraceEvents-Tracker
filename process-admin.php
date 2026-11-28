<?php
// process-admin.php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/roles.php';
require_once __DIR__ . '/includes/auth.php';

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'ADMIN') {
    header('Location: index.php?error=access');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin.php');
    exit;
}

$adminId = (int)$_SESSION['user_id'];
$action  = (string)($_POST['action'] ?? '');

try {
    if ($action === 'grant_role') {
        $targetUserId = (int)($_POST['user_id'] ?? 0);
        $roleToGrant  = strtoupper(trim((string)($_POST['role'] ?? '')));
        $allowedRoles = ['STUDENT', 'ORGANIZER', 'MANAGEMENT', 'ADMIN'];

        if ($targetUserId <= 0 || !in_array($roleToGrant, $allowedRoles, true)) {
            throw new InvalidArgumentException('Invalid user or role selection.');
        }

        $stmt = $conn->prepare("INSERT IGNORE INTO user_role (user_id, role, granted_by) VALUES (?, ?, ?)");
        $stmt->bind_param('isi', $targetUserId, $roleToGrant, $adminId);
        $stmt->execute();
        $stmt->close();

        // Keep primary role updated if user had none
        $upd = $conn->prepare("UPDATE user_account SET role = ? WHERE user_id = ? AND (role IS NULL OR role = '')");
        $upd->bind_param('si', $roleToGrant, $targetUserId);
        $upd->execute();
        $upd->close();

        header('Location: admin.php?msg=role_granted');
        exit;
    }

    if ($action === 'revoke_role') {
        $targetUserId = (int)($_POST['user_id'] ?? 0);
        $roleToRevoke = strtoupper(trim((string)($_POST['role'] ?? '')));

        if ($targetUserId <= 0 || $roleToRevoke === '') {
            throw new InvalidArgumentException('Invalid role removal request.');
        }

        $stmt = $conn->prepare("DELETE FROM user_role WHERE user_id = ? AND role = ?");
        $stmt->bind_param('is', $targetUserId, $roleToRevoke);
        $stmt->execute();
        $stmt->close();

        header('Location: admin.php?msg=role_revoked');
        exit;
    }

    if ($action === 'toggle_status') {
        $targetUserId = (int)($_POST['user_id'] ?? 0);
        $newStatus    = strtoupper(trim((string)($_POST['account_status'] ?? '')));
        if ($targetUserId <= 0 || !in_array($newStatus, ['ACTIVE', 'INACTIVE', 'SUSPENDED'], true)) {
            throw new InvalidArgumentException('Invalid account status.');
        }
        if ($targetUserId === $adminId && $newStatus !== 'ACTIVE') {
            throw new InvalidArgumentException('You cannot deactivate your own active admin account.');
        }

        $stmt = $conn->prepare("UPDATE user_account SET account_status = ? WHERE user_id = ?");
        $stmt->bind_param('si', $newStatus, $targetUserId);
        $stmt->execute();
        $stmt->close();

        header('Location: admin.php?msg=status_updated');
        exit;
    }

    if ($action === 'delete_user') {
        $targetUserId = (int)($_POST['user_id'] ?? 0);
        if ($targetUserId <= 0 || $targetUserId === $adminId) {
            throw new InvalidArgumentException('Cannot delete this account.');
        }

        $stmt = $conn->prepare("DELETE FROM user_account WHERE user_id = ?");
        $stmt->bind_param('i', $targetUserId);
        $stmt->execute();
        $stmt->close();

        header('Location: admin.php?msg=user_deleted');
        exit;
    }

    if ($action === 'add_venue') {
        $venueName = trim((string)($_POST['venue_name'] ?? ''));
        $capacity  = (int)($_POST['capacity'] ?? 0);
        $features  = trim((string)($_POST['features'] ?? 'Projector, Sound System'));

        if ($venueName === '' || $capacity <= 0) {
            throw new InvalidArgumentException('Venue name and positive capacity are required.');
        }

        $stmt = $conn->prepare("INSERT INTO venue (venue_name, capacity, features, is_blocked) VALUES (?, ?, ?, 0)");
        $stmt->bind_param('sis', $venueName, $capacity, $features);
        $stmt->execute();
        $stmt->close();

        header('Location: admin.php?msg=venue_added');
        exit;
    }

    if ($action === 'toggle_venue_block') {
        $venueId   = (int)($_POST['venue_id'] ?? 0);
        $isBlocked = ((int)($_POST['is_blocked'] ?? 0)) === 1 ? 1 : 0;

        $stmt = $conn->prepare("UPDATE venue SET is_blocked = ? WHERE venue_id = ?");
        $stmt->bind_param('ii', $isBlocked, $venueId);
        $stmt->execute();
        $stmt->close();

        header('Location: admin.php?msg=venue_updated');
        exit;
    }

    header('Location: admin.php');
    exit;
} catch (Throwable $e) {
    header('Location: admin.php?error=' . urlencode($e->getMessage()));
    exit;
}