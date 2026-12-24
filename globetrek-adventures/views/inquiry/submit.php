<?php
declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Submit Inquiry</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@sweetalert2/theme-bootstrap-4@5/bootstrap-4.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <?php $csrf = csrf_token(); ?>
    <meta name="csrf-token" content="<?=htmlspecialchars($csrf)?>">
    <script src="/globetrek-adventures/public/js/inquiry-customer.js" defer></script>
</head>
<body class="bg-light">
<div class="container py-5">
    <h2 class="mb-4">Submit New Inquiry</h2>
    <form id="inquiry-form">
        <div class="mb-3">
            <label for="subject" class="form-label">Subject</label>
            <input type="text" class="form-control" id="subject" name="subject" required>
        </div>
        <div class="mb-3">
            <label for="message" class="form-label">Message</label>
            <textarea class="form-control" id="message" name="message" rows="5" required></textarea>
        </div>
        <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrf)?>">
        <button type="submit" class="btn btn-primary">Send Inquiry</button>
    </form>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
