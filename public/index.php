<?php

declare(strict_types=1);

header('Content-Type: text/html; charset=utf-8');

$phpVersion = PHP_VERSION;
$xdebugMode = ini_get('xdebug.mode');
// Xdebug 3 often reports an empty string when mode=off.
$xdebugMode = ($xdebugMode === false || $xdebugMode === '') ? 'off' : $xdebugMode;
$serverName = $_SERVER['SERVER_NAME'] ?? 'unknown';

echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Laravel Bill Tracker — Docker</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 40rem; margin: 3rem auto; padding: 0 1rem; line-height: 1.5; }
        code { background: #f4f4f5; padding: 0.1rem 0.35rem; border-radius: 0.25rem; }
    </style>
</head>
<body>
    <h1>Docker stack is up</h1>
    <p>Placeholder page until the Laravel application is installed.</p>
    <ul>
        <li>Host: <code>{$serverName}</code></li>
        <li>PHP: <code>{$phpVersion}</code></li>
        <li>Xdebug mode: <code>{$xdebugMode}</code></li>
    </ul>
</body>
</html>
HTML;
