# Frontend y vistas

> Convenciones de JavaScript, vistas MVC, layouts, accesibilidad y lecciones de Bootstrap/DataTables. Reglas clave resumidas en [AGENTS.md](../../AGENTS.md).

## JavaScript / Frontend

- jQuery para DOM y eventos
- **DataTables** sin AJAX: datos cargados desde PHP en la vista, sin filtros server-side
- **SweetAlert2** para confirmaciones de eliminación. Dos patrones según el módulo:
  - **Patrón página dedicada** (products, users): botón llama `confirmarEliminar(id, nombre)` → verificación AJAX
    `GET /[modulo]/check/{id}` → si no referenciado redirige a `/[modulo]/delete/{id}` (página de confirmación con
    formulario oculto `#formEliminar` + CSRF); si referenciado muestra detalle de bloqueo vía SweetAlert2.
    `sales` va directo a `/sales/delete/{id}` (sin `check`): `Sale::destroyWithStock()` rechaza con devoluciones
  - **Patrón formulario inline** (purchases): formulario oculto `#formEliminar` en `index.php`
    con CSRF + campos hidden del ID; confirmación con `AlertUtils.confirm()` + `ToastUtils.loadingWithMinTime()` →
    `form.submit()`; el JS vive en un archivo separado bajo `public/js/modules/[modulo]/`
- Tema claro/oscuro: botón sol/luna `#themeToggle` en la barra superior (`public/js/core/theme-toggle.js`); guarda `app-theme` (`light`/`dark`) en `localStorage` y alterna `body.dark-mode`. El script inline de `layouts/header.php` lo aplica antes de pintar (anti-FOUC) y migra una sola vez el valor del antiguo `controlSidebarSettings`. El cambio se anima con la clase temporal `html.theme-transition` (la pone `theme-toggle.js` ~450 ms; no se anima la carga inicial ni se anima con `prefers-reduced-motion`). El login usa su propio `auth-theme` y `html[data-theme]`.
- **Patrón modal + AJAX** (roles, categories, suppliers, clients, payment-methods): CRUD completo en `index.php` via modales Bootstrap;
  endpoints JSON en el controlador (`store`, `show`, `update`, `checkNombre`/`checkNitCi`/`checkEmail`); eliminación (clientes,
  proveedores y métodos de pago; roles y categorías no tienen ruta de borrado) con `AlertUtils.confirm()` + AJAX, validando CSRF
  con `validateCsrfOrFailJson` (`isReferenced()` retorna JSON error); jQuery Validate con regla `remote` para
  validación de duplicados en tiempo real; `ToastUtils.loadingWithMinTime()` durante operaciones asíncronas
- **Assets por vista** (`$pageStyles` / `$pageScripts`): arrays pasados a `renderWithLayout()` que el layout inyecta en
  `<head>` y antes de `</body>` respectivamente; las rutas son relativas a `BASE_URL` (e.g.
  `/js/modules/products/products-index.js`)
- **Accesibilidad (axe-core en claro y oscuro, incluidos tabs y modales):** el título de un modal es
  `<h2 class="modal-title h5">` (nunca `h4`/`h5` sueltos: rompen `heading-order`); todo botón o enlace de solo icono
  lleva `aria-label` (también el de colapsar `btn-tool`); cada `<label>` apunta a su campo con `for`/`id`; los `<li>`
  de las pestañas llevan `role="presentation"`. Al auditar con axe, desactivar las transiciones CSS antes de
  alternar `body.dark-mode`, o lee colores a medio animar. Alternar `dark-mode` a mano no replica el interruptor
  real (que también guarda `app-theme`): antes de medir, `localStorage.clear()` y activar el modo oscuro con el botón
  de la barra, o axe puede dar falsos positivos.
- **DataTables Buttons:** el contenedor `.dt-button-collection` y el aviso `.dt-button-info` traen fondo blanco propio;
  en oscuro hay que repintarlos (`dark-mode.css`). Buttons copia la config de cada botón con un `extend`
  superficial, así que un `exportOptions` definido en el botón base lo pisa el del módulo: para tocar la exportación
  de todas las tablas se envuelve `action` (ver `datatables-csv-safe.js`). Un `format.body` propio sustituye al
  `stripData` por defecto: hay que llamarlo dentro. Los textos del aviso de copiado se traducen una vez en
  `ui-components.js` (defaults de DataTables). Las utilidades de Bootstrap como `.text-muted` llevan `!important`:
  para sobrescribirlas, otro `!important` con mayor especificidad.
