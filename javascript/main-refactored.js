/**
 * DIYV Photography - Main Application File (Refactored)
 * 
 * Module Loading Order:
 * 1. utils/storage.js
 * 2. utils/dom.js
 * 3. utils/validation.js
 * 4. modules/auth.js
 * 5. modules/search.js
 * 6. modules/mobile-menu.js
 * 7. modules/lightbox.js
 * 8. modules/gallery-filter.js
 * 9. modules/ui-enhancements.js
 * 10. modules/dashboard-tabs.js
 * 11. main.js (this file)
 */

'use strict';

// ─── FORM HANDLERS ──────────────────────────────────────────────────────────

/**
 * Initialize contact form with validation and submission
 */
function initContactForm() {
  const form = getElementByID('contactForm');
  if (!form) return;

  form.addEventListener('submit', async (e) => {
    e.preventDefault();

    // Validate form
    if (!validateForm(form)) return;

    // Submit button state
    const btn = form.querySelector('[type="submit"]');
    const origText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner"></span> Sending…';

    // Simulate network request
    await new Promise((r) => setTimeout(r, 1200));

    // Show success message
    const alert = document.createElement('div');
    addClass(alert, 'alert alert-success');
    setText(alert, '✓ Your message has been sent. I\'ll be in touch soon!');
    form.parentNode.insertBefore(alert, form);

    // Reset form
    form.reset();
    btn.disabled = false;
    btn.innerHTML = origText;

    setTimeout(() => removeElement(alert), 6000);
  });
}

/**
 * Initialize booking form
 */
function initBookingForm() {
  const form = getElementByID('bookingForm');
  if (!form) return;

  const user = getCurrentUser();
  const nameField = form.querySelector('#b_name');
  const emailField = form.querySelector('#b_email');
  const serviceField = form.querySelector('#b_service');

  // Pre-fill user data
  if (user) {
    if (nameField) setValue(nameField, user.name || '');
    if (emailField) setValue(emailField, user.email || '');
  }

  // Pre-select service from URL params
  const serviceParam = getQueryParam('service');
  if (serviceParam && serviceField) {
    const option = Array.from(serviceField.options).find((o) => o.value === serviceParam);
    if (option) option.selected = true;
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();

    if (!validateForm(form)) return;

    const btn = form.querySelector('[type="submit"]');
    const origText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner"></span> Submitting…';

    await new Promise((r) => setTimeout(r, 1200));

    // Save booking if user is logged in
    if (user) {
      const booking = {
        id: Date.now(),
        userEmail: user.email,
        customerName: getValue(nameField)?.trim() || '',
        phone: form.querySelector('#b_phone')?.value.trim() || '',
        service: serviceField ? serviceField.options[serviceField.selectedIndex]?.text || '' : '',
        date: form.querySelector('#b_date')?.value || '',
        location: form.querySelector('#b_location')?.value.trim() || '',
        vision: form.querySelector('#b_vision')?.value.trim() || '',
        status: 'pending',
        createdAt: new Date().toISOString(),
      };
      addBooking(booking);
    }

    // Show success state
    const successHtml = `
      <div style="text-align:center;padding:3rem 2rem;">
        <div style="font-size:2.5rem;color:var(--primary);margin-bottom:1rem;">✓</div>
        <h3 style="font-family:var(--font-head);font-size:1.8rem;margin-bottom:0.75rem;">Request Received</h3>
        <p style="color:var(--fg-muted);font-size:0.95rem;max-width:440px;margin:0 auto 2rem;line-height:1.7;">
          Thank you for your booking request. I'll review your details and follow up within 24 hours.
          ${user ? 'Your request has also been saved to your account.' : 'Create an account to manage bookings and see updates in one place.'}
        </p>
        <div style="display:flex;justify-content:center;gap:1rem;flex-wrap:wrap;">
          <a href="index.html" class="btn btn-outline">Back to Home</a>
          ${user ? '<a href="my-bookings.html" class="btn btn-primary">View My Bookings</a>' : '<a href="login.html" class="btn btn-primary">Sign in</a>'}
        </div>
      </div>`;

    form.closest('.card').innerHTML = successHtml;
  });
}

