<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login();
if ($user['role'] === 'admin') {
    redirect('admin-bookings.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array(($_POST['action'] ?? ''), ['update_profile', 'cancel_booking'], true)) {
    verify_csrf();
    if (($_POST['action'] ?? '') === 'cancel_booking') {
        $bookingId = filter_var($_POST['booking_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$bookingId) {
            set_flash('error', 'Choose a valid booking to cancel.');
        } else {
            try {
                api_request('DELETE', '/bookings/' . rawurlencode((string) $bookingId));
                set_flash('success', 'Your booking has been cancelled.');
            } catch (RuntimeException $error) {
                set_flash('error', $error->getMessage());
            }
        }
        redirect('my-bookings.php');
    }

    $name = trim(request_string($_POST, 'name'));
    $phone = trim(request_string($_POST, 'phone'));
    $bio = trim(request_string($_POST, 'bio'));
    $newPassword = request_string($_POST, 'password');

    if ($name === '' || strlen($name) > 120 || strlen($phone) > 40 || strlen($bio) > 2000
        || ($newPassword !== '' && strlen($newPassword) < 8)) {
        set_flash('error', 'Check your profile details. Passwords must contain at least 8 characters.');
        redirect('my-bookings.php#clientProfileTab');
    }

    try {
        api_request('PUT', '/users/me/profile', [
            'name' => $name,
            'phone' => $phone !== '' ? $phone : null,
            'bio' => $bio !== '' ? $bio : null,
            'password' => $newPassword !== '' ? $newPassword : null,
        ]);
    } catch (RuntimeException $error) {
        set_flash('error', $error->getMessage());
        redirect('my-bookings.php#clientProfileTab');
    }

    $_SESSION['user']['name'] = $name;
    $_SESSION['user']['phone'] = $phone;
    $_SESSION['user']['bio'] = $bio;
    set_flash('success', 'Your profile has been updated.');
    redirect('my-bookings.php#clientProfileTab');
}

$bookings = api_request('GET', '/users/me/bookings')['bookings'];
$serviceRows = api_request('GET', '/services/names')['services'];
$serviceNames = [];
foreach ($serviceRows as $serviceRow) {
    $serviceNames[$serviceRow['service_key']] = $serviceRow['name'];
}
$flash = take_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Bookings — diyv photography</title>
  <link rel="stylesheet" href="../css/my-bookings.css?v=<?= h((string) filemtime(__DIR__ . '/../css/my-bookings.css')) ?>">
</head>
<body>
  <a class="skip-link" href="#mainContent">Skip to content</a>

<!-- NAV -->
<nav class="nav">
  <div class="container nav-inner" role="navigation" aria-label="Primary">
    <div class="nav-left">
      <a href="index.php" class="nav-logo" aria-label="Diyv Photography home"><img class="site-logo-image" src="<?= h(site_logo_path()) ?>" alt="Diyv Photography logo"></a>
    </div>

    <div class="nav-center">
      <div class="nav-links" role="menubar" aria-label="Primary links">
        <a role="menuitem" href="index.php">Home</a>
        <a role="menuitem" href="services.php">Services</a>
        <a role="menuitem" href="booking.php">Book a Session</a>
        <a role="menuitem" href="contact.php">Contact</a>
      </div>
    </div>

    <div class="nav-right" id="navRight">
      <div class="avatar-wrap">
        <button id="userAvatarButton" class="user-avatar" aria-haspopup="true" aria-expanded="false" aria-controls="avatarDropdown" title="Account menu"><?= h(substr($user['name'], 0, 1)) ?></button>
        <ul id="avatarDropdown" class="avatar-dropdown-menu" role="menu" aria-labelledby="userAvatarButton" aria-hidden="true">
          <li role="none"><a role="menuitem" href="my-bookings.php#clientProfileTab">Profile</a></li>
          <li role="none"><a role="menuitem" id="signOutBtn" href="logout.php">Sign Out</a></li>
        </ul>
      </div>
    </div>

    <button class="hamburger" id="mobileMenuToggle" aria-expanded="false" aria-label="Menu">
      <span></span><span></span><span></span>
    </button>
  </div>
</nav>
<div class="mobile-menu" id="mobileMenu">
  <a href="index.php">Home</a>
  <a href="services.php">Services</a>
  <a href="booking.php">Book a Session</a>
  <a href="contact.php">Contact</a>
  <a href="#" id="signOutBtnMobile">Sign out</a>
</div>

<!-- PAGE HERO -->
<div class="page-hero" id="mainContent">
  <div class="container">
    <h1 class="section-title">My Bookings</h1>
    <div class="flex flex-center gap-2 flex-wrap">
      <span id="clientAvatar" class="avatar avatar-large" aria-hidden="true"><?= h(substr($user['name'], 0, 1)) ?></span>
        <p>Welcome back, <span id="welcomeName" class="text-primary"><?= h($user['name']) ?></span></p>
    </div>
  </div>
</div>

<!-- BOOKINGS -->
<section class="section-sm">
  <div class="container">
    <div class="dashboard-shell reveal">
      <div class="dashboard-header">
        <div>
          <p class="section-tag">Client Hub</p>
          <h2 class="section-title">Manage bookings & preferences</h2>
        </div>
        <a href="booking.php" class="btn btn-primary btn-sm" id="newBookingButton">+ New Booking</a>
      </div>

      <div class="dashboard-tabs" role="tablist" aria-label="Client dashboard tabs">
        <button class="tab-btn active" data-tab="clientBookingsTab" role="tab" aria-selected="true">Bookings</button>
        <button class="tab-btn" data-tab="clientProfileTab" role="tab" aria-selected="false">Profile & Settings</button>
      </div>

      <?php if ($flash): ?>
        <p class="alert alert-<?= h($flash['type']) ?>" role="status"><?= h($flash['message']) ?></p>
      <?php endif; ?>
      <div class="tab-panel active" id="clientBookingsTab" role="tabpanel" tabindex="0">
        <div id="myBookings">
          <?php if (!$bookings): ?>
            <p>You do not have any bookings yet. Use “New Booking” to request a session.</p>
          <?php else: ?>
            <?php foreach ($bookings as $booking): ?>
              <article class="card booking-card">
                <h3><?= h($serviceNames[$booking['service']] ?? ucfirst($booking['service'])) ?> session</h3>
                <p><strong>Date:</strong> <?= h($booking['session_date']) ?> · <strong>Status:</strong> <?= h(ucfirst($booking['status'])) ?></p>
                <p><strong>Location:</strong> <?= h($booking['location']) ?></p>
                <?php if ($booking['vision']): ?><p><?= nl2br(h($booking['vision'])) ?></p><?php endif; ?>
                <?php if (in_array($booking['status'], ['pending', 'confirmed'], true)): ?>
                  <form method="post" onsubmit="return confirm('Cancel this booking request?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="cancel_booking">
                    <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
                    <button class="btn btn-outline btn-sm" type="submit">Cancel booking</button>
                  </form>
                <?php endif; ?>
              </article>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
      <div class="tab-panel" id="clientProfileTab" role="tabpanel" tabindex="0">
        <form method="post" class="form-layout">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update_profile">
          <div class="form-group"><label class="form-label" for="profileName">Full name</label><input id="profileName" name="name" value="<?= h($user['name']) ?>" maxlength="120" required></div>
          <div class="form-group"><label class="form-label" for="profileEmail">Email</label><input id="profileEmail" type="email" value="<?= h($user['email']) ?>" disabled></div>
          <div class="form-group"><label class="form-label" for="profilePhone">Phone</label><input id="profilePhone" name="phone" value="<?= h($user['phone'] ?? '') ?>" maxlength="40"></div>
          <div class="form-group"><label class="form-label" for="profileBio">Photography notes</label><textarea id="profileBio" name="bio" maxlength="2000"><?= h($user['bio'] ?? '') ?></textarea></div>
          <div class="form-group"><label class="form-label" for="profilePassword">New password</label><input id="profilePassword" type="password" name="password" minlength="8" autocomplete="new-password" placeholder="Leave blank to keep current password"></div>
          <button type="submit" class="btn btn-primary">Save profile</button>
        </form>
      </div>
    </div>
  </div>
</section>

<!-- FOOTER -->
<footer class="footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-brand">
        <img class="footer-logo-image" src="<?= h(site_logo_path()) ?>" alt="Diyv Photography logo">
        <p>A cinematic approach to capturing life's most intimate moments. Based in Portland, OR — shooting worldwide.</p>
      </div>
      <div class="footer-col">
        <h4>Navigate</h4>
        <ul>
          <li><a href="index.php">Home</a></li>
          <li><a href="services.php">Services</a></li>
          <li><a href="booking.php">Book a Session</a></li>
          <li><a href="contact.php">Contact</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h4>Account</h4>
        <ul id="footerAccountLinks">
          <li><a href="my-bookings.php">My Bookings</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <p>© 2026 diyv photography. All rights reserved.</p>
      <p>hello@diyvphotography.com</p>
    </div>
  </div>
</footer>

<script>window.DIYV_AUTH = <?= json_encode($user, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<script src="../javascript/app.js"></script>
</body>
</html>
