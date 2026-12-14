# Feature Specification: Gestión de Productos del Gimnasio

**Feature Branch**: `006-gym-products`
**Created**: 2026-12-14
**Status**: Draft
**Input**: User description: "Módulo gestionar productos gym"

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Administración del catálogo de productos del gimnasio (Priority: P1)

El personal administrativo y de recepción necesita consultar, registrar, actualizar y eliminar productos del gimnasio (suplementos, bebidas, indumentaria, accesorios, equipamiento u otros) manteniendo información precisa de nombre, código SKU, categoría, precio unitario, stock actual, stock mínimo, descripción y estado de disponibilidad.

**Why this priority**: Sin un catálogo estructurado y confiable de productos no es posible controlar existencias, despachar artículos en recepción ni monitorear necesidades de reposición. Constituye el núcleo mínimo viable (MVP) del módulo.

**Independent Test**: Se puede probar de forma independiente abriendo el módulo de productos, registrando un nuevo artículo con todos sus campos obligatorios, editando su precio y stock mínimo, verificando los indicadores visuales de stock (`En stock`, `Stock bajo`, `Sin stock`), eliminando un producto sin movimientos e intentando eliminar un producto que ya tenga movimientos registrados.

**Acceptance Scenarios**:

1. **Given** un catálogo con productos existentes, **When** el usuario accede al listado principal de productos, **Then** visualiza los artículos registrados con su código SKU, nombre, categoría, precio unitario, stock actual frente al mínimo, etiqueta visual de inventario (`En stock`, `Stock bajo` o `Sin stock`) y estado (`Disponible` o `Inactivo`).
2. **Given** la necesidad de incorporar un producto nuevo, **When** el usuario completa el formulario con nombre, código SKU único, categoría válida, precio unitario no negativo, stock inicial y stock mínimo no negativos, y estado `Disponible`, **Then** el producto queda guardado y visible en el catálogo.
3. **Given** un SKU ya asignado a otro artículo (sin distinguir mayúsculas o minúsculas), **When** el usuario intenta registrar o editar otro producto con ese mismo SKU, **Then** el sistema rechaza la operación con un mensaje claro y preserva los demás valores ingresados en el formulario.
4. **Given** un producto que ya posee historial de movimientos de inventario, **When** el usuario intenta eliminarlo físicamente, **Then** el sistema impide la eliminación para proteger la trazabilidad histórica e indica que debe marcarse como `Inactivo`.
5. **Given** un producto sin movimientos de inventario asociados, **When** el usuario confirma su eliminación, **Then** el producto es retirado del catálogo y deja de mostrarse en el listado.

---

### User Story 2 - Control de inventario y movimientos de stock (Priority: P2)

El personal autorizado requiere revisar la ficha detallada de cada producto junto con su historial cronológico de movimientos y registrar entradas por reposición, salidas por venta o entrega en recepción (con vinculación opcional a un miembro) y ajustes manuales debidamente justificados.

**Why this priority**: Un catálogo estático pierde vigencia rápidamente si el personal no puede descontar entregas o salidas, registrar nuevas reposiciones ni justificar ajustes de inventario con trazabilidad auditable.

**Independent Test**: Se puede probar de forma independiente entrando al detalle de un producto con stock inicial positivo, registrando una `Entrada` y verificando el incremento automático de existencias, registrando una `Salida` asociada a un miembro y verificando la disminución, registrando un `Ajuste` con motivo obligatorio e intentando registrar una `Salida` mayor al stock disponible o sobre un producto `Inactivo`.

**Acceptance Scenarios**:

1. **Given** un producto registrado en el catálogo, **When** el usuario accede a su vista de detalle, **Then** visualiza la información completa del producto, su indicador actual de stock y la tabla cronológica de movimientos (fecha y hora, tipo, cantidad, miembro asociado si aplica y notas o motivo).
2. **Given** un producto activo o inactivo que recibe mercadería, **When** el usuario registra un movimiento de tipo `Entrada` con cantidad entera positiva, **Then** el sistema suma dicha cantidad al stock actual del producto y agrega el movimiento al historial.
3. **Given** un producto en estado `Disponible` con stock suficiente, **When** el usuario registra un movimiento de tipo `Salida` con cantidad positiva menor o igual al stock actual (opcionalmente asociando un miembro del gimnasio), **Then** el sistema descuenta la cantidad del stock actual y guarda el registro en el historial.
4. **Given** una diferencia detectada en conteo físico, **When** el usuario registra un movimiento de tipo `Ajuste` indicando la nueva cantidad o corrección permitida sin dejar el stock negativo junto con un motivo obligatorio, **Then** el sistema actualiza el inventario y conserva la justificación en el historial.
5. **Given** un producto en estado `Inactivo` o con stock insuficiente para cubrir una solicitud, **When** el usuario intenta registrar una `Salida`, **Then** el sistema bloquea la operación, mantiene intacto el stock previo y muestra un mensaje explicativo.

