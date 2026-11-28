<?php
// admin.php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/roles.php';
require_once __DIR__ . '/includes/auth.php';

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'ADMIN') {
    header('Location: index.php?error=access');
    exit;
}

$usersRes = $conn->query(
    "SELECT u.user_id, u.admission_no, u.identity_ref, u.first_name, u.last_name, u.email, u.role, u.account_status,
            GROUP_CONCAT(ur.role ORDER BY ur.role SEPARATOR ', ') AS assigned_roles
     FROM user_account u
     LEFT JOIN user_role ur ON ur.user_id = u.user_id
     GROUP BY u.user_id
     ORDER BY u.user_id ASC"
);
$users = $usersRes->fetch_all(MYSQLI_ASSOC);

$venuesRes = $conn->query("SELECT * FROM venue ORDER BY venue_name ASC");
$venues    = $venuesRes->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/includes/header.php';
?>
<main class="container" style="padding: 2rem 0;">
  <h1>System Administration</h1>
  <p>Manage user roles, account access status, and campus venues.</p>

  <?php if (!empty($_GET['msg'])): ?>
    <div class="alert alert-success">Action completed: <?= htmlspecialchars((string)$_GET['msg'], ENT_QUOTES, 'UTF-8') ?></div>
  <?php endif; ?>
  <?php if (!empty($_GET['error'])): ?>
    <div class="alert alert-error"><?= htmlspecialchars((string)$_GET['error'], ENT_QUOTES, 'UTF-8') ?></div>
  <?php endif; ?>

  <section style="margin-top: 2rem;">
    <h2>Users &amp; Role Assignments</h2>
    <table class="table" style="width:100%; border-collapse: collapse;">
      <thead>
        <tr>
          <th>AMS / ID</th>
          <th>Name</th>
          <th>Email</th>
          <th>Assigned Roles</th>
          <th>Status</th>
          <th>Grant / Revoke Role</th>
          <th>Account Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td><?= htmlspecialchars((string)($u['admission_no'] ?: $u['identity_ref']), ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars(trim($u['first_name'] . ' ' . $u['last_name']), ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string)$u['email'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string)($u['assigned_roles'] ?: $u['role']), ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string)$u['account_status'], ENT_QUOTES, 'UTF-8') ?></td>
            <td>
              <form method="POST" action="process-admin.php" style="display:inline-flex; gap:0.25rem;">
                <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                <select name="role">
                  <option value="STUDENT">STUDENT</option>
                  <option value="ORGANIZER">ORGANIZER</option>
                  <option value="MANAGEMENT">MANAGEMENT</option>
                  <option value="ADMIN">ADMIN</option>
                </select>
                <button type="submit" name="action" value="grant_role">Grant</button>
                <button type="submit" name="action" value="revoke_role">Revoke</button>
              </form>
            </td>
            <td>
              <form method="POST" action="process-admin.php" style="display:inline-flex; gap:0.25rem;">
                <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                <select name="account_status">
                  <option value="ACTIVE" <?= $u['account_status'] === 'ACTIVE' ? 'selected' : '' ?>>ACTIVE</option>
                  <option value="INACTIVE" <?= $u['account_status'] === 'INACTIVE' ? 'selected' : '' ?>>INACTIVE</option>
                  <option value="SUSPENDED" <?= $u['account_status'] === 'SUSPENDED' ? 'selected' : '' ?>>SUSPENDED</option>
                </select>
                <button type="submit" name="action" value="toggle_status">Save</button>
                <button type="submit" name="action" value="delete_user" onclick="return confirm('Delete this user profile?');">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>

  <section style="margin-top: 2.5rem;">
    <h2>Venues &amp; Capacity</h2>
    <form method="POST" action="process-admin.php" style="display:flex; gap:0.5rem; flex-wrap:wrap; margin-bottom:1rem;">
      <input type="hidden" name="action" value="add_venue">
      <input type="text" name="venue_name" placeholder="Venue name" required>
      <input type="number" name="capacity" min="1" placeholder="Capacity" required>
      <input type="text" name="features" placeholder="Features (e.g. Projector, PA)">
      <button type="submit">Add Venue</button>
    </form>

    <table class="table" style="width:100%; border-collapse: collapse;">
      <thead>
        <tr>
          <th>Venue</th>
          <th>Capacity</th>
          <th>Features</th>
          <th>State</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($venues as $v): ?>
          <tr>
            <td><?= htmlspecialchars((string)$v['venue_name'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= (int)$v['capacity'] ?></td>
            <td><?= htmlspecialchars((string)$v['features'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= ((int)$v['is_blocked'] === 1) ? 'BLOCKED' : 'AVAILABLE' ?></td>
            <td>
              <form method="POST" action="process-admin.php" style="display:inline;">
                <input type="hidden" name="action" value="toggle_venue_block">
                <input type="hidden" name="venue_id" value="<?= (int)$v['venue_id'] ?>">
                <input type="hidden" name="is_blocked" value="<?= ((int)$v['is_blocked'] === 1) ? 0 : 1 ?>">
                <button type="submit"><?= ((int)$v['is_blocked'] === 1) ? 'Unblock' : 'Block' ?></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>