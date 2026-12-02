<?php

namespace App\Controllers;

use App\Models\Mesa;
use App\Models\Reserva;
use DateTime;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class ReservaController
{
    private const ESTADOS = ['pendiente', 'confirmada', 'cancelada', 'finalizada'];

    public function index(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $params = $request->getQueryParams();
        $query = Reserva::with('mesa')->orderBy('fecha')->orderBy('hora');

        if (!empty($params['fecha'])) {
            $query->where('fecha', $params['fecha']);
        }

        if (!empty($params['cliente'])) {
            $cliente = $params['cliente'];
            $query->where('nombre_cliente', 'like', "%{$cliente}%");
        }

        if (!empty($params['estado'])) {
            $query->where('estado', $params['estado']);
        }

        return $this->json($response, [
            'success' => true,
            'data' => $query->get(),
        ]);
    }

    public function store(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $data = (array) $request->getParsedBody();
        $error = $this->validarDatos($data);
        if ($error) {
            return $this->json($response, ['success' => false, 'message' => $error], 422);
        }

        $mesa = Mesa::find((int) $data['mesa_id']);
        if (!$mesa) {
            return $this->json($response, ['success' => false, 'message' => 'Mesa no encontrada'], 404);
        }

        if ($mesa->estado === 'fuera_servicio') {
            return $this->json($response, ['success' => false, 'message' => 'No se puede reservar una mesa fuera de servicio'], 422);
        }

        if ((int) $data['cantidad_personas'] > $mesa->capacidad) {
            return $this->json($response, ['success' => false, 'message' => 'La cantidad de personas supera la capacidad de la mesa'], 422);
        }

        if ($this->existeConflicto((int) $data['mesa_id'], $data['fecha'], $data['hora'])) {
            return $this->json($response, ['success' => false, 'message' => 'La mesa ya tiene una reserva en ese horario'], 422);
        }

        $reserva = Reserva::create([
            'nombre_cliente' => trim($data['nombre_cliente']),
            'telefono_cliente' => trim($data['telefono_cliente']),
            'cantidad_personas' => (int) $data['cantidad_personas'],
            'fecha' => $data['fecha'],
            'hora' => $data['hora'],
            'observaciones' => $data['observaciones'] ?? null,
            'estado' => $data['estado'] ?? 'pendiente',
            'mesa_id' => (int) $data['mesa_id'],
        ]);

        if (in_array($reserva->estado, ['pendiente', 'confirmada'], true)) {
            $mesa->estado = 'reservada';
            $mesa->save();
        }

        $reserva->load('mesa');

        return $this->json($response, [
            'success' => true,
            'message' => 'Reserva creada correctamente',
            'data' => $reserva,
        ], 201);
    }

    public function update(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $reserva = Reserva::find($args['id'] ?? 0);
        if (!$reserva) {
            return $this->json($response, ['success' => false, 'message' => 'Reserva no encontrada'], 404);
        }

        $data = (array) $request->getParsedBody();
        $payload = [
            'nombre_cliente' => $data['nombre_cliente'] ?? $reserva->nombre_cliente,
            'telefono_cliente' => $data['telefono_cliente'] ?? $reserva->telefono_cliente,
            'cantidad_personas' => $data['cantidad_personas'] ?? $reserva->cantidad_personas,
            'fecha' => $data['fecha'] ?? $reserva->fecha,
            'hora' => $data['hora'] ?? substr((string) $reserva->hora, 0, 8),
            'observaciones' => array_key_exists('observaciones', $data) ? $data['observaciones'] : $reserva->observaciones,
            'mesa_id' => $data['mesa_id'] ?? $reserva->mesa_id,
            'estado' => $data['estado'] ?? $reserva->estado,
        ];

        $error = $this->validarDatos($payload, false);
        if ($error) {
            return $this->json($response, ['success' => false, 'message' => $error], 422);
        }

        $mesa = Mesa::find((int) $payload['mesa_id']);
        if (!$mesa) {
            return $this->json($response, ['success' => false, 'message' => 'Mesa no encontrada'], 404);
        }

        if ($mesa->estado === 'fuera_servicio') {
            return $this->json($response, ['success' => false, 'message' => 'No se puede reservar una mesa fuera de servicio'], 422);
        }

        if ((int) $payload['cantidad_personas'] > $mesa->capacidad) {
            return $this->json($response, ['success' => false, 'message' => 'La cantidad de personas supera la capacidad de la mesa'], 422);
        }

        if ($this->existeConflicto((int) $payload['mesa_id'], $payload['fecha'], $payload['hora'], $reserva->id)) {
            return $this->json($response, ['success' => false, 'message' => 'La mesa ya tiene una reserva en ese horario'], 422);
        }

        $reserva->fill([
            'nombre_cliente' => trim($payload['nombre_cliente']),
            'telefono_cliente' => trim($payload['telefono_cliente']),
            'cantidad_personas' => (int) $payload['cantidad_personas'],
            'fecha' => $payload['fecha'],
            'hora' => $payload['hora'],
            'observaciones' => $payload['observaciones'],
            'mesa_id' => (int) $payload['mesa_id'],
            'estado' => $payload['estado'],
        ]);
        $reserva->save();
        $reserva->load('mesa');

        return $this->json($response, [
            'success' => true,
            'message' => 'Reserva actualizada correctamente',
            'data' => $reserva,
        ]);
    }

    public function cancelar(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $reserva = Reserva::with('mesa')->find($args['id'] ?? 0);
        if (!$reserva) {
            return $this->json($response, ['success' => false, 'message' => 'Reserva no encontrada'], 404);
        }

        $reserva->estado = 'cancelada';
        $reserva->save();

        $otrasActivas = Reserva::where('mesa_id', $reserva->mesa_id)
            ->where('id', '!=', $reserva->id)
            ->whereIn('estado', ['pendiente', 'confirmada'])
            ->exists();

        if (!$otrasActivas && $reserva->mesa && $reserva->mesa->estado === 'reservada') {
            $reserva->mesa->estado = 'disponible';
            $reserva->mesa->save();
        }

        $reserva->load('mesa');

        return $this->json($response, [
            'success' => true,
            'message' => 'Reserva cancelada correctamente',
            'data' => $reserva,
        ]);
    }

    private function validarDatos(array $data, bool $validarFechaPasada = true): ?string
    {
        if (trim((string) ($data['nombre_cliente'] ?? '')) === '') {
            return 'El nombre del cliente es obligatorio';
        }
        if (trim((string) ($data['telefono_cliente'] ?? '')) === '') {
            return 'El teléfono del cliente es obligatorio';
        }
        if ((int) ($data['cantidad_personas'] ?? 0) <= 0) {
            return 'La cantidad de personas debe ser mayor a cero';
        }
        if (empty($data['fecha']) || empty($data['hora']) || empty($data['mesa_id'])) {
            return 'Fecha, hora y mesa son obligatorios';
        }
        if (!empty($data['estado']) && !in_array($data['estado'], self::ESTADOS, true)) {
            return 'Estado de reserva inválido';
        }

        if ($validarFechaPasada) {
            $fechaHora = DateTime::createFromFormat('Y-m-d H:i:s', $data['fecha'] . ' ' . $this->normalizarHora($data['hora']));
            if (!$fechaHora) {
                return 'Fecha u hora inválida';
            }
            if ($fechaHora < new DateTime('now')) {
                return 'No se permiten reservas en fechas pasadas';
            }
        }

        return null;
    }

    private function existeConflicto(int $mesaId, string $fecha, string $hora, ?int $excludeId = null): bool
    {
        $query = Reserva::where('mesa_id', $mesaId)
            ->where('fecha', $fecha)
            ->where('hora', $this->normalizarHora($hora))
            ->whereIn('estado', ['pendiente', 'confirmada']);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    private function normalizarHora(string $hora): string
    {
        if (preg_match('/^\d{2}:\d{2}$/', $hora)) {
            return $hora . ':00';
        }
        return $hora;
    }

    private function json(ResponseInterface $response, array $payload, int $status = 200): ResponseInterface
    {
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json')->withStatus($status);
    }
}
