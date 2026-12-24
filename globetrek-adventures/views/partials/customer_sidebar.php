<?php
$baseUrl = '/globetrek-adventures/';
// Get the current clean URI path to automatically add an 'active' class to tabs
$currentUri = $_SERVER['REQUEST_URI'] ?? '';
?>
<style>
    :root {
        --sb-text-dark: #2d3748;
        --sb-teal-accent: #00a896;
        --sb-active-bg: rgba(0, 168, 150, 0.12);
        --sb-hover-bg: rgba(0, 168, 150, 0.06);
    }
    .sb-customer-link {
        color: var(--sb-text-dark) !important;
        font-weight: 500;
        font-size: 0.95rem;
        transition: all 0.2s ease;
    }
    .sb-customer-link:hover {
        background-color: var(--sb-hover-bg) !important;
        color: var(--sb-teal-accent) !important;
        padding-left: 16px !important;
    }
    .sb-customer-link.sb-customer-active {
        background-color: var(--sb-active-bg) !important;
        color: var(--sb-teal-accent) !important;
        font-weight: 700;
        border-left: 4px solid var(--sb-teal-accent);
        border-radius: 0 8px 8px 0 !important;
    }
    .sb-customer-link i {
        color: #718096;
        transition: color 0.2s ease;
    }
    .sb-customer-link:hover i,
    .sb-customer-link.sb-customer-active i {
        color: var(--sb-teal-accent) !important;
    }
</style>

<ul class="nav flex-column font-body gap-1 w-100 p-0">
    <li class="nav-item">
        <a class="nav-link sb-customer-link px-3 py-2 rounded-3 <?= (strpos($currentUri, 'dashboard') !== false) ? 'sb-customer-active' : '' ?>" href="<?= $baseUrl ?>dashboard">
            <i class="fa-solid fa-chart-pie me-2.5" style="width: 20px;"></i> Dashboard
        </a>
    </li>
    
    <li class="nav-item">
        <a class="nav-link sb-customer-link px-3 py-2 rounded-3 <?= (strpos($currentUri, 'packages') !== false || strpos($currentUri, 'package') !== false) ? 'sb-customer-active' : '' ?>" href="<?= $baseUrl ?>packages">
            <i class="fa-solid fa-map-location-dot me-2.5" style="width: 20px;"></i> Tour Packages
        </a>
    </li>
    
    <li class="nav-item">
        <a class="nav-link sb-customer-link px-3 py-2 rounded-3 <?= (strpos($currentUri, 'transport') !== false && strpos($currentUri, 'hotels') === false) ? 'sb-customer-active' : '' ?>" href="<?= $baseUrl ?>transport">
            <i class="fa-solid fa-car me-2.5" style="width: 20px;"></i> Book Transport
        </a>
    </li>
    
    <li class="nav-item">
        <a class="nav-link sb-customer-link px-3 py-2 rounded-3 <?= (strpos($currentUri, 'hotels') !== false || strpos($currentUri, 'hotel') !== false) ? 'sb-customer-active' : '' ?>" href="<?= $baseUrl ?>hotels">
            <i class="fa-solid fa-hotel me-2.5" style="width: 20px;"></i> Book Hotels
        </a>
    </li>
    
    <li class="nav-item">
        <a class="nav-link sb-customer-link px-3 py-2 rounded-3 <?= (strpos($currentUri, 'inquiries') !== false) ? 'sb-customer-active' : '' ?>" href="<?= $baseUrl ?>inquiries">
            <i class="fa-solid fa-circle-question me-2.5" style="width: 20px;"></i> My Inquiries
        </a>
    </li>
    
    <li class="nav-item">
        <a class="nav-link sb-customer-link px-3 py-2 rounded-3 <?= (strpos($currentUri, 'wishlist') !== false) ? 'sb-customer-active' : '' ?>" href="<?= $baseUrl ?>wishlist">
            <i class="fa-solid fa-heart me-2.5" style="width: 20px;"></i> Wishlist
        </a>
    </li>
</ul>