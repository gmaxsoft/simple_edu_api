<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\App;
use App\Database\ConnectionFactory;
use App\Http\Request;
use App\Tests\Support\SqliteSchema;
use PHPUnit\Framework\TestCase;

/**
 * Integration tests against the full App stack with in-memory SQLite.
 * Uses a shared PDO injected via env DSN sqlite::memory: — each test process
 * needs the schema created before App boots, so we migrate a dedicated PDO
 * and rebuild App through a thin test harness.
 */
final class ProductApiTest extends TestCase
{
    private TestApp $app;

    protected function setUp(): void
    {
        $pdo = ConnectionFactory::createPdo('sqlite::memory:');
        SqliteSchema::migrate($pdo);
        $this->app = new TestApp($pdo, 'test-api-key', true);
    }

    public function testFullCrudViaHttpLayer(): void
    {
        $list = $this->app->handle($this->request('GET', '/api/v1/products'));
        self::assertSame(200, $list->status());
        self::assertSame(0, $list->body()['meta']['total']);

        $unauthorized = $this->app->handle($this->request(
            'POST',
            '/api/v1/products',
            ['name' => 'Telefon', 'price' => 100],
        ));
        self::assertSame(401, $unauthorized->status());

        $created = $this->app->handle($this->request(
            'POST',
            '/api/v1/products',
            ['name' => 'Telefon', 'description' => 'Demo', 'price' => 1999],
            ['X-API-Key' => 'test-api-key'],
        ));
        self::assertSame(201, $created->status());
        $id = (int) $created->body()['id'];
        self::assertGreaterThan(0, $id);

        $show = $this->app->handle($this->request('GET', '/api/v1/products/' . $id));
        self::assertSame(200, $show->status());
        self::assertSame('Telefon', $show->body()['name']);

        $updated = $this->app->handle($this->request(
            'PUT',
            '/api/v1/products/' . $id,
            ['name' => 'Telefon X', 'description' => null, 'price' => 1800],
            ['X-API-Key' => 'test-api-key'],
        ));
        self::assertSame(200, $updated->status());
        self::assertSame('Telefon X', $updated->body()['name']);

        $validation = $this->app->handle($this->request(
            'POST',
            '/api/v1/products',
            ['name' => '', 'price' => -1],
            ['X-API-Key' => 'test-api-key'],
        ));
        self::assertSame(422, $validation->status());
        self::assertArrayHasKey('errors', $validation->body());

        $deleted = $this->app->handle($this->request(
            'DELETE',
            '/api/v1/products/' . $id,
            null,
            ['X-API-Key' => 'test-api-key'],
        ));
        self::assertSame(204, $deleted->status());

        $missing = $this->app->handle($this->request('GET', '/api/v1/products/' . $id));
        self::assertSame(404, $missing->status());
    }

    /**
     * @param array<string, mixed>|null $json
     * @param array<string, string> $headers
     */
    private function request(string $method, string $path, ?array $json = null, array $headers = []): Request
    {
        $body = $json === null ? '' : json_encode($json, JSON_THROW_ON_ERROR);

        return new Request($method, $path, [], $headers, $body);
    }
}
