# Tasks — Spec 006

Tareas bajo 30 min, ordenadas por dependencia. Ninguna se marca `[x]` sin `composer test` en verde (la suite corre ~2 min; no lanzar dos `phpunit` a la vez; los tests `*MariaDbTest` necesitan `.env.testing`). No hay cambios de UI, así que no se exige axe-core. Tests primero: cada tarea de código empieza con su test en rojo. Nota: `schema.sql` fija el modo SQL no estricto, así que los tests en rojo comparan el valor leído, no esperan una excepción.

## A — Punto de partida y esquema nuevo

- [x] T1. Crear `tests/fixtures/schema_1.21.1.sql` como copia exacta de `git show 1.21.1:database/schema.sql` (instalación nueva de la versión anterior). No se modifica `schema_1.18.3.sql`. (FR-15)
      Done when: `git show 1.21.1:database/schema.sql | diff - tests/fixtures/schema_1.21.1.sql` no devuelve nada.
- [x] T2. Crear `tests/Integration/Models/Utf8mb4MariaDbTest.php` (trait `RefreshMariaDatabase`) con los tests de esquema nuevo, en rojo: `test_new_schema_has_only_utf8mb4_spanish_ci` (ninguna tabla ni columna con colación —texto o `ENUM`— fuera de `utf8mb4`/`utf8mb4_spanish_ci`, sin depender del nombre `utf8`/`utf8mb3`) y `test_four_byte_characters_round_trip` (emoji en columnas de texto de tres tablas, en modo estricto y no estricto; compara el valor leído). (FR-2, FR-14)
      Done when: `vendor/bin/phpunit tests/Integration/Models/Utf8mb4MariaDbTest.php` falla en ambos tests por la colación o el valor leído (no por error de sintaxis).
- [x] T3. `database/schema.sql`: las 20 tablas pasan a `DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci` (incluidas las 4 sin colación y las 4 en `utf8mb4` sin colación declarada); ningún otro cambio de DDL; se conserva la cabecera `SET NAMES utf8mb4`. (FR-1, FR-2, FR-14)
      Done when: los dos tests de T2 pasan y `git diff --stat database/schema.sql` solo toca líneas `ENGINE=InnoDB DEFAULT CHARSET…`.

## B — Migración 016

- [x] T4. Tests de abortos en rojo en `Utf8mb4MariaDbTest`, uno por causa, sobre una base creada con `schema_1.21.1.sql`: `test_migration_aborts_on_an_index_that_does_not_fit` (`tb_clientes` en `ROW_FORMAT=COMPACT`), `test_migration_aborts_when_a_unique_value_would_collide` (un valor con `ß` que pasa a chocar bajo `utf8mb4_spanish_ci` en una tabla de colación general; si el caso no choca en MariaDB, documentar el valor real medido) y `test_migration_aborts_without_previous_migrations` (base sin `tb_pos_reservas`). Cada uno exige que el error nombre la causa y que ninguna tabla cambió de `TABLE_COLLATION`. (FR-9, FR-10, FR-17, FR-19, FR-20)
      Done when: los tres tests existen y fallan porque `016_utf8mb4.sql` aún no existe.
- [x] T5. Crear `database/migrations/016_utf8mb4.sql`, parte 1: cabecera (qué hace, precondiciones, reejecutable, reversión por tabla solo segura sin caracteres de 4 bytes, ejecutar sin ventas y con respaldo), precondición de migraciones 011–014, cálculo de tablas pendientes y comprobaciones previas de tamaño de índice (por columna en `COMPACT`/`REDUNDANT`, por índice en `DYNAMIC`, solo `char`/`varchar`) y de choques de unicidad, con el aborto de 014 que informa el número de bloqueos y la primera tabla. Sin conversiones todavía. (FR-9, FR-10, FR-19, FR-20)
      Done when: los tests de T4 pasan; en una base con todas las tablas `Dynamic` y sin choques el archivo se ejecuta sin cambios ni error.
