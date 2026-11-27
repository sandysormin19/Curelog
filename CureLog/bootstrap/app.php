<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

foreach ([
    'APP_NAME', 'APP_ENV', 'APP_DEBUG', 'APP_URL', 'APP_KEY',
    'DB_CONNECTION', 'DB_URL', 'SESSION_DRIVER', 'CACHE_STORE',
    'QUEUE_CONNECTION', 'LOG_CHANNEL', 'SESSION_SECURE_COOKIE',
] as $name) {
    $value = getenv($name);

    if ($value !== false) {
        $value = trim((string) $value, "\xEF\xBB\xBF \t\n\r\0\x0B\"'");
        putenv($name.'='.$value);
        $_ENV[$name] = $value;
        $_SERVER[$name] = $value;
    }
}

$storagePath = getenv('VERCEL') ? sys_get_temp_dir().'/curelog-storage' : dirname(__DIR__).'/storage';

foreach ([
    $storagePath,
    $storagePath.'/app',
    $storagePath.'/framework',
    $storagePath.'/framework/cache',
    $storagePath.'/framework/sessions',
    $storagePath.'/framework/views',
    $storagePath.'/logs',
] as $directory) {
    if (! is_dir($directory)) {
        @mkdir($directory, 0775, true);
    }
}

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
            'partner' => \App\Http\Middleware\EnsureUserIsPartner::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\TrackUserActivity::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->create();

$app->useStoragePath($storagePath);

if (getenv('VERCEL') !== false) {
    $app->make('url')->forceScheme('https');
}

return $app;
