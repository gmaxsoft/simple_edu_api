<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Exception\ValidationException;
use App\Validator\ProductValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ProductValidatorTest extends TestCase
{
    private ProductValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new ProductValidator();
    }

    public function testValidPayload(): void
    {
        $dto = $this->validator->validateWrite([
            'name' => '  Telefon  ',
            'description' => 'Demo',
            'price' => '1999.5',
        ]);

        self::assertSame('Telefon', $dto->name);
        self::assertSame('Demo', $dto->description);
        self::assertSame(1999.5, $dto->price);
    }

    public function testRejectsEmptyName(): void
    {
        $this->expectException(ValidationException::class);
        $this->validator->validateWrite([
            'name' => ' ',
            'price' => 10,
        ]);
    }

    public function testRejectsNegativePrice(): void
    {
        try {
            $this->validator->validateWrite([
                'name' => 'X',
                'price' => -1,
            ]);
            self::fail('Expected ValidationException');
        } catch (ValidationException $e) {
            self::assertArrayHasKey('price', $e->errors());
            self::assertSame(422, $e->status());
        }
    }

    #[DataProvider('invalidProvider')]
    public function testInvalidCases(array $payload): void
    {
        $this->expectException(ValidationException::class);
        $this->validator->validateWrite($payload);
    }

    /** @return iterable<string, array{0: array<string, mixed>}> */
    public static function invalidProvider(): iterable
    {
        yield 'missing name' => [['price' => 10]];
        yield 'missing price' => [['name' => 'A']];
        yield 'non numeric price' => [['name' => 'A', 'price' => 'tanio']];
    }
}
