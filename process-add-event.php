<?php
// process-add-event.php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/venues.php';
require_once 'snippets/venue-booking-logic.php';

require_role('ORGANIZER');

if (!isset($_POST['event_name'])) {
    header('Location: organizer.php');
    exit;
}

$uid         = (int) $_SESSION['user_id'];
$name        = trim($_POST['event_name']);
$description = trim($_POST['description']);
$category    = $_POST['event_category'];
$venue       = trim($_POST['venue']);
$date        = $_POST['event_date'];
$start       = $_POST['start_time'];
$end         = $_POST['end_time'];
$capacity    = (int) $_POST['capacity'];
$deadline    = str_replace('T', ' ', $_POST['registration_deadline']);
$price       = (float) $_POST['ticket_price'];

if ($name === '' || $venue === '' || $date === '' || $start === '' || $end === '' || $deadline === ''
    || $capacity < 1 || $price < 0 || !in_array($category, enum_values($conn, 'event', 'event_category'), true)) {
    header('Location: organizer.php?msg=invalid');
    exit;
}

// 1. Get organizer club membership
$stmt = mysqli_prepare($conn, 'SELECT club_id FROM club_member WHERE user_id = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 'i', $uid);
mysqli_stmt_execute($stmt);
$club = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$club) {
    header('Location: organizer.php?msg=noclub');
    exit;
}
$club_id = (int) $club['club_id'];

// 2. Format ISO datetimes for venue overlap check
$startDatetime = $date . ' ' . (strlen($start) === 5 ? $start . ':00' : $start);
$endDatetime   = $date . ' ' . (strlen($end) === 5 ? $end . ':00' : $end);

// 3. Resolve venue_id from the venue table by name
$vStmt = mysqli_prepare($conn, 'SELECT venue_id FROM venue WHERE venue_name = ? LIMIT 1');
mysqli_stmt_bind_param($vStmt, 's', $venue);
mysqli_stmt_execute($vStmt);
$vResult = mysqli_fetch_assoc(mysqli_stmt_get_result($vStmt));
$venue_id = $vResult ? (int) $vResult['venue_id'] : 0;

try {
    mysqli_begin_transaction($conn);

    // 4. Create the main event record
    $sql = "INSERT INTO event (club_id, created_by, event_name, description, event_category, venue,
                               event_date, start_time, end_time, capacity, registration_deadline,
                               ticket_price, event_status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'PENDING_APPROVAL')";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'iisssssssisd',
        $club_id, $uid, $name, $description, $category, $venue,
        $date, $start, $end, $capacity, $deadline, $price);
    mysqli_stmt_execute($stmt);
    $event_id = mysqli_insert_id($conn);

    // 5. Create default ticket type
    $stmt = mysqli_prepare($conn, "INSERT INTO ticket_type (event_id, type_name, ticket_price, quantity, description, active)
                                   VALUES (?, 'General', ?, ?, 'Standard ticket', 1)");
    mysqli_stmt_bind_param($stmt, 'idi', $event_id, $price, $capacity);
    mysqli_stmt_execute($stmt);

    // 6. Check venue availability & register PENDING venue_booking
    if ($venue_id > 0) {
        create_pending_venue_booking($conn, $venue_id, $event_id, $capacity, $startDatetime, $endDatetime);
    }

    mysqli_commit($conn);
    header('Location: organizer.php?msg=added');
    exit;
} catch (Throwable $ex) {
    mysqli_rollback($conn);
    // If double-booking or capacity check fails, pass error message in URL
    header('Location: organizer.php?msg=' . urlencode($ex->getMessage()));
    exit;
}