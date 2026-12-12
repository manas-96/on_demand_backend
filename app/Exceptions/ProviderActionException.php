<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

/**
 * A provider action that is not allowed in the booking's current state (rendered as a JSON business error;
 * web controllers catch it and flash the message instead).
 */
class ProviderActionException extends Exception
{
    /**
     * @param  array<string, mixed>  $context  Extra fields added to the JSON body (e.g. unlock_date).
     */
    public function __construct(string $message, private int $status = 422, private array $context = [])
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return $this->status;
    }

    /**
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return $this->context;
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $this->getMessage(),
            ...$this->context,
        ], $this->status);
    }
}
