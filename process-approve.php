<?php
// process-approve.php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/venues.php';
require_once 'snippets/venue-booking-logic.php';

require_role('MANAGEMENT');

if (isset($_POST['event_id'])) {
    $id         = (int) $_POST['event_id'];
    $reviewerId = (int) $_SESSION['user_id'];
    $action     = isset($_POST['action']) ? strtoupper(trim($_POST['action'])) : 'APPROVE';
    $reason     = isset($_POST['reason']) ? trim($_POST['reason']) : '';

    $isApproved = ($action === 'APPROVE');
    $newStatus  = $isApproved ? 'APPROVED' : 'REJECTED';

    if (!$isApproved && $reason === '') {
        header('Location: management.php?msg=reason_required');
        exit;
    }

    try {
        mysqli_begin_transaction($conn);

        // 1. Update event status
        $stmt = mysqli_prepare($conn, "UPDATE event SET event_status = ?
                                       WHERE event_id = ? AND event_status = 'PENDING_APPROVAL'");
        mysqli_stmt_bind_param($stmt, 'si', $newStatus, $id);
        mysqli_stmt_execute($stmt);

        // 2. Log management approval/rejection decision
        $appStmt = mysqli_prepare($conn, "INSERT INTO event_approval (event_id, reviewed_by, decision, reason) 
                                          VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($appStmt, 'iiss', $id, $reviewerId, $newStatus, $reason);
        mysqli_stmt_execute($appStmt);

        // 3. Update venue_booking: CONFIRMED if approved, CANCELLED if rejected
        update_venue_booking_on_decision($conn, $id, $isApproved);

        mysqli_commit($conn);
        header('Location: management.php?msg=' . ($isApproved ? 'approved' : 'rejected'));
        exit;
    } catch (Throwable $ex) {
        mysqli_rollback($conn);
        header('Location: management.php?msg=' . urlencode($ex->getMessage()));
        exit;
    }
}

header('Location: management.php');
exit;