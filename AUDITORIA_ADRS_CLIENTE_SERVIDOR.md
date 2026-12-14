# Auditoría Arquitectónica (ADRs Estilo 1: Cliente-Servidor)

- **Fecha de auditoría**: 2026-12-14
- **Rama auditada**: `main`
- **Commit exacto en `main`**: `5f401e1` (`Merge pull request #5 from By-Alvarez06/006-gym-products`)
- **Documento de referencia**: [adrs_estilo_1_cliente_servidor_p_g_34_47.md](file:///home/byron1/Repositorios/ClienteServidor/adrs_estilo_1_cliente_servidor_p_g_34_47.md)
- **Alcance del código inspeccionado**: `73` archivos PHP activos en `public/`, `config/`, `models/`, `controllers/`, `views/`, además de `database/schema.sql`, `docker-compose.yml`, `docker/nginx-cliente.conf`, `.github/workflows/ci-cd.yml` y `public/assets/js/main.js`.

> **Nota metodológica sobre el archivo fuente**: El archivo [adrs_estilo_1_cliente_servidor_p_g_34_47.md](file:///home/byron1/Repositorios/ClienteServidor/adrs_estilo_1_cliente_servidor_p_g_34_47.md) contiene la introducción al estilo Cliente-Servidor y la tabla resumen de las 7 decisiones típicas (`CS-001` a `CS-006` más *Modo sin conexión y sincronización*), sin incluir el desarrollo completo MADR 4.0.0 de cada ficha individual. La auditoría se realizó evaluando de forma estricta cada decisión declarada en dicha tabla frente a la implementación real en `main`.

---

## 1. Dictamen Ejecutivo

**¿La solución cumple estrictamente con TODOS los ADRs de la batería?** **NO.**

La aplicación demuestra una implementación sólida del patrón **Cliente delgado (SSR/MPA) + Servidor MVC + PostgreSQL en 2 nodos** (`CS-001`) y un alto nivel de integridad transaccional y de esquema en los módulos desarrollados con SDD (`001` a `006`), pero **no cumple estrictamente la batería completa** por:
1. **`CS-004` (No cumple)**: el servidor mantiene **estado de sesión local en memoria/archivos PHP (`$_SESSION`)** —patrón correspondiente al ADR reemplazado `CS-003`— y carece de mecanismos sin estado (tokens) o almacén externo compartido (Redis/BD) y de balanceo multi-instancia para escalar horizontalmente ante picos.
2. **`CS-002` (Cumple parcialmente)**: persistencia de mutaciones destructivas (`delete`, `logout`) aceptando peticiones `GET` en varios controladores y falta de validación `REQUEST_METHOD === 'POST'` en controladores base legacy (`MemberController`, `ClassController`, `PaymentController`, `InstructorController`), además de cabeceras CORS abiertas (`*`, `PUT, DELETE`) en Nginx innecesarias para un MPA con cookies.
3. **`CS-005` (Cumple parcialmente)**: ausencia total de protección **CSRF** en los `33` formularios `POST` (`0` tokens CSRF), `5` llamadas `->query()` y `37` salidas sin `htmlspecialchars()` en código base legacy, más exposición directa de `$e->getMessage()` al cliente ante fallos de servidor/BD.

---

## 2. Matriz Resumen de Cumplimiento por ADR

| ADR Batería | Catálogo | Decisión Arquitectónica | Veredicto Estricto | Nivel de Riesgo / Brecha |
| :--- | :--- | :--- | :--- | :--- |
| **`CS-001`** | ADR-01 | Reparto cliente/servidor: Cliente delgado (SSR/MPA) vs grueso (SPA) | **CUMPLE** | Bajo (código muerto `InstructorController` sin registrar) |
| **`CS-002`** | ADR-02, ADR-04 | Contrato y protocolo de comunicación HTTP | **CUMPLE PARCIALMENTE** | Medio (mutaciones por `GET`, legacy sin `POST`, CORS amplio) |
| **`CS-003`** | ADR-08 | Sesión con estado en el servidor *(marcado como reemplazado)* | **IMPLEMENTADO (Reemplazado en batería)** | Ver `CS-004` |
| **`CS-004`** | ADR-11 | Escalado del servidor / servidor sin estado ante picos | **NO CUMPLE** | Alto (sesión local PHP + nodo único fijo `10.28.0.20`) |
| **`CS-005`** | ADR-03 | Validación e integridad (autoridad del servidor y datos) | **CUMPLE PARCIALMENTE** | Alto (sin tokens CSRF; deuda heredada en módulos legacy) |
| **`CS-006`** | ADR-12, 14, 15 | Inferencia de IA (cliente vs servidor) | **NO APLICA** | N/A (el sistema no incorpora modelos ni llamadas de IA) |
| **Sin código** | ADR-03, ADR-04 | Modo sin conexión y sincronización *(No se desarrolla)* | **NO APLICA** | N/A (fuera de alcance; operación 100 % en línea) |

---

## 3. Inventario Verificado en `main` (`5f401e1`)

- **Router central**: [index.php](file:///home/byron1/Repositorios/ClienteServidor/public/index.php) (`11` controladores registrados: `auth`, `member`, `class`, `payment`, `routine`, `service`, `locker`, `product`, `diet`, `user`, `role`).
- **Configuración**: `2` archivos ([Auth.php](file:///home/byron1/Repositorios/ClienteServidor/config/Auth.php), [database.php](file:///home/byron1/Repositorios/ClienteServidor/config/database.php)).
- **Modelos (`15`)**: `Class`, `DietMeal`, `DietPlan`, `Instructor`, `Locker`, `Member`, `Payment`, `Product`, `ProductMovement`, `Role`, `Routine`, `RoutineExercise`, `Service`, `ServiceRequest`, `User`.
- **Controladores (`12`)**: los `11` registrados más [InstructorController.php](file:///home/byron1/Repositorios/ClienteServidor/controllers/InstructorController.php) (no enlazado en `$controllers`).
- **Vistas (`43`)**: `layouts/` (`2`), `auth/` (`1`), `classes/` (`3`), `diet/` (`6`), `lockers/` (`4`), `members/` (`3`), `payments/` (`2`), `products/` (`4`), `roles/` (`3`), `routines/` (`6`), `services/` (`6`), `users/` (`3`).
- **Esquema PostgreSQL (`15` tablas)**: `members`, `classes`, `membership_types`, `payments`, `routines`, `routine_exercises`, `roles`, `users`, `services`, `service_requests`, `lockers`, `products`, `product_movements`, `diet_plans`, `diet_meals`.
- **Salud sintáctica PHP (`php -l` en `gimnasio-servidor`)**: `73/73` archivos PHP sin errores de sintaxis (`ALL_PHP_SYNTAX_OK`).

---

## 4. Evaluación Detallada por ADR

### `CS-001` (ADR-01) — Reparto de responsabilidades cliente/servidor — **CUMPLE**

**Evidencia positiva**:
- **Separación física de nodos** en [docker-compose.yml](file:///home/byron1/Repositorios/ClienteServidor/docker-compose.yml) y [nginx-cliente.conf](file:///home/byron1/Repositorios/ClienteServidor/docker/nginx-cliente.conf):
  - **Nodo 1 (`gimnasio-cliente`, `10.28.0.10`)**: Nginx entrega estáticos desde `/assets/` y actúa como proxy inverso hacia el servidor PHP.
  - **Nodo 2 (`gimnasio-servidor`, `10.28.0.20` + `gimnasio-db`, `10.28.0.21`)**: PHP 8.1 ejecuta controladores, reglas RBAC, validaciones, acceso PDO a PostgreSQL y renderizado HTML en servidor (SSR/MPA).
- **Cliente estrictamente delgado**:
  - Existe un único archivo JS en `public/`: [main.js](file:///home/byron1/Repositorios/ClienteServidor/public/assets/js/main.js) (`66` líneas), dedicado únicamente a UX (autocompletado visual de precio de membresía en formulario de pagos, desvanecimiento de alertas a los 5 s y validación visual HTML `[required]` con comentario explícito indicando que el servidor valida por seguridad).
  - No hay frameworks SPA, estado de negocio en navegador ni llamadas `fetch`/AJAX. En vistas solo aparecen `16` atributos `onclick="return confirm(...)"` nativos.

**Hallazgo menor (BAJO)**:
- [InstructorController.php](file:///home/byron1/Repositorios/ClienteServidor/controllers/InstructorController.php) y [Instructor.php](file:///home/byron1/Repositorios/ClienteServidor/models/Instructor.php) existen en el repositorio pero no están registrados en `$controllers` ([index.php](file:///home/byron1/Repositorios/ClienteServidor/public/index.php#L44-L59)) ni tienen tabla `instructors` en [schema.sql](file:///home/byron1/Repositorios/ClienteServidor/database/schema.sql).

---

### `CS-002` (ADR-02, ADR-04) — Contrato y protocolo — **CUMPLE PARCIALMENTE**

**Evidencia positiva**:
- Comunicación uniforme sobre **HTTP/1.1** cliente-servidor vía [index.php](file:///home/byron1/Repositorios/ClienteServidor/public/index.php) (`?controller={recurso}&action={acción}`) y proxy HTTP/1.1 en [nginx-cliente.conf](file:///home/byron1/Repositorios/ClienteServidor/docker/nginx-cliente.conf#L15-L23) con cabeceras de trazabilidad (`X-Real-IP`, `X-Forwarded-For`, `X-Client-Node`, `X-Server-Node`).
- Contratos de rutas HTTP documentados formalmente para todos los módulos SDD (`specs/001` a `specs/006` en `contracts/http-routes.md`).
- [DietController.php](file:///home/byron1/Repositorios/ClienteServidor/controllers/DietController.php#L555-L560) y [LockerController.php](file:///home/byron1/Repositorios/ClienteServidor/controllers/LockerController.php#L388-L393) aplican estrictamente `requirePost()` en **todas** sus acciones que modifican estado, incluyendo `delete`, `deleteMeal`, `storeAssignment` y `release`.

**Incumplimientos y brechas detectadas**:
- **Hallazgo MEDIO — Operaciones destructivas aceptadas vía `GET`**:
  - Los controladores [RoutineController.php](file:///home/byron1/Repositorios/ClienteServidor/controllers/RoutineController.php), [ServiceController.php](file:///home/byron1/Repositorios/ClienteServidor/controllers/ServiceController.php), [ProductController.php](file:///home/byron1/Repositorios/ClienteServidor/controllers/ProductController.php), [UserController.php](file:///home/byron1/Repositorios/ClienteServidor/controllers/UserController.php) y [RoleController.php](file:///home/byron1/Repositorios/ClienteServidor/controllers/RoleController.php) exigen `POST` en `store*`/`update*`, pero sus acciones `delete*` leen `$_GET['id']` mediante enlaces `<a href="...&action=delete...">` (`12` enlaces `GET` destructivos o de cierre de sesión detectados en `views/`, incluido `auth&action=logout`).
  - Los controladores base legacy ([MemberController.php](file:///home/byron1/Repositorios/ClienteServidor/controllers/MemberController.php), [ClassController.php](file:///home/byron1/Repositorios/ClienteServidor/controllers/ClassController.php), [PaymentController.php](file:///home/byron1/Repositorios/ClienteServidor/controllers/PaymentController.php), [InstructorController.php](file:///home/byron1/Repositorios/ClienteServidor/controllers/InstructorController.php)) no validan `$_SERVER['REQUEST_METHOD'] === 'POST'` en `store`, `update` ni `delete`.
- **Hallazgo BAJO — Configuración CORS sobredimensionada en Nginx**:
  - [nginx-cliente.conf](file:///home/byron1/Repositorios/ClienteServidor/docker/nginx-cliente.conf#L25-L27) expone `Access-Control-Allow-Origin "*"` y `Access-Control-Allow-Methods "GET, POST, PUT, DELETE, OPTIONS"` pese a ser una aplicación MPA sin API REST/JSON ni consumidores CORS externos.

---

### `CS-003` (reemplazado) y `CS-004` (ADR-08, ADR-11) — Estado de sesión y escalado del servidor — **NO CUMPLE (`CS-004`)**

**Evidencia verificada**:
- **Mecanismo de sesión empleado (`CS-003` de facto)**: [Auth.php](file:///home/byron1/Repositorios/ClienteServidor/config/Auth.php#L15-L135) utiliza **sesiones nativas de PHP con estado en el servidor** (`session_start()`, `$_SESSION['gym_auth_user']`, cookie `PHPSESSID` con `httponly => true` y `samesite => 'Lax'`, y `session_regenerate_id(true)` en `login()`), almacenadas en el sistema de archivos local del contenedor `gimnasio-servidor`.
- **Incumplimiento de `CS-004` (ADR-11)**:
  - **Hallazgo ALTO — Acoplamiento de estado al nodo servidor**: La batería de ADRs marca `CS-003` como *(reemplazado)* por `CS-004` precisamente para resolver el escalado horizontal mediante servidor sin estado (tokens) o externalización del estado. El proyecto actual no implementa autenticación stateless (JWT/HMAC/tokens en BD) ni un store de sesiones compartido (Redis o tabla de sesiones en PostgreSQL).
  - **Hallazgo ALTO — Topología de instancia única fija**: [docker-compose.yml](file:///home/byron1/Repositorios/ClienteServidor/docker-compose.yml#L18-L36) define un único servicio servidor con IP estática `10.28.0.20` y [nginx-cliente.conf](file:///home/byron1/Repositorios/ClienteServidor/docker/nginx-cliente.conf#L16) apunta directamente a `proxy_pass http://10.28.0.20:8000;` sin bloque `upstream` ni replicación de backend.

*(Aspecto positivo destacado: `Auth::currentUser()` verifica en vivo contra PostgreSQL que usuario y rol sigan en estado `active` en cada petición, revocando inmediatamente sesiones de cuentas desactivadas.)*

---

### `CS-005` (ADR-03) — Validación e integridad de datos — **CUMPLE PARCIALMENTE**

**Evidencia positiva (fuerte cumplimiento en servidor y BD)**:
- **Reglas en servidor y BD como fuente de verdad**:
  - `90` llamadas preparadas PDO (`->prepare()`) en modelos SDD y control de accesos.
  - Esquema PostgreSQL ([schema.sql](file:///home/byron1/Repositorios/ClienteServidor/database/schema.sql)) con `15` tablas, `38` restricciones `CHECK`, `9` restricciones/índices `UNIQUE` (incluyendo unicidad insensible a mayúsculas con `LOWER(...)`), `12` claves foráneas (`ON DELETE RESTRICT` para proteger historial de productos/roles/servicios, `ON DELETE SET NULL` y `CASCADE`), `1` trigger (`trg_release_lockers_on_member_delete`) y transacciones atómicas con `BEGIN` / `SELECT ... FOR UPDATE` / `COMMIT` en [ProductMovement.php](file:///home/byron1/Repositorios/ClienteServidor/models/ProductMovement.php#L47-L108) (además de transacciones explícitas en `Routine`, `Diet` y `Locker`).
  - Todas las vistas nuevas/SDD (`auth/`, `users/`, `roles/`, `routines/`, `services/`, `lockers/`, `products/`, `diet/`, `layouts/header.php`) tienen **`0` salidas sin escapar** (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` en todas las líneas `echo` con variables).

**Incumplimientos y brechas detectadas**:
- **Hallazgo ALTO — Ausencia de protección anti-CSRF en formularios**:
  - Se contabilizaron `33` formularios `POST` en `views/` y **`0` tokens CSRF** generados o validados en sesión. Aunque `SameSite=Lax` reduce el riesgo en navegadores modernos para `POST`, la falta de token CSRF sumada a rutas `GET` de borrado incumple controles estrictos de integridad de petición en cliente-servidor autenticado.
- **Hallazgo MEDIO — Deuda técnica de seguridad en módulos base legacy**:
  - **`5` usos de `->query()` en modelos legacy**: [Class.php](file:///home/byron1/Repositorios/ClienteServidor/models/Class.php#L25), [Instructor.php](file:///home/byron1/Repositorios/ClienteServidor/models/Instructor.php#L25), [Member.php](file:///home/byron1/Repositorios/ClienteServidor/models/Member.php#L25) y [Payment.php](file:///home/byron1/Repositorios/ClienteServidor/models/Payment.php#L31-L97). Aunque actualmente usan cadenas SQL fijas sin interpolación de usuario, contravienen el estándar de 100 % `prepare()` y la verificación de [ci-cd.yml](file:///home/byron1/Repositorios/ClienteServidor/.github/workflows/ci-cd.yml#L95).
  - **`37` expresiones `echo` con `$` sin `htmlspecialchars()` en vistas legacy**: concentradas en [classes/create.php](file:///home/byron1/Repositorios/ClienteServidor/views/classes/create.php), [classes/edit.php](file:///home/byron1/Repositorios/ClienteServidor/views/classes/edit.php), [classes/index.php](file:///home/byron1/Repositorios/ClienteServidor/views/classes/index.php), [members/create.php](file:///home/byron1/Repositorios/ClienteServidor/views/members/create.php), [members/edit.php](file:///home/byron1/Repositorios/ClienteServidor/views/members/edit.php), [members/index.php](file:///home/byron1/Repositorios/ClienteServidor/views/members/index.php), [payments/create.php](file:///home/byron1/Repositorios/ClienteServidor/views/payments/create.php) y [payments/index.php](file:///home/byron1/Repositorios/ClienteServidor/views/payments/index.php) (en su mayoría ternarios de clase CSS/estado o IDs numéricos y precios formateados, que fallan el patrón `grep "echo.*\$"` sin `htmlspecialchars` en CI).
- **Hallazgo BAJO — Exposición de mensajes internos de excepción**:
  - [database.php](file:///home/byron1/Repositorios/ClienteServidor/config/database.php#L41) y [index.php](file:///home/byron1/Repositorios/ClienteServidor/public/index.php#L116) imprimen `$e->getMessage()` directamente en la respuesta HTML hacia el cliente en caso de error no controlado.

---

### `CS-006` (ADR-12, ADR-14, ADR-15) — Inferencia de IA — **NO APLICA**

- No existen dependencias, modelos locales ni llamadas externas a APIs de IA/ML/LLM en todo el repositorio (`AI hits: []`). No aplica evaluación de frontera cliente/servidor para inferencia.

---

### Modo sin conexión y sincronización (ADR-03, ADR-04) — **NO APLICA *(No se desarrolla en la batería)***

- Verificado ausencia total de `serviceWorker`, `indexedDB`, `localStorage`, `sessionStorage` o manifiestos PWA (`Offline hits: []`). La arquitectura asume conectividad continua hacia el servidor PHP/PostgreSQL, consistente con la indicación *"No se desarrolla"* del catálogo base.

---

## 5. Plan de Remediación Priorizado (para alcanzar cumplimiento estricto)

1. **Prioridad ALTA — Escalado y estado (`CS-004`)**:
   - Externalizar la persistencia de sesiones PHP a **PostgreSQL** (`SessionHandlerInterface` en tabla `sessions`) o **Redis**, o migrar la autenticación de sesión a tokens firmados stateless (`JWT` en cookie `HttpOnly`).
   - Configurar un bloque `upstream php_backend` en [nginx-cliente.conf](file:///home/byron1/Repositorios/ClienteServidor/docker/nginx-cliente.conf) que permita balancear entre múltiples réplicas de `servidor` en [docker-compose.yml](file:///home/byron1/Repositorios/ClienteServidor/docker-compose.yml).
2. **Prioridad ALTA — CSRF y disciplina estricta de verbo `POST` (`CS-002` y `CS-005`)**:
   - Implementar generador/validador de token CSRF en [Auth.php](file:///home/byron1/Repositorios/ClienteServidor/config/Auth.php) e incluirlo en los `33` formularios `POST`.
   - Convertir los enlaces `GET` de borrado/logout en formularios `<form method="POST">` (siguiendo el patrón ya aplicado en `views/diet/` y `views/lockers/`) y exigir `requirePost()` en `delete*`, `logout()` y en los `4` controladores legacy (`MemberController`, `ClassController`, `PaymentController`, `InstructorController`).
3. **Prioridad MEDIA — Saneamiento de código legacy (`CS-005` y CI/CD)**:
   - Reemplazar las `5` llamadas `->query()` en `Class.php`, `Instructor.php`, `Member.php` y `Payment.php` por `prepare()` + `execute()`.
   - Eliminar las `37` líneas `echo ... $...` sin `htmlspecialchars` en `views/classes/`, `views/members/` y `views/payments/` usando bloques `<?php if (...): ?>...<?php endif; ?>` o `htmlspecialchars()`.
4. **Prioridad BAJA — Higiene arquitectónica (`CS-001`, `CS-002`, `CS-005`)**:
   - Registrar o retirar el código no utilizado de `InstructorController` / `Instructor`.
   - Restringir CORS en [nginx-cliente.conf](file:///home/byron1/Repositorios/ClienteServidor/docker/nginx-cliente.conf) y ocultar detalles técnicos de `$e->getMessage()` en producción.
