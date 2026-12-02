<?php

declare(strict_types=1);

namespace App\Exception;

use Exception;

class HttpException extends Exception
{
    public function __construct(
        private int $status,
        private string $title,
        string $detail,
        private ?string $type = null,
    ) {
        parent::__construct($detail, $status);
    }

    public function status(): int
    {
        return $this->status;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function type(): ?string
    {
        return $this->type;
    }
}
