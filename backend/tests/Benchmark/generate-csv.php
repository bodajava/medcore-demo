<?php

declare(strict_types=1);

/**
 * CLI CSV generator for the medication import scale benchmark.
 *
 * Usage:
 *   php tests/Benchmark/generate-csv.php 10000 /tmp/bench-10k.csv [invalidEvery] [offset]
 *
 * Produces a CSV with the same header layout as the smoke fixture used in
 * end-to-end tests. When invalidEvery is greater than zero, every Nth row
 * is invalid (empty names, leaving only an identifier) so the import
 * pipeline records a validation error for it.
 *
 * The offset shifts every identifier (GTIN, source code, SKU, registration
 * number) so distinct benchmark files never collide on fingerprints.
 */
if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only.\n");
    exit(1);
}

$rows = isset($argv[1]) ? (int) $argv[1] : 10000;
$output = $argv[2] ?? sprintf('/tmp/bench-%d.csv', $rows);
$invalidEvery = isset($argv[3]) ? (int) $argv[3] : 0;
$offset = isset($argv[4]) ? (int) $argv[4] : 0;

if ($rows < 1) {
    fwrite(STDERR, "rows must be >= 1\n");
    exit(1);
}

$headers = [
    'generic_name',
    'brand_name',
    'gtin',
    'source_code',
    'registration_number',
    'sku',
    'strength_value',
    'strength_unit',
    'dosage_form',
    'manufacturer',
    'atc_code',
];

$fh = fopen($output, 'wb');
if ($fh === false) {
    fwrite(STDERR, "cannot open {$output}\n");
    exit(1);
}

fputcsv($fh, $headers, ',', '"', '\\');

$t0 = hrtime(true);

for ($i = 1; $i <= $rows; $i++) {
    $n = $offset + $i;
    $invalid = $invalidEvery > 0 && $i % $invalidEvery === 0;

    $row = [
        $invalid ? '' : sprintf('Bench Generic %d', $n),
        $invalid ? '' : sprintf('Bench Brand %d', $n),
        sprintf('%013d', 1000000000000 + $n),
        sprintf('BENCH-%06d', $n),
        sprintf('REG-BENCH-%06d', $n),
        sprintf('SKU-BENCH-%06d', $n),
        '500',
        'mg',
        'Tablet',
        'Benchmark Pharma',
        'A01AA01',
    ];

    if ($invalid) {
        $row[0] = '';
        $row[1] = '';
    }

    fputcsv($fh, $row, ',', '"', '\\');
}

fclose($fh);

$ms = (int) round((hrtime(true) - $t0) / 1_000_000);

printf(
    "generated %d rows (%s, %.1f MB) in %d ms\n",
    $rows,
    $output,
    (float) filesize($output) / 1024 / 1024,
    $ms
);
