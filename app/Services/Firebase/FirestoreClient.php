<?php

namespace App\Services\Firebase;

use DateTimeInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Minimal Cloud Firestore REST client using the Firebase service account (no SDK dependency).
 * Reads return documents as ['id' => string, 'path' => string, 'fields' => array] with plain PHP
 * values (timestamps as Carbon). Writes go through commit(), so a ticket and its first message
 * are saved together, and support server timestamps and increments like the app's SDK.
 *
 * Paths are relative to the database root, e.g. "support_tickets/abc123/messages".
 */
class FirestoreClient
{
    private const TIMEOUT_SECONDS = 10;

    public function __construct(private GoogleAccessToken $token) {}

    /**
     * @return array{id: string, path: string, fields: array<string, mixed>}|null
     */
    public function document(string $path): ?array
    {
        $response = $this->request('get', 'documents/'.$path);

        if ($response->status() === 404) {
            return null;
        }

        $this->ensureSuccessful($response, 'read');

        return $this->decodeDocument($response->json());
    }

    /**
     * Documents in a collection where `field` equals any of `values` (one query per value, merged).
     *
     * @param  list<mixed>  $values
     * @return list<array{id: string, path: string, fields: array<string, mixed>}>
     */
    public function where(string $collection, string $field, array $values): array
    {
        $documents = [];

        foreach ($values as $value) {
            $response = $this->request('post', 'documents:runQuery', [
                'structuredQuery' => [
                    'from' => [['collectionId' => $collection]],
                    'where' => ['fieldFilter' => [
                        'field' => ['fieldPath' => $field],
                        'op' => 'EQUAL',
                        'value' => $this->encodeValue($value),
                    ]],
                ],
            ]);
            $this->ensureSuccessful($response, 'query');

            foreach ($response->json() ?? [] as $row) {
                if (isset($row['document'])) {
                    $document = $this->decodeDocument($row['document']);
                    $documents[$document['id']] = $document;
                }
            }
        }

        return array_values($documents);
    }

    /**
     * Every document in a (sub)collection, e.g. "support_tickets/abc123/messages".
     *
     * @return list<array{id: string, path: string, fields: array<string, mixed>}>
     */
    public function all(string $collectionPath): array
    {
        $documents = [];
        $pageToken = null;

        do {
            $response = $this->request('get', 'documents/'.$collectionPath, array_filter(['pageSize' => 300, 'pageToken' => $pageToken]));
            $this->ensureSuccessful($response, 'list');

            foreach ($response->json('documents') ?? [] as $document) {
                $documents[] = $this->decodeDocument($document);
            }

            $pageToken = $response->json('nextPageToken');
        } while ($pageToken);

        return $documents;
    }

    /**
     * Apply several writes atomically. Build them with set() and update().
     *
     * @param  list<array<string, mixed>>  $writes
     */
    public function commit(array $writes): void
    {
        $this->ensureSuccessful($this->request('post', 'documents:commit', ['writes' => $writes]), 'write');
    }

    /**
     * A write that creates a new document (fails if it already exists).
     *
     * @param  array<string, mixed>  $fields
     * @param  list<string>  $serverTimestamps  fields set to the server's time
     * @return array<string, mixed>
     */
    public function set(string $path, array $fields, array $serverTimestamps = []): array
    {
        $write = [
            'update' => ['name' => $this->documentName($path), 'fields' => (object) $this->encodeFields($fields)],
            'currentDocument' => ['exists' => false],
        ];
        $transforms = $this->transforms($serverTimestamps, []);

        return $transforms === [] ? $write : $write + ['updateTransforms' => $transforms];
    }

    /**
     * A write that changes only the given fields of an existing document.
     *
     * @param  array<string, mixed>  $fields
     * @param  array<string, int>  $increments  numeric fields to increase by the given amount
     * @param  list<string>  $serverTimestamps  fields set to the server's time
     * @return array<string, mixed>
     */
    public function update(string $path, array $fields, array $increments = [], array $serverTimestamps = []): array
    {
        // The mask is always sent, even when empty: without it Firestore would replace the whole document.
        $write = [
            'update' => ['name' => $this->documentName($path), 'fields' => (object) $this->encodeFields($fields)],
            'updateMask' => ['fieldPaths' => array_keys($fields)],
            'currentDocument' => ['exists' => true],
        ];
        $transforms = $this->transforms($serverTimestamps, $increments);

        return $transforms === [] ? $write : $write + ['updateTransforms' => $transforms];
    }

