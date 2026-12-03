<?php

use App\Http\Middleware\WebResponsePolicy;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(prepend: [WebResponsePolicy::class]);
        $middleware->redirectUsersTo(fn (Request $request) => route($request->user()?->can('access-admin') ? 'admin.overview' : 'workspace'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (PostTooLargeException $exception, Request $request) {
            if (! $request->is('app/bookings/*/materials', 'app/bookings/*/materials/*')) {
                return null;
            }

            $message = 'The upload request is too large. Return to the session and choose a file up to 10 MiB.';

            return $request->expectsJson() ? response()->json(['message' => $message], 413) : response($message, 413);
        });
        $exceptions->render(function (ValidationException $exception, Request $request): ?RedirectResponse {
            [$form, $fields] = match ($request->route()?->getName()) {
                'login.store' => ['login', ['identifier']],
                'register.store' => ['register', ['name', 'username', 'email']],
                default => $request->routeIs('workspace.materials.*')
                    ? ['workspace.bookings.show', []]
                    : [null, []],
            };

            if ($form === null || $request->expectsJson()) {
                return null;
            }

            $destination = $form === 'workspace.bookings.show'
                ? route($form, $request->route('booking')).'#learning-materials'
                : route($form);

            return redirect($destination)->withInput($request->only($fields))->withErrors($exception->errors(), $exception->errorBag);
        });
    })->create();
