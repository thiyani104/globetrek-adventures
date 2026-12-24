<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Package.php';

function output($msg) {
    echo $msg . "\n";
}

output('--- Package Model Test ---');
try {
    $result = Package::all(1, 5, '');
    output('Fetched packages: ' . count($result['data']) . ' of total ' . $result['total']);
    if (!empty($result['data'])) {
        $first = $result['data'][0];
        $id = (int)$first['id'];
        output('First package ID: ' . $id);
        $detail = Package::find($id);
        if ($detail) {
            output('Detail fetched for ID ' . $id . ': ' . $detail['title']);
        } else {
            output('Failed to fetch detail for ID ' . $id);
        }
    } else {
        output('No packages found in database.');
    }
} catch (Exception $e) {
    output('Error: ' . $e->getMessage());
}
?>
