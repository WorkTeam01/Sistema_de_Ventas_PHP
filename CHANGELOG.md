# Changelog

Todos los cambios relevantes de este proyecto se documentan en este archivo.

El formato está basado en [Keep a Changelog](https://keepachangelog.com/es/1.0.0/)
y este proyecto usa [Versionado Semántico](https://semver.org/lang/es/).

---

## [Unreleased]

### Cambiado

- PHPUnit 11 → 13 (solo desarrollo; no se despliega).

## [1.23.1] - 2027-01-01

Correcciones de acceso denegado, exportaciones y accesibilidad. Sin cambios de esquema ni migraciones.

### Actualización desde 1.23.0

1. Ejecuta `composer install --no-dev` (cambia PHPMailer).
2. Sube `APP_VERSION` a `1.23.1` en `.env` para invalidar la caché de JavaScript.

### Corregido

- Acceso denegado: la respuesta es un 403 en la misma URL, con la página de error y el motivo; antes era una redirección (302) a `/errors/403`, que respondía 200.
- Un usuario cuyo rol no tiene `view_dashboard` ya no cae en «Acceso denegado» al iniciar sesión: entra en su perfil, y «Volver al inicio», el «Inicio» de los breadcrumbs y el logo del menú lo llevan allí; el menú ya no le ofrece «Dashboard».
- Los títulos y pies de las exportaciones (PDF, Excel e impresión) usan `APP_NAME` en vez de «Sistema de Ventas».
- Accesibilidad de las páginas 404 y 500: contraste, región principal, encabezado y elementos decorativos ocultos a los lectores de pantalla.
- Accesibilidad de las pantallas de acceso (login y recuperación de contraseña): región principal y encabezado de primer nivel.
- Contraste del indicador de fortaleza de la contraseña y de los errores de validación en las pantallas de acceso.

### Cambiado

- El archivo de despliegue (`git archive`) ya no incluye la configuración de herramientas de desarrollo (`.claude/`, PHPUnit, PHPStan, `.editorconfig`, ejemplos de entorno de test, entre otros).
- Corregidas en la documentación la descripción del enrutamiento, el árbol de archivos y los escritores de stock.

### Seguridad

- PHPMailer 7.5.0 → 7.5.3: corrige un bucle infinito al codificar cabeceras con juegos de caracteres ISO-2022 (GHSA-p23h-7qxh-jj2j). La aplicación envía en UTF-8.

## [1.23.0] - 2026-12-22

El mínimo de PHP sube a 8.4.1. **Por qué:** PHP 8.2 deja de recibir parches de seguridad el 31-12-2026; 8.3 los recibe hasta el 31-12-2027 y 8.4 hasta el 31-12-2028, así que se salta a 8.4 para no repetir la migración en un año. Sin cambios de esquema ni migraciones.

### Actualización desde 1.22.0

1. El servidor necesita PHP 8.4.1 o superior con la extensión `curl`; con una versión anterior la aplicación no arranca. Actualiza PHP (y el socket de PHP-FPM en Nginx) antes de desplegar y ejecuta `composer install --no-dev`.
2. Sube `APP_VERSION` a `1.23.0` en `.env`. No hay migraciones; las contraseñas guardadas siguen valiendo.

### Cambiado

- El mínimo de PHP pasa de 8.2 a 8.4.1 (`require.php`, `config.platform.php` y CI) y `composer.json` declara `ext-curl`. El job de integración del CI se llama `Integración (MariaDB)`.
- El coste de bcrypt queda fijado en 10 (PHP 8.4 sube el predeterminado a 12), igual que el del hash ficticio con el que el login iguala los tiempos de respuesta.
- El código PHP sigue PSR-12: `composer lint` lo comprueba (también en CI) y `composer format` lo corrige, con PHP-CS-Fixer como dependencia de desarrollo.

### Corregido

- Exportación CSV: una celda con `\"` ya no puede partirse en varias (y colar una fórmula). Los campos que contienen `\` y ningún otro carácter especial dejan de ir entrecomillados, con el mismo valor.
- PHP 8.4: las ventas y productos sin descripción ya no generan avisos de obsolescencia.

## [1.22.0] - 2026-12-16

Todas las tablas pasan a `utf8mb4` con colación `utf8mb4_spanish_ci`: ya se guardan emojis y otros caracteres de 4 bytes en nombres, observaciones y direcciones. Incluye la migración `016_utf8mb4.sql`.

### Actualización desde 1.21.1

1. Haz un respaldo de la base y ejecuta la migración con la app detenida o sin ventas en curso, porque reescribe las tablas: `database/migrations/016_utf8mb4.sql`. Requiere haber aplicado antes la `011` a la `014` (la `015` es de una sola vez y no es requisito). Es reejecutable: una base ya convertida no cambia y una interrumpida retoma lo pendiente.
2. Si aborta, el aviso dice cuántas tablas lo impiden y la primera: `tabla (indice)` es un índice sobre texto que no cabe en el servidor (tabla con formato de fila antiguo; conviértela con `ALTER TABLE <tabla> ROW_FORMAT=DYNAMIC` y reejecuta); `tabla.columna (dup)` son dos valores únicos que pasarían a ser iguales con la colación nueva (corrígelos y reejecuta). Hasta entonces no se toca ninguna tabla.
3. Sube `APP_VERSION` a `1.22.0` en `.env`.

Efectos a tener en cuenta: `ñ` y `n` pasan a distinguirse en las 4 tablas que usaban una colación general (por ejemplo el nombre de un método de pago); los emojis comparan iguales entre sí; revertir a `utf8` solo es seguro si no se guardó ningún carácter de 4 bytes. MariaDB 10.4 y 10.11 verificados; MySQL 8.4 no se ha probado.

### Corregido

- Devoluciones: el formulario emite un token de un solo uso ligado a la sesión y a la venta, y el servidor solo acepta uno que él emitió o que ya pertenece a una devolución de esa venta (el reenvío sigue mostrando la original). Un token inventado o de otra venta se rechaza con un mensaje que pide reabrir el formulario, sin crear nada ni tocar el stock; antes un token de otra venta se informaba como «conflicto de cantidades».

### Cambiado

- Nuevo logotipo de Operta (un recibo cuya ventana es la O): menú, encabezado móvil, login, favicon, icono para iOS, PDF de comprobantes y README. Las fuentes (SVG, PNG, iconos web y guía de uso) pasan de `docs/brand/` a `brand/`, que no se despliega. El menú lateral muestra el nombre del producto en lugar de «Página principal», el login usa el logotipo horizontal (solo con el nombre «Operta»), las páginas 403, 404 y 500 muestran el símbolo el correo de restablecimiento lleva el logotipo incrustado en la cabecera (con los colores de la marca), los reportes en PDF llevan el símbolo sobre el título; en modo oscuro el símbolo se aclara para contrastar con el menú. Se añaden `public/favicon.ico`, `public/img/apple-touch-icon.png` y, en `brand/`, el social preview del repositorio y la miniatura de LinkedIn; los navegadores pueden mostrar el icono anterior hasta recargar sin caché.
- Esquema nuevo (`schema.sql`): las 20 tablas declaran `utf8mb4` y `utf8mb4_spanish_ci`; antes 16 estaban en `utf8` y 4 en `utf8mb4` con una colación general que trataba la `ñ` como `n`.
- Requisitos de motor: README y guía de despliegue pasan de «MySQL 5.7+» a MariaDB 10.4+ (verificado en 10.4 y 10.11); la guía ya no dice que el CI prueba PHP 8.3.
- CI en dos jobs: `Calidad y Unit` (validación de composer, audit, PHPStan, sintaxis de JS con `node --check` y tests unitarios, sin base de datos) e `Integración (PHP 8.2)` (suite de integración con MariaDB, solo si el primero pasa). `master` queda protegida contra force-push y borrado y exige esos checks.
- CI: `composer audit` ignora (con `config.policy`, Composer 2.11+) el aviso de SSRF de `tecnickcom/tcpdf` 6.x (no hay versión corregida en la misma API y los PDF solo cargan el logo local); el motivo queda en `composer.json` y en `AGENTS.md`.
- `composer.json` declara `name`, `description`, `type` y `license` (MIT), así que `composer validate` ya no marca errores; el `content-hash` de `composer.lock` cambia (y `plugin-api-version` pasa a 2.11.0) sin versiones nuevas de paquetes; con un Composer anterior a 2.11, `composer validate` avisa de que el lock no está al día: actualízalo con `composer self-update`.
- Dependencias: `tecnickcom/tcpdf` 6.11.3 → 6.11.4 y `vlucas/phpdotenv` 5.6.3 → 5.8.1 (Dependabot).
- Capturas del README renovadas (dashboard, ventas, almacén y compras) con el nuevo logotipo y los datos de demostración.

### Eliminado

- `public/img/mendocina.jpg`: imagen de ejemplo que ninguna vista usaba.

### Agregado

- Migración `016_utf8mb4.sql`: convierte las tablas y columnas de texto, conserva los datos, los índices y las claves, y se detiene sin tocar nada si falta la `011` a la `014`, si un índice no cabe o si un valor único chocaría con la colación nueva.
- Pruebas contra MariaDB de la conversión, la reejecución, los abortos y el emoji de ida y vuelta, y un fixture con el esquema de 1.21.1.
- `.editorconfig` (UTF-8, LF, 4 espacios; 2 en json, yml y md).
- `SECURITY.md` (reporte privado de vulnerabilidades), plantillas de issue (error y mejora) y de pull request, y sección «Inicio rápido» en el README.

## [1.21.1] - 2026-12-09

Ronda de correcciones, herramientas y guardas. Sin cambios de esquema ni migraciones.

### Actualización desde 1.21.0

No hay migraciones. Tras desplegar el código: `composer install --no-dev` (PHPMailer sube a 7.5.0) y subir `APP_VERSION` a `1.21.1` en `.env`. El PDF de venta cambia de nombre visible a «Comprobante de venta»; el nombre del archivo descargado es el mismo.

### Corregido

- Los campos de texto de Categorías, Clientes, Proveedores, Roles, Permisos y Métodos de pago se leen con `postString()`: un campo enviado como array (`campo[]=x`) ya no responde 500.
- El símbolo del menú lateral ya no marca un borde cuadrado en modo claro: la sombra `elevation-1` (`box-shadow`) se dibujaba sobre el cuadrado de la imagen y no sobre sus esquinas redondeadas; ahora usa `drop-shadow`, que sigue la forma.
- El PDF de venta pasa a llamarse «Comprobante de venta»: se quitan el número de autorización fijo, la marca «ORIGINAL» y la leyenda fiscal, que no corresponden a un producto sin facturación fiscal (el nombre del archivo descargado no cambia).

### Cambiado

- Los KPI del dashboard de ventas (mes actual, mes anterior y hoy) calculan sus límites en PHP y consultan por rango `[inicio, fin)` en lugar de `YEAR()/MONTH()/CURDATE()` o `strftime`: una sola consulta para MySQL y SQLite, y los métodos aceptan una fecha base para probar los bordes (día 1, último día, diciembre→enero).
- `Controller::sessionData()` ya no pasa `pdo` a las vistas, y `public/index.php` deja de definir globales que ninguna vista leía.

### Seguridad

- PHPMailer 7.0.2 → 7.5.0: `composer audit` reportó 8 avisos en versiones anteriores a 7.4.0 (inyección de cabeceras y direcciones, ReDoS en `html2text()`).

### Herramientas

- CI solo en PHP 8.2 (sin matriz), con `composer validate` antes de los tests, ejecución semanal programada y `timeout-minutes: 15`.
- `config.platform.php = 8.2.0` en `composer.json`: las actualizaciones (manuales y de Dependabot) solo resuelven paquetes compatibles con PHP 8.2; Dependabot ignora el salto de major de `tecnickcom/tcpdf` (7.x es un paquete obsoleto que redirige a `tc-lib-pdf`).
- PHPStan 2.4 (nivel 1 sobre `app/`, `composer analyse`) con baseline y paso en CI; `composer audit` en CI; Dependabot semanal para composer y GitHub Actions; `shivammathur/setup-php` fijado por SHA.

### Pruebas

- `PostRoutesCsrfAuditTest`: toda ruta POST debe validar el token CSRF, salvo los ocho `check*` de solo lectura.
- `ControllerInputAuditTest`: prohíbe `trim($this->input(...))` en los controladores.

## [1.21.0] - 2026-12-02

Marca Operta, interruptor de tema, división de assets y encabezado de PDF por `.env`. Sin cambios de esquema ni migraciones.

### Actualización desde 1.20.0

No hay migraciones. Tras desplegar el código: subir `APP_VERSION` a `1.21.0` en `.env`. Opcional: añadir `APP_NAME` y `BUSINESS_ADDRESS`, `BUSINESS_PHONES`, `BUSINESS_CITY` (valores con espacios entre comillas); sin ellas se conservan el nombre y el encabezado anteriores. Se eliminan `ui-components.css` y `control_sidebar.js`: quien tenga el panel de configuración personalizado vuelve al aspecto predeterminado, salvo el modo oscuro, que se migra.

### Agregado

- **Datos de demostración** (`database/seed_demo.php`): carga un minimarket boliviano con 6 meses de historial hasta el día en que se corre (ventas con y sin cliente, pagos mixtos, compras, clientes, proveedores y productos bajo el stock mínimo) y dos usuarios demo. Es idempotente, se limpia con `--clean`, solo toca sus propias filas y se niega a correr con `APP_ENV` de producción o una `APP_URL` que no sea `localhost`. El script no cambia el esquema; ver [docs/guides/desarrollo.md](docs/guides/desarrollo.md).
- **Logotipo de Operta** en `docs/brand/` (SVG con el texto convertido a trazos): símbolo, logotipo horizontal para fondo claro y versión para fondo oscuro. El README lo usa en la cabecera y elige la versión según el tema de GitHub.

### Cambiado

- **Encabezado de la factura y del comprobante de compra configurable** (`BUSINESS_ADDRESS`, `BUSINESS_PHONES`, `BUSINESS_CITY` en `.env`), con `App\Helpers\BusinessInfo`: dirección, teléfonos y ciudad dejan de estar fijos en `InvoicePdf` y `PurchaseReportPdf`. Sin la clave se conserva el texto anterior, así que una instalación existente no cambia; con la clave vacía se omite la línea. Los valores con espacios van entre comillas.
- **Interruptor de tema en la barra superior** en lugar del panel de configuración (`control-sidebar`): un botón sol/luna con `aria-pressed` y `aria-label` alterna el modo oscuro y guarda la preferencia en `app-theme`; la preferencia del panel anterior (`controlSidebarSettings`) se migra una sola vez. Se retiran `control_sidebar.js` y el `<aside>` del pie. El cambio de tema se anima (fundido de fondos, textos y bordes durante 0,35 s, solo mientras dura el cambio y respetando `prefers-reduced-motion`) y el icono del botón gira al pasar de luna a sol. Con el modo oscuro la barra superior y el menú lateral ya no quedan blancos (AdminLTE solo oscurece `.sidebar-dark-*`, y el menú es `.sidebar-light-primary`) y el encabezado `thead-light` de Reportes sigue el tema. Quien había personalizado colores, tamaños de letra, acento, cabecera/pie fijos o el menú contraído pierde esa personalización: el aspecto vuelve al predeterminado (menú fijo y mini, compacto, barra clara). El panel tenía casillas sin nombre accesible y un `confirm()` nativo; ambos desaparecen.
- **Logotipo de Operta dentro de la aplicación**: el menú lateral, el encabezado móvil, el login y la recuperación de contraseña usan el nuevo símbolo (PNG con transparencia, ya no recortado en círculo); la pestaña del navegador y las páginas de error usan un favicon SVG con respaldo PNG; la factura y el comprobante de compra llevan el símbolo a 256 px en lugar del JPG de 64 px. Se eliminan `logo.png`, `logo_2.png` y `Logo.jpg`, y el texto alternativo del encabezado móvil deja de nombrar a otro negocio.
- **Nombre del producto configurable** (`APP_NAME` en `.env`): el menú lateral, el título de la pestaña, el pie de página, el login, los PDF (autor y encabezado de factura y de compras) y el correo de restablecimiento usan ese nombre. `.env.example` trae `Operta`; sin la clave se mantiene «Sistema de Ventas», así que una instalación existente no cambia de marca al actualizar.
- **CSS global dividido** en `components.css`, `a11y-contrast.css`, `dark-mode.css` y `theme-toggle.css` (antes `ui-components.css`, 1033 líneas), cargados en ese orden; el POS de ventas se parte en `sales-create.js`, `sales-client.js` y `sales-payment.js` y su vista en parciales por paso y modal (`views/sales/partials/`). Sin cambios de comportamiento: los estilos computados y el HTML renderizado coinciden con los anteriores.

### Corregido

- README: la cabecera pasa a ser el logotipo con navegación, las características van antes de las capturas, se añade el paso de datos de demostración y se corrigen dos afirmaciones de seguridad desactualizadas (contraseña mínima de 8 caracteres y límite de intentos de login por correo e IP, ajustable por `.env`).
- La marca del menú lateral decía «Pagina principal» sin tilde; ahora dice «Página principal». El README lista los módulos Devoluciones y Métodos de pago.

## [1.20.0] - 2026-11-09

Hardening de cabeceras, caché y escritura de modelos. Sin cambios de esquema ni migraciones.

### Actualización desde 1.19.4

No hay migraciones. Tras desplegar el código: subir `APP_VERSION` a `1.20.0` en `.env`. Opcional: añadir `HSTS_MAX_AGE` (segundos; por defecto 86400). `Secure` en la cookie de sesión y `Strict-Transport-Security` se deciden solo por el esquema de `APP_URL`: con `APP_URL=https://…` se activan; con `http://` no. Las cabeceras `X-Forwarded-*` se ignoran y el proyecto no soporta proxies inversos: detrás de uno, todos los clientes compartirían IP en el límite de intentos de login (`LOGIN_MAX_PER_IP`).

### Añadido

- `App\Helpers\PdfResponse`: las facturas y los reportes PDF se generan en memoria y se envían con `Cache-Control: private, no-store` (sin `Pragma: public` de TCPDF); si la generación falla no queda una respuesta a medias.
- `App\Helpers\SecurityHeaders`: `Strict-Transport-Security: max-age=<HSTS_MAX_AGE>` cuando `APP_URL` es HTTPS, sin `includeSubDomains` ni `preload`; un valor inválido usa el predeterminado.
- Lista blanca de columnas en `Model::create()`/`update()`/`insert()` (`$createColumns`/`$updateColumns`, denegado por defecto) en los 18 modelos: una columna fuera de la lista o con nombre inválido lanza `InvalidArgumentException` antes de preparar la sentencia. `tb_almacen.stock` solo se escribe al crear un producto; `codigo`, `stock` e `id_usuario` no se actualizan.
- `RoutesAuthOrderTest` (toda ruta con `can:` lleva `auth` antes), `ModelWhitelistTest` y `ModelWhitelistCoverageTest`; `StockWritesAuditTest` ampliado (UPDATE, INSERT y REPLACE sobre el stock). La suite pasa de 890 a 1023 tests.

### Cambiado

- `Auth::check()` revalida cuenta, rol y permisos una sola vez por petición (el middleware de permisos ya no repite la consulta).
- `Database` fija la zona horaria de la sesión MySQL desde `APP_TIMEZONE` (desplazamiento `+HH:MM`) y sustituye `PDO::MYSQL_ATTR_INIT_COMMAND` (deprecada en PHP 8.5) por un `SET time_zone` explícito. Si el servidor MySQL tenía otra zona, las filas anteriores se leerán desplazadas.
- Librerías JS dentro de su serie actual: jQuery 3.6.0 → 3.7.1, DataTables 1.11.4 → 1.13.11, Buttons 2.2.2 → 2.4.3, Responsive 2.2.9 → 2.5.1 y JSZip 3.7.1 → 3.10.2. Están copiadas en `public/` sin `?v=`: si el navegador conserva la versión anterior en caché, forzar la recarga.
- **Accesibilidad de Select2 (axe 4.14, claro y con el desplegable abierto, 0 violaciones):** al abrirse, el desplegable recibe `role="region"` y nombre, el campo de búsqueda un `aria-label` («Buscar en <campo>») y el combobox `aria-controls` hacia la lista de resultados (`ComponentUtils._labelSelect2Dropdown`).
- **Menú «Columnas» de DataTables Buttons:** con Buttons 2.4 el ítem activo se marca con ✓ en vez del fondo azul pesado, así que se mantiene como está. Buttons 2.4 declara los desplegables como `role="dialog"` sin nombre: ahora se nombran con el texto del botón que los abre («Reportes», «Columnas»), con 0 violaciones de axe 4.14 en claro y oscuro.
- **Auditoría de accesibilidad de Usuarios, Perfil, Devoluciones y Métodos de pago** (axe 4.14, claro y oscuro, incluidos modales, confirmación de borrado y formularios con errores de validación): `Acción irreversible` en las confirmaciones de borrado de usuarios y productos pasa de `h5` a `h3.h5` (orden de encabezados); los mensajes de validación (`.invalid-feedback`) usan `#ffa3ab` en modo oscuro (el rojo de Bootstrap daba 2.5:1); la opción resaltada de Select2 usa `#0056b3` (con `#007bff` y texto blanco daba 3.97:1).
- La flecha de Select2 en modo oscuro era invisible (el tema le pone el color del fondo del campo): ahora es blanca, también con el desplegable abierto.
- `Product::createProduct`, `StockAdjustment::register` y `ActivityLog::record` relanzan `InvalidArgumentException` en vez de disfrazarla de error interno.

### Pendiente

Ver `docs/roadmap.md` § Siguiente (librerías JS, `utf8mb4`, `select2`, auditorías de accesibilidad).

---

## [1.19.4] - 2026-10-25

Ronda de accesibilidad y hardening de seguridad a partir de la auditoría del 2026-10-17 y de un análisis de solo lectura de los propios cambios. Sin cambios de esquema ni migraciones.

### Actualización desde 1.19.3

No hay migraciones. Tras desplegar el código: subir `APP_VERSION` a `1.19.4` en `.env`, porque cambian CSS y JS compartidos (`ui-components.css`, `ui-components.js`, `datatables-csv-safe.js`).

### Añadido

- `public/js/core/datatables-csv-safe.js`: las exportaciones CSV de DataTables neutralizan las celdas que empiezan por `=`, `+`, `-` o `@` (inyección de fórmulas), con el mismo criterio que `ReportController::csvCell()`; antes aplican el `stripData` de Buttons para no exportar HTML ni entidades.
- `Controller::postString()` / `getString()`: leen un campo como string y devuelven `''` si llega un array.
- `User::isLastSuperadminUser()` y guard en `UserController::update()`: no se puede cambiar el rol del único usuario que concede `is_superadmin`.
- Perfil: cambiar el correo exige la contraseña actual (campo que solo aparece cuando el correo cambia).
- `tests/Integration/Models/UserAccountSafetyTest.php` (6 tests); la suite pasa de 880 a 886.

### Cambiado

- **Accesibilidad (axe-core, claro y oscuro, 0 violaciones):**
  - `/inventory`: las pestañas son navegación, no `tablist`; las tablas con scroll son regiones enfocables (`tabindex`, `role="region"`, `aria-label`).
  - Contrastes: azul de enlace de las tarjetas de `/reports`, `.text-success`, `.text-danger`, `.text-secondary`/`.text-sm`, `.btn-outline-warning`, `.text-muted` en tablas DataTables y botón rojo del 403 en modo oscuro.
  - `/reports`: el encabezado «Top 5 productos» pasa de `h6` a `h3.h6` (orden de encabezados).
- **DataTables Buttons en modo oscuro:** los desplegables «Reportes»/«Columnas» y el aviso de «Copiar» tenían texto blanco sobre fondo blanco; ahora usan el fondo oscuro de AdminLTE. El ítem activo del menú de columnas sube a `#0056b3` (4.5:1) en ambos temas, los ítems del menú llevan `role="menuitem"` y el aviso de copiado sale en español.
- Cambiar el correo (perfil o edición de usuario) invalida un enlace de restablecimiento pendiente; cambiar la contraseña limpia `reset_token` dentro del mismo `UPDATE`.
- Los POST/GET con forma de array (`csrf_token[]`, `token[]`, `fecha_desde[]`, `motivo[]`, `email[]`…) ya no provocan un `TypeError` (500): `Auth::validateCsrfToken()` acepta `mixed` y los controladores leen con `postString()`/`getString()`.
- El CSV de reportes se sirve con `Cache-Control: private, no-store`.
- `display_errors=0` y `log_errors=1` se fijan al inicio de `public/index.php`; `session.use_strict_mode` se declara de forma explícita en `Auth::startSession()`.

### Eliminado

- `POST /profile/check-email` (`UserController::checkProfileEmail()`): revelaba a cualquier usuario autenticado si un correo ya era una cuenta. La unicidad se valida al guardar (`updateProfile()`).

### Pendiente

Ver `docs/roadmap.md` § Siguiente (`no-store` en PDF, CSP/HSTS, librerías JS, `PermissionMiddleware`, `utf8mb4`).

---

## [1.19.3] - 2026-10-17

Reorganización de la documentación y cierre del formato SDD. Sin cambios de código, esquema ni migraciones.

### Actualización desde 1.19.2

No hay migraciones ni cambios de código: no hace falta `composer install`. `APP_VERSION` sube a `1.19.3` en `.env.example`; en `.env` es opcional, porque ningún CSS/JS cambió.

### Añadido

- `docs/schema.md`, `docs/app-flow.md` y `docs/ux-brief.md`: documentos derivados de las specs 001–004 y la constitución con `/sdd:docs` (sdd-toolkit 0.6.1). `schema.md` describe las 20 tablas; `app-flow.md` recoge los recorridos, caminos alternativos, estados de error y pantallas; `ux-brief.md` conserva `TODO: provide` donde ningún artefacto da la respuesta (experiencia de los usuarios, dispositivos, objetivos, marca).
- `docs/guides/`: guías de `arquitectura`, `autenticacion`, `frontend`, `testing` y `desarrollo`, con el contenido que estaba en `AGENTS.md` y `CLAUDE.md`.

### Cambiado

- `AGENTS.md` pasa de 608 a 249 líneas y `CLAUDE.md` de 129 a 20: conservan las reglas operativas y enlazan el detalle en `docs/guides/`. Nueva tabla «Documentación» en `AGENTS.md`.
- `.env.example` declara `APP_VERSION=1.19.3`.
- `docs/despliegue.md` pasa a `docs/guides/despliegue.md` (`docs/screenshots/` no cambia de lugar). `README.md`, `CONTRIBUTING.md`, `PROMPTS.md` y `docs/roadmap.md` apuntan a las rutas nuevas.
- El bloque de tablas de `AGENTS.md` se sustituye por un enlace a `docs/schema.md` más los invariantes que el esquema no deja ver.
- Las `validation.md` de las specs 001–004 usan `## Verdict`, `**Spec fulfilled.**` y `**Date:**`, el formato que el toolkit lee para dar una feature por cerrada.

---

## [1.19.2] - 2026-10-13

Ronda de correcciones y despliegue posterior a la 1.19.1, a partir de una auditoría de solo lectura. Sin cambios de esquema ni migraciones nuevas.

### Actualización desde 1.19.1

No hay migraciones. Tras desplegar el código: `composer install --no-dev` (cambió `composer.lock`) y subir `APP_VERSION` a `1.19.2` en `.env` para que los navegadores recarguen el JS corregido.

### Añadido

- `database/seeder_produccion.sql`: solo el catálogo que la app necesita (3 roles, 27 permisos, permisos por rol y 4 métodos de pago), sin datos demo ni usuarios. `seeder.sql` queda solo para desarrollo.
- `docs/guides/despliegue.md`: guía de despliegue (hosting, docroot en `public/`, Nginx, `.env` de producción, primer administrador, permisos, checklist, backups y actualización).
- `Role::isLastSuperadminRole()` y `Product::withStockBars()`.
- `composer.json` declara `php >=8.2` y las extensiones `fileinfo`, `mbstring` y `pdo_mysql`; el workflow de CI instala `fileinfo`.

### Corregido

- `public/.htaccess` ya no fija `RewriteBase` de XAMPP: las rutas funcionan igual en la raíz de un dominio y en un subdirectorio.
- Reportes: el CSV/Excel neutraliza toda celda que empiece por `=`, `+`, `-`, `@`, tabulación o retorno de carro y no sea numérica (antes dejaba pasar `-1+cmd|...`).
- Reportes: cada bloque de la portada se gatea con su propio permiso (`view_sales_report`, `view_purchases_report`, `view_clients_report`, `view_top_products_report`); el margen se calcula en el controller y solo si ventas y compras cubren el mismo alcance.
- El saludo de bienvenida escapa el nombre del usuario (XSS guardado vía `SweetAlert2`).
- Devoluciones: el motivo se limita a 255 caracteres (servidor y formulario); el detalle de la venta muestra el usuario que registró cada devolución.
- Ventas: borrar una venta que ya no existe es un no-op exitoso; la factura PDF tolera productos sin descripción.
- Clientes, Proveedores y Métodos de pago responden JSON si una clave foránea frena el borrado por una carrera.
- Roles: no se puede quitar `is_superadmin` al único rol que lo otorga.

### Cambiado

- `SaleController::confirmDelete()` pasa a `delete()` (la ruta `GET /sales/delete/{id}` no cambia).
- Cálculos fuera de las vistas: subtotal de los ítems de una devolución (`SaleReturn::findWithDetails()`) y barra de nivel del inventario (`Product::withStockBars()`).
- `/errors/403`: la lectura del mensaje flash pasa de la vista a la ruta, y la vista deja de llamar a `Auth::`.
- README y `AGENTS.md` indican PHP 8.2+; se depuran las lecciones obsoletas de `AGENTS.md`.

## [1.19.1] - 2026-10-09

Ronda de correcciones posterior a la 1.19.0: doble envío en compras e inventario, texto guardado con escape HTML, sesiones tras cambiar la contraseña, zona horaria de la BD y menú lateral.

### Actualización desde 1.19.0

Tras desplegar el código, ejecutar **una sola vez** `database/migrations/015_decodificar_entidades_html.sql`. Si el servidor MySQL no está en la zona de `APP_TIMEZONE`, las filas anteriores conservan la hora del servidor.

### Corregido

- Inventario: el formulario de ajuste de stock lleva un token de un solo uso (`Auth::issueFormToken()`/`consumeFormToken()`); un doble clic o dos pestañas ya no registran el ajuste dos veces.
- Compras: borrar o editar una compra relee la fila bloqueada dentro de la transacción; un doble envío ya no descuenta el stock dos veces y borrar una compra inexistente es un no-op exitoso.
- Clientes, Proveedores, Categorías, Roles, Permisos y Métodos de pago guardaban el texto ya escapado (`O&#039;Brien`, `&amp;amp;` tras cada edición). `Controller::input()` solo hace `trim` y el escape se hace al mostrar. **Ejecutar `database/migrations/015_decodificar_entidades_html.sql` una sola vez tras desplegar.**
- Cambiar o restablecer la contraseña cierra las demás sesiones abiertas de la cuenta.
- La inactividad ya no revoca el dispositivo "recordarme"; el gc de sesiones de PHP respeta `SESSION_LIFETIME`.
- Menú lateral: cada enlace usa su permiso real (antes dependía de proxies de rol) y se añade Devoluciones.
- Reportes: `?export=` solo acepta `pdf|csv|excel` y el CSV neutraliza celdas que empiezan con tabulación o retorno de carro.
- La conexión a la BD fija `time_zone` de la sesión al desplazamiento de `APP_TIMEZONE`: `NOW()`, `CURDATE()` y `fyh_creacion` dejan de depender de la zona del servidor MySQL. **Si el servidor MySQL no está en la zona de `APP_TIMEZONE`, las filas ya guardadas conservan su hora anterior** (ver AGENTS.md § Base de Datos).
- La página 403 inicia la sesión con `Auth::startSession()` (cookie HttpOnly/SameSite/Secure).
- Una excepción sin capturar se registra y responde la página 500.
- Productos: se borra del disco la imagen anterior al reemplazarla o eliminar el producto, si ningún otro producto la usa.

### Cambiado

- La clasificación del stock de la ficha de producto sale de la vista (`Product::stockLevel()`).
- Se quita `fakerphp/faker` de `require-dev` (no se usaba).
- Comentarios con referencias a specs reescritos en términos del dominio; enlaces de comparación del pie del changelog y README al día.

## [1.19.0] - 2026-10-05

Auditoría de seguridad e integridad (spec 004): cierra los 10 hallazgos pendientes de
la auditoría y endurece POS, devoluciones, stock, autenticación y migraciones.

### Actualización desde 1.18.3 (leer antes de desplegar)

Orden obligatorio; el esquema va **antes** que el código (con el código nuevo y sin las
migraciones el sistema no arranca por tablas faltantes):

1. Correr `database/preflight_004.sql` sobre la BD de la instalación
   (`mysql -u USUARIO -p NOMBRE_BD < database/preflight_004.sql`; solo lee). Cero filas
   significa que se puede migrar; si informa `nro_venta` o `nro_compra` repetidos, ventas
   sin líneas o imágenes de más de 255 caracteres, resolverlos a mano primero (las
   migraciones `012` y `014` abortan sin tocar nada ante esos datos).
2. Respaldar la BD.
3. Fuera del horario de ventas, aplicar las migraciones pendientes: `006`–`010` si aún
   no se aplicaron (las `002`, `003` y `006` se reescribieron sin `ADD COLUMN IF NOT
EXISTS`; si ya estaban aplicadas se omiten) y luego `011`–`014`, todas reejecutables.
   Desplegar sin ventas en curso: un carrito abierto queda sin reserva y hay que volver a
   agregar sus ítems.
4. Desplegar el código y subir `APP_VERSION`. Si el servidor no es Apache, replicar la
   regla de `public/uploads/products/.htaccess` (sin ejecución de PHP en ese directorio).

Las migraciones no eliminan tablas, columnas ni filas de negocio; solo quitan la clave
foránea `tb_ventas → tb_carrito` y anulan los tokens de restablecimiento y "recordarme"
anteriores. **Vuelta atrás:** restaurar solo el código; el esquema migrado es compatible
con 1.18.3 (verificado contra una BD migrada, `specs/004-…/evidence/`). Si luego se vuelve a
1.19.0, reejecutar `011` antes de abrir el POS: 1.18.3 no conoce `tb_pos_reservas` y la
migración vuelve a subir la secuencia por encima de las ventas que haya registrado.

Opcionales en `.env` (valores por defecto si faltan): `LOGIN_MAX_PER_EMAIL`,
`LOGIN_MAX_PER_IP`, `LOGIN_WINDOW_MINUTES`, `RESET_TOKEN_MINUTES`,
`RESET_COOLDOWN_MINUTES`, `RESET_MAX_PER_IP_HOUR`, `REMEMBER_LIFETIME`.

### Cambios visibles para los usuarios

- **Ficha de producto**: el stock se muestra como solo lectura y se cambia desde Inventario.
- **Contraseñas**: cambiar la propia desde el perfil exige la contraseña actual; el mínimo
  para contraseñas nuevas pasa de 6 a 8 caracteres (quien ya tiene una de 6 sigue
  entrando).
- **Restablecer contraseña**: el enlace nunca se muestra en pantalla (ni con
  `APP_DEBUG=true`); llega solo por correo y el mensaje es el mismo exista o no el correo.
- **"Recordarme"**: quien lo usaba deberá iniciar sesión una vez más; ahora cada
  dispositivo tiene su propia sesión recordada.
- **Botones por permiso**: Nuevo, Editar y Eliminar se ocultan cuando el rol no tiene el
  permiso correspondiente.
- **Límite de intentos de login**: tras superar los umbrales configurados el acceso se
  bloquea temporalmente. Limitación conocida: quien conozca un correo puede bloquear su
  login durante la ventana; la salida del usuario legítimo es «¿Olvidaste tu contraseña?».

### Seguridad

- **Carrito del POS ajeno (IDOR)**: agregar, quitar, cancelar o cobrar solo es posible
  sobre una reserva abierta del propio usuario (`Controller::forbidden()` en otro caso);
  una venta ya cobrada no admite más cambios.
- **Sesión y CSRF**: la cookie de sesión es `HttpOnly`, `SameSite=Lax` y `Secure` con
  HTTPS (también tras proxy); el token CSRF se regenera al iniciar sesión.
- **Autenticación**: intentos de login y de restablecimiento registrados en BD antes de
  verificar nada, de modo que una ráfaga paralela solo verifica los primeros; mismo mensaje
  para correo inexistente, contraseña incorrecta y bloqueo; el token de restablecimiento
  se guarda como hash SHA-256; cambiar una contraseña cierra todas las sesiones recordadas.
- **Correo de restablecimiento**: se envía después de cerrar la respuesta, para que el
  tiempo no delate si el correo existe; los datos del usuario se escapan en el HTML.
- **Subida de imágenes**: validación del código de error, extensión, tipo MIME real y
  2 MB; `.htaccess` versionado que impide ejecutar PHP en `public/uploads/products/`.
- **Errores**: un fallo de conexión a la BD muestra la página 500 sin datos de conexión;
  los parámetros `{id}` no numéricos responden 404.

### Corregido

- **Doble envío y número de venta duplicado**: cada vendedor reserva su `nro_venta`
  (`tb_pos_reservas`, reemplaza a `Sale::nextNumber()` y a `$_SESSION['pos_nro_venta']`);
  reenviar el mismo cobro (también desde dos pestañas a la vez) devuelve la venta original
  sin tocar stock ni precios.
- **Vuelto mayor al efectivo recibido** y total cero o por encima del máximo de la columna:
  se rechazan; los montos se normalizan en céntimos (`Money`).
- **Devoluciones**: el pendiente suma todas las líneas repetidas de un producto, el monto
  acumulado no supera lo cobrado, el reenvío del formulario no la duplica (token) y dos
  devoluciones simultáneas no exceden lo pendiente.
- **Stock**: los ajustes son relativos y con piso en 0 (ya no pisan ventas concurrentes);
  eliminar o editar una compra cuyo stock ya se vendió se rechaza en vez de dejar stock
  negativo; el alta de producto registra "Stock inicial"; un producto con ajustes o
  devoluciones no se puede eliminar; eliminar una venta con devoluciones se rechaza.
- **Reportes y dashboard**: el reporte de ventas descuenta las devoluciones imputadas al
  período (con fila de períodos anteriores) y el ticket promedio sale del neto; la serie
  de 6 meses ya no se salta febrero desde un día 31.
- **Productos más vendidos sin `?top=`**: la tabla salía vacía (`LIMIT 0`) y PHP emitía un
  aviso; ahora el valor por defecto es 10.
- **Enlaces rotos** a rutas inexistentes (`/categories/create`, `/suppliers/create` y el
  `/dashboard` de devoluciones) y assets de auth y errores sin versionar con `APP_VERSION`.
- **Factura y detalle de venta**: muestran una fila de ajuste por precios históricos solo
  cuando el total pagado difiere de la suma de líneas.

### Cambiado

- Accesibilidad (axe-core en claro y oscuro, incluidas tabs y modales): `aria-label` en los botones de colapsar y en las acciones con icono de Compras y Devoluciones, etiquetas asociadas en los formularios de Compras y Perfil, tabs con `role="presentation"`, títulos de modal y de detalle en orden de encabezados, página 403 con `<main>` y `<h1>`, y contraste de pestañas y `btn-outline-primary` en ambos temas.
- **Esquema** (migraciones `011`–`014`, reejecutables): tabla `tb_pos_reservas`;
  `UNIQUE` en `tb_ventas.nro_venta` y `tb_compras.nro_compra` y fuera la FK invertida
  `tb_ventas → tb_carrito`; tablas `tb_intentos_auth` y `tb_sesiones_recordadas` y columna
  `tb_devoluciones.token_formulario`; `tb_almacen.imagen` a `VARCHAR(255)`. Las columnas
  `login_intentos`, `login_bloqueado_hasta` y `remember_token*` de `tb_usuarios` quedan
  sin uso (se eliminarán en una migración posterior para no romper la vuelta atrás).
- **Compatibilidad con MySQL 8.4**: sin `ADD COLUMN IF NOT EXISTS` ni `TEXT` con valor por
  defecto literal.
- **Registro de actividad** de la edición de compras, clientes, proveedores y productos y
  de la eliminación de productos.
- **Layout**: ya no invoca `Auth::`; `BASE_URL` llega a JavaScript con `json_encode`.
- **Tests y CI**: las claves foráneas están activas en el fixture SQLite; en CI la falta de
  MariaDB hace fallar la suite en vez de saltarla; los umbrales de autenticación se leen de
  `.env` (`AuthSettings`).

### Agregado

- `database/preflight_004.sql` (comprobación previa de solo lectura).
- Tests de actualización desde 1.18.3 (`MigrationsUpgradeMariaDbTest`) y del preflight; la
  suite pasa de 375 a más de 860 tests.
- Skill `code-review` adaptada a este proyecto y documentación (`AGENTS.md`, `CLAUDE.md`)
  sincronizada con el código.

## [1.18.3] - 2026-10-02

### Corregido

- **Escalada a superusuario renombrando permisos**: `PermissionController::update()`
  permitía cambiar la `clave` de un permiso, y los guards anti escalada buscan por la
  clave `is_superadmin`. Con solo `manage_roles` se podía renombrar la fila original y
  darle esa clave a otro permiso ya asignado al propio rol. La `clave` ahora es
  inmutable (`Permission::updateDetails()` solo edita descripción y módulo) y el campo
  queda de solo lectura en el modal de edición.
- **"Mi perfil" bloqueado para roles sin `manage_users`**: la validación remota del
  email apuntaba a `/users/check-email`, que exige `manage_users`; el Vendedor o el
  Comprador recibían un 403 y jquery.validate dejaba el formulario pendiente. Nueva
  ruta `/profile/check-email` (solo `auth`) que excluye siempre al usuario de la
  sesión en vez de fiarse de un id enviado por el cliente.
- **Doble clic en "Registrar devolución"**: el botón no se deshabilitaba al enviar, así
  que dos clics seguidos creaban dos devoluciones parciales válidas (doble reposición de
  stock y venta neta rebajada dos veces). Ahora el envío se bloquea tras el primer clic.
  El símbolo de moneda de la vista previa sale de `APP_CURRENCY_SYMBOL` y no de "Bs.".

## [1.18.2] - 2026-10-01

### Corregido

- **Escalada de privilegios al gestionar usuarios**: `UserController::store()` y
  `update()` aceptaban cualquier rol válido con solo el permiso `manage_users`, de
  modo que un usuario no superusuario podía crear un usuario con rol
  Administrador o cambiarse el rol a sí mismo. Ahora ambos flujos exigen
  `is_superadmin` cuando el rol destino es superusuario o cuando el usuario
  afectado ya lo es (esto último también impide editar o degradar a un
  superusuario).
- **Autootorgamiento de superusuario vía roles**: `RoleController::syncPermisos()`
  no verificaba quién asignaba los permisos — con `manage_roles` bastaba para
  agregar `is_superadmin` al propio rol, y el refresco inmediato de sesión lo
  activaba en la misma petición. Ahora solo un superusuario puede otregar o
  quitar `is_superadmin`, o modificar un rol que ya lo tiene.
- **Sesiones de cuentas eliminadas o degradadas**: `Auth::check()` solo validaba
  el timeout de inactividad, por lo que una cuenta borrada seguía operativa y un
  usuario con el rol cambiado conservaba los permisos antiguos hasta re-login.
  Ahora reconsulta la cuenta por email: si ya no existe cierra la sesión; si el
  rol real difiere del de sesión recarga los permisos. La comparación incluye
  `id_rol` además de `permisos_version` para evitar que la versión coincida de
  forma accidental al cambiar de rol.
- **Compras: recálculo de stock manipulable en el cliente**:
  `PurchaseController::update()` tomaba `old_id_producto` y `old_cantidad` de
  campos ocultos del formulario; alterarlos desde el navegador corrompía el stock
  al calcular el diferencial. Ambos valores provienen ahora del snapshot de BD y
  los campos fueron eliminados del formulario de edición.
- **Reportes sin scoping por usuario**: `purchases`, `top-products` y `clients`
  (y sus tarjetas en el índice de reportes) ignoraban los permisos
  `view_purchases_all` / `view_sales_all` y listaban todos los registros. Ahora
  acotan a los propios, incluida la porción de devoluciones imputada a cada
  reporte, siguiendo el patrón que ya aplicaban `sales` y `salesSummary`.
- **Códigos de producto duplicados al crear**: `Product::nextCode()` calculaba el
  siguiente código como `count() + 1`, de modo que tras borrar productos el alta
  chocaba contra el `UNIQUE` de `tb_almacen.codigo` y devolvía un error 500. Ahora
  parte del sufijo numérico más alto existente.
- **Cuentas que nunca se desbloqueaban**: al vencer el bloqueo de 15 minutos el
  contador `login_intentos` seguía en 5, por lo que el primer fallo posterior
  volvía a bloquear la cuenta. `User::clearExpiredLock()` lo reinicia en cada
  intento de login.
- **Usuarios con rol superusuario eliminables**: `UserController::destroy()` no
  aplicaba el guard anti escalada que ya usaban `store()`/`update()`, así que un
  administrador sin `is_superadmin` podía borrar al superusuario desde `/users`.
- **Reporte de compras filtrado por fecha de registro**: usaba `fyh_creacion`
  (cuando se registró) mientras el dashboard usa `fecha_compra`, de modo que una
  compra con fecha en un mes y registro en otro caía en el mes equivocado. Ahora
  filtra y ordena por `fecha_compra`.
- **Stock y precios negativos en productos**: el formulario aceptaba valores
  negativos de stock y precios. Ahora se rechazan en alta y en edición.
- **Cambios de stock sin rastro en el histórico**: editar el stock desde la ficha
  del producto modificaba `tb_almacen` sin dejar movimiento en `tb_ajustes_stock`.
  Ahora se genera el ajuste correspondiente.
- **Factura PDF con el vendedor equivocado**: mostraba el nombre de quien imprimía
  el comprobante en lugar del vendedor que registró la venta.
- **Exportaciones CSV con montos como texto**: los montos salían con separador de
  miles, así que Excel los importaba como texto y no como número. El CSV usa ahora
  punto decimal sin separador de miles y escapa los prefijos de fórmula (`=`, `+`,
  `@`) que Excel/Sheets interpretarían al abrirlo.
- **Literales en letras mal formados**: salían "VEINTE UN" (hoy "VEINTIUN") en la
  serie 21-29 y "UN MILLON DE CON" en montos redondos de millón.
- **Rangos de fecha parciales descartados en reportes**: si el usuario indicaba
  solo `fecha_desde` o solo `fecha_hasta`, el rango completo se reseteaba al mes
  actual y la fecha elegida se perdía. Ahora la fecha faltante se completa con el
  extremo de su propio mes.
- **Bitácora con fechas de formato inválido**: un valor arbitrario en el filtro de
  actividad producía un rango desde 1970-01-01 o fechas no comparables. El filtro
  ahora exige el formato `Y-m-d`.

### Añadido

- Tests de scoping de reportes por usuario (`ReportScopingTest`) y de
  revalidación de sesión contra BD (`AuthCheckTest`).
- Tests de regresión de la ronda de auditoría: códigos de producto tras
  borrados, desbloqueo de cuentas, filtro de compras por `fecha_compra`,
  literales en letras y filtros de fecha parciales.

## [1.18.1] - 2026-09-24

### Corregido

- **IDOR en eliminación de ventas**: `SaleController::destroy()` no re-verificaba
  la propiedad de la venta — un vendedor con `manage_sales` podía eliminar por
  POST directo a `/sales/delete` una venta registrada por otro usuario. Ahora
  aplica el mismo guard `view_sales_all` + `id_usuario` que `show()`/`invoice()`
  y responde 403.

### Cambiado

- **Ventas sin cliente ("Consumidor final")**:
  - `tb_ventas.id_cliente` pasa a nullable (migración `009`, idempotente); las
    ventas sin cliente se registran con `NULL`.
  - `Sale::allWithDetails()`, `findWithDetails()` y `latest()` usan `LEFT JOIN`
    para incluir ventas sin cliente.
  - El wizard POS permite avanzar y finalizar la venta sin seleccionar cliente;
    el resumen lateral muestra "Consumidor final".
  - Fallback "Consumidor final"/"—" en listado de ventas, detalle, confirmación
    de eliminación, dashboard, factura PDF (`InvoicePdf`), export de reportes y
    activity log.
  - **Paso de migración requerido:** ejecutar
    `database/migrations/009_ventas_sin_cliente.sql` sobre BDs existentes.
- **Forma de pago: selector único / mixto en el paso Cobro**:
  - Toggle "Pago único | Pago mixto" (estilo AdminLTE). En **único** se elige un
    solo método con monto (prefill = total, editable para exceso en efectivo). En
    **mixto** se agregan filas dinámicas desde un `<template>` (método + monto +
    eliminar), sin permitir un método duplicado en la misma venta.
  - Se mantienen las reglas de dinero existentes: suma ≥ total, exceso solo con
    efectivo = vuelto, sin persistir el vuelto. La restricción "único" aplica
    en la UI; el backend sigue modo-agnóstico (merge de métodos como respaldo).
  - La preferencia de modo y montos sobreviven recargas vía `sessionStorage`
    (`pos_forma_pago`), igual que la selección de cliente.
  - Se eliminan los campos `referencia`/`detalle` de `tb_pagos` y de todo el
    flujo de cobro (migración `010`): un POS estándar no captura referencias de
    pago en caja; la línea de pago queda como método + monto. El desglose en el
    detalle y el PDF muestra solo método + monto (+ vuelto si correspondió).
  - **Paso de migración requerido:** ejecutar
    `database/migrations/010_quitar_referencia_detalle_pagos.sql` sobre BDs
    existentes (junto a la `009`).

## [1.18.0] - 2026-09-23

### Cambiado

- **Formas de pago + pago mixto** (spec 003):
  - Nuevas tablas `tb_metodos_pago` (catálogo configurable con tipo
    `efectivo`/`no_efectivo` y flag `activo`) y `tb_pagos` (una línea por
    método por venta, UNIQUE venta+método, FK CASCADE sobre la venta).
  - Nuevo permiso `manage_payment_methods` para gestionar el catálogo desde
    `/payment-methods` (CRUD modal+AJAX, gate en sidebar y rutas).
  - Paso **Cobro** del wizard POS: una fila por método activo, validación
    server-side de suma ≥ total, rechazo de exceso sin efectivo, **vuelto**
    derivado (no persistido) y desglose en el detalle de la venta y en la
    factura PDF; estado vacío "—" para ventas históricas sin líneas de pago.
  - `Sale::storeWithStock()` ahora recibe `$payments` y retorna
    `['ok','id_venta','vuelto','error','faltante']`; `findWithDetails()`
    adjunta `payments` y `vuelto`.
  - Backfill idempotente opcional en la migración 008 (línea `Efectivo` =
    total para ventas sin pagos).
  - **Paso de migración requerido:** ejecutar
    `database/migrations/008_formas_de_pago.sql` sobre BDs existentes
    (idempotente; se puede correr más de una vez sin duplicar tablas,
    métodos, permisos ni líneas de pago).

## [1.17.0] - 2026-09-18

### Cambiado

- **Devoluciones de ventas** (spec 001):
  - Nuevas tablas `tb_devoluciones` y `tb_devolucion_items`, con cantidades
    parciales acumulativas, precio histórico por línea, reingreso atómico de
    stock y trazabilidad en `tb_activity_log` como `sale_return`.
  - Nuevo permiso `manage_returns` para registrar devoluciones; el listado y
    detalle reutilizan `view_sales` y respetan el scoping por vendedor.
  - Dashboard y reportes descuentan las devoluciones imputadas al período de
    sus agregaciones de venta neta; el listado de ventas identifica las ventas
    con devoluciones sin alterar el total original de la factura.
  - **Paso de migración requerido:** ejecutar
    `database/migrations/007_devoluciones.sql` sobre BDs existentes.

- **Precio histórico por línea de venta** (spec 002):
  - Nueva columna `tb_carrito.precio_unitario DECIMAL(10,2) DEFAULT NULL` — almacena el precio de venta
    vigente al momento de finalizar la venta (`Sale::storeWithStock`). `NULL` = carrito aún no finalizado.
  - `Sale::storeWithStock` ahora calcula `total_pagado` como `SUM(cantidad * precio_unitario)` en vez de
    multiplicar por el precio actual del catálogo.
  - `Sale::findWithDetails`, `CartItem::getByNroVenta`, `Product::getTopSelling` y `Report::topProducts`
    usan `COALESCE(car.precio_unitario, al.precio_venta)` — carrito en curso ve catálogo actual, venta
    registrada ve el precio congelado.
  - **Paso de migración requerido**: ejecutar `database/migrations/006_carrito_precio_unitario.sql` sobre
    BDs existentes. La migración es idempotente y backfillea líneas de ventas ya finalizadas con el precio
    de catálogo actual del producto.

- Adopción de Spec-Driven Development (plugin `sdd-toolkit`). Solo documentación,
  sin cambios de código:
  - `AGENT.md` → `AGENTS.md` (fuente única de convenciones/arquitectura/setup);
    nueva sección "Planificación de features (SDD)" con la regla de cuándo una
    feature lleva spec y cuándo no.
  - `CLAUDE.md` reducido a `@AGENTS.md` + arranque local de Claude Code (se
    eliminó la duplicación de testing y la tabla de referencia).
  - Nuevos `docs/constitution.md` (10 principios derivados de las reglas ya
    vigentes) y `docs/roadmap.md` (histórico enlazado a este changelog +
    siguiente feature: devoluciones de ventas).
  - `.gitattributes` con `export-ignore` para `docs/`, `specs/`, `tests/`, etc.
  - Barrido de referencias `AGENT.md` → `AGENTS.md` en README, CONTRIBUTING y PROMPTS.

## [1.16.6] - 2026-09-07

### Cambiado

- CI (`tests.yml`): `actions/checkout@v4 → @v7` y `actions/cache@v4 → @v6`. Ambas versiones nuevas corren sobre
  el runtime Node 24 (GitHub ya marcaba Node 20 como deprecado); sin cambios de sintaxis para el uso actual
  (checkout básico, caché de Composer). `shivammathur/setup-php@v2` se mantiene (v2 sigue siendo el major
  vigente).

### Corregido

- Contraste WCAG AA en badges, alerts y botones contextuales (`ui-components.css`), verificado con axe-core en
  ambos temas sobre 6 vistas reales:
  - `.badge-success` (3.13:1) y `.badge-info` (3.04:1) fallaban en **ambos** temas — se oscurecen sin condicionar
    el tema (mismo patrón que `.badge-primary`) a los tonos que AdminLTE ya usa para `a.badge-*:hover` (≥5:1).
  - `.alert-success`, `.alert-info` y `.btn-info` también fallaban en ambos temas (AdminLTE los repinta con fondo
    sólido y texto blanco: light 3.0-3.1:1, dark 2.4-3.2:1) — se fija un verde/azul con blanco ≥5:1, con selector
    de doble clase para ganarle en especificidad al tema `select2-bootstrap4` que carga después.
  - Select2 en modo oscuro: el valor seleccionado (`#495057` sobre `#343a40`, 1.4:1) y el placeholder quedaban
    ilegibles porque el tema bootstrap4 carga después de `ui-components.css` — se sube la especificidad del
    override dark (`.select2-selection--single/--multiple`) para forzar texto blanco / gris AA.
  - `.alert-warning` y `.btn-warning` (texto oscuro sobre naranja, 6.38:1) ya cumplían — no se tocan.
  - Cabeceras de modal `.modal-header.bg-primary` (3.97:1), `.bg-success` (3.13:1) y `.bg-info` (3.04:1) con
    título/`×` blancos fallaban en ambos temas en categorías, clientes, inventario, proveedores, permisos y
    roles — override global (`!important`, porque las utilidades `.bg-*` de AdminLTE lo llevan) a los mismos
    tonos del resto del archivo, blanco ≥5:1. El módulo Ventas ya lo tenía resuelto con selectores `#modal-*`.

## [1.16.5] - 2026-08-28

### Agregado

- Cache-busting de assets propios: `layouts/header.php` y `layouts/footer.php` anexan `?v=<APP_VERSION>` a
  `ui-components.css`, `sweetalert-utils.js`, `password-toggle.js`, `control_sidebar.js`, `ui-components.js` y a
  cada entrada de `$pageStyles` / `$pageScripts`. Al subir `APP_VERSION` en `.env` el navegador vuelve a pedir el
  CSS/JS en vez de servir la copia vieja de caché (resuelve el gotcha de auditorías a11y previas donde un fix de
  CSS no se reflejaba).

### Cambiado

- CI (`tests.yml`) simplificado: los jobs `scope`/`unit`/`integration` se fusionan en un único job `test`
  (matrix PHP 8.2/8.3) que corre `phpunit` completo en cada push y PR. La suite entera tarda ~2 s, así que el
  job previo `scope` (checkout de historia completa + `git diff` para filtrar) y `paratest --processes 4`
  (medido más lento que la ejecución en serie) costaban más de lo que ahorraban. De 5 slots de runner por PR a 2.

### Corregido

- Auditoría de accesibilidad/UX del módulo Ventas (crear, detalle, anulación): contraste WCAG AA en las tabs del
  wizard, la barra de progreso `bg-primary`, el badge "Paso N de 3", las cabeceras y botones de los modales de
  búsqueda de cliente/producto, y el texto muted del estado vacío del carrito y de las filas zebra en detalle;
  orden de encabezados (`<h5>` decorativos → `<h2 class="h5">`); `<th>` de imagen con `<span class="sr-only">`;
  `aria-live="polite"` en el panel de cliente; `inputmode="decimal"` en el campo de pago; área táctil de 44 px
  (WCAG 2.5.5) en los botones sueltos del wizard y del header de la card de detalle.
- Contraste WCAG AA en modo oscuro (global, `ui-components.css`): `.btn-success`, `.btn-danger`, `.alert-danger`,
  `.text-primary` y `.text-info` que AdminLTE dark repinta con paleta contextual de bajo contraste — se fija un
  tono aclarado validado ≥4.5:1 sobre los fondos oscuros reales, cada override con su contraparte `body.dark-mode`.

### Eliminado

- Dependencia `brianium/paratest` y sus 8 paquetes transitivos.
- Generación de cobertura y subida de artifact en CI (nadie los consumía; `composer test:coverage` sigue local).

## [1.16.4] - 2026-08-23

### Agregado

- Suite de tests de integración contra MariaDB real (`tests/Concerns/RefreshMariaDatabase`) para casos que dependen
  de funciones de fecha del motor (`CURDATE()`, `NOW()`, `YEAR()`, `DATE_FORMAT()`) no soportadas por SQLite
  in-memory: `ClientRepositoryMariaDbTest`, `PurchaseRepositoryMariaDbTest`, `SaleRepositoryMariaDbTest`,
  `UserRepositoryMariaDbTest`. Se salta automáticamente en local si `.env.testing` no está configurado.
- CI (`tests.yml`) rediseñado: job `unit` (siempre) separado de `integration` (`paratest --processes 4`, scopeado
  por diff, con servicio `mariadb:10.11` para la suite anterior); `permissions`/`concurrency` agregados al workflow.

### Corregido

- Auditoría de accesibilidad/UX del módulo Clientes (listado, crear, editar): 5 elementos de contraste insuficiente
  (WCAG AA) corregidos de forma global — nombre de usuario del navbar, enlaces del breadcrumb, `.btn-primary` y
  paginación de DataTables — reemplazando el azul `#007bff` de Bootstrap por `#0056b3` en toda la app,
  consistente con el criterio ya usado en el ítem activo del sidebar.
- Orden de encabezados corregido en las 29 vistas que usan tarjetas de AdminLTE: `<h3 class="card-title">` pasa a
  `<h2>` para no saltar de `h1` a `h3` (59 ocurrencias).
- `aria-label` único en los dos landmarks `<nav>` compartidos (barra superior y menú lateral), antes
  indistinguibles para lectores de pantalla.

## [1.16.3] - 2026-08-17

### Corregido

- Auditoría de accesibilidad/UX de los módulos Registro de actividad, Categorías, Clientes, Inventario, Permisos,
  Roles y Proveedores: `aria-label`/`<span class="sr-only">` en botones icon-only (acciones de tabla y colapso de
  tarjetas), botón de cierre del modal de ajuste de inventario, y atributo `required` en los campos obligatorios de
  los formularios de creación/edición que solo validaban por JS/backend.

## [1.16.2] - 2026-08-15

### Corregido

- Auditoría de accesibilidad/UX del módulo Compras (listado, crear, editar, detalle): moneda hardcodeada
  reemplazada por `APP_CURRENCY_SYMBOL`, resumen en tiempo real poblado al cargar la página, `aria-label` en
  botones icon-only y limpieza de una clase CSS sin efecto.
- Foco de teclado visible y contraste AA en los botones "Ver perfil"/"Cerrar sesión" del menú de usuario del
  navbar, reseteados por AdminLTE.

## [1.16.1] - 2026-08-14

### Corregido

- Auditoría de accesibilidad/UX del módulo Productos (listado, crear, editar, eliminar, detalle): `<label for>`
  enlazados a sus inputs, `aria-label` en botones icon-only, imagen de fallback SVG cuando la imagen del producto
  no carga.
- Selector de fecha accesible y reutilizable: el `onclick` inline de todos los filtros de fecha (activity-log,
  inventario, reportes, compras) se reemplazó por un botón real, operable con teclado/lector de pantalla, con su
  listener delegado en `ui-components.js`.
- Lógica de validación y cálculo de margen de precios de `products/create` y `products/edit` extraída a un módulo
  compartido (`ProductFormShared`), eliminando ~100 líneas duplicadas.
- `products-index.js` retira el placeholder de carga una vez que DataTables termina de inicializar la tabla.

### Eliminado

- CSS duplicado del módulo Productos: su única regla (touch target en móvil) ya existía, con mejor criterio, en la
  regla global de `ui-components.css`.

## [1.16.0] - 2026-08-09

### Cambiado

- `DashboardController` arma los KPIs y widgets según los permisos reales del usuario en vez de comparar el nombre
  del rol hardcodeado. Un rol nuevo con cualquier combinación de permisos ve automáticamente los widgets
  correspondientes, sin tocar código.
- Nuevo permiso `view_purchases_all` (análogo a `view_sales_all`), sembrado solo para Administrador. Sin él, cada
  usuario ve solo sus propias ventas/compras en el dashboard y en los listados.
- `SaleController::index()` y `PurchaseController::index()` filtran por usuario salvo que tenga
  `view_sales_all`/`view_purchases_all` — antes listaban todos los registros del sistema sin importar el permiso.
- Permiso de reportes retirado del rol Vendedor: queda exclusivo de Administrador.

### Seguridad

- **IDOR en compras:** `PurchaseController` no chequeaba dueño — cualquier usuario con `manage_purchases` podía
  ver, editar o eliminar compras de otro usuario por URL directa. Ahora bloquea si la compra no es del usuario y
  no tiene `view_purchases_all`, replicando el chequeo que ya existía en `SaleController`.
- Nuevo helper `Controller::forbidden()` para unificar la respuesta 403 de los chequeos de dueño con la de rutas
  sin permiso.

### Corregido

- El título del gráfico de ventas/compras del dashboard estaba hardcodeado a "Ventas": un usuario que solo ve
  compras veía el gráfico mal rotulado. Ahora se arma dinámicamente según los datasets reales.
- La sección "Reportes" del sidebar se mostraba a cualquier Vendedor sin importar sus permisos reales, aunque la
  ruta sí estaba protegida (caía en 403 al hacer clic). Ahora cada enlace se gatea con su propio permiso.

---

## [1.15.0] - 2026-08-02

### Añadido

- Moneda configurable vía `APP_CURRENCY_SYMBOL` en `.env`, disponible globalmente. Reemplaza ~25 ocurrencias
  hardcodeadas en controllers, PDFs y vistas.
- `Sale::withSubtotals()` — agrega el subtotal a cada ítem del carrito/venta para consumo directo en vistas.

### Accesibilidad

- Fix global de aria-hidden en modales Bootstrap 4: se quita el foco antes de que Bootstrap oculte el modal,
  eliminando el warning de accesibilidad en todos los módulos.
- Header/sidebar globales: `aria-label` en los botones icon-only de la navbar, `role="menu"` inválido eliminado
  del sidebar, contraste del texto de marca en móvil subido a WCAG AA.
- Auditoría completa del módulo de ventas/POS (labels, ARIA en modales y tabs, `aria-label` en botones icon-only,
  breadcrumb, `aria-live` en progress bar, `loading="lazy"` en imágenes).
- Área táctil mínima de 44×44px para botones icon-only en tablas, aplicada globalmente — beneficia a todos los
  módulos con tablas de acciones, no solo ventas.

### Corregido

- Lógica de negocio movida fuera de las vistas de ventas y reportes de clientes: calculaban totales/subtotales
  directamente en la vista; ahora se resuelven en el modelo/controller y la vista solo formatea.

### Modificado

- CSS del módulo de ventas eliminado — su única regla (touch target) se consolidó en el CSS global para aplicar a
  toda la app.

---

## [1.14.3] - 2026-07-29

### Accesibilidad

- `aria-hidden="true"` en todos los iconos decorativos (Font Awesome) de las vistas de login, forgot-password y
  reset-password, para que los lectores de pantalla dejen de anunciarlos como contenido.
- Atributos nativos `required`/`aria-required="true"` en los inputs de los formularios de auth, como red de
  seguridad si la validación de jQuery Validate no llega a cargar.
- Colores del indicador de fortaleza de contraseña (`reset-password.js`) movidos de estilos inline a tokens CSS
  (`--strength-weak/fair/good/strong`) con variante dark; el tono "fair" en modo claro se ajustó para cumplir
  contraste 4.5:1 como texto.

### Corregido

- El aviso "la solicitud está tardando más de lo esperado" en los formularios de auth ya no aparece cuando el
  envío en realidad tuvo éxito y la página está navegando: `AuthFormUtils.handleSubmit` cancela el aviso al
  detectar `pagehide`/`beforeunload`.
- Copy del mismo aviso actualizado con una acción concreta ("presiona el botón para reintentar") en vez de un
  texto solo informativo.
- El botón de cambio de tema (`theme-toggle-btn`) ya no se superpone al contenido en viewports ≤360px.

### Modificado

- Configuración de jQuery Validate (placement de errores, highlight/unhighlight, foco en error) centralizada en
  `public/js/core/auth-form-utils.js` (`AuthFormUtils`), eliminando la duplicación entre `login.js`,
  `forgot-password.js` y `reset-password.js`.

---

## [1.14.2] - 2026-07-18

### Seguridad

- `Auth::isHttps()` detecta HTTPS también detrás de un proxy reverso (`X-Forwarded-Proto`), evitando que la cookie
  `remember_token` pierda el flag `secure` en despliegues con TLS-terminating proxy.
- Cabeceras de seguridad globales en `public/index.php`: `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`,
  `Referrer-Policy: strict-origin-when-cross-origin`.
- `escapeHtml()` en `sweetalert-utils.js` para sanear cualquier texto dinámico interpolado en opciones `html` de
  SweetAlert2.

### Modificado

- Eliminados todos los `Swal.fire(...)` inline y handlers `onclick` en vistas (productos, ventas, usuarios,
  clientes, proveedores, login, reset-password, 403): reemplazados por `AlertUtils`/`ToastUtils` centralizados en
  `sweetalert-utils.js`, con nuevos helpers `confirmDeleteItem` y `blockedDelete`.
- Vistas de eliminación de productos, ventas y usuarios ahora cargan su lógica de confirmación desde scripts de
  página dedicados (`products-delete.js`, `sales-delete.js`, `users-delete.js`) vía `pageScripts`, en vez de script
  inline.

---

## [1.14.1] - 2026-07-09

### Agregado

- Auditoría completa del módulo de audit log: creación/actualización de roles y permisos, login exitoso/fallido y
  logout, creación de usuarios, exportación de reportes, creación de ventas/compras/clientes/proveedores/productos,
  y creación/actualización de categorías — cierra el backlog de cobertura de `ActivityLog`.
- KPIs (info-box) en el listado de auditoría: total de eventos, usuarios distintos activos, eliminaciones y cambios
  sensibles, calculados por agregación SQL sobre el rango filtrado.

### Corregido

- `Cache-Control: no-store` en el listado y detalle de auditoría para evitar que datos sensibles queden cacheados.

---

## [1.14.0] - 2026-07-08

### Agregado

- Módulo de gestión de permisos con UI: CRUD de catálogo de permisos y pantalla de asignación de permisos por rol,
  completando el RBAC granular de v1.13.0 (antes solo se poblaba desde el seeder SQL).
- Recarga automática de permisos por sesión sin re-login cuando un admin modifica los permisos de un rol.

---

## [1.13.0] - 2026-06-27

### Agregado

- Sistema RBAC granular: permisos a nivel de acción (`can:permiso`) desacoplados del rol hardcodeado, con caché en
  sesión y middleware dedicado.

### Modificado

- Todas las rutas y controladores migrados de chequeos por rol (`admin`/`seller`) a permisos granulares.

### Eliminado

- Middlewares `AdminMiddleware` y `SellerMiddleware`, reemplazados por `PermissionMiddleware`.

---

## [1.12.3] - 2026-06-16

### Corregido

- Bug: dos vendedores abriendo el POS al mismo tiempo podían recibir el mismo número de venta y perder el carrito
  del otro. Corregido considerando carritos en construcción al calcular el siguiente número.

---

## [1.12.2] - 2026-06-11

### Corregido

- Falta de protección CSRF en creación/edición de roles.
- Mensajes de error de sesión expirada poco claros para el usuario final.

---

## [1.12.1] - 2026-06-10

### Corregido

- 8 vulnerabilidades de integridad en compras/ventas/usuarios: manipulación de stock vía POST, números de
  comprobante duplicados, stock negativo, totales de venta alterables por el cliente, eliminación de usuarios sin
  validación server-side, contraseñas sin longitud mínima, colisión de nombres de imágenes subidas, N+1 queries en
  autenticación.
- Vendedores ya no ven ventas de otros usuarios en reportes.

### Agregado

- Columna `id_usuario` en ventas para habilitar el scope por vendedor en reportes.

---

## [1.12.0] - 2026-06-09

### Agregado

- Módulo de Reportes (ventas, compras, top productos, clientes) con filtros de fecha, resumen del mes y
  exportación a PDF/CSV/Excel. Datos siempre acotados al scope del usuario en sesión.

---

## [1.11.0] - 2026-06-05

### Agregado

- Dashboard: fila de KPIs financieros colapsable para Administrador (utilidad bruta del mes, clientes nuevos) y
  gráfico doughnut de top 5 productos históricos.

### Seguridad

- Escapado reforzado de datos embebidos en `<script>` del dashboard para prevenir XSS.

---

## [1.10.0] - 2026-06-03

### Agregado

- Módulo de inventario completo: control de stock con alertas de stock bajo y registro de ajustes manuales
  (entrada/salida) con auditoría, solo para Administrador.

---

## [1.9.0] - 2026-05-23

### Agregado

- Módulo de auditoría: registro de operaciones sensibles (cambios de precio, rol, eliminaciones) con filtros de
  fecha, listado paginado y vista de detalle por evento, solo para Administrador.

---

## [1.8.0] - 2026-05-22

### Agregado

- Rate limiting en login: bloqueo de cuenta 15 minutos tras 5 intentos fallidos consecutivos.

### Corregido

- Carritos huérfanos del POS (sesiones abandonadas) se purgan correctamente al iniciar una nueva venta sin afectar
  al vendedor activo.
- Cancelar una venta ya no disparaba la validación del formulario de cliente.

---

## [1.7.0] - 2026-05-04

### Agregado

- Suite de tests PHPUnit (Unit + Integration con SQLite in-memory), CI en GitHub Actions y documentación de
  convenciones de testing en CLAUDE.md.

---

## [1.6.3] - 2026-04-30

### Agregado

- Opción "Recordarme" en login: auto-login persistente vía cookie segura con rotación de token, y expiración de
  sesión por inactividad configurable.

---

## [1.6.2] - 2026-04-29

### Refactorizado

- Reorganización de assets estáticos: vendors (AdminLTE, jQuery, plugins) movidos a subdirectorios `lib/`/`plugins/`
  explícitos en `public/css/` y `public/js/`.

---

## [1.6.1] - 2026-04-28

### Corregido

- Bug: el gráfico de compras del dashboard usaba la fecha de inserción del registro en vez de la fecha real de la
  compra, acumulando todo en el mes actual.

### Modificado

- Sidebar reescrito con detección automática de la ruta activa.

---

## [1.6.0] - 2026-04-11

### Agregado

- POS: creación de cliente inline sin salir del wizard de venta, con persistencia del cliente seleccionado ante
  recargas de página.

### Corregido

- Bug: el cálculo de cambio en el POS dejaba de funcionar por un error de JS que detenía la ejecución del script.

---

## [1.5.0] - 2026-04-10

### Agregado

- Flujo completo de restablecimiento de contraseña por email (SMTP vía PHPMailer), con modo desarrollo que muestra
  el link en pantalla.

---

## [1.4.1] - 2026-04-10

### Modificado

- Vistas de detalle de productos, compras y ventas rediseñadas con layout de dos columnas (imagen + métricas).
- Modales de proveedores extraídos a un partial reutilizable, con botón de ver detalle.

---

## [1.4.0] - 2026-04-09

### Modificado

- Refactor "fat model": lógica de validación, normalización de datos y generación de PDF (facturas, comprobantes de
  compra) movida de los controladores a los modelos y helpers dedicados.

### Eliminado

- Vista y ruta de detalle de usuario, redundante con el listado.

---

## [1.3.5] - 2026-04-07

### Agregado

- Página de perfil propio para todos los roles: edición de datos y cambio de contraseña.

---

## [1.3.4] - 2026-04-06

### Refactorizado

- POS rediseñado como wizard de 3 pasos (Cliente → Carrito → Pago) con barra de progreso y validación entre pasos.

---

## [1.3.3] - 2026-04-06

### Refactorizado

- Formularios de compras (crear/editar) rediseñados con panel lateral de resumen en tiempo real.

---

## [1.3.2] - 2026-04-06

### Refactorizado

- Formularios de productos (crear/editar) rediseñados con panel lateral de resumen y cálculo de margen en tiempo
  real.

---

## [1.3.1] - 2026-04-05

### Corregido

- Bug: el sidebar no se cerraba al tocar fuera en vista móvil por un `div` de overlay duplicado que impedía a
  AdminLTE inicializar su propio handler.

### Refactorizado

- Lógica de presentación del dashboard movida de la vista al controlador.

---

## [1.3.0] - 2026-04-04

### Agregado

- Dashboard rediseñado: KPIs por rol con variación vs. mes anterior y gráfico de barras de ventas/compras de los
  últimos 6 meses.

---

## [1.2.6] - 2026-04-04

### Refactorizado

- Módulo de clientes migrado al patrón modal + AJAX (sin páginas separadas de crear/editar), con validación de
  duplicados en tiempo real.

---

## [1.2.5] - 2026-04-04

### Refactorizado

- JS del módulo de ventas (incluido el POS) extraído de bloques inline a archivos dedicados y estandarizado con el
  resto del proyecto.

---

## [1.2.4] - 2026-04-04

### Refactorizado

- JS del módulo de compras extraído a archivos dedicados con validación jQuery Validate y DataTable estandarizado.

---

## [1.2.3] - 2026-04-04

### Cambiado

- DataTables de usuarios y productos estandarizados (exportación PDF/Excel con formato consistente en todo el
  sistema).

---

## [1.2.2] - 2026-04-04

### Cambiado

- Módulo de proveedores migrado al patrón modal + AJAX con validación de nombre único en tiempo real.

---

## [1.2.1] - 2026-04-03

### Agregado

- Sistema de assets por vista (`pageStyles`/`pageScripts`) para cargar CSS/JS específico de cada módulo sin tocar el
  layout global.
- Flujo de eliminación de productos con pre-verificación de referencias antes de confirmar.

---

## [1.2.0] - 2026-04-03

### Agregado

- Primera release lista para contribuciones externas: `CONTRIBUTING.md`, licencia MIT, skills de Claude Code para
  code review y commits.

---

## [1.1.8] - 2026-04-03

### Cambiado

- Módulo de categorías migrado al patrón modal + AJAX.

---

## [1.1.7] - 2026-04-02

### Cambiado

- Módulo de roles migrado al patrón modal + AJAX.

---

## [1.1.6] - 2026-04-02

### Cambiado

- Carga de plugins de frontend (DataTables, Select2, jQuery Validate) ahora es opcional por vista en vez de global,
  reduciendo peso de página.

---

## [1.1.5] - 2026-04-01

### Cambiado

- Directorio `views/layout/` renombrado a `views/layouts/` (convención plural); sidebar extraído a partial propio.

---

## [1.1.4] - 2026-04-01

### Agregado

- Validación de email único en tiempo real y vista previa en vivo en los formularios de usuarios.

---

## [1.1.3] - 2026-03-31

### Agregado

- Validación jQuery Validate y verificación de referencias antes de eliminar en el módulo de usuarios.

### Corregido

- Variable indefinida y escape incorrecto de comillas en las vistas de usuarios.

---

## [1.1.2] - 2026-03-31

### Agregado

- Utilitarios compartidos de SweetAlert2 (`ToastUtils`, `AlertUtils`) y rediseño del login.

### Eliminado

- `app/config.php` legacy, absorbido por `public/index.php`.

---

## [1.1.1] - 2026-03-30

### Agregado

- Vistas de error dedicadas (403/404/500).

### Corregido

- Redirecciones de error rotas por URLs incorrectas.

### Cambiado

- TCPDF gestionado vía Composer en lugar de copia manual en el repo.

---

## [1.1.0] - 2026-03-30

### Agregado

- Migración completa del sistema legacy a arquitectura MVC: Composer, Core (Router, Auth, Model, Middleware) y
  todos los módulos (usuarios, roles, categorías, proveedores, clientes, productos, compras, ventas).

### Eliminado

- Todo el código legacy pre-MVC (`app/controllers/`, vistas sueltas fuera de `views/`).

---

## [1.0.0] - 2026-03-24

### Agregado

- Schema y seeder inicial de base de datos con usuarios de prueba.
- Protección CSRF global y validación server-side en controladores críticos.

### Corregido

- SQL injection en múltiples controladores legacy (reemplazo de interpolación directa por placeholders).
- Subida de imágenes sin validación de tipo/tamaño.
- XSS almacenado por falta de `htmlspecialchars()` en varias vistas.
- Contraseñas mostradas en texto plano en formularios de usuarios.

[Unreleased]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.23.1...HEAD
[1.23.1]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.23.0...1.23.1
[1.23.0]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.22.0...1.23.0
[1.22.0]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.21.1...1.22.0
[1.21.1]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.21.0...1.21.1
[1.21.0]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.20.0...1.21.0
[1.20.0]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.19.4...1.20.0
[1.19.4]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.19.3...1.19.4
[1.19.3]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.19.2...1.19.3
[1.19.2]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.19.1...1.19.2
[1.19.1]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.19.0...1.19.1
[1.19.0]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.18.3...1.19.0
[1.18.3]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.18.2...1.18.3
[1.18.2]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.18.1...1.18.2
[1.18.1]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.18.0...1.18.1
[1.18.0]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.17.0...1.18.0
[1.17.0]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.16.6...1.17.0
[1.16.6]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.16.5...1.16.6
[1.16.5]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.16.4...1.16.5
[1.16.4]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.16.3...1.16.4
[1.16.3]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.16.2...1.16.3
[1.16.2]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.16.1...1.16.2
[1.16.1]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.16.0...1.16.1
[1.16.0]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.15.0...1.16.0
[1.15.0]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.14.3...1.15.0
[1.14.3]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.14.2...1.14.3
[1.14.2]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.14.1...1.14.2
[1.14.1]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.14.0...1.14.1
[1.14.0]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.13.0...1.14.0
[1.13.0]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.12.3...1.13.0
[1.12.3]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.12.2...1.12.3
[1.12.2]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.12.1...1.12.2
[1.12.1]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.12.0...1.12.1
[1.12.0]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.11.0...1.12.0
[1.11.0]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.10.0...1.11.0
[1.10.0]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.9.0...1.10.0
[1.9.0]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.8.0...1.9.0
[1.8.0]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.7.0...1.8.0
[1.7.0]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.6.3...1.7.0
[1.6.3]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.6.2...1.6.3
[1.6.2]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.6.1...1.6.2
[1.6.1]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.6.0...1.6.1
[1.6.0]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.5.0...1.6.0
[1.5.0]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.4.1...1.5.0
[1.4.1]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.4.0...1.4.1
[1.4.0]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.3.5...1.4.0
[1.3.5]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.3.4...1.3.5
[1.3.4]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.3.3...1.3.4
[1.3.3]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.3.2...1.3.3
[1.3.2]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.3.1...1.3.2
[1.3.1]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.3.0...1.3.1
[1.3.0]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.2.6...1.3.0
[1.2.6]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.2.5...1.2.6
[1.2.5]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.2.4...1.2.5
[1.2.4]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.2.3...1.2.4
[1.2.3]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.2.2...1.2.3
[1.2.2]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.2.1...1.2.2
[1.2.1]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.2.0...1.2.1
[1.2.0]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.1.8...1.2.0
[1.1.8]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.1.7...1.1.8
[1.1.7]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.1.6...1.1.7
[1.1.6]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.1.5...1.1.6
[1.1.5]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.1.4...1.1.5
[1.1.4]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.1.3...1.1.4
[1.1.3]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.1.2...1.1.3
[1.1.2]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.1.1...1.1.2
[1.1.1]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.1.0...1.1.1
[1.1.0]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/compare/1.0.0...1.1.0
[1.0.0]: https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/releases/tag/1.0.0
