<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_admin();
$allowedStatuses = ['pending', 'confirmed', 'cancelled', 'completed'];
$bookingMonthValue = request_string($_GET, 'booking_month');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && request_string($_POST, 'action') === 'update_booking') {
    $bookingMonthValue = request_string($_POST, 'booking_month');
}
$monthIsValid = static function (string $value): bool {
    $parsed = DateTimeImmutable::createFromFormat('!Y-m', $value);
    return $parsed !== false && $parsed->format('Y-m') === $value;
};
if (!$monthIsValid($bookingMonthValue)) {
    $bookingMonthValue = date('Y-m');
}
$bookingMonth = new DateTimeImmutable($bookingMonthValue . '-01');
$bookingMonthStart = $bookingMonth->format('Y-m-01');
$bookingMonthEnd = $bookingMonth->modify('+1 month')->format('Y-m-01');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && request_string($_POST, 'action') === 'update_booking') {
    verify_csrf();
    $bookingId = filter_var($_POST['booking_id'] ?? null, FILTER_VALIDATE_INT);
    $status = request_string($_POST, 'status');
    if (!$bookingId || !in_array($status, $allowedStatuses, true)) {
        set_flash('error', 'Choose a valid booking and status.');
    } else {
        try {
            api_request('PATCH', '/admin/bookings/' . rawurlencode((string) $bookingId), ['status' => $status]);
            set_flash('success', 'Booking status updated.');
        } catch (RuntimeException $apiError) {
            set_flash('error', $apiError->getMessage());
        }
    }
    redirect('admin-bookings.php?booking_month=' . rawurlencode($bookingMonthValue) . '#adminManagerTab');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && request_string($_POST, 'action') === 'toggle_booking_date') {
    verify_csrf();
    $date = request_string($_POST, 'date');
    $availability = request_string($_POST, 'availability');
    $parsedDate = DateTime::createFromFormat('!Y-m-d', $date);
    if (!$parsedDate || $parsedDate->format('Y-m-d') !== $date || $date < date('Y-m-d')
        || !in_array($availability, ['available', 'unavailable'], true)) {
        set_flash('error', 'Choose today or a future calendar date.');
    } else {
        try {
            api_request('PUT', '/admin/availability/' . rawurlencode($date), [
                'unavailable' => $availability === 'unavailable',
            ]);
            set_flash('success', $availability === 'unavailable'
                ? 'Date marked unavailable.'
                : 'Date marked available for booking.');
        } catch (RuntimeException $apiError) {
            set_flash('error', $apiError->getMessage());
        }
    }
    $month = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? substr($date, 0, 7) : date('Y-m');
    redirect('admin-bookings.php?month=' . rawurlencode($month) . '#adminCalendarTab');
}

$reportMonthValue = request_string($_GET, 'report_month');
if (!$monthIsValid($reportMonthValue)) {
    $reportMonthValue = date('Y-m');
}
$reportMonth = new DateTimeImmutable($reportMonthValue . '-01');
$reportStart = $reportMonth->format('Y-m-01');
$reportEnd = $reportMonth->modify('+1 month')->format('Y-m-01');
$reportStatusFilter = request_string($_GET, 'report_status');
if (!in_array($reportStatusFilter, $allowedStatuses, true)) {
    $reportStatusFilter = '';
}
$reportServiceFilter = request_string($_GET, 'report_service');
$serviceRows = api_request('GET', '/services/names')['services'];
$serviceNames = [];
foreach ($serviceRows as $serviceRow) {
    $serviceNames[$serviceRow['service_key']] = $serviceRow['name'];
}
if (!array_key_exists($reportServiceFilter, $serviceNames)) {
    $reportServiceFilter = '';
}
$calendarMonthValue = request_string($_GET, 'month');
if (!$monthIsValid($calendarMonthValue)) {
    $calendarMonthValue = date('Y-m');
}
$calendarMonth = new DateTimeImmutable($calendarMonthValue . '-01');
$calendarStart = $calendarMonth->format('Y-m-01');
$calendarEnd = $calendarMonth->modify('+1 month')->format('Y-m-01');
$bookingPrintDateValue = request_string($_GET, 'booking_date');
$bookingPrintDate = DateTime::createFromFormat('!Y-m-d', $bookingPrintDateValue);
$bookingPrintDateValid = $bookingPrintDate && $bookingPrintDate->format('Y-m-d') === $bookingPrintDateValue;
$bookingPrintRequested = request_string($_GET, 'print') === '1';
$bookingMonthPrintRequested = request_string($_GET, 'print_month') === '1';

