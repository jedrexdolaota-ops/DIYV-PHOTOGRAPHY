<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$next = request_string($_GET, 'next') === 'booking.php' ? 'booking.php' : 'my-bookings.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $next = request_string($_POST, 'next') === 'booking.php' ? 'booking.php' : 'my-bookings.php';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim(request_string($_POST, 'email')));
    $password = request_string($_POST, 'password');
    try {
        $account = api_request('POST', '/auth/client/login', [
            'email' => $email,
            'password' => $password,
        ]);
    } catch (RuntimeException $error) {
        set_flash('error', $error->getMessage());
        redirect('login.php' . ($next === 'booking.php' ? '?next=booking.php' : ''));
    }

    session_regenerate_id(true);
    $_SESSION['api_token'] = $account['access_token'];
    unset($account['access_token'], $account['token_type']);
    $_SESSION['user'] = $account;
    $next = request_string($_POST, 'next');
    redirect($next === 'booking.php' ? 'booking.php' : 'my-bookings.php');
}

$flash = take_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign In — diyv photography</title>
  <link rel="stylesheet" href="../css/login.css?v=<?= h((string) filemtime(__DIR__ . '/../css/login.css')) ?>">
</head>
<body>
  <a class="skip-link" href="#mainContent">Skip to content</a>

<div class="auth-page" id="mainContent">
  <div class="auth-card">

    <img class="auth-logo-image" src="<?= h(site_logo_path()) ?>" alt="Diyv Photography logo">
    <h1 class="auth-title">Welcome back</h1>
    <p class="auth-sub">Sign in to your account</p>

    <div class="card card--padded">
      <?php if ($flash): ?>
        <div class="alert alert-<?= h($flash['type']) ?>"><?= h($flash['message']) ?></div>
      <?php endif; ?>

      <form class="auth-form" id="loginForm" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= h($next) ?>">
        <div class="form-group">
          <label class="form-label" for="email">Email</label>
          <input type="email" id="email" name="email" placeholder="you@example.com" maxlength="254" required autocomplete="email">
        </div>
        <div class="form-group">
          <label class="form-label" for="password">Password</label>
          <div class="input-icon">
            <input type="password" id="password" name="password" placeholder="••••••••" maxlength="72" required autocomplete="current-password">
            <button type="button" class="icon-btn toggle-password" title="Toggle password">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-full">Sign In</button>
      </form>

      <p class="auth-footer-text">
        Don't have an account? <a href="register.php<?= $next === 'booking.php' ? '?next=booking.php' : '' ?>">Create one</a>
      </p>
      <p class="auth-footer-text">
        Administrator? <a href="admin-login.php">Admin sign in</a>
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
