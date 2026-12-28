<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = current_user();
$photos = api_request('GET', '/public/photos')['photos'];
$categories = [];
foreach ($photos as $photo) {
    $categories[$photo['category']] = ($categories[$photo['category']] ?? 0) + 1;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Portfolio — diyv photography</title>
  <link rel="stylesheet" href="../css/gallery.css?v=<?= h((string) filemtime(__DIR__ . '/../css/gallery.css')) ?>">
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
      <form class="nav-search" id="siteSearchForm">
        <input class="nav-search-input" type="search" id="siteSearchInput" placeholder="Search portfolio or services" aria-label="Search the site">
        <button type="submit" class="btn btn-sm btn-ghost">Search</button>
      </form>
      <div class="nav-links" role="menubar" aria-label="Primary links">
        <a role="menuitem" href="index.php">Home</a>
        <a role="menuitem" href="services.php">Services</a>
        <a role="menuitem" href="booking.php">Book a Session</a>
        <a role="menuitem" href="contact.php">Contact</a>
      </div>
    </div>

    <div class="nav-right" id="navRight">
      <div class="avatar-wrap">
        <button id="userAvatarButton" class="user-avatar" aria-haspopup="true" aria-expanded="false" aria-controls="avatarDropdown" title="Account menu">A</button>
        <ul id="avatarDropdown" class="avatar-dropdown-menu" role="menu" aria-labelledby="userAvatarButton" aria-hidden="true">
          <li role="none"><a role="menuitem" href="my-bookings.php#clientProfileTab">Profile</a></li>
          <li role="none"><a role="menuitem" id="signOutBtn" href="#">Sign Out</a></li>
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
  <a href="my-bookings.php">My Bookings</a>
  <a href="#" id="signOutBtnMobile">Sign out</a>
</div>

<!-- PAGE HERO -->
<section class="page-hero" id="mainContent">
  <div class="hero-bg hero-bg--gallery"></div>
  <div class="container">
    <h1 class="reveal">Sessions for every chapter</h1>
    <p class="reveal">From family gatherings to milestone portraits, each session is crafted with calm direction, warm light, and polished storytelling.</p>
  </div>
</section>

<div class="section-note reveal">
  <div>
    <h3>Curated session categories for every story</h3>
    <p>Explore family, graduation, birthday, wedding, baptism and individual portrait sessions designed to feel intimate, modern, and unforgettable.</p>
  </div>
  <a href="booking.php" class="btn btn-primary btn-sm">Schedule a consultation</a>
</div>

<!-- GALLERY -->
<section class="section">
  <div class="container">
    <?php if (($user['role'] ?? '') === 'admin' && ($user['auth_source'] ?? '') === 'admins'): ?>
      <div class="gallery-admin-actions">
        <a href="admin-content.php#portfolio" class="btn btn-primary btn-sm">+ Add / Edit Photos</a>
      </div>
    <?php endif; ?>
    <div class="gallery-toolbar reveal">
      <p class="text-sm text-muted">Filter by session type to discover the look and mood that best fits your next story.</p>
      <div class="gallery-filters">
      <button class="filter-btn active" data-filter="all">All <span class="filter-count">(<?= count($photos) ?>)</span></button>
      <?php foreach ($categories as $category => $count): ?>
        <button class="filter-btn" data-filter="<?= h($category) ?>"><?= h(ucfirst($category)) ?> <span class="filter-count">(<?= $count ?>)</span></button>
      <?php endforeach; ?>
    </div>
    </div>
    <div class="masonry">
      <?php foreach ($photos as $photo): ?>
        <div class="masonry-item" data-category="<?= h($photo['category']) ?>" data-src="<?= h($photo['image_path']) ?>" data-title="<?= h($photo['title']) ?>">
          <img src="<?= h($photo['image_path']) ?>" alt="<?= h($photo['alt_text']) ?>" loading="lazy">
          <div class="overlay">
            <div>
              <p class="overlay-label"><?= h($photo['caption']) ?></p>
              <p class="overlay-title"><?= h($photo['title']) ?></p>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php if (!$photos): ?><p class="gallery-empty-state">Portfolio photos will appear here soon.</p><?php endif; ?>
  </div>
</section>

<!-- LIGHTBOX -->
<div class="lightbox" id="lightbox">
  <button class="lightbox-close" title="Close">✕</button>
  <button class="lightbox-prev" title="Previous">‹</button>
  <img class="lightbox-img" src="" alt="Photo">
  <button class="lightbox-next" title="Next">›</button>
  <div class="lightbox-caption">
    <p class="lb-cat"></p>
    <strong class="lb-title"></strong>
  </div>
</div>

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
      <p>hello@diyvphotography.com</p>
    </div>
  </div>
</footer>

<script>window.DIYV_AUTH = <?= json_encode($user, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<script src="../javascript/app.js"></script>
</body>
</html>
