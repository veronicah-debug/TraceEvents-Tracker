<?php
// index.php
declare(strict_types=1);
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/roles.php';

if (!empty($_SESSION['user_id']) && !empty($_SESSION['role'])) {
    header('Location: ' . role_home($_SESSION['role']));
    exit;
}

$errorMsg = '';
$openLoginModal = false;

if (isset($_GET['error'])) {
    $openLoginModal = true;
    $errorMsg = match ((string)$_GET['error']) {
        'access'  => 'Access denied. Please sign in with an authorized account.',
        'invalid' => 'Invalid email/ID or password. Please try again.',
        'empty'   => 'Please enter your university email/ID and password.',
        default   => 'Unable to sign in. Please check your credentials.',
    };
}

$stmt = $conn->prepare(
    "SELECT event_id, event_name, description, event_category, venue, image_path,
            event_date, start_time, ticket_price
     FROM event
     WHERE event_status IN ('APPROVED', 'PUBLISHED')
     ORDER BY event_date ASC
     LIMIT 12"
);
$stmt->execute();
$upcomingEvents = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$r = $conn->query("SELECT COUNT(*) FROM event");
$stats['total_events'] = (int)$r->fetch_row()[0];

$r = $conn->query("SELECT COUNT(*) FROM event WHERE event_date < CURDATE()");
$stats['past_events'] = (int)$r->fetch_row()[0];

$r = $conn->query("SELECT COUNT(*) FROM registration WHERE registration_status = 'CONFIRMED'");
$stats['registrations'] = (int)$r->fetch_row()[0];

$categories = array_values(array_unique(array_filter(array_map(
    static fn(array $row): string => strtoupper(trim((string)($row['event_category'] ?? ''))),
    $upcomingEvents
))));

$pageTitle = 'Home';
include 'includes/header.php';
?>

<section class="hero">
  <div class="container hero-grid">
    <div>
      <h1>Discover. Register.<br /><span>Track.</span></h1>
      <p>
        Browse upcoming Strathmore campus events, check event venue details,
        track your digital ticket status, and support structured event budget planning.
      </p>
      <div style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center;">
        <a href="#upcoming-events" class="btn btn-gold">Explore Events</a>
        <button type="button" id="heroLoginBtn" class="btn btn-purple" onclick="openLoginModal()">Log in</button>
        <a href="create-account.php" class="btn btn-outline" style="background: rgba(255,255,255,0.12); color: #fff; border-color: rgba(255,255,255,0.4);">
          Create Account
        </a>
      </div>
    </div>

    <div class="login-card" id="login-box">
      <h2>Quick Sign In</h2>
      <?php if ($errorMsg !== ''): ?>
        <div class="alert alert-error"><?= e($errorMsg) ?></div>
      <?php endif; ?>

      <form action="process-login.php" method="POST">
        <div class="form-group">
          <label for="login_id">Strathmore Email / Admission / ID</label>
          <input type="text" id="login_id" name="login_id" class="form-control"
                 placeholder="e.g. amina.kamau@strathmore.edu or SCT/212/0002" required />
        </div>

        <div class="form-group">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" class="form-control"
                 placeholder="Enter your password" required />
        </div>

        <button type="submit" class="btn btn-purple btn-block">Log in</button>
      </form>
      <p style="margin-top: 0.75rem; font-size: 0.9rem;">
        New to Trace? <a href="create-account.php">Activate your account</a>
      </p>
    </div>
  </div>
</section>

