'use strict';

// ─── STORAGE & AUTH HELPERS ─────────────────────────────────────────────────
const diyvStorage = {
  userKey: 'diyv_user',
  usersKey: 'diyv_users',
  bookingsKey: 'diyv_bookings',
  packagesKey: 'diyv_packages',
  settingsKey: 'diyv_settings',
};

function getCurrentUser() {
  return JSON.parse(sessionStorage.getItem(diyvStorage.userKey) || 'null');
}

function setCurrentUser(user) {
  sessionStorage.setItem(diyvStorage.userKey, JSON.stringify(user));
}

function clearCurrentUser() {
  sessionStorage.removeItem(diyvStorage.userKey);
}

function getStoredUsers() {
  return JSON.parse(localStorage.getItem(diyvStorage.usersKey) || '{}');
}

function saveStoredUsers(users) {
  localStorage.setItem(diyvStorage.usersKey, JSON.stringify(users));
}

function ensureDemoUsers() {
  const users = getStoredUsers();
  if (!users['admin@diyv.com']) {
    users['admin@diyv.com'] = { name: 'Admin', email: 'admin@diyv.com', password: 'admin123', role: 'admin' };
  }
  if (!users['user@diyv.com']) {
    users['user@diyv.com'] = { name: 'Demo User', email: 'user@diyv.com', password: 'user123', role: 'user' };
  }
  saveStoredUsers(users);
  return users;
}

function getStoredBookings() {
  return JSON.parse(localStorage.getItem(diyvStorage.bookingsKey) || '[]');
}

function saveStoredBookings(bookings) {
  localStorage.setItem(diyvStorage.bookingsKey, JSON.stringify(bookings));
}

function addBooking(booking) {
  const bookings = getStoredBookings();
  bookings.unshift(booking);
  saveStoredBookings(bookings);
  return booking;
}

function getBookingsForUser(email) {
  if (!email) return [];
  return getStoredBookings().filter(b => b.userEmail === email);
}

function getQueryParam(name) {
  return new URLSearchParams(window.location.search).get(name);
}

function escapeHtml(value) {
  return String(value || '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function getAvatarText(name) {
  if (!name) return 'U';
  return name.trim().charAt(0).toUpperCase();
}

function renderAvatar(elementId, name) {
  const el = document.getElementById(elementId);
  if (!el) return;
  el.textContent = getAvatarText(name);
}

function buildMobileLinks(user) {
  const searchHtml = `
      <form class="mobile-search" id="mobileSearchForm">
        <input type="search" id="mobileSearchInput" placeholder="Search sessions or portfolio" aria-label="Search the site">
        <button type="submit" class="btn btn-sm btn-ghost">Go</button>
      </form>`;

  if (user) {
    const profileLink = user.role === 'admin' ? 'admin-bookings.html#adminUsersTab' : 'my-bookings.html#clientProfileTab';
    const profileLabel = user.role === 'admin' ? 'Admin Profile' : 'Profile';

    return `${searchHtml}
      <a href="index.html">Home</a>
      <a href="services.html">Services</a>
      <a href="booking.html">Book a Session</a>
      <a href="contact.html">Contact</a>
      <a href="${profileLink}">${profileLabel}</a>
      <a href="#" id="signOutBtnMobile">Sign out</a>
    `;
  }
  return `${searchHtml}
      <a href="index.html">Home</a>
      <a href="services.html">Services</a>
      <a href="booking.html">Book a Session</a>
      <a href="contact.html">Contact</a>
      <a href="login.html">Sign in</a>
      <a href="register.html">Create Account</a>
    `;
}

function updateFooterAccountLinks(user) {
  const footerLinks = document.getElementById('footerAccountLinks');
  if (!footerLinks) return;

  if (user) {
    const profileLink = user.role === 'admin' ? 'admin-bookings.html#adminUsersTab' : 'my-bookings.html#clientProfileTab';
    const profileLabel = user.role === 'admin' ? 'Admin Users' : 'Profile';
    const dashboardLink = user.role === 'admin' ? 'admin-bookings.html' : 'my-bookings.html';
    footerLinks.innerHTML = `
      <li><a href="${dashboardLink}">${user.role === 'admin' ? 'Admin Hub' : 'My Bookings'}</a></li>
      <li><a href="${profileLink}">${profileLabel}</a></li>
    `;
  } else {
    footerLinks.innerHTML = `
      <li><a href="my-bookings.html">My Bookings</a></li>
      <li><a href="login.html">Sign In</a></li>
      <li><a href="register.html">Create Account</a></li>
    `;
  }
}

function renderAuthNav() {
  const user = getCurrentUser();
  const navRight = document.querySelector('.nav-right');
  const mobileMenu = document.querySelector('.mobile-menu');

  const authLinks = user
    ? `<div class="avatar-wrap" style="position:relative;">
         <button class="user-avatar" aria-haspopup="true" aria-expanded="false" aria-controls="avatarDropdown">${getAvatarText(user.name || user.email)}</button>
         <ul class="avatar-dropdown-menu" role="menu" aria-label="Account menu">
           <li role="none"><a role="menuitem" href="${user.role === 'admin' ? 'admin-bookings.html#adminUsersTab' : 'my-bookings.html#clientProfileTab'}">Profile</a></li>
           <li role="none"><a role="menuitem" id="signOutBtn" href="#">Sign Out</a></li>
         </ul>
       </div>`
    : `<div class="nav-actions"><a href="login.html">Sign in</a><a href="register.html" class="btn btn-primary btn-sm">Sign up</a></div>`;

  if (navRight) {
    navRight.innerHTML = `${authLinks}`;
  }

  if (user) {
    renderAvatar('navAvatar', user.name || user.email);
  }

  if (mobileMenu) {
    mobileMenu.innerHTML = buildMobileLinks(user);
  }
  updateFooterAccountLinks(user);
  attachLogoutHandlers();
  initAvatarDropdowns();
}

function initAvatarDropdowns() {
  // Find all avatar containers and wire toggle behavior
  document.querySelectorAll('.avatar-wrap').forEach(wrap => {
    const btn = wrap.querySelector('.user-avatar');
    const menu = wrap.querySelector('.avatar-dropdown-menu');
    if (!btn || !menu) return;

    function setOpen(open) {
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      menu.setAttribute('aria-hidden', open ? 'false' : 'true');
      if (open) {
        // focus first menu item for keyboard users
        const first = menu.querySelector('a');
        if (first) first.focus();
      }
    }

    btn.addEventListener('click', e => {
      e.stopPropagation();
      const open = btn.getAttribute('aria-expanded') === 'true';
      document.querySelectorAll('.avatar-wrap .user-avatar').forEach(b => b.setAttribute('aria-expanded', 'false'));
      document.querySelectorAll('.avatar-dropdown-menu').forEach(m => m.setAttribute('aria-hidden', 'true'));
      setOpen(!open);
    });

    // Support keyboard activation
    btn.addEventListener('keydown', e => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        btn.click();
      }
      if (e.key === 'ArrowDown') {
        e.preventDefault();
        // open and focus first
        setOpen(true);
      }
    });

    // close when clicking a menu item
    menu.addEventListener('click', e => {
      if (e.target && e.target.matches('a')) {
        document.querySelectorAll('.avatar-wrap .user-avatar').forEach(b => b.setAttribute('aria-expanded', 'false'));
        document.querySelectorAll('.avatar-dropdown-menu').forEach(m => m.setAttribute('aria-hidden', 'true'));
      }
    });
  });

  // global handlers
  document.addEventListener('click', () => {
    document.querySelectorAll('.avatar-wrap .user-avatar').forEach(b => b.setAttribute('aria-expanded', 'false'));
  });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') document.querySelectorAll('.avatar-wrap .user-avatar').forEach(b => b.setAttribute('aria-expanded', 'false')); });
}

