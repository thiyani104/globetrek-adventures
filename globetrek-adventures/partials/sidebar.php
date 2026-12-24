<?php
// partial sidebar navigation based on user role
session_start();
$role = strtolower((string)($_SESSION['role'] ?? 'guest'));
?>
<nav class="navbar navbar-expand-lg bg-light shadow-sm mb-4">
  <div class="container-fluid">
    <a class="navbar-brand" href="#">GlobeTrek</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarNav" aria-controls="sidebarNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="sidebarNav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <?php if ($role === 'admin'): ?>
          <li class="nav-item"><a class="nav-link" href="/admin/dashboard.php">Admin Dashboard</a></li>
          <li class="nav-item"><a class="nav-link" href="/admin/analytics.php">Analytics</a></li>
          <li class="nav-item"><a class="nav-link" href="/admin/bookings.php">Bookings</a></li>
          <li class="nav-item"><a class="nav-link" href="/admin/reviews.php">Reviews</a></li>
          <li class="nav-item"><a class="nav-link" href="/admin/invoices.php">Invoices</a></li>
          <li class="nav-item"><a class="nav-link" href="/admin/payment_reports.php">Payments</a></li>
        <?php elseif ($role === 'staff'): ?>
          <li class="nav-item"><a class="nav-link" href="/staff/dashboard.php">Staff Dashboard</a></li>
          <li class="nav-item"><a class="nav-link" href="/staff/bookings.php">Bookings</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="/dashboard.php">Dashboard</a></li>
          <li class="nav-item"><a class="nav-link" href="/my_bookings.php">My Bookings</a></li>
        <?php endif; ?>
        <li class="nav-item"><a class="nav-link" href="/auth/logout.php">Logout</a></li>
      </ul>
    </div>
  </div>
</nav>
?>
