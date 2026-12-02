<?php

declare(strict_types=1);

namespace App\Validator;

use App\Dto\ProductWriteDto;
use App\Exception\ValidationException;

final class ProductValidator
{
    /** @param array<string, mixed> $data */
    public function validateWrite(array $data): ProductWriteDto
    {
        $errors = [];

        if (!array_key_exists('name', $data) || !is_string($data['name']) || trim($data['name']) === '') {
            $errors['name'][] = 'Name is required and must be a non-empty string.';
        } elseif (mb_strlen(trim($data['name'])) > 255) {
            $errors['name'][] = 'Name must be at most 255 characters.';
        }

        $description = null;
        if (array_key_exists('description', $data) && $data['description'] !== null) {
            if (!is_string($data['description'])) {
                $errors['description'][] = 'Description must be a string or null.';
            } else {
                $description = $data['description'];
            }
        }

        if (!array_key_exists('price', $data) || !is_numeric($data['price'])) {
            $errors['price'][] = 'Price is required and must be numeric.';
        } elseif ((float) $data['price'] < 0) {
            $errors['price'][] = 'Price must be greater than or equal to 0.';
        }

        if ($errors !== []) {
            throw new ValidationException('Product validation failed.', $errors);
        }

        return new ProductWriteDto(
            name: trim((string) $data['name']),
            description: $description,
            price: round((float) $data['price'], 2),
        );
    }
}