function attachLogoutHandlers() {
  document.querySelectorAll('#signOutBtn, #signOutBtnMobile, #logoutBtn, #logoutBtnMobile').forEach(btn => {
    btn.addEventListener('click', e => {
      e.preventDefault();
      clearCurrentUser();
      renderAuthNav();
      window.location.href = 'login.html';
    });
  });
}

function initSiteSearch() {
  const forms = Array.from(document.querySelectorAll('#siteSearchForm, #mobileSearchForm'));
  if (!forms.length) return;

  const currentQuery = getQueryParam('q');
  if (currentQuery) {
    forms.forEach(form => {
      const input = form.querySelector('input');
      if (input) input.value = currentQuery;
    });
  }

  forms.forEach(form => {
    const input = form.querySelector('input');
    if (!input) return;

    form.addEventListener('submit', e => {
      e.preventDefault();
      const query = input.value.trim();
      if (!query) {
        if (window.location.pathname.endsWith('gallery.html')) {
          searchGallery('');
          history.replaceState(null, '', 'gallery.html');
        } else {
          window.location.href = 'gallery.html';
        }
        return;
      }

      if (window.location.pathname.endsWith('gallery.html')) {
        searchGallery(query);
        history.replaceState(null, '', `gallery.html?q=${encodeURIComponent(query)}`);
      } else {
        window.location.href = `gallery.html?q=${encodeURIComponent(query)}`;
      }
    });
  });

  if (window.location.pathname.endsWith('gallery.html') && currentQuery) {
    searchGallery(currentQuery);
  }
}

function searchGallery(query) {
  const items = Array.from(document.querySelectorAll('.masonry-item'));
  if (!items.length) return;

  const normalized = query.trim().toLowerCase();
  let matches = 0;

  items.forEach(item => {
    const title = (item.dataset.title || '').toLowerCase();
    const category = (item.dataset.category || '').toLowerCase();
    const visible = !normalized || title.includes(normalized) || category.includes(normalized);
    item.style.display = visible ? '' : 'none';
    if (visible) matches += 1;
  });

  const emptyState = document.getElementById('gallerySearchEmpty');
  if (!matches) {
    if (!emptyState) {
      const message = document.createElement('div');
      message.id = 'gallerySearchEmpty';
      message.className = 'gallery-empty-state';
      message.innerHTML = `<p>No portfolio items matched your search. Try a broad term like "wedding" or "portrait."</p><a href="gallery.html" class="btn btn-outline btn-sm">Clear search</a>`;
      document.querySelector('.masonry')?.parentNode?.appendChild(message);
    }
  } else if (emptyState) {
    emptyState.remove();
  }
}

function setActiveNav() {
  const page = location.pathname.split('/').pop() || 'index.html';
  document.querySelectorAll('.nav-links a, .mobile-menu a').forEach(a => {
    const href = a.getAttribute('href') || '';
    if (href === page || (page === 'index.html' && href === '#')) {
      a.classList.add('active');
    }
  });
}

