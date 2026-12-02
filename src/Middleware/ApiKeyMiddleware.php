<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Exception\HttpException;
use App\Http\Request;

final class ApiKeyMiddleware
{
    public function __construct(private string $expectedKey)
    {
    }

    public function assert(Request $request): void
    {
        if ($this->expectedKey === '') {
            throw new HttpException(500, 'Server Error', 'API key is not configured');
        }

        $provided = $request->header('X-API-Key');
        if ($provided === null || !hash_equals($this->expectedKey, $provided)) {
            throw new HttpException(401, 'Unauthorized', 'Missing or invalid API key');
        }
    }
}
