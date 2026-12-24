<?php
/**
 * Hotel Management - Staff view
 * Premium teal/obsidian design, session protected.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Ensure staff role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header('Location: /globetrek-adventures/views/auth/login.php?unauthorized=1');
    exit;
}
require_once __DIR__ . '/../../config/Database.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hotel Management | GlobeTrek Adventures</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-..." crossorigin="anonymous">
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../../public/css/main.css">
</head>
<body class="bg-dark text-white">
<?php include __DIR__ . '/../partials/sidebar.php'; ?>
<div class="container my-5">
    <h2 class="mb-4 text-primary-teal"><i class="fa-solid fa-hotel me-2"></i>Hotel Management</h2>
    <button class="btn btn-success mb-3" data-bs-toggle="modal" data-bs-target="#addHotelModal"><i class="fa-solid fa-plus me-1"></i>Add New Hotel</button>
    <div class="table-responsive">
        <table class="table table-hover table-dark align-middle">
            <thead class="table-primary">
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Location</th>
                    <th>Rating</th>
                    <th>Base Price / Night</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody id="hotel-table-body">
                <tr><td colspan="6" class="text-center py-4">Loading hotels...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Hotel Modal -->
<div class="modal fade" id="addHotelModal" tabindex="-1" aria-labelledby="addHotelLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content bg-dark text-white">
      <div class="modal-header border-0">
        <h5 class="modal-title" id="addHotelLabel"><i class="fa-solid fa-hotel me-2"></i>Add New Hotel</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="add-hotel-form">
          <div class="mb-3">
            <label class="form-label">Name</label>
            <input type="text" class="form-control" name="name" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Location</label>
            <input type="text" class="form-control" name="location" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Rating (1-5)</label>
            <input type="number" class="form-control" name="rating" min="1" max="5" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Base Price per Night</label>
            <input type="number" step="0.01" class="form-control" name="base_price_per_night" required>
          </div>
          <button type="submit" class="btn btn-success w-100">Create Hotel</button>
        </form>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-..." crossorigin="anonymous"></script>
<script src="../../public/js/hotel_management.js"></script>
</body>
</html>
