# Estilo 1: Cliente-servidor — Batería de ADR

> **Fuente:** *Decisiones arquitectónicas y ADR: Fundamentos, metodologías, frameworks y batería de ADR por estilo arquitectónico* (UTPL — Arquitectura de Software, págs. 34–47).
>
> **Formato:** MADR 4.0.0 con títulos de sección en español.
>
> **Propósito de este archivo:** Servir como referencia estructurada para auditoría y comprobación arquitectónica de proyectos cliente-servidor (por ejemplo, mediante Antigravity CLI).

## Introducción

El estilo cliente-servidor separa a los clientes, que inician las peticiones y presentan la información, de los servidores, que centralizan los datos, las reglas y los recursos compartidos. El conector es un protocolo de petición-respuesta sobre la red, casi siempre HTTP.

Las decisiones que lo caracterizan definen la frontera:

* Cuánta lógica va en el cliente (delgado o grueso).
* Con qué contrato y protocolo se comunican las partes.
* Dónde vive el estado de la conversación (y por tanto si el servidor puede replicarse).
* Quién es la autoridad sobre la validez de los datos.
* En qué lado se ejecuta la inferencia de IA.

Todas estas decisiones equilibran la experiencia de usuario y la latencia percibida contra la seguridad, la escalabilidad y el costo de operar el servidor.

## Decisiones típicas del estilo

| Decisión típica | ADR del catálogo | ADR de esta batería |
| :--- | :--- | :--- |
| **Reparto de responsabilidades cliente/servidor:** ¿Cliente delgado (SSR/MPA) o grueso (SPA)? | ADR-01 | `CS-001` |
| **Contrato y protocolo:** ¿REST, gRPC, GraphQL, WebSocket/SSE? | ADR-02, ADR-04 | `CS-002` |
| **Estado de la sesión:** ¿Sesión en el servidor o servidor sin estado con tokens? | ADR-08, ADR-11 | `CS-003` (reemplazado), `CS-004` |
| **Escalado del servidor:** ¿Cómo se replica el servidor ante picos? | ADR-11 | `CS-004` |
| **Validación e integridad:** ¿Quién es la autoridad sobre la validez de los datos? | ADR-03 | `CS-005` |
| **Inferencia de IA:** ¿Se ejecuta el modelo en el cliente, en el servidor o en ambos? | ADR-12, ADR-14, ADR-15 | `CS-006` |
| **Modo sin conexión y sincronización:** ¿El cliente trabaja sin red y cómo se resuelven los conflictos? | ADR-03, ADR-04 | No se desarrolla