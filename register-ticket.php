<?php
// register-ticket.php
declare(strict_types=1);
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/mailer.php';
require_role('STUDENT');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: events.php');
    exit;
}

$studentId    = (int)$_SESSION['user_id'];
$eventId      = (int)($_POST['event_id'] ?? 0);
$ticketTypeId = (int)($_POST['ticket_type_id'] ?? 0);

if ($eventId <= 0 || $ticketTypeId <= 0) {
    $_SESSION['flash_error'] = 'Invalid event or ticket selection.';
    header('Location: events.php');
    exit;
}

try {
    $conn->begin_transaction();

    $evStmt = $conn->prepare(
        "SELECT event_id, event_name, capacity, registration_deadline, event_status,
                event_date, start_time, venue
         FROM event
         WHERE event_id = ?
         FOR UPDATE"
    );
    $evStmt->bind_param('i', $eventId);
    $evStmt->execute();
    $event = $evStmt->get_result()->fetch_assoc();
    $evStmt->close();

    if (!$event || !in_array($event['event_status'], ['APPROVED', 'PUBLISHED'], true)) {
        throw new RuntimeException('This event is not open for registration.');
    }

    if (!empty($event['registration_deadline']) && strtotime($event['registration_deadline']) < time()) {
        throw new RuntimeException('Registration deadline for this event has passed.');
    }

    $ttStmt = $conn->prepare(
        "SELECT ticket_type_id, quantity
         FROM ticket_type
         WHERE ticket_type_id = ? AND event_id = ? AND active = 1"
    );
    $ttStmt->bind_param('ii', $ticketTypeId, $eventId);
    $ttStmt->execute();
    $ticketType = $ttStmt->get_result()->fetch_assoc();
    $ttStmt->close();

    if (!$ticketType) {
        throw new RuntimeException('Selected ticket category is unavailable.');
    }

    $dupStmt = $conn->prepare(
        "SELECT registration_id
         FROM registration
         WHERE student_id = ? AND event_id = ? AND registration_status <> 'CANCELLED'
         LIMIT 1"
    );
    $dupStmt->bind_param('ii', $studentId, $eventId);
    $dupStmt->execute();
    $dup = $dupStmt->get_result()->fetch_assoc();
    $dupStmt->close();

    if ($dup) {
        throw new RuntimeException('You are already registered for this event.');
    }

    $cntStmt = $conn->prepare(
        "SELECT COUNT(*) AS total_reg
         FROM registration
         WHERE event_id = ? AND registration_status = 'CONFIRMED'"
    );
    $cntStmt->bind_param('i', $eventId);
    $cntStmt->execute();
    $totalReg = (int)($cntStmt->get_result()->fetch_assoc()['total_reg'] ?? 0);
    $cntStmt->close();

    if ($totalReg >= (int)$event['capacity']) {
        throw new RuntimeException('Sorry, this event is fully booked.');
    }

    $regStmt = $conn->prepare(
        "INSERT INTO registration (student_id, event_id, ticket_type_id, registration_status)
         VALUES (?, ?, ?, 'CONFIRMED')"
    );
    $regStmt->bind_param('iii', $studentId, $eventId, $ticketTypeId);
    $regStmt->execute();
    $registrationId = (int)$conn->insert_id;
    $regStmt->close();

    $qrRef = 'TET-' . strtoupper(bin2hex(random_bytes(10)));

    $tktStmt = $conn->prepare(
        "INSERT INTO ticket (registration_id, qr_reference, ticket_status)
         VALUES (?, ?, 'ISSUED')"
    );
    $tktStmt->bind_param('is', $registrationId, $qrRef);
    $tktStmt->execute();
    $tktStmt->close();

    $conn->commit();
    log_access($conn, $studentId, 'REGISTER_EVENT', 'REGISTRATION', $registrationId, 'SUCCESS', 'Event ID: ' . $eventId);

    // Fetch student email and name for the confirmation email
    $uStmt = $conn->prepare(
        "SELECT first_name, last_name, email FROM user_account WHERE user_id = ? LIMIT 1"
    );
    $uStmt->bind_param('i', $studentId);
    $uStmt->execute();
    $student = $uStmt->get_result()->fetch_assoc();
    $uStmt->close();

    if ($student && !empty($student['email'])) {
        $formattedDate = date('l, d F Y', strtotime((string)$event['event_date']));
        $formattedTime = substr((string)$event['start_time'], 0, 5);
        send_ticket_confirmation(
            $student['email'],
            trim($student['first_name'] . ' ' . $student['last_name']),
            $event['event_name'],
            $formattedDate,
            $formattedTime,
            $event['venue'],
            $qrRef
        );
    }

    $_SESSION['flash_success'] = 'Registration confirmed! Your ticket reference is ' . $qrRef . '.';
    header('Location: my-tickets.php');
    exit;
} catch (Throwable $e) {
    $conn->rollback();
    $_SESSION['flash_error'] = $e->getMessage();
    header('Location: events.php');
    exit;
}