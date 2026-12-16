# Spec 006 — Juego de caracteres utf8mb4

**Status:** approved (con cambios registrados en `## Changes`: CHG-1 a CHG-4)
**Origen:** pendiente de `docs/roadmap.md` § Siguiente (`utf8` → `utf8mb4`), revisado contra el esquema, `Database::connect()`, las migraciones 012 y 014 y la constitución.

## Context and goal

La conexión a la base ya negocia `utf8mb4`, pero 16 de las 20 tablas del esquema siguen en `utf8` (3 bytes por carácter; 12 con colación `utf8_spanish_ci` y 4 sin colación declarada) y las otras 4 ya están en `utf8mb4` con una colación general que trata la `ñ` como `n`. El esquema está, por tanto, mezclado. Un carácter de 4 bytes (emoji, algunos ideogramas, símbolos matemáticos) escrito en un nombre de producto, cliente, proveedor o categoría, en una observación o en una dirección falla con error del motor o, según el modo SQL del servidor, se sustituye o se trunca en silencio.

Objetivo: que el texto que escribe el usuario se guarde completo, que lo mismo valga para una instalación nueva y para una existente, que la actualización no pierda ni altere un solo dato, y que los campos únicos (código, NIT/CI, correo, nombre de método de pago) conserven su regla de duplicados, con la única excepción documentada de las 4 tablas que hoy usan la colación general (ver Edge cases).

## Requisitos de otras specs que esta modifica o que debe respetar

- Ninguna spec previa fija juego de caracteres ni colación; no se modifica ningún requisito anterior.
- **Spec 003, FR-1** (nombre único de método de pago): en las tablas que usaban colación general, `ñ` y `n` pasan a distinguirse; la unicidad se mantiene.
- **Spec 004, FR-62** (no afectar a quien ya usa el proyecto; volver a la versión anterior restaurando solo el código): el código de 1.21.1 sigue funcionando contra la base migrada, porque no cambia código ni conexión. Que un correo con mayúsculas se siga encontrando exige una colación insensible a mayúsculas; `utf8mb4_spanish_ci` lo conserva.
- **Spec 004, NFR de compatibilidad** (MariaDB 10.4+ y MySQL 8.4): FR-12 los reitera.
- **AGENTS.md**, § Base de Datos: no existe hoy una nota sobre juego de caracteres; se añade.

## Users / actors

- **Operador / desarrollador** — instala la app o actualiza una instalación existente y ejecuta las migraciones.
- **Usuario autenticado (cualquier rol)** — registra productos, clientes, proveedores, categorías, observaciones y direcciones.

## User stories

- U1: Como vendedor quiero poder escribir un emoji o cualquier carácter Unicode en un nombre u observación y que se guarde tal cual.
- U2: Como operador quiero actualizar una instalación existente sin perder datos y con un aviso claro si el servidor no puede hacer el cambio.
- U3: Como operador quiero que una instalación nueva nazca ya en `utf8mb4`, sin pasos extra.
- U4: Como desarrollador quiero que la suite detecte una tabla o columna que se quede en `utf8`.

## Functional requirements (EARS acceptance criteria)

### A. Esquema nuevo

- **FR-1:** THE system SHALL crear todas las tablas del esquema con juego de caracteres `utf8mb4` y colación `utf8mb4_spanish_ci`, incluidas las que hoy no declaran colación o ya usan `utf8mb4` con otra colación.
- **FR-2:** WHEN se guarda en una columna de texto (incluidas las de valores enumerados) un valor que contiene caracteres de 4 bytes, THE system SHALL conservarlo sin pérdida y devolverlo idéntico al leerlo, con el modo SQL estricto y sin él.

### B. Migración de una instalación existente

- **FR-3:** WHEN se ejecuta la migración, THE system SHALL convertir cada tabla del esquema que exista, y todas sus columnas de texto, a `utf8mb4` con colación `utf8mb4_spanish_ci`, sea cual sea su juego de caracteres y colación actuales; una tabla que no exista se omite.
- **FR-4:** THE system SHALL conservar sin cambios el contenido de toda columna: la misma cantidad de filas, los mismos identificadores y el mismo texto.
- **FR-5:** THE system SHALL conservar el tipo de dato, los índices, las claves foráneas, los valores por defecto, la nulabilidad y el orden de las columnas de cada tabla.
- **FR-6:** WHEN la migración se ejecuta sobre una base cuyas tablas ya están todas en `utf8mb4_spanish_ci`, THE system SHALL no modificar ninguna tabla (ni su estructura ni sus datos) y terminar sin error (reejecutable).
- **FR-7:** WHERE algunas tablas ya están en `utf8mb4_spanish_ci` y otras no (migración interrumpida), THE system SHALL convertir solo las que faltan.
- **FR-8:** THE system SHALL NOT cambiar el juego de caracteres por defecto de la base de datos; solo el de las tablas y columnas del esquema.

