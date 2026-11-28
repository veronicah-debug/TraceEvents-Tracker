<?php
// includes/ams.php
declare(strict_types=1);

$amsHost    = '127.0.0.1';
$amsDb      = 'ams_mock';
$amsUser    = 'root';
$amsPass    = '';
$amsCharset = 'utf8mb4';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $ams = new mysqli($amsHost, $amsUser, $amsPass, $amsDb);
    $ams->set_charset($amsCharset);
} catch (mysqli_sql_exception $e) {
    error_log('AMS connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Identity service temporarily unavailable. Please try again later.');
}

/**
 * Verify AMS credentials against ams_mock.member by ams_id or email.
 * Returns the member row on valid credentials + ACTIVE status, or null otherwise.
 */
function verify_ams_credentials(mysqli $ams, string $identifier, string $password): ?array
{
    $stmt = $ams->prepare(
        "SELECT ams_id, member_type, first_name, last_name, email, password_hash, programme_or_dept, campus, status
         FROM member
         WHERE (ams_id = ? OR email = ?) AND status = 'ACTIVE'
         LIMIT 1"
    );
    $stmt->bind_param('ss', $identifier, $identifier);
    $stmt->execute();
    $member = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$member || empty($member['password_hash'])) {
        return null;
    }

    if (!password_verify($password, $member['password_hash'])) {
        return null;
    }

    return $member;
}

/**
 * Confirm whether an AMS ID still exists and is ACTIVE in ams_mock.
 * Used so deleting/deactivating a user in ams_mock immediately blocks Trace access.
 */
function is_ams_member_active(mysqli $ams, string $amsId): bool
{
    $stmt = $ams->prepare(
        "SELECT status FROM member WHERE ams_id = ? LIMIT 1"
    );
    $stmt->bind_param('s', $amsId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row !== null && $row['status'] === 'ACTIVE';
}