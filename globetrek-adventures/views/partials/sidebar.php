<?php
/**
 * Sidebar navigation partial.
 * Renders role‑based menu items defined in config/permissions.php with premium high-contrast light theme style layout.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$role = $_SESSION['role'] ?? 'customer';
$permissions = require __DIR__ . '/../../config/permissions.php';
$menuItems = $permissions[$role] ?? [];

// Get current request URI path to dynamically highlight the active menu selection
$currentPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
?>
<style>
    :root {
        --sb-bg: #ffffff;
        --sb-text: #2d3748;
        --sb-hover-bg: rgba(0, 168, 150, 0.06);
        --sb-active-bg: rgba(0, 168, 150, 0.12);
        --sb-brand-teal: #00a896;
        --sb-border: #e2e8f0;
    }
    .custom-light-sidebar {
        background-color: var(--sb-bg) !important;
        border-right: 1px solid var(--sb-border) !important;
        box-shadow: 4px 0 15px rgba(0, 0, 0, 0.02);
        min-width: 240px;
        max-width: 240px;
        height: 100vh;
        position: sticky;
        top: 0;
        z-index: 99;
        transition: all 0.3s ease;
    }
    .sb-link-item {
        color: var(--sb-text) !important;
        font-weight: 500;
        font-size: 0.95rem;
        display: flex;
        align-items: center;
        transition: all 0.2s ease;
    }
    .sb-link-item:hover {
        background-color: var(--sb-hover-bg) !important;
        color: var(--sb-brand-teal) !important;
        padding-left: 12px !important;
    }
    .sb-link-item.sb-active-item {
        background-color: var(--sb-active-bg) !important;
        color: var(--sb-brand-teal) !important;
        font-weight: 700;
        border-left: 4px solid var(--sb-brand-teal);
        border-radius: 0 8px 8px 0 !important;
    }
    .sb-icon-wrapper {
        width: 24px;
        display: inline-block;
        text-align: center;
    }
</style>

<nav class="sidebar custom-light-sidebar p-3 d-none d-md-flex flex-column">
    <div class="sidebar-header mb-4 px-2 pt-2">
        <a class="navbar-brand d-flex align-items-center text-dark" href="/globetrek-adventures/" style="pointer-events: none;">
            <i class="fa-solid fa-earth-americas me-2 fs-4" style="color: var(--sb-brand-teal);"></i>
            <span class="fw-bold text-dark font-heading" style="letter-spacing: -0.5px;">GlobeTrek Control</span>
        </a>
    </div>

    <?php if ($role === 'customer'): ?>
        <?php include __DIR__ . '/customer_sidebar.php'; ?>
    <?php else: ?>
        <ul class="nav flex-column gap-1 w-100">
            <?php foreach ($menuItems as $item): 
                $baseUrl = '/globetrek-adventures/';
                $targetUrl = $baseUrl . $item['url'];
                
                // Determine if this item path string segment matches current window location path
                $isActive = (strpos($currentPath, $item['url']) !== false || ($item['url'] === 'admin/dashboard' && strpos($currentPath, '/admin/dashboard') !== false));
                $activeClass = $isActive ? 'sb-active-item' : '';
                
                // Assign elegant contextual icon variants automatically if missing from permission file
                $iconClass = 'fa-solid fa-circle-dot';
                $labelLower = strtolower($item['label']);
                if (strpos($labelLower, 'dashboard') !== false) $iconClass = 'fa-solid fa-gauge-high';
                else if (strpos($labelLower, 'user') !== false) $iconClass = 'fa-solid fa-user-gear';
                else if (strpos($labelLower, 'staff') !== false) $iconClass = 'fa-solid fa-user-shield';
                else if (strpos($labelLower, 'hotel') !== false) $iconClass = 'fa-solid fa-hotel';
                else if (strpos($labelLower, 'transport') !== false) $iconClass = 'fa-solid fa-bus-simple';
                else if (strpos($labelLower, 'inquir') !== false) $iconClass = 'fa-solid fa-headset';
                else if (strpos($labelLower, 'report') !== false || strpos($labelLower, 'analytics') !== false) $iconClass = 'fa-solid fa-chart-line';
                else if (strpos($labelLower, 'logout') !== false) $iconClass = 'fa-solid fa-right-from-bracket';
            ?>
                <li class="nav-item">
                    <a class="nav-link sb-link-item px-3 py-2 rounded-3 <?=$activeClass?>" href="<?=htmlspecialchars($targetUrl)?>">
                        <span class="sb-icon-wrapper me-2 text-muted"><i class="<?=$iconClass?>" style="<?=$isActive ? 'color: var(--sb-brand-teal) !important;' : ''?>"></i></span>
                        <span><?=htmlspecialchars($item['label'])?></span>
                    </a>
                </li> 
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</nav>