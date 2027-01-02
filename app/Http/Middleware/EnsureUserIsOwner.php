<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->role !== UserRole::Owner) {
            return response()->json([
                'message' => __('This action is allowed for the library owner only.'),
            ], 403);
        }

        return $next($request);
    }
}