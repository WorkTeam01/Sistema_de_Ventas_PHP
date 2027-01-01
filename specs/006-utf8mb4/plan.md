# Plan 006 — Juego de caracteres utf8mb4

**Spec:** [spec.md](./spec.md) · **Status:** approved · **Fecha:** 2026-12-09

## Cumplimiento de la constitución

| Principio      | Cómo se respeta                                                                                                                      |
| -------------- | ------------------------------------------------------------------------------------------------------------------------------------ |
| 2 Stack fijo   | Sin librerías nuevas: SQL de migración (MySQL/MariaDB), PHPUnit y los traits de test existentes.                                     |
| 4 Fat model    | Sin lógica nueva en modelos, controladores ni vistas; es un cambio de esquema.                                                       |
| 6 Datos        | La migración no interpola valores del usuario; los nombres de tabla son constantes del esquema. Borrado físico e `isReferenced()` intactos. |
| 8 Verificación | Tests de integración contra MariaDB real (`*MariaDbTest`); `composer test` verde. Sin UI nueva, no aplica axe-core. MySQL 8.4: manual. |
| 9 Idioma       | Specs y comentarios de la migración en español.                                                                                      |

## Estado medido del esquema (local, MariaDB 10.4)

| Estado actual                           | Tablas | Cuáles                                                                                                                                                                                         |
| --------------------------------------- | -----: | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `utf8` + `utf8_spanish_ci`              |     12 | `tb_almacen`, `tb_carrito`, `tb_categorias`, `tb_clientes`, `tb_compras`, `tb_proveedores`, `tb_roles`, `tb_usuarios`, `tb_ventas`, `tb_activity_log`, `tb_devoluciones`, `tb_devolucion_items` |
| `utf8` sin colación (`utf8_general_ci`) |      4 | `tb_pagos`, `tb_pos_reservas`, `tb_intentos_auth`, `tb_sesiones_recordadas`                                                                                                                    |
| `utf8mb4` sin colación declarada        |      4 | `tb_ajustes_stock`, `tb_metodos_pago`, `tb_permisos`, `tb_rol_permiso` (en MariaDB 10.4 toman `utf8mb4_general_ci`; en MySQL 8.4 tomarían `utf8mb4_0900_ai_ci`)                                |

Todas `ROW_FORMAT=Dynamic`. Columnas `TEXT`: `tb_activity_log.datos_anteriores/datos_nuevos` (NULL), `tb_almacen.descripcion` (NULL), `tb_usuarios.password_user` (NOT NULL); `ENUM`: `tb_ajustes_stock.tipo`, `tb_metodos_pago.tipo`.

Hallazgos de la medición y del análisis del código:

- **`CONVERT TO` convierte `TEXT` en `MEDIUMTEXT`** (probado en MariaDB 10.4); un `MODIFY col TEXT … utf8mb4 …` en la misma sentencia lo conserva. Es sin pérdida: los datos ya eran `utf8` (≤ 3 bytes por carácter) y ocupan los mismos bytes.
- **Índices sobre texto que superan 767 bytes en `utf8mb4`:** los únicos `tb_almacen.codigo`, `tb_clientes.nit_ci_cliente` y `email_cliente` (1020) y `tb_usuarios.email` (1000), y el **no único** `idx_intento_correo (tipo, correo, fyh)` en `tb_intentos_auth` (1040, compuesto). Límite: 3072 por índice con `DYNAMIC`, 767 por columna con `COMPACT`/`REDUNDANT`. No hay índices con prefijo.
- **Tamaño de fila:** las mayores son `tb_proveedores` (~4,5 KB), `tb_usuarios` (~3,3 KB) y `tb_clientes` (~3,3 KB) frente a un límite de 64 KB: sin riesgo.
- **No hay** vistas, disparadores, rutinas ni eventos en `database/`, ni uniones de texto entre tablas con colación distinta (todos los `JOIN` son por entero; la única mezcla es `COALESCE(u.nombres, l.usuario_nombre)` en `ActivityLog`, que con `utf8` frente a `utf8mb4` no da error de colación).
- **Nombres según el motor:** MariaDB 10.6+ (el CI usa 10.11) informa `utf8mb3_*` en lugar de `utf8_*`; las comprobaciones comparan contra el objetivo `utf8mb4`/`utf8mb4_spanish_ci`, no contra el nombre `utf8`.
- **Emojis:** en `utf8mb4_spanish_ci`, `unicode_ci` y `general_ci` todos los emojis comparan iguales entre sí (medido); solo `utf8mb4_bin` los distingue.
- **Colaciones:** `ñ` = `n` en `general_ci` y distintas en `spanish_ci`, pero también difieren en expansiones como `ß` (de ahí FR-19).
- **Modo SQL:** `schema.sql` fija `SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO"`, así que los `*MariaDbTest` corren en modo no estricto.
- **Código que depende de la colación** (comparaciones por igualdad, sin `LIKE`/`COLLATE`): `PaymentMethod::nameExists`/`checkNombre`, `Permission`, `AuthAttempt` (conteo por correo) y el orden de `PaymentMethod`: pasan de colación general a `spanish_ci` (la `ñ` deja de ser `n`). El resto ya usaba `spanish_ci`.

