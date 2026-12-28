<?php

namespace App\Http\Middleware;

use App\Domain\Pos\PosAccess;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class RequirePosStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        $actor = Auth::guard('web')->user();
        if (! $actor) {
            return $request->expectsJson() ? response()->json(['message' => 'Kassaga qayta kiring.'], 401) : redirect()->route('pos.login');
        }
        abort_unless(PosAccess::sell($actor) || PosAccess::manage($actor) || PosAccess::labels($actor), 403);

        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