<section class="section-pad" style="padding-top: 2rem; padding-bottom: 1rem;">
  <div class="container">
    <div style="display: flex; gap: 1.5rem; flex-wrap: wrap; justify-content: center;">

      <div class="card-panel" style="flex: 1; min-width: 180px; text-align: center; padding: 1.5rem 2rem;">
        <div style="font-size: 2.5rem; font-weight: 700; color: #7c3aed;">
          <?= $stats['total_events'] ?>
        </div>
        <div style="font-size: 0.95rem; color: #555; margin-top: 0.25rem;">Total Events</div>
      </div>

      <div class="card-panel" style="flex: 1; min-width: 180px; text-align: center; padding: 1.5rem 2rem;">
        <div style="font-size: 2.5rem; font-weight: 700; color: #b45309;">
          <?= $stats['past_events'] ?>
        </div>
        <div style="font-size: 0.95rem; color: #555; margin-top: 0.25rem;">Past Events</div>
      </div>

      <div class="card-panel" style="flex: 1; min-width: 180px; text-align: center; padding: 1.5rem 2rem;">
        <div style="font-size: 2.5rem; font-weight: 700; color: #065f46;">
          <?= $stats['registrations'] ?>
        </div>
        <div style="font-size: 0.95rem; color: #555; margin-top: 0.25rem;">Registrations</div>
      </div>

    </div>
  </div>
</section>

<section class="section-pad" id="upcoming-events">
  <div class="container">
    <div class="section-header">
      <h2>Upcoming Events &amp; Venues</h2>
      <a href="events.php" class="btn btn-sm btn-purple">View All Events</a>
    </div>

    <?php if (empty($upcomingEvents)): ?>
      <div class="card-panel"><p>No approved events scheduled right now.</p></div>
    <?php else: ?>
      <div class="card-panel" style="margin-bottom: 1.5rem;">
        <div style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center;">
          <input type="search" id="homeEventSearch" class="form-control"
                 placeholder="Search by event name, venue, or keyword..."
                 style="flex: 2; min-width: 220px;" />

          <select id="homeCategoryFilter" class="form-control" style="flex: 1; min-width: 170px;">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
            <?php endforeach; ?>
          </select>

          <button type="button" id="homeResetFilters" class="btn btn-sm btn-outline">Reset</button>
        </div>
        <p id="homeFilterCount" style="margin-top: 0.6rem; margin-bottom: 0; font-size: 0.9rem; color: #555;">
          Showing <?= count($upcomingEvents) ?> of <?= count($upcomingEvents) ?> events
        </p>
      </div>

      <div id="homeFilterEmpty" class="card-panel" style="display: none;">
        <p>No events match your current search or category filter.</p>
      </div>

      <div class="events-grid" id="homeEventsGrid">
        <?php foreach ($upcomingEvents as $ev): ?>
          <?php
          $imgSrc   = resolve_event_image($ev['image_path'], $ev['venue'], $ev['event_category']);
          $priceVal = (float)$ev['ticket_price'];
          $catVal   = strtoupper(trim((string)($ev['event_category'] ?? '')));
          $searchBlob = strtolower(
              (string)$ev['event_name'] . ' ' .
              (string)$ev['venue'] . ' ' .
              (string)($ev['description'] ?? '') . ' ' .
              $catVal
          );
          ?>
          <article class="event-card"
                   data-category="<?= e($catVal) ?>"
                   data-search="<?= e($searchBlob) ?>">
            <div class="event-media">
              <img src="<?= e($imgSrc) ?>" alt="Venue: <?= e($ev['venue']) ?> - <?= e($ev['event_name']) ?>" />
              <span class="event-place-badge">📍 <?= e($ev['venue']) ?></span>
            </div>
            <div class="event-body">
              <div class="event-meta">
                <?= e($ev['event_date']) ?> &bull; <?= e(substr($ev['start_time'], 0, 5)) ?>
                <?php if ($catVal !== ''): ?> &bull; <?= e($catVal) ?><?php endif; ?>
              </div>
              <h3><?= e($ev['event_name']) ?></h3>
              <p><?= e($ev['description'] ?? 'Campus student event.') ?></p>
              <div class="event-price">
                <?= ($priceVal <= 0) ? 'Free Entry' : 'KES ' . number_format($priceVal, 2) ?>
              </div>
              <a href="events.php#event-<?= (int)$ev['event_id'] ?>" class="btn btn-gold btn-sm">
                View &amp; Register
              </a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<div id="traceLoginModal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="traceLoginModalTitle"
     style="display: <?= $openLoginModal ? 'flex' : 'none' ?>; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.65); z-index: 2000; align-items: center; justify-content: center; padding: 1rem;">
  <div class="login-card" style="position: relative; width: 100%; max-width: 440px; margin: 0;">
    <button type="button"
            aria-label="Close login window"
            onclick="closeLoginModal()"
            style="position: absolute; top: 0.75rem; right: 0.9rem; background: none; border: none; font-size: 1.5rem; line-height: 1; cursor: pointer;">
      &times;
    </button>
    <h2 id="traceLoginModalTitle">Log in</h2>

    <?php if ($errorMsg !== ''): ?>
      <div class="alert alert-error"><?= e($errorMsg) ?></div>
    <?php endif; ?>

    <form action="process-login.php" method="POST">
      <div class="form-group">
        <label for="modal_login_id">Strathmore Email / Admission / ID</label>
        <input type="text" id="modal_login_id" name="login_id" class="form-control"
               placeholder="e.g. amina.kamau@strathmore.edu or SCT/212/0002" required />
      </div>

      <div class="form-group">
        <label for="modal_password">Password</label>
        <input type="password" id="modal_password" name="password" class="form-control"
               placeholder="Enter your password" required />
      </div>

      <button type="submit" class="btn btn-purple btn-block">Log in</button>
    </form>

    <p style="margin-top: 0.85rem; margin-bottom: 0; font-size: 0.9rem;">
      Don't have a Trace profile yet? <a href="create-account.php">Create Account</a>
    </p>
  </div>