/**
 * Initialize authentication forms (login and register)
 */
function initAuthForms() {
  const loginForm = getElementByID('loginForm');
  const registerForm = getElementByID('registerForm');

  // Login form handler
  if (loginForm) {
    loginForm.addEventListener('submit', async (e) => {
      e.preventDefault();

      const email = getValue(loginForm.querySelector('#email')).trim().toLowerCase();
      const password = getValue(loginForm.querySelector('#password'));
      const errEl = getElementByID('loginError');

      clearFieldErrors(loginForm);
      hideError(errEl);

      if (!email || !password) {
        showError(errEl, 'Please fill in all fields.');
        return;
      }

      const btn = loginForm.querySelector('[type="submit"]');
      btn.disabled = true;
      btn.innerHTML = '<span class="spinner spinner-light"></span> Signing in…';

      await new Promise((r) => setTimeout(r, 800));

      const users = ensureDemoUsers();
      const account = users[email];

      if (account && account.password === password) {
        setCurrentUser({ name: account.name, email: account.email, role: account.role });
        window.location.href = account.role === 'admin' ? 'admin-bookings.html' : 'my-bookings.html';
      } else {
        showError(errEl, 'Invalid email or password.');
        btn.disabled = false;
        btn.innerHTML = 'Sign In';
      }
    });
  }

  // Register form handler
  if (registerForm) {
    registerForm.addEventListener('submit', async (e) => {
      e.preventDefault();

      const errEl = getElementByID('registerError');
      hideError(errEl);

      const customValidators = {
        password: (val) => val && val.length >= 6,
      };

      if (!validateForm(registerForm, customValidators)) {
        if (!getValue(registerForm.querySelector('#password')) || getValue(registerForm.querySelector('#password')).length < 6) {
          showError(errEl, 'Password must be at least 6 characters.');
        }
        return;
      }

      const email = getValue(registerForm.querySelector('#email')).trim().toLowerCase();
      const users = ensureDemoUsers();

      if (users[email]) {
        showError(errEl, 'An account already exists with that email.');
        return;
      }

      const btn = registerForm.querySelector('[type="submit"]');
      btn.disabled = true;
      btn.innerHTML = '<span class="spinner spinner-light"></span> Creating account…';

      await new Promise((r) => setTimeout(r, 800));

      const name = getValue(registerForm.querySelector('#name')).trim();
      const pwd = getValue(registerForm.querySelector('#password'));

      users[email] = { name, email, password: pwd, role: 'user' };
      saveStoredUsers(users);
      setCurrentUser({ name, email, role: 'user' });
      window.location.href = 'my-bookings.html';
    });
  }

  // Demo fill buttons
  getAllElements('.demo-fill').forEach((el) => {
    el.addEventListener('click', () => {
      const emailInp = getElement('#email');
      const pwdInp = getElement('#password');
      if (emailInp) setValue(emailInp, getAttribute(el, 'data-email'));
      if (pwdInp) setValue(pwdInp, getAttribute(el, 'data-pwd'));
    });
  });
}

// ─── CLIENT DASHBOARD ────────────────────────────────────────────────────────

/**
 * Initialize client profile/settings tab
 */
