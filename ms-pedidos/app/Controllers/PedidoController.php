<?php

namespace App\Controllers;

use App\Models\DetallePedido;
use App\Models\MesaRemota;
use App\Models\Pedido;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class PedidoController
{
    private const ESTADOS = ['pendiente', 'en_preparacion', 'entregado', 'pagado', 'cancelado'];

    public function index(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $params = $request->getQueryParams();
        $query = Pedido::with('detalles')->orderByDesc('id');

        if (!empty($params['estado'])) {
            $query->where('estado', $params['estado']);
        }

        if (!empty($params['mesa_id'])) {
            $query->where('mesa_id', (int) $params['mesa_id']);
        }

        $pedidos = $query->get()->map(function (Pedido $pedido) {
            return $this->formatearPedido($pedido);
        });

        return $this->json($response, [
            'success' => true,
            'data' => $pedidos,
        ]);
    }

    public function show(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $pedido = Pedido::with('detalles')->find($args['id'] ?? 0);
        if (!$pedido) {
            return $this->json($response, ['success' => false, 'message' => 'Pedido no encontrado'], 404);
        }

        return $this->json($response, [
            'success' => true,
            'data' => $this->formatearPedido($pedido),
        ]);
    }

    public function store(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $data = (array) $request->getParsedBody();
        $mesaId = (int) ($data['mesa_id'] ?? 0);
        $items = $data['items'] ?? [];

        if ($mesaId <= 0) {
            return $this->json($response, ['success' => false, 'message' => 'La mesa es obligatoria'], 422);
        }

        if (!is_array($items) || count($items) === 0) {
            return $this->json($response, ['success' => false, 'message' => 'No se permiten pedidos vacíos'], 422);
        }

        $errorMesa = $this->validarMesa($mesaId);
        if ($errorMesa) {
            return $this->json($response, ['success' => false, 'message' => $errorMesa], 422);
        }

        foreach ($items as $item) {
            $errorItem = $this->validarItem($item);
            if ($errorItem) {
                return $this->json($response, ['success' => false, 'message' => $errorItem], 422);
            }
        }

        $now = new \DateTime('now');
        $pedido = Pedido::create([
            'mesa_id' => $mesaId,
            'fecha' => $data['fecha'] ?? $now->format('Y-m-d'),
            'hora' => $data['hora'] ?? $now->format('H:i:s'),
            'subtotal' => 0,
            'total' => 0,
            'estado' => 'pendiente',
        ]);

        foreach ($items as $item) {
            $cantidad = (int) $item['cantidad'];
            $precio = (float) $item['precio_unitario'];
            DetallePedido::create([
                'pedido_id' => $pedido->id,
                'producto_id' => (int) $item['producto_id'],
                'nombre_producto' => trim($item['nombre_producto']),
                'cantidad' => $cantidad,
                'precio_unitario' => $precio,
                'subtotal' => $cantidad * $precio,
            ]);
        }

        $pedido->recalcularTotales();
        $pedido->load('detalles');

        return $this->json($response, [
            'success' => true,
            'message' => 'Pedido creado correctamente',
            'data' => $this->formatearPedido($pedido),
        ], 201);
    }

    public function addItem(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $pedido = Pedido::with('detalles')->find($args['id'] ?? 0);
        if (!$pedido) {
            return $this->json($response, ['success' => false, 'message' => 'Pedido no encontrado'], 404);
        }

        if (in_array($pedido->estado, ['pagado', 'cancelado'], true)) {
            return $this->json($response, ['success' => false, 'message' => 'No se pueden agregar productos a este pedido'], 422);
        }

        $data = (array) $request->getParsedBody();
        $errorItem = $this->validarItem($data);
        if ($errorItem) {
            return $this->json($response, ['success' => false, 'message' => $errorItem], 422);
        }

        $cantidad = (int) $data['cantidad'];
        $precio = (float) $data['precio_unitario'];

        DetallePedido::create([
            'pedido_id' => $pedido->id,
            'producto_id' => (int) $data['producto_id'],
            'nombre_producto' => trim($data['nombre_producto']),
            'cantidad' => $cantidad,
            'precio_unitario' => $precio,
            'subtotal' => $cantidad * $precio,
        ]);

        $pedido->recalcularTotales();
        $pedido->load('detalles');

        return $this->json($response, [
            'success' => true,
            'message' => 'Producto agregado al pedido',
            'data' => $this->formatearPedido($pedido),
        ]);
    }

    public function updateItem(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $pedido = Pedido::find($args['id'] ?? 0);
        if (!$pedido) {
            return $this->json($response, ['success' => false, 'message' => 'Pedido no encontrado'], 404);
        }

        $detalle = DetallePedido::where('pedido_id', $pedido->id)
            ->where('id', $args['itemId'] ?? 0)
            ->first();

        if (!$detalle) {
            return $this->json($response, ['success' => false, 'message' => 'Ítem no encontrado'], 404);
        }

        $data = (array) $request->getParsedBody();
        $cantidad = (int) ($data['cantidad'] ?? $detalle->cantidad);
        if ($cantidad < 1) {
            return $this->json($response, ['success' => false, 'message' => 'La cantidad debe ser al menos 1'], 422);
        }

        $detalle->cantidad = $cantidad;
        $detalle->subtotal = $cantidad * (float) $detalle->precio_unitario;
        $detalle->save();

        $pedido->recalcularTotales();
        $pedido->load('detalles');

        return $this->json($response, [
            'success' => true,
            'message' => 'Cantidad actualizada',
            'data' => $this->formatearPedido($pedido),
        ]);
    }

    public function deleteItem(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $pedido = Pedido::with('detalles')->find($args['id'] ?? 0);
        if (!$pedido) {
            return $this->json($response, ['success' => false, 'message' => 'Pedido no encontrado'], 404);
        }

        $detalle = DetallePedido::where('pedido_id', $pedido->id)
            ->where('id', $args['itemId'] ?? 0)
            ->first();

        if (!$detalle) {
            return $this->json($response, ['success' => false, 'message' => 'Ítem no encontrado'], 404);
        }

        if ($pedido->detalles->count() <= 1) {
            return $this->json($response, ['success' => false, 'message' => 'El pedido no puede quedar vacío'], 422);
        }

        $detalle->delete();
        $pedido->recalcularTotales();
        $pedido->load('detalles');

        return $this->json($response, [
            'success' => true,
            'message' => 'Producto eliminado del pedido',
            'data' => $this->formatearPedido($pedido),
        ]);
    }

    public function cambiarEstado(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $pedido = Pedido::with('detalles')->find($args['id'] ?? 0);
        if (!$pedido) {
            return $this->json($response, ['success' => false, 'message' => 'Pedido no encontrado'], 404);
        }

        $data = (array) $request->getParsedBody();
        $estado = $data['estado'] ?? '';

        if (!in_array($estado, self::ESTADOS, true)) {
            return $this->json($response, ['success' => false, 'message' => 'Estado de pedido inválido'], 422);
        }

        $pedido->estado = $estado;
        $pedido->save();

        return $this->json($response, [
            'success' => true,
            'message' => 'Estado del pedido actualizado',
            'data' => $this->formatearPedido($pedido),
        ]);
    }

    private function validarMesa(int $mesaId): ?string
    {
        $mesa = MesaRemota::find($mesaId);
        if (!$mesa) {
            return 'La mesa indicada no existe';
        }

        if ($mesa->estado === 'disponible') {
            return 'No se permiten pedidos para mesas disponibles';
        }

        if ($mesa->estado === 'fuera_servicio') {
            return 'No se permiten pedidos para mesas fuera de servicio';
        }

        return null;
    }

    private function validarItem(array $item): ?string
    {
        if (empty($item['producto_id'])) {
            return 'El producto es obligatorio';
        }
        if (trim((string) ($item['nombre_producto'] ?? '')) === '') {
            return 'El nombre del producto es obligatorio';
        }
        if ((int) ($item['cantidad'] ?? 0) < 1) {
            return 'La cantidad debe ser al menos 1';
        }
        if ((float) ($item['precio_unitario'] ?? 0) <= 0) {
            return 'El precio unitario debe ser mayor a cero';
        }
        return null;
    }

    private function formatearPedido(Pedido $pedido): array
    {
        $cantidadTotal = (int) $pedido->detalles->sum('cantidad');

        return [
            'id' => $pedido->id,
            'mesa_id' => $pedido->mesa_id,
            'fecha' => $pedido->fecha,
            'hora' => $pedido->hora,
            'subtotal' => (float) $pedido->subtotal,
            'total' => (float) $pedido->total,
            'estado' => $pedido->estado,
            'cantidad_total_productos' => $cantidadTotal,
            'detalles' => $pedido->detalles,
            'created_at' => $pedido->created_at,
            'updated_at' => $pedido->updated_at,
        ];
    }

    private function json(ResponseInterface $response, array $payload, int $status = 200): ResponseInterface
    {
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json')->withStatus($status);
    }
}