## Estructura de módulos

| Pieza                                                       | Responsabilidad                                                                                                                                                                                                                           |
| ----------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `database/migrations/016_utf8mb4.sql` (nuevo)               | Precondiciones, comprobaciones previas (abortan sin tocar nada) y conversión idempotente de las 20 tablas; un bloque por tabla, repetido literalmente (sin procedimientos ni `DELIMITER`, que `PDO::exec` no admite), como 012 y 014.     |
| `database/schema.sql`                                       | Las 20 tablas con `DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci`; el resto del DDL no cambia.                                                                                                                                       |
| `tests/Integration/Models/Utf8mb4MariaDbTest.php` (nuevo)   | Esquema nuevo, migración, reejecución, abortos y unicidad (FR-14 a FR-18).                                                                                                                                                                |
| `tests/fixtures/schema_1.21.1.sql` (nuevo)                  | Copia de `git show 1.21.1:database/schema.sql`: una instalación nueva de la versión anterior (el de 1.18.3 ya existe y no incluye las migraciones 011–014).                                                                              |
| `tests/Integration/Models/MigrationsUpgradeMariaDbTest.php` | Se añade la 016 al final de su lista y se comprueba que, tras actualizar desde 1.18.3, todas las tablas y columnas de texto quedan en `utf8mb4_spanish_ci`. Esa base conserva nombres de FK y un índice extra que el esquema nuevo no tiene: no se compara con `schema.sql`. |
| `tests/Integration/Models/MigrationsMariaDbTest.php`        | `structure()` pasa a incluir juego de caracteres y colación de tablas y columnas, para que `testMigrationsInOrderMatchSchemaSql` también cubra la 016.                                                                                    |
| Docs                                                        | `docs/schema.md` (regenerar con `/sdd:docs schema`), `docs/guides/despliegue.md` (orden, respaldo, requisitos de motor y versiones del CI), `README.md` (lista de migraciones y requisitos), `docs/guides/testing.md` (fixture y equivalencias SQLite: `COLLATE`), `AGENTS.md` (nota nueva en § Base de Datos), `CHANGELOG.md`, `docs/roadmap.md`. |

Sin cambios de código PHP de aplicación: la conexión ya negocia `utf8mb4` (`Database::connect()`).

## Modelo de datos

Sin tablas ni columnas nuevas; cambia solo el juego de caracteres y la colación de las 20 tablas y de sus columnas con colación (`VARCHAR`, `CHAR`, `TEXT`, `ENUM`). Los índices únicos sobre texto conservan su definición; solo se reconstruyen al reescribir la tabla.

## Algoritmo de la migración 016

Cabecera con el estilo de 012/014: qué hace, precondiciones (usuario con privilegios sobre todas las tablas; migraciones 011–014 aplicadas; la 015 es de una sola vez y no es precondición), reejecutable y reversión. Objetivo: `@cs = 'utf8mb4'`, `@co = 'utf8mb4_spanish_ci'`.

