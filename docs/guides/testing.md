# Testing

> Suites, convenciones, tests contra MariaDB real, inyección del singleton y CI. Comandos y reglas clave en [AGENTS.md](../../AGENTS.md).

## Suites y estrategia

| Suite                   | Directorio                                  | Estrategia                                                                                                                                                     |
| ----------------------- | ------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `Unit`                  | `tests/Unit/`                               | Lógica pura sin BD — Helpers, validaciones, cálculos                                                                                                           |
| `Integration`           | `tests/Integration/`                        | SQLite in-memory con schema completo                                                                                                                           |
| `Integration` (MariaDB) | `tests/Integration/Models/*MariaDbTest.php` | MariaDB real vía trait `RefreshMariaDatabase` — solo para funciones de fecha del motor (`CURDATE()`, `NOW()`, `YEAR()`, `DATE_FORMAT()`) que SQLite no soporta |

```bash
composer test             # todas las suites
composer test:unit        # solo Unit (rápido, ideal pre-commit)
composer test:integration # solo Integration
composer test:coverage    # con reporte de cobertura (requiere PCOV)
composer lint             # comprueba PSR-12 (PHP-CS-Fixer)
composer format           # corrige el estilo
```

## Convenciones de testing

- PHPUnit 11: usar `#[\PHPUnit\Framework\Attributes\DataProvider('method')]` — `@dataProvider` en docblock está deprecado
- Trait `RefreshDatabase`: BD limpia por test via `setUp as setUpDatabase` (trait aliasing — ver `UserRepositoryTest` como referencia)
- Seeders mínimos por test — solo los registros que el test necesita
- No testear Controllers, Middleware, Vistas ni Router
- Al agregar columnas o tablas a `database/schema.sql`, actualizar también `tests/fixtures/schema.sqlite.sql` con las diferencias de sintaxis:

  | MySQL                         | SQLite equivalente |
  | ----------------------------- | ------------------ |
  | `AUTO_INCREMENT`              | `AUTOINCREMENT`    |
  | `DECIMAL(10,2)`               | `NUMERIC`          |
  | `datetime`                    | `TEXT`             |
  | `INT(11)`                     | `INTEGER`          |
  | `ON UPDATE CURRENT_TIMESTAMP` | (omitir)           |
  | `ENGINE=InnoDB CHARSET=`      | (omitir)           |
  | `COLLATE utf8mb4_spanish_ci`  | (omitir)           |

## Análisis estático

`composer lint` comprueba PSR-12 con PHP-CS-Fixer (`.php-cs-fixer.dist.php`, solo reglas no arriesgadas; las librerías copiadas en `public/` quedan fuera) y `composer format` lo corrige. CI falla si un archivo incumple.

`composer analyse` corre PHPStan nivel 1 sobre `app/` (`phpstan.neon`; las constantes del front controller viven en `phpstan-bootstrap.php`). `phpstan-baseline.neon` solo guarda lo deliberado; un error nuevo se corrige. CI lo ejecuta junto con `composer audit` antes de los tests.

## Tests de arquitectura

- `StockWritesAuditTest`: lee el código de `app/` y falla si algo fuera de `Sale`, `SaleReturn`, `Purchase` y
  `StockAdjustment` contiene SQL que escribe `tb_almacen.stock` (`UPDATE … SET stock`, `INSERT … (stock)`, `REPLACE INTO`),
  o si otra clase además de `Product` declara `tb_almacen` como tabla.
- `PostRoutesCsrfAuditTest`: lee `routes/web.php` y los controladores y falla si una ruta POST no llama a `validateCsrfOrFail()`/`validateCsrfOrFailJson()` (exentos: los `check*` de solo lectura, listados en el test).
- `ExportBrandNameAuditTest`: falla si el JavaScript propio (`public/js/core` y `modules`) escribe a mano el nombre del producto en vez de usar `APP_NAME`.
- `ControllerInputAuditTest`: falla si un controlador pasa `input()` directo a `trim()` (usar `postString()`/`getString()`).
- `RoutesAuthOrderTest`: lee `routes/web.php` y falla si algún arreglo de middleware con `can:` no lleva `auth` antes.
- `PdfResponseTest` y `SecurityHeadersTest`: cabeceras del PDF y decisión de `Secure`/HSTS (funciones puras; `X-Forwarded-*` no cuenta).
- `ModelWhitelistTest` y `ModelWhitelistCoverageTest`: la lista blanca de `Model` y que los 18 modelos declaran listas
  cuyas columnas existen en `tests/fixtures/schema.sqlite.sql`. Al añadir un modelo, declara sus listas.

## Tests contra MariaDB real (`RefreshMariaDatabase`)

