<?php

namespace App\Http\Controllers;

use App\Services\Firebase\FirebaseCustomToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Issues a Firebase custom token for the signed-in user, so the client can call
 * signInWithCustomToken() before using Firestore. Used by the apps (Sanctum token, /api/v1) and by
 * the web panels (session, /firebase/token).
 */
class FirebaseTokenController extends Controller
{
    public function __invoke(Request $request, FirebaseCustomToken $tokens): JsonResponse
    {
        $user = $request->user();

        if (! $user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Your account is deactivated.',
            ], 403);
        }

        try {
            $issued = $tokens->for($user);
        } catch (RuntimeException $e) {
            Log::error('Firebase custom token could not be issued', ['user_id' => $user->id, 'error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Firebase sign-in is not available right now.',
            ], 503);
        }

        return response()->json([
            'success' => true,
            'message' => 'Firebase token issued.',
            'data' => [
                'token' => $issued['token'],
                'uid' => $issued['uid'],
                'role' => $issued['claims']['role'],
                'project_id' => config('services.firebase.project_id'),
                'expires_in' => FirebaseCustomToken::LIFETIME_SECONDS,
            ],
        ]);
    }
}