---

### User Story 3 - Búsqueda, filtrado y monitoreo de alertas de reposición (Priority: P3)

El personal encargado de inventario y compras necesita localizar artículos rápidamente por nombre o SKU, filtrar por categoría, disponibilidad y nivel de alerta de stock, además de consultar contadores resumen para anticipar quiebres de inventario.

**Why this priority**: A medida que crece el catálogo, la búsqueda directa, los filtros combinados y las alertas visuales de reposición ahorran tiempo operativo en mostrador y previenen desabastecimientos.

**Independent Test**: Se puede probar de forma independiente ingresando texto de búsqueda por nombre o SKU, combinando filtros por categoría, estado y nivel de alerta (`Stock bajo o agotado`, `Solo agotados`), comprobando la actualización de resultados, verificando el botón de limpieza de filtros y observando los contadores resumen del catálogo.

**Acceptance Scenarios**:

1. **Given** múltiples productos en distintas categorías y niveles de stock, **When** el usuario consulta el catálogo sin filtros o con filtros activos, **Then** observa tarjetas resumen con el total de productos registrados, la cantidad en `Stock bajo` y la cantidad `Sin stock`.
2. **Given** la barra de filtros del catálogo, **When** el usuario combina una búsqueda de texto (por nombre o SKU), categoría, estado y nivel de alerta de inventario (`Todos`, `Stock bajo o agotado` o `Solo agotados`), **Then** el listado muestra exclusivamente los artículos que cumplen simultáneamente todos los criterios seleccionados.
3. **Given** una combinación de filtros sin coincidencias, **When** el sistema muestra los resultados, **Then** presenta un estado vacío diferenciado informando que no existen coincidencias para los criterios aplicados junto con una acción directa para limpiar filtros.

---

### Edge Cases

- ¿Qué sucede si se intenta registrar un producto con código SKU duplicado solo cambiando mayúsculas o minúsculas? El sistema lo detecta de manera insensible a mayúsculas y rechaza el guardado solicitando un SKU único.
- ¿Cómo responde el sistema si se ingresa un precio negativo, un stock inicial negativo o una cantidad menor o igual a cero en `Entrada` o `Salida`? Rechaza la operación con mensajes de validación específicos por campo sin alterar los datos existentes.
- ¿Qué ocurre cuando `stock_actual` llega exactamente a `0` o es igual a `stock_mínimo`? Si `stock_actual == 0` el indicador se muestra como `Sin stock`; si `stock_actual > 0` y `stock_actual <= stock_minimo` se muestra como `Stock bajo`; si `stock_actual > stock_minimo` se muestra como `En stock`.
- ¿Qué sucede si se intenta registrar una `Salida` cuando el producto está marcado como `Inactivo` aunque tenga stock mayor a cero? El sistema bloquea la salida porque solo productos `Disponible` pueden despacharse.
- ¿Cómo se comporta el sistema si se intenta un `Ajuste` que daría como resultado un stock negativo o sin texto de motivo? Rechaza el movimiento preservando la invariante de stock no negativo (`>= 0`) y exigiendo la justificación.
- ¿Qué pasa al consultar, editar o registrar movimientos sobre un identificador de producto inexistente o inválido? Redirige al catálogo mostrando el aviso estándar de registro no encontrado.
- ¿Cómo se comporta el catálogo cuando los filtros activos no producen resultados frente a cuando no hay productos creados? Diferencia ambos escenarios mostrando el botón para limpiar filtros en el primero y el acceso para registrar el primer producto en el segundo.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El sistema DEBE permitir listar todos los productos del gimnasio mostrando identificador, código SKU, nombre, categoría, precio unitario, stock actual, stock mínimo, indicador visual de nivel de inventario y estado de disponibilidad.
- **FR-002**: El sistema DEBE permitir crear nuevos productos validando en servidor nombre obligatorio (entre 2 y 100 caracteres), código SKU único obligatorio (entre 2 y 40 caracteres), categoría dentro del catálogo permitido (`Suplementos`, `Bebidas`, `Indumentaria`, `Accesorios`, `Equipamiento`, `Otros`), precio unitario numérico no negativo, stock actual entero no negativo, stock mínimo entero no negativo y estado válido (`Disponible` o `Inactivo`).
- **FR-003**: El sistema DEBE garantizar la unicidad del código SKU de forma insensible a mayúsculas y minúsculas tanto al crear como al actualizar un producto.
- **FR-004**: El sistema DEBE permitir editar la información de cualquier producto existente (excepto alterar su historial previo de movimientos) aplicando las mismas validaciones de integridad y unicidad de SKU.
- **FR-005**: El sistema DEBE impedir la eliminación física de un producto si cuenta con uno o más movimientos de inventario registrados, mostrando un mensaje informativo que recomiende cambiar su estado a `Inactivo`.
- **FR-006**: El sistema DEBE permitir eliminar físicamente un producto únicamente cuando no posea movimientos de inventario asociados.
- **FR-007**: El sistema DEBE calcular y mostrar de forma consistente el nivel de inventario de cada producto: `Sin stock` cuando el stock actual es `0`, `Stock bajo` cuando el stock actual es mayor que `0` y menor o igual al stock mínimo, y `En stock` cuando supera al stock mínimo.
- **FR-008**: El sistema DEBE proveer una vista de detalle del producto que presente su ficha completa y su historial cronológico de movimientos ordenado del más reciente al más antiguo.
- **FR-009**: El sistema DEBE permitir registrar movimientos de inventario de tipo `Entrada` (incrementa el stock actual en una cantidad entera positiva) y `Salida` (disminuye el stock actual en una cantidad entera positiva).
- **FR-010**: El sistema DEBE permitir registrar movimientos de tipo `Ajuste` permitiendo corregir positivamente o negativamente la existencia del producto (con una variación entera distinta de cero) siempre que se especifique una nota o motivo obligatorio.
- **FR-011**: El sistema DEBE impedir cualquier movimiento cuyo resultado deje el stock actual del producto por debajo de `0`, así como bloquear movimientos de tipo `Salida` cuando el producto se encuentre en estado `Inactivo`.
- **FR-012**: Cada actualización de stock derivada de un movimiento DEBE ejecutarse de forma atómica junto con el registro del movimiento para evitar inconsistencias entre el stock del producto y su historial.
- **FR-013**: Al registrar una `Salida` (o movimiento relacionado), el sistema DEBE permitir asociar opcionalmente un miembro existente del gimnasio como destinatario o comprador.
- **FR-014**: El sistema DEBE permitir filtrar el catálogo por búsqueda de texto (nombre o SKU), categoría, estado de disponibilidad y nivel de alerta de stock (`Todos`, `Stock bajo o agotado`, `Solo agotados`), además de mostrar contadores resumen globales del catálogo (total de productos, stock bajo y sin stock).
- **FR-015**: El acceso al módulo de productos DEBE integrarse con el control de acceso por roles existente para habilitar su navegación y protección según los permisos del rol autenticado.

