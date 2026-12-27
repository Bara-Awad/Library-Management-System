<?php
/**
 * Bootstrap of the Library Management System.
 *
 * No framework is used: this file only registers a small autoloader that maps
 * a class name such as Lms\Control\LoanManager to the file
 * src/Control/LoanManager.php, and loads the helper functions.
 */
declare(strict_types=1);

spl_autoload_register(function (string $class): void {
    $prefix = 'Lms\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = __DIR__ . '/' . $relative . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require_once __DIR__ . '/helpers.php';
