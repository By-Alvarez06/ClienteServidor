---

description: "Lista de tareas ordenadas por dependencias para implementar Gestión de Productos del Gimnasio"
---

# Tasks: Gestión de Productos del Gimnasio (`006-gym-products`)

**Input**: Design documents from `/specs/006-gym-products/`

**Prerequisites**: `plan.md` (required), `spec.md` (required), `research.md`, `data-model.md`, `contracts/http-routes.md`, `quickstart.md`

**Tests**: No se solicitaron pruebas unitarias automatizadas en `spec.md`; las validaciones de sintaxis PHP, seguridad DevSecOps, esquema PostgreSQL y escenarios HTTP E2E se cubren en la Fase 6 (Polish) conforme a `quickstart.md` y la Constitución.

**Organization**: Las tareas están agrupadas por historia de usuario (`US1`, `US2`, `US3`) para permitir implementación y verificación independiente por incremento.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Puede ejecutarse en paralelo (archivos distintos sin dependencias sobre tareas incompletas)
- **[Story]**: Historia de usuario a la que pertenece la tarea (`[US1]`, `[US2]`, `[US3]`)
- Todas las descripciones incluyen rutas exactas de archivos en el repositorio

## Path Conventions

- Estructura MVC en la raíz del repositorio: `config/`, `database/`, `models/`, `controllers/`, `views/`, `public/`.

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Registro del controlador en el router principal, integración en el catálogo de módulos RBAC, alertas globales y estilos base

- [X] T001 Registrar `'product' => 'ProductController'` en el mapa `$controllers` manteniendo comentarios `SERVIDOR` y estándar PSR-12 en `public/index.php` (`FR-015`)
- [X] T002 [P] Agregar `'product' => 'Productos'` en `Role::AVAILABLE_MODULES` para habilitar visibilidad dinámica y asignación de permisos por rol en `models/Role.php` (`FR-015`)
- [X] T003 [P] Agregar mensajes globales de éxito y error (`movement_recorded`, `product_has_movements`, `product_inactive`, `insufficient_stock`) escapados con `htmlspecialchars()` en `views/layouts/header.php` según `contracts/http-routes.md`
- [X] T004 [P] Agregar estilos responsivos acotados (`.summary-grid`, `.summary-card`, `.badge-warning`) reutilizando la paleta existente en `public/assets/css/style.css`

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Esquema PostgreSQL, semillas idempotentes y modelos base requeridos antes de las historias de usuario

**⚠️ CRITICAL**: Ninguna historia de usuario puede comenzar hasta completar esta fase

- [X] T005 Agregar tablas `products` y `product_movements` con restricciones (`CHECK`, `ON DELETE RESTRICT` hacia `products`, `ON DELETE SET NULL` hacia `members`), índices (`idx_products_sku_lower`, `idx_products_category_status`, `idx_products_stock`, `idx_product_movements_product_created`, `idx_product_movements_member_id`) y semillas idempotentes (5 productos y 3 movimientos) en `database/schema.sql` según `data-model.md` (`products.sku`, `products.name`, `products.category`, `products.price`, `products.stock`, `products.min_stock`, `products.description`, `products.status`, `product_movements.product_id`, `product_movements.member_id`, `product_movements.movement_type`, `product_movements.quantity`, `product_movements.resulting_stock`, `product_movements.notes`)
- [X] T006 [P] Crear modelo base `Product` con constantes (`CATEGORIES`, `STATUSES`), `getStockLevel()` (`Sin stock`, `Stock bajo`, `En stock`), `getAll()`, `getById()`, `skuExists()` insensible a mayúsculas y `hasMovements()` mediante prepared statements PDO en `models/Product.php` según `data-model.md` (`products.sku`, `products.name`, `products.category`, `products.price`, `products.stock`, `products.min_stock`, `products.status`)
- [X] T007 [P] Crear modelo base `ProductMovement` con constante `TYPES` (`in`, `out`, `adjustment`) y `getByProductId()` con `LEFT JOIN members` ordenado cronológicamente descendente en `models/ProductMovement.php` según `data-model.md` (`product_movements.product_id`, `product_movements.member_id`, `product_movements.movement_type`, `product_movements.quantity`, `product_movements.resulting_stock`, `product_movements.notes`)

**Checkpoint**: Esquema y modelos base listos — las historias de usuario pueden desarrollarse en orden de prioridad

---

## Phase 3: User Story 1 - Administración del catálogo de productos del gimnasio (Priority: P1) 🎯 MVP

**Goal**: Permitir listar, registrar, editar y eliminar productos (bloqueando la eliminación física si existen movimientos registrados) con validación de SKU único e indicadores de stock

