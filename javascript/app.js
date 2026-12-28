'use strict';

const authUser = window.DIYV_AUTH || null;
const themeColorProperties = {
  bg: '--bg',
  'bg-card': '--bg-card',
  fg: '--fg',
  'fg-muted': '--fg-muted',
  primary: '--primary',
  'primary-dark': '--primary-dark',
  'primary-ink': '--primary-ink',
  border: '--border',
};
const themeColorStoragePrefix = 'diyv-theme-color-';
const themeColorPattern = /^#[\da-f]{6}$/i;

function colorToHex(color) {
  const hexColor = color.match(/^#[\da-f]{6}$/i);
  if (hexColor) return color;

  const rgbColor = color.match(/^rgba?\((\d+),\s*(\d+),\s*(\d+)/i);
  if (rgbColor) {
    return `#${rgbColor.slice(1, 4).map(channel => Number(channel).toString(16).padStart(2, '0')).join('')}`;
  }

  const hslColor = color.match(/^hsla?\(\s*([\d.]+)(?:deg)?\s*,\s*([\d.]+)%\s*,\s*([\d.]+)%/i);
  if (!hslColor) return null;

  const hue = ((Number(hslColor[1]) % 360) + 360) % 360;
  const saturation = Number(hslColor[2]) / 100;
  const lightness = Number(hslColor[3]) / 100;
  const chroma = (1 - Math.abs(2 * lightness - 1)) * saturation;
  const second = chroma * (1 - Math.abs((hue / 60) % 2 - 1));
  const rgb = hue < 60 ? [chroma, second, 0]
    : hue < 120 ? [second, chroma, 0]
      : hue < 180 ? [0, chroma, second]
        : hue < 240 ? [0, second, chroma]
          : hue < 300 ? [second, 0, chroma]
            : [chroma, 0, second];
  const offset = lightness - chroma / 2;
  return `#${rgb.map(channel => Math.round((channel + offset) * 255).toString(16).padStart(2, '0')).join('')}`;
}

function initializeThemeColors() {
  const root = document.documentElement;
  const defaults = {};

  Object.entries(themeColorProperties).forEach(([name, property]) => {
    const defaultColor = colorToHex(getComputedStyle(root).getPropertyValue(property).trim());
    if (!defaultColor) return;
    defaults[name] = defaultColor;

    const savedColor = localStorage.getItem(`${themeColorStoragePrefix}${name}`);
    if (themeColorPattern.test(savedColor || '')) {
      root.style.setProperty(property, savedColor);
    }
  });

  document.querySelectorAll('[data-theme-color]').forEach(input => {
    const name = input.dataset.themeColor;
    const property = themeColorProperties[name];
    if (!property || !defaults[name]) return;

    input.value = colorToHex(getComputedStyle(root).getPropertyValue(property).trim()) || defaults[name];
    input.addEventListener('input', () => {
      const color = input.value.toLowerCase();
      if (!themeColorPattern.test(color)) return;

      root.style.setProperty(property, color);
      localStorage.setItem(`${themeColorStoragePrefix}${name}`, color);
      const status = document.getElementById('themeColorStatus');
      if (status) status.textContent = 'Color saved in this browser.';
    });
  });

  const resetButton = document.querySelector('[data-theme-reset]');
  if (resetButton) {
    resetButton.addEventListener('click', () => {
      Object.entries(themeColorProperties).forEach(([name, property]) => {
        if (!defaults[name]) return;
        localStorage.removeItem(`${themeColorStoragePrefix}${name}`);
        root.style.setProperty(property, defaults[name]);
        const input = document.querySelector(`[data-theme-color="${name}"]`);
        if (input) input.value = defaults[name];
      });

      const status = document.getElementById('themeColorStatus');
      if (status) status.textContent = 'Colors reset to defaults.';
    });
  }
}

function firstInitial(name) {
  const initial = String(name || 'U').trim().charAt(0).toUpperCase() || 'U';
  return initial.replace(/[&<>"']/g, character => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;',
  })[character]);
}

function renderAccountNavigation() {
  if (!authUser) return;

  const isAdmin = authUser.role === 'admin';
  const dashboard = isAdmin ? 'admin-bookings.php' : 'my-bookings.php';
  const profile = isAdmin ? `${dashboard}#adminUsersTab` : `${dashboard}#clientProfileTab`;
  const navRight = document.getElementById('navRight');
  if (navRight) {
    navRight.innerHTML = `<div class="avatar-wrap"><button class="user-avatar" aria-expanded="false" aria-label="Account menu">${firstInitial(authUser.name)}</button><ul class="avatar-dropdown-menu" aria-hidden="true"><li><a href="${profile}">Profile</a></li><li><a href="logout.php">Sign out</a></li></ul></div>`;
  }

  const mobileMenu = document.getElementById('mobileMenu');
  if (mobileMenu) {
    mobileMenu.innerHTML = `<a href="index.php">Home</a><a href="services.php">Services</a><a href="booking.php">Book a Session</a><a href="contact.php">Contact</a><a href="${dashboard}">${isAdmin ? 'Admin Dashboard' : 'My Bookings'}</a><a href="logout.php">Sign out</a>`;
  }

  document.querySelectorAll('#footerAccountLinks').forEach(links => {
    links.innerHTML = `<li><a href="${dashboard}">${isAdmin ? 'Admin Dashboard' : 'My Bookings'}</a></li><li><a href="logout.php">Sign out</a></li>`;
  });
}

function initializeNavigation() {
  const toggle = document.getElementById('mobileMenuToggle');
  const menu = document.getElementById('mobileMenu');
  if (toggle && menu) {
    toggle.addEventListener('click', () => {
      const open = toggle.getAttribute('aria-expanded') !== 'true';
      toggle.setAttribute('aria-expanded', String(open));
      menu.classList.toggle('open', open);
    });
  }

  document.addEventListener('click', event => {
    const wrap = event.target.closest('.avatar-wrap');
    document.querySelectorAll('.avatar-wrap').forEach(item => {
      const button = item.querySelector('.user-avatar');
      const list = item.querySelector('.avatar-dropdown-menu');
      const open = item === wrap && button.getAttribute('aria-expanded') !== 'true';
      button.setAttribute('aria-expanded', String(open));
      list.setAttribute('aria-hidden', String(!open));
    });
  });

  document.querySelectorAll('.toggle-password').forEach(button => {
    button.addEventListener('click', () => {
      const input = button.closest('.input-icon').querySelector('input');
      input.type = input.type === 'password' ? 'text' : 'password';
    });
  });
}

function initializeDashboardTabs() {
  document.querySelectorAll('.dashboard-tabs').forEach(tabs => {
    tabs.addEventListener('click', event => {
      const button = event.target.closest('[data-tab]');
      if (!button) return;
      const shell = tabs.closest('.dashboard-shell');
      shell.querySelectorAll('.tab-btn').forEach(item => {
        const selected = item === button;
        item.classList.toggle('active', selected);
        item.setAttribute('aria-selected', String(selected));
      });
      shell.querySelectorAll('.tab-panel').forEach(panel => {
        panel.classList.toggle('active', panel.id === button.dataset.tab);
      });
    });
  });

  document.querySelectorAll('[data-tab-link]').forEach(button => {
    button.addEventListener('click', () => {
      const target = document.querySelector(`.tab-btn[data-tab="${CSS.escape(button.dataset.tabLink)}"]`);
      if (target) target.click();
    });
  });
  if (location.hash) {
    const target = document.querySelector(`.tab-btn[data-tab="${CSS.escape(location.hash.slice(1))}"]`);
    if (target) target.click();
  }
}

function initializeBookingReportPrint() {
  document.querySelectorAll('[data-print-report]').forEach(button => {
    button.addEventListener('click', () => window.print());
  });
}

function initializeBookingAvailability() {
  const dateInput = document.getElementById('b_date');
  const calendar = document.getElementById('bookingCalendar');
  const dateControl = document.querySelector('.booking-date-control');
  const datePickerToggle = document.getElementById('bookingDatePickerToggle');
  const dateDisplay = document.getElementById('bookingDateDisplay');
  const message = document.getElementById('bookingAvailabilityMessage');
  const daysContainer = document.getElementById('bookingCalendarDays');
  const monthHeading = document.getElementById('bookingCalendarMonth');
  const previousButton = document.getElementById('bookingCalendarPrevious');
  const nextButton = document.getElementById('bookingCalendarNext');
  const form = document.getElementById('bookingForm');
  if (!dateInput || !calendar || !dateControl || !datePickerToggle || !dateDisplay
    || !message || !daysContainer || !monthHeading || !previousButton || !nextButton) return;

  const today = new Date();
  const todayValue = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;
  const currentMonth = todayValue.slice(0, 7);
  const statusLabels = {
    available: 'Available',
    booked: 'Booked',
    closed: 'Closed',
    past: 'Past',
  };
  let visibleMonth = /^\d{4}-\d{2}-\d{2}$/.test(dateInput.value) ? dateInput.value.slice(0, 7) : currentMonth;
  let availability = {};
  const knownAvailability = {};
  let requestNumber = 0;

  const monthDate = month => {
    const [year, monthNumber] = month.split('-').map(Number);
    return new Date(year, monthNumber - 1, 1);
  };
  const monthValue = date => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`;
  const setMessage = (text, status) => {
    message.textContent = text;
    message.classList.toggle('is-unavailable', status === 'unavailable');
    message.classList.toggle('is-available', status === 'available');
  };
  const formatDate = value => {
    const [year, month, day] = value.split('-').map(Number);
    return new Intl.DateTimeFormat(undefined, { year: 'numeric', month: 'long', day: 'numeric' })
      .format(new Date(year, month - 1, day));
  };
  const formatDateInput = value => {
    const [year, month, day] = value.split('-');
    return `${day}/${month}/${year}`;
  };
  const updateDateDisplay = () => {
    const selectedDate = /^\d{4}-\d{2}-\d{2}$/.test(dateInput.value) ? dateInput.value : '';
    dateDisplay.textContent = selectedDate ? formatDateInput(selectedDate) : 'dd/mm/yyyy';
    datePickerToggle.setAttribute('aria-label', selectedDate
      ? `Preferred date: ${formatDate(selectedDate)}`
      : 'Choose preferred date');
  };
  const setCalendarOpen = open => {
    calendar.hidden = !open;
    datePickerToggle.setAttribute('aria-expanded', String(open));
  };
  const renderCalendar = () => {
    const date = monthDate(visibleMonth);
    const year = date.getFullYear();
    const monthIndex = date.getMonth();
    const daysInMonth = new Date(year, monthIndex + 1, 0).getDate();
    const leadingDays = date.getDay();
    const weeks = Math.ceil((leadingDays + daysInMonth) / 7);
    monthHeading.textContent = new Intl.DateTimeFormat(undefined, { month: 'long', year: 'numeric' }).format(date);
    daysContainer.replaceChildren();

    for (let week = 0; week < weeks; week += 1) {
      const row = document.createElement('tr');
      for (let weekday = 0; weekday < 7; weekday += 1) {
        const day = week * 7 + weekday - leadingDays + 1;
        const cell = document.createElement('td');
        if (day < 1 || day > daysInMonth) {
          cell.className = 'booking-calendar-empty';
        } else {
          const value = `${visibleMonth}-${String(day).padStart(2, '0')}`;
          const status = availability[value] || (value < todayValue ? 'past' : 'unknown');
          const statusLabel = statusLabels[status] || 'Unavailable';
          const button = document.createElement('button');
          button.type = 'button';
          button.className = `booking-calendar-day is-${status}${dateInput.value === value ? ' is-selected' : ''}`;
          button.disabled = status !== 'available';
          button.setAttribute('aria-label', `${formatDate(value)}, ${statusLabel}`);
          button.setAttribute('aria-pressed', String(dateInput.value === value));
          button.dataset.date = value;
          if (value === todayValue) button.setAttribute('aria-current', 'date');
          const dayNumber = document.createElement('span');
          dayNumber.className = 'booking-calendar-day-number';
          dayNumber.textContent = String(day);
          const dayStatus = document.createElement('span');
          dayStatus.className = 'booking-calendar-day-status';
          dayStatus.textContent = statusLabel;
          button.append(dayNumber, dayStatus);
          button.addEventListener('click', () => {
            dateInput.value = value;
            updateDateDisplay();
            setMessage(`${formatDate(value)} is available. You can continue with your request.`, 'available');
            setCalendarOpen(false);
            datePickerToggle.focus();
          });
          cell.append(button);
        }
        row.append(cell);
      }
      daysContainer.append(row);
    }
  };
  const loadMonth = async () => {
    const requestedMonth = visibleMonth;
    const currentRequest = ++requestNumber;
    availability = {};
    daysContainer.innerHTML = '<tr><td colspan="7">Loading availability…</td></tr>';
    monthHeading.textContent = new Intl.DateTimeFormat(undefined, { month: 'long', year: 'numeric' })
      .format(monthDate(requestedMonth));
    nextButton.disabled = true;
    setMessage('Loading date availability…');

    try {
      const response = await fetch(`${calendar.dataset.availabilityEndpoint}?month=${encodeURIComponent(requestedMonth)}`, {
        headers: { Accept: 'application/json' },
      });
      if (!response.ok) throw new Error('Availability request failed.');
      const result = await response.json();
      if (currentRequest !== requestNumber) return;
      if (result.month !== requestedMonth || !result.dates || typeof result.dates !== 'object') {
        throw new Error('Availability response was invalid.');
      }
      availability = result.dates;
      Object.assign(knownAvailability, availability);
      renderCalendar();
      nextButton.disabled = false;
      if (dateInput.value && dateInput.value.slice(0, 7) === requestedMonth) {
        if (availability[dateInput.value] !== 'available') {
          dateInput.value = '';
          setMessage('The previously selected date is no longer available. Please choose another date.', 'unavailable');
        } else {
          setMessage(`${formatDate(dateInput.value)} is available.`, 'available');
        }
      } else if (dateInput.value) {
        setMessage(`${formatDate(dateInput.value)} is selected. Choose another green date to change it.`, 'available');
      } else {
        setMessage('Choose a green available date. Red dates are booked or closed by the photographer.');
      }
    } catch (error) {
      if (currentRequest !== requestNumber) return;
      daysContainer.innerHTML = '<tr><td colspan="7">Availability could not be loaded.</td></tr>';
      nextButton.disabled = false;
      setMessage('Availability could not be checked. Please try again.', 'unavailable');
    }
  };

  datePickerToggle.addEventListener('click', () => {
    const open = calendar.hidden;
    setCalendarOpen(open);
    if (open) loadMonth();
  });
  previousButton.addEventListener('click', () => {
    const previousMonth = monthDate(visibleMonth);
    previousMonth.setMonth(previousMonth.getMonth() - 1);
    visibleMonth = monthValue(previousMonth);
    loadMonth();
  });
  nextButton.addEventListener('click', () => {
    const nextMonth = monthDate(visibleMonth);
    nextMonth.setMonth(nextMonth.getMonth() + 1);
    visibleMonth = monthValue(nextMonth);
    loadMonth();
  });
  document.addEventListener('click', event => {
    if (!dateControl.contains(event.target)) setCalendarOpen(false);
  });
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && !calendar.hidden) {
      setCalendarOpen(false);
      datePickerToggle.focus();
    }
  });
  if (form) {
    form.addEventListener('submit', event => {
      if (dateInput.value && knownAvailability[dateInput.value] === 'available') return;
      event.preventDefault();
      setMessage('Please choose a green available date before sending your booking request.', 'unavailable');
      if (calendar.hidden) {
        setCalendarOpen(true);
        loadMonth();
      }
      daysContainer.querySelector('.booking-calendar-day:not(:disabled)')?.focus();
    });
  }

  updateDateDisplay();
}

function initializeGalleryFilters() {
  const items = [...document.querySelectorAll('.masonry-item')];
  if (!items.length) return;
  document.querySelectorAll('.filter-btn').forEach(button => {
    button.addEventListener('click', () => {
      document.querySelectorAll('.filter-btn').forEach(item => item.classList.toggle('active', item === button));
      items.forEach(item => {
        item.hidden = button.dataset.filter !== 'all' && item.dataset.category !== button.dataset.filter;
      });
    });
  });
}

function initializeSiteSearch() {
  const searchForm = document.getElementById('siteSearchForm');
  const searchInput = document.getElementById('siteSearchInput');
  const items = [...document.querySelectorAll('.masonry-item')];
  if (!searchForm || !searchInput) return;

  const query = new URLSearchParams(location.search).get('q') || '';
  searchInput.value = query;

  const applySearch = value => {
    const normalized = value.trim().toLowerCase();
    let matches = 0;
    items.forEach(item => {
      const visible = !normalized
        || `${item.dataset.title || ''} ${item.dataset.category || ''}`.toLowerCase().includes(normalized);
      item.hidden = !visible;
      if (visible) matches += 1;
    });

    let emptyState = document.getElementById('gallerySearchEmpty');
    if (items.length && !matches && !emptyState) {
      emptyState = document.createElement('p');
      emptyState.id = 'gallerySearchEmpty';
      emptyState.className = 'gallery-empty-state';
      emptyState.textContent = 'No portfolio items matched your search.';
      document.querySelector('.masonry').after(emptyState);
    } else if (matches && emptyState) {
      emptyState.remove();
    }
  };

  searchForm.addEventListener('submit', event => {
    event.preventDefault();
    const value = searchInput.value.trim();
    if (items.length) {
      history.replaceState(null, '', value ? `gallery.php?q=${encodeURIComponent(value)}` : 'gallery.php');
      applySearch(value);
    } else {
      location.href = value ? `gallery.php?q=${encodeURIComponent(value)}` : 'gallery.php';
    }
  });
  if (items.length && query) applySearch(query);
}

function initializeLightbox() {
  const lightbox = document.getElementById('lightbox');
  if (!lightbox) return;
  const items = [...document.querySelectorAll('.masonry-item[data-src]')];
  const image = lightbox.querySelector('.lightbox-img');
  const title = lightbox.querySelector('.lb-title');
  const category = lightbox.querySelector('.lb-cat');
  let activeIndex = 0;

  const show = index => {
    activeIndex = (index + items.length) % items.length;
    const item = items[activeIndex];
    image.src = item.dataset.src;
    image.alt = item.querySelector('img')?.alt || item.dataset.title || 'Portfolio image';
    title.textContent = item.dataset.title || '';
    category.textContent = item.dataset.category || '';
    lightbox.classList.add('open');
    document.body.style.overflow = 'hidden';
  };
  const close = () => {
    lightbox.classList.remove('open');
    document.body.style.overflow = '';
    image.removeAttribute('src');
  };

  items.forEach((item, index) => item.addEventListener('click', () => show(index)));
  lightbox.querySelector('.lightbox-close')?.addEventListener('click', close);
  lightbox.querySelector('.lightbox-prev')?.addEventListener('click', () => show(activeIndex - 1));
  lightbox.querySelector('.lightbox-next')?.addEventListener('click', () => show(activeIndex + 1));
  lightbox.addEventListener('click', event => {
    if (event.target === lightbox) close();
  });
  document.addEventListener('keydown', event => {
    if (!lightbox.classList.contains('open')) return;
    if (event.key === 'Escape') close();
    if (event.key === 'ArrowLeft') show(activeIndex - 1);
    if (event.key === 'ArrowRight') show(activeIndex + 1);
  });
}

function initializeCarousel() {
  const carousel = document.getElementById('featuredCarousel');
  if (!carousel) return;
  const slides = [...carousel.querySelectorAll('.carousel-slide')];
  const dots = [...carousel.querySelectorAll('.carousel-dot')];
  if (!slides.length) return;
  let active = 0;
  const show = index => {
    active = (index + slides.length) % slides.length;
    slides.forEach((slide, i) => {
      slide.classList.toggle('active', i === active);
      slide.setAttribute('aria-hidden', String(i !== active));
    });
    dots.forEach((dot, i) => dot.classList.toggle('active', i === active));
  };
  carousel.querySelector('.carousel-prev')?.addEventListener('click', () => show(active - 1));
  carousel.querySelector('.carousel-next')?.addEventListener('click', () => show(active + 1));
  dots.forEach((dot, index) => dot.addEventListener('click', () => show(index)));
}

function initializeBookingServicePrice() {
  const serviceField = document.getElementById('b_service');
  const pricePanel = document.getElementById('bookingServicePrice');
  const priceValue = document.getElementById('bookingServicePriceValue');
  const priceNote = document.getElementById('bookingServicePriceNote');
  if (!serviceField || !pricePanel || !priceValue || !priceNote) return;

  const updatePrice = () => {
    const option = serviceField.options[serviceField.selectedIndex];
    if (!option || !option.value) {
      pricePanel.hidden = true;
      priceValue.textContent = '';
      priceNote.textContent = '';
      return;
    }
    priceValue.textContent = option.dataset.price || '';
    priceNote.textContent = option.dataset.priceNote || '';
    pricePanel.hidden = false;
  };

  serviceField.addEventListener('change', updatePrice);
  updatePrice();
}

initializeThemeColors();
renderAccountNavigation();
initializeNavigation();
initializeDashboardTabs();
initializeBookingReportPrint();
initializeBookingAvailability();
initializeBookingServicePrice();
initializeGalleryFilters();
initializeSiteSearch();
initializeLightbox();
initializeCarousel();