1. **Precondición de migraciones (FR-20).** Si falta alguna de `tb_pos_reservas`, `tb_intentos_auth`, `tb_sesiones_recordadas` o `tb_devoluciones.token_formulario`, aborta con el informe «aplica primero 011 a 014». Evita que una `tb_almacen.imagen` todavía `TEXT` pase a `MEDIUMTEXT` y deje sin efecto a la 014.
2. **Tablas pendientes (FR-3, FR-6, FR-7).** Una tabla del esquema que exista está pendiente si `TABLE_COLLATION <> @co` o alguna columna con colación (texto o `ENUM`) tiene `COLLATION_NAME <> @co`. Una base convertida no tiene pendientes; una a medias solo las que faltan; una tabla ausente se omite.
3. **Comprobaciones previas, todas antes del primer `ALTER` (FR-9, FR-10, FR-19).**
   - _Tamaño de índice:_ por cada índice de una tabla pendiente, bytes = `SUM(IFNULL(SUB_PART, CHAR_MAXIMUM_LENGTH) × 4)` de sus columnas `char`/`varchar` (no `ENUM`). Bloqueada si el `ROW_FORMAT` es `Compact`/`Redundant` y alguna **columna** indexada supera 767 bytes, o si el índice completo supera 3072.
   - _Choques:_ por cada columna con índice único de una tabla pendiente, `GROUP BY col COLLATE utf8mb4_spanish_ci HAVING COUNT(*) > 1`; si hay choque, la tabla y la columna se acumulan.
   - Si hay algo bloqueado, aborta con el truco de 014 (`SELECT 1 FROM \`016 abortada - …\``). El identificador del error se trunca (≈64 caracteres, ver 012), así que el mensaje lleva el **número** de bloqueos y la **primera** tabla con su motivo, no la lista completa.
4. **Conversión, una sentencia por tabla (FR-3, FR-4, FR-5).** `SET @sql = IF(<pendiente>, '<ALTER>', 'DO 0'); PREPARE/EXECUTE/DEALLOCATE`. Sin `TEXT`: `ALTER TABLE t CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci`. Con `TEXT`: el mismo `ALTER` añade un `MODIFY` por columna que restaura `TEXT`, conserva `NULL`/`NOT NULL` y el `DEFAULT NULL` y fija juego y colación. Los `ENUM` los convierte `CONVERT TO` sin cambiar sus valores.
5. **Orden:** indiferente (las claves foráneas son todas sobre enteros); el de `schema.sql`.

Casos límite: un `ALTER` que falle por una causa no prevista (permisos, disco) deja las anteriores convertidas y la migración se reejecuta (FR-11). En modo SQL no estricto, un índice **no único** demasiado largo podría acortarse a prefijo con un simple aviso: la comprobación del paso 3 corre antes y por índice, sin depender del modo.

Reversión (en la cabecera): `ALTER TABLE t CONVERT TO CHARACTER SET utf8 COLLATE utf8_spanish_ci` por tabla; solo segura si ningún dato tiene caracteres de 4 bytes. No se prueba la reversión.

## Decisiones técnicas

