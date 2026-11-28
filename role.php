<?php
// includes/roles.php
declare(strict_types=1);

/**
 * Landing page per role (single source of truth).
 */
function role_home(string $role): string
{
    return match (strtoupper($role)) {
        'ADMIN'      => 'admin.php',
        'MANAGEMENT' => 'management.php',
        'ORGANIZER'  => 'organizer.php',
        default      => 'my-tickets.php',
    };
}

/**
 * Fetch all roles assigned to a user from user_role (falling back to user_account.role).
 * @return string[]
 */
function get_user_roles(mysqli $conn, int $userId): array
{
    $roles = [];
    $stmt = $conn->prepare("SELECT role FROM user_role WHERE user_id = ? ORDER BY FIELD(role, 'ADMIN', 'MANAGEMENT', 'ORGANIZER', 'STUDENT')");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $roles[] = $row['role'];
    }
    $stmt->close();

    if (empty($roles)) {
        $stmt2 = $conn->prepare("SELECT role FROM user_account WHERE user_id = ? LIMIT 1");
        $stmt2->bind_param('i', $userId);
        $stmt2->execute();
        $row2 = $stmt2->get_result()->fetch_assoc();
        $stmt2->close();
        if ($row2 && !empty($row2['role'])) {
            $roles[] = $row2['role'];
        }
    }

    return $roles;
}

/**
 * Check if a user holds a specific role in the database.
 */
function user_has_role(mysqli $conn, int $userId, string $role): bool
{
    $role = strtoupper($role);
    $stmt = $conn->prepare("SELECT 1 FROM user_role WHERE user_id = ? AND role = ? LIMIT 1");
    $stmt->bind_param('is', $userId, $role);
    $stmt->execute();
    $exists = (bool)$stmt->get_result()->fetch_row();
    $stmt->close();
    return $exists;
}