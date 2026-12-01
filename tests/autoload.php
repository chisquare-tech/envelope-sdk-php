<?php
// Composer's autoloader when installed; otherwise a PSR-4 loader for src/.
if (is_file(__DIR__ . '/../vendor/autoload.php')) {
    require __DIR__ . '/../vendor/autoload.php';
    return;
}
spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'Envelope\\')) {
        $f = __DIR__ . '/../src/' . str_replace('\\', '/', substr($class, 9)) . '.php';
        if (is_file($f)) {
            require $f;
        }
    }
});
