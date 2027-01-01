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
19. **Auditoría de seguridad y lógica de negocio** — dos rondas con 38 hallazgos: 16 corregidos en 1.18.2 y 10 derivados a la spec 004. → CHANGELOG 1.18.2
20. **Auditoría de seguridad e integridad** — los 10 hallazgos derivados más el endurecimiento de reservas del POS, idempotencia de cobro y devolución, montos en céntimos, stock sin escrituras pisadas, login y «recordarme» en BD y migraciones reejecutables. → `specs/004-auditoria-seguridad-integridad/`
21. **Correcciones 1.19.1** — compras y ajustes idempotentes, texto sin escape HTML guardado, sesiones cerradas al cambiar la contraseña y `APP_TIMEZONE` aplicado a MySQL. Sin spec. → CHANGELOG 1.19.1
22. **Correcciones y despliegue 1.19.2** — CSV a prueba de fórmulas, guard del último superadmin, borrados idempotentes, seeder de producción y `docs/guides/despliegue.md`. Sin spec. → CHANGELOG 1.19.2
23. **Reorganización de la documentación 1.19.3** — `schema.md`, `app-flow.md` y `ux-brief.md` con `/sdd:docs`, guías en `docs/guides/`, `AGENTS.md` y `CLAUDE.md` reducidos. → CHANGELOG 1.19.3
24. **Accesibilidad y hardening 1.19.4** — `/reports`, `/inventory` y `/errors/403` sin violaciones de axe (claro y oscuro), CSV a prueba de fórmulas, sin `/profile/check-email` y entradas con forma de array sin 500. Sin spec. → CHANGELOG 1.19.4
25. **Hardening de cabeceras, caché y escritura de modelos** — PDF `no-store`, `Secure` y HSTS según `APP_URL`, `Auth::check()` una vez por petición, lista blanca de columnas en `Model::create/update`. → `specs/005-hardening-cabeceras-proxy-modelos/` · CHANGELOG 1.20.0
26. **Demo, marca y nombre del producto** — `seed_demo.php`, nombre configurable con `APP_NAME` («Operta»), logotipo en `brand/` y en la app. Sin spec. → CHANGELOG 1.21.0
27. **Interruptor de tema en la barra superior** — reemplaza el panel de configuración; botón sol/luna accesible. Sin spec. → CHANGELOG 1.21.0
28. **Encabezado de factura y compra por `.env`** — `BUSINESS_ADDRESS`, `BUSINESS_PHONES` y `BUSINESS_CITY`. Sin spec. → CHANGELOG 1.21.0
29. **Ronda 1.21.1** — entradas con forma de array sin 500, tests de arquitectura (CSRF en todo POST), PDF «Comprobante de venta» sin datos fiscales, KPI del dashboard por rango de fechas, y PHPStan, `composer audit` y Dependabot en CI (solo desarrollo, no se despliegan). Sin spec. → CHANGELOG 1.21.1
30. **Juego de caracteres utf8mb4** — las 20 tablas en `utf8mb4` / `utf8mb4_spanish_ci` (acepta emojis), migración 016 reejecutable que aborta sin tocar nada si el servidor no admite los índices más largos o un valor único chocaría con la colación, con el aviso completo y la columna. → `specs/006-utf8mb4/` · CHANGELOG 1.22.0
31. **Token de devolución emitido por el servidor** — solo se acepta el emitido para esa venta o ya registrado en ella (66 de 66 requisitos re-validados). → `specs/004-auditoria-seguridad-integridad/` · CHANGELOG 1.22.0
32. **Nuevo logotipo, CI y comunidad 1.22.0** — logotipo en `brand/` y en la app, CI en dos jobs con lint de JS, `master` protegida, `.editorconfig`, `SECURITY.md`, plantillas de issue y PR, y `tcpdf` 6.11.4 y `phpdotenv` 5.8.1. Sin spec. → CHANGELOG 1.22.0
33. **Estilo PSR-12** — PHP-CS-Fixer como dependencia de desarrollo, 56 archivos corregidos y comprobación en CI. Sin spec. → CHANGELOG 1.23.0
34. **Migración a PHP 8.4** — mínimo 8.4.1 (8.2 deja de recibir parches de seguridad el 31-12-2026), `ext-curl` declarada, escape del CSV y coste de bcrypt fijados. Sin spec. → CHANGELOG 1.23.0
35. **Correcciones 1.23.1** — 403 real en la misma URL y perfil como entrada sin `view_dashboard`, `APP_NAME` en las exportaciones, accesibilidad del acceso y de las páginas 404 y 500, PHPMailer 7.5.3 y artefacto de despliegue sin configuración de desarrollo. Sin spec. → CHANGELOG 1.23.1