### C. Servidor o datos que no admiten el cambio

- **FR-9:** IF algún índice sobre columnas de texto (único o no) de una tabla pendiente no cabe en el límite de tamaño de índice que el servidor aplica a esa tabla tras pasar a `utf8mb4`, THEN THE system SHALL abortar antes de modificar cualquier tabla, indicando cuántas tablas lo impiden y, de ellas, al menos la primera y el motivo; el aviso debe llegar completo al operador en los motores de FR-12, también con nombres largos de tabla o columna.
- **FR-10:** IF la migración aborta por FR-9, FR-19 o FR-20, THEN THE system SHALL dejar todas las tablas exactamente como estaban.
- **FR-11:** IF la conversión falla a mitad de camino por otra causa (por ejemplo, permisos insuficientes sobre una tabla), THEN THE system SHALL permitir reejecutarla y terminar de convertir las tablas pendientes (FR-7).
- **FR-19:** IF en alguna columna con índice único dos valores distintos pasarían a considerarse iguales con `utf8mb4_spanish_ci`, THEN THE system SHALL abortar antes de modificar cualquier tabla, indicando cuántas tablas lo impiden y, de ellas, al menos la primera con su columna; el aviso debe llegar completo al operador en los motores de FR-12.
- **FR-20:** IF la base no tiene aplicadas las migraciones de esquema anteriores a esta (011 a 014), THEN THE system SHALL abortar antes de modificar cualquier tabla indicando que deben aplicarse primero.

### D. Compatibilidad con motores

- **FR-12:** THE system SHALL funcionar con MariaDB 10.4 o superior y con MySQL 8.4, declarando explícitamente `utf8mb4_spanish_ci` en ambos (no depender de la colación por defecto del servidor); la verificación automática cubre MariaDB y la de MySQL 8.4 es manual.
- **FR-13:** THE system SHALL mantener el comportamiento de la suite contra SQLite sin cambios (el fixture de SQLite no declara juego de caracteres).

### E. Calidad y regresión

- **FR-14:** THE test suite SHALL comprobar, contra MariaDB, que tras aplicar el esquema nuevo ninguna tabla ni columna de texto del esquema (incluidas las de valores enumerados) queda con un juego de caracteres distinto de `utf8mb4` ni con una colación distinta de `utf8mb4_spanish_ci`, sea cual sea el nombre con que el motor informe `utf8`.
- **FR-15:** THE test suite SHALL comprobar, contra MariaDB, que la migración convierte una base creada con el esquema de la versión anterior, conserva los datos (incluidos acentos y `ñ`) y es reejecutable.
- **FR-16:** THE test suite SHALL comprobar, contra MariaDB, que en una tabla que ya usaba `utf8_spanish_ci` dos valores distintos de un campo único (por ejemplo `Ñandú` y `Nandu`) siguen siendo distintos tras la conversión y dos que solo difieren por mayúsculas siguen chocando, y que en una tabla que usaba una colación general la conversión sigue adelante cuando no hay choques y `ñ` y `n` pasan a poder convivir.
- **FR-17:** THE test suite SHALL comprobar cada aborto (FR-9, FR-19 y FR-20) con un caso que lo provoque, verificando que ninguna tabla cambió.
- **FR-18:** THE test suite SHALL comprobar que el esquema nuevo y la base migrada desde el esquema de la versión anterior y desde una instalación actualizada con las migraciones 011 a 014 tienen las mismas tablas y columnas, con su tipo y su colación (sin deriva entre caminos).

## Non-functional requirements

- **Datos:** la conversión no puede perder ni truncar contenido; `utf8` es un subconjunto de `utf8mb4`, así que es sin pérdida. La reversión (`utf8mb4` → `utf8`) solo es segura mientras no se haya guardado ningún carácter de 4 bytes; se documenta en la cabecera de la migración como en las anteriores.
- **Disponibilidad:** la conversión reescribe las tablas; se documenta que se ejecuta con la app detenida o en un momento sin ventas. No se fija un tiempo máximo.
- **Compatibilidad:** sin cambios de código de aplicación ni de la conexión (ya usa `utf8mb4`), sin permisos nuevos y sin librerías nuevas; la versión anterior sigue funcionando contra la base migrada.
- **Precondiciones:** se ejecuta con un usuario que tenga privilegios sobre todas las tablas del esquema (como las migraciones anteriores) y después de las migraciones de esquema 011 a 014; la migración que decodifica entidades HTML es de una sola vez y no forma parte de esta precondición.
- **Respaldo:** antes de migrar una instalación existente se recomienda un respaldo, como en la guía de despliegue (la BD de desarrollo es desechable).

