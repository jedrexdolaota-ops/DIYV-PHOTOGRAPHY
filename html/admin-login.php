<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$user = current_user();
if ($user !== null && ($user['auth_source'] ?? '') === 'admins') {
    redirect('admin-bookings.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim(request_string($_POST, 'email')));
    $password = request_string($_POST, 'password');
    try {
        $account = api_request('POST', '/auth/admin/login', [
            'email' => $email,
            'password' => $password,
        ]);
    } catch (RuntimeException $error) {
        set_flash('error', $error->getMessage());
        redirect('admin-login.php');
    }

    session_regenerate_id(true);
    $_SESSION['api_token'] = $account['access_token'];
    $_SESSION['user'] = [
        'id' => $account['id'],
        'name' => $account['name'],
        'email' => $account['email'],
        'role' => 'admin',
        'auth_source' => 'admins',
    ];
    redirect('admin-bookings.php');
}

$flash = take_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Sign In — diyv photography</title>
  <link rel="stylesheet" href="../css/login.css?v=<?= h((string) filemtime(__DIR__ . '/../css/login.css')) ?>">
</head>
<body>
  <a class="skip-link" href="#mainContent">Skip to content</a>

  <main class="auth-page" id="mainContent">
    <div class="auth-card">
      <a href="index.php" aria-label="Diyv Photography home"><img class="auth-logo-image" src="<?= h(site_logo_path()) ?>" alt="Diyv Photography logo"></a>
      <h1 class="auth-title">Admin sign in</h1>
      <p class="auth-sub">Sign in to manage bookings and client messages</p>

      <div class="card card--padded">
        <?php if ($flash): ?>
          <div class="alert alert-<?= h($flash['type']) ?>" role="alert"><?= h($flash['message']) ?></div>
        <?php endif; ?>

        <form class="auth-form" id="adminLoginForm" method="post">
          <?= csrf_field() ?>
          <div class="form-group">
            <label class="form-label" for="email">Admin email</label>
            <input type="email" id="email" name="email" placeholder="jardave@gmail.com" maxlength="254" autocomplete="username" required>
          </div>
          <div class="form-group">
            <label class="form-label" for="password">Password</label>
            <div class="input-icon">
              <input type="password" id="password" name="password" placeholder="Your password" maxlength="72" autocomplete="current-password" required>
              <button type="button" class="icon-btn toggle-password" title="Toggle password" aria-label="Show password">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
              </button>
            </div>
          </div>
          <button type="submit" class="btn btn-primary btn-full">Sign In to Admin</button>
        </form>
      </div>

      <p class="text-center mt-4">
        <a href="login.php" class="link-muted">← Back to client sign in</a>
      </p>
    </div>
  </main>

  <script>window.DIYV_AUTH = <?= json_encode(current_user(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
  <script src="../javascript/app.js"></script>
</body>
</html>
