<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectUsersTo(fn (Request $request) => route('home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['token']);

        $exceptions->render(function (PostTooLargeException $exception, Request $request) {
            if ($request->getRealMethod() !== 'POST' || ! preg_match('#^restaurants(?:/(\d+))?$#', $request->path(), $matches)) {
                return null;
            }

            $message = '写真の容量が大きすぎます。店舗・料理写真は1枚5 MiB以内で選び直してください。';
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 413);
            }

            $formUrl = isset($matches[1])
                ? route('restaurants.edit', ['restaurant' => $matches[1]])
                : route('restaurants.create');

            return response()->view('errors.restaurant-upload-too-large', compact('message', 'formUrl'), 413);
        });

        $exceptions->render(function (HttpException $exception, Request $request): ?RedirectResponse {
            if (! $request->routeIs('login.store') || $request->expectsJson()
                || ! ($exception->getPrevious() instanceof TokenMismatchException)) {
                return null;
            }

            return redirect()->route('login')->withErrors([
                'employee_id' => 'ログイン画面の有効期限が切れました。もう一度入力してください。',
            ]);
        });
    })->create();