## Edge cases

- Base con tablas mezcladas (algunas ya convertidas): FR-7. En ese estado intermedio la app sigue funcionando: ninguna consulta compara texto entre tablas con colaciones distintas.
- Código o correo único que hoy solo difiere en tildes o `ñ` en una tabla `utf8_spanish_ci`: sigue siendo distinto (FR-16).
- Las 4 tablas que hoy usan una colación general (por ejemplo el nombre de un método de pago): tras la conversión `ñ` y `n` pasan a distinguirse, como ya ocurre en el resto del esquema. No es una garantía absoluta de que ningún valor choque, porque la colación general y la española difieren también en otras letras (por ejemplo `ß`): FR-19 lo detecta antes de tocar nada.
- Dos textos que solo difieren por emojis se consideran iguales al comparar y en los campos únicos (propiedad de toda colación que no sea binaria; se acepta y no se corrige).
- Un índice sobre texto ocupa más espacio en `utf8mb4`: si el servidor no lo admite, FR-9 detiene la migración antes de tocar nada. El tamaño de fila no es un riesgo: la mayor es de ~4,5 KB frente a un límite de 64 KB.
- Las tablas sin colación declarada reciben la misma que las demás (FR-1).
- El esquema no tiene vistas, disparadores, rutinas ni eventos; si el operador añadió alguno, queda fuera de la migración.
- Columna de texto que no está en el esquema (agregada a mano por el operador): fuera de alcance; la migración solo toca las tablas del esquema.
- Usuario de BD sin privilegios sobre alguna tabla: el motor rechaza el cambio, FR-11 permite reintentarlo; la tabla que el usuario no ve se trata como ausente (FR-3), por eso se exige el privilegio como precondición.
- Doble ejecución concurrente de la migración: no se garantiza; se ejecuta una vez, como las anteriores.
- Valor con carácter de 4 bytes en una instalación que no migró: error del motor o sustitución/truncado según el modo SQL; no se intenta detectar.
- Datos ya corruptos en `utf8` (secuencias inválidas): el motor decide; se informa el error y se puede reejecutar tras corregirlos (fuera de alcance limpiarlos).
- Un emoji en el nombre de un producto con comprobante en PDF: el PDF no debe fallar; puede mostrar un recuadro en lugar del glifo (tema de fuentes).

## Out of scope

- Cambiar el juego de caracteres por defecto de la base de datos (decisión: no).
- Colaciones distintas de `utf8mb4_spanish_ci` (decisión: se conserva la regla actual de comparación).
- Normalizar o limpiar datos ya guardados (acentos mal codificados u otros restos de importaciones previas).
- Cambiar la longitud de columnas (`VARCHAR(255)` se mantiene).
- Validar o limitar en la interfaz qué caracteres se pueden escribir.
- Arreglar un servidor o una tabla que no admite índices más largos: se detecta y se aborta (FR-9), no se corrige.
- Mostrar emojis en los PDF: TCPDF con las fuentes actuales puede no tener el glifo; es un tema de fuentes, no de almacenamiento.
- Distinguir emojis entre sí en comparaciones y campos únicos (exigiría una colación binaria).

## Completion criteria

- Todos los FR con test contra MariaDB (FR-14 a FR-18 y los abortos) o demo manual registrada en `validation.md`.
- `composer test` verde en local (MariaDB 10.4) y en CI (MariaDB 10.11). MySQL 8.4 no tiene verificación automática: queda como demo manual o constancia en `validation.md`.
- Demo manual: guardar un producto y un cliente con emoji en una base nueva y en una migrada, leerlos en pantalla, confirmar que el detalle y la edición los conservan y que el comprobante PDF se genera sin error.
- Demo manual del aborto: una tabla con formato de fila antiguo detiene la migración sin tocar ninguna otra.
- `database/schema.sql`, un fixture del esquema actual aplicable, `docs/schema.md`, `docs/guides/despliegue.md`, `docs/guides/testing.md`, `README.md` (lista de migraciones y requisitos), `AGENTS.md`, `CHANGELOG.md` y `docs/roadmap.md` actualizados.

## Clarifications