</div>

<script>
function openLoginModal() {
  const modal = document.getElementById('traceLoginModal');
  if (!modal) return;
  modal.style.display = 'flex';
  const input = document.getElementById('modal_login_id');
  if (input) input.focus();
}

function closeLoginModal() {
  const modal = document.getElementById('traceLoginModal');
  if (modal) modal.style.display = 'none';
}

document.addEventListener('DOMContentLoaded', () => {
  const modal = document.getElementById('traceLoginModal');
  if (modal) {
    modal.addEventListener('click', (e) => {
      if (e.target === modal) closeLoginModal();
    });
  }

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeLoginModal();
  });

  document.querySelectorAll('header a[href*="login"], header button[data-open-login]').forEach((el) => {
    el.addEventListener('click', (e) => {
      if (window.innerWidth >= 768) {
        e.preventDefault();
        openLoginModal();
      }
    });
  });

  const searchEl = document.getElementById('homeEventSearch');
  const catEl    = document.getElementById('homeCategoryFilter');
  const resetEl  = document.getElementById('homeResetFilters');
  const cards    = Array.from(document.querySelectorAll('#homeEventsGrid .event-card'));
  const countEl  = document.getElementById('homeFilterCount');
  const emptyEl  = document.getElementById('homeFilterEmpty');

  function applyHomeFilters() {
    if (!cards.length) return;
    const q = (searchEl ? searchEl.value : '').trim().toLowerCase();
    const cat = (catEl ? catEl.value : '').trim().toUpperCase();
    let visible = 0;

    cards.forEach((card) => {
      const hay = (card.getAttribute('data-search') || '').toLowerCase();
      const cardCat = (card.getAttribute('data-category') || '').toUpperCase();
      const matchText = q === '' || hay.includes(q);
      const matchCat  = cat === '' || cardCat === cat;
      const show = matchText && matchCat;
      card.style.display = show ? '' : 'none';
      if (show) visible++;
    });

    if (countEl) {
      countEl.textContent = `Showing ${visible} of ${cards.length} events`;
    }
    if (emptyEl) {
      emptyEl.style.display = visible === 0 ? '' : 'none';
    }
  }

  if (searchEl) searchEl.addEventListener('input', applyHomeFilters);
  if (catEl) catEl.addEventListener('change', applyHomeFilters);
  if (resetEl) {
    resetEl.addEventListener('click', () => {
      if (searchEl) searchEl.value = '';
      if (catEl) catEl.value = '';
      applyHomeFilters();
    });
  }
});
</script>

<?php include 'includes/footer.php'; ?>