<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = current_user();
$flash = null;
$subjects = ['Session question', 'Pricing and packages', 'Custom request', 'Other inquiry'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim(request_string($_POST, 'name'));
    $email = strtolower(trim(request_string($_POST, 'email')));
    $subject = request_string($_POST, 'subject');
    $message = trim(request_string($_POST, 'message'));
    if ($name === '' || strlen($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || strlen($email) > 254 || !in_array($subject, $subjects, true)
        || $message === '' || strlen($message) > 2000) {
        $flash = ['type' => 'error', 'message' => 'Please complete each field with valid information.'];
    } else {
        try {
            api_request('POST', '/contact', [
                'name' => $name,
                'email' => $email,
                'subject' => $subject,
                'message' => $message,
            ]);
            set_flash('success', 'Your message has been received. We will get back to you soon.');
            redirect('contact.php');
        } catch (RuntimeException $error) {
            $flash = ['type' => 'error', 'message' => $error->getMessage()];
        }
    }
}
$flash = $flash ?: take_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Contact Diyv Photography with questions about portrait sessions, events, and custom photography.">
  <title>Contact — Diyv Photography</title>
  <link rel="stylesheet" href="../css/contact.css?v=<?= h((string) filemtime(__DIR__ . '/../css/contact.css')) ?>">
</head>
<body>
  <a class="skip-link" href="#mainContent">Skip to content</a>

  <nav class="nav">
    <div class="container nav-inner" role="navigation" aria-label="Primary">
      <a href="index.php" class="nav-logo" aria-label="Diyv Photography home"><img class="site-logo-image" src="<?= h(site_logo_path()) ?>" alt="Diyv Photography logo"></a>
      <div class="nav-links" role="menubar" aria-label="Primary links">
        <a role="menuitem" href="index.php">Home</a>
        <a role="menuitem" href="services.php">Services</a>
        <a role="menuitem" href="booking.php">Book a Session</a>
        <a role="menuitem" href="contact.php" aria-current="page">Contact</a>
      </div>
      <div class="nav-right" id="navRight">
        <a href="login.php">Sign in</a>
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
    <a href="contact.php" aria-current="page">Contact</a>
    <a href="login.php">Sign in</a>
  </div>

  <main id="mainContent">
    <header class="page-hero contact-hero">
      <div class="container">
        <p class="contact-eyebrow">Let's talk</p>
        <h1>Get in touch</h1>
        <p>Have a question or a photography idea? Send a note and we’ll get back to you.</p>
      </div>
    </header>

    <section class="section contact-section">
      <div class="container contact-grid">
        <aside class="contact-details">
          <p class="section-tag">Contact</p>
          <h2>We’d love to hear from you.</h2>
          <p class="contact-intro">For a specific session date, use the booking form. For everything else, send us a message or email directly.</p>

          <div class="contact-info-list">
            <div class="contact-info-item">
              <span class="contact-info-icon" aria-hidden="true">@</span>
              <div>
                <h3>Email</h3>
                <a href="mailto:Diyv Photography@gmail.com">Diyv Photography@gmail.com</a>
              </div>
            </div>
            <div class="contact-info-item">
              <span class="contact-info-icon" aria-hidden="true">⌖</span>
              <div>
                <h3>Location</h3>
                <p>Brgy. Roxas, San Isidro, <br>Siargao, Island</p>
              </div>
            </div>
          </div>

          <a href="booking.php" class="contact-booking-link">
            <span>Ready to plan a session?</span>
            <strong>Go to the booking form <span aria-hidden="true">→</span></strong>
          </a>
        </aside>

        <section class="card contact-form-card" aria-labelledby="contactFormTitle">
          <p class="section-tag">Send a message</p>
          <h2 id="contactFormTitle">How can we help?</h2>
          <p class="contact-form-intro">Complete the form and your message will be saved for our team.</p>

          <?php if ($flash): ?><p class="contact-form-status" role="status"><?= h($flash['message']) ?></p><?php endif; ?>
          <form class="contact-form" id="contactForm" method="post">
            <?= csrf_field() ?>
            <div class="form-group">
              <label class="form-label" for="c_name">Your name</label>
              <input type="text" id="c_name" name="name" value="<?= h(request_string($_POST, 'name') ?: ($user['name'] ?? '')) ?>" placeholder="Your name" maxlength="120" autocomplete="name" required aria-describedby="c_name_error">
              <span class="form-error" id="c_name_error" aria-live="polite"></span>
            </div>
            <div class="form-group">
              <label class="form-label" for="c_email">Email address</label>
              <input type="email" id="c_email" name="email" value="<?= h(request_string($_POST, 'email') ?: ($user['email'] ?? '')) ?>" placeholder="you@example.com" maxlength="254" autocomplete="email" required aria-describedby="c_email_error">
              <span class="form-error" id="c_email_error" aria-live="polite"></span>
            </div>
            <div class="form-group">
              <label class="form-label" for="c_subject">What’s this about?</label>
              <select id="c_subject" name="subject" required aria-describedby="c_subject_error">
                <option value="">Choose a topic</option>
                <?php foreach ($subjects as $subject): ?>
                  <option value="<?= h($subject) ?>"<?= request_string($_POST, 'subject') === $subject ? ' selected' : '' ?>><?= h($subject) ?></option>
                <?php endforeach; ?>
              </select>
              <span class="form-error" id="c_subject_error" aria-live="polite"></span>
            </div>
            <div class="form-group">
              <label class="form-label" for="c_message">Your message</label>
              <textarea id="c_message" name="message" rows="6" maxlength="2000" placeholder="Tell us a little about what you have in mind…" required aria-describedby="c_message_error c_message_count"><?= h(request_string($_POST, 'message')) ?></textarea>
              <div class="contact-message-meta">
                <span class="form-error" id="c_message_error" aria-live="polite"></span>
                <span id="c_message_count" class="contact-character-count">0 / 2000</span>
              </div>
            </div>
            <p id="contactFormStatus" class="contact-form-status" role="status" aria-live="polite"></p>
            <button type="submit" class="btn btn-primary btn-full">Send Message</button>
            <p class="contact-privacy-note">Your message is stored securely in the website database for our team to review.</p>
          </form>
        </section>
      </div>
    </section>
  </main>

  <footer class="footer">
    <div class="container">
      <div class="footer-grid">
        <div class="footer-brand">
          <img class="footer-logo-image" src="<?= h(site_logo_path()) ?>" alt="Diyv Photography logo">
          <p>Photography for life’s meaningful moments.</p>
        </div>
        <div class="footer-col">
          <h2>Navigate</h2>
          <ul>
            <li><a href="index.php">Home</a></li>
            <li><a href="services.php">Services</a></li>
            <li><a href="booking.php">Book a Session</a></li>
            <li><a href="contact.php">Contact</a></li>
          </ul>
        </div>
        <div class="footer-col">
          <h2>Contact</h2>
          <ul>
            <li><a href="mailto:@Diyv Photography.com">@Diyv Photography.com</a></li>
            <li><a href="booking.php">Book a session</a></li>
          </ul>
        </div>
      </div>
      <div class="footer-bottom">
        <p>© 2026 Diyv Photography. All rights reserved.</p>
      </div>
    </div>
  </footer>

  <script>window.DIYV_AUTH = <?= json_encode($user, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
  <script src="../javascript/app.js"></script>
  <script src="../javascript/contact.js"></script>
</body>
</html>