**Independent Test**: Abrir `/index.php?controller=product&action=index` con sesión autorizada, intentar crear un producto con SKU `sup-001` verificando rechazo por duplicado, crear un producto válido nuevo, editar su precio y stock mínimo, eliminar el producto sin movimientos e intentar eliminar `SUP-001` confirmando bloqueo `error=product_has_movements`

### Implementation for User Story 1

- [X] T008 [US1] Implementar `Product::create(array $data)`, `Product::update(int $id, array $data)` y `Product::delete(int $id)` mediante prepared statements PDO en `models/Product.php` según `data-model.md` (`products.sku`, `products.name`, `products.category`, `products.price`, `products.stock`, `products.min_stock`, `products.description`, `products.status`)
- [X] T009 [US1] Crear `ProductController` con acciones `index()`, `create()`, `store()`, `edit()`, `update()`, `delete()`, guardias `POST`, helper `stringLength()` compatible sin `ext-mbstring`, validación de `products.sku` (2–40 chars único), `products.name` (2–100 chars), `products.category`, `products.price` (`0..10000`), `products.stock` (`>= 0`), `products.min_stock` (`>= 0`), `products.description` (`<= 500` chars) y `products.status`, más bloqueo `product_has_movements` en `controllers/ProductController.php` según `data-model.md` y `contracts/http-routes.md`
- [X] T010 [P] [US1] Crear vista principal del catálogo sanitizada con `htmlspecialchars()` (ID, SKU, nombre con enlace a detalle, categoría, precio, stock actual/mínimo, insignia de nivel de inventario, estado y acciones Editar/Eliminar) en `views/products/index.php` (`FR-001`, `FR-007`)
- [X] T011 [P] [US1] Crear vista de alta de producto sanitizada con `htmlspecialchars()` preservando entradas válidas y mostrando errores por campo en `views/products/create.php` según `contracts/http-routes.md` (`FR-002`)
- [X] T012 [P] [US1] Crear vista de edición de producto sanitizada con `htmlspecialchars()` preservando entradas válidas y mostrando errores por campo en `views/products/edit.php` según `contracts/http-routes.md` (`FR-004`)

**Checkpoint**: Con esta fase completa, US1 funciona de forma independiente como MVP del catálogo de productos

---

## Phase 4: User Story 2 - Control de inventario y movimientos de stock (Priority: P2)

**Goal**: Mostrar el detalle de cada producto con su historial cronológico de movimientos y registrar `Entrada`, `Salida` (con miembro opcional) y `Ajuste` (con motivo obligatorio) de manera atómica sin permitir stock negativo

**Independent Test**: Ingresar al detalle de `SUP-001`, registrar una `Entrada` (+3), una `Salida` (-2) vinculada a un miembro y un `Ajuste` (+1) con motivo validando el cálculo exacto de `stock` y `resulting_stock`; luego probar `Salida` mayor al stock disponible y `Salida` sobre `SUP-002` (`inactive`) confirmando su bloqueo

### Implementation for User Story 2

- [X] T013 [US2] Implementar `ProductMovement::recordMovement(int $productId, array $data)` usando transacción PDO (`beginTransaction()`, `SELECT ... FOR UPDATE`, validación de `products.status = 'available'` para salidas y stock resultante `>= 0`, `UPDATE products`, `INSERT INTO product_movements`, `commit()`/`rollBack()`) en `models/ProductMovement.php` según `data-model.md` (`product_movements.product_id`, `product_movements.member_id`, `product_movements.movement_type`, `product_movements.quantity`, `product_movements.resulting_stock`, `product_movements.notes`)
- [X] T014 [US2] Agregar acciones `show()` y `storeMovement()` en `controllers/ProductController.php` cargando miembros existentes (`Member::getAll()`), validando `product_movements.movement_type`, `product_movements.quantity` (`> 0` para `in`/`out`, variación entera `<> 0` para `adjustment`), `product_movements.member_id` opcional y `product_movements.notes` obligatoria (3–300 chars) para `adjustment` (`<= 300` opcional en otros tipos) según `data-model.md` y `contracts/http-routes.md`
- [X] T015 [P] [US2] Crear vista de detalle del producto sanitizada con `htmlspecialchars()` (ficha resumen, indicador de nivel de stock, formulario `POST storeMovement` con miembro opcional y tabla cronológica de movimientos) en `views/products/show.php` (`FR-008`, `FR-009`, `FR-010`, `FR-013`)

**Checkpoint**: US1 y US2 operan juntas garantizando trazabilidad histórica y consistencia atómica de stock

---

## Phase 5: User Story 3 - Búsqueda, filtrado y monitoreo de alertas de reposición (Priority: P3)

**Goal**: Incorporar tarjetas resumen del catálogo (`Total`, `Stock bajo`, `Sin stock`) y filtros combinados por texto (nombre o SKU), categoría, disponibilidad y alerta de inventario con estado vacío diferenciado

