# Research & Architectural Decisions: Gestión de Productos del Gimnasio (`006-gym-products`)

**Feature Branch**: `006-gym-products`
**Date**: 2026-12-14
**Input**: `specs/006-gym-products/spec.md`, `.specify/memory/constitution.md`

## Phase 0 Findings & Technical Decisions

### 1. Diseño relacional de dos tablas (`products` y `product_movements`)
- **Decision**: Modelar el inventario mediante la tabla maestra `products` (catálogo y stock vigente) y la tabla hija `product_movements` (bitácora inmutable de entradas, salidas y ajustes), usando `ON DELETE RESTRICT` en `product_movements.product_id` y `ON DELETE SET NULL` en `product_movements.member_id`.
- **Rationale**: Garantiza trazabilidad histórica auditable (`FR-008`), permite consultas O(1) del stock actual en el listado principal (`FR-001`, `FR-007`) y delega en la integridad referencial de PostgreSQL el bloqueo de eliminación física de productos con historial (`FR-005`), además de conservar el movimiento aunque un miembro sea dado de baja (`FR-013`).
- **Alternatives considered**:
  - Calcular el stock sumando todos los movimientos en cada lectura: descartado por mayor latencia en filtros y tarjetas resumen.
  - Almacenar solo `stock` sin bitácora: descartado porque incumple `FR-008` y `SC-005`.

### 2. Actualización atómica de stock con bloqueo pesimista por fila
- **Decision**: Ejecutar cada registro de movimiento dentro de una transacción PDO (`beginTransaction()` / `commit()` / `rollBack()`) bloqueando la fila del producto mediante `SELECT id, stock, status FROM products WHERE id = :id FOR UPDATE` antes de calcular el nuevo inventario, actualizar `products.stock` e insertar en `product_movements`.
- **Rationale**: Evita condiciones de carrera ante solicitudes concurrentes en recepción o sesiones simultáneas, asegurando las invariantes `stock >= 0` y estado `available` para salidas (`FR-011`, `FR-012`, `SC-002`).
- **Alternatives considered**:
  - Leer el stock fuera de transacción y actualizar con `UPDATE`: descartado por riesgo de sobrescritura en concurrencia (lost update).

### 3. Representación de cantidad firmada y stock resultante
- **Decision**: Almacenar `product_movements.quantity` como entero con signo no nulo (`> 0` para `in`, `< 0` para `out`, `<> 0` para `adjustment`) junto con `product_movements.resulting_stock` (`>= 0`), exigiendo `notes` obligatorias (3–300 caracteres) cuando `movement_type = 'adjustment'`.
- **Rationale**: Unifica el cálculo matemático (`nuevo_stock = stock_actual + delta`) en una sola ruta segura en PHP y PostgreSQL (`CHECK (quantity <> 0)` y `CHECK (resulting_stock >= 0)`), manteniendo un historial autoexplicativo (`FR-009`, `FR-010`, `SC-005`).
- **Alternatives considered**:
  - Cantidad siempre positiva interpretada en vista según el tipo: descartado porque los ajustes negativos/positivos requieren signo o un campo adicional.

### 4. Unicidad del código SKU insensible a mayúsculas
- **Decision**: Definir un índice único funcional en PostgreSQL `CREATE UNIQUE INDEX IF NOT EXISTS idx_products_sku_lower ON products (LOWER(sku))` complementado con `Product::skuExists(string $sku, ?int $excludeId = null)` antes de guardar.
- **Rationale**: Evita duplicados lógicos como `SUP-001` vs `sup-001` (`FR-003`, `SC-003`) tanto en concurrencia como en mensajes amigables de validación por campo en la interfaz del cliente.
- **Alternatives considered**:
  - `UNIQUE (sku)` sensible a mayúsculas: descartado por permitir colisiones visuales.

### 5. Integración nativa con el módulo RBAC (`005-access-management`)
- **Decision**: Registrar `'product' => 'ProductController'` en `$controllers` en `public/index.php` y agregar `'product' => 'Productos'` en `Role::AVAILABLE_MODULES` en `models/Role.php`.
- **Rationale**: Activa inmediatamente la protección de sesión, la verificación de permisos en `Auth::requireAccess()`, la visibilidad automática en la barra de navegación para `Administrador` y la asignación granular en `views/roles/` (`FR-015`, `SC-006`).
- **Alternatives considered**:
  - Dejar el módulo fuera de `Role::AVAILABLE_MODULES`: descartado porque impediría asignarlo a roles y ocultaría el enlace en el menú dinámico.

### 6. Compatibilidad estricta de entorno PHP, PSR-12 y DevSecOps CI/CD
- **Decision**: Implementar helper `stringLength()` compatible sin `ext-mbstring`, consultas 100 % parametrizadas con PDO (`prepare()` + `execute()`, cero `->query(`), escape `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` en toda salida PHP de vistas, líneas <= 120 caracteres y comentarios `CLIENTE` / `SERVIDOR`.
- **Rationale**: Cumple de forma directa los 5 principios de `.specify/memory/constitution.md`, las reglas de PHPCS PSR-12, PHPStan nivel 5 y los escaneos de seguridad de `.github/workflows/ci-cd.yml` y `security.yml`.
- **Alternatives considered**:
  - Llamar directamente a `mb_strlen()`: descartado porque `composer.json` no declara `ext-mbstring`.
