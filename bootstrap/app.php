<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['role' => \App\Http\Middleware\EnsureRole::class]);
        // Hari 8-9 SaaS: webhook Midtrans tanpa CSRF (diverifikasi signature_key).
        $middleware->validateCsrfTokens(except: ['/webhook/midtrans']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        // Kirim ulang link verifikasi dibatasi 1 menit sekali: kalau kena
        // throttle, kembalikan ke halaman verifikasi dengan pesan ramah
        // (bukan halaman error 429 polos). Route lain yang kena throttle
        // tetap memakai penanganan bawaan.
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if ($request->routeIs('verification.send')) {
                return back()->withErrors(['verifikasi' => 'Tautan verifikasi baru bisa dikirim ulang 1 menit sekali. Tunggu sebentar, lalu coba lagi.']);
            }

            return null;
        });
    })->create();
