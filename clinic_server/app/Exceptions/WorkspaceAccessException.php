<?php

namespace App\Exceptions;

use RuntimeException;

class WorkspaceAccessException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $errorCode = 40310,
        public readonly int $httpStatus = 403,
    ) {
        parent::__construct($message);
    }
}
