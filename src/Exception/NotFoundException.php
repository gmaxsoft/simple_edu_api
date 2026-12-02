<?php

declare(strict_types=1);

namespace App\Exception;

final class NotFoundException extends HttpException
{
    public function __construct(string $detail = 'Resource not found')
    {
        parent::__construct(404, 'Not Found', $detail);
    }
}
