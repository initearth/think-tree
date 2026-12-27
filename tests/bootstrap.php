<?php

declare(strict_types=1);

/**
 * 测试引导：优先使用包内 Composer 自动加载，否则注册轻量 PSR-4 加载器与 ThinkPHP 门面桩。
 */

$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
} else {
    spl_autoload_register(static function (string $class): void {
        $prefix = 'InitEarth\\ThinkTree\\';
        if (!str_starts_with($class, $prefix)) {
            return;
        }

        $path = dirname(__DIR__) . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($path)) {
            require_once $path;
        }
    });
}

if (!class_exists('think\\facade\\Config')) {
    require __DIR__ . '/stubs.php';
}
