# HTTP Routes Contract: Gestión de Productos del Gimnasio (`006-gym-products`)

**Entry Point**: `/index.php?controller=product&action={action}`
**Authentication & RBAC Guard**: Enforced by `public/index.php` via `Auth::requireAccess('product', $controllers)`.
- Sin sesión activa: `302 Location: /index.php?controller=auth&action=login&error=auth_required`
- Rol sin permiso `'product'`: `302 Location: /index.php?controller={fallback}&action=index&error=forbidden`

## Endpoints (`ProductController`)

| Method | Action & Query Params | Form / Query Inputs | Success Response | Validation / Error Behavior |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `index` (`search`, `category`, `status`, `stock_alert`) | `search` (texto nombre/SKU), `category`, `status` (`available`/`inactive`), `stock_alert` (`all`/`low`/`out`) | `200` `views/products/index.php` con `$products`, `$summary`, `$filters`, `$hasActiveFilters` | Parámetros no reconocidos se normalizan a vacío/`all` |
| `GET` | `create` | — | `200` `views/products/create.php` | Formulario limpio con valores por defecto (`status='available'`, `min_stock=5`, `stock=0`) |
| `POST` | `store` | `sku`, `name`, `category`, `price`, `stock`, `min_stock`, `description`, `status` | `302 /index.php?controller=product&action=index&success=created` | `200` `create.php` con `$errors` por campo y `$old` preservado; rechaza SKU duplicado case-insensitive; método distinto de `POST` redirige a `create` |
| `GET` | `show&id={id}` | `id` (entero positivo) | `200` `views/products/show.php` con `$product`, `$movements`, `$members`, formulario de movimiento | Si producto no existe: `302 /index.php?controller=product&action=index&error=not_found` |
| `GET` | `edit&id={id}` | `id` (entero positivo) | `200` `views/products/edit.php` con `$product`, `$old` | Si producto no existe: `302 /index.php?controller=product&action=index&error=not_found` |
| `POST` | `update&id={id}` | `sku`, `name`, `category`, `price`, `stock`, `min_stock`, `description`, `status` | `302 /index.php?controller=product&action=index&success=updated` | `200` `edit.php` con `$errors` y `$old`; valida SKU único excluyendo `id`; si no existe redirige `error=not_found` |
| `POST` / `GET` | `delete&id={id}` | `id` | `302 /index.php?controller=product&action=index&success=deleted` | Si no existe: `error=not_found`; si tiene movimientos: `error=product_has_movements`; fallo DB: `error=delete_failed` |
| `POST` | `storeMovement&id={id}` | `movement_type` (`in`/`out`/`adjustment`), `quantity` (entero > 0 para `in`/`out`, o variación entera <> 0 para `adjustment`), `member_id` (opcional), `notes` | `302 /index.php?controller=product&action=show&id={id}&success=movement_recorded` | `200` `show.php` con `$movementErrors` y `$movementOld`; bloquea salida en producto `inactive` (`product_inactive`), salida/ajuste con stock negativo (`insufficient_stock`) y ajuste sin motivo (`notes` obligatorio) |

## Global Alert Keys (`views/layouts/header.php`)

- **Success**:
  - `movement_recorded` => `'Movimiento de inventario registrado exitosamente'`
- **Error**:
  - `product_has_movements` => `'No se puede eliminar un producto con historial de movimientos. Márquelo como Inactivo.'`
  - `product_inactive` => `'No se permiten salidas sobre un producto marcado como Inactivo'`
  - `insufficient_stock` => `'El stock disponible es insuficiente para ejecutar este movimiento'`