function getStoredPackages() {
  const saved = JSON.parse(localStorage.getItem(diyvStorage.packagesKey) || 'null');
  if (Array.isArray(saved) && saved.length) return saved;
  const defaults = [
    { id: 'wedding', title: 'Wedding Photography', price: '₱7,000', details: 'Capturing every precious moment of your wedding day, from the ceremony to the celebration, creating timeless memories you\'ll cherish forever.' },
    { id: 'family', title: 'Family Photography', price: '₱2,500', details: 'Preserving the love, connection, and special bonds shared among family members through beautiful and heartfelt portraits.' },
    { id: 'birthday', title: 'Birthday Photography', price: '₱2,500', details: 'Documenting the joy, excitement, and memorable moments of your birthday celebration with family and friends.' },
    { id: 'graduation', title: 'Graduation Photography', price: '₱2,500', details: 'Celebrating your academic achievement with professional portraits that mark this important milestone in your life.' },
    { id: 'baptism', title: 'Baptism Photography', price: '₱2,500', details: 'Capturing the meaningful and sacred moments of a baptism ceremony with care and attention to detail.' },
    { id: 'individual', title: 'Individual Portrait Photography', price: '₱2,500', details: 'Creating stunning portraits that showcase your personality, confidence, and unique style.' },
  ];
  localStorage.setItem(diyvStorage.packagesKey, JSON.stringify(defaults));
  return defaults;
}

function saveStoredPackages(packages) {
  localStorage.setItem(diyvStorage.packagesKey, JSON.stringify(packages));
}

function getAdminSettings() {
  return JSON.parse(localStorage.getItem(diyvStorage.settingsKey) || '{"notificationsEnabled":true,"autoConfirmBookings":false}');
}

function saveAdminSettings(settings) {
  localStorage.setItem(diyvStorage.settingsKey, JSON.stringify(settings));
}

function activateDashboardTab(tabId) {
  const targetTab = document.getElementById(tabId);
  if (!targetTab) return;
  const dashboardShell = targetTab.closest('.dashboard-shell');
  if (!dashboardShell) return;
  dashboardShell.querySelectorAll('.tab-btn').forEach(btn => {
    const isActive = btn.dataset.tab === tabId;
    btn.classList.toggle('active', isActive);
    btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
  });
  dashboardShell.querySelectorAll('.tab-panel').forEach(panel => {
    panel.classList.toggle('active', panel.id === tabId);
  });
}

function initDashboardTabs() {
  document.querySelectorAll('.dashboard-tabs').forEach(tabContainer => {
    tabContainer.addEventListener('click', event => {
      const button = event.target.closest('.tab-btn');
      if (!button) return;
      const tabId = button.dataset.tab;
      activateDashboardTab(tabId);
    });
  });

  if (location.hash) {
    activateDashboardTab(location.hash.replace('#', ''));
  }
}

