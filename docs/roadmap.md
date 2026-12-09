# Roadmap — Sistema de Ventas PHP

Vista transversal: qué está hecho, qué sigue y qué está en el backlog. Artefacto
de nivel proyecto (junto a `docs/constitution.md`). Se mantiene a mano; `/sdd:spec`
lo lee al elegir número y `/sdd:validate` mueve una feature a `Hecho ✅` al cerrarla.

Cada entrada de Hecho / Siguiente enlaza la **carpeta** de la feature
(`specs/NNN-<slug>/`), nunca solo un número.

## Hecho ✅

_Features previas a la adopción de SDD: una línea cada una, sin spec/plan/tasks
retroactivos. El detalle vive en [CHANGELOG.md](../CHANGELOG.md)._

1. **Migración a MVC** — front controller, Router, PSR-4, sin módulos legacy. → CHANGELOG 1.0–1.7
2. **Gaps de seguridad e integridad** — carrito huérfano, índices únicos en clientes, rate limiting en login. → CHANGELOG 1.8.0
3. **Registro de actividad (audit log)** — módulo completo en 3 fases, KPIs, cobertura total. → CHANGELOG 1.9.0, 1.14.1
4. **Módulo de inventario** — ajustes de stock atómicos, tab de alertas. → CHANGELOG 1.10.0
5. **Dashboard** — KPIs colapsables, doughnut top 5, fix XSS. → CHANGELOG 1.11.0
6. **Módulo de reportes** — ventas / compras / top productos / clientes; export PDF/CSV/Excel. → CHANGELOG 1.12.0
7. **CSRF completo + fix carritos concurrentes** — `Sale::nextNumber()` con UNION, `pos_nro_venta` sticky. → CHANGELOG 1.12.2, 1.12.3
8. **RBAC granular** — `tb_permisos` + `tb_rol_permiso`, `can:permiso` en todas las rutas, scoping `*_all` por usuario. → CHANGELOG 1.13.0
9. **Gestión de permisos vía UI** — catálogo + asignación por rol, invalidación de caché por `permisos_version`. → CHANGELOG 1.14.0
10. **Hardening de seguridad** — cabeceras HTTP, HTTPS tras proxy, saneo de HTML en SweetAlert2, prevención de IDOR en compras. → CHANGELOG 1.15.0, 1.16.1
11. **Sin `Swal.fire`/`onclick` inline en vistas** — centralizado en `AlertUtils`/`ToastUtils`. → CHANGELOG 1.16.0
12. **Accesibilidad WCAG AA** — auditorías por módulo (auth, POS, Productos, Compras, Clientes, Ventas, Categorías, Inventario, Permisos, Roles, Proveedores, Registro de actividad); contraste claro/oscuro y orden de encabezados app-wide, verificado con axe-core. → CHANGELOG 1.15.x–1.16.6
13. **Cache-busting de assets propios** vía `APP_VERSION`. → CHANGELOG 1.16.1
14. **Moneda configurable** vía `.env` (`APP_CURRENCY_SYMBOL`). → CHANGELOG 1.16.x
15. **Precio histórico por línea de venta** — `tb_carrito.precio_unitario`, congelamiento al finalizar, backfill idempotente, COALESCE en lecturas. → `specs/002-precio-historico-por-linea/`
16. **Devoluciones de ventas** — devoluciones parciales acumulativas, reingreso atómico de stock, permiso `manage_returns`, auditoría y venta neta en dashboard/reportes. → `specs/001-devoluciones-ventas/`
17. **Formas de pago + pago mixto** — catálogo configurable de métodos, pago mixto
    por venta, validación suma ≥ total, vuelto, desglose en detalle/PDF y backfill
    idempotente. Prerequisito del arqueo/cuadre de caja. → `specs/003-formas-de-pago-mixto/`
18. **Ventas sin cliente + forma de pago único/mixto** — `tb_ventas.id_cliente`
    nullable ("Consumidor final"), selector único/mixto en el paso Cobro con
    `<template>`, método único no duplicable, vuelto intacto. → CHANGELOG 1.18.1
19. **Auditoría de seguridad y lógica de negocio** — dos rondas de revisión con
    subagentes (SQL/inputs, XSS, stock y dinero, auth/IDOR/CSRF) con 38
    hallazgos: 16 corregidos en 1.18.2 (escalada de privilegios, revalidación de
    cuenta/rol, scoping de reportes, códigos de producto, rate limit, stock y
    precios negativos, histórico de ajustes, vendedor en factura, exports,
    literales, filtros de fecha) y 10 derivados a spec. → CHANGELOG 1.18.2