## Siguiente 🔜

- **En curso**
  - Ninguna.
- **Orden acordado** (cada una con su spec)
  1. Personalización del negocio desde la interfaz.
  2. Multi-sucursal.
  3. Arqueo / cuadre de caja, ya por sucursal.
  4. Ventas a crédito, si se amplía el alcance.

## Descartado ❌

- **Saltos de major de jQuery, DataTables y Chart.js** — jQuery 4 no funciona con AdminLTE 3.2 ni Bootstrap 4, y
  migrar a AdminLTE 4/Bootstrap 5 queda fuera de alcance. DataTables publica integración con Bootstrap 4 también en
  3.x, pero no se ha probado aquí y la 1.13 cubre lo necesario. Chart.js 2.9.4 no lo usa AdminLTE (solo dos
  gráficos del dashboard) y la 4.x obligaría a reescribir su configuración sin beneficio visible ni de seguridad.
  Quedan fijadas (ver `AGENTS.md`).

- **Pint** — cumple la misma función que PHP-CS-Fixer, ya adoptado.
- **Un tercer job de CI solo para Unit** — la suite tarda 0,6 s; otro runner (~30 s) cuesta más. Unit corre dentro de
  `Calidad y Unit`.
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

_Detalle de las ideas; el orden acordado está en «Siguiente». Toda idea debe respetar `docs/constitution.md`,
incluido el alcance del producto. Ordenadas por qué tan propias de un POS son._

- **Personalización del negocio (branding)** — el administrador cambia desde la interfaz nombre, logo, color de
  acento, dirección, teléfonos y ciudad, aplicados en menú, login, favicon y PDF. Requiere tabla y permiso nuevos:
  SDD completo. El color se elige de una paleta que cumpla el contraste en claro y oscuro; `APP_NAME` y `BUSINESS_*`
  quedan como valores por defecto. Base ya hecha: esas variables y el logo de Operta (fuentes en `brand/`). Con
  multi-sucursal, nombre, logo y color siguen siendo del negocio; dirección, teléfonos y ciudad pasan a cada sede.
- **Multi-sucursal** — un dueño, varias sedes (no multi-tenant: cada instalación sigue siendo un negocio).
  Tabla de sucursales; ventas, compras, devoluciones y stock asociados a una sede; usuarios asignados a una o
  varias; permiso para ver todas. Lo caro es el stock por sucursal (hoy `tb_almacen.stock` es global) y repetir el
  scoping por usuario por sede. Toca esquema, permisos y reglas de stock/dinero: SDD completo, probablemente varias
  specs (sucursales + stock por sede, transferencias, reportes por sede). Va **antes** del arqueo de caja, que debe
  ser por sucursal, y después de la personalización del negocio. Por decidir: qué se comparte entre sedes (catálogo y clientes) y qué es propio (stock, ventas).
- **Arqueo / cuadre de caja** — abrir caja con fondo inicial, registrar
  entradas/salidas de efectivo, cerrar con conteo y diferencia, reporte Z.
  Depende de que los pagos estén normalizados por método. Es lo que distingue
  a un POS de un CRUD de ventas. Feature grande: máquina de estados, sesión de
  caja y conciliación — buen candidato para estrenar el ciclo SDD completo.
- **Ventas a crédito / cuenta corriente de cliente** — saldo pendiente por
  cliente + registro de abonos (`tb_pagos`). Condicional: solo si se quiere
  extender el alcance del producto. Requiere diseño previo cuidadoso.