function initClientProfileTab() {
  const profileTab = getElementByID('clientProfileTab');
  if (!profileTab) return;

  const user = getCurrentUser();
  if (!user) {
    window.location.href = 'login.html?redirect=my-bookings.html#clientProfileTab';
    return;
  }

  const storedUsers = getStoredUsers();
  const account = storedUsers[user.email] || user;

  const profileForm = `
    <div class="settings-card">
      <div style="display:flex;align-items:center;gap:1rem;margin-bottom:1.5rem;flex-wrap:wrap;">
        <span id="profileTabAvatar" class="avatar avatar-large" aria-hidden="true"></span>
        <div>
          <h3>Profile & account settings</h3>
          <p style="color:var(--fg-muted);margin-top:0.25rem;">Update your personal information and preferences.</p>
        </div>
      </div>
      <form id="profileForm" class="form-layout">
        <div class="form-group">
          <label class="form-label" for="profileName">Full name</label>
          <input type="text" id="profileName" value="${escapeHtml(account.name)}" required>
        </div>
        <div class="form-group">
          <label class="form-label" for="profileEmail">Email</label>
          <input type="email" id="profileEmail" value="${escapeHtml(account.email)}" disabled>
        </div>
        <div class="form-group">
          <label class="form-label" for="profilePhone">Phone</label>
          <input type="tel" id="profilePhone" value="${escapeHtml(account.phone || '')}" placeholder="Optional">
        </div>
        <div class="form-group">
          <label class="form-label" for="profileBio">Photography notes</label>
          <textarea id="profileBio" rows="4" placeholder="Tell us what kind of sessions you love...">${escapeHtml(account.bio || '')}</textarea>
        </div>
        <div class="form-group">
          <label class="form-label" for="profilePassword">New password</label>
          <input type="password" id="profilePassword" placeholder="Leave blank to keep current password">
        </div>
        <div class="form-group">
          <button type="submit" class="btn btn-primary btn-full">Save profile</button>
        </div>
      </form>
      <div id="profileSuccess" class="alert alert-success" style="display:none;">Your profile has been updated.</div>
    </div>
  `;

  setHtml(profileTab, profileForm);
  renderAvatar('profileTabAvatar', account.name || account.email);

  const form = getElementByID('profileForm');
  if (form) {
    form.addEventListener('submit', (e) => {
      e.preventDefault();

      const users = getStoredUsers();
      const updatedName = getValue(getElementByID('profileName')).trim();
      const updatedPhone = getValue(getElementByID('profilePhone')).trim();
      const updatedBio = getValue(getElementByID('profileBio')).trim();
      const newPassword = getValue(getElementByID('profilePassword'));

      if (!updatedName) return;

      const savedUser = users[user.email] || {};
      savedUser.name = updatedName;
      savedUser.phone = updatedPhone;
      savedUser.bio = updatedBio;
      if (newPassword) savedUser.password = newPassword;

      users[user.email] = savedUser;
      saveStoredUsers(users);
      setCurrentUser({ ...savedUser, role: savedUser.role });

      const welcomeName = getElementByID('welcomeName');
      if (welcomeName) setText(welcomeName, updatedName);

      const successEl = getElementByID('profileSuccess');
      if (successEl) {
        successEl.style.display = 'block';
        setTimeout(() => {
          successEl.style.display = 'none';
        }, 5000);
      }
    });
  }
}

/**
 * Initialize my bookings page
 */
function initMyBookings() {
  const container = getElementByID('myBookings');
  if (!container) return;

  const user = getCurrentUser();
  if (!user) {
    window.location.href = 'login.html?redirect=my-bookings.html';
    return;
  }

  const nameEl = getElementByID('welcomeName');
  if (nameEl) setText(nameEl, user.name || user.email);
  renderAvatar('clientAvatar', user.name || user.email);

  const logoutBtn = getElementByID('logoutBtn');
  if (logoutBtn) {
    logoutBtn.addEventListener('click', (e) => {
      e.preventDefault();
      clearCurrentUser();
      window.location.href = 'login.html';
    });
  }

  const bookings = getBookingsForUser(user.email);
  if (!bookings.length) {
    setHtml(
      container,
      `
      <div style="text-align:center;padding:4rem 2rem;color:var(--fg-muted);">
        <div style="font-size:3rem;margin-bottom:1rem;opacity:0.3;">📷</div>
        <h3 style="font-family:var(--font-head);font-size:1.5rem;color:var(--fg);margin-bottom:0.5rem;">No bookings yet</h3>
        <p style="font-size:0.9rem;max-width:460px;margin:0 auto 1.5rem;">Book a session and your request will appear here.</p>
        <a href="booking.html" class="btn btn-primary btn-sm">Book a Session</a>
      </div>`
    );
    return;
  }

  const statusColors = { confirmed: '#4ade80', pending: 'var(--primary)', cancelled: '#f87171' };
  const bookingsList = bookings
    .map(
      (b) => `
    <div class="card" style="padding:1.5rem;margin-bottom:1rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;">
      <div>
        <div style="font-size:0.7rem;text-transform:uppercase;letter-spacing:.1em;color:var(--fg-muted);margin-bottom:.3rem;">${b.date}</div>
        <div style="font-family:var(--font-head);font-size:1.1rem;margin-bottom:.25rem;">${b.service}</div>
        <div style="font-size:.85rem;color:var(--fg-muted);">${b.location}</div>
        ${b.phone ? `<div style="font-size:.85rem;color:var(--fg-muted);margin-top:.35rem;">${b.phone}</div>` : ''}
      </div>
      <span style="font-size:.7rem;text-transform:uppercase;letter-spacing:.1em;padding:.35rem .85rem;border:1px solid;color:${statusColors[b.status]};border-color:${statusColors[b.status]};">${b.status}</span>
    </div>`
    )
    .join('');

  setHtml(container, bookingsList);
}

