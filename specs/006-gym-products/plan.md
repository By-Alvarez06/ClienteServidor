# Implementation Plan: Gestión de Productos del Gimnasio

**Branch**: `006-gym-products` | **Date**: 2026-12-14 | **Spec**: [spec.md](file:///home/byron1/Repositorios/ClienteServidor/specs/006-gym-products/spec.md)

**Input**: Feature specification from `/specs/006-gym-products/spec.md`

## Summary

Implementar el módulo **Gestión de Productos del Gimnasio** sobre la arquitectura Cliente-Servidor MVC en PHP 8.1 + PostgreSQL 14, manteniendo compatibilidad total con los módulos existentes (`Miembros`, `Clases`, `Pagos`, `Rutinas`, `Servicios`, `Casilleros`) y con el sistema de autenticación y roles RBAC (`005-access-management`). El diseño incorpora el catálogo de productos (`products`) con unicidad case-insensitive de SKU e indicadores de inventario (`En stock`, `Stock bajo`, `Sin stock`), una bitácora transaccional de movimientos (`product_movements`: `Entrada`, `Salida` con miembro opcional y `Ajuste` con motivo obligatorio) protegida con bloqueo `SELECT ... FOR UPDATE`, y filtros combinados con contadores resumen globales.

## Technical Context

**Language/Version**: PHP 8.1 (contenedores servidor sin dependencia obligatoria de `ext-mbstring`)
**Primary Dependencies**: PDO (`pdo_pgsql`), sesiones PHP nativas (`Auth`), Nginx (nodo cliente proxy inverso)
**Storage**: PostgreSQL 14 (`gimnasio_db`, tablas `products` y `product_movements` con FK hacia `members`)
**Testing**: Validación estática DevSecOps + PSR-12/PHPStan nivel 5 + `php -l` + pruebas E2E HTTP sobre stack Docker de 2 nodos (`http://localhost:8082`)
**Target Platform**: Linux Docker (2 nodos: `gimnasio-cliente` `10.28.0.10` / `gimnasio-servidor` `10.28.0.20` + `gimnasio-db` `10.28.0.21`)
**Project Type**: Aplicación web monolítica PHP MVC Cliente-Servidor
**Performance Goals**: Renderizado de catálogo, filtros SQL parametrizados y transacciones de stock < 200 ms en carga local de gimnasio
**Constraints**: Cero `->query()`, escape `htmlspecialchars()` obligatorio en vistas, DDL idempotente en PostgreSQL, PSR-12 (`<= 120` chars), análisis PHPStan nivel 5
**Scale/Scope**: ~50–1,000 productos en catálogo, miles de movimientos históricos, acceso concurrente multi-rol en recepción y administración

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

1. **Separación Arquitectónica Cliente-Servidor**: **PASA** — Las vistas (`views/products/*.php`) solo renderizan HTML sanitizado para el cliente y envían formularios HTTP al punto de entrada `public/index.php`; toda validación, cálculo de stock y persistencia reside en `controllers/ProductController.php` y `models/Product*.php` con comentarios `CLIENTE` y `SERVIDOR`.
2. **Patrón MVC Puro y Enrutamiento Centralizado**: **PASA** — El módulo se enruta únicamente mediante `public/index.php` (`?controller=product&action=...`) usando `Database::getInstance()->getConnection()`, sin archivos PHP públicos directos ni frameworks externos.
3. **Integridad de Base de Datos y Seguridad por Defecto**: **PASA** — Consultas 100 % preparadas (`prepare()` + `execute()`), cero `->query(`, escape `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` en todas las vistas, validación en servidor y transacciones atómicas `FOR UPDATE`.
4. **Evolución de Esquema Idempotente en PostgreSQL**: **PASA** — Las tablas `products` y `product_movements`, sus índices y semillas en `database/schema.sql` usan `CREATE TABLE IF NOT EXISTS`, `CREATE INDEX IF NOT EXISTS` y `INSERT ... WHERE NOT EXISTS`.
5. **Calidad Estática y Compatibilidad CI/CD**: **PASA** — Código backend conforme a PSR-12 (`<= 120` caracteres, sin espacios finales, sin cierre `?>`) y PHPStan nivel 5, sin depender de `ext-mbstring`.

*Re-evaluación post-Phase 1*: Los artefactos [research.md](file:///home/byron1/Repositorios/ClienteServidor/specs/006-gym-products/research.md), [data-model.md](file:///home/byron1/Repositorios/ClienteServidor/specs/006-gym-products/data-model.md), [http-routes.md](file:///home/byron1/Repositorios/ClienteServidor/specs/006-gym-products/contracts/http-routes.md) y [quickstart.md](file:///home/byron1/Repositorios/ClienteServidor/specs/006-gym-products/quickstart.md) mantienen las 5 puertas constitucionales en verde sin excepciones.

## Project Structure

### Documentation (this feature)

```text
specs/006-gym-products/
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
│   └── http-routes.md
├── checklists/
│   └── requirements.md
└── tasks.md
```

### Source Code (repository root)

```text
config/
└── Auth.php                       # Sin cambios; valida permiso 'product' en roles activos

controllers/
└── ProductController.php          # CRUD de catálogo, filtros, detalle y movimientos

database/
└── schema.sql                     # Tablas products, product_movements, índices y semillas idempotentes

models/
├── Role.php                       # Registrar 'product' => 'Productos' en AVAILABLE_MODULES
├── Product.php                    # Modelo catálogo, resumen, SKU único, nivel de stock y filtros
└── ProductMovement.php            # Modelo bitácora e inserción transaccional atómica de stock

public/
├── index.php                      # Registrar 'product' => 'ProductController' en $controllers
└── assets/css/style.css           # Estilos acotados: .summary-grid, .summary-card, .badge-warning

views/
├── layouts/header.php             # Alertas globales de producto/movimientos
└── products/
    ├── index.php                  # Resumen, filtros combinados y tabla de catálogo
    ├── create.php                 # Formulario de creación de producto
    ├── edit.php                   # Formulario de edición de producto
    └── show.php                   # Ficha detalle, formulario de movimiento e historial cronológico
```

**Structure Decision**: Integración directa en la arquitectura MVC existente del repositorio (`config/`, `database/`, `models/`, `controllers/`, `views/`, `public/`) sin introducir carpetas ni capas adicionales.

## Complexity Tracking

> No existen violaciones a la Constitución; la tabla permanece vacía.

| Violation | Why Needed | Simpler Alternative Rejected Because |
| :--- | :--- | :--- |
| — | — | — |
