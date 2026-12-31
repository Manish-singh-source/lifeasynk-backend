<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

/** An expected error, returned in the API's one error shape. */
class ApiException extends Exception
{
    public function __construct(
        public string $errorCode,
        string $message,
        public int $status = 422,
        public ?string $field = null,
    ) {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        return self::json($this->errorCode, $this->getMessage(), $this->status, $this->field);
    }

    public static function json(string $code, string $message, int $status, ?string $field = null): JsonResponse
    {
        return response()->json(['code' => $code, 'message' => $message, 'field' => $field], $status);
    }
}