// ─── ADMIN DASHBOARD ────────────────────────────────────────────────────────

/**
 * Initialize admin users management tab
 */
function initAdminUsersTab() {
  const usersTab = getElementByID('adminUsersTab');
  if (!usersTab) return;

  const user = getCurrentUser();
  if (!user || user.role !== 'admin') {
    window.location.href = 'login.html?redirect=admin-bookings.html#adminUsersTab';
    return;
  }

  const users = getStoredUsers();
  const rows = Object.values(users)
    .map((account) => {
      const isAdmin = account.role === 'admin';
      const canDelete = account.email !== user.email;
      const canToggle = account.email !== user.email;

      return `
      <tr>
        <td>${escapeHtml(account.name)}</td>
        <td>${escapeHtml(account.email)}</td>
        <td>${isAdmin ? 'Admin' : 'Client'}</td>
        <td>${escapeHtml(account.phone) || '-'}</td>
        <td style="min-width:200px;display:flex;gap:.5rem;flex-wrap:wrap;">
          <button class="action-btn ${isAdmin ? 'reject' : 'approve'}" data-action="toggle-role" data-email="${escapeHtml(account.email)}" ${!canToggle ? 'disabled' : ''}>${isAdmin ? 'Demote' : 'Promote'}</button>
          <button class="action-btn ${canDelete ? 'reject' : 'paid'}" data-action="delete-user" data-email="${escapeHtml(account.email)}" ${!canDelete ? 'disabled' : ''}>${canDelete ? 'Delete' : 'Protected'}</button>
        </td>
      </tr>`;
    })
    .join('');

  const content = `
    <div class="settings-card">
      <h3>User accounts</h3>
      <p style="color:var(--fg-muted);margin-bottom:1.5rem;">Review all registered users and manage roles.</p>
      <div class="table-responsive">
        <table>
          <thead>
            <tr>
              <th>Name</th>
              <th>Email</th>
              <th>Role</th>
              <th>Phone</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>${rows}</tbody>
        </table>
      </div>
      <p style="color:var(--fg-muted);font-size:0.9rem;margin-top:1rem;">Admin accounts cannot delete themselves.</p>
    </div>
  `;

  setHtml(usersTab, content);

  usersTab.querySelectorAll('button[data-action]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const action = getAttribute(btn, 'data-action');
      const email = getAttribute(btn, 'data-email');
      const storedUsers = getStoredUsers();

      if (!storedUsers[email]) return;

      if (action === 'delete-user') {
        delete storedUsers[email];
      } else if (action === 'toggle-role') {
        storedUsers[email].role = storedUsers[email].role === 'admin' ? 'user' : 'admin';
      }

      saveStoredUsers(storedUsers);
      initAdminUsersTab();
    });
  });
}

/**
 * Initialize admin settings tab (packages management)
 */
