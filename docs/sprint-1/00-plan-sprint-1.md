# Plan del Sprint 1 — Ingeniería de Requisitos, Calidad y Arquitectura

**Proyecto:** Refactorización a Clean Architecture — Sistema de Gestión Bibliotecaria (I.E.P. San Juan, Ayacucho)  
**Rama de trabajo:** `refactor/clean-architecture-speckit`  
**Sprint:** Sprint 1 (Duración: 1 semana — del 15/12/2026 al 21/12/2026)  
**Metodología:** Scrum adaptado + *Specification-Driven Development* (Spec Kit)

---

## 1. Objetivo del Sprint

Establecer la línea base completa, verificable y trazable de requisitos funcionales y no funcionales, reglas de negocio extraídas del código fuente actual, casos de uso (`CU-01` a `CU-29`), criterios de calidad ISO/IEC 25010, decisiones arquitectónicas (Clean Architecture en 4 capas con entrega dual Web SSR + API REST v1) y especificaciones Spec Kit (`specs/001` a `specs/007`), habilitando la refactorización controlada y la verificación automatizada en el Sprint 2.

## 2. Alcance del Sprint

### Incluido en el Sprint 1
- Consolidación y verificación en código de los 67 requisitos funcionales oficiales (`RF-01` a `RF-67`), con tabla de equivalencias respecto a la numeración antigua del código legado (`RF-01` a `RF-21`).
- Identificación explícita de brechas de cobertura (`RF-42` sin cobertura; `RF-58` a `RF-66` fuera del alcance de esta versión / backlog; coberturas parciales y diferencias de rol).
- Extracción exhaustiva de reglas de negocio (`RN-01` a `RN-42`) con referencia directa a archivo y línea de `public_html/` y `base_de_datos/sql/01_estructura.sql`.
- Especificación de los 29 casos de uso (`CU-01` a `CU-29`) mapeados a sus clases de aplicación bajo `Biblioteca\Application\*`.
- Matriz de trazabilidad bidireccional `RF ↔ CU ↔ RN ↔ Spec ↔ Clase ↔ Pruebas previstas` y matriz `CU × Actor`.
- Definición del modelo de calidad ISO/IEC 25010 con umbrales cuantitativos y plan de medición.
- Análisis comparativo de estilos arquitectónicos y formalización de 4 ADRs (`ADR-001` a `ADR-004`).
- Redacción de la Constitución del proyecto (`.specify/memory/constitution.md`) y de las 7 especificaciones Spec Kit (`specs/001` a `specs/007`).

### Fuera del alcance del Sprint 1 (en esta pista de análisis)
- Modificación directa del código fuente PHP/JS/CSS y ejecución de migraciones SQL (desarrollado en paralelo en la pista de ingeniería de software del Sprint 2).
- Implementación del subsistema de textos escolares anuales por asignatura (`RF-58` a `RF-66`) y de la bitácora administrativa general (`RF-42`), clasificados como backlog futuro.

## 3. Roles Scrum

| Rol Scrum | Responsabilidad en el Sprint 1 |
|---|---|
| **Product Owner (Representante institucional / Bibliotecaria)** | Valida prioridades MoSCoW, confirma el alcance de la versión (exclusión de `RF-58`..`RF-66` y `RF-42` hacia backlog) y aprueba las reglas de negocio vigentes. |
| **Scrum Master / Arquitecto Líder** | Facilita la adopción de Spec Kit, garantiza el cumplimiento de la Constitución (Clean Architecture, 0 dependencias en Domain) y coordina las pistas paralelas de documentación y refactorización. |
| **Analista de Requisitos y Calidad** | Ejecuta el análisis documental y de código fuente, produce los entregables `docs/sprint-1/*`, `.specify/memory/constitution.md` y `specs/001..007`. |
| **Equipo de Desarrollo / QA (pista paralela)** | Consume las especificaciones y la matriz de trazabilidad para construir `src/`, `templates/`, `bootstrap/` y la batería de pruebas `tests/`. |

## 4. Backlog del Sprint 1

Escala de estimación: Fibonacci (1, 2, 3, 5, 8 puntos de historia). **Total comprometido:** 34 puntos.

| ID | Historia / Tarea | Entregable | Prioridad | Puntos | Estado |
|---|---|---|---|---:|---|
| S1-01 | Formalizar la Constitución del proyecto en Spec Kit con principios de Clean Architecture, seguridad y portabilidad cPanel. | `.specify/memory/constitution.md` | P1 | 3 | Completado |
| S1-02 | Documentar el levantamiento de información institucional, situación AS-IS / TO-BE, restricciones y glosario. | `docs/sprint-1/01-levantamiento-informacion.md` | P1 | 3 | Completado |
| S1-03 | Consolidar catálogo oficial de requisitos `RF-01`..`RF-67`, RNF medibles y tabla de equivalencias antigua → oficial. | `docs/sprint-1/02-requisitos.md` | P1 | 5 | Completado |
| S1-04 | Extraer todas las reglas de negocio desde el código y BD con enlaces exactos y diagramas de estado. | `docs/sprint-1/03-reglas-negocio.md` | P1 | 5 | Completado |
| S1-05 | Modelar diagramas y fichas completas de los 29 casos de uso (`CU-01`..`CU-29`) alineados a `Biblioteca\Application\*`. | `docs/sprint-1/04-casos-uso.md` | P1 | 5 | Completado |
| S1-06 | Construir la matriz de trazabilidad completa y la matriz `CU × Actor`. | `docs/sprint-1/05-trazabilidad.md` | P1 | 3 | Completado |
| S1-07 | Definir criterios de calidad ISO/IEC 25010 con umbrales verificables y plan de medición. | `docs/sprint-1/06-criterios-calidad.md` | P2 | 3 | Completado |
| S1-08 | Comparar estilos arquitectónicos y documentar `ADR-001` a `ADR-004` con diagrama de capas. | `docs/sprint-1/07-estilos-arquitectonicos.md` | P1 | 3 | Completado |
| S1-09 | Redactar las 7 especificaciones Spec Kit (`specs/001`..`specs/007`) y sus índices. | `specs/README.md`, `specs/001..007/spec.md`, `docs/README.md` | P1 | 4 | Completado |