- `Utf8mb4MariaDbTest` comprueba el juego de caracteres y la colación (`utf8mb4_spanish_ci`) del esquema nuevo, que un
  carácter de 4 bytes se guarda y se lee igual, los abortos de la migración 016 (índice largo, choque de unicidad,
  migraciones previas ausentes) y que migrar desde `tests/fixtures/schema_1.21.1.sql` (el esquema de 1.21.1, aún
  en `utf8`) produce las mismas columnas que `schema.sql` y es reejecutable. Si cambia la versión anterior de
  referencia, regenera ese fixture a partir del `schema.sql` de esa versión.
  Los tests no deben comparar el nombre literal de una colación `utf8`: MariaDB 10.6 y posteriores (el CI usa 10.11) lo informan
  como `utf8mb3`, y MariaDB 10.4 (ya sin cobertura: el XAMPP actual trae 10.11) como `utf8`.

- Solo para casos que dependen de funciones de fecha del motor MySQL/MariaDB (`CURDATE()`, `NOW()`, `YEAR()`,
  `DATE_FORMAT()`, etc.) que SQLite no soporta o soporta con semántica distinta.
- Local: copiar `.env.testing.example` a `.env.testing` y ajustar credenciales; `tests/bootstrap.php` la carga
  automáticamente si existe; también define `APP_NAME`, que en la app sale de `public/index.php`. Sin ese archivo (o si el servidor no responde), el test se salta con
  `markTestSkipped()` en vez de fallar — la suite completa sigue corriendo sin exigir MariaDB instalada.
- El trait recrea la BD de test (`DROP`/`CREATE DATABASE` + `database/schema.sql`) en cada `setUp()`/`tearDown()`
  sobre **una sola BD de nombre fijo** (`DB_TEST_NAME`, p. ej. `sistemadeventas_test`), nunca la de desarrollo: el
  trait falla si el nombre no contiene `test`. Por eso la suite no se ejecuta en paralelo contra la misma BD; una
  corrida interrumpida deja esa BD, que la siguiente recrea.
- **Nunca calcular la fecha límite con `date()`/`strtotime()` de PHP y comparar contra `NOW()`/`CURDATE()` de la
  BD** — el reloj/timezone del proceso PHP y el del servidor MariaDB pueden diferir. Calcular la fecha límite con
  una expresión SQL evaluada por el propio motor (`NOW() - INTERVAL 1 HOUR`, etc.).
- En CI (`tests.yml`), el job `Integración (MariaDB)` levanta un servicio `mariadb:10.11` (root sin contraseña, efímero) y copia
  `.env.testing.example` a `.env.testing`: las credenciales de test no se repiten en el workflow. Si cambias los
  valores por defecto del ejemplo, el servicio del workflow debe seguir aceptándolos.

## Inyección del singleton para tests

`Database::set(PDO $pdo)` sobrescribe el singleton para inyectar SQLite en tests. `Database::reset()` lo limpia. `getInstance()` queda intacto para producción.

**Todo test que resetee el singleton debe dejar SQLite inyectado al terminar** (`Database::set(...)`, nunca solo `Database::reset()`): con `executionOrder="random"`, los tests Unit que hacen `new Model()` y corren después intentan conectar a MySQL. Localmente pasa porque el `.env` apunta a una BD real; en CI no existe y fallan. Para reproducir el escenario de CI, correr `vendor/bin/phpunit --testsuite Unit` sin `.env` ni `.env.testing`.

## CI (`.github/workflows/tests.yml`)

Dos jobs en PHP 8.4 (el mínimo declarado; sin matriz por decisión de costo), en cada push a `master`, cada PR y cada lunes (para detectar avisos de seguridad nuevos):

- **`Calidad y Unit`** (sin BD, ~1 min): `composer validate` (detecta un `composer.lock` desfasado), `composer audit`, `composer lint` (PSR-12), `composer analyse`, `node --check` sobre `public/js/core` y `public/js/modules` (solo sintaxis; las librerías copiadas no se revisan) y `composer test:unit` (~0,6 s, 417 tests). Falla antes de levantar MariaDB.
- **`Integración (MariaDB)`** (`needs: quality`): `composer test:integration` con el servicio `mariadb:10.11`. Son ~620 tests y ~2 min, casi todo por MariaDB; no se filtra por diff ni se paraleliza — el coste real del pipeline es el provisioning del runner, no los tests.
- Separar Unit en un tercer job se descartó: arrancar otro runner (~30 s) costaba más que los 0,6 s de la suite.
- `timeout-minutes` (10 y 15) evita que un servicio colgado consuma minutos.
- **Protección de `master`:** sin force-push ni borrado, y los checks `Calidad y Unit` e `Integración (MariaDB)` son obligatorios; si renombras un job, actualiza la protección (`gh api repos/WorkTeam01/Sistema_de_Ventas_PHP/branches/master/protection`) o las PR quedarán bloqueadas esperando un check que ya no existe.
- `concurrency` con `cancel-in-progress` descarta runs obsoletos cuando llegan pushes seguidos.
- Levanta el servicio `mariadb:10.11` para los tests `*MariaDbTest.php`; el resto corre contra SQLite.
