# Quickstart & Validation Guide: Gestión de Productos del Gimnasio (`006-gym-products`)

## 1. Prerequisites
- Contenedores Docker activos mediante `docker compose up -d`:
  - Nodo Cliente (`gimnasio-cliente`, Nginx): `http://localhost:8082`
  - Nodo Servidor (`gimnasio-servidor`, PHP 8.1)
  - Base de Datos (`gimnasio-db`, PostgreSQL 14, DB `gimnasio_db`, usuario `postgres`)
- Credenciales iniciales de prueba:
  - Administrador: `admin@gimnasio.local` / `Admin123!`
  - Entrenador (sin acceso por defecto a `product`): `entrenador@gimnasio.local` / `Entrenador123!`

## 2. Database Schema & Idempotency Check
Ejecutar el esquema dos veces consecutivas y comprobar ausencia de errores y conteo exacto de semillas:
```bash
docker exec -i gimnasio-db psql -U postgres -d gimnasio_db < database/schema.sql
docker exec -i gimnasio-db psql -U postgres -d gimnasio_db < database/schema.sql
docker exec gimnasio-db psql -U postgres -d gimnasio_db -c "SELECT (SELECT COUNT(*) FROM products) AS products_count, (SELECT COUNT(*) FROM product_movements) AS movements_count;"
```
Resultado esperado tras ambas ejecuciones: `products_count = 5`, `movements_count = 3`.

## 3. Static Syntax & DevSecOps Checks
1. Verificar sintaxis PHP en el contenedor servidor (`php -l`):
   - `public/index.php`, `models/Role.php`, `models/Product.php`, `models/ProductMovement.php`, `controllers/ProductController.php`, `views/layouts/header.php`, `views/products/*.php`.
2. Verificar cumplimiento DevSecOps y PSR-12:
   - Cero llamadas `->query(` en modelos y controladores.
   - Cero `echo ... $...` sin `htmlspecialchars()` en `views/products/*.php` y `views/layouts/header.php`.
   - Longitud de línea `<= 120` caracteres y cero espacios finales en archivos PHP backend.

## 4. End-to-End Scenarios (`http://localhost:8082`)
1. **Protección RBAC**:
   - Sin sesión en `/index.php?controller=product&action=index` -> `302` hacia `auth&action=login&error=auth_required`.
   - Como `Entrenador` (`entrenador@gimnasio.local`) -> `302` con `error=forbidden` y enlace `Productos` oculto en el menú.
   - Como `Administrador` (`admin@gimnasio.local`) -> enlace `Productos` visible y acceso `200` al catálogo.
2. **US1 — CRUD de productos y SKU único**:
   - Verificar tarjetas de resumen iniciales (`5` productos, `1` stock bajo `BEB-001`, `1` sin stock `ACC-001`).
   - Intentar crear producto con SKU existente en minúsculas (`sup-001`) -> error de unicidad con valores preservados.
   - Crear producto nuevo (`EQU-099`), editarlo y verificar actualización; intentar borrar `SUP-001` (con historial) -> bloqueado con `error=product_has_movements`; eliminar `EQU-099` (sin movimientos) -> `success=deleted`.
3. **US2 — Movimientos de inventario (`show` y `storeMovement`)**:
   - En un producto `available`, registrar `Entrada` (+5), registrar `Salida` (-2 con miembro asociado) y registrar `Ajuste` (+1 con motivo) comprobando el cálculo exacto de `stock` y `resulting_stock` en el historial.
   - Intentar `Salida` mayor al stock disponible -> rechazo manteniendo el stock intacto.
   - Intentar `Salida` sobre producto `SUP-002` (`inactive`) -> rechazo por producto inactivo.
4. **US3 — Búsqueda, filtros y estado vacío**:
   - Filtrar por `search`, `category`, `status` y `stock_alert=low` / `stock_alert=out` verificando resultados acotados, `"Limpiar filtros"` y mensaje diferenciado sin coincidencias.
