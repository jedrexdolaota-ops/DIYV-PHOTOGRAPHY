<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = current_user();
$servicesResponse = api_request('GET', '/public/services');
$services = $servicesResponse['services'];
$photosResponse = api_request('GET', '/public/photos');
$featuredPhotos = array_slice($photosResponse['photos'], 0, 4);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Diyv Photography — Light. Shadow. Emotion.</title>
  <link rel="stylesheet" href="../css/index.css?v=<?= h((string) filemtime(__DIR__ . '/../css/index.css')) ?>">
</head>
<body>
  <a class="skip-link" href="#mainContent">Skip to content</a>

<!-- NAV -->
<nav class="nav">
  <div class="container nav-inner">
    
<a href="index.php" class="nav-logo" aria-label="Diyv Photography home">
  <img class="site-logo-image" src="<?= h(site_logo_path()) ?>" alt="Diyv Photography logo">
</a>

    <div class="nav-links">
      <a href="index.php">Home</a>
      <a href="services.php">Services</a>
      <a href="booking.php">Book a Session</a>
      <a href="contact.php">Contact</a>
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
  <a href="contact.php">Contact</a>
  <a href="login.php">Sign in</a>
</div>

<!-- HERO -->
<section class="hero" id="mainContent">
  <!-- HEADER / HERO IMAGE CAROUSEL: only the background photos slide here -->
  <div class="photo-carousel hero-carousel" id="featuredCarousel" aria-label="Diyv Photography featured photos" aria-roledescription="carousel">
    <div class="carousel-track">
      <div class="carousel-slide active" aria-hidden="false">
        <img src="../images/clair.jpeg" alt="Featured portrait by Diyv Photography" fetchpriority="high">
      </div>
      <div class="carousel-slide" aria-hidden="true">
        <img src="../images/cheen.jpeg" alt="Birthday portrait photography" loading="lazy">
      </div>
      <div class="carousel-slide" aria-hidden="true">
        <img src="../images/jessa.jpeg" alt="Family portrait photography" loading="lazy">
      </div>
      <div class="carousel-slide" aria-hidden="true">
        <img src="../images/sheen.jpeg" alt="Graduation portrait photography" loading="lazy">
      </div>
    </div>
    <button class="carousel-btn carousel-prev" type="button" aria-label="Previous header photo">&#10094;</button>
    <button class="carousel-btn carousel-next" type="button" aria-label="Next header photo">&#10095;</button>
    <div class="carousel-dots" aria-label="Choose a header photo">
      <button class="carousel-dot active" type="button" aria-label="Show header photo 1" aria-current="true"></button>
      <button class="carousel-dot" type="button" aria-label="Show header photo 2"></button>
      <button class="carousel-dot" type="button" aria-label="Show header photo 3"></button>
      <button class="carousel-dot" type="button" aria-label="Show header photo 4"></button>
    </div>
  </div>
  <div class="hero-overlay"></div>
  <div class="hero-content">
    <h1 class="hero-title">Light. Shadow.<br><em class="text-primary">Emotion.</em></h1>
    <p class="hero-sub">Capturing life's beautiful moments through light, emotion, and timeless storytelling.</p>
    <a href="gallery.php" class="btn btn-primary">Enter the Gallery</a>
  </div>
</section>

<!-- STATS -->
<section class="section-sm">
  <div class="container">
    <div class="stats reveal">
      <div class="stat">
        <div class="stat-number">847</div>
        <div class="stat-label">Moments Captured</div>
      </div>
      <div class="stat">
        <div class="stat-number">312</div>
        <div class="stat-label">Happy Clients</div>
      </div>
      <div class="stat">
        <div class="stat-number">7</div>
        <div class="stat-label">Years of Experience</div>
      </div>
      <div class="stat">
        <div class="stat-number">14</div>
        <div class="stat-label">Awards Won</div>
      </div>
    </div>
  </div>
</section>

<!-- FEATURED WORK -->
<section class="section">
  <div class="container">
    <div class="section-header reveal">
      <div>
        <p class="section-tag">Recent Work</p>
        <h2 class="section-title">A few stories I've</h2>
      </div>
      <a href="gallery.php" class="btn btn-ghost btn-sm">View All →</a>
    </div>
    <div class="work-grid reveal">
      <?php foreach ($featuredPhotos as $photo): ?>
        <div class="work-item">
          <img src="<?= h($photo['image_path']) ?>" alt="<?= h($photo['alt_text']) ?>" loading="lazy">
          <div class="work-overlay"><div><p class="work-cat"><?= h(ucfirst($photo['category'])) ?></p><p class="work-title"><?= h($photo['title']) ?></p></div></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- SERVICES TEASER -->
<section class="section section-border">
  <div class="container">
    <div class="grid-2 reveal">
      <div>
        <img src="../images/photographer1.jpeg" alt="Session" loading="lazy" decoding="async" class="cover-image">
      </div>
      <div>
        <p class="teaser-tag">ABOUT DIYV PHOTOGRAPHY</p>
        <h2 class="section-title section-title-lg">Every Moment Has a Story<br></h2>
        <div class="teaser-list">
          <?php foreach (array_slice($services, 0, 3) as $service): ?>
            <div class="teaser-item">
              <span class="teaser-dot"></span>
              <div>
                <strong><?= h($service['name']) ?></strong>
                <p><?= h($service['description']) ?></p>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="mt-4">
          <a href="services.php" class="btn btn-outline">View All Services</a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- TESTIMONIALS -->
<section class="section">
  <div class="container">
    <div class="text-center reveal mb-4">
      <p class="section-tag">Kind Words</p>
      <h2 class="section-title">What Clients Say</h2>
    </div>
    <div class="grid-3 reveal">
      <div class="card testimonial-card">
        <div class="stars">★★★★★</div>
        <p class="testimonial-text">""The photos were more than we expected! So natural, so warm, and full of emotion, Thank you for capturing our special day!."</p>
        <p class="testimonial-author">— Famela Esparago</p>
      </div>
      <div class="card testimonial-card">
        <div class="stars">★★★★★</div>
        <p class="testimonial-text">""Very professional and easy to work with. The shots are amazing and the price is very reasonable. Highly recommended!""</p>
        <p class="testimonial-author">— Jessa Balinzoga</p>
      </div>
      <div class="card testimonial-card">
        <div class="stars">★★★★★</div>
        <p class="testimonial-text">"Very nice shoot and super affordable, Highly recommended."</p>
        <p class="testimonial-author">— Rhyza Angob</p>
      </div>
    </div>
  </div>
</section>

<!-- CTA -->
<section class="cta-section">
  <div class="container text-center">
    <h2 class="reveal">Ready to capture<br>your story?</h2>
    <p class="reveal">Let's create something timeless together.</p>
    <div class="reveal">
      <a href="booking.php" class="btn btn-dark">Book Your Session</a>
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
          <li><a href="login.php">Sign In</a></li>
          <li><a href="register.php">Create Account</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <p>© 2026 Diyv Photography. All rights reserved.</p>
      <p>hello@Diyvphotography.com</p>
    </div>
  </div>
</footer>

<script>window.DIYV_AUTH = <?= json_encode($user, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<script src="../javascript/app.js"></script>
</body>
</html>
