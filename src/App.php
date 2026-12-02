<?php

declare(strict_types=1);

namespace App;

use App\Controller\ProductController;
use App\Database\ConnectionFactory;
use App\Exception\HttpException;
use App\Exception\ValidationException;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\Middleware\ApiKeyMiddleware;
use App\Repository\PdoProductRepository;
use App\Service\ProductService;
use App\Validator\ProductValidator;
use Throwable;

final class App
{
    private Router $router;
    private ApiKeyMiddleware $apiKey;
    private bool $debug;

    public function __construct()
    {
        $config = require dirname(__DIR__) . '/config/app.php';
        $this->debug = (bool) ($config['debug'] ?? false);
        $this->apiKey = new ApiKeyMiddleware((string) ($config['api_key'] ?? ''));

        $pdo = ConnectionFactory::createFromEnv();
        $repository = new PdoProductRepository($pdo);
        $service = new ProductService($repository);
        $controller = new ProductController($service, new ProductValidator());

        $this->router = new Router();
        $this->router->get('/api/v1/products', [$controller, 'index']);
        $this->router->get('/api/v1/products/{id}', [$controller, 'show']);
        $this->router->post('/api/v1/products', function (Request $request) use ($controller): Response {
            $this->apiKey->assert($request);
            return $controller->store($request);
        });
        $this->router->put('/api/v1/products/{id}', function (Request $request) use ($controller): Response {
            $this->apiKey->assert($request);
            return $controller->update($request);
        });
        $this->router->delete('/api/v1/products/{id}', function (Request $request) use ($controller): Response {
            $this->apiKey->assert($request);
            return $controller->destroy($request);
        });
    }

    public function handle(Request $request): Response
    {
        try {
            return $this->router->dispatch($request);
        } catch (ValidationException $e) {
            return new Response($e->status(), [
                'type' => $e->type() ?? 'about:blank',
                'title' => $e->title(),
                'status' => $e->status(),
                'detail' => $e->getMessage(),
                'errors' => $e->errors(),
            ], ['Content-Type' => 'application/problem+json; charset=utf-8']);
        } catch (HttpException $e) {
            return Response::problem($e->title(), $e->status(), $e->getMessage(), $e->type());
        } catch (Throwable $e) {
            $detail = $this->debug ? $e->getMessage() : 'Unexpected server error';
            return Response::problem('Internal Server Error', 500, $detail);
        }
    }
}
