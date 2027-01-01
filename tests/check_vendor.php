<?php
/**
 * Checks that the committed vendor/ tree matches composer.lock.
 *
 * vendor/ is deployed without running Composer, so a lock-only update would
 * pass "composer audit" while the old, possibly vulnerable code still ships.
 *
 * Run: php tests/check_vendor.php [project root]
 */

declare(strict_types=1);

/** @return array<string,string> package name => "version (dist reference)" */
function package_versions(string $file, array $sections): array {
    $data = json_decode((string)@file_get_contents($file), true);
    if (!is_array($data) || !isset($data['packages'])) {
        fwrite(STDERR, "Nicht lesbar: $file\n");
        exit(1);
    }
    $versions = [];
    foreach ($sections as $section) {
        foreach ($data[$section] ?? [] as $package) {
            $reference = $package['dist']['reference'] ?? $package['source']['reference'] ?? '-';
            $versions[$package['name']] = $package['version'] . ' (' . $reference . ')';
        }
    }
    return $versions;
}

$root = $argv[1] ?? dirname(__DIR__);
$locked = package_versions($root . '/composer.lock', ['packages', 'packages-dev']);
$installed = package_versions($root . '/vendor/composer/installed.json', ['packages']);

$errors = [];
foreach ($locked + $installed as $name => $_) {
    $want = $locked[$name] ?? 'nicht vorhanden';
    $have = $installed[$name] ?? 'nicht vorhanden';
    if ($want !== $have) {
        $errors[] = "$name: composer.lock $want, vendor/ $have";
    } elseif (!is_dir($root . '/vendor/' . $name)) {
        $errors[] = "$name: Verzeichnis vendor/$name fehlt";
    }
}

if ($errors) {
    echo "vendor/ passt nicht zu composer.lock:\n  " . implode("\n  ", $errors) . "\n";
    echo "Bitte 'composer install' ausführen und vendor/ mit einchecken.\n";
    exit(1);
}
echo 'vendor/ passt zu composer.lock (' . count($locked) . " Pakete)\n";