20. **Auditoría de seguridad e integridad (los 10 hallazgos derivados + endurecimiento)** —
    reserva del `nro_venta` del POS por usuario (`tb_pos_reservas`) y carrito solo
    del dueño, cobro y devolución idempotentes, `UNIQUE` en `nro_venta`/`nro_compra`
    sin la FK invertida, montos en céntimos y vuelto acotado al efectivo, stock sin
    escrituras pisadas (ajustes relativos, compras revertibles solo con stock),
    devoluciones con tope y líneas repetidas, login con intentos en BD y
    "recordarme" por dispositivo, reset sin enlace en pantalla, migraciones
    reejecutables compatibles con MySQL 8.4 y actualización verificada desde 1.18.3;
    pasada final de accesibilidad (axe-core, claro y oscuro) sobre las vistas tocadas.
    → `specs/004-auditoria-seguridad-integridad/`
21. **Ronda de correcciones 1.19.1** — compras y ajustes de inventario idempotentes ante doble
    envío, texto guardado sin escape HTML (migración 015), sesiones cerradas al cambiar la
    contraseña, `APP_TIMEZONE` aplicado a la sesión de MySQL, sidebar con permisos reales y
    comentarios sin referencias a specs. Sin spec propia (sin cambios de esquema). → CHANGELOG 1.19.1
22. **Ronda de correcciones y despliegue 1.19.2** — auditoría de solo lectura: exportación
    CSV a prueba de fórmulas, XSS del saludo, portada de reportes con permisos propios, guard del
    último superadmin, borrados idempotentes/JSON; seeder de producción, `RewriteBase` portable y
    `docs/guides/despliegue.md`. Sin spec propia (sin cambios de esquema). → CHANGELOG 1.19.2
23. **Reorganización de la documentación 1.19.3** — `docs/schema.md`, `app-flow.md` y `ux-brief.md`
    generados con `/sdd:docs`; guías en `docs/guides/`; `AGENTS.md` y `CLAUDE.md` reducidos.
    Sin spec propia (solo documentación). → CHANGELOG 1.19.3
24. **Ronda a11y y hardening 1.19.4** — `/reports`, `/inventory` y `/errors/403` con 0 violaciones de
    axe en claro y oscuro; desplegables y aviso de «Copiar» de DataTables Buttons legibles en oscuro;
    CSV a prueba de fórmulas; se elimina `/profile/check-email`; contraseña actual para cambiar el correo;
    guard del último superusuario por usuario; entradas con forma de array sin 500. Sin spec propia
    (sin cambios de esquema). → CHANGELOG 1.19.4
25. **Hardening de cabeceras, caché y escritura de modelos** →
    [specs/005-hardening-cabeceras-proxy-modelos/](../specs/005-hardening-cabeceras-proxy-modelos/) —
    PDF con `Cache-Control: private, no-store`; `Secure` y HSTS según el esquema de `APP_URL` (`X-Forwarded-*`
    ignorado, sin soporte de proxies); `Auth::check()` una vez por petición; lista blanca de columnas en
    `Model::create/update` (18 modelos, denegado por defecto); auditoría de escrituras de stock ampliada.
    Sin cambios de esquema. → CHANGELOG 1.20.0
26. **Demo, marca y nombre del producto** — `database/seed_demo.php` (minimarket con 6 meses de historial,
    solo local), nombre configurable con `APP_NAME` («Operta»; sin la clave se mantiene «Sistema de Ventas»),
    logotipo en `docs/brand/` y en la app (menú, login, favicon y PDF) y README reorganizado. Sin spec propia
    (sin cambios de esquema). → CHANGELOG 1.21.0
27. **Interruptor de tema en la barra superior** — se retira el panel de configuración (`control-sidebar`,
    ~20 opciones sin nombre accesible ni auditoría); botón sol/luna con `aria-pressed`/`aria-label`, clave única
    `app-theme` con migración del valor anterior, 0 violaciones de axe en dashboard y POS (claro y oscuro).
    Sin spec propia (sin cambios de esquema). → CHANGELOG 1.21.0
28. **Encabezado de factura y compra por `.env`** — `BUSINESS_ADDRESS`, `BUSINESS_PHONES` y `BUSINESS_CITY`
    (`BusinessInfo`) en lugar del texto fijo de `InvoicePdf` y `PurchaseReportPdf`; sin la clave se conserva el
    valor anterior. Verificado con los PDF reales (por defecto, personalizado y vacío). Sin spec propia
    (sin cambios de esquema). → CHANGELOG 1.21.0

