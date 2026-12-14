# Data Model: Gestión de Productos del Gimnasio (`006-gym-products`)

**Feature Branch**: `006-gym-products`
**Date**: 2026-12-14
**Input**: `specs/006-gym-products/spec.md`, `specs/006-gym-products/research.md`

## Entities Overview

```text
members (existente) <---(ON DELETE SET NULL, nullable)--- product_movements
products (maestro)  <---(ON DELETE RESTRICT, NOT NULL)--- product_movements
```

---

## 1. Entity: `Product` (tabla `products`)

Representa cada artículo comercializado o gestionado en el inventario del gimnasio.

### Fields & Constraints

| Field | SQL Type | Null / Default | Validation & Domain Constraints |
| :--- | :--- | :--- | :--- |
| `products.id` | `SERIAL PRIMARY KEY` | `NOT NULL` | Autoincremental en PostgreSQL |
| `products.sku` | `VARCHAR(40)` | `NOT NULL` | Obligatorio, longitud 2–40 caracteres, único insensible a mayúsculas (`idx_products_sku_lower`) |
| `products.name` | `VARCHAR(100)` | `NOT NULL` | Obligatorio, longitud 2–100 caracteres |
| `products.category` | `VARCHAR(60)` | `NOT NULL` | Enumerado: `Suplementos`, `Bebidas`, `Indumentaria`, `Accesorios`, `Equipamiento`, `Otros` |
| `products.price` | `DECIMAL(10, 2)` | `NOT NULL` | Numérico con hasta 2 decimales, rango `>= 0 AND <= 10000` |
| `products.stock` | `INTEGER` | `NOT NULL DEFAULT 0` | Entero no negativo (`>= 0`); en creación editable directamente, en edición controlado por catálogo o movimientos |
| `products.min_stock` | `INTEGER` | `NOT NULL DEFAULT 5` | Entero no negativo (`>= 0`) |
| `products.description` | `TEXT` | `NULL` | Opcional, longitud máxima 500 caracteres |
| `products.status` | `VARCHAR(20)` | `NOT NULL DEFAULT 'available'` | Enumerado: `available` (`Disponible`), `inactive` (`Inactivo`) |
| `products.created_at` | `TIMESTAMP` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` | Fecha y hora de creación en el servidor |

### Indexes (`products`)
- `idx_products_sku_lower`: `UNIQUE INDEX ON products (LOWER(sku))`
- `idx_products_category_status`: `INDEX ON products (category, status)`
- `idx_products_stock`: `INDEX ON products (stock, min_stock)`

### Derived Inventory Level Rules (`Product::getStockLevel()`)
- **`Sin stock`** (`out`): `products.stock === 0`
- **`Stock bajo`** (`low`): `products.stock > 0 && products.stock <= products.min_stock`
- **`En stock`** (`ok`): `products.stock > products.min_stock`

---

## 2. Entity: `ProductMovement` (tabla `product_movements`)

Registra cada variación auditable de existencias de un producto.

### Fields & Constraints

| Field | SQL Type | Null / Default | Validation & Domain Constraints |
| :--- | :--- | :--- | :--- |
| `product_movements.id` | `SERIAL PRIMARY KEY` | `NOT NULL` | Autoincremental en PostgreSQL |
| `product_movements.product_id` | `INTEGER` | `NOT NULL` | `REFERENCES products(id) ON DELETE RESTRICT`; producto existente obligatorio |
| `product_movements.member_id` | `INTEGER` | `NULL` | `REFERENCES members(id) ON DELETE SET NULL`; miembro existente opcional (orientado a `out`) |
| `product_movements.movement_type` | `VARCHAR(20)` | `NOT NULL` | Enumerado: `in` (`Entrada`), `out` (`Salida`), `adjustment` (`Ajuste`) |
| `product_movements.quantity` | `INTEGER` | `NOT NULL` | Entero distinto de cero (`quantity <> 0`); `> 0` para `in`, `< 0` para `out`, variación entera positiva o negativa para `adjustment` |
| `product_movements.resulting_stock` | `INTEGER` | `NOT NULL` | Entero no negativo (`resulting_stock >= 0`) tras aplicar `quantity` |
| `product_movements.notes` | `VARCHAR(300)` | `NULL` | Obligatoria (3–300 caracteres) cuando `movement_type = 'adjustment'`; opcional hasta 300 caracteres para `in` y `out` |
| `product_movements.created_at` | `TIMESTAMP` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` | Fecha y hora del movimiento |

### Indexes (`product_movements`)
- `idx_product_movements_product_created`: `INDEX ON product_movements (product_id, created_at DESC, id DESC)`
- `idx_product_movements_member_id`: `INDEX ON product_movements (member_id)`

---

## 3. State Transitions & Integrity Rules

1. **Eliminación física vs desactivación**:
   - Si `SELECT COUNT(*) FROM product_movements WHERE product_id = :id` es `> 0`, se bloquea el `DELETE` (`error=product_has_movements`) y se conserva la integridad (`ON DELETE RESTRICT`).
   - El usuario puede cambiar `products.status` a `inactive` manteniendo el historial intacto.
2. **Transacción atómica de movimiento (`ProductMovement::recordMovement`)**:
   - `BEGIN` -> `SELECT id, stock, status FROM products WHERE id = :id FOR UPDATE`.
   - Si `movement_type === 'out'` y `products.status !== 'available'`: `ROLLBACK` y error `product_inactive`.
   - Calcular `$newStock = $currentStock + $signedDelta`.
   - Si `$newStock < 0`: `ROLLBACK` y error `insufficient_stock`.
   - Ejecutar `UPDATE products SET stock = :stock WHERE id = :id` + `INSERT INTO product_movements (...)` -> `COMMIT`.

---

## 4. Idempotent Seed Dataset (`database/schema.sql`)

- **5 productos iniciales**:
  1. `SUP-001`: `Proteína Whey 2lb` (`Suplementos`, `55.00`, stock `14`, min `5`, `available`) -> `En stock`
  2. `BEB-001`: `Bebida Isotónica 500ml` (`Bebidas`, `2.50`, stock `4`, min `10`, `available`) -> `Stock bajo`
  3. `ACC-001`: `Guantes de Entrenamiento Pro` (`Accesorios`, `18.00`, stock `0`, min `4`, `available`) -> `Sin stock`
  4. `IND-001`: `Camiseta Dry-Fit Gimnasio` (`Indumentaria`, `22.00`, stock `9`, min `5`, `available`) -> `En stock`
  5. `SUP-002`: `Creatina Monohidratada 300g` (`Suplementos`, `32.00`, stock `6`, min `4`, `inactive`) -> `En stock` (`Inactivo`)
- **3 movimientos iniciales** (insertados de forma idempotente verificando ausencia previa de movimientos para cada SKU):
  1. `SUP-001`: `in` (`+16`, `resulting_stock = 16`, `'Carga inicial de inventario'`)
  2. `SUP-001`: `out` (`-2`, `resulting_stock = 14`, miembro `juan.perez@email.com`, `'Compra en recepción'`)
  3. `BEB-001`: `in` (`+4`, `resulting_stock = 4`, `'Reposición semanal de refrigerador'`)
