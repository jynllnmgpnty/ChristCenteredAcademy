<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// 1. Dynamically locate the Laravel project base path (where vendor/ and bootstrap/ live)
$basePath = null;
$possibleBases = [
    dirname(__DIR__),                 // Standard Laravel public/ directory
    __DIR__,                          // Fallback if served from root directory
    dirname(dirname(__DIR__)),        // Fallback if nested two levels deep
];

foreach ($possibleBases as $candidate) {
    if ($candidate && file_exists($candidate . '/vendor/autoload.php') && file_exists($candidate . '/bootstrap/app.php')) {
        $basePath = $candidate;
        break;
    }
}

// Fallback search upward
if (!$basePath) {
    $curr = __DIR__;
    for ($i = 0; $i < 4; $i++) {
        if (file_exists($curr . '/vendor/autoload.php') && file_exists($curr . '/bootstrap/app.php')) {
            $basePath = $curr;
            break;
        }
        $parent = dirname($curr);
        if ($parent === $curr) break;
        $curr = $parent;
    }
}

if (!$basePath) {
    header('Content-Type: text/plain; charset=utf-8', true, 500);
    echo "Application Bootstrap Notice:\n";
    echo "Could not locate Laravel base directory containing vendor/autoload.php.\n";
    echo "Current Script Directory: " . __DIR__ . "\n";
    echo "Document Root: " . ($_SERVER['DOCUMENT_ROOT'] ?? 'unknown') . "\n";
    echo "Please verify Composer dependencies are installed and the web root points to public/.\n";
    exit(1);
}

// 2. Check for maintenance mode
if (file_exists($maintenance = $basePath . '/storage/framework/maintenance.php')) {
    require $maintenance;
}

// 3. Ensure critical runtime storage directories exist on shared hosting
$requiredRuntimeDirs = [
    $basePath . '/storage/framework/sessions',
    $basePath . '/storage/framework/views',
    $basePath . '/storage/framework/cache/data',
    $basePath . '/storage/logs',
    $basePath . '/storage/app/public',
    $basePath . '/storage/app/public/avatars',
    $basePath . '/storage/app/public/students/profiles',
    $basePath . '/bootstrap/cache',
];
foreach ($requiredRuntimeDirs as $runtimeDir) {
    if (!is_dir($runtimeDir)) {
        @mkdir($runtimeDir, 0775, true);
    }
}

// Attempt to create public/storage symlink if missing on shared hosting
$publicStorageLink = __DIR__ . '/storage';
$publicStorageTarget = $basePath . '/storage/app/public';
if (!file_exists($publicStorageLink) && is_dir($publicStorageTarget)) {
    @symlink($publicStorageTarget, $publicStorageLink);
}

try {
    // 4. Register the Composer autoloader
    require $basePath . '/vendor/autoload.php';

    // 5. Bootstrap Laravel and handle the incoming request
    /** @var Application $app */
    $app = require_once $basePath . '/bootstrap/app.php';

    $app->handleRequest(Request::capture());
} catch (\Throwable $e) {
    if (isset($_GET['debug']) || env('APP_DEBUG', false)) {
        header('Content-Type: text/plain; charset=utf-8', true, 500);
        echo "Laravel Boot Exception:\n";
        echo $e->getMessage() . "\n\n";
        echo "File: " . $e->getFile() . " (Line: " . $e->getLine() . ")\n\n";
        echo "Stack Trace:\n" . $e->getTraceAsString();
        exit(1);
    }
    throw $e;
}
