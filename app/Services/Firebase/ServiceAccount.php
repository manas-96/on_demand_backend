<?php

namespace App\Services\Firebase;

use RuntimeException;

/**
 * The Firebase service account from config('services.firebase.credentials'): reads the JSON key
 * file and signs RS256 JWTs with it (Google OAuth assertions and Firebase custom tokens).
 */
class ServiceAccount
{
    /**
     * @var array{client_email: string, private_key: string, project_id: ?string}|null
     */
    private ?array $credentials = null;

    /**
     * @return array{client_email: string, private_key: string, project_id: ?string}
     *
     * @throws RuntimeException when the key file is missing or malformed
     */
    public function credentials(): array
    {
        if ($this->credentials !== null) {
            return $this->credentials;
        }

        $path = (string) config('services.firebase.credentials');

        if ($path !== '' && ! str_starts_with($path, '/') && ! str_starts_with($path, '\\') && ! preg_match('#^[a-zA-Z]:#', $path)) {
            $path = base_path($path);
        }

        if ($path === '' || ! is_file($path)) {
            throw new RuntimeException('Firebase service account credentials file is missing.');
        }

        $json = json_decode((string) file_get_contents($path), true);

        if (! is_array($json) || empty($json['private_key']) || empty($json['client_email'])) {
            throw new RuntimeException('Firebase service account credentials file is not valid.');
        }

        return $this->credentials = [
            'client_email' => $json['client_email'],
            'private_key' => $json['private_key'],
            'project_id' => $json['project_id'] ?? null,
        ];
    }

    /**
     * A JWT with these claims, signed RS256 with the service account's private key.
     *
     * @param  array<string, mixed>  $claims
     *
     * @throws RuntimeException when the key can't sign
     */
    public function signJwt(array $claims): string
    {
        $input = self::base64UrlEncode((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT']))
            .'.'.self::base64UrlEncode((string) json_encode($claims));

        $signature = '';

        if (! openssl_sign($input, $signature, $this->credentials()['private_key'], OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Could not sign a JWT with the Firebase service account key.');
        }

        return $input.'.'.self::base64UrlEncode($signature);
    }

    public static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
