# Backend Restaurante XYZ

Microservicios PHP 8 + Slim Framework + Eloquent ORM para gestión de reservas y pedidos.

## Microservicios

| Servicio | Puerto | Base de datos | Descripción |
|----------|--------|---------------|-------------|
| `ms-auth` | 8001 | `db_auth` | Autenticación y sesión |
| `ms-reservas` | 8002 | `db_reservas` | Mesas y reservas |
| `ms-productos` | 8003 | `db_productos` | Menú y categorías |
| `ms-pedidos` | 8004 | `db_pedidos` | Pedidos y detalle |

## Requisitos

- PHP 8+
- Composer
- MySQL / MariaDB
- Extensiones PHP: `pdo_mysql`, `mbstring`, `json`

## Configuración de bases de datos

```bash
mysql -u root -p < database/ms-auth.sql
mysql -u root -p < database/ms-reservas.sql
mysql -u root -p < database/ms-productos.sql
mysql -u root -p < database/ms-pedidos.sql
```

## Instalación por microservicio

```bash
cd ms-auth
cp .env.example .env
# Editar credenciales MySQL en .env
composer install
php -S localhost:8001 -t public
```

Repetir para `ms-reservas` (8002), `ms-productos` (8003) y `ms-pedidos` (8004).

## Credenciales de prueba

| Usuario | Contraseña | Rol |
|---------|------------|-----|
| `admin` | `admin123` | administrador |
| `empleado` | `empleado123` | empleado |

También se puede iniciar sesión con el correo (`admin@restaurante.com`).

## Autenticación

Tras el login, enviar el token en cada petición protegida:

```
Authorization: Bearer <token>
```

## Documentación de endpoints

Ver [docs/endpoints.md](docs/endpoints.md).