- **Librerías copiadas en `public/`** (sin `?v=`, no las gestiona Dependabot): jQuery 3.7.1, DataTables 1.13.11 con
  Buttons 2.4.3 y Responsive 2.5.1 (integración bs4), JSZip 3.10.2, Select2 4.0.13 y Chart.js 2.9.4. jQuery 4,
  DataTables 2/3 y Chart.js 4 rompen AdminLTE 3.2 o los gráficos: solo con spec. Al subir una, smoke test en navegador
  de tablas, exportaciones (CSV con celda `=…` y marcado, Excel, PDF), «Columnas», responsive y selects; un navegador con
  la versión anterior en caché necesita recarga forzada.
- **DataTables Buttons 2.4:** los desplegables llevan `role="dialog"` sin nombre; `ui-components.js` les pone el texto
  del botón que los abre (`buttons-popover.dt`). El ítem activo de «Columnas» se marca con ✓, sin fondo azul.
- **Select2 (4.0.13, tema bootstrap4):** el desplegable cuelga de `<body>`; al abrirlo `_labelSelect2Dropdown`
  (`ui-components.js`) le da `role="region"` y nombre, nombra el campo de búsqueda y añade `aria-controls` al combobox.
  En oscuro la flecha es un triángulo de bordes que el tema pinta del color del fondo: se fuerza `border-top-color`; la
  opción resaltada usa `#0056b3` (con `#007bff` y texto blanco da 3.97:1). Los errores `.invalid-feedback` usan
  `#ffa3ab` en oscuro. Al medir con axe, desactiva las transiciones: una opción a medio animar da falsos positivos.
- **Cache-busting**: los layouts anexan `?v=<?= APP_VERSION ?>` a todos los assets propios (CSS/JS de `core/` y
  cada entrada de `$pageStyles` / `$pageScripts`). Tras un fix de CSS/JS, subir `APP_VERSION` en `.env` para forzar
  la recarga en navegadores de usuarios. Los vendors (`lib/`, `plugins/`) no llevan query string.
- **Marca**: el nombre del producto sale de `APP_NAME` (menú, título, pie, login y PDF); nunca se escribe a mano en una
  vista ni en el JavaScript (`layouts/header.php` expone la constante `APP_NAME` junto a `BASE_URL`, y la usan los títulos
  y pies de las exportaciones de DataTables; en mayúsculas, `APP_NAME.toUpperCase()`). El símbolo vive en `public/img/` (`operta-mark.png` para el menú lateral, el encabezado móvil y el login;
  `operta-mark.svg` y `operta-favicon.png` como favicon, `apple-touch-icon.png` y `public/favicon.ico`;
  `operta-mark-pdf.png`, sin transparencia, para TCPDF, que usan los comprobantes y los reportes). Es un recibo con fondo transparente: no lleva `img-circle`. El menú lateral muestra el símbolo y `APP_NAME` como texto. En modo oscuro la clase `.brand-mark` aclara el índigo con un filtro, porque sobre el gris del menú casi no contrasta. El login usa el logotipo horizontal (`operta-logo.svg` y `operta-logo-dark.svg`, uno por tema) solo cuando `APP_NAME` es «Operta»; con otro nombre muestra `.login-mark` más el texto (sombra con `drop-shadow`,
  que sigue la forma, y sin animación con `prefers-reduced-motion`). Las páginas 403, 404 y 500 llevan el símbolo sobre el código de error. El correo de restablecimiento incrusta `operta-logo-email.png` (blanco, sobre cabecera índigo) por CID y, con otro `APP_NAME`, muestra el nombre como texto. Las imágenes decorativas llevan `alt=""`; los SVG
  fuente, el logotipo completo y la guía de uso están en `brand/`.

## Vistas MVC

- Todas usan `renderWithLayout()` del Controller base (compone header + contenido + footer)
- Constante `BASE_URL` disponible globalmente — usar para construir URLs en PHP y JS
- El «Inicio» de los breadcrumbs y el logo del menú enlazan a `$homeUrl` (no a `BASE_URL`), que `renderWithLayout()`
  calcula según los permisos del usuario