## 5. Cronograma del Sprint 1

| Día | Fecha | Actividades principales | Entregables parciales |
|---|---|---|---|
| Día 1 | 15/12/2026 | Arranque del sprint, lectura del documento consolidado de requisitos, inspección del esquema SQL y controlador frontal. | Inventario de hallazgos y brechas |
| Día 2 | 16/12/2026 | Auditoría de reglas en `public_html/app/*.php` y `public_html/paginas/*.php`; formalización de la Constitución. | `.specify/memory/constitution.md`, `01-levantamiento-informacion.md` |
| Día 3 | 17/12/2026 | Redacción de requisitos consolidados (`RF-01`..`RF-67`), RNF y extracción de reglas `RN-01`..`RN-42`. | `02-requisitos.md`, `03-reglas-negocio.md` |
| Día 4 | 18/12/2026 | Especificación de los 29 casos de uso y matriz de trazabilidad bidireccional. | `04-casos-uso.md`, `05-trazabilidad.md` |
| Día 5 | 19/12/2026 | Modelo ISO/IEC 25010, evaluación de estilos arquitectónicos y redacción de `ADR-001`..`ADR-004`. | `06-criterios-calidad.md`, `07-estilos-arquitectonicos.md` |
| Día 6 | 20/12/2026 | Generación de las 7 especificaciones Spec Kit (`specs/001`..`specs/007`) e índice maestro. | `specs/001..007/spec.md`, `docs/README.md` |
| Día 7 | 21/12/2026 | Revisión cruzada de consistencia (RF ↔ CU ↔ RN ↔ Spec), validación de sintaxis Mermaid y cierre del sprint. | Paquete completo de Sprint 1 |

## 6. Definition of Done (DoD)

Un entregable del Sprint 1 se considera **terminado** cuando cumple todos los criterios siguientes:
1. Redactado íntegramente en español técnico claro, en formato Markdown GFM sin errores de formato.
2. Toda afirmación sobre el comportamiento actual del sistema está respaldada por verificación directa en el código fuente (`public_html/`) o esquema SQL (`base_de_datos/sql/01_estructura.sql`), con citas de archivo y línea cuando corresponda.
3. Usa estrictamente la numeración oficial `RF-01` a `RF-67`, los identificadores exactos `CU-01` a `CU-29` y los nombres de clase `Biblioteca\Application\*`.
4. Las especificaciones en `specs/` respetan la estructura de `.specify/templates/spec-template.md` (historias priorizadas P1/P2/P3, escenarios Dado/Cuando/Entonces, requisitos `FR-xxx`, entidades clave, criterios de éxito medibles y supuestos).
5. Todos los diagramas Mermaid emplean únicamente tipos soportados (`flowchart`, `stateDiagram-v2`), sin etiquetas HTML y con comillas dobles en textos con paréntesis o caracteres especiales.
6. No expone credenciales reales ni información sensible de producción.
7. Enlazado desde `docs/README.md` y cruzado en `docs/sprint-1/05-trazabilidad.md`.

## 7. Resultado y Retrospectiva Breve

### Resultado del Sprint
- **Velocidad alcanzada:** 34 / 34 puntos (100 % del backlog comprometido).
- **Entregables verificados:** 18 documentos creados/actualizados (`docs/README.md`, 8 documentos en `docs/sprint-1/`, `.specify/memory/constitution.md` y 8 archivos en `specs/`).
- **Hallazgos clave de valor:** se documentaron 42 reglas de negocio verificadas en código, se reconcilió la numeración RF antigua (`RF-01`..`RF-21`) con la oficial (`RF-01`..`RF-67`), y se dejó trazabilidad exacta de las 11 discrepancias/brechas entre el documento de requisitos y el código vigente antes de iniciar la refactorización.

### Retrospectiva
- **Qué funcionó bien:** inspeccionar cada archivo PHP línea por línea evitó asumir reglas inexistentes (por ejemplo, confirmó que el subsistema de textos anuales `RF-58`..`RF-66` y la bitácora general `RF-42` no están implementados en esta rama, y detectó que el Auxiliar hoy tiene acceso al historial completo y autonomía en renovaciones).
- **Qué mejorar para el Sprint 2:** acordar formalmente con la Dirección/Bibliotecaria las discrepancias de alcance del rol Auxiliar (`RF-22`, `RF-41`) y la inclusión futura del campo `area_academica` para docentes (`RF-08`, `RF-10`, `RF-15`) y de la bitácora administrativa (`RF-42`).
- **Acción inmediata para el Sprint 2:** usar `docs/sprint-1/05-trazabilidad.md` y `specs/001..007/spec.md` como criterios de aceptación directos para la suite PHPUnit (`tests/Unit` y `tests/Integration`) y la validación de carga k6.
