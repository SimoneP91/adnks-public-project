<?php
/**
 * Minimal autoloader per PhpSpreadsheet e dipendenze vendorizzate.
 */

$prefixes = [
    'PhpOffice\\PhpSpreadsheet\\' => __DIR__ . '/src/PhpSpreadsheet/',
    'Psr\\SimpleCache\\' => __DIR__ . '/vendor/psr/simple-cache/src/',
    'ZipStream\\' => __DIR__ . '/vendor/ZipStream/',
];

spl_autoload_register(static function (string $class) use ($prefixes): void {
    foreach ($prefixes as $prefix => $baseDir) {
        if (strpos($class, $prefix) !== 0) {
            continue;
        }

        $relative = substr($class, strlen($prefix));
        $relativePath = str_replace('\\', DIRECTORY_SEPARATOR, $relative) . '.php';
        $path = $baseDir . $relativePath;

        if (is_file($path)) {
            require $path;
        }
        return;
    }
});
