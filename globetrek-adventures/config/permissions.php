<?php
/**
 * Role-based navigation permissions configuration.
 *
 * Defines the sidebar menu items that each role (customer, staff, admin)
 * is allowed to see. Each item includes a label and the target URL.
 */
return [
    'customer' => [
        ['label' => 'Dashboard', 'url' => 'dashboard'],
        ['label' => 'Tour Packages', 'url' => 'packages'],
        ['label' => 'Book Transport', 'url' => 'transport/book'],
        ['label' => 'Book Hotels', 'url' => 'transport'], 
        ['label' => 'My Bookings', 'url' => 'bookings'],
        ['label' => 'My Inquiries', 'url' => 'inquiries'],
        ['label' => 'Wishlist', 'url' => 'wishlist'],
        ['label' => 'Notifications', 'url' => 'notifications'],
        ['label' => 'Profile Settings', 'url' => 'profile'],
        ['label' => 'Logout', 'url' => 'login'], 
    ],
    'staff' => [
        ['label' => 'Dashboard', 'url' => 'staff/dashboard'],
        ['label' => 'Booking Management', 'url' => 'staff/bookings'],
        ['label' => 'Hotel Management', 'url' => 'hotels'],
        ['label' => 'Transport Management', 'url' => 'transport'],
        ['label' => 'Inquiry Management', 'url' => 'staff/inquiries'],
        ['label' => 'Logout', 'url' => 'login'],
    ],
    'admin' => [
        ['label' => 'Dashboard', 'url' => 'admin/dashboard'],
        ['label' => 'User Management', 'url' => 'admin/users'],
        ['label' => 'Staff Management', 'url' => 'staff/manage'],
        ['label' => 'Hotel Management', 'url' => 'hotels'],
        ['label' => 'Transport Management', 'url' => 'transport'],
        ['label' => 'Inquiry Management', 'url' => 'admin/inquiries'],
        ['label' => 'Reports', 'url' => 'admin/reports'],
        ['label' => 'Logout', 'url' => 'login'],
    ],
];