- **D-1 Migración nueva `016` y no editar 011–014.** Alternativa descartada: añadir la conversión a una migración existente; las ya aplicadas se omiten por su guarda y una instalación al día nunca ejecutaría el cambio.
- **D-2 `CONVERT TO` + `MODIFY` de los `TEXT` en una sola sentencia.** Alternativa descartada: solo `CONVERT TO` (deja `MEDIUMTEXT` y rompe FR-5 y FR-18) o `MODIFY` columna por columna sin `CONVERT TO` (deja el valor por defecto de la tabla en `utf8`).
- **D-3 Bloques repetidos en lugar de un procedimiento almacenado.** `PDO::exec` no soporta `DELIMITER` y 012 evita los procedimientos a propósito (exigirían `CREATE ROUTINE`).
- **D-4 La comprobación de tamaño de índice mira el formato de fila y el tamaño real de cada índice (y de cada columna indexada en `COMPACT`), no la versión del servidor.** Alternativa descartada: comparar `VERSION()` (frágil entre MariaDB y MySQL). Con `DYNAMIC` (todas las tablas medidas) no aborta nunca. Cubre también índices no únicos (`idx_intento_correo`).
- **D-5 `schema.sql` declara el juego de caracteres tabla por tabla,** sin `ALTER DATABASE` (decisión del usuario). Alternativa descartada: `CREATE DATABASE … CHARACTER SET` en el script, que obligaría a conocer el nombre de la BD.
- **D-6 Dos orígenes de migración en los tests:** el fixture `schema_1.21.1.sql` (instalación nueva de la versión anterior) y la actualización real 1.18.3 + 011–014 que ya prueba `MigrationsUpgradeMariaDbTest`, porque no son idénticas (nombres de FK autogenerados, índice extra en `tb_ventas`).
- **D-7 La unicidad se comprueba antes de convertir (FR-19), no se asume.** `general_ci` y `spanish_ci` difieren en expansiones como `ß`. Alternativa descartada: dejar que el motor falle a mitad de camino (deja el esquema a medias).
- **D-8 Los emojis son iguales entre sí en cualquier colación no binaria:** se acepta y se documenta. Alternativa descartada: colación binaria en las columnas únicas, que perdería la insensibilidad a mayúsculas y la regla actual de duplicados.
- **D-9 El aviso de aborto cabe en 64 caracteres y lleva la columna.** El aviso viaja como identificador de una consulta que falla (límite habitual de 64 caracteres; MariaDB 10.4 lo acepta más largo, no está comprobado en MariaDB 10.11 ni MySQL 8.4). Formato `016 abortada - N bloqueos; primera: tabla.columna (dup)` para el choque de valor (con `tabla (indice)` para el índice largo, que no tiene columna, y `aplica primero 011 a 014` para las migraciones previas); si aun así no cabe (por ejemplo `tb_sesiones_recordadas.selector`), se recorta `tabla.columna` por la derecha, nunca el recuento ni el motivo. Medido en MariaDB 10.4: un aviso de más de 64 caracteres no llega, el motor responde error 1103. Alternativa descartada: devolver el informe como filas de un `SELECT`, que no aborta la ejecución.

## Contrato de interfaz

Sin API, rutas ni firmas nuevas. Contrato de la migración: entrada = BD con las migraciones de esquema 011–014 aplicadas (o la mezcla de FR-7); salida = las 20 tablas en `utf8mb4_spanish_ci`; error de aborto: el texto del error indica cuántas tablas se bloquean, la primera y el motivo (`016 abortada - N bloqueos; primera: tb_x (motivo)`); idempotente.

## Riesgos

| Riesgo                                                                                      | Mitigación                                                                                                                                   |
| ------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------- |
| La conversión reescribe tablas con la app en uso (bloqueo breve).                            | Se documenta ejecutarla sin ventas; no se fija un tiempo máximo.                                                                             |
| Un `TEXT` pasa a `MEDIUMTEXT` y `schema.sql` deriva de la migración.                         | D-2 y `test_migrated_and_fresh_…` compara tipo y colación de todas las columnas (FR-18).                                                     |
| Choque de una clave única al pasar de colación general a `spanish_ci` (por ejemplo `ß`).     | Comprobación previa FR-19 antes del primer `ALTER`, probada con un caso real.                                                                |
| Ejecutarla sin 011–014 (instalación 1.18.x).                                                 | Precondición FR-20: aborta con «aplica primero 011 a 014». La 015 es de una sola vez y no entra en la precondición.                          |
| Un usuario sin privilegios sobre alguna tabla la hace «invisible» en `information_schema`.   | Precondición documentada; la migración falla al intentar convertir lo que sí ve y se reejecuta con el usuario correcto.                      |
| El aviso de aborto pasa del límite de 64 caracteres y un motor lo corta o lo rechaza.         | D-9: formato corto con columna; test que mide la longitud del aviso con los nombres más largos del esquema.                                  |
| Test contra MariaDB no corre en local sin `.env.testing`.                                    | `MariaDbRequiredInCiTest` ya hace fallar la ausencia en CI; local se salta con mensaje.                                                      |
| MySQL 8.4 no probado en local ni en CI (solo MariaDB 10.4 local y 10.11 en CI).              | Verificación manual en `validation.md`; sintaxis común. README y despliegue pasan de «MySQL 5.7+» a lo realmente verificado.                 |
| Los tests corren en modo SQL no estricto (`schema.sql` lo fija).                              | Los tests comparan el valor leído y no esperan excepciones; FR-2 se prueba en ambos modos.                                                   |