**Independent Test**: Filtrar el catálogo por `search`, `category`, `status` y `stock_alert=low` / `stock_alert=out` verificando el subconjunto mostrado, los contadores globales de resumen y la acción `"Limpiar filtros"` ante búsquedas sin resultados

### Implementation for User Story 3

- [X] T016 [US3] Extender `Product::getAll(array $filters = [])` (filtros `search` `ILIKE` en `name`/`sku`, `category`, `status` y `stock_alert` en `all`/`low`/`out`) y agregar `Product::getSummary()` con conteos globales (`total`, `low_stock`, `out_of_stock`) en `models/Product.php` (`FR-014`)
- [X] T017 [US3] Actualizar `ProductController::index()` para normalizar los filtros `GET` (`search`, `category`, `status`, `stock_alert`) y pasar `$summary`, `$filters` y `$hasActiveFilters` a la vista en `controllers/ProductController.php` (`FR-014`)
- [X] T018 [US3] Agregar tarjetas resumen globales, formulario de filtros `GET` (sin `required`), botón `"Limpiar filtros"` y estado vacío diferenciado en `views/products/index.php` (`FR-014`)

**Checkpoint**: Las tres historias de usuario (US1–US3) operan de forma independiente y coordinada

---

## Phase 6: Polish & Cross-Cutting Concerns

**Purpose**: Auditoría estática DevSecOps/PSR-12/PHPStan y validación integral en los 2 nodos Docker

- [X] T019 Auditar todos los archivos creados y modificados (`database/schema.sql`, `models/Role.php`, `models/Product.php`, `models/ProductMovement.php`, `controllers/ProductController.php`, `views/layouts/header.php`, `views/products/*.php`, `public/index.php`, `public/assets/css/style.css`) verificando comentarios `CLIENTE`/`SERVIDOR`, PSR-12, PHPStan nivel 5 y reglas DevSecOps de `.github/workflows/ci-cd.yml` y `security.yml`
- [X] T020 Ejecutar todas las verificaciones de `specs/006-gym-products/quickstart.md` sobre el stack Docker de 2 nodos (`php -l` en `gimnasio-servidor`, doble ejecución idempotente de `database/schema.sql` en `gimnasio-db` y pruebas HTTP E2E en `http://localhost:8082` para US1, US2, US3 y protección RBAC)

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: Inicia de inmediato (`T001`–`T004`, con `T002`–`T004` en paralelo).
- **Foundational (Phase 2)**: **BLOQUEA** todas las historias de usuario (`T005` primero; `T006` y `T007` en paralelo).
- **User Story 1 (Phase 3 - P1 🎯 MVP)**: Depende de `T001`, `T003`, `T005`, `T006` (`T008` -> `T009`, luego `T010`–`T012` en paralelo).
- **User Story 2 (Phase 4 - P2)**: Depende de `T007`, `T009` (`T013` -> `T014` -> `T015`).
- **User Story 3 (Phase 5 - P3)**: Depende de `T004`, `T006`, `T009`, `T010` (`T016` -> `T017` -> `T018`).
- **Polish (Phase 6)**: Depende de todas las fases anteriores (`T019` -> `T020`).

### Parallel Opportunities

- **Phase 1**: `T002`, `T003` y `T004` en paralelo.
- **Phase 2**: `T006` (`models/Product.php`) y `T007` (`models/ProductMovement.php`) en paralelo.
- **Phase 3 (US1)**: `T010`, `T011` y `T012` (vistas de catálogo y formularios) en paralelo.

---

## Implementation Strategy

### MVP First (Solo User Story 1)

1. Completar Phase 1 (`T001`–`T004`) y Phase 2 (`T005`–`T007`).
2. Completar Phase 3 (`T008`–`T012`).
3. **VALIDAR MVP**: Comprobar CRUD completo, SKU único y protección `product_has_movements` en `http://localhost:8082/index.php?controller=product&action=index`.

### Incremental Delivery

1. Setup + Foundational -> esquema y modelos listos.
2. US1 (`T008`–`T012`) -> catálogo CRUD operativo (MVP).
3. US2 (`T013`–`T015`) -> movimientos transaccionales e historial auditable.
4. US3 (`T016`–`T018`) -> filtros combinados y alertas de reposición.
5. Phase 6 (`T019`–`T020`) -> auditoría DevSecOps y validación E2E en Docker.

---

## Notes

- Ejecutar secuencialmente tareas que editan el mismo archivo: `models/Product.php` (`T006` -> `T008` -> `T016`), `models/ProductMovement.php` (`T007` -> `T013`), `controllers/ProductController.php` (`T009` -> `T014` -> `T017`), `views/products/index.php` (`T010` -> `T018`).
