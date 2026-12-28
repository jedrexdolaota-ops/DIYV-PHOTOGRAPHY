<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$next = request_string($_GET, 'next') === 'booking.php' ? '?next=booking.php' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim(request_string($_POST, 'name'));
    $email = strtolower(trim(request_string($_POST, 'email')));
    $password = request_string($_POST, 'password');

    if ($name === '' || strlen($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || strlen($email) > 254 || strlen($password) < 8) {
        set_flash('error', 'Enter a valid name and email address, and use a password with at least 8 characters.');
        redirect('register.php' . $next);
    }

    try {
        api_request('POST', '/auth/register', [
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ]);
    } catch (RuntimeException $error) {
        set_flash('error', $error->getMessage());
        redirect('register.php' . $next);
    }

    set_flash('success', 'Your account is ready. Sign in to manage your sessions.');
    redirect('login.php' . $next);
}

$flash = take_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create Account — diyv photography</title>
  <link rel="stylesheet" href="../css/register.css?v=<?= h((string) filemtime(__DIR__ . '/../css/register.css')) ?>">
</head>
<body>
  <a class="skip-link" href="#mainContent">Skip to content</a>

<div class="auth-page" id="mainContent">
  <div class="auth-card">

    <img class="auth-logo-image" src="<?= h(site_logo_path()) ?>" alt="Diyv Photography logo">
    <h1 class="auth-title">Create an account</h1>
    <p class="auth-sub">Track your bookings and manage your sessions</p>

    <div class="card card--padded">
      <?php if ($flash): ?>
        <div class="alert alert-<?= h($flash['type']) ?>"><?= h($flash['message']) ?></div>
      <?php endif; ?>

      <form class="auth-form" id="registerForm" method="post">
        <?= csrf_field() ?>
        <div class="form-group">
          <label class="form-label" for="name">Full Name</label>
          <input type="text" id="name" name="name" placeholder="Your name" required maxlength="120" autocomplete="name">
          <span class="form-error">Name is required.</span>
        </div>
        <div class="form-group">
          <label class="form-label" for="email">Email</label>
          <input type="email" id="email" name="email" placeholder="you@example.com" required maxlength="254" autocomplete="email">
          <span class="form-error">Valid email is required.</span>
        </div>
        <div class="form-group">
          <label class="form-label" for="password">Password</label>
          <div class="input-icon">
            <input type="password" id="password" name="password" placeholder="At least 8 characters" required minlength="8" maxlength="72" autocomplete="new-password">
            <button type="button" class="icon-btn toggle-password" title="Toggle password">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
          <span class="form-error">Password must be at least 8 characters.</span>
        </div>
        <button type="submit" class="btn btn-primary btn-full">Create Account</button>
      </form>

      <p class="auth-footer-text">
        Already have an account? <a href="login.php<?= h($next) ?>">Sign in</a>
      </p>
    </div>

    <p class="text-center mt-4">
      <a href="index.php" class="link-muted">← Back to home</a>
    </p>

  </div>
</div>

<script>window.DIYV_AUTH = <?= json_encode(current_user(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<script src="../javascript/app.js"></script>
</body>
</html>
