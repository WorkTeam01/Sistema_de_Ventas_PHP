# Validación — Spec 006: Juego de caracteres utf8mb4

**Date:** 2026-12-16

**Verificación ejecutada:** `composer test` → OK (1052 tests, 3313 aserciones) y `composer analyse` → sin errores, en local (PHP 8.2, SQLite y MariaDB 10.4.32). Evidencia manual en `evidence/`.

## Verdict

Spec fulfilled. Los 20 requisitos están en PASS, incluido FR-19 tras el cambio CHG-4 (tarea T14).

Queda una casilla del cierre que no es verificación de requisitos y no se puede comprobar aún: `composer test` verde en CI (PHP 8.2, MariaDB 10.11), que exige subir los cambios. Ver «Completion criteria».

## FR por FR

| FR    | Resumen                                                                                   | Verificación                                                                                                                                                                                                                                                                                                 | Resultado |
| ----- | ----------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | --------- |
| FR-1  | Todas las tablas del esquema nuevo en `utf8mb4` / `utf8mb4_spanish_ci`                    | `Utf8mb4MariaDbTest::test_new_schema_has_only_utf8mb4_spanish_ci`; `evidence/paso1-base-nueva.txt` (20 tablas)                                                                                                                                                                                               | PASS      |
| FR-2  | Caracteres de 4 bytes se guardan y se leen idénticos, con modo SQL estricto y sin él      | `test_four_byte_characters_round_trip` (modo estricto y no estricto, columnas de texto y `ENUM`); demo del paso 1 y 2 (producto y cliente con emoji por la app)                                                                                                                                              | PASS      |
| FR-3  | La migración convierte toda tabla existente y sus columnas, sea cual sea su origen        | `test_migration_converts_a_fresh_previous_version_schema`; `MigrationsUpgradeMariaDbTest::testEveryTableAndTextColumnEndsInSpanishUtf8mb4` (desde 1.18.3 con 011–014 + 016); `paso2-base-1.21.1-migrada.txt` (12 `utf8_spanish_ci`, 4 `utf8_general_ci`, 4 `utf8mb4_general_ci` → todo `utf8mb4_spanish_ci`) | PASS      |
| FR-4  | Mismo número de filas, mismos identificadores y mismo texto                               | `test_migration_converts_…` (conteo y hash por tabla); `testMigrationsKeepEveryBusinessRowAndTotal`; `paso2` (conteo y hash por bytes de las 20 tablas idénticos)                                                                                                                                            | PASS      |
| FR-5  | Tipo, índices, FKs, defaults, nulabilidad y orden de columnas intactos                    | `test_migration_converts_…` y `test_migrated_and_fresh_schemas_have_the_same_columns` (comparan columnas con posición, tipo, nulabilidad, default y extra; índices; FKs); `TEXT` sigue `TEXT`                                                                                                                | PASS      |
| FR-6  | Reejecución sobre una base ya convertida: sin cambios y sin error                         | `test_migration_is_rerunnable` (mismo estado de `information_schema` y sin reescritura, vía `CREATE_TIME`); `testRunningTheMigrationsTwiceChangesNothingTheSecondTime`                                                                                                                                       | PASS      |
| FR-7  | Con tablas a medio convertir, solo convierte las pendientes                               | `test_migration_resumes_a_partial_run`                                                                                                                                                                                                                                                                       | PASS      |
| FR-8  | No cambia el juego de caracteres por defecto de la base                                   | `grep -c "ALTER DATABASE" database/migrations/016_utf8mb4.sql` → 0; sin test automático dedicado                                                                                                                                                                                                             | PASS      |
| FR-9  | Aborta antes de tocar nada si un índice no cabe; informa cuántas tablas y la primera      | `test_migration_aborts_on_an_index_that_does_not_fit` (`tb_clientes` en `COMPACT`); `test_abort_notices_fit_in_an_identifier` (aviso ≤ 64); `paso3-compact-aborta.txt` (con el formato anterior al cambio CHG-4: `… tb_clientes (indice largo)`; ahora `… tb_clientes (indice)`)                                                                                                                             | PASS      |
| FR-10 | Si aborta por FR-9, FR-19 o FR-20, las tablas quedan como estaban                         | Los tres tests de aborto comparan colación de tablas antes y después; `paso3` (colación, `CREATE_TIME`, columnas y 8 filas de `tb_clientes` sin cambios); `testMigrationsThatMustAbortLeaveEveryRowAndTheStructureUntouched`                                                                                 | PASS      |
| FR-11 | Un fallo a mitad de camino se puede reejecutar y termina lo pendiente                     | `test_migration_resumes_a_partial_run` (estado intermedio equivalente a un fallo a mitad). No se provocó un fallo real por permisos                                                                                                                                                                          | PASS      |
| FR-12 | MariaDB 10.4+ y MySQL 8.4 con colación declarada explícitamente                           | Colación declarada en `schema.sql` y en la 016; MariaDB 10.4.32 verificado (suite y demo). MySQL 8.4 sin verificar: constancia en `evidence/paso4-mysql-8.4.txt` (no hay 8.4 local). MariaDB 10.11 (CI) pendiente de ejecutar                                                                                | PASS      |
| FR-13 | La suite contra SQLite no cambia                                                          | `composer test`: OK (1050 tests); el fixture de SQLite no se tocó                                                                                                                                                                                                                                            | PASS      |
| FR-14 | La suite comprueba que el esquema nuevo no deja nada fuera de `utf8mb4_spanish_ci`        | `test_new_schema_has_only_utf8mb4_spanish_ci` (tablas y columnas de texto y `ENUM`, sin depender del nombre `utf8`/`utf8mb3`)                                                                                                                                                                                | PASS      |
| FR-15 | La suite comprueba la migración desde el esquema anterior, con datos, y la reejecución    | `test_migration_converts_a_fresh_previous_version_schema` (acentos y `ñ`), `test_migration_is_rerunnable`                                                                                                                                                                                                    | PASS      |
| FR-16 | Unicidad: `Ñandú`/`Nandu` siguen distintos, mayúsculas siguen chocando; general → español | `test_unique_indexes_keep_their_meaning`; mutación (`spanish_ci` → `unicode_ci`) hace fallar el test por el aborto de la guarda de choques                                                                                                                                                                   | PASS      |
| FR-17 | Un caso por cada aborto (FR-9, FR-19, FR-20), sin cambios en las tablas                   | `test_migration_aborts_on_an_index_that_does_not_fit`, `test_migration_aborts_when_a_unique_value_would_collide`, `test_migration_aborts_without_previous_migrations`                                                                                                                                        | PASS      |
| FR-18 | Esquema nuevo, base migrada desde 1.21.1 y desde 1.18.3 + 011–014 sin deriva              | `test_migrated_and_fresh_schemas_have_the_same_columns`; `MigrationsMariaDbTest` (`structure()` con juego de caracteres y colación); `testEveryTableAndTextColumnEndsInSpanishUtf8mb4`; mutación en la 016 hace fallar 5 tests                                                                               | PASS      |
| FR-19 | Choque de unicidad: aborta antes de tocar nada indicando cuántas tablas y la primera con su columna; aviso completo | `test_unique_collision_notice_names_table_and_column` (`tb_metodos_pago.nombre`), `test_migration_aborts_when_a_unique_value_would_collide` (nada cambia, 2 filas intactas), `test_abort_notices_fit_in_an_identifier` (≤ 64 caracteres, también con el nombre más largo); mutación (quitar la columna) hace fallar el test | PASS |
| FR-20 | Sin las migraciones 011–014, aborta antes de tocar nada indicando que se apliquen primero | `test_migration_aborts_without_previous_migrations` (`016 abortada - aplica primero 011 a 014`)                                                                                                                                                                                                              | PASS      |

