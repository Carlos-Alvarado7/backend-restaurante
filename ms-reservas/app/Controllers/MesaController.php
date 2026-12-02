<?php

namespace App\Controllers;

use App\Models\Mesa;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class MesaController
{
    private const ESTADOS = ['disponible', 'reservada', 'ocupada', 'fuera_servicio'];

    public function index(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $mesas = Mesa::orderBy('numero')->get();
        return $this->json($response, [
            'success' => true,
            'data' => $mesas,
        ]);
    }

    public function store(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $data = (array) $request->getParsedBody();
        $numero = trim((string) ($data['numero'] ?? ''));
        $capacidad = (int) ($data['capacidad'] ?? 0);
        $estado = $data['estado'] ?? 'disponible';

        if ($numero === '') {
            return $this->json($response, ['success' => false, 'message' => 'El número de mesa es obligatorio'], 422);
        }

        if ($capacidad <= 0) {
            return $this->json($response, ['success' => false, 'message' => 'La capacidad debe ser mayor a cero'], 422);
        }

        if (!in_array($estado, self::ESTADOS, true)) {
            return $this->json($response, ['success' => false, 'message' => 'Estado de mesa inválido'], 422);
        }

        if (Mesa::where('numero', $numero)->exists()) {
            return $this->json($response, ['success' => false, 'message' => 'Ya existe una mesa con ese número'], 422);
        }

        $mesa = Mesa::create([
            'numero' => $numero,
            'capacidad' => $capacidad,
            'estado' => $estado,
        ]);

        return $this->json($response, [
            'success' => true,
            'message' => 'Mesa creada correctamente',
            'data' => $mesa,
        ], 201);
    }

    public function update(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $mesa = Mesa::find($args['id'] ?? 0);
        if (!$mesa) {
            return $this->json($response, ['success' => false, 'message' => 'Mesa no encontrada'], 404);
        }

        $data = (array) $request->getParsedBody();

        if (isset($data['capacidad'])) {
            $capacidad = (int) $data['capacidad'];
            if ($capacidad <= 0) {
                return $this->json($response, ['success' => false, 'message' => 'La capacidad debe ser mayor a cero'], 422);
            }
            $mesa->capacidad = $capacidad;
        }

        if (isset($data['estado'])) {
            if (!in_array($data['estado'], self::ESTADOS, true)) {
                return $this->json($response, ['success' => false, 'message' => 'Estado de mesa inválido'], 422);
            }
            $mesa->estado = $data['estado'];
        }

        if (isset($data['numero'])) {
            $numero = trim((string) $data['numero']);
            if ($numero === '') {
                return $this->json($response, ['success' => false, 'message' => 'El número de mesa es obligatorio'], 422);
            }
            if (Mesa::where('numero', $numero)->where('id', '!=', $mesa->id)->exists()) {
                return $this->json($response, ['success' => false, 'message' => 'Ya existe una mesa con ese número'], 422);
            }
            $mesa->numero = $numero;
        }

        $mesa->save();

        return $this->json($response, [
            'success' => true,
            'message' => 'Mesa actualizada correctamente',
            'data' => $mesa,
        ]);
    }

    public function cambiarEstado(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $mesa = Mesa::find($args['id'] ?? 0);
        if (!$mesa) {
            return $this->json($response, ['success' => false, 'message' => 'Mesa no encontrada'], 404);
        }

        $data = (array) $request->getParsedBody();
        $estado = $data['estado'] ?? '';

        if (!in_array($estado, self::ESTADOS, true)) {
            return $this->json($response, ['success' => false, 'message' => 'Estado de mesa inválido'], 422);
        }

        $mesa->estado = $estado;
        $mesa->save();

        return $this->json($response, [
            'success' => true,
            'message' => 'Estado de mesa actualizado',
            'data' => $mesa,
        ]);
    }

    private function json(ResponseInterface $response, array $payload, int $status = 200): ResponseInterface
    {
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json')->withStatus($status);
    }
}
