<?php

namespace App\Services\Iap\Exceptions;

use RuntimeException;

class IapException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $httpStatus = 422,
        public readonly string $errorCode = 'iap_error',
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, 0, $previous);
    }
}
