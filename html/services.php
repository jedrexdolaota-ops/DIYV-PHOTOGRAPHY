<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = current_user();
$services = api_request('GET', '/public/services')['services'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Services &amp; Pricing — diyv photography</title>
  <link rel="stylesheet" href="../css/services.css?v=<?= h((string) filemtime(__DIR__ . '/../css/services.css')) ?>">
</head>
<body>
  <a class="skip-link" href="#mainContent">Skip to content</a>

  <nav class="nav">
    <div class="container nav-inner" role="navigation" aria-label="Primary">
      <a href="index.php" class="nav-logo" aria-label="Diyv Photography home"><img class="site-logo-image" src="<?= h(site_logo_path()) ?>" alt="Diyv Photography logo"></a>
      <div class="nav-links" role="menubar" aria-label="Primary links">
        <a role="menuitem" href="index.php">Home</a>
        <a role="menuitem" href="services.php" aria-current="page">Services</a>
        <a role="menuitem" href="booking.php">Book a Session</a>
        <a role="menuitem" href="contact.php">Contact</a>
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
    <a href="services.php" aria-current="page">Services</a>
    <a href="booking.php">Book a Session</a>
    <a href="contact.php">Contact</a>
    <a href="login.php">Sign in</a>
  </div>

  <main id="mainContent">
    <header class="page-hero services-hero">
      <div class="container">
        <p class="services-eyebrow">Diyv Photography</p>
        <h1>Services &amp; Pricing</h1>
        <p>Thoughtful photography for the moments and milestones you want to remember.</p>
      </div>
    </header>

    <section class="section services-pricing">
      <div class="container">
        <?php if (($user['role'] ?? '') === 'admin' && ($user['auth_source'] ?? '') === 'admins'): ?>
          <div class="services-admin-actions">
            <a class="btn btn-primary" href="admin-content.php#newService">+ Add Service</a>
          </div>
        <?php endif; ?>
        <div class="services-intro">
          <p class="section-tag">Find your session</p>
          <h2 class="section-title">Choose the story you want to tell</h2>
          <p>Prices below are in Philippine pesos. Get in touch for couple-session pricing or to discuss a custom request.</p>
        </div>

        <div class="services-grid">
          <?php foreach ($services as $service): ?>
            <article class="card service-card<?= $service['featured'] ? ' service-card--featured' : '' ?>">
              <span class="service-category"><?= h($service['category']) ?></span>
              <h3 class="service-name"><?= h($service['name']) ?></h3>
              <p class="service-desc"><?= h($service['description']) ?></p>
              <?php if ($service['price'] === null): ?>
                <p class="service-price service-price-contact">Contact for pricing</p>
              <?php else: ?>
                <p class="service-price"><span class="service-currency">₱</span><?= h(number_format((float) $service['price'], (float) $service['price'] == floor((float) $service['price']) ? 0 : 2)) ?></p>
              <?php endif; ?>
              <p class="service-price-note"><?= h($service['price_note']) ?></p>
              <a href="booking.php?service=<?= rawurlencode($service['service_key']) ?>" class="btn <?= $service['featured'] ? 'btn-primary' : 'btn-outline' ?> btn-full">Book <?= h($service['name']) ?></a>
            </article>
          <?php endforeach; ?>
          <?php if (!$services): ?>
            <p class="gallery-empty-state">There are no services available right now. Please contact us for details.</p>
          <?php endif; ?>
        </div>

        <aside class="services-custom card">
          <div>
            <h2>Have a different idea?</h2>
            <p>Contact us to discuss locations, timing, and custom photography requests.</p>
          </div>
          <a href="contact.php" class="btn btn-outline">Get in Touch</a>
        </aside>
      </div>
    </section>

    <section class="cta-section services-cta">
      <div class="container text-center">
        <h2>Ready to plan your session?</h2>
        <p>Choose a date and tell us what you have in mind.</p>
        <a href="booking.php" class="btn btn-dark">Book a Session</a>
      </div>
    </section>
  </main>

  <footer class="footer">
    <div class="container">
      <div class="footer-grid">
        <div class="footer-brand">
          <img class="footer-logo-image" src="<?= h(site_logo_path()) ?>" alt="Diyv Photography logo">
          <p>Photography for life's meaningful moments.</p>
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
          <h2>Account</h2>
          <ul id="footerAccountLinks">
            <li><a href="my-bookings.php">My Bookings</a></li>
            <li><a href="login.php">Sign In</a></li>
            <li><a href="register.php">Create Account</a></li>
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