### Key Entities

- **Producto**: Artículo físico gestionado o comercializado por el gimnasio. Atributos principales: identificador, código SKU único, nombre, categoría, precio unitario, stock actual, stock mínimo, descripción, estado de disponibilidad y fecha de creación.
- **Movimiento de Inventario**: Registro histórico auditable de cada variación en las existencias de un producto. Atributos principales: identificador, producto asociado, tipo de movimiento (`Entrada`, `Salida`, `Ajuste`), cantidad aplicada, stock resultante o referencia, miembro asociado opcional, notas o motivo y fecha de registro.
- **Miembro**: Entidad existente de socio del gimnasio que puede asociarse de forma opcional a movimientos de salida de inventario.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: El personal autorizado puede completar el registro o edición de un producto con datos válidos en menos de 1 minuto desde el formulario del catálogo.
- **SC-002**: El 100 % de los movimientos registrados (`Entrada`, `Salida` y `Ajuste`) actualiza de forma exacta e inmediata el stock del producto sin permitir valores negativos bajo ninguna condición.
- **SC-003**: El 100 % de los intentos de crear SKU duplicados, despachar salidas superiores al stock, despachar productos inactivos o borrar productos con historial es bloqueado con un mensaje comprensible.
- **SC-004**: El personal puede localizar cualquier producto filtrado por texto, categoría, estado o alerta de reposición en menos de 2 segundos desde la vista principal del módulo.
- **SC-005**: Cada producto con movimientos mantiene una trazabilidad completa del 100 % de sus variaciones de stock con fecha, tipo, cantidad y responsable o miembro asociado cuando aplique.
- **SC-006**: Todos los roles autorizados visualizan el enlace al módulo en la navegación principal y los roles sin permiso reciben bloqueo automático al intentar acceder.

## Assumptions

- Los precios unitarios se expresan en una única moneda estándar del gimnasio con hasta dos decimales y rango razonable no negativo.
- El alcance de esta versión cubre administración del catálogo, trazabilidad de movimientos de stock y alertas de reposición; no incluye facturación tributaria electrónica, pasarela de pago en línea, carrito de compras ni gestión de órdenes de compra a proveedores.
- La carga inicial del entorno incluirá productos y movimientos de ejemplo idempotentes para facilitar pruebas y demostraciones inmediatas sin duplicar registros al re-ejecutar la inicialización.
- Cuando existan usuarios y roles activos en el sistema, el rol `Administrador` contará automáticamente con acceso completo al nuevo módulo y los demás roles podrán recibir permiso explícito desde la gestión de roles.
