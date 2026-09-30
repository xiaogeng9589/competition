<?php

namespace App\Exceptions;

use RuntimeException;

class InventoryException extends RuntimeException
{
    public function __construct(string $message, private readonly int $httpStatus = 409, private readonly int $businessCode = 40900)
    {
        parent::__construct($message);
    }

    public function render(): \Illuminate\Http\JsonResponse
    {
        return response()->json(['code' => $this->businessCode, 'msg' => $this->getMessage(), 'data' => null], $this->httpStatus);
    }
}