function initAdminSettingsTab() {
  const settingsTab = getElementByID('adminSettingsTab');
  if (!settingsTab) return;

  const user = getCurrentUser();
  if (!user || user.role !== 'admin') {
    window.location.href = 'login.html?redirect=admin-bookings.html#adminSettingsTab';
    return;
  }

  const packages = getStoredPackages();
  const settings = getAdminSettings();

  const packageRows = packages
    .map(
      (pkg) => `
    <tr>
      <td>${pkg.title}</td>
      <td>${pkg.price}</td>
      <td>${pkg.details}</td>
      <td><button class="action-btn reject" data-action="remove-package" data-id="${pkg.id}">Remove</button></td>
    </tr>`
    )
    .join('');

  const content = `
    <div class="settings-card">
      <h3>System settings</h3>
      <p style="color:var(--fg-muted);margin-bottom:1.5rem;">Manage pricing packages and workflow.</p>
      <div class="table-responsive" style="margin-bottom:1.5rem;">
        <table>
          <thead>
            <tr>
              <th>Package</th>
              <th>Price</th>
              <th>Details</th>
              <th></th>
            </tr>
          </thead>
          <tbody>${packageRows}</tbody>
        </table>
      </div>
      <form id="packageForm" class="form-layout" style="margin-bottom:2rem;">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="packageTitle">Package title</label>
            <input type="text" id="packageTitle" required>
          </div>
          <div class="form-group">
            <label class="form-label" for="packagePrice">Price</label>
            <input type="text" id="packagePrice" required>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label" for="packageDetails">Details</label>
          <textarea id="packageDetails" rows="3" required></textarea>
        </div>
        <button type="submit" class="btn btn-primary btn-full">Add package</button>
      </form>
      <div class="settings-card" style="padding:1.5rem;">
        <h4 style="margin-bottom:1rem;">Workflow preferences</h4>
        <label class="theme-toggle"><input type="checkbox" id="notificationsEnabled" ${settings.notificationsEnabled ? 'checked' : ''}> Enable booking alerts</label>
        <label class="theme-toggle"><input type="checkbox" id="autoConfirmBookings" ${settings.autoConfirmBookings ? 'checked' : ''}> Auto-confirm bookings</label>
      </div>
    </div>
  `;

  setHtml(settingsTab, content);

  // Remove package handlers
  settingsTab.querySelectorAll('button[data-action="remove-package"]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const packageId = getAttribute(btn, 'data-id');
      const nextPackages = packages.filter((pkg) => pkg.id !== packageId);
      saveStoredPackages(nextPackages);
      initAdminSettingsTab();
    });
  });

  // Add package form handler
  const packageForm = getElementByID('packageForm');
  if (packageForm) {
    packageForm.addEventListener('submit', (e) => {
      e.preventDefault();

      const title = getValue(getElementByID('packageTitle')).trim();
      const price = getValue(getElementByID('packagePrice')).trim();
      const details = getValue(getElementByID('packageDetails')).trim();

      if (!title || !price || !details) return;

      packages.push({
        id: `${title.toLowerCase().replace(/\s+/g, '-')}-${Date.now()}`,
        title,
        price,
        details,
      });

      saveStoredPackages(packages);
      initAdminSettingsTab();
    });
  }

  // Settings checkboxes
  const notifCheckbox = getElementByID('notificationsEnabled');
  const autoConfirmCheckbox = getElementByID('autoConfirmBookings');

  if (notifCheckbox) {
    notifCheckbox.addEventListener('change', (e) => {
      settings.notificationsEnabled = e.target.checked;
      saveAdminSettings(settings);
    });
  }

  if (autoConfirmCheckbox) {
    autoConfirmCheckbox.addEventListener('change', (e) => {
      settings.autoConfirmBookings = e.target.checked;
      saveAdminSettings(settings);
    });
  }
}

/**
 * Initialize admin bookings view
 */
