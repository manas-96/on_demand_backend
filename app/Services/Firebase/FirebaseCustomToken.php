<?php

namespace App\Services\Firebase;

use App\Models\User;

/**
 * Firebase Authentication custom tokens for our users, so the apps and web panels can sign in to
 * Firebase as the same person they are on the backend and Firestore rules can check who they are.
 *
 * - uid: the backend user id as text (e.g. "45"), the value already stored in Firestore as
 *   customer_id / sender_id. One email can have several accounts (one per role); each has its own id.
 * - claims: `role` (customer, provider, technician, admin) and `user_id`, readable in rules as
 *   request.auth.token.role / request.auth.token.user_id.
 *
 * The client exchanges the token with signInWithCustomToken(); it must be used within an hour.
 *
 * @see https://firebase.google.com/docs/auth/admin/create-custom-tokens#create_custom_tokens_using_a_third-party_jwt_library
 */
class FirebaseCustomToken
{
    public const LIFETIME_SECONDS = 3600;

    private const AUDIENCE = 'https://identitytoolkit.googleapis.com/google.identity.identitytoolkit.v1.IdentityToolkit';

    public function __construct(private ServiceAccount $serviceAccount) {}

    public static function uidFor(User $user): string
    {
        return (string) $user->id;
    }

    /**
     * @return array{token: string, uid: string, claims: array{role: string, user_id: int}, expires_at: int}
     */
    public function for(User $user): array
    {
        $now = time();
        $email = $this->serviceAccount->credentials()['client_email'];
        $claims = [
            'role' => $user->role->value,
            'user_id' => $user->id,
        ];

        $token = $this->serviceAccount->signJwt([
            'iss' => $email,
            'sub' => $email,
            'aud' => self::AUDIENCE,
            'iat' => $now,
            'exp' => $now + self::LIFETIME_SECONDS,
            'uid' => self::uidFor($user),
            'claims' => $claims,
        ]);

        return [
            'token' => $token,
            'uid' => self::uidFor($user),
            'claims' => $claims,
            'expires_at' => $now + self::LIFETIME_SECONDS,
        ];
    }
}
