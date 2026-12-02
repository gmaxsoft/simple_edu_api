<?php

declare(strict_types=1);

namespace App\Exception;

final class ValidationException extends HttpException
{
    /** @param array<string, list<string>> $errors */
    public function __construct(
        string $detail,
        private array $errors = [],
    ) {
        parent::__construct(
            422,
            'Validation failed',
            $detail,
            'https://example.test/problems/validation'
        );
    }

    /** @return array<string, list<string>> */
    public function errors(): array
    {
        return $this->errors;
    }
}