29. **Ronda 1.21.1: correcciones, guardas y herramientas** — campos de texto con forma de array sin 500 (36 usos en 6
    controladores), tests de arquitectura (CSRF en todo POST, sin `trim(input())`), PDF de venta como «Comprobante de venta»
    sin datos fiscales, KPI del dashboard por rango de fechas con reloj inyectable. Herramientas: PHPStan 2.x nivel 1 con baseline, `composer audit` y
    Dependabot (composer y actions) en CI, `setup-php` fijado por SHA; PHPMailer 7.0.2 → 7.5.0 (el audit
    detectó 8 avisos en <7.4.0). Decisión (la constitución pide decidir toda librería nueva): PHPStan y Dependabot
    solo existen en desarrollo/CI, no se despliegan ni tocan el runtime. Pint descartado (ver abajo). Sin spec
    propia (sin cambios de esquema). → CHANGELOG 1.21.1

## Siguiente 🔜

- **Pendiente de spec** (no queda nada por flujo directo)
  - `utf8` → `utf8mb4`: toca el esquema (SDD completo, con backup y cuidado de índices únicos `VARCHAR`).
  - FR-17 de la spec 004 (el token de devolución se guarda al enviar): `/sdd:change` sobre esa spec.

## Descartado ❌

- **Saltos de major de jQuery, DataTables y Chart.js** — jQuery 4 y DataTables 2 no funcionan con AdminLTE 3.2 ni
  Bootstrap 4, y migrar a AdminLTE 4/Bootstrap 5 queda fuera de alcance. Chart.js 2.9.4 no lo usa AdminLTE (solo dos
  gráficos del dashboard) y la 4.x obligaría a reescribir su configuración sin beneficio visible ni de seguridad.
  Quedan fijadas (ver `AGENTS.md`).

- **Pint / PHP-CS-Fixer** — Pint 1.32 exige PHP ^8.3 y rompería el job con 8.2; el reformateo masivo no compensa
  con un solo desarrollador. Reabrir si el mínimo sube a 8.3.
- **Base común de PDF** — solo `InvoicePdf` y `PurchaseReportPdf` comparten configuración (≈13 líneas); `ReportPdf`
  es otro formato. No llega a tres copias.

- **Regenerar `app-flow.md` y `ux-brief.md` por el cambio «factura» → «comprobante»** — son vistas derivadas de las
  specs y la constitución, que siguen diciendo «factura»; regenerar no cambiaría el texto y tocar specs cerradas
  las marcaría para revalidar. El cambio es solo de nomenclatura: se actualizarán al regenerar tras la próxima spec.
- **Índices por fecha y quitar `DATE(col)`** — medido con `seed_demo` (1.456 ventas, 337 compras, MariaDB 10.4): todas
  las consultas de período hacen recorrido completo (`type=ALL`) con o sin `DATE()`, ≈0,4 ms cada una; `fecha_compra`
  ya es `date`. Sin un objetivo de tiempo no hay problema que justifique un índice (cambio de esquema, requeriría
  spec). Reabrir si las tablas superan decenas de miles de filas.

## Backlog · ideas 💡

_No comprometido ni ordenado. Toda idea debe respetar `docs/constitution.md`,
incluido el alcance del producto. Ordenadas por qué tan propias de un POS son._

- **Arqueo / cuadre de caja** — abrir caja con fondo inicial, registrar
  entradas/salidas de efectivo, cerrar con conteo y diferencia, reporte Z.
  Depende de que los pagos estén normalizados por método. Es lo que distingue
  a un POS de un CRUD de ventas. Feature grande: máquina de estados, sesión de
  caja y conciliación — buen candidato para estrenar el ciclo SDD completo.
- **Multi-sucursal** — un dueño, varias sedes (no multi-tenant: cada instalación sigue siendo un negocio).
  Tabla de sucursales; ventas, compras, devoluciones y stock asociados a una sede; usuarios asignados a una o
  varias; permiso para ver todas. Lo caro es el stock por sucursal (hoy `tb_almacen.stock` es global) y repetir el
  scoping por usuario por sede. Toca esquema, permisos y reglas de stock/dinero: SDD completo, probablemente varias
  specs (sucursales + stock por sede, transferencias, reportes por sede). Va **antes** del arqueo de caja, que debe
  ser por sucursal. Por decidir: qué se comparte entre sedes (catálogo y clientes) y qué es propio (stock, ventas).
- **Personalización del negocio (branding)** — logo, nombre y color de acento configurables sin tocar código y
  aplicados a menú, login, PDF y favicon. Base ya hecha: `APP_NAME`, `BUSINESS_*` y el logo en `public/img`. Por
  `.env` no toca esquema (flujo directo); editable desde la UI sí requiere spec y permiso. Con multi-sucursal,
  dirección, teléfonos y ciudad pasarían a ser por sede, con `BUSINESS_*` como valor por defecto.
- **Ventas a crédito / cuenta corriente de cliente** — saldo pendiente por
  cliente + registro de abonos (`tb_pagos`). Condicional: solo si se quiere
  extender el alcance del producto. Requiere diseño previo cuidadoso.