- [x] T6. Tests de conversión en rojo en `Utf8mb4MariaDbTest`: `test_migration_converts_a_fresh_previous_version_schema` (carga `schema_1.21.1.sql` con datos con acentos y `ñ`; conteo y hash por tabla, tipos —`TEXT` sigue `TEXT`—, índices y FKs antes y después idénticos; todo en `utf8mb4_spanish_ci`) y `test_migrated_and_fresh_schemas_have_the_same_columns` (mismas tablas y columnas, con tipo y colación, entre `schema.sql` y la base migrada). (FR-3, FR-4, FR-5, FR-15, FR-18)
      Done when: ambos fallan por colación o por tipo sin convertir.
- [x] T7. `016_utf8mb4.sql`, parte 2: un bloque `SET @sql = IF(<pendiente>, '<ALTER>', 'DO 0'); PREPARE/EXECUTE/DEALLOCATE` por cada una de las 20 tablas, en el orden de `schema.sql`; `CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci`, y en `tb_activity_log` (`datos_anteriores`, `datos_nuevos`), `tb_almacen` (`descripcion`) y `tb_usuarios` (`password_user`, `NOT NULL`) el `MODIFY … TEXT … utf8mb4 …` de cada columna en la misma sentencia. Una tabla ausente se omite. Sin `ALTER DATABASE`. (FR-3, FR-4, FR-5, FR-8)
      Done when: los tests de T6 pasan y `grep -c "ALTER DATABASE" database/migrations/016_utf8mb4.sql` devuelve 0.
- [x] T8. Tests de reejecución y reanudación: `test_migration_is_rerunnable` (segunda ejecución sin cambios ni error, mismo estado de `information_schema`) y `test_migration_resumes_a_partial_run` (con `tb_ventas` ya convertida y `tb_clientes` en `utf8`, convierte solo la pendiente y termina sin error). (FR-6, FR-7, FR-11)
      Done when: ambos pasan con la 016 de T7.
- [x] T9. Test `test_unique_indexes_keep_their_meaning`: en una tabla que usaba `utf8_spanish_ci` (`tb_clientes.email_cliente` o `tb_almacen.codigo`) dos valores distintos (`Ñandú`/`Nandu`) siguen distintos tras la 016 y dos que solo difieren por mayúsculas siguen chocando; en `tb_metodos_pago` (colación general) la conversión sigue adelante con datos y después `Ñandú` y `Nandu` pueden convivir. (FR-16)
      Done when: el test pasa; **mutación**: cambiar `utf8mb4_spanish_ci` por `utf8mb4_unicode_ci` en la 016 y ver que el test falla (revertir).
- [x] T10. Actualización real desde 1.18.3: en `MigrationsMariaDbTest`, `structure()` pasa a incluir juego de caracteres y colación de tablas y columnas; en `MigrationsUpgradeMariaDbTest`, añadir `016_utf8mb4.sql` al final de `MIGRATIONS` y comprobar que tras 011–014 + 016 todas las tablas y columnas con colación quedan en `utf8mb4_spanish_ci` y los hashes de datos coinciden. No tocar `MigrationsPortabilityMariaDbTest` (sus listas son las migraciones reescritas contra `fixtures/migrations_1.18.3/`). (FR-6, FR-18)
      Done when: `vendor/bin/phpunit --filter 'Migrations'` verde; **mutación**: quitar una tabla de la 016 y ver fallar `test_migration_converts_…` y `test_migrated_and_fresh_…` (revertir).

## C — Regresión y documentación

- [x] T11. Regresión completa: `composer test` (incluye SQLite, que no declara juego de caracteres) y `composer analyse`. (FR-13)
      Done when: `composer test` y `composer analyse` sin errores; el número de tests sube respecto a 1039.
