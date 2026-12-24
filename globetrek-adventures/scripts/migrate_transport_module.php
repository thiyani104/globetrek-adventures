<?php
/**
 * Migration runner for the Transport Booking extension.
 * Executes all *.php migration files in the same directory in alphabetical order.
 */
$files = glob(__DIR__ . '/*.php');
// Exclude this runner file itself
$files = array_filter($files, fn($f) => basename($f) !== 'migrate_transport_module.php');
if (empty($files)) {
    echo "No migration files found.\n";
    exit;
}
foreach ($files as $file) {
    echo "Running migration: {$file}\n";
    require $file; // each migration script should echo its own status
    echo "Finished: {$file}\n";
}
?>
