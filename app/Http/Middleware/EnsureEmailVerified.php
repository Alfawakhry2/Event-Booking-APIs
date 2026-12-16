<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmailVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()->email_verified_at === null) {
            return response()->json([
                'message' => 'Please verify your email first'
            ], 403);
        }

        return $next($request);
    }
}