    /**
     * A new random document id, like the SDKs generate.
     */
    public function newId(): string
    {
        return Str::random(20);
    }

    /**
     * @param  list<string>  $serverTimestamps
     * @param  array<string, int>  $increments
     * @return list<array<string, mixed>>
     */
    private function transforms(array $serverTimestamps, array $increments): array
    {
        $transforms = [];

        foreach ($serverTimestamps as $field) {
            $transforms[] = ['fieldPath' => $field, 'setToServerValue' => 'REQUEST_TIME'];
        }

        foreach ($increments as $field => $amount) {
            $transforms[] = ['fieldPath' => $field, 'increment' => ['integerValue' => (string) $amount]];
        }

        return $transforms;
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function request(string $method, string $uri, array $query = []): Response
    {
        $send = function (?string $token) use ($method, $uri, $query): Response {
            $client = Http::withToken((string) $token)->acceptJson()->timeout(self::TIMEOUT_SECONDS);
            $url = $this->baseUrl().'/'.$uri;

            try {
                return $method === 'get' ? $client->get($url, $query) : $client->post($url, $query);
            } catch (ConnectionException $e) {
                throw new FirestoreException('Firestore could not be reached: '.$e->getMessage(), previous: $e);
            }
        };

        $response = $send($this->token->get());

        // A stale cached token: get a fresh one and try once more.
        if ($response->status() === 401) {
            $this->token->forget();
            $response = $send($this->token->get());
        }

        return $response;
    }

    private function ensureSuccessful(Response $response, string $action): void
    {
        if (! $response->successful()) {
            throw new FirestoreException("Firestore {$action} failed ({$response->status()}): ".Str::limit($response->body(), 300));
        }
    }

    private function baseUrl(): string
    {
        return 'https://firestore.googleapis.com/v1/projects/'.config('services.firebase.project_id').'/databases/(default)';
    }

    private function documentName(string $path): string
    {
        return 'projects/'.config('services.firebase.project_id').'/databases/(default)/documents/'.$path;
    }

    /**
     * @param  array<string, mixed>  $document
     * @return array{id: string, path: string, fields: array<string, mixed>}
     */
    private function decodeDocument(array $document): array
    {
        $path = Str::after($document['name'], '/documents/');

        return [
            'id' => Str::afterLast($path, '/'),
            'path' => $path,
            'fields' => array_map(fn (array $value): mixed => $this->decodeValue($value), $document['fields'] ?? []),
        ];
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array<string, array<string, mixed>>
     */
    private function encodeFields(array $fields): array
    {
        return array_map(fn (mixed $value): array => $this->encodeValue($value), $fields);
    }

    /**
     * @return array<string, mixed>
     */
    public function encodeValue(mixed $value): array
    {
        return match (true) {
            $value === null => ['nullValue' => null],
            is_bool($value) => ['booleanValue' => $value],
            is_int($value) => ['integerValue' => (string) $value],
            is_float($value) => ['doubleValue' => $value],
            $value instanceof DateTimeInterface => ['timestampValue' => Carbon::instance($value)->utc()->format('Y-m-d\TH:i:s.u\Z')],
            is_array($value) && array_is_list($value) => ['arrayValue' => ['values' => array_map(fn (mixed $item): array => $this->encodeValue($item), $value)]],
            is_array($value) => ['mapValue' => ['fields' => $this->encodeFields($value)]],
            default => ['stringValue' => (string) $value],
        };
    }

    /**
     * @param  array<string, mixed>  $value
     */
    public function decodeValue(array $value): mixed
    {
        $type = array_key_first($value);
        $raw = $value[$type];

        return match ($type) {
            'nullValue' => null,
            'booleanValue' => (bool) $raw,
            'integerValue' => (int) $raw,
            'doubleValue' => (float) $raw,
            'timestampValue' => Carbon::parse($raw),
            'arrayValue' => array_map(fn (array $item): mixed => $this->decodeValue($item), $raw['values'] ?? []),
            'mapValue' => array_map(fn (array $item): mixed => $this->decodeValue($item), $raw['fields'] ?? []),
            default => $raw,
        };
    }
}