$dashboardParameters = [
    'booking_month' => $bookingMonthValue,
    'report_month' => $reportMonthValue,
    'month' => $calendarMonthValue,
];
if ($reportStatusFilter !== '') {
    $dashboardParameters['report_status'] = $reportStatusFilter;
}
if ($reportServiceFilter !== '') {
    $dashboardParameters['report_service'] = $reportServiceFilter;
}
if ($bookingPrintDateValid) {
    $dashboardParameters['booking_date'] = $bookingPrintDateValue;
}
$dashboardQuery = http_build_query($dashboardParameters);
$dashboard = api_request('GET', '/admin/dashboard?' . $dashboardQuery);
$summary = $dashboard['summary'];
$totalBookings = (int) $summary['total'];
$pendingBookings = (int) $summary['pending'];
$confirmedBookings = (int) $summary['confirmed'];
$completedBookings = (int) $summary['completed'];
$cancelledBookings = (int) $summary['cancelled'];
$clientCount = (int) $dashboard['client_count'];
$messageCount = (int) $dashboard['message_count'];
$recentBookings = $dashboard['recent_bookings'];
$managerBookings = $dashboard['manager_bookings'];
$managerBookingCount = (int) $dashboard['manager_booking_count'];
$managerBookingValue = (float) $dashboard['manager_booking_value'];
$accounts = $dashboard['accounts'];
$messages = $dashboard['messages'];
$monthlyActivity = $dashboard['monthly_activity'];
$highestMonthlyCount = (int) $dashboard['highest_monthly_count'];
$reportStatusCounts = $dashboard['report_status_counts'];
$reportTotal = (int) $dashboard['report_total'];
$reportServiceRows = $dashboard['report_service_rows'];
$reportBookings = $dashboard['report_bookings'];
$reportBookingValue = (float) $dashboard['report_booking_value'];
$bookingPrintRows = $dashboard['booking_print_rows'];
$calendarBookings = $dashboard['calendar_bookings'];
$activeBookingsByDate = array_fill_keys($dashboard['active_booking_dates'], true);
$blockedDates = array_fill_keys($dashboard['blocked_dates'], true);
$calendarDays = (int) $calendarMonth->format('t');
$calendarLeadingDays = (int) $calendarMonth->format('N') - 1;
$previousCalendarMonth = $calendarMonth->modify('-1 month')->format('Y-m');
$nextCalendarMonth = $calendarMonth->modify('+1 month')->format('Y-m');
$flash = take_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard — diyv photography</title>
  <link rel="stylesheet" href="../css/admin-bookings.css?v=<?= h((string) filemtime(__DIR__ . '/../css/admin-bookings.css')) ?>">
