<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Technician job API gate: technicians, and providers who also do jobs themselves (self technician profile).
 */
class EnsureUserCanWorkJobs
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user?->is_active) {
            return response()->json(['success' => false, 'code' => 'account_deactivated', 'message' => 'Your account is deactivated.'], 403);
        }

        if (! $user->canWorkJobs()) {
            return response()->json([
                'success' => false,
                'code' => 'cannot_work_jobs',
                'message' => $user->isProvider()
                    ? 'Turn on "I also do jobs" in your profile to work jobs yourself.'
                    : 'Unauthorized actor.',
            ], 403);
        }

        return $next($request);
    }
}
