<?php

// use Illuminate\Foundation\Application;
// use Illuminate\Foundation\Configuration\Exceptions;
// use Illuminate\Foundation\Configuration\Middleware;
// use Illuminate\Auth\AuthenticationException;

// return Application::configure(basePath: dirname(__DIR__))
//     ->withRouting(
//         web: __DIR__.'/../routes/web.php',
//         commands: __DIR__.'/../routes/console.php',
//         health: '/up',
//     )
//     ->withMiddleware(function (Middleware $middleware): void {
//         //
//          $middleware->appendToGroup('web', [
//         \App\Http\Middleware\SetLocale::class,
//     ]);

//     })
//      ->withExceptions(function ($exceptions) {
//         $exceptions->render(function (AuthenticationException $e, $request) {
//             return redirect()
//                 ->route('login')
//                 ->with('error', 'you must login first.');
//         });
//     })
//     ->withExceptions(function (Exceptions $exceptions): void {
        
//     })->create();
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Auth\AuthenticationException;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Daftar IP proxy ada di config/trustedproxy.php (dipasang di AppServiceProvider).
        // X-Forwarded-Host sengaja tidak dipercaya: Nginx tidak menimpanya, sehingga client bisa
        // memalsukan domain pada URL yang di-generate (termasuk tautan di pesan WA).
        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);

        // Web middleware group
        $middleware->appendToGroup('web', [
            \App\Http\Middleware\SetLocale::class,
            \App\Http\Middleware\SecurityHeaders::class,
            \App\Http\Middleware\EnsureAccountActive::class,
        ]);

        // Alias middleware (WAJIB Laravel 11/12)
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {

        $exceptions->render(function (AuthenticationException $e, $request) {
            // AJAX mendapat 401, bukan HTML halaman login
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            // guest() menyimpan halaman tujuan (mis. tautan tiket dari WA) untuk dibuka setelah login
            return redirect()
                ->guest(route('login'))
                ->with('error', 'you must login first.');
        });

    })
    ->create();