<?php
declare(strict_types=1);

function h(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

/** @return array<int, array{location_id:int, label:string}> */
function load_zone_options(PDO $pdo): array
{
    $stmt = $pdo->query(
        'SELECT location_id, borough, zone FROM taxi_zones ORDER BY borough, zone, location_id'
    );
    $out = [];
    foreach ($stmt->fetchAll() as $row) {
        $label = trim(($row['borough'] ?? '') . ' — ' . ($row['zone'] ?? ''));
        $out[] = [
            'location_id' => (int) $row['location_id'],
            'label' => $label !== '—' ? $label : (string) $row['location_id'],
        ];
    }
    return $out;
}

/** @return array<int, array{payment_type_id:int, description:string}> */
function load_payment_types(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT payment_type_id, description FROM payment_types ORDER BY payment_type_id');
    return array_map(static fn ($r) => [
        'payment_type_id' => (int) $r['payment_type_id'],
        'description' => (string) $r['description'],
    ], $stmt->fetchAll());
}

/** @return array<int, array{rate_code_id:int, description:string}> */
function load_rate_codes(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT rate_code_id, description FROM rate_codes ORDER BY rate_code_id');
    return array_map(static fn ($r) => [
        'rate_code_id' => (int) $r['rate_code_id'],
        'description' => (string) $r['description'],
    ], $stmt->fetchAll());
}