- **2026-12-09** — Colación: se conserva `utf8mb4_spanish_ci` (misma regla de comparación que hoy; los índices únicos se comportan igual en las tablas que ya la usan; en las que usaban una colación general ver FR-19). Descartadas `utf8mb4_unicode_ci` (podría convertir dos registros hoy distintos en duplicados) y `utf8mb4_0900_ai_ci` (no existe en MariaDB 10.4).
- **2026-12-09** — Servidor antiguo (índices de 767 bytes): la migración aborta sin tocar nada, como las 012 y 014; no convierte el formato de fila por su cuenta.
- **2026-12-09** — Base de datos por defecto: no se modifica; la app ya conecta en `utf8mb4` y la guía de despliegue ya crea la base con ese juego de caracteres.
- **2026-12-09** — Estado real del esquema (descubierto al planificar): no todas las tablas estaban en `utf8`; 4 ya usaban `utf8mb4_general_ci`. La decisión de colación no cambia; se ajustan FR-1 y FR-16 y se añade el borde correspondiente. Registrado como CHG-1.
- **2026-12-09** — Revisión (`/sdd:clarify`) con análisis del proyecto y de las specs 001–005, resuelta punto por punto:
  - Objetivo y contradicciones sobre «misma regla de duplicados»: se reescribe el objetivo y los bordes; las 4 tablas con colación general pasan a distinguir `ñ` y `n` (excepción documentada). Toca el contexto y los bordes.
  - FR-3 solo hablaba de `utf8`: ahora convierte toda tabla del esquema que no esté en `utf8mb4_spanish_ci`; una tabla ausente se omite. Toca FR-3, FR-6, FR-7.
  - FR-4 «mismos números de fila»: pasa a «misma cantidad de filas, mismos identificadores y mismo texto». FR-6 «no modificar nada»: ni estructura ni datos.
  - FR-9 solo cubría índices únicos: cubre cualquier índice sobre texto (`idx_intento_correo`, 1040 bytes, no es único); el informe da el número de bloqueos y al menos la primera tabla con su motivo, porque el identificador del error se trunca. Toca FR-9, FR-10, FR-17.
  - «Ningún valor puede chocar» era falso (`ß`): se añade la comprobación previa de choques de unicidad (FR-19), que aborta sin tocar nada.
  - Orden de migraciones: sin 011–014 la 016 deja a `tb_almacen.imagen` en `MEDIUMTEXT` y anula a la 014: precondición y aborto (FR-20); la 015 es de una sola vez y queda fuera.
  - FR-12 (versiones): MariaDB 10.4+ y MySQL 8.4 con colación declarada explícitamente; MySQL 8.4 sin verificación automática (manual). README y despliegue (que decían «MySQL 5.7+») se alinean en T12.
  - «Columna de texto» incluye las de valores enumerados (FR-2, FR-14); FR-14 no depende del nombre `utf8`/`utf8mb3` que informe el motor.
  - Modo SQL: FR-2 se verifica en modo estricto y no estricto; los tests de MariaDB corren en no estricto porque `schema.sql` fija el modo.
  - Emojis: comparan iguales entre sí en cualquier colación no binaria (medido); se acepta, se documenta y se deja fuera de alcance.
  - Sin riesgo (verificado): estado intermedio sin errores de colación (no hay uniones de texto entre tablas), tamaño de fila (~4,5 KB de 64 KB), vistas/disparadores/rutinas/eventos (no existen).
  - Disponibilidad: se quita el umbral «segundos / decenas de miles de filas» (no verificable); privilegios y precondiciones documentados.
  - Constitución: sin conflicto; la parte manual de FR-12 y de los abortos se declara en los criterios de cierre.

## Changes

### CHG-1 — 2026-12-09 — Esquema mezclado y requisitos sin detalles técnicos

- Type: modify
- FRs: FR-1, FR-5, FR-9, FR-16
- Reason: al planificar apareció que el esquema no era uniforme (había tablas ya en `utf8mb4` con otra colación) y que la spec traía detalles de tipos y formato de fila que pertenecen al plan.

### CHG-2 — 2026-12-09 — Requisitos más precisos tras la revisión de la migración

- Type: modify
- FRs: FR-2, FR-3, FR-4, FR-6, FR-7, FR-9, FR-10, FR-12, FR-14, FR-16, FR-17, FR-18
- Reason: la revisión detectó ambigüedades y contradicciones (alcance de la conversión, tipos de índice, versiones de motor, qué significa «sin cambios») y hechos del esquema real que la spec no recogía.

### CHG-3 — 2026-12-09 — La migración se detiene si hay choques de unicidad o faltan migraciones previas

- Type: add
- FRs: FR-19, FR-20
- Reason: la colación nueva puede igualar valores que hoy son distintos, y ejecutar la migración sin las anteriores deja el esquema en un estado inconsistente; ambos casos deben detenerse antes de modificar nada.

### CHG-4 — 2026-12-16 — El aviso de aborto llega completo e indica la columna

- Type: modify
- FRs: FR-9, FR-19
- Reason: la validación halló que el aviso por choque de valores nombra la tabla pero no la columna, y que su texto es más largo de lo que algunos motores admiten, con lo que podría llegar cortado al operador; el aviso debe ser completo en todos los motores soportados.

## Open questions

- Ninguna.
