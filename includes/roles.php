<?php
// includes/roles.php
declare(strict_types=1);

function role_home(string $role): string
{
    return match (strtoupper(trim($role))) {
        'STUDENT'    => 'my-tickets.php',
        'ORGANIZER'  => 'organizer.php',
        'MANAGEMENT' => 'management.php',
        'ADMIN'      => 'admin.php',
        default      => 'index.php',
    };
}

function role_priority(string $role): int
{
    return match (strtoupper(trim($role))) {
        'ADMIN'      => 4,
        'MANAGEMENT' => 3,
        'ORGANIZER'  => 2,
        'STUDENT'    => 1,
        default      => 0,
    };
}
function get_user_roles(mysqli $conn, int $userId): array
{
    $roles = [];

    $stmt = $conn->prepare("SELECT role FROM user_role WHERE user_id = ?");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $r = strtoupper(trim((string)($row['role'] ?? '')));
        if ($r !== '') {
            $roles[] = $r;
        }
    }
    $stmt->close();

    if (empty($roles)) {
        $uStmt = $conn->prepare("SELECT role FROM user_account WHERE user_id = ? LIMIT 1");
        $uStmt->bind_param('i', $userId);
        $uStmt->execute();
        $uRow = $uStmt->get_result()->fetch_assoc();
        $uStmt->close();

        if ($uRow && !empty($uRow['role'])) {
            $roles[] = strtoupper(trim((string)$uRow['role']));
        }
    }

    if (empty($roles)) {
        return [];
    }

    $roles = array_values(array_unique($roles));
    usort($roles, static fn(string $a, string $b): int => role_priority($b) <=> role_priority($a));

    return $roles;
}