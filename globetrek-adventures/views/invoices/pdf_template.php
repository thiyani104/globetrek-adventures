<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice - <?= htmlspecialchars($invoice['invoice_number']) ?></title>
    <style>
        body {
            font-family: 'Helvetica Neue', 'Helvetica', Helvetica, Arial, sans-serif;
            color: #222831;
            line-height: 1.5;
            font-size: 13px;
            margin: 0;
            padding: 0;
        }
        .invoice-box {
            max-width: 800px;
            margin: auto;
            padding: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }
        td {
            padding: 6px;
            vertical-align: top;
        }
        .header {
            border-bottom: 2px solid #008B8B;
            padding-bottom: 20px;
            margin-bottom: 25px;
        }
        .brand {
            font-size: 24px;
            font-weight: bold;
            color: #008B8B;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .brand-sub {
            font-size: 11px;
            color: #777;
            margin-top: 5px;
        }
        .title {
            font-size: 20px;
            font-weight: bold;
            color: #222831;
            text-align: right;
        }
        .invoice-details {
            font-size: 12px;
            color: #555;
            text-align: right;
            margin-top: 8px;
        }
        .billing-section {
            margin-bottom: 30px;
        }
        .billing-title {
            font-size: 12px;
            font-weight: bold;
            color: #777;
            text-transform: uppercase;
            border-bottom: 1px solid #ddd;
            padding-bottom: 5px;
            margin-bottom: 10px;
        }
        .ledger-table {
            margin-bottom: 30px;
        }
        .ledger-table th {
            background-color: #008B8B;
            color: #ffffff;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 11px;
            padding: 8px;
        }
        .ledger-table td {
            padding: 10px 8px;
            border-bottom: 1px solid #eeeeee;
        }
        .total-section {
            width: 300px;
            margin-left: auto;
            margin-bottom: 40px;
        }
        .total-row {
            border-bottom: 1px solid #eeeeee;
            font-size: 12px;
        }
        .total-row-grand {
            border-top: 1px solid #008B8B;
            font-size: 16px;
            font-weight: bold;
            color: #008B8B;
        }
        .notes-section {
            border-top: 1px solid #eeeeee;
            padding-top: 15px;
            font-size: 11px;
            color: #777;
        }
        .watermark {
            font-size: 60px;
            font-weight: bold;
            color: #198754;
            opacity: 0.1;
            text-align: center;
            margin: 30px 0;
            letter-spacing: 5px;
        }
        .watermark-unpaid {
            color: #dc3545;
        }
        .watermark-cancelled {
            color: #6c757d;
        }
    </style>
</head>
<body>

