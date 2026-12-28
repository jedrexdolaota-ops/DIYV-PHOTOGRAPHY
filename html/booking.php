<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$user = current_user();
if ($user === null) {
    set_flash('error', 'Please sign in before booking a session.');
    redirect('login.php?next=booking.php');
}
$flash = null;
$services = api_request('GET', '/public/services')['services'];
$serviceKeys = array_column($services, 'service_key');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim(request_string($_POST, 'name'));
    $email = strtolower(trim(request_string($_POST, 'email')));
    $phone = trim(request_string($_POST, 'phone'));
    $service = request_string($_POST, 'service');
    $date = request_string($_POST, 'date');
    $location = trim(request_string($_POST, 'location'));
    $vision = trim(request_string($_POST, 'vision'));

    $dateValue = DateTime::createFromFormat('!Y-m-d', $date);
    if (!in_array($service, $serviceKeys, true)
        || !$dateValue || $dateValue->format('Y-m-d') !== $date
        || $date < date('Y-m-d') || $location === '' || strlen($location) > 255
        || strlen($phone) > 40 || strlen($vision) > 4000) {
        $flash = ['type' => 'error', 'message' => 'Complete all required fields with valid information.'];
    } else {
        try {
            api_request('POST', '/bookings', [
                'phone' => $phone !== '' ? $phone : null,
                'service' => $service,
                'session_date' => $date,
                'location' => $location,
                'vision' => $vision !== '' ? $vision : null,
            ]);
            set_flash('success', 'Your booking request was saved. We will follow up soon.');
            redirect('my-bookings.php');
        } catch (RuntimeException $error) {
            $flash = ['type' => 'error', 'message' => $error->getMessage()];
        }
    }
}

$user = current_user();
if ($user) {
    $_POST['name'] = $user['name'];
    $_POST['email'] = $user['email'];
}
$flash = $flash ?: take_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Book a Session — Diyv photography</title>
  <link rel="stylesheet" href="../css/booking.css?v=<?= h((string) filemtime(__DIR__ . '/../css/booking.css')) ?>">
