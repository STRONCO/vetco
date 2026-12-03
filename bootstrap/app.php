<?php

use App\Core\Http\Middleware\EnsureUserType;
use App\Core\Http\Middleware\ResolveClinicContext;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->redirectGuestsTo(fn (Request $request): string => $request->is('portal*')
            ? route('portal.login')
            : route('login'));

        $middleware->alias([
            'clinic.context' => ResolveClinicContext::class,
            'user.type' => EnsureUserType::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson(),
        );

        $handleCsrfMismatch = static function (Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Tu sesión de seguridad expiró por inactividad. Recarga la página e intenta nuevamente.',
                ], 419);
            }

            if ($request->hasSession()) {
                $request->session()->regenerateToken();
            }

            return redirect()
                ->back(fallback: route('home'))
                ->withInput($request->except(['_token', 'password', 'password_confirmation', 'portal_password']))
                ->withErrors([
                    'csrf' => 'El formulario permaneció abierto demasiado tiempo y renovamos tu token de seguridad. Tus datos se conservaron; vuelve a presionar Guardar.',
                ]);
        };

        $exceptions->render(fn (TokenMismatchException $e, Request $request) => $handleCsrfMismatch($request));

        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) {
            if ($request->isMethod('GET') && ! $request->expectsJson() && ! $request->is('api/*')) {
                return response()->view('errors.404', [], 404);
            }

            return null;
        });

        $exceptions->render(function (HttpException $e, Request $request) use ($handleCsrfMismatch) {
            if ($e->getStatusCode() === 419) {
                return $handleCsrfMismatch($request);
            }

            return null;
        });
    })->create();