<div class="invoice-box">
    <!-- Header Grid -->
    <table class="header">
        <tr>
            <td>
                <span class="brand">GlobeTrek Adventures</span>
                <div class="brand-sub">
                    100 Adventure Parkway, Suite 500<br>
                    San Francisco, CA 94103<br>
                    support@globetrek.com | +1 (800) 555-8735
                </div>
            </td>
            <td style="text-align: right;">
                <div class="title">INVOICE STATEMENT</div>
                <div class="invoice-details">
                    <strong>Invoice #:</strong> <?= htmlspecialchars($invoice['invoice_number']) ?><br>
                    <strong>Issue Date:</strong> <?= date('M d, Y', strtotime($invoice['issue_date'] ?? date('Y-m-d H:i:s'))) ?><br>
                    <strong>Due Date:</strong> <?= date('M d, Y', strtotime($invoice['due_date'])) ?><br>
                    <?php if (!empty($invoice['payment_date'])): ?>
                        <strong>Payment Date:</strong> <?= date('M d, Y H:i', strtotime($invoice['payment_date'])) ?><br>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
    </table>

    <!-- Billing Info Grid -->
    <table class="billing-section">
        <tr>
            <td style="width: 50%;">
                <div class="billing-title">Billed To</div>
                <strong><?= htmlspecialchars($invoice['customer_name']) ?></strong><br>
                Email: <?= htmlspecialchars($invoice['customer_email']) ?><br>
                Phone: <?= htmlspecialchars($invoice['customer_phone'] ?? 'N/A') ?>
            </td>
            <td style="width: 50%;">
                <div class="billing-title">Payment Information</div>
                <strong>Method:</strong> <?= !empty($invoice['payment_method']) ? strtoupper(str_replace('_', ' ', $invoice['payment_method'])) : 'UNPAID' ?><br>
                <strong>Ref Reference:</strong> <?= !empty($invoice['transaction_reference']) ? htmlspecialchars($invoice['transaction_reference']) : 'N/A' ?><br>
                <strong>Status:</strong> <span style="text-transform: uppercase; font-weight: bold; color: <?= $invoice['status'] === 'paid' ? '#198754' : '#dc3545' ?>;"><?= htmlspecialchars($invoice['status'] ?? 'unpaid') ?></span>
            </td>
        </tr>
    </table>

    <!-- Itemized Ledger -->
    <table class="ledger-table">
        <thead>
            <tr>
                <th style="width: 55%;">Description</th>
                <th style="width: 15%; text-align: center;">Rate</th>
                <th style="width: 10%; text-align: center;">Qty</th>
                <th style="width: 20%; text-align: right;">Total</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <strong><?= htmlspecialchars($invoice['package_title']) ?></strong><br>
                    <span style="font-size: 11px; color: #555;">Travel Date: <?= date('M d, Y', strtotime($invoice['travel_date'])) ?></span>
                </td>
                <td style="text-align: center;">$<?= number_format((float)$invoice['package_price'], 2) ?></td>
                <td style="text-align: center;"><?= $invoice['number_of_travelers'] ?></td>
                <td style="text-align: right; font-weight: bold;">$<?= number_format((float)$invoice['package_price'] * $invoice['number_of_travelers'], 2) ?></td>
            </tr>
        </tbody>
    </table>

    <!-- Calculation Aggregates Grid -->
    <table class="total-section">
        <tr class="total-row">
            <td style="text-align: left; padding: 5px;">Subtotal</td>
            <td style="text-align: right; padding: 5px; font-weight: bold;">$<?= number_format((float)$invoice['subtotal'], 2) ?></td>
        </tr>
        <tr class="total-row">
            <td style="text-align: left; padding: 5px;">VAT / Tax (10%)</td>
            <td style="text-align: right; padding: 5px; font-weight: bold;">$<?= number_format((float)$invoice['tax'], 2) ?></td>
        </tr>
        <?php if ((float)$invoice['discount'] > 0): ?>
            <tr class="total-row" style="color: #dc3545;">
                <td style="text-align: left; padding: 5px;">Discount</td>
                <td style="text-align: right; padding: 5px; font-weight: bold;">-$<?= number_format((float)$invoice['discount'], 2) ?></td>
            </tr>
        <?php endif; ?>
        <tr class="total-row-grand">
            <td style="text-align: left; padding: 10px 5px;">Grand Total</td>
            <td style="text-align: right; padding: 10px 5px;">$<?= number_format((float)$invoice['total_amount'], 2) ?></td>
        </tr>
    </table>

    <!-- Watermark Stamp -->
    <?php if (($invoice['status'] ?? 'unpaid') === 'paid'): ?>
        <div class="watermark">★ PAID ★</div>
    <?php elseif (($invoice['status'] ?? 'unpaid') === 'cancelled'): ?>
        <div class="watermark watermark-cancelled">CANCELLED</div>
    <?php else: ?>
        <div class="watermark watermark-unpaid">UNPAID</div>
    <?php endif; ?>

    <!-- Notes & Terms -->
    <div class="notes-section">
        <strong>Customer Terms & Notes:</strong>
        <p style="margin: 5px 0 0 0; line-height: 1.4;">
            Please retain this official document as confirmation of your travel booking and payments.
            All bookings are governed by GlobeTrek Adventures terms of service. For any inquiries, adjustments, guide allocation, or refund requests, please reference the Invoice Number shown above.
        </p>
    </div>
</div>

</body>
</html>