## Estrategia de verificación

Suite automática (`composer test`, MariaDB real) sin UI. Los tests son métodos `test_*` de `Utf8mb4MariaDbTest`.

- `test_new_schema_has_only_utf8mb4_spanish_ci` (FR-1, FR-14): `information_schema` tras aplicar `schema.sql`; ninguna tabla ni columna con colación (texto o `ENUM`) fuera de `utf8mb4`/`utf8mb4_spanish_ci`, sin depender del nombre `utf8` o `utf8mb3`.
- `test_four_byte_characters_round_trip` (FR-2): emoji en columnas de texto de tres tablas, en modo estricto y no estricto; el valor leído es idéntico.
- `test_migration_converts_a_fresh_previous_version_schema` (FR-3 a FR-5, FR-15): carga `schema_1.21.1.sql` con datos (acentos, `ñ`); toma conteo y hash por tabla, tipos, índices y FKs; ejecuta 016; comprueba datos y tipos idénticos (`TEXT` sigue `TEXT`) y todo en `utf8mb4_spanish_ci`.
- `test_migrated_and_fresh_schemas_have_the_same_columns` (FR-18): mismas tablas y columnas, con tipo y colación, entre `schema.sql` y las bases migradas.
- `test_migration_is_rerunnable` y `test_migration_resumes_a_partial_run` (FR-6, FR-7, FR-11).
- `test_migration_aborts_*` (FR-9, FR-10, FR-17, FR-19, FR-20), uno por causa: tabla `ROW_FORMAT=COMPACT` con índice largo; valor que pasa a chocar bajo la colación nueva (caso real con `ß` en una tabla de colación general); base sin 011–014. Cada uno verifica el texto del error y que ninguna tabla cambió.
- `test_unique_indexes_keep_their_meaning` (FR-16): `Ñandú`/`Nandu` distintos en una tabla `spanish_ci` y mayúsculas chocando; en `tb_metodos_pago` (colación general) la conversión sigue adelante y después `Ñandú` y `Nandu` conviven.
- Se amplían `MigrationsMariaDbTest::structure()` (colación) y `MigrationsUpgradeMariaDbTest` (016 al final y colaciones) para cubrir la actualización real desde 1.18.3.
- FR-12 (MySQL 8.4) y FR-13 (SQLite sin cambios): SQLite lo cubre `composer test`; MySQL 8.4 es manual.

Prueba de mutación: quitar una tabla de la 016 debe romper `test_migration_converts_…` y `test_migrated_and_fresh_…`; sustituir `utf8mb4_spanish_ci` por `utf8mb4_unicode_ci` debe romper `test_unique_indexes_keep_their_meaning`; quitar la comprobación de tamaño con una tabla `COMPACT` debe romper su test de aborto.

Demo manual: producto y cliente con emoji en una base nueva y en una migrada (detalle, edición y comprobante PDF sin error); migración con una tabla `COMPACT`; migración con la app detenida.

## Cobertura FR → partes del plan

| FR                               | Pieza                                                 |
| -------------------------------- | ----------------------------------------------------- |
| FR-1                             | `schema.sql`; algoritmo paso 4                        |
| FR-2                             | `schema.sql`; test de ida y vuelta                    |
| FR-3, FR-4, FR-5                 | Migración 016 pasos 2 y 4 (D-2); test con datos       |
| FR-6, FR-7, FR-11                | Migración 016 paso 2 (pendientes por tabla)           |
| FR-8                             | La migración no emite `ALTER DATABASE` (D-5)          |
| FR-9, FR-10, FR-17, FR-19, FR-20 | Migración 016 pasos 1 y 3; tests de aborto            |
| FR-12, FR-13                     | Sintaxis común; CI y verificación manual en MySQL 8.4 |
| FR-14 a FR-16, FR-18             | `Utf8mb4MariaDbTest`                                  |
