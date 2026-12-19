<?php

namespace App\Modules\ACL\Http\Middleware;

use App\Modules\ACL\Services\GlobalPermissionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckGlobalPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        abort_unless($user, 401);

        $allowed = app(GlobalPermissionService::class)->allows($user, $permission);

        if (! $allowed && $request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to perform this action.',
            ], 403);
        }

        abort_unless($allowed, 403, 'You do not have permission to perform this action.');

        return $next($request);
    }
}
