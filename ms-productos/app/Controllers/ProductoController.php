<?php

namespace App\Controllers;

use App\Models\Categoria;
use App\Models\Producto;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class ProductoController
{
    public function index(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $params = $request->getQueryParams();
        $query = Producto::with('categoria')->orderBy('nombre');

        if (!empty($params['categoria_id'])) {
            $query->where('categoria_id', (int) $params['categoria_id']);
        }

        if (!empty($params['categoria'])) {
            $nombre = $params['categoria'];
            $query->whereHas('categoria', function ($q) use ($nombre) {
                $q->where('nombre', 'like', "%{$nombre}%");
            });
        }

        if (isset($params['disponible'])) {
            $disponible = filter_var($params['disponible'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($disponible !== null) {
                $query->where('disponible', $disponible);
            }
        }

        return $this->json($response, [
            'success' => true,
            'data' => $query->get(),
        ]);
    }

    public function store(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $data = (array) $request->getParsedBody();
        $error = $this->validar($data);
        if ($error) {
            return $this->json($response, ['success' => false, 'message' => $error], 422);
        }

        if (!Categoria::find((int) $data['categoria_id'])) {
            return $this->json($response, ['success' => false, 'message' => 'Categoría no encontrada'], 404);
        }

        if (Producto::where('nombre', trim($data['nombre']))->exists()) {
            return $this->json($response, ['success' => false, 'message' => 'Ya existe un producto con ese nombre'], 422);
        }

        $producto = Producto::create([
            'nombre' => trim($data['nombre']),
            'descripcion' => $data['descripcion'] ?? null,
            'precio' => (float) $data['precio'],
            'disponible' => array_key_exists('disponible', $data)
                ? (bool) $data['disponible']
                : true,
            'categoria_id' => (int) $data['categoria_id'],
        ]);

        $producto->load('categoria');

        return $this->json($response, [
            'success' => true,
            'message' => 'Producto creado correctamente',
            'data' => $producto,
        ], 201);
    }

    public function update(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $producto = Producto::find($args['id'] ?? 0);
        if (!$producto) {
            return $this->json($response, ['success' => false, 'message' => 'Producto no encontrado'], 404);
        }

        $data = (array) $request->getParsedBody();
        $payload = [
            'nombre' => $data['nombre'] ?? $producto->nombre,
            'descripcion' => array_key_exists('descripcion', $data) ? $data['descripcion'] : $producto->descripcion,
            'precio' => $data['precio'] ?? $producto->precio,
            'disponible' => array_key_exists('disponible', $data) ? $data['disponible'] : $producto->disponible,
            'categoria_id' => $data['categoria_id'] ?? $producto->categoria_id,
        ];

        $error = $this->validar($payload);
        if ($error) {
            return $this->json($response, ['success' => false, 'message' => $error], 422);
        }

        if (!Categoria::find((int) $payload['categoria_id'])) {
            return $this->json($response, ['success' => false, 'message' => 'Categoría no encontrada'], 404);
        }

        if (Producto::where('nombre', trim($payload['nombre']))->where('id', '!=', $producto->id)->exists()) {
            return $this->json($response, ['success' => false, 'message' => 'Ya existe un producto con ese nombre'], 422);
        }

        $producto->fill([
            'nombre' => trim($payload['nombre']),
            'descripcion' => $payload['descripcion'],
            'precio' => (float) $payload['precio'],
            'disponible' => (bool) $payload['disponible'],
            'categoria_id' => (int) $payload['categoria_id'],
        ]);
        $producto->save();
        $producto->load('categoria');

        return $this->json($response, [
            'success' => true,
            'message' => 'Producto actualizado correctamente',
            'data' => $producto,
        ]);
    }

    public function destroy(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $producto = Producto::find($args['id'] ?? 0);
        if (!$producto) {
            return $this->json($response, ['success' => false, 'message' => 'Producto no encontrado'], 404);
        }

        $producto->delete();

        return $this->json($response, [
            'success' => true,
            'message' => 'Producto eliminado correctamente',
        ]);
    }

    public function categorias(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->json($response, [
            'success' => true,
            'data' => Categoria::orderBy('nombre')->get(),
        ]);
    }

    private function validar(array $data): ?string
    {
        if (trim((string) ($data['nombre'] ?? '')) === '') {
            return 'El nombre del producto es obligatorio';
        }
        if (!isset($data['precio']) || (float) $data['precio'] <= 0) {
            return 'El precio debe ser mayor a cero';
        }
        if (empty($data['categoria_id'])) {
            return 'La categoría es obligatoria';
        }
        return null;
    }

    private function json(ResponseInterface $response, array $payload, int $status = 200): ResponseInterface
    {
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json')->withStatus($status);
    }
}
