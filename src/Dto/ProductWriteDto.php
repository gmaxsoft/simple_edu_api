<?php

declare(strict_types=1);

namespace App\Dto;

final readonly class ProductWriteDto
{
    public function __construct(
        public string $name,
        public ?string $description,
        public float $price,
    ) {
    }
}