function initAdminBookings() {
  const adminSection = getElementByID('adminBookings');
  if (!adminSection) return;

  const user = getCurrentUser();
  if (!user || user.role !== 'admin') {
    window.location.href = 'login.html?redirect=admin-bookings.html';
    return;
  }

  const logoutBtn = getElementByID('logoutBtn');
  if (logoutBtn) {
    logoutBtn.addEventListener('click', (e) => {
      e.preventDefault();
      clearCurrentUser();
      window.location.href = 'login.html';
    });
  }

  renderAvatar('adminAvatar', user.name || user.email);

  const bookings = getStoredBookings();
  const total = bookings.length;

  if (!total) {
    setHtml(
      adminSection,
      `
      <div class="card" style="padding:2.5rem;text-align:center;">
        <h3 style="font-family:var(--font-head);font-size:1.8rem;margin-bottom:0.75rem;">No booking requests yet</h3>
        <p style="color:var(--fg-muted);font-size:0.95rem;max-width:540px;margin:0 auto 1.5rem;">Booking requests will appear here once clients submit.</p>
        <a href="index.html" class="btn btn-outline">Back to site</a>
      </div>`
    );
    return;
  }

  const rows = bookings
    .map(
      (b) => `
    <tr>
      <td>${b.customerName || 'Guest'}</td>
      <td>${b.service}</td>
      <td>${b.date}</td>
      <td>${b.location}</td>
      <td>${b.userEmail || 'Guest'}</td>
      <td>${b.status}</td>
    </tr>`
    )
    .join('');

  setHtml(
    adminSection,
    `
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;margin-bottom:2rem;">
      <div>
        <p class="section-tag">Admin Dashboard</p>
        <h2 class="section-title">Booking Requests</h2>
      </div>
      <div style="text-align:right;">
        <div style="font-size:0.85rem;color:var(--fg-muted);">Total requests</div>
        <div style="font-size:2.5rem;color:var(--primary);font-family:var(--font-head);">${total}</div>
      </div>
    </div>
    <div class="card" style="overflow-x:auto;">
      <table style="width:100%;border-collapse:collapse;min-width:720px;">
        <thead>
          <tr style="text-align:left;border-bottom:1px solid var(--border);">
            <th style="padding:1rem 0.75rem;color:var(--fg-muted);font-size:0.75rem;text-transform:uppercase;letter-spacing:0.12em;">Client</th>
            <th style="padding:1rem 0.75rem;color:var(--fg-muted);font-size:0.75rem;text-transform:uppercase;letter-spacing:0.12em;">Service</th>
            <th style="padding:1rem 0.75rem;color:var(--fg-muted);font-size:0.75rem;text-transform:uppercase;letter-spacing:0.12em;">Date</th>
            <th style="padding:1rem 0.75rem;color:var(--fg-muted);font-size:0.75rem;text-transform:uppercase;letter-spacing:0.12em;">Location</th>
            <th style="padding:1rem 0.75rem;color:var(--fg-muted);font-size:0.75rem;text-transform:uppercase;letter-spacing:0.12em;">Email</th>
            <th style="padding:1rem 0.75rem;color:var(--fg-muted);font-size:0.75rem;text-transform:uppercase;letter-spacing:0.12em;">Status</th>
          </tr>
        </thead>
        <tbody>
          ${rows}
        </tbody>
      </table>
    </div>`
  );
}

// ─── APP INITIALIZATION ──────────────────────────────────────────────────────

/**
 * Initialize all application modules
 */
function initApp() {
  // Ensure demo users exist
  ensureDemoUsers();

  // Auth & Navigation
  renderAuthNav();
  setActiveNav();

  // Page-specific initialization
  initSiteSearch();
  initDashboardTabs();
  initContactForm();
  initBookingForm();
  initAuthForms();
  initClientProfileTab();
  initMyBookings();
  initAdminBookings();
  initAdminUsersTab();
  initAdminSettingsTab();

  // UI Components
  initMobileMenu();
  initLightbox();
  initGalleryFilter();
  initPasswordToggle();
  initScrollReveal();
}

// Start app when DOM is ready
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initApp);
} else {
  initApp();
}
