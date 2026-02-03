<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;

class VerificationException extends Exception
{
    public function __construct(
        private readonly string $errorCode,
        string $message,
        private readonly array $details = []
    ) {
        parent::__construct($message);
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public function getDetails(): array
    {
        return $this->details;
    }

    public function getHttpStatus(): int
    {
        return match ($this->errorCode) {
            'VERIFICATION_TOKEN_NOT_FOUND' => 404,
            'VERIFICATION_RESEND_COOLDOWN', 'VERIFICATION_DAILY_LIMIT' => 429,
            default => 422,
        };
    }
}