- Constante `APP_CURRENCY_SYMBOL` disponible globalmente (definida en `public/index.php` desde `.env`, default `"Bs."`) —
  usar siempre esta constante para mostrar montos en vistas, PDFs (`InvoicePdf`, `PurchaseReportPdf`), controllers y
  `NumberToWords::convert()` (recibe `$currencyLabel` opcional, cae a la constante). **No hardcodear `"Bs."`** en
  código nuevo. **No usar el nombre `CURRENCY_SYMBOL`** — colisiona con una constante nativa de PHP (extensión intl).
- **Sin lógica de negocio en las vistas**: cálculos (totales, subtotales, sumas, agregaciones) se resuelven en el
  Controller o el Model y se pasan ya calculados a la vista (ej. `Sale::computeInvoiceTotals()`, `Sale::withSubtotals()`, `Product::withStockBars()`).
  Las vistas solo formatean/muestran valores recibidos — no hacen `foreach` acumulando `+=` sobre `$items`/`$rows`.
- Layout de páginas de listado: full width, DataTables con export (PDF/Excel/CSV/Imprimir)
- Layout de formularios CRUD: col-md-8 (form) + col-md-4 (tarjeta informativa)
- Layout de formularios POS (ventas/create): patrón wizard — col-md-9 con 3 tabs numerados (steps) + barra de
  progreso animada + validación entre pasos; col-md-3 sidebar sticky "Resumen de venta"; Tab 1 incluye card
  colapsable "Datos del cliente" con alerta de advertencia por defecto (sin cliente) y campos ocultos hasta
  selección; botones "Nuevo cliente" (modal inline) y "Buscar cliente" (modal tabla); estado del cliente
  persiste en `sessionStorage('pos_client')` para sobrevivir recargas por operaciones de carrito;
  el número de venta activo lo reserva `PosReservation::openFor()` (una reserva abierta por vendedor; su id
  autoincremental ES el `nro_venta`, así dos vendedores nunca coinciden) y no se guarda en sesión; el carrito solo
  lo opera su dueño (`CartItem` devuelve `forbidden`) y una venta ya cobrada no admite más cambios;
  `Sale::storeWithStock()` es idempotente: reenviar el mismo cobro devuelve la venta original (`replayed`) sin tocar
  stock y libera la reserva al cobrar
- Layout de páginas de detalle (`show`): dos columnas — `col-md-4 col-lg-3` izquierda con imagen, nombre, código,
  categoría y acciones (editar, volver, PDF si aplica); `col-md-8 col-lg-9` derecha con tarjetas de métricas
  (`info-box`) y tabla/sección de datos; aplicado en `products/show.php`, `purchases/show.php` y `sales/show.php`
- **Partial de modales** (`views/[modulo]/partial/_modals.php`): cuando una vista acumula múltiples modales
  (crear, editar, ver detalle), extraerlos a un partial e incluirlos con `<?php include ... ?>` al final de la vista
  principal; aplicado en `suppliers/partial/_modals.php` incluido desde `suppliers/index.php`
- Breadcrumb obligatorio en cada vista (`<section class="content-header">`)

## Lecciones de frontend (Bootstrap / DataTables)

- Un `<button>` dentro de un `.input-group` (flex `align-items:stretch`) no se encoge igual que un `<div>` hermano. Envuélvelo en un `<div>` tipo `.input-group-text` y resetea el botón (`all:unset; display:flex; align-items:center; justify-content:center; width:100%; height:100%`). Para el área táctil de 44px no pongas `min-height`/`min-width` en la caja visible: usa un `::before` absoluto con `width/height: max(100%, 44px)`.
- No parches una regla de un selector base compartido (`.form-control`, `.btn`) para un síntoma local. Compara `getComputedStyle` con un hermano que sí se vea bien y acota el fix al selector del elemento roto.
- Los tooltips de Bootstrap se pierden al paginar/ordenar/buscar en DataTables (las filas se reemplazan). Inicializa en un handler delegado `$(document).on('draw.dt', …)` **sin** `tooltip('dispose')` previo, comprobando `!$(this).data('bs.tooltip')`; sube la versión de cache-busting tras cambiar JS core.
- Una plantilla HTML oculta con la misma clase que los items clonados rompe cualquier selector global por esa clase (conteos, guards): escopa los selectores al contenedor real (`'#contenedor .item'`).
- Un PNG con esquinas redondeadas transparentes no lleva `elevation-*` de AdminLTE: `box-shadow` sombrea el rectángulo y deja un borde visible en modo claro. Usa `filter: drop-shadow(...)`, que sigue el canal alfa.