</head>
<body<?= ($bookingPrintDateValid && !$bookingMonthPrintRequested) || $bookingMonthPrintRequested ? ' class="printing-booking-report"' : '' ?>>
  <a class="skip-link" href="#mainContent">Skip to content</a>
  <div class="dashboard-shell admin-layout">
    <aside class="admin-sidebar" aria-label="Admin navigation">
      <a href="index.php" class="admin-brand"><img class="admin-brand-logo" src="<?= h(site_logo_path()) ?>" alt=""><span>diyv<span class="admin-brand-sub">PHOTOGRAPHY</span></span></a>
      <p class="sidebar-heading">WORKSPACE</p>
      <div class="dashboard-tabs" role="tablist" aria-label="Admin dashboard sections">
        <button class="tab-btn active" data-tab="adminOverviewTab" role="tab" aria-selected="true"><span aria-hidden="true">⌂</span> Dashboard</button>
        <button class="tab-btn" data-tab="adminManagerTab" role="tab" aria-selected="false"><span aria-hidden="true">▤</span> Bookings</button>
        <button class="tab-btn" data-tab="adminCalendarTab" role="tab" aria-selected="false"><span aria-hidden="true">▦</span> Calendar</button>
        <button class="tab-btn" data-tab="adminReportsTab" role="tab" aria-selected="false"><span aria-hidden="true">▥</span> Reports</button>
        <button class="tab-btn" data-tab="adminMessagesTab" role="tab" aria-selected="false"><span aria-hidden="true">✉</span> Messages <span class="tab-count"><?= $messageCount ?></span></button>
        <button class="tab-btn" data-tab="adminUsersTab" role="tab" aria-selected="false"><span aria-hidden="true">♙</span> Clients</button>
        <button class="tab-btn" data-tab="adminSettingsTab" role="tab" aria-selected="false"><span aria-hidden="true">⚙</span> Settings</button>
      </div>
      <a class="sidebar-extra" href="admin-content.php"><span aria-hidden="true">▧</span> Site Content &amp; Logo</a>
      <div class="sidebar-bottom">
        <a href="index.php">← View website</a>
        <a href="logout.php">Sign out</a>
      </div>
    </aside>
    <main class="admin-main" id="mainContent">
      <div class="admin-topbar">
        <div><p class="section-tag">ADMIN PANEL</p><h1>Dashboard</h1></div>
        <div class="dashboard-meta">
          <span class="avatar avatar-small" aria-hidden="true"><?= h(substr($user['name'], 0, 1)) ?></span>
          <span><strong><?= h($user['name']) ?></strong><small>Administrator</small></span>
        </div>
      </div>
      <div class="dashboard-content">
      <div class="dashboard-header">
        <div>
          <p class="section-tag">OVERVIEW</p>
          <h2 class="section-title">Your studio at a glance</h2>
          <p class="dashboard-intro">Track bookings, clients, and recent activity.</p>
        </div>
      </div>

      <!-- KPI Summary Grid -->
      <div class="dashboard-summary-grid" aria-hidden="false">
        <div class="kpi-card card">
          <div class="kpi-label">Total Bookings</div>
          <div class="kpi-value" id="kpiTotalBookings"><?= $totalBookings ?></div>
          <div class="kpi-sub"><span>All saved requests</span></div>
        </div>
        <div class="kpi-card card">
          <div class="kpi-label">Client Accounts</div>
          <div class="kpi-value" id="kpiActiveGalleries"><?= $clientCount ?></div>
          <div class="kpi-sub"><span>Registered clients</span></div>
        </div>
        <div class="kpi-card card">
          <div class="kpi-label">Confirmed</div>
          <div class="kpi-value" id="kpiRevenue"><?= $confirmedBookings ?></div>
          <div class="kpi-sub"><span>Confirmed sessions</span></div>
        </div>
        <div class="kpi-card card">
          <div class="kpi-label">Pending Approvals</div>
          <div class="kpi-value" id="kpiPending"><?= $pendingBookings ?></div>
          <div class="kpi-sub"><span>Awaiting review</span></div>
        </div>
      </div>

      <?php if ($flash): ?><p class="alert alert-<?= h($flash['type']) ?>" role="status"><?= h($flash['message']) ?></p><?php endif; ?>

      <div class="tab-panel active" id="adminOverviewTab" role="tabpanel" tabindex="0">
        <div class="admin-overview-grid">
          <section class="dashboard-chart-card card">
            <div class="card-heading">
              <div>
                <p class="eyebrow">Last 6 months</p>
                <h3>Booking activity</h3>
              </div>
              <span class="chart-total"><?= $totalBookings ?> total</span>
            </div>
            <div class="admin-chart" role="img" aria-label="Monthly booking activity">
              <?php foreach ($monthlyActivity as $month): ?>
                <?php $height = $month['count'] === 0 ? 4 : (int) round(($month['count'] / $highestMonthlyCount) * 100); ?>
                <div class="admin-chart-column">
                  <div class="admin-chart-bar-wrap">
                    <span class="admin-chart-value"><?= $month['count'] ?></span>
                    <span class="admin-chart-bar" style="height: <?= $height ?>%"></span>
                  </div>
                  <span class="admin-chart-label"><?= h($month['label']) ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          </section>

          <section class="dashboard-status-card card">
            <div class="card-heading">
              <div>
                <p class="eyebrow">Current workload</p>
                <h3>Booking status</h3>
              </div>
            </div>
            <div class="status-list">
              <?php
              $statusSummary = [
                  'pending' => ['label' => 'Pending', 'count' => $pendingBookings, 'class' => 'pending'],
                  'confirmed' => ['label' => 'Confirmed', 'count' => $confirmedBookings, 'class' => 'confirmed'],
                  'completed' => ['label' => 'Completed', 'count' => $completedBookings, 'class' => 'completed'],
                  'cancelled' => ['label' => 'Cancelled', 'count' => $cancelledBookings, 'class' => 'cancelled'],
              ];
              ?>
              <?php foreach ($statusSummary as $status): ?>
                <?php $percentage = $totalBookings > 0 ? (int) round(($status['count'] / $totalBookings) * 100) : 0; ?>
                <div class="status-row">
                  <div class="status-row-label">
                    <span><i class="status-dot <?= h($status['class']) ?>"></i><?= h($status['label']) ?></span>
                    <strong><?= $status['count'] ?></strong>
                  </div>
                  <div class="status-progress"><span class="<?= h($status['class']) ?>" style="width: <?= $percentage ?>%"></span></div>
                </div>
              <?php endforeach; ?>
            </div>
          </section>
        </div>

        <section class="dashboard-recent card">
          <div class="card-heading">
            <div>
              <p class="eyebrow">Latest activity</p>
              <h3>Recent bookings</h3>
            </div>
            <button class="btn btn-sm btn-ghost dashboard-view-all" type="button" data-tab-link="adminManagerTab">View all</button>
          </div>
          <?php if (!$recentBookings): ?>
            <p class="empty-state">No booking requests have been submitted.</p>
          <?php else: ?>
            <div class="recent-bookings">
              <?php foreach ($recentBookings as $booking): ?>
                <article class="recent-booking">
                  <div class="recent-avatar"><?= h(strtoupper(substr($booking['customer_name'], 0, 1))) ?></div>
                  <div class="recent-booking-info">
                    <strong><?= h($booking['customer_name']) ?></strong>
                    <span><?= h($serviceNames[$booking['service']] ?? ucfirst($booking['service'])) ?> · <?= h(date('M j, Y', strtotime($booking['session_date']))) ?></span>
                  </div>
                  <span class="status-chip <?= h($booking['status']) ?>"><?= h(ucfirst($booking['status'])) ?></span>
                </article>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </section>
      </div>

      <div class="tab-panel" id="adminManagerTab" role="tabpanel" tabindex="0">
        <div id="adminBookings">
          <div class="booking-month-heading">
            <div>
              <p class="eyebrow">Manage sessions</p>
              <h2>Bookings for <?= h($bookingMonth->format('F Y')) ?></h2>
            </div>
            <form method="get" action="admin-bookings.php#adminManagerTab" class="booking-month-form">
              <label for="bookingMonth">Session month</label>
              <input id="bookingMonth" type="month" name="booking_month" value="<?= h($bookingMonthValue) ?>">
              <button class="btn btn-primary btn-sm" type="submit">View bookings</button>
            </form>
          </div>
          <div class="booking-month-summary">
            <article class="report-stat">
              <span>Total bookings</span>
              <strong><?= $managerBookingCount ?></strong>
            </article>
            <article class="report-stat">
              <span>Booking value</span>
              <strong>₱<?= h(number_format($managerBookingValue, floor($managerBookingValue) === $managerBookingValue ? 0 : 2)) ?></strong>
            </article>
          </div>
          <p class="booking-month-note">Based on session date. Booking value uses current service prices and excludes cancelled bookings and services without a listed price.</p>
          <?php if (!$managerBookings): ?>
            <p class="empty-state">No bookings for this month.</p>
          <?php else: ?>
            <div class="table-wrap"><table class="admin-bookings-table">
              <thead><tr><th>Client</th><th>Session</th><th>Date</th><th>Location</th><th>What do you have in mind?</th><th>Price</th><th>Status</th><th>Update</th></tr></thead>
              <tbody>
              <?php foreach ($managerBookings as $booking): ?>
                <tr>
                  <td><?= h($booking['customer_name']) ?><br><small><?= h($booking['customer_email']) ?></small></td>
                  <td><?= h($serviceNames[$booking['service']] ?? ucfirst($booking['service'])) ?></td>
                  <td><?= h($booking['session_date']) ?></td>
                  <td><?= h($booking['location']) ?></td>
                  <td>
                    <?php if (trim((string) $booking['vision']) !== ''): ?>
                      <details class="booking-request-details">
                        <summary>View answer</summary>
                        <p><?= nl2br(h($booking['vision'])) ?></p>
                      </details>
                    <?php else: ?>
                      —
                    <?php endif; ?>
                  </td>
                  <td><?= $booking['service_price'] === null ? 'Contact for pricing' : '₱' . h(number_format((float) $booking['service_price'], (float) $booking['service_price'] == floor((float) $booking['service_price']) ? 0 : 2)) ?></td>
                  <td><?= h(ucfirst($booking['status'])) ?></td>
                  <td><form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_booking">
                    <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
                    <input type="hidden" name="booking_month" value="<?= h($bookingMonthValue) ?>">
                    <label class="sr-only" for="status-<?= (int) $booking['id'] ?>">Booking status</label>
                    <select id="status-<?= (int) $booking['id'] ?>" name="status">
                      <?php foreach ($allowedStatuses as $status): ?>
                        <option value="<?= h($status) ?>"<?= $booking['status'] === $status ? ' selected' : '' ?>><?= h(ucfirst($status)) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <button class="btn btn-sm btn-primary" type="submit">Save</button>
                  </form></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table></div>
          <?php endif; ?>
        </div>
      </div>
      <div class="tab-panel" id="adminCalendarTab" role="tabpanel" tabindex="0">
        <div class="calendar-panel-heading">
          <div>
            <p class="eyebrow">Availability planner</p>
            <h2>Booking calendar</h2>
            <p>Booked dates are automatically unavailable. Close open dates when you are not accepting bookings.</p>
          </div>
          <div class="calendar-month-nav" aria-label="Calendar month navigation">
            <a class="btn btn-sm btn-outline" href="?month=<?= h($previousCalendarMonth) ?>#adminCalendarTab" aria-label="Previous month">‹</a>
            <strong><?= h($calendarMonth->format('F Y')) ?></strong>
            <a class="btn btn-sm btn-outline" href="?month=<?= h($nextCalendarMonth) ?>#adminCalendarTab" aria-label="Next month">›</a>
          </div>
        </div>
        <div class="calendar-legend">
          <span><i class="calendar-legend-dot is-open"></i>Available</span>
          <span><i class="calendar-legend-dot is-booked"></i>Booked</span>
          <span><i class="calendar-legend-dot is-blocked"></i>Unavailable</span>
        </div>
        <div class="admin-calendar-wrap">
          <table class="admin-calendar" aria-label="<?= h($calendarMonth->format('F Y')) ?> booking calendar">
            <thead><tr>
              <th scope="col">Mon</th><th scope="col">Tue</th><th scope="col">Wed</th>
              <th scope="col">Thu</th><th scope="col">Fri</th><th scope="col">Sat</th><th scope="col">Sun</th>
            </tr></thead>
            <tbody>
              <?php for ($cell = 0; $cell < 42; $cell++): ?>
                <?php if ($cell % 7 === 0): ?><tr><?php endif; ?>
                <?php
                $day = $cell - $calendarLeadingDays + 1;
                if ($day < 1 || $day > $calendarDays):
                ?>
                  <td class="calendar-empty" aria-hidden="true"></td>
                <?php else:
                    $date = $calendarMonth->format('Y-m-') . str_pad((string) $day, 2, '0', STR_PAD_LEFT);
                    $isBooked = isset($activeBookingsByDate[$date]);
                    $isBlocked = isset($blockedDates[$date]);
                    $isPast = $date < date('Y-m-d');
                    $dayClass = $isBooked ? 'is-booked' : ($isBlocked ? 'is-blocked' : ($isPast ? 'is-past' : 'is-open'));
                    $dayLabel = $isBooked ? 'Booked' : ($isBlocked ? 'Unavailable' : ($isPast ? 'Past' : 'Available'));
                ?>
                  <td class="calendar-day <?= h($dayClass) ?>">
                    <div class="calendar-day-heading"><strong><?= $day ?></strong><span><?= h($dayLabel) ?></span></div>
                    <?php if (!$isBooked && !$isPast): ?>
                      <form method="post" class="calendar-toggle-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="toggle_booking_date">
                        <input type="hidden" name="date" value="<?= h($date) ?>">
                        <input type="hidden" name="availability" value="<?= $isBlocked ? 'available' : 'unavailable' ?>">
                        <button class="calendar-toggle" type="submit"><?= $isBlocked ? 'Open date' : 'Close date' ?></button>
                      </form>
                    <?php endif; ?>
                  </td>
                <?php endif; ?>
                <?php if ($cell % 7 === 6): ?></tr><?php endif; ?>
              <?php endfor; ?>
            </tbody>
          </table>
        </div>
        <section class="calendar-bookings">
          <div class="card-heading">
            <div><p class="eyebrow">Appointments</p><h3>Bookings this month</h3></div>
            <button class="btn btn-sm btn-ghost" type="button" data-tab-link="adminManagerTab">Manage bookings</button>
          </div>
          <?php if (!$calendarBookings): ?>
            <p class="empty-state">No bookings for this month.</p>
          <?php else: ?>
            <div class="table-wrap">
              <table>
                <thead><tr><th>Date</th><th>Client</th><th>Session</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($calendarBookings as $calendarBooking): ?>
                  <tr>
                    <td><?= h(date('M j, Y', strtotime($calendarBooking['session_date']))) ?></td>
                    <td><?= h($calendarBooking['customer_name']) ?><br><small><?= h($calendarBooking['customer_email']) ?></small></td>
                    <td><?= h($serviceNames[$calendarBooking['service']] ?? ucfirst($calendarBooking['service'])) ?></td>
                    <td><span class="status-chip <?= h($calendarBooking['status']) ?>"><?= h(ucfirst($calendarBooking['status'])) ?></span></td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>
      </div>
      <div class="tab-panel" id="adminReportsTab" role="tabpanel" tabindex="0">
        <div class="report-panel-heading">
          <div><p class="eyebrow">Studio activity</p><h2>Booking reports</h2></div>
          <form method="get" action="admin-bookings.php#adminReportsTab" class="report-month-form">
            <div class="report-filter-field">
              <label for="reportMonth">Month</label>
              <input id="reportMonth" type="month" name="report_month" value="<?= h($reportMonthValue) ?>">
            </div>
            <div class="report-filter-field">
              <label for="reportStatus">Status</label>
              <select id="reportStatus" name="report_status">
                <option value="">All statuses</option>
                <?php foreach ($allowedStatuses as $status): ?>
                  <option value="<?= h($status) ?>"<?= $reportStatusFilter === $status ? ' selected' : '' ?>><?= h(ucfirst($status)) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="report-filter-field">
              <label for="reportService">Session</label>
              <select id="reportService" name="report_service">
                <option value="">All sessions</option>
                <?php foreach ($serviceNames as $serviceKey => $serviceName): ?>
                  <option value="<?= h($serviceKey) ?>"<?= $reportServiceFilter === $serviceKey ? ' selected' : '' ?>><?= h($serviceName) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <button class="btn btn-primary btn-sm" type="submit">View report</button>
            <a class="btn btn-sm btn-outline" href="admin-bookings.php#adminReportsTab">Clear filters</a>
          </form>
        </div>
        <form method="get" action="admin-bookings.php#adminReportsTab" class="booking-print-filter">
          <label for="bookingPrintDate">Print bookings for a date</label>
          <input id="bookingPrintDate" type="date" name="booking_date" value="<?= h($bookingPrintDateValue) ?>" required>
          <input type="hidden" name="print" value="1">
          <button class="btn btn-primary btn-sm" type="submit">Print bookings</button>
        </form>
        <form method="get" action="admin-bookings.php#adminReportsTab" class="booking-print-filter">
          <label for="bookingPrintMonth">Print month total</label>
          <input id="bookingPrintMonth" type="month" name="report_month" value="<?= h($reportMonthValue) ?>" required>
          <input type="hidden" name="print_month" value="1">
          <button class="btn btn-primary btn-sm" type="submit">Print <?= h($reportMonth->format('F')) ?> total</button>
        </form>
        <?php if ($bookingPrintDateValue !== '' && !$bookingPrintDateValid): ?>
          <p class="alert alert-error" role="alert">Choose a valid date to print the bookings.</p>
        <?php endif; ?>
        <p class="report-period"><?= h($reportMonth->format('F Y')) ?> · based on session dates</p>
        <div class="report-summary-grid">
          <article class="report-stat report-total"><span>Total bookings</span><strong><?= $reportTotal ?></strong></article>
          <article class="report-stat report-value"><span>Booking value</span><strong>₱<?= h(number_format($reportBookingValue, floor($reportBookingValue) === $reportBookingValue ? 0 : 2)) ?></strong></article>
          <article class="report-stat pending"><span>Pending</span><strong><?= $reportStatusCounts['pending'] ?></strong></article>
          <article class="report-stat confirmed"><span>Confirmed</span><strong><?= $reportStatusCounts['confirmed'] ?></strong></article>
          <article class="report-stat completed"><span>Completed</span><strong><?= $reportStatusCounts['completed'] ?></strong></article>
          <article class="report-stat cancelled"><span>Cancelled</span><strong><?= $reportStatusCounts['cancelled'] ?></strong></article>
        </div>
        <p class="booking-month-note">Booking value uses current service prices and excludes cancelled bookings and services without a listed price.</p>
        <section class="dashboard-recent card report-services">
          <div class="card-heading"><div><p class="eyebrow">Matching bookings</p><h3>Booking details</h3></div></div>
          <?php if (!$reportBookings): ?>
            <p class="empty-state">No bookings match these filters.</p>
          <?php else: ?>
            <div class="table-wrap">
              <table class="admin-bookings-table">
                <thead><tr><th>Client</th><th>Session</th><th>Date</th><th>Location</th><th>What do you have in mind?</th><th>Price</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($reportBookings as $booking): ?>
                  <tr>
                    <td><?= h($booking['customer_name']) ?><br><small><?= h($booking['customer_email']) ?></small></td>
                    <td><?= h($serviceNames[$booking['service']] ?? ucfirst($booking['service'])) ?></td>
                    <td><?= h($booking['session_date']) ?></td>
                    <td><?= h($booking['location']) ?></td>
                    <td>
                      <?php if (trim((string) $booking['vision']) !== ''): ?>
                        <details class="booking-request-details">
                          <summary>View answer</summary>
                          <p><?= nl2br(h($booking['vision'])) ?></p>
                        </details>
                      <?php else: ?>
                        —
                      <?php endif; ?>
                    </td>
                    <td><?= $booking['service_price'] === null ? 'Contact for pricing' : '₱' . h(number_format((float) $booking['service_price'], (float) $booking['service_price'] == floor((float) $booking['service_price']) ? 0 : 2)) ?></td>
                    <td><span class="status-chip <?= h($booking['status']) ?>"><?= h(ucfirst($booking['status'])) ?></span></td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>
        <section class="dashboard-recent card report-services">
          <div class="card-heading"><div><p class="eyebrow">Popular sessions</p><h3>Bookings by service</h3></div></div>
          <?php if (!$reportServiceRows): ?>
            <p class="empty-state">No bookings to report for this month.</p>
          <?php else: ?>
            <div class="table-wrap">
              <table><thead><tr><th>Service</th><th>Bookings</th></tr></thead><tbody>
                <?php foreach ($reportServiceRows as $reportService): ?>
                  <tr>
                    <td><?= h($serviceNames[$reportService['service']] ?? ucfirst($reportService['service'])) ?></td>
                    <td><?= (int) $reportService['booking_count'] ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody></table>
            </div>
          <?php endif; ?>
        </section>
        <?php if ($bookingMonthPrintRequested): ?>
          <section class="booking-print-report booking-print-month-report" aria-labelledby="bookingMonthPrintTitle">
            <div class="booking-print-heading">
              <div class="booking-print-brand">
                <img src="<?= h(site_logo_path()) ?>" alt="Diyv Photography logo">
                <div>
                  <p class="eyebrow">Diyv Photography · Admin Report</p>
                  <h2 id="bookingMonthPrintTitle"><?= h($reportMonth->format('F Y')) ?> total</h2>
                  <p><?= $reportTotal ?> booking<?= $reportTotal === 1 ? '' : 's' ?> · based on session dates</p>
                </div>
              </div>
              <button class="btn btn-outline btn-sm print-report-button" type="button" data-print-report>Print report</button>
            </div>
            <div class="report-summary-grid booking-print-summary">
              <article class="report-stat report-total"><span>Total bookings</span><strong><?= $reportTotal ?></strong></article>
              <article class="report-stat report-value"><span>Booking value</span><strong>₱<?= h(number_format($reportBookingValue, floor($reportBookingValue) === $reportBookingValue ? 0 : 2)) ?></strong></article>
              <article class="report-stat pending"><span>Pending</span><strong><?= $reportStatusCounts['pending'] ?></strong></article>
              <article class="report-stat confirmed"><span>Confirmed</span><strong><?= $reportStatusCounts['confirmed'] ?></strong></article>
              <article class="report-stat completed"><span>Completed</span><strong><?= $reportStatusCounts['completed'] ?></strong></article>
              <article class="report-stat cancelled"><span>Cancelled</span><strong><?= $reportStatusCounts['cancelled'] ?></strong></article>
            </div>
            <?php if (!$reportBookings): ?>
              <p class="empty-state">No bookings were found for this month.</p>
            <?php else: ?>
              <div class="table-wrap">
                <table>
                  <thead><tr><th>Client</th><th>Session</th><th>Date</th><th>Location</th><th>Price</th><th>Status</th></tr></thead>
                  <tbody>
                  <?php foreach ($reportBookings as $printBooking): ?>
                    <tr>
                      <td><?= h($printBooking['customer_name']) ?><br><small><?= h($printBooking['customer_email']) ?></small></td>
                      <td><?= h($serviceNames[$printBooking['service']] ?? ucfirst($printBooking['service'])) ?></td>
                      <td><?= h($printBooking['session_date']) ?></td>
                      <td><?= h($printBooking['location']) ?></td>
                      <td><?= $printBooking['service_price'] === null ? 'Contact for pricing' : '₱' . h(number_format((float) $printBooking['service_price'], (float) $printBooking['service_price'] == floor((float) $printBooking['service_price']) ? 0 : 2)) ?></td>
                      <td><?= h(ucfirst($printBooking['status'])) ?></td>
                    </tr>
                  <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </section>
        <?php elseif ($bookingPrintDateValid): ?>
          <section class="booking-print-report" aria-labelledby="bookingPrintTitle">
            <div class="booking-print-heading">
              <div class="booking-print-brand">
                <img src="<?= h(site_logo_path()) ?>" alt="Diyv Photography logo">
                <div>
                  <p class="eyebrow">Diyv Photography · Admin Report</p>
                  <h2 id="bookingPrintTitle">Bookings for <?= h($bookingPrintDate->format('F j, Y')) ?></h2>
                  <p><?= count($bookingPrintRows) ?> booking<?= count($bookingPrintRows) === 1 ? '' : 's' ?></p>
                </div>
              </div>
              <button class="btn btn-outline btn-sm print-report-button" type="button" data-print-report>Print report</button>
            </div>
            <?php if (!$bookingPrintRows): ?>
              <p class="empty-state">No bookings were found for this date.</p>
            <?php else: ?>
              <div class="table-wrap">
                <table>
                  <thead><tr><th>Client</th><th>Phone</th><th>Session</th><th>Location</th><th>Status</th></tr></thead>
                  <tbody>
                  <?php foreach ($bookingPrintRows as $printBooking): ?>
                    <tr>
                      <td><?= h($printBooking['customer_name']) ?><br><small><?= h($printBooking['customer_email']) ?></small></td>
                      <td><?= h($printBooking['phone'] ?? '—') ?></td>
                      <td><?= h($serviceNames[$printBooking['service']] ?? ucfirst($printBooking['service'])) ?></td>
                      <td><?= h($printBooking['location']) ?></td>
                      <td><?= h(ucfirst($printBooking['status'])) ?></td>
                    </tr>
                  <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </section>
        <?php endif; ?>
      </div>
      <div class="tab-panel" id="adminMessagesTab" role="tabpanel" tabindex="0">
        <h3>Contact Messages</h3>
        <?php if (!$messages): ?>
          <p>There are no messages yet.</p>
        <?php else: ?>
          <?php foreach ($messages as $message): ?>
            <article class="card admin-message">
              <h4><?= h($message['subject']) ?></h4>
              <p><strong><?= h($message['name']) ?></strong> · <a href="mailto:<?= h($message['email']) ?>"><?= h($message['email']) ?></a></p>
              <p><?= nl2br(h($message['message'])) ?></p>
              <small><?= h($message['created_at']) ?></small>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
      <div class="tab-panel" id="adminUsersTab" role="tabpanel" tabindex="0">
        <h3>User Accounts</h3>
        <div class="table-wrap"><table><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Phone</th><th>Created</th></tr></thead><tbody>
          <?php foreach ($accounts as $account): ?>
            <tr><td><?= h($account['name']) ?></td><td><?= h($account['email']) ?></td><td><?= h(ucfirst($account['role'])) ?></td><td><?= h($account['phone'] ?? '') ?></td><td><?= h($account['created_at']) ?></td></tr>
          <?php endforeach; ?>
        </tbody></table></div>
      </div>
      <div class="tab-panel" id="adminSettingsTab" role="tabpanel" tabindex="0">
        <p class="eyebrow">Appearance</p>
        <h3>Site color palette</h3>
        <p class="theme-settings-intro">Choose a color to preview it across the site. Your palette is saved in this browser.</p>
        <div class="theme-color-grid">
          <label class="theme-color-control">
            <span>Page background</span>
            <input class="theme-color-input" type="color" data-theme-color="bg" value="#f5f0e5">
          </label>
          <label class="theme-color-control">
            <span>Cards and panels</span>
            <input class="theme-color-input" type="color" data-theme-color="bg-card" value="#fffaf0">
          </label>
          <label class="theme-color-control">
            <span>Main text</span>
            <input class="theme-color-input" type="color" data-theme-color="fg" value="#30271f">
          </label>
          <label class="theme-color-control">
            <span>Secondary text</span>
            <input class="theme-color-input" type="color" data-theme-color="fg-muted" value="#695f52">
          </label>
          <label class="theme-color-control">
            <span>Gold accent</span>
            <input class="theme-color-input" type="color" data-theme-color="primary" value="#d6b52f">
          </label>
          <label class="theme-color-control">
            <span>Accent hover</span>
            <input class="theme-color-input" type="color" data-theme-color="primary-dark" value="#a98b24">
          </label>
          <label class="theme-color-control">
            <span>Accent text</span>
            <input class="theme-color-input" type="color" data-theme-color="primary-ink" value="#78580d">
          </label>
          <label class="theme-color-control">
            <span>Borders</span>
            <input class="theme-color-input" type="color" data-theme-color="border" value="#e1d6c5">
          </label>
        </div>
        <div class="theme-color-actions">
          <button class="btn btn-outline btn-sm" type="button" data-theme-reset>Reset colors</button>
          <p class="theme-color-status" id="themeColorStatus" aria-live="polite"></p>
        </div>
      </div>
      </div>
    </main>
    </div>

<script>window.DIYV_AUTH = <?= json_encode($user, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<script src="../javascript/app.js"></script>
<?php if (($bookingPrintDateValid && $bookingPrintRequested && !$bookingMonthPrintRequested)
    || $bookingMonthPrintRequested): ?>
<script>window.addEventListener('load', () => window.print());</script>
<?php endif; ?>
</body>
</html>
