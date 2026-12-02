<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\HttpException;
use App\Exception\ValidationException;
use App\Http\Request;
use App\Http\Response;
use App\Service\ProductService;
use App\Validator\ProductValidator;
use InvalidArgumentException;

final class ProductController
{
    public function __construct(
        private ProductService $service,
        private ProductValidator $validator,
    ) {
    }

    public function index(Request $request): Response
    {
        $page = max(1, (int) ($request->query()['page'] ?? 1));
        $perPage = max(1, (int) ($request->query()['per_page'] ?? 20));
        $q = isset($request->query()['q']) ? (string) $request->query()['q'] : null;
        $sort = isset($request->query()['sort']) ? (string) $request->query()['sort'] : 'id';

        return Response::json($this->service->list($page, $perPage, $q, $sort));
    }

    public function show(Request $request): Response
    {
        $id = $this->requireId($request);
        return Response::json($this->service->get($id));
    }

    public function store(Request $request): Response
    {
        try {
            $dto = $this->validator->validateWrite($request->jsonBody());
        } catch (InvalidArgumentException $e) {
            throw new HttpException(400, 'Bad Request', $e->getMessage());
        }

        $product = $this->service->create($dto);

        return Response::json($product, 201);
    }

    public function update(Request $request): Response
    {
        $id = $this->requireId($request);

        try {
            $dto = $this->validator->validateWrite($request->jsonBody());
        } catch (InvalidArgumentException $e) {
            throw new HttpException(400, 'Bad Request', $e->getMessage());
        }

        return Response::json($this->service->replace($id, $dto));
    }

    public function destroy(Request $request): Response
    {
        $id = $this->requireId($request);
        $this->service->delete($id);

        return Response::empty(204);
    }

    private function requireId(Request $request): int
    {
        $raw = $request->routeParam('id');
        $id = filter_var($raw, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            throw new ValidationException('Invalid product id.', [
                'id' => ['Id must be a positive integer.'],
            ]);
        }

        return $id;
    }
}
