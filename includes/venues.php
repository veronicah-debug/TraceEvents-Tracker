<?php
// includes/venues.php
declare(strict_types=1);

/**
 * Validate venue availability, capacity, and non-overlapping time window inside an active transaction.
 * Callers should wrap this inside $conn->begin_transaction() / $conn->commit() / $conn->rollback().
 *
 * @return array{ok: bool, message: string, venue: ?array}
 */
function check_venue_availability(
    mysqli $conn,
    int $venueId,
    int $requiredCapacity,
    string $startDatetime,
    string $endDatetime,
    ?int $ignoreEventId = null
): array {
    if ($venueId <= 0 || $requiredCapacity <= 0) {
        return ['ok' => false, 'message' => 'Select a valid venue and positive capacity.', 'venue' => null];
    }

    $startTs = strtotime($startDatetime);
    $endTs   = strtotime($endDatetime);
    if ($startTs === false || $endTs === false || $endTs <= $startTs) {
        return ['ok' => false, 'message' => 'Event end time must be after the start time.', 'venue' => null];
    }

    $normStart = date('Y-m-d H:i:s', $startTs);
    $normEnd   = date('Y-m-d H:i:s', $endTs);

    // Lock the venue row to prevent race-condition double bookings
    $vStmt = $conn->prepare("SELECT venue_id, venue_name, capacity, features, is_blocked FROM venue WHERE venue_id = ? FOR UPDATE");
    $vStmt->bind_param('i', $venueId);
    $vStmt->execute();
    $venue = $vStmt->get_result()->fetch_assoc();
    $vStmt->close();

    if (!$venue) {
        return ['ok' => false, 'message' => 'Selected venue does not exist.', 'venue' => null];
    }

    if ((int)$venue['is_blocked'] === 1) {
        return ['ok' => false, 'message' => 'This venue is currently blocked and unavailable for booking.', 'venue' => $venue];
    }

    if ((int)$venue['capacity'] < $requiredCapacity) {
        return [
            'ok' => false,
            'message' => 'Requested capacity (' . $requiredCapacity . ') exceeds ' . $venue['venue_name'] . ' capacity (' . (int)$venue['capacity'] . ').',
            'venue' => $venue,
        ];
    }

    // Overlap condition: existing_start < new_end AND existing_end > new_start
    if ($ignoreEventId !== null && $ignoreEventId > 0) {
        $sql = "SELECT booking_id
                FROM venue_booking
                WHERE venue_id = ?
                  AND event_id <> ?
                  AND booking_status IN ('PENDING', 'CONFIRMED')
                  AND start_datetime < ?
                  AND end_datetime > ?
                LIMIT 1 FOR UPDATE";
        $cStmt = $conn->prepare($sql);
        $cStmt->bind_param('iiss', $venueId, $ignoreEventId, $normEnd, $normStart);
    } else {
        $sql = "SELECT booking_id
                FROM venue_booking
                WHERE venue_id = ?
                  AND booking_status IN ('PENDING', 'CONFIRMED')
                  AND start_datetime < ?
                  AND end_datetime > ?
                LIMIT 1 FOR UPDATE";
        $cStmt = $conn->prepare($sql);
        $cStmt->bind_param('iss', $venueId, $normEnd, $normStart);
    }

    $cStmt->execute();
    $conflict = $cStmt->get_result()->fetch_assoc();
    $cStmt->close();

    if ($conflict) {
        return [
            'ok' => false,
            'message' => 'Double-booking refused: ' . $venue['venue_name'] . ' already has a booking overlapping that time slot.',
            'venue' => $venue,
        ];
    }

    return ['ok' => true, 'message' => 'Venue available.', 'venue' => $venue];
}