- [x] T12. Documentación técnica: regenerar `docs/schema.md` con `/sdd:docs schema`; `docs/guides/despliegue.md` (016 después de 011–014, la 015 aparte y de una sola vez; con respaldo y sin ventas; leer el aborto; requisitos de motor y la línea «CI prueba 8.2 y 8.3» que ya no es cierta); `README.md` (añadir la 016 a las dos listas de migraciones y alinear el requisito «MySQL 5.7+» con lo verificado); `docs/guides/testing.md` (fixture `schema_1.21.1.sql`, `Utf8mb4MariaDbTest` y la tabla de equivalencias SQLite: `COLLATE`); `AGENTS.md` § Base de Datos (nota nueva: esquema en `utf8mb4_spanish_ci`, emojis iguales entre sí en comparaciones, `TEXT` y `CONVERT TO`); `docs/roadmap.md`. (FR-1, FR-9, FR-12)
      Done when: `grep -n "utf8mb4_spanish_ci" AGENTS.md docs/schema.md docs/guides/despliegue.md docs/guides/testing.md` encuentra al menos una línea en cada archivo, `grep -n "016_utf8mb4" README.md` encuentra las dos listas y `grep -n "CI prueba 8.2 y 8.3\|MySQL 5.7" README.md docs/guides/despliegue.md` no devuelve nada.
- [x] T13. Demo manual con evidencia en `specs/006-utf8mb4/evidence/`: (1) base nueva con `schema.sql`: producto y cliente con emoji, detalle y edición los conservan y el comprobante PDF se genera sin error; (2) base 1.21.1 con datos migrada con la 016: lo mismo; (3) tabla en `ROW_FORMAT=COMPACT`: la migración aborta sin tocar las demás; (4) constancia de que MySQL 8.4 no se probó (no hay 8.4 local) o su resultado si el usuario lo prueba. (FR-2, FR-9, FR-10, FR-12)
      Done when: existen `evidence/demo-manual.txt` y las salidas de cada paso, con los pasos 1–3 en OK.
- [x] T14. Aviso de aborto completo y con columna (CHG-4): tests primero en `Utf8mb4MariaDbTest`: el aviso del choque de valor incluye la columna (`tb_metodos_pago.nombre`) y los tres avisos (índice largo, choque, migraciones previas) miden como máximo 64 caracteres entre las comillas del identificador, también con los nombres de tabla y columna más largos del esquema; después, `016_utf8mb4.sql` con el formato de D-9 (`N bloqueos; primera: tabla.columna (motivo)`), sin cambiar nada más de la migración. Actualizar los motivos de los tests y `evidence/` solo si cambian las constantes citadas. (FR-9, FR-19)
      Done when: los tests nuevos fallan antes del cambio y pasan después; `vendor/bin/phpunit --filter 'Migrations|Utf8mb4'` verde; `composer test` y `composer analyse` sin errores; **mutación**: quitar la columna del aviso y ver fallar el test (revertir).

## Feature closeout

_Casillas fuera de la numeración `Tn` — no se implementan vía `/sdd:implement`. Dejar `<blank>` lo que dependa del proyecto._

- [x] Verificar todos los FR (`/sdd:validate` → `specs/006-utf8mb4/validation.md`).
- [x] Mover la feature a `Hecho ✅` en `docs/roadmap.md`, enlazando esta carpeta.
- [x] Actualizar `CHANGELOG.md` (versión nueva: 1.22.0) y `APP_VERSION` en `.env` si la versión cambia.
- [x] Pasos de deploy/migración: respaldo de la BD; con la app detenida o sin ventas, ejecutar `016_utf8mb4.sql` después de `011`–`014`; si aborta por formato de fila, convertir esa tabla a `ROW_FORMAT=DYNAMIC` a mano y reejecutar. Avisar en el CHANGELOG: `ñ` y `n` pasan a distinguirse en las 4 tablas que usaban colación general; los emojis comparan iguales entre sí; la reversión solo es segura sin caracteres de 4 bytes.
- axe-core: no aplica (sin cambios de UI).
