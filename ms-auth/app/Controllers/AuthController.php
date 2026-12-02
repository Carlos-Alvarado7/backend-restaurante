<?php

namespace App\Controllers;

use App\Models\Usuario;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Psr7\Response;

class AuthController
{
    public function login(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $data = (array) $request->getParsedBody();
        $identificador = trim((string) ($data['usuario'] ?? $data['correo'] ?? ''));
        $contrasena = (string) ($data['contrasena'] ?? '');

        if ($identificador === '' || $contrasena === '') {
            return $this->json($response, [
                'success' => false,
                'message' => 'Usuario/correo y contraseña son obligatorios',
            ], 422);
        }

        $usuario = Usuario::where('estado', 'activo')
            ->where(function ($query) use ($identificador) {
                $query->where('usuario', $identificador)
                    ->orWhere('correo', $identificador);
            })
            ->first();

        if (!$usuario || !password_verify($contrasena, $usuario->contrasena)) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Credenciales incorrectas',
            ], 401);
        }

        $token = bin2hex(random_bytes(32));
        $usuario->token = $token;
        $usuario->sesion_activa = true;
        $usuario->save();

        return $this->json($response, [
            'success' => true,
            'message' => 'Inicio de sesión exitoso',
            'data' => [
                'token' => $token,
                'usuario' => [
                    'id' => $usuario->id,
                    'nombre' => $usuario->nombre,
                    'correo' => $usuario->correo,
                    'usuario' => $usuario->usuario,
                    'rol' => $usuario->rol,
                ],
            ],
        ]);
    }

    public function logout(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        /** @var Usuario $usuario */
        $usuario = $request->getAttribute('usuario');
        $usuario->token = null;
        $usuario->sesion_activa = false;
        $usuario->save();

        return $this->json($response, [
            'success' => true,
            'message' => 'Sesión cerrada correctamente',
        ]);
    }

    public function me(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        /** @var Usuario $usuario */
        $usuario = $request->getAttribute('usuario');

        return $this->json($response, [
            'success' => true,
            'data' => [
                'id' => $usuario->id,
                'nombre' => $usuario->nombre,
                'correo' => $usuario->correo,
                'usuario' => $usuario->usuario,
                'rol' => $usuario->rol,
                'sesion_activa' => $usuario->sesion_activa,
            ],
        ]);
    }

    private function json(ResponseInterface $response, array $payload, int $status = 200): ResponseInterface
    {
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE));
        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus($status);
    }
}