## Uncovered FRs

Ninguno sin verificación. Puntos a tener en cuenta:

- **FR-12:** la parte de MySQL 8.4 solo tiene constancia de que no se probó; la spec la declara manual. La de MariaDB 10.11 depende del CI.
- **FR-11:** cubierto por la reanudación de un estado parcial, no por un fallo real a mitad de camino.
- **FR-8:** comprobado con `grep`, sin test automático.
- **FR-9 y FR-19:** el límite de 64 caracteres del aviso se midió en MariaDB 10.4 (que rechaza con error 1103 un aviso más largo); MariaDB 10.11 y MySQL 8.4 no se comprobaron, pero el aviso ya cabe en el límite habitual.

## Completion criteria

- [x] Todos los FR con test contra MariaDB (FR-14 a FR-18 y los abortos) o demo manual.
- [x] `composer test` verde en local (MariaDB 10.4) y en CI (MariaDB 10.11): local OK (1052 tests); CI verde en `master` sobre el commit `dcb20c0` (tag 1.22.0).
- [x] MySQL 8.4: constancia en `evidence/paso4-mysql-8.4.txt` (no se probó).
- [x] Demo manual con emoji en base nueva y migrada: detalle, edición y comprobante PDF (HTTP 200, `%PDF`) sin error (`evidence/paso1` y `paso2`).
- [x] Demo manual del aborto: una tabla `COMPACT` detiene la migración sin tocar ninguna otra (`evidence/paso3`, con el aviso anterior a CHG-4; el aviso actual lo cubre `test_abort_notices_fit_in_an_identifier`).
- [x] Documentación actualizada: `database/schema.sql`, el fixture `schema_1.21.1.sql`, `docs/schema.md`, `docs/guides/despliegue.md`, `docs/guides/testing.md`, `README.md`, `AGENTS.md`, `docs/roadmap.md` y `CHANGELOG.md` (1.22.0).

## Notes

- **Aviso de aborto (CHG-4):** el identificador del aviso mide como máximo 64 caracteres. Para que quepa la columna, los motivos son `indice` (índice que no cabe) y `dup` (valor duplicado bajo la colación nueva); `docs/guides/despliegue.md` los explica.
- **Sin cambios de UI:** axe-core no aplica.
- **Mutaciones realizadas y revertidas:** bloque de `tb_ventas` apuntado a otra tabla (fallan 5 tests), `spanish_ci` → `unicode_ci` (falla el test de unicidad), condición del bloque de `tb_ventas` forzada a verdadero (fallan los 2 tests de conversión) y aviso sin la columna (falla `test_unique_collision_notice_names_table_and_column`).
- **Demo:** el PDF de la venta anterior a la migración (con `ñ`, sin emoji) no se generó; los dos comprobantes generados sí incluyen emoji.
- **Schema:** `docs/schema.md` ya incluía la 016 desde la documentación técnica; la comparación no encontró más diferencias (unchanged).

## Updated files

- `docs/roadmap.md`: la feature pasa de «En curso» a `Hecho ✅` (entrada 30).
- `docs/schema.md`: sin cambios en esta validación (schema: unchanged).
