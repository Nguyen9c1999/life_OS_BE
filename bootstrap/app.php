<?php

use App\Http\Middleware\WorkspaceVersion;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', api: __DIR__.'/../routes/api.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->alias(['workspace.version' => WorkspaceVersion::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request, Throwable $e) => $request->is('api/*') || $request->expectsJson());
        $exceptions->render(function (QueryException $e, Request $r) {
            if ($r->is('api/*')) {
                return response()->json(['message' => 'Không thể ghi dữ liệu. Kiểm tra dữ liệu trùng hoặc liên kết không hợp lệ.', 'code' => 'DATABASE_CONFLICT'], 409);
            }
        });
    })->create();
