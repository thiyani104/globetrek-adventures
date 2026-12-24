<?php
/**
 * Package Management - Staff view (Modern redesign)
 * Displays a responsive Bootstrap 5 grid with real-time PDO data.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header('Location: /globetrek-adventures/views/auth/login.php?unauthorized=1');
    exit;
}
require_once __DIR__ . '/../../config/Database.php';
// Initialize DB connection
$db = new Database();
$pdo = $db->getConnection();
// Fetch packages ordered by newest first
$stmt = $pdo->query('SELECT id, title, destination, duration_days, cost FROM packages ORDER BY id DESC');
$packages = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Package Management | GlobeTrek Adventures</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-..." crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="../../public/css/main.css">
    <style>
        /* Premium turquoise accent for table header */
        .table-primary {background-color: var(--accent-turquoise) !important; color: #fff;}
    </style>
</head>
<body class="bg-dark text-white">
<?php include __DIR__ . '/../partials/sidebar.php'; ?>
<div class="container my-5">
    <h2 class="mb-4 text-primary-teal"><i class="fa-solid fa-box-open me-2"></i>Package Management</h2>
    <button class="btn btn-success mb-3" data-bs-toggle="modal" data-bs-target="#addPackageModal"><i class="fa-solid fa-plus me-1"></i>Add New Package</button>
    <div class="table-responsive">
        <table class="table table-hover table-dark align-middle">
            <thead class="table-primary">
                <tr>
                    <th>ID</th>
                    <th>Title</th>
                    <th>Destination</th>
                    <th>Duration (days)</th>
                    <th>Cost</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody id="package-table-body">
                <?php if (count($packages) > 0): ?>
                    <?php foreach ($packages as $p): ?>
                        <tr>
                            <td><?= htmlspecialchars($p['id']) ?></td>
                            <td><?= htmlspecialchars($p['title']) ?></td>
                            <td><?= htmlspecialchars($p['destination']) ?></td>
                            <td><?= htmlspecialchars($p['duration_days']) ?></td>
                            <td>$<?= number_format((float)$p['cost'], 2) ?></td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-outline-danger" onclick="deletePackage(<?= $p['id'] ?>)"><i class="fa-solid fa-trash"></i></button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="text-center py-4">No packages found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Package Modal -->
<div class="modal fade" id="addPackageModal" tabindex="-1" aria-labelledby="addPackageLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content bg-dark text-white">
      <div class="modal-header border-0">
        <h5 class="modal-title" id="addPackageLabel"><i class="fa-solid fa-box-open me-2"></i>Add New Package</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="add-package-form">
          <div class="mb-3">
            <label class="form-label">Title</label>
            <input type="text" class="form-control" name="title" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Destination</label>
            <input type="text" class="form-control" name="destination" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Duration (days)</label>
            <input type="number" class="form-control" name="duration_days" min="1" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Cost</label>
            <input type="number" step="0.01" class="form-control" name="cost" required>
          </div>
          <button type="submit" class="btn btn-success w-100">Create Package</button>
        </form>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-..." crossorigin="anonymous"></script>
<script src="../../public/js/packages.js"></script>
</body>
</html>
