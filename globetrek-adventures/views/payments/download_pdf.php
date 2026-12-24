<?php
session_start();

// Force login
$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    header("Location: ../auth/login.php");
    exit;
}

$bookingId = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;
if ($bookingId <= 0) {
    die("Invalid Booking ID specified.");
}

require_once __DIR__ . '/../../controllers/InvoiceController.php';

$role = $_SESSION['role'] ?? 'customer';

$controller = new InvoiceController();
$controller->downloadPDF($bookingId, $userId, $role);
