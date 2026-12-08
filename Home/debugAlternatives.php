<?php
declare(strict_types=1);

require_once __DIR__ . '/../Api/auth.php';

$app = flashfood_application($conn);

header('Content-Type: text/plain; charset=utf-8');

$products = $app->catalog()->items([]);

foreach ($products as $product) {
    $climate = $product['_sig']['co2'] ?? [];

    $rank = (int) ($climate['rank'] ?? 0);

    $label = match ($rank) {
        1 => 'LOW',
        2 => 'MEDIUM',
        3 => 'HIGH',
        default => 'UNKNOWN'
    };

    echo 'ID: ' . $product['id'];
    echo ' | ' . $product['title'];
    echo ' | ' . $label;
    echo ' | CO2e/kg: '
        . ($climate['per_kg'] ?? 'N/A');
    echo PHP_EOL;
}
