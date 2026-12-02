<?php

declare(strict_types=1);

namespace App\Model;

final class Product
{
    public function __construct(
        private ?int $id,
        private string $name,
        private ?string $description,
        private float $price,
        private ?string $createdAt = null,
        private ?string $updatedAt = null,
    ) {
    }

    public static function createNew(string $name, ?string $description, float $price): self
    {
        return new self(null, $name, $description, $price);
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function description(): ?string
    {
        return $this->description;
    }

    public function price(): float
    {
        return $this->price;
    }

    public function createdAt(): ?string
    {
        return $this->createdAt;
    }

    public function updatedAt(): ?string
    {
        return $this->updatedAt;
    }

    public function withId(int $id): self
    {
        return new self(
            $id,
            $this->name,
            $this->description,
            $this->price,
            $this->createdAt,
            $this->updatedAt
        );
    }

    public function replace(string $name, ?string $description, float $price): self
    {
        return new self(
            $this->id,
            $name,
            $description,
            $price,
            $this->createdAt,
            $this->updatedAt
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'price' => $this->price,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }
}