function initClientProfileTab() {
  const profileTab = document.getElementById('clientProfileTab');
  if (!profileTab) return;

  const user = getCurrentUser();
  if (!user) {
    window.location.href = 'login.html?redirect=my-bookings.html#clientProfileTab';
    return;
  }

  const storedUsers = getStoredUsers();
  const account = storedUsers[user.email] || user;

  profileTab.innerHTML = `
    <div class="settings-card">
      <div style="display:flex;align-items:center;gap:1rem;margin-bottom:1.5rem;flex-wrap:wrap;">
        <span id="profileTabAvatar" class="avatar avatar-large" aria-hidden="true"></span>
        <div>
          <h3>Profile & account settings</h3>
          <p style="color:var(--fg-muted);margin-top:0.25rem;">Update your personal information, contact preferences, and account security.</p>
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
          <input type="tel" id="profilePhone" value="${escapeHtml(account.phone)}" placeholder="Optional">
        </div>
        <div class="form-group">
          <label class="form-label" for="profileBio">Photography notes</label>
          <textarea id="profileBio" rows="4" placeholder="Tell us what kind of sessions you love...">${escapeHtml(account.bio)}</textarea>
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

  const profileForm = document.getElementById('profileForm');
  renderAvatar('profileTabAvatar', account.name || account.email);
  if (!profileForm) return;

  profileForm.addEventListener('submit', e => {
    e.preventDefault();
    const users = getStoredUsers();
    const updatedName = document.getElementById('profileName').value.trim();
    const updatedPhone = document.getElementById('profilePhone').value.trim();
    const updatedBio = document.getElementById('profileBio').value.trim();
    const newPassword = document.getElementById('profilePassword').value;

    if (!updatedName) return;
    const savedUser = users[user.email] || {};
    savedUser.name = updatedName;
    savedUser.phone = updatedPhone;
    savedUser.bio = updatedBio;
    if (newPassword) savedUser.password = newPassword;
    users[user.email] = savedUser;
    saveStoredUsers(users);
    setCurrentUser({ ...savedUser, role: savedUser.role });

    const welcomeName = document.getElementById('welcomeName');
    if (welcomeName) {
      welcomeName.textContent = updatedName;
    }

    const successEl = document.getElementById('profileSuccess');
    if (successEl) {
      successEl.style.display = 'block';
      setTimeout(() => { successEl.style.display = 'none'; }, 5000);
    }
  });
}

function initAdminUsersTab() {
  const usersTab = document.getElementById('adminUsersTab');
  if (!usersTab) return;

  const user = getCurrentUser();
  if (!user || user.role !== 'admin') {
    window.location.href = 'login.html?redirect=admin-bookings.html#adminUsersTab';
    return;
  }

  const users = getStoredUsers();
  const rows = Object.values(users).map(account => {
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
  }).join('');

  usersTab.innerHTML = `
    <div class="settings-card">
      <h3>User accounts</h3>
      <p style="color:var(--fg-muted);margin-bottom:1.5rem;">Review all registered users and manage account roles from one place.</p>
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
      <p style="color:var(--fg-muted);font-size:0.9rem;margin-top:1rem;">Admin accounts cannot delete themselves from this panel.</p>
    </div>
  `;

  usersTab.querySelectorAll('button[data-action]').forEach(btn => {
    btn.addEventListener('click', () => {
      const action = btn.dataset.action;
      const email = btn.dataset.email;
      const storedUsers = getStoredUsers();
      if (!storedUsers[email]) return;

      if (action === 'delete-user') {
        delete storedUsers[email];
      }
      if (action === 'toggle-role') {
        storedUsers[email].role = storedUsers[email].role === 'admin' ? 'user' : 'admin';
      }
      saveStoredUsers(storedUsers);
      initAdminUsersTab();
    });
  });
}

function initAdminSettingsTab() {
  const settingsTab = document.getElementById('adminSettingsTab');
  if (!settingsTab) return;

  const user = getCurrentUser();
  if (!user || user.role !== 'admin') {
    window.location.href = 'login.html?redirect=admin-bookings.html#adminSettingsTab';
    return;
  }

  const packages = getStoredPackages();
  const settings = getAdminSettings();

  const packageRows = packages.map(pkg => `
    <tr>
      <td>${pkg.title}</td>
      <td>${pkg.price}</td>
      <td>${pkg.details}</td>
      <td><button class="action-btn reject" data-action="remove-package" data-id="${pkg.id}">Remove</button></td>
    </tr>`).join('');

  settingsTab.innerHTML = `
    <div class="settings-card">
      <h3>System settings</h3>
      <p style="color:var(--fg-muted);margin-bottom:1.5rem;">Manage pricing packages and booking workflow rules for the site.</p>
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
        <label class="theme-toggle"><input type="checkbox" id="notificationsEnabled" ${settings.notificationsEnabled ? 'checked' : ''}> Enable booking request email alerts</label>
        <label class="theme-toggle"><input type="checkbox" id="autoConfirmBookings" ${settings.autoConfirmBookings ? 'checked' : ''}> Auto-confirm bookings after approval</label>
      </div>
    </div>
  `;

  settingsTab.querySelectorAll('button[data-action="remove-package"]').forEach(btn => {
    btn.addEventListener('click', () => {
      const packageId = btn.dataset.id;
      const nextPackages = packages.filter(pkg => pkg.id !== packageId);
      saveStoredPackages(nextPackages);
      initAdminSettingsTab();
    });
  });

  const packageForm = document.getElementById('packageForm');
  if (packageForm) {
    packageForm.addEventListener('submit', e => {
      e.preventDefault();
      const title = document.getElementById('packageTitle').value.trim();
      const price = document.getElementById('packagePrice').value.trim();
      const details = document.getElementById('packageDetails').value.trim();
      if (!title || !price || !details) return;
      packages.push({ id: `${title.toLowerCase().replace(/\s+/g, '-')}-${Date.now()}`, title, price, details });
      saveStoredPackages(packages);
      initAdminSettingsTab();
    });
  }

  document.getElementById('notificationsEnabled')?.addEventListener('change', event => {
    settings.notificationsEnabled = event.target.checked;
    saveAdminSettings(settings);
  });
  document.getElementById('autoConfirmBookings')?.addEventListener('change', event => {
    settings.autoConfirmBookings = event.target.checked;
    saveAdminSettings(settings);
  });
}

(function initApp() {
  ensureDemoUsers();
  renderAuthNav();
  initSiteSearch();
  setActiveNav();
  initDashboardTabs();
  initClientProfileTab();
  initAdminUsersTab();
  initAdminSettingsTab();
})();

// ─── MOBILE MENU ─────────────────────────────────────────────────────────────
(function initMobileMenu() {
  const hamburger = document.querySelector('.hamburger');
  const mobileMenu = document.querySelector('.mobile-menu');
  if (!hamburger || !mobileMenu) return;

  const setMobileMenuState = open => {
    mobileMenu.classList.toggle('open', open);
    hamburger.classList.toggle('open', open);
    hamburger.setAttribute('aria-expanded', open ? 'true' : 'false');
  };

  hamburger.addEventListener('click', () => {
    setMobileMenuState(!mobileMenu.classList.contains('open'));
  });

  document.addEventListener('click', e => {
    if (!hamburger.contains(e.target) && !mobileMenu.contains(e.target)) {
      setMobileMenuState(false);
    }
  });
})();

// ─── LIGHTBOX ─────────────────────────────────────────────────────────────────
(function initLightbox() {
  const lightbox = document.getElementById('lightbox');
  if (!lightbox) return;

  const imgEl = lightbox.querySelector('.lightbox-img');
  const captionTitle = lightbox.querySelector('.lb-title');
  const captionCat = lightbox.querySelector('.lb-cat');
  const closeBtn = lightbox.querySelector('.lightbox-close');
  const prevBtn = lightbox.querySelector('.lightbox-prev');
  const nextBtn = lightbox.querySelector('.lightbox-next');

  const items = Array.from(document.querySelectorAll('.masonry-item[data-src]'));
  let currentIndex = 0;

  function open(index) {
    if (index < 0 || index >= items.length) return;
    currentIndex = index;
    const item = items[index];
    imgEl.src = item.dataset.src;
    if (captionTitle) captionTitle.textContent = item.dataset.title || '';
    if (captionCat) captionCat.textContent = item.dataset.category || '';
    lightbox.classList.add('open');
    document.body.style.overflow = 'hidden';
  }

  function close() {
    lightbox.classList.remove('open');
    document.body.style.overflow = '';
    imgEl.src = '';
  }

  items.forEach((item, i) => {
    item.addEventListener('click', () => open(i));
  });

  closeBtn && closeBtn.addEventListener('click', close);
  prevBtn && prevBtn.addEventListener('click', () => open(currentIndex - 1));
  nextBtn && nextBtn.addEventListener('click', () => open(currentIndex + 1));

  lightbox.addEventListener('click', e => { if (e.target === lightbox) close(); });

  document.addEventListener('keydown', e => {
    if (!lightbox.classList.contains('open')) return;
    if (e.key === 'Escape') close();
    if (e.key === 'ArrowLeft') open(currentIndex - 1);
    if (e.key === 'ArrowRight') open(currentIndex + 1);
  });
})();

// ─── GALLERY FILTER ─────────────────────────────────────────────────────────
(function initGalleryFilter() {
  const filterBtns = document.querySelectorAll('.filter-btn');
  const items = document.querySelectorAll('.masonry-item');
  if (!filterBtns.length) return;

  filterBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      filterBtns.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      const cat = btn.dataset.filter;
      items.forEach(item => {
        if (cat === 'all' || item.dataset.category === cat) {
          item.style.display = '';
        } else {
          item.style.display = 'none';
        }
      });
    });
  });
})();

// ─── PASSWORD TOGGLE ─────────────────────────────────────────────────────────
(function initPasswordToggle() {
  document.querySelectorAll('.toggle-password').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = btn.closest('.input-icon').querySelector('input');
      if (!input) return;
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.innerHTML = show
        ? `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>`
        : `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>`;
    });
  });
})();

// ─── BOOKING FORM ─────────────────────────────────────────────────────────────
(function initBookingForm() {
  const form = document.getElementById('bookingForm');
  if (!form) return;

  const user = getCurrentUser();
  const nameField = form.querySelector('#b_name');
  const emailField = form.querySelector('#b_email');
  const serviceField = form.querySelector('#b_service');
  const dateField = form.querySelector('#b_date');
  const availabilityMessage = form.querySelector('#bookingAvailabilityMessage');

  const getBookedDates = () => new Set(
    getStoredBookings()
      .filter(booking => booking.status !== 'cancelled' && booking.date)
      .map(booking => booking.date)
  );
  const today = new Date();
  const todayString = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;

  if (dateField) {
    dateField.min = todayString;
    dateField.addEventListener('change', () => {
      if (!dateField.value) return;
      if (getBookedDates().has(dateField.value)) {
        if (availabilityMessage) {
          availabilityMessage.textContent = 'That date is already booked. Please choose another date.';
          availabilityMessage.classList.add('is-unavailable');
        }
        window.alert('Sorry, that date is already booked. Please choose another date.');
        dateField.value = '';
        dateField.focus();
        return;
      }
      if (availabilityMessage) {
        availabilityMessage.textContent = 'This date is available. You can continue with your request.';
        availabilityMessage.classList.remove('is-unavailable');
      }
    });
  }

  if (user) {
    if (nameField) nameField.value = user.name || '';
    if (emailField) emailField.value = user.email || '';
  }

  const serviceParam = getQueryParam('service');
  if (serviceParam && serviceField) {
    const option = Array.from(serviceField.options).find(o => o.value === serviceParam);
    if (option) option.selected = true;
  }

  form.addEventListener('submit', async e => {
    e.preventDefault();
    let valid = true;

    form.querySelectorAll('[required]').forEach(field => {
      const group = field.closest('.form-group');
      if (!field.value.trim()) {
        group && group.classList.add('field-invalid');
        valid = false;
      } else {
        group && group.classList.remove('field-invalid');
      }
    });

    const emailFieldValidation = form.querySelector('[type="email"]');
    if (emailFieldValidation && emailFieldValidation.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailFieldValidation.value)) {
      emailFieldValidation.closest('.form-group') && emailFieldValidation.closest('.form-group').classList.add('field-invalid');
      valid = false;
    }

    if (!valid) return;

    if (dateField && dateField.value < todayString) {
      if (availabilityMessage) {
        availabilityMessage.textContent = 'Please choose today or a future date.';
        availabilityMessage.classList.add('is-unavailable');
      }
      dateField.focus();
      return;
    }
    if (dateField && getBookedDates().has(dateField.value)) {
      if (availabilityMessage) {
        availabilityMessage.textContent = 'That date is already booked. Please choose another date.';
        availabilityMessage.classList.add('is-unavailable');
      }
      window.alert('Sorry, that date has just been booked. Please choose another date.');
      dateField.value = '';
      dateField.focus();
      return;
    }

    const btn = form.querySelector('[type="submit"]');
    const origText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = `<span class="spinner"></span> Submitting…`;

    await new Promise(r => setTimeout(r, 1200));

    if (dateField && getBookedDates().has(dateField.value)) {
      if (availabilityMessage) {
        availabilityMessage.textContent = 'That date was just booked. Please choose another date.';
        availabilityMessage.classList.add('is-unavailable');
      }
      btn.disabled = false;
      btn.innerHTML = origText;
      window.alert('Sorry, that date was just booked. Please choose another date.');
      dateField.value = '';
      dateField.focus();
      return;
    }

    const booking = {
      id: Date.now(),
      userEmail: user ? user.email : emailField.value.trim(),
      customerName: nameField ? nameField.value.trim() : '',
      phone: form.querySelector('#b_phone')?.value.trim() || '',
      service: serviceField ? serviceField.options[serviceField.selectedIndex]?.text || '' : '',
      date: dateField ? dateField.value : '',
      location: form.querySelector('#b_location')?.value.trim() || '',
      vision: form.querySelector('#b_vision')?.value.trim() || '',
      status: 'pending',
      createdAt: new Date().toISOString(),
    };
    addBooking(booking);

    const successHtml = `
      <div style="text-align:center;padding:3rem 2rem;">
        <div style="font-size:2.5rem;color:var(--primary);margin-bottom:1rem;">✓</div>
        <h3 style="font-family:var(--font-head);font-size:1.8rem;margin-bottom:0.75rem;">Request Received</h3>
        <p style="color:var(--fg-muted);font-size:0.95rem;max-width:440px;margin:0 auto 2rem;line-height:1.7;">
          Thank you for your booking request. I\'ll review your details and follow up within 24 hours.
          ${user ? 'Your request has also been saved to your account.' : 'Your request has been saved. Create an account to manage bookings and see updates in one place.'}
        </p>
        <div style="display:flex;justify-content:center;gap:1rem;flex-wrap:wrap;">
          <a href="index.html" class="btn btn-outline">Back to Home</a>
          ${user ? '<a href="my-bookings.html" class="btn btn-primary">View My Bookings</a>' : '<a href="login.html" class="btn btn-primary">Sign in</a>'}
        </div>
      </div>`;

    form.closest('.card').innerHTML = successHtml;
  });
})();

// ─── AUTH FORMS ─────────────────────────────────────────────────────────────
(function initAuthForms() {
  const loginForm = document.getElementById('loginForm');
  const registerForm = document.getElementById('registerForm');

  if (loginForm) {
    loginForm.addEventListener('submit', async e => {
      e.preventDefault();
      const email = loginForm.querySelector('#email').value.trim().toLowerCase();
      const password = loginForm.querySelector('#password').value;
      const errEl = document.getElementById('loginError');
      errEl.style.display = 'none';

      if (!email || !password) {
        errEl.textContent = 'Please fill in all fields.';
        errEl.style.display = 'block';
        return;
      }

      const btn = loginForm.querySelector('[type="submit"]');
      btn.disabled = true;
      btn.innerHTML = `<span class="spinner spinner-light"></span> Signing in…`;

      await new Promise(r => setTimeout(r, 800));

      const users = ensureDemoUsers();
      const account = users[email];

      if (account && account.password === password) {
        setCurrentUser({ name: account.name, email: account.email, role: account.role });
        window.location.href = account.role === 'admin' ? 'admin-bookings.html' : 'my-bookings.html';
      } else {
        errEl.textContent = 'Invalid email or password.';
        errEl.style.display = 'block';
        btn.disabled = false;
        btn.innerHTML = 'Sign In';
      }
    });
  }

  if (registerForm) {
    registerForm.addEventListener('submit', async e => {
      e.preventDefault();
      const errEl = document.getElementById('registerError');
      errEl.style.display = 'none';
      let valid = true;

      registerForm.querySelectorAll('[required]').forEach(f => {
        const g = f.closest('.form-group');
        if (!f.value.trim()) {
          g && g.classList.add('field-invalid');
          valid = false;
        } else {
          g && g.classList.remove('field-invalid');
        }
      });

      const pwd = registerForm.querySelector('#password').value;
      const email = registerForm.querySelector('#email').value.trim().toLowerCase();
      if (pwd && pwd.length < 6) {
        registerForm.querySelector('#password').closest('.form-group').classList.add('field-invalid');
        errEl.textContent = 'Password must be at least 6 characters.';
        errEl.style.display = 'block';
        return;
      }
      if (!valid) return;

      const users = ensureDemoUsers();
      if (users[email]) {
        errEl.textContent = 'An account already exists with that email.';
        errEl.style.display = 'block';
        return;
      }

      const btn = registerForm.querySelector('[type="submit"]');
      btn.disabled = true;
      btn.innerHTML = `<span class="spinner spinner-light"></span> Creating account…`;
      await new Promise(r => setTimeout(r, 800));

      const name = registerForm.querySelector('#name').value.trim();
      users[email] = { name, email, password: pwd, role: 'user' };
      saveStoredUsers(users);
      setCurrentUser({ name, email, role: 'user' });
      window.location.href = 'my-bookings.html';
    });
  }

  document.querySelectorAll('.demo-fill').forEach(el => {
    el.addEventListener('click', () => {
      const emailInp = document.querySelector('#email');
      const pwdInp = document.querySelector('#password');
      if (emailInp) emailInp.value = el.dataset.email;
      if (pwdInp) pwdInp.value = el.dataset.pwd;
    });
  });
})();

// ─── MY BOOKINGS (CLIENT SIDE DEMO) ─────────────────────────────────────────
(function initMyBookings() {
  const container = document.getElementById('myBookings');
  if (!container) return;

  const user = getCurrentUser();
  if (!user) {
    window.location.href = 'login.html?redirect=my-bookings.html';
    return;
  }

  const nameEl = document.getElementById('welcomeName');
  if (nameEl) nameEl.textContent = user.name || user.email;
  renderAvatar('clientAvatar', user.name || user.email);

  const logoutBtn = document.getElementById('logoutBtn');
  if (logoutBtn) {
    logoutBtn.addEventListener('click', e => {
      e.preventDefault();
      clearCurrentUser();
      window.location.href = 'login.html';
    });
  }

  const bookings = getBookingsForUser(user.email);
  if (!bookings.length) {
    container.innerHTML = `
      <div style="text-align:center;padding:4rem 2rem;color:var(--fg-muted);">
        <div style="font-size:3rem;margin-bottom:1rem;opacity:0.3;">📷</div>
        <h3 style="font-family:var(--font-head);font-size:1.5rem;color:var(--fg);margin-bottom:0.5rem;">No bookings yet</h3>
        <p style="font-size:0.9rem;max-width:460px;margin:0 auto 1.5rem;">Book a session and your request will appear here in one place for easy review.</p>
        <a href="booking.html" class="btn btn-primary btn-sm">Book a Session</a>
      </div>`;
    return;
  }

  const statusColors = { confirmed: '#4ade80', pending: 'var(--primary)', cancelled: '#f87171' };
  container.innerHTML = bookings.map(b => `
    <div class="card" style="padding:1.5rem;margin-bottom:1rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;">
      <div>
        <div style="font-size:0.7rem;text-transform:uppercase;letter-spacing:.1em;color:var(--fg-muted);margin-bottom:.3rem;">${b.date}</div>
        <div style="font-family:var(--font-head);font-size:1.1rem;margin-bottom:.25rem;">${b.service}</div>
        <div style="font-size:.85rem;color:var(--fg-muted);">${b.location}</div>
        ${b.phone ? `<div style="font-size:.85rem;color:var(--fg-muted);margin-top:.35rem;">${b.phone}</div>` : ''}
        ${b.vision ? `<div style="font-size:.8rem;color:var(--fg-muted);margin-top:.75rem;font-style:italic;">"${b.vision}"</div>` : ''}
      </div>
      <span style="font-size:.7rem;text-transform:uppercase;letter-spacing:.1em;padding:.35rem .85rem;border:1px solid;color:${statusColors[b.status]};border-color:${statusColors[b.status]};">${b.status}</span>
    </div>`).join('');
})();

// ─── ADMIN BOOKINGS ──────────────────────────────────────────────────────────
(function initAdminBookings() {
  const adminSection = document.getElementById('adminBookings');
  if (!adminSection) return;

  const user = getCurrentUser();
  if (!user || user.role !== 'admin') {
    window.location.href = 'login.html?redirect=admin-bookings.html';
    return;
  }

  const logoutBtn = document.getElementById('logoutBtn');
  if (logoutBtn) {
    logoutBtn.addEventListener('click', e => {
      e.preventDefault();
      clearCurrentUser();
      window.location.href = 'login.html';
    });
  }

  renderAvatar('adminAvatar', user.name || user.email);
  let displayedMonth = new Date();
  let selectedDate = '';

  const renderAdminBookings = () => {
    const bookings = getStoredBookings();
    const bookingsByDate = new Map();
    bookings.forEach(booking => {
      if (!booking.date || booking.status === 'cancelled') return;
      if (!bookingsByDate.has(booking.date)) bookingsByDate.set(booking.date, []);
      bookingsByDate.get(booking.date).push(booking);
    });

    if (!selectedDate) {
      selectedDate = [...bookingsByDate.keys()]
        .filter(date => date.startsWith(`${displayedMonth.getFullYear()}-${String(displayedMonth.getMonth() + 1).padStart(2, '0')}`))
        .sort()[0] || '';
    }

    const firstWeekday = new Date(displayedMonth.getFullYear(), displayedMonth.getMonth(), 1).getDay();
    const daysInMonth = new Date(displayedMonth.getFullYear(), displayedMonth.getMonth() + 1, 0).getDate();
    const monthKey = `${displayedMonth.getFullYear()}-${String(displayedMonth.getMonth() + 1).padStart(2, '0')}`;
    const weekdays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']
      .map(day => `<span class="booking-calendar-weekday">${day}</span>`).join('');
    const blanks = Array.from({ length: firstWeekday }, () => '<span class="booking-calendar-blank" aria-hidden="true"></span>').join('');
    const dayButtons = Array.from({ length: daysInMonth }, (_, index) => {
      const day = index + 1;
      const date = `${monthKey}-${String(day).padStart(2, '0')}`;
      const dayBookings = bookingsByDate.get(date) || [];
      const names = dayBookings.map(booking => booking.customerName || booking.userEmail || 'Guest').join(', ');
      const label = dayBookings.length ? `${date}, booked by ${names}` : date;
      return `<button type="button" class="booking-calendar-day${dayBookings.length ? ' has-bookings' : ''}${selectedDate === date ? ' selected' : ''}" data-calendar-date="${date}" aria-label="${escapeHtml(label)}" aria-pressed="${selectedDate === date}"><span>${day}</span>${dayBookings.length ? `<small>${dayBookings.length} booking${dayBookings.length === 1 ? '' : 's'}</small>` : ''}</button>`;
    }).join('');

    const selectedBookings = bookingsByDate.get(selectedDate) || [];
    const selectedDetails = selectedBookings.length
      ? selectedBookings.map(booking => `
        <article class="booking-calendar-client">
          <strong>${escapeHtml(booking.customerName || 'Guest')}</strong>
          <span>${escapeHtml(booking.userEmail || 'No email')}</span>
          <span>${escapeHtml(booking.service || 'Session')} · ${escapeHtml(booking.location || 'Location not provided')}</span>
          <span>Status: ${escapeHtml(booking.status || 'pending')}</span>
        </article>`).join('')
      : '<p class="booking-calendar-empty">No bookings for this date. Select a highlighted date to see client details.</p>';

    const rows = bookings.map(booking => `
      <tr>
        <td>${escapeHtml(booking.customerName || 'Guest')}</td>
        <td>${escapeHtml(booking.service || '—')}</td>
        <td>${escapeHtml(booking.date || '—')}</td>
        <td>${escapeHtml(booking.location || '—')}</td>
        <td>${escapeHtml(booking.userEmail || 'Guest')}</td>
        <td>${escapeHtml(booking.status || 'pending')}</td>
      </tr>`).join('');

    const table = bookings.length ? `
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
          <tbody>${rows}</tbody>
        </table>
      </div>` : `
      <div class="card booking-calendar-empty">
        <p>No booking requests yet. New booking requests will appear here.</p>
      </div>`;

    adminSection.innerHTML = `
      <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;margin-bottom:2rem;">
        <div>
          <p class="section-tag">Admin Dashboard</p>
          <h2 class="section-title">Booking Requests</h2>
        </div>
        <div style="text-align:right;">
          <div style="font-size:0.85rem;color:var(--fg-muted);">Total requests</div>
          <div style="font-size:2.5rem;color:var(--primary);font-family:var(--font-head);">${bookings.length}</div>
        </div>
      </div>
      <section class="booking-calendar card" aria-labelledby="bookingCalendarTitle">
        <div class="booking-calendar-header">
          <h3 id="bookingCalendarTitle">Booking calendar</h3>
          <div class="booking-calendar-controls">
            <button type="button" class="btn btn-outline btn-sm" data-calendar-move="-1" aria-label="Previous month">Previous</button>
            <strong>${displayedMonth.toLocaleDateString(undefined, { month: 'long', year: 'numeric' })}</strong>
            <button type="button" class="btn btn-outline btn-sm" data-calendar-move="1" aria-label="Next month">Next</button>
          </div>
        </div>
        <p class="booking-calendar-legend"><span aria-hidden="true"></span> Booked dates</p>
        <div class="booking-calendar-layout">
          <div class="booking-calendar-grid" role="group" aria-label="Select a date to view bookings">${weekdays}${blanks}${dayButtons}</div>
          <aside class="booking-calendar-details" aria-live="polite">
            <h4>${selectedDate ? `Bookings for ${escapeHtml(selectedDate)}` : 'Bookings for selected date'}</h4>
            ${selectedDetails}
          </aside>
        </div>
      </section>
      <h3 class="booking-list-title">All booking requests</h3>
      ${table}`;

    adminSection.querySelectorAll('[data-calendar-move]').forEach(button => {
      button.addEventListener('click', () => {
        displayedMonth.setMonth(displayedMonth.getMonth() + Number(button.dataset.calendarMove));
        selectedDate = '';
        renderAdminBookings();
      });
    });
    adminSection.querySelectorAll('[data-calendar-date]').forEach(button => {
      button.addEventListener('click', () => {
        selectedDate = button.dataset.calendarDate;
        renderAdminBookings();
      });
    });
  };

  renderAdminBookings();
  window.addEventListener('storage', event => {
    if (event.key === diyvStorage.bookingsKey) renderAdminBookings();
  });
})();

// ─── SCROLL FADE-IN ─────────────────────────────────────────────────────────
(function initScrollReveal() {
  const els = document.querySelectorAll('.reveal');
  if (!els.length) return;
  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.style.opacity = '1';
        entry.target.style.transform = 'translateY(0)';
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.1 });
  els.forEach(el => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(20px)';
    el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
    observer.observe(el);
  });
})();



// ─── HOMEPAGE FEATURED PHOTO CAROUSEL ───────────────────────────────────────
(function initFeaturedPhotoCarousel() {
  const carousel = document.getElementById('featuredCarousel');
  if (!carousel) return;

  const slides = Array.from(carousel.querySelectorAll('.carousel-slide'));
  const dots = Array.from(carousel.querySelectorAll('.carousel-dot'));
  const prevButton = carousel.querySelector('.carousel-prev');
  const nextButton = carousel.querySelector('.carousel-next');
  if (!slides.length || !prevButton || !nextButton) return;

  let currentIndex = 0;
  let timerId = null;
  const intervalMs = 3000;
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function showSlide(index) {
    currentIndex = (index + slides.length) % slides.length;
    slides.forEach((slide, i) => {
      const active = i === currentIndex;
      slide.classList.toggle('active', active);
      slide.setAttribute('aria-hidden', String(!active));
    });
    dots.forEach((dot, i) => {
      const active = i === currentIndex;
      dot.classList.toggle('active', active);
      if (active) dot.setAttribute('aria-current', 'true');
      else dot.removeAttribute('aria-current');
    });
  }

  function stopAutoSlide() {
    if (timerId !== null) {
      window.clearInterval(timerId);
      timerId = null;
    }
  }

  function startAutoSlide() {
    stopAutoSlide();
    if (reducedMotion || document.hidden) return;
    timerId = window.setInterval(() => showSlide(currentIndex + 1), intervalMs);
  }

  nextButton.addEventListener('click', () => {
    showSlide(currentIndex + 1);
    startAutoSlide();
  });
  prevButton.addEventListener('click', () => {
    showSlide(currentIndex - 1);
    startAutoSlide();
  });
  dots.forEach((dot, index) => {
    dot.addEventListener('click', () => {
      showSlide(index);
      startAutoSlide();
    });
  });

  carousel.addEventListener('mouseenter', stopAutoSlide);
  carousel.addEventListener('mouseleave', startAutoSlide);
  carousel.addEventListener('focusin', stopAutoSlide);
  carousel.addEventListener('focusout', event => {
    if (!carousel.contains(event.relatedTarget)) startAutoSlide();
  });
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) stopAutoSlide();
    else startAutoSlide();
  });

  showSlide(0);
  startAutoSlide();
})();
