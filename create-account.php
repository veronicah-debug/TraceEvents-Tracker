<?php
// create-account.php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/ams.php';
require_once __DIR__ . '/includes/roles.php';

$errorMsg = '';
$successMsg = '';

if (!empty($_GET['error'])) {
    $errorMsg = match ((string)$_GET['error']) {
        'empty'        => 'Please enter your AMS ID / email, AMS password, and choose a Trace password.',
        'mismatch'     => 'Your Trace password and confirmation password do not match.',
        'short_pass'   => 'Trace password must be at least 8 characters long.',
        'ams_invalid'  => 'Invalid AMS ID/email or AMS password, or your AMS account is not active.',
        'exists'       => 'A Trace account for this AMS ID or email already exists. Please log in instead.',
        default        => 'Could not create your Trace account. Please check your details and try again.',
    };
}

require_once __DIR__ . '/includes/header.php';
?>
<main class="container" style="padding: 2rem 0; max-width: 560px;">
  <h1>Activate Trace Events Account</h1>
  <p>Verify your university identity first. New accounts start with the <strong>STUDENT</strong> role; System Admin grants extra roles.</p>

  <?php if ($errorMsg !== ''): ?>
    <div class="alert alert-error" style="padding: 0.75rem 1rem; margin-bottom: 1rem; border-left: 4px solid #b91c1c; background: #fef2f2;">
      <?= htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8') ?>
    </div>
  <?php endif; ?>

  <?php if ($successMsg !== ''): ?>
    <div class="alert alert-success" style="padding: 0.75rem 1rem; margin-bottom: 1rem; border-left: 4px solid #15803d; background: #f0fdf4;">
      <?= htmlspecialchars($successMsg, ENT_QUOTES, 'UTF-8') ?>
    </div>
  <?php endif; ?>

  <form method="POST" action="process-create-account.php" style="display: flex; flex-direction: column; gap: 1rem;">
    <div>
      <label for="ams_id">University Admission / Staff Number or Email</label><br>
      <input type="text" id="ams_id" name="ams_id" required placeholder="e.g. 100003 or faith.wambui@strathmore.edu" style="width: 100%; padding: 0.6rem;">
    </div>

    <div>
      <label for="ams_password">AMS Password (for identity verification)</label><br>
      <input type="password" id="ams_password" name="ams_password" required style="width: 100%; padding: 0.6rem;">
    </div>

    <div>
      <label for="trace_password">Create Trace Password (min. 8 characters)</label><br>
      <input type="password" id="trace_password" name="trace_password" minlength="8" required style="width: 100%; padding: 0.6rem;">
    </div>

    <div>
      <label for="confirm_password">Confirm Trace Password</label><br>
      <input type="password" id="confirm_password" name="confirm_password" minlength="8" required style="width: 100%; padding: 0.6rem;">
    </div>

    <button type="submit" style="padding: 0.7rem 1.2rem; cursor: pointer;">Verify &amp; Create Account</button>
  </form>

  <p style="margin-top: 1.25rem;">
    Already have a Trace account? <a href="index.php#login-box">Log in here</a>.
  </p>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>