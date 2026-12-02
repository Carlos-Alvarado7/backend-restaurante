# Documentación de Endpoints

Base URLs locales:

- Auth: `http://localhost:8001`
- Reservas: `http://localhost:8002`
- Productos: `http://localhost:8003`
- Pedidos: `http://localhost:8004`

Autenticación protegida: header `Authorization: Bearer <token>`

Respuesta estándar:

```json
{
  "success": true,
  "message": "opcional",
  "data": {}
}
```

---

## ms-auth

### POST `/login`

Body:

```json
{
  "usuario": "admin",
  "contrasena": "admin123"
}
```

También acepta `correo` en lugar de `usuario`.

Respuesta 200:

```json
{
  "success": true,
  "message": "Inicio de sesión exitoso",
  "data": {
    "token": "...",
    "usuario": {
      "id": 1,
      "nombre": "Administrador General",
      "correo": "admin@restaurante.com",
      "usuario": "admin",
      "rol": "administrador"
    }
  }
}
```

### POST `/logout` (protegido)

Invalida el token y cierra la sesión.

### GET `/me` (protegido)

Retorna el usuario autenticado.

---

## ms-reservas

### Mesas

#### GET `/mesas` (protegido)

Lista todas las mesas.

#### POST `/mesas` (protegido)

```json
{
  "numero": "MESA-5",
  "capacidad": 4,
  "estado": "disponible"
}
```

#### PUT `/mesas/{id}` (protegido)

Actualiza `numero`, `capacidad` y/o `estado`.

#### PATCH `/mesas/{id}/estado` (protegido)

```json
{
  "estado": "ocupada"
}
```

Estados válidos: `disponible`, `reservada`, `ocupada`, `fuera_servicio`.

### Reservas

#### GET `/reservas` (protegido)

Query params opcionales:

- `fecha=YYYY-MM-DD`
- `cliente=texto`
- `estado=pendiente|confirmada|cancelada|finalizada`

#### POST `/reservas` (protegido)

```json
{
  "nombre_cliente": "Ana Pérez",
  "telefono_cliente": "3001112233",
  "cantidad_personas": 2,
  "fecha": "2026-06-15",
  "hora": "20:00",
  "mesa_id": 1,
  "observaciones": "Cumpleaños",
  "estado": "pendiente"
}
```

Validaciones:

- No fechas pasadas
- Mesa no fuera de servicio
- Capacidad suficiente
- Sin doble reserva misma mesa/horario

#### PUT `/reservas/{id}` (protegido)

Actualiza fecha, hora, mesa, personas, observaciones y estado.

#### PATCH `/reservas/{id}/cancelar` (protegido)

Marca la reserva como `cancelada`.

---

## ms-productos

#### GET `/categorias` (protegido)

Lista categorías del menú.

#### GET `/productos` (protegido)

Query params opcionales:

- `categoria_id=1`
- `categoria=Bebidas`
- `disponible=true|false`

#### POST `/productos` (protegido)

```json
{
  "nombre": "Jugo de Mora",
  "descripcion": "Natural",
  "precio": 7000,
  "disponible": true,
  "categoria_id": 2
}
```

#### PUT `/productos/{id}` (protegido)

Actualiza nombre, categoría, precio y disponibilidad.

#### DELETE `/productos/{id}` (protegido)

Elimina el producto.

---

## ms-pedidos

#### GET `/pedidos` (protegido)

Query params opcionales:

- `estado=pendiente|en_preparacion|entregado|pagado|cancelado`
- `mesa_id=1`

Incluye `cantidad_total_productos`, `subtotal`, `total` y `detalles`.

#### GET `/pedidos/{id}` (protegido)

Detalle de un pedido.

#### POST `/pedidos` (protegido)

```json
{
  "mesa_id": 1,
  "items": [
    {
      "producto_id": 1,
      "nombre_producto": "Hamburguesa Especial",
      "cantidad": 2,
      "precio_unitario": 28000
    }
  ]
}
```

Validaciones:

- Pedido no vacío
- Cantidades >= 1
- Mesa no `disponible` ni `fuera_servicio`

#### POST `/pedidos/{id}/items` (protegido)

Agrega un producto al pedido.

#### PUT `/pedidos/{id}/items/{itemId}` (protegido)

```json
{
  "cantidad": 3
}
```

#### DELETE `/pedidos/{id}/items/{itemId}` (protegido)

Elimina un ítem (el pedido no puede quedar vacío).

#### PATCH `/pedidos/{id}/estado` (protegido)

```json
{
  "estado": "en_preparacion"
}
```