</head>
<body>
  <a class="skip-link" href="#mainContent">Skip to content</a>
  <nav class="nav" aria-label="Primary">
    <div class="container nav-inner">
      <a href="index.php" class="nav-logo" aria-label="Diyv Photography home"><img class="site-logo-image" src="<?= h(site_logo_path()) ?>" alt="Diyv Photography logo"></a>
      <div class="nav-links">
        <a href="index.php">Home</a>
        <a href="services.php">Services</a>
        <a href="booking.php" aria-current="page">Book a Session</a>
        <a href="contact.php">Contact</a>
      </div>
      <div class="nav-right" id="navRight">
        <a href="my-bookings.php">My Bookings</a>
      </div>
      <button class="hamburger" id="mobileMenuToggle" aria-expanded="false" aria-label="Menu">
        <span></span><span></span><span></span>
      </button>
    </div>
  </nav>
  <div class="mobile-menu" id="mobileMenu">
    <a href="index.php">Home</a>
    <a href="services.php">Services</a>
    <a href="booking.php" aria-current="page">Book a Session</a>
    <a href="contact.php">Contact</a>
    <a href="my-bookings.php">My Bookings</a>
  </div>

  <main id="mainContent">
    <header class="page-hero">
      <div class="container">
        <h1>Book a Session</h1>
        <p>Tell us about the moments you want to remember.</p>
      </div>
    </header>

    <section class="section">
      <div class="container booking-form-wrap">
        <div class="card card--padded">
          <?php if ($flash): ?>
            <p class="booking-availability<?= $flash['type'] === 'error' ? ' is-unavailable' : '' ?>" role="status"><?= h($flash['message']) ?></p>
          <?php endif; ?>
          <form class="booking-form" id="bookingForm" method="post">
            <?= csrf_field() ?>
            <div class="form-row">
              <div class="form-group">
                <label class="form-label" for="b_name">Your name</label>
                <input type="text" id="b_name" name="name" value="<?= h(request_string($_POST, 'name') ?: ($user['name'] ?? '')) ?>" autocomplete="name" maxlength="120" readonly required>
              </div>
              <div class="form-group">
                <label class="form-label" for="b_email">Email</label>
                <input type="email" id="b_email" name="email" value="<?= h(request_string($_POST, 'email') ?: ($user['email'] ?? '')) ?>" autocomplete="email" maxlength="254" readonly required>
              </div>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label class="form-label" for="b_phone">Phone</label>
                <input type="tel" id="b_phone" name="phone" value="<?= h(request_string($_POST, 'phone') ?: ($user['phone'] ?? '')) ?>" maxlength="40" autocomplete="tel">
              </div>
              <div class="form-group">
                <label class="form-label" for="b_service">Session type</label>
                <select id="b_service" name="service" required>
                  <option value="">Choose a session</option>
                  <?php foreach ($services as $serviceOption): ?>
                    <?php
                      $servicePrice = $serviceOption['price'] === null
                        ? 'Contact for pricing'
                        : '₱' . number_format((float) $serviceOption['price'], (float) $serviceOption['price'] == floor((float) $serviceOption['price']) ? 0 : 2);
                    ?>
                    <option value="<?= h($serviceOption['service_key']) ?>" data-price="<?= h($servicePrice) ?>" data-price-note="<?= h($serviceOption['price_note']) ?>"<?= (request_string($_POST, 'service') ?: request_string($_GET, 'service')) === $serviceOption['service_key'] ? ' selected' : '' ?>><?= h($serviceOption['name']) ?> — <?= h($servicePrice) ?></option>
                  <?php endforeach; ?>
                </select>
                <div class="booking-service-price" id="bookingServicePrice" aria-live="polite" hidden>
                  <span class="booking-service-price-label">Session price</span>
                  <strong id="bookingServicePriceValue"></strong>
                  <span id="bookingServicePriceNote"></span>
                </div>
              </div>
            </div>
            <div class="form-row">
              <div class="form-group">
                <span class="form-label" id="b_date_label">Preferred date</span>
                <input type="hidden" id="b_date" name="date" value="<?= h(request_string($_POST, 'date')) ?>">
                <div class="booking-date-control">
                  <button type="button" class="booking-date-picker-toggle" id="bookingDatePickerToggle" aria-haspopup="dialog" aria-expanded="false" aria-controls="bookingCalendar">
                    <span id="bookingDateDisplay">dd/mm/yyyy</span>
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>
                  </button>
                  <div class="booking-calendar" id="bookingCalendar" data-availability-endpoint="availability.php" aria-labelledby="b_date_label" role="dialog" hidden>
                    <div class="booking-calendar-header">
                      <button type="button" class="booking-calendar-nav" id="bookingCalendarPrevious" aria-label="Previous month">‹</button>
                      <h2 id="bookingCalendarMonth" aria-live="polite"></h2>
                      <button type="button" class="booking-calendar-nav" id="bookingCalendarNext" aria-label="Next month">›</button>
                    </div>
                    <div class="booking-calendar-legend" aria-label="Date availability legend">
                      <span><i class="is-available"></i>Available</span>
                      <span><i class="is-unavailable"></i>Not available</span>
                    </div>
                    <table class="booking-calendar-table" aria-label="Choose a booking date">
                      <thead><tr>
                        <th scope="col">Su</th><th scope="col">Mo</th><th scope="col">Tu</th>
                        <th scope="col">We</th><th scope="col">Th</th><th scope="col">Fr</th><th scope="col">Sa</th>
                      </tr></thead>
                      <tbody id="bookingCalendarDays">
                        <tr><td colspan="7">Loading availability…</td></tr>
                      </tbody>
                    </table>
                  </div>
                </div>
                <p id="bookingAvailabilityMessage" class="booking-availability" role="status" aria-live="polite">Choose an available date.</p>
              </div>
              <div class="form-group">
                <label class="form-label" for="b_location">Location</label>
                <input type="text" id="b_location" name="location" value="<?= h(request_string($_POST, 'location')) ?>" required>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label" for="b_vision">What do you have in mind?</label>
              <textarea id="b_vision" name="vision" rows="5" maxlength="4000" placeholder="Share any details that will help us plan your session."><?= h(request_string($_POST, 'vision')) ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-full">Send Booking Request</button>
          </form>
        </div>
      </div>
    </section>
  </main>

  <script>window.DIYV_AUTH = <?= json_encode(current_user(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
  <script src="../javascript/app.js?v=<?= h((string) filemtime(__DIR__ . '/../javascript/app.js')) ?>"></script>
</body>
</html>
