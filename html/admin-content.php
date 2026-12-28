<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_admin();
$content = api_request('GET', '/admin/content');
$error = '';

class ContentUploadException extends RuntimeException
{
}

function content_slug(string $value): string
{
    $slug = strtolower(trim($value));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    return trim(substr($slug, 0, 40), '-');
}

function save_portfolio_upload(array $file): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return '';
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) {
        throw new ContentUploadException('Photo upload failed. Please choose the image again.');
    }
    if (($file['size'] ?? 0) > 8 * 1024 * 1024) {
        throw new ContentUploadException('Photo must be 8 MB or smaller.');
    }

    $imageInfo = @getimagesize($file['tmp_name']);
    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $fileInfo->file($file['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if ($imageInfo === false || !isset($extensions[$mime])) {
        throw new ContentUploadException('Use a valid JPG, PNG, or WebP image.');
    }

    $uploadDirectory = __DIR__ . '/../uploads/portfolio';
    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
        throw new ContentUploadException('The portfolio upload folder could not be created.');
    }
    $fileName = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($file['tmp_name'], $uploadDirectory . '/' . $fileName)) {
        throw new ContentUploadException('The photo could not be saved. Check the uploads folder permissions.');
    }
    return '../uploads/portfolio/' . $fileName;
}

function remove_portfolio_upload(string $imagePath): void
{
    if (preg_match('~^\.\./uploads/portfolio/[a-f0-9]{32}\.(?:jpg|png|webp)$~', $imagePath)) {
        $filePath = __DIR__ . '/' . $imagePath;
        if (is_file($filePath) && !unlink($filePath)) {
            error_log('Could not remove a deleted portfolio image.');
        }
    }
}

function save_site_logo_upload(array $file): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        throw new ContentUploadException('Choose a logo image to upload.');
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) {
        throw new ContentUploadException('Logo upload failed. Please choose the image again.');
    }
    if (($file['size'] ?? 0) > 8 * 1024 * 1024) {
        throw new ContentUploadException('Logo must be 8 MB or smaller.');
    }

    $imageInfo = @getimagesize($file['tmp_name']);
    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $fileInfo->file($file['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if ($imageInfo === false || !isset($extensions[$mime])) {
        throw new ContentUploadException('Use a valid JPG, PNG, or WebP logo image.');
    }

    $uploadDirectory = __DIR__ . '/../uploads/logos';
    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
        throw new ContentUploadException('The logo upload folder could not be created.');
    }
    $fileName = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($file['tmp_name'], $uploadDirectory . '/' . $fileName)) {
        throw new ContentUploadException('The logo could not be saved. Check the uploads folder permissions.');
    }

    return '../uploads/logos/' . $fileName;
}

