<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use DLRoute\Requests\Route;
use DLRoute\Test\TestController;

Route::get(
    route: '/performance',
    controller: [TestController::class, 'index']
);

$project_root = __DIR__ . DIRECTORY_SEPARATOR;
$current_script = realpath(__FILE__);

/**
 * @return string[]
 */
function referenced_classes(string $file): array {
    $source = file_get_contents($file);
    preg_match_all('/^use\s+([A-Za-z0-9_\\\\]+)(?:\s+as\s+\w+)?;/m', $source, $matches);

    return $matches[1];
}

$visited = [];

do {
    $found_new_file = false;

    foreach (get_included_files() as $file) {
        if (isset($visited[$file]) || $file === $current_script) {
            continue;
        }

        if (!str_starts_with($file, $project_root) || str_contains($file, '/vendor/composer/')) {
            continue;
        }

        $visited[$file] = true;
        $found_new_file = true;

        foreach (referenced_classes($file) as $class_name) {
            class_exists($class_name) || interface_exists($class_name) || trait_exists($class_name) || enum_exists($class_name);
        }
    }
} while ($found_new_file);

foreach (get_included_files() as $file) {
    if ($file === $current_script) {
        continue;
    }

    if (!str_starts_with($file, $project_root)) {
        continue;
    }

    if (str_contains($file, '/vendor/composer/') || str_ends_with($file, '/vendor/autoload.php')) {
        continue;
    }

    $relative_path = substr($file, strlen($project_root));

    echo "require_once __DIR__ . '/../{$relative_path}';\n";
}