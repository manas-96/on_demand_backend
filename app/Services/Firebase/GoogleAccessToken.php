<?php

namespace App\Services\Firebase;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * OAuth2 access token for the Firebase service account (FCM HTTP v1 and Firestore REST), signed
 * with the service account key and cached for 55 minutes.
 */
class GoogleAccessToken
{
    public const CACHE_KEY = 'fcm_oauth2_access_token';

    public function __construct(private ServiceAccount $serviceAccount) {}

    public function get(): ?string
    {
        $cachedToken = Cache::get(self::CACHE_KEY);
        if ($cachedToken !== null && is_string($cachedToken)) {
            return $cachedToken;
        }

        try {
            $now = time();
            $jwt = $this->serviceAccount->signJwt([
                'iss' => $this->serviceAccount->credentials()['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging https://www.googleapis.com/auth/datastore',
                'aud' => 'https://oauth2.googleapis.com/token',
                'exp' => $now + 3600,
                'iat' => $now,
            ]);

            $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            if ($response->successful()) {
                $token = $response->json('access_token');
                if (! empty($token)) {
                    Cache::put(self::CACHE_KEY, $token, 3300);

                    return $token;
                }
            }

            Log::error('GoogleAccessToken: OAuth2 token exchange failed.', ['body' => $response->body()]);

            return null;
        } catch (Throwable $e) {
            Log::error('GoogleAccessToken: Failed to generate access token.', ['error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Drop the cached token, e.g. after Google answered 401.
     */
    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