function remove_site_logo_upload(string $imagePath): void
{
    if (preg_match('~^\.\./uploads/logos/[a-f0-9]{32}\.(?:jpg|png|webp)$~', $imagePath)) {
        $filePath = __DIR__ . '/' . $imagePath;
        if (is_file($filePath) && !unlink($filePath)) {
            error_log('Could not remove a replaced site logo.');
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = request_string($_POST, 'action');

    if ($action === 'save_logo') {
        try {
            $newLogoPath = save_site_logo_upload($_FILES['logo_file'] ?? []);
            $previousLogoPath = $content['logo_path'];
            try {
                api_request('PUT', '/admin/logo', ['path' => $newLogoPath]);
            } catch (Throwable $saveError) {
                remove_site_logo_upload($newLogoPath);
                throw $saveError;
            }
            remove_site_logo_upload($previousLogoPath);
            set_flash('success', 'Site logo updated across the website.');
            redirect('admin-content.php#branding');
        } catch (ContentUploadException $uploadError) {
            $error = $uploadError->getMessage();
        } catch (RuntimeException $apiError) {
            $error = $apiError->getMessage();
        }
    } elseif ($action === 'reset_logo') {
        try {
            api_request('DELETE', '/admin/logo');
            remove_site_logo_upload($content['logo_path']);
            set_flash('success', 'The default site logo has been restored.');
            redirect('admin-content.php#branding');
        } catch (RuntimeException $apiError) {
            $error = $apiError->getMessage();
        }
    } elseif ($action === 'save_service') {
        $serviceId = filter_var($_POST['service_id'] ?? null, FILTER_VALIDATE_INT);
        $name = trim(request_string($_POST, 'name'));
        $category = trim(request_string($_POST, 'category'));
        $description = trim(request_string($_POST, 'description'));
        $priceInput = trim(request_string($_POST, 'price'));
        $priceNote = trim(request_string($_POST, 'price_note'));
        $price = $priceInput === '' ? null : filter_var($priceInput, FILTER_VALIDATE_FLOAT);
        $featured = isset($_POST['featured']) ? 1 : 0;
        $active = isset($_POST['active']) ? 1 : 0;
        $serviceKey = $serviceId ? '' : content_slug($name);

        if ($name === '' || strlen($name) > 120 || $category === '' || strlen($category) > 60
            || $description === '' || strlen($description) > 4000 || strlen($priceNote) > 120
            || ($priceInput !== '' && ($price === false || $price <= 0 || $price > 99999999.99))
            || (!$serviceId && ($serviceKey === '' || strlen($serviceKey) > 40))) {
            $error = 'Complete the service fields with valid values. Price can be left blank for contact pricing.';
        } elseif ($serviceId) {
            try {
                api_request('PUT', '/admin/services/' . rawurlencode((string) $serviceId), [
                    'name' => $name, 'category' => $category, 'description' => $description,
                    'price' => $price, 'price_note' => $priceNote, 'featured' => (bool) $featured,
                    'active' => (bool) $active,
                ]);
                set_flash('success', 'Service updated.');
                redirect('admin-content.php#services');
            } catch (RuntimeException $apiError) {
                $error = $apiError->getMessage();
            }
        } else {
            try {
                api_request('POST', '/admin/services', [
                    'name' => $name, 'category' => $category, 'description' => $description,
                    'price' => $price, 'price_note' => $priceNote,
                    'featured' => (bool) $featured, 'active' => (bool) $active,
                ]);
                set_flash('success', 'Service added.');
                redirect('admin-content.php#services');
            } catch (RuntimeException $apiError) {
                $error = $apiError->getMessage();
            }
        }
    } elseif ($action === 'delete_service') {
        $serviceId = filter_var($_POST['service_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$serviceId) {
            $error = 'Choose a valid service to delete.';
        } else {
            try {
                api_request('DELETE', '/admin/services/' . rawurlencode((string) $serviceId));
                set_flash('success', 'Service deleted.');
                redirect('admin-content.php#services');
            } catch (RuntimeException $apiError) {
                $error = $apiError->getMessage();
            }
        }
    } elseif ($action === 'save_photo') {
        $photoId = filter_var($_POST['photo_id'] ?? null, FILTER_VALIDATE_INT);
        $category = content_slug(request_string($_POST, 'category'));
        $title = trim(request_string($_POST, 'title'));
        $caption = trim(request_string($_POST, 'caption'));
        $altText = trim(request_string($_POST, 'alt_text'));
        $sortOrder = filter_var($_POST['sort_order'] ?? '0', FILTER_VALIDATE_INT);
        $active = isset($_POST['active']) ? 1 : 0;

        if ($category === '' || $title === '' || strlen($title) > 120 || strlen($category) > 40
            || strlen(request_string($_POST, 'category')) > 60 || strlen($caption) > 255
            || $altText === '' || strlen($altText) > 255 || $sortOrder === false) {
            $error = 'Complete the photo fields with valid values. Category and alt text are required.';
        } else {
            $existingPhoto = null;
            if ($photoId) {
                foreach ($content['photos'] as $photo) {
                    if ((int) $photo['id'] === (int) $photoId) {
                        $existingPhoto = $photo;
                        break;
                    }
                }
                if (!$existingPhoto) {
                    $error = 'That portfolio photo no longer exists.';
                }
            }
            if ($error === '') {
                try {
                    $newImagePath = save_portfolio_upload($_FILES['photo_file'] ?? []);
                    if (!$photoId && $newImagePath === '') {
                        throw new ContentUploadException('Choose a photo to add to the portfolio.');
                    }

                    if ($photoId) {
                        if ($newImagePath === '') {
                            $newImagePath = $existingPhoto['image_path'];
                        }
                        api_request('PUT', '/admin/photos/' . rawurlencode((string) $photoId), [
                            'category' => $category, 'title' => $title, 'caption' => $caption,
                            'alt_text' => $altText, 'image_path' => $newImagePath,
                            'sort_order' => (int) $sortOrder, 'active' => (bool) $active,
                        ]);
                        if ($newImagePath !== $existingPhoto['image_path']) {
                            remove_portfolio_upload($existingPhoto['image_path']);
                        }
                        set_flash('success', 'Portfolio photo updated.');
                    } else {
                        api_request('POST', '/admin/photos', [
                            'category' => $category, 'title' => $title, 'caption' => $caption,
                            'alt_text' => $altText, 'image_path' => $newImagePath,
                            'sort_order' => (int) $sortOrder, 'active' => (bool) $active,
                        ]);
                        set_flash('success', 'Portfolio photo added.');
                    }
                    redirect('admin-content.php#portfolio');
                } catch (ContentUploadException $uploadError) {
                    $error = $uploadError->getMessage();
                } catch (RuntimeException $apiError) {
                    if ($newImagePath !== '' && (!$photoId || $newImagePath !== $existingPhoto['image_path'])) {
                        remove_portfolio_upload($newImagePath);
                    }
                    $error = $apiError->getMessage();
                }
            }
        }
    } elseif ($action === 'delete_photo') {
        $photoId = filter_var($_POST['photo_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$photoId) {
            $error = 'Choose a valid portfolio photo to delete.';
        } else {
            $photo = null;
            foreach ($content['photos'] as $existingPhoto) {
                if ((int) $existingPhoto['id'] === (int) $photoId) {
                    $photo = $existingPhoto;
                    break;
                }
            }
            if (!$photo) {
                $error = 'That portfolio photo no longer exists.';
            } else {
                try {
                    api_request('DELETE', '/admin/photos/' . rawurlencode((string) $photoId));
                    remove_portfolio_upload($photo['image_path']);
                    set_flash('success', 'Portfolio photo deleted.');
                    redirect('admin-content.php#portfolio');
                } catch (RuntimeException $apiError) {
                    $error = $apiError->getMessage();
                }
            }
        }
    } else {
        $error = 'Choose a valid content action.';
    }
}

$services = $content['services'];
$photos = $content['photos'];
$siteLogo = $content['logo_path'];
$isCustomSiteLogo = preg_match('~^\.\./uploads/logos/[a-f0-9]{32}\.(?:jpg|png|webp)$~', $siteLogo) === 1;
$flash = take_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Services &amp; Portfolio — diyv photography</title>
  <link rel="stylesheet" href="../css/admin-content.css?v=<?= h((string) filemtime(__DIR__ . '/../css/admin-content.css')) ?>">
</head>
<body>
  <a class="skip-link" href="#mainContent">Skip to content</a>
  <nav class="nav">
    <div class="container nav-inner">
      <a href="admin-bookings.php" class="nav-logo admin-content-brand"><img class="site-logo-image" src="<?= h($siteLogo) ?>" alt=""><span>Admin</span></a>
      <div class="nav-links" role="navigation" aria-label="Admin links">
        <a href="admin-bookings.php">Dashboard</a>
        <a href="services.php">View Services</a>
        <a href="gallery.php">View Portfolio</a>
        <a href="logout.php">Sign out</a>
      </div>
      <button class="hamburger" id="mobileMenuToggle" aria-expanded="false" aria-label="Menu">
        <span></span><span></span><span></span>
      </button>
    </div>
  </nav>
  <div class="mobile-menu" id="mobileMenu">
    <a href="admin-bookings.php">Dashboard</a>
    <a href="services.php">View Services</a>
    <a href="gallery.php">View Portfolio</a>
    <a href="logout.php">Sign out</a>
  </div>

  <main class="container content-manager" id="mainContent">
    <header class="manager-heading">
      <div>
        <p class="eyebrow">Admin content</p>
        <h1>Services &amp; Portfolio</h1>
        <p>Add, update, publish, or remove the content shown on your public pages.</p>
      </div>
      <a class="btn btn-outline" href="admin-bookings.php">Back to dashboard</a>
    </header>
    <?php if ($flash): ?><p class="alert alert-<?= h($flash['type']) ?>" role="status"><?= h($flash['message']) ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="alert alert-error" role="alert"><?= h($error) ?></p><?php endif; ?>

    <section class="manager-section" id="branding">
      <div class="section-heading">
        <div><p class="eyebrow">Branding</p><h2>Site logo</h2></div>
      </div>
      <form class="editor-card" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_logo">
        <div class="logo-manager-grid">
          <div>
            <h3>Current logo</h3>
            <img class="logo-preview" src="<?= h($siteLogo) ?>" alt="Current Diyv Photography logo">
          </div>
          <label>New logo (JPG, PNG, or WebP; max 8 MB)
            <input name="logo_file" type="file" accept="image/jpeg,image/png,image/webp" required>
          </label>
        </div>
        <button class="btn btn-primary" type="submit">Save site logo</button>
      </form>
      <?php if ($isCustomSiteLogo): ?>
        <form class="editor-actions" method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="reset_logo">
          <button class="btn btn-outline" type="submit">Restore default logo</button>
        </form>
      <?php endif; ?>
    </section>

    <section class="manager-section" id="services">
      <div class="section-heading">
        <div><p class="eyebrow">Service menu</p><h2>Manage services</h2></div>
        <a class="btn btn-primary" href="#newService">Add a service</a>
      </div>
      <form class="editor-card service-editor" id="newService" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_service">
        <h3>Add a service</h3>
        <div class="editor-grid">
          <label>Service name<input name="name" maxlength="120" required></label>
          <label>Category<input name="category" maxlength="60" placeholder="Portraits, Celebrations..." required></label>
          <label>Price in PHP<input name="price" type="number" min="0.01" step="0.01" placeholder="Leave blank for contact pricing"></label>
          <label>Price note<input name="price_note" maxlength="120" value="Session price"></label>
          <label class="field-wide">Description<textarea name="description" rows="3" maxlength="4000" required></textarea></label>
          <label class="check-control"><input type="checkbox" name="featured"> Feature this service</label>
          <label class="check-control"><input type="checkbox" name="active" checked> Show publicly and allow bookings</label>
        </div>
        <button class="btn btn-primary" type="submit">Add service</button>
      </form>

      <?php foreach ($services as $service): ?>
        <article class="editor-card">
          <div class="editor-title">
            <h3><?= h($service['name']) ?></h3>
            <span class="content-status<?= $service['active'] ? ' is-active' : '' ?>"><?= $service['active'] ? 'Published' : 'Hidden' ?></span>
          </div>
          <form class="editor-grid" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_service">
            <input type="hidden" name="service_id" value="<?= (int) $service['id'] ?>">
            <label>Service name<input name="name" maxlength="120" value="<?= h($service['name']) ?>" required></label>
            <label>Category<input name="category" maxlength="60" value="<?= h($service['category']) ?>" required></label>
            <label>Price in PHP<input name="price" type="number" min="0.01" step="0.01" value="<?= h($service['price']) ?>" placeholder="Contact for pricing"></label>
            <label>Price note<input name="price_note" maxlength="120" value="<?= h($service['price_note']) ?>"></label>
            <label class="field-wide">Description<textarea name="description" rows="3" maxlength="4000" required><?= h($service['description']) ?></textarea></label>
            <label class="check-control"><input type="checkbox" name="featured"<?= $service['featured'] ? ' checked' : '' ?>> Feature this service</label>
            <label class="check-control"><input type="checkbox" name="active"<?= $service['active'] ? ' checked' : '' ?>> Show publicly and allow bookings</label>
            <div class="editor-actions field-wide">
              <button class="btn btn-primary" type="submit">Save changes</button>
            </div>
          </form>
          <form class="editor-actions" method="post" onsubmit="return confirm('Delete this service? Existing booking records will remain.');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_service">
            <input type="hidden" name="service_id" value="<?= (int) $service['id'] ?>">
            <button class="btn btn-danger" type="submit">Delete service</button>
          </form>
        </article>
      <?php endforeach; ?>
    </section>

    <section class="manager-section" id="portfolio">
      <div class="section-heading">
        <div><p class="eyebrow">Photo gallery</p><h2>Manage portfolio</h2></div>
      </div>
      <form class="editor-card" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_photo">
        <h3>Add a portfolio photo</h3>
        <div class="editor-grid">
          <label>Photo title<input name="title" maxlength="120" required></label>
          <label>Category<input name="category" maxlength="60" placeholder="Wedding, Portrait..." required></label>
          <label class="field-wide">Caption<textarea name="caption" rows="2" maxlength="255"></textarea></label>
          <label class="field-wide">Image description (alt text)<input name="alt_text" maxlength="255" required></label>
          <label>Display order<input name="sort_order" type="number" value="0" step="1"></label>
          <label>Photo file (JPG, PNG, WebP; max 8 MB)<input name="photo_file" type="file" accept="image/jpeg,image/png,image/webp" required></label>
          <label class="check-control"><input type="checkbox" name="active" checked> Show publicly</label>
        </div>
        <button class="btn btn-primary" type="submit">Add photo</button>
      </form>

      <?php foreach ($photos as $photo): ?>
        <article class="editor-card photo-editor">
          <img class="photo-preview" src="<?= h($photo['image_path']) ?>" alt="">
          <div class="photo-fields">
            <div class="editor-title">
              <h3><?= h($photo['title']) ?></h3>
              <span class="content-status<?= $photo['active'] ? ' is-active' : '' ?>"><?= $photo['active'] ? 'Published' : 'Hidden' ?></span>
            </div>
            <form method="post" enctype="multipart/form-data">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="save_photo">
              <input type="hidden" name="photo_id" value="<?= (int) $photo['id'] ?>">
              <div class="editor-grid">
                <label>Photo title<input name="title" maxlength="120" value="<?= h($photo['title']) ?>" required></label>
                <label>Category<input name="category" maxlength="60" value="<?= h($photo['category']) ?>" required></label>
                <label class="field-wide">Caption<textarea name="caption" rows="2" maxlength="255"><?= h($photo['caption']) ?></textarea></label>
                <label class="field-wide">Image description (alt text)<input name="alt_text" maxlength="255" value="<?= h($photo['alt_text']) ?>" required></label>
                <label>Display order<input name="sort_order" type="number" value="<?= (int) $photo['sort_order'] ?>" step="1"></label>
                <label>Replace photo (optional)<input name="photo_file" type="file" accept="image/jpeg,image/png,image/webp"></label>
                <label class="check-control"><input type="checkbox" name="active"<?= $photo['active'] ? ' checked' : '' ?>> Show publicly</label>
              </div>
              <div class="editor-actions">
                <button class="btn btn-primary" type="submit">Save photo</button>
              </div>
            </form>
            <form class="editor-actions" method="post" onsubmit="return confirm('Permanently delete this portfolio photo?');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete_photo">
              <input type="hidden" name="photo_id" value="<?= (int) $photo['id'] ?>">
              <button class="btn btn-danger" type="submit">Delete photo</button>
            </form>
          </div>
        </article>
      <?php endforeach; ?>
    </section>
  </main>
  <script>window.DIYV_AUTH = <?= json_encode($user, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
  <script src="../javascript/app.js"></script>
</body>
</html>
