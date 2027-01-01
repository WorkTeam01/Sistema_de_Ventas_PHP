# Guía de Contribuciones — Sistema de Ventas

¡Gracias por tu interés en contribuir a **Sistema de Ventas**! Este documento te guía a través del proceso de
colaboración.

## Antes de empezar

Lee estos archivos de referencia según tu rol:

| Archivo                                                | Propósito                                             | Para quién                  |
| ------------------------------------------------------ | ----------------------------------------------------- | --------------------------- |
| [AGENTS.md](AGENTS.md)                                 | Arquitectura global, stack tecnológico, convenciones  | **Todos los colaboradores** |
| [docs/guides/desarrollo.md](docs/guides/desarrollo.md) | Puesta en marcha local (XAMPP, BD, `.env`)            | Desarrolladores locales     |
| [PROMPTS.md](PROMPTS.md)                               | Plantillas de prompts efectivos con agentes IA        | Equipo de desarrollo        |
| [docs/guides/despliegue.md](docs/guides/despliegue.md) | Despliegue en producción (hosting, Nginx, `.env`, BD) | Quien publique el sistema   |
| [CHANGELOG.md](CHANGELOG.md)                           | Historial de cambios y versiones                      | Todos                       |

> **Requisito crítico:** No se aceptarán PRs sin haber leído AGENTS.md. Es la fuente de verdad del proyecto.

---

## Flujo de Contribución

### 1️⃣ Abre un Issue

Antes de codificar, abre un **issue** describiendo:

- **Tipo:** Bug fix, Feature, Refactor, Docs
- **Descripción clara** de qué cambio propones y por qué
- **Contexto:** Si aplica, menciona módulo, tabla BD, o historia de usuario

Espera a que el equipo apruebe antes de empezar a trabajar.

### 2️⃣ Fork + Branch

```bash
# 1. Fork el repositorio en GitHub

# 2. Clona tu fork localmente
git clone https://github.com/TU_USUARIO/Sistema_de_Ventas_PHP.git
cd Sistema_de_Ventas_PHP

# 3. Crea rama con nombre descriptivo
git checkout -b feature/nombre-descriptor  # Features nuevas
git checkout -b fix/nombre-descriptor      # Bug fixes
git checkout -b docs/nombre-descriptor     # Documentación

# 4. Mantén sincronización
git remote add upstream https://github.com/WorkTeam01/Sistema_de_Ventas_PHP.git
git fetch upstream
git rebase upstream/master
```

### 3️⃣ Desarrolla

**Estructura de archivos:**

Sigue la arquitectura MVC descrita en [AGENTS.md](AGENTS.md):

```
Para nuevo módulo [nombre]:
├── app/Controllers/[Nombre]Controller.php
├── app/Models/[Nombre].php
├── app/Middleware/PermissionMiddleware.php (existente — registrar el permiso nuevo en una migración y en `seeder.sql` y `seeder_produccion.sql`)
├── views/[modulo]/
│   ├── index.php
│   ├── create.php
│   ├── edit.php
│   └── show.php (si aplica)
├── public/js/modules/[modulo]/
│   ├── form-validation.js
│   └── handler.js
└── public/css/modules/[modulo]/
    └── styles.css
```

**Convenciones de código:**

- **Estilo PHP:** PSR-12; `composer format` lo corrige y el CI falla si un archivo incumple
- **SQL:** Siempre usar placeholders `?` con `execute([$var])`; nunca concatenación; enteros interpolados (LIMIT, INTERVAL) con cast `(int)` explícito
- **Controladores:** Usar los métodos estándar del proyecto: `index()`, `create()`, `store()`, `edit()`, `update()`,
  `destroy()` y los auxiliares documentados (`show()`, `check()`, `delete()`, `checkNombre()`, etc.). No inventar
  métodos como `showCreate()`, `toggle()` o `activate()`.
- **Modelos:** Extender de `App\Core\Model`; implementar `isReferenced()` si hay FKs
- **Vistas:** Usar `renderWithLayout()` desde controlador; no variable `Auth::` directo
- **JavaScript:** Usar `json_encode()` para pasar datos PHP → JS; nunca comillas simples
- **Seguridad:** `htmlspecialchars()` en outputs HTML; `password_hash()` para contraseñas; mínimo `User::MIN_PASSWORD_LENGTH` (8) caracteres en alta, perfil, administrador y reset; `Controller::input()` solo hace `trim` y el escape se hace al mostrar, nunca al guardar
- **Totales:** Calcular siempre server-side desde la BD — nunca confiar en totales del POST
- **Operaciones críticas:** Usar datos del snapshot de BD (no del POST) para revertir stock u otras operaciones irreversibles
- **Guards en destroy:** `isReferenced()` y auto-eliminación del propio usuario siempre server-side — el check cliente (AJAX) es solo UX
- **Stock:** Decrementos con `AND stock >= ?` + verificación de `rowCount()` para prevenir valores negativos. Solo `Sale`, `SaleReturn`, `Purchase` y `StockAdjustment` escriben `tb_almacen.stock`, siempre con cambios relativos (`stock = stock ± ?`); `Product::createProduct` inserta la fila con `stock = 0` y el stock inicial entra como ajuste
- **Borrados y doble envío:** borrar algo que ya no existe es un no-op exitoso, no un error; en borrados AJAX captura `PDOException` entre `isReferenced()` y el `DELETE` (una FK creada en ese intervalo) y responde JSON, no un 500
- **Salidas:** en JS escapa con `escapeHtml()` todo dato de usuario que vaya a `title`/`html` de SweetAlert2; las exportaciones CSV/Excel neutralizan las celdas que empiezan por `=`, `+`, `-`, `@`, tabulación o retorno de carro y no son numéricas
- **Cálculos:** totales, subtotales y porcentajes se resuelven en el Controller o el Model y llegan ya calculados a la vista
- **Datos propios de cada usuario:** si el módulo tiene un permiso `view_*_all` (ver `view_sales_all`/`view_purchases_all`),
  filtrar por `id_usuario` en el listado **y** bloquear `show`/`edit`/`update`/`destroy` con el mismo chequeo
  (`!Auth::can('view_*_all') && $registro['id_usuario'] !== Auth::user()['id_usuario']`) — filtrar solo el listado
  deja el detalle accesible por URL directa (IDOR). Usar `$this->forbidden('mensaje')` (no `flash()` + `redirect()`
  al listado) para que el bloqueo se vea igual que un 403 de ruta
- **Sidebar:** cada enlace debe gatearse con su permiso real vía `$can['clave']`, nunca con un proxy de rol
  (`$isAdmin`/`$isSeller`/`$isBuyer`) salvo que el permiso gateado sea exactamente ese (`view_sales`/`view_purchases`)

Ver más detalles en **Convenciones de Seguridad** de [AGENTS.md](AGENTS.md).

**Validación en ambos lados:**

- Frontend: jQuery Validate antes de POST
- Backend: `$this->validate()` en el controlador (vía `App\Core\Controller`)

**Notificaciones:**

- Usar `AlertUtils` / `ToastUtils` desde `public/js/core/sweetalert-utils.js`
- Nunca `alert()` nativo ni `Swal.fire()` directamente

### 4️⃣ Testing

**Tests automáticos — ejecutar antes de commit:**

```bash
composer test:unit        # suite Unit (rápida, lógica pura sin BD)
composer test             # todas las suites (Unit + Integration)
composer lint             # PSR-12; `composer format` lo corrige
composer analyse          # PHPStan nivel 1; antes del PR, sin errores nuevos
find public/js/core public/js/modules -name '*.js' -print0 | xargs -0 -n1 node --check   # sintaxis de JS, igual que el CI
```

El `.editorconfig` del repo fija UTF-8, LF y 4 espacios (2 en json, yml y md): activa el soporte de EditorConfig en tu editor para que no reformatee archivos enteros.

Si agregas lógica de negocio nueva en un modelo (validación, normalización, cálculo), agrégale un test en `tests/Unit/Models/` o `tests/Integration/Models/` siguiendo los tests existentes como referencia.

**Testing manual — verificar en el navegador:**

- ✅ Listado (DataTables, filtros, búsqueda)
- ✅ Crear: formulario válido + error si campos vacíos
- ✅ Editar: carga datos actuales, guarda cambios
- ✅ Eliminar: valida `isReferenced()`, muestra toast/alerta
- ✅ CSRF: token presente en todos los formularios POST
- ✅ Seguridad: sin SQL injection, XSS, campos sensibles protegidos
- ✅ Acceso por permiso: `can:permiso` en ruta restringe correctamente; sin permiso, 403 en la misma URL
- ✅ Datos propios: si el módulo tiene `view_*_all`, probar que un usuario sin ese permiso no vea/edite/elimine
  registros ajenos ni por listado ni por URL directa (`/modulo/show/{id}` de otro usuario)
- ✅ Anti-escalada: con `manage_users` o `manage_roles` sin `is_superadmin`, intentar crearse/editarse
  Administrador o autoasignarse `is_superadmin` → debe rechazarlo
- ✅ Borrado repetido: enviar dos veces la misma eliminación no debe dar error ni repetir efectos (stock)
- ✅ Autenticación: login normal, "Recordarme", logout limpia cookie y BD
- ✅ Edge cases: campos null, strings largos, caracteres especiales

### 5️⃣ Commit con Conventional Commits

Usa el formato convencional para mensajes de commit:

```bash
git commit -m "type(scope): description"
```

**Tipos válidos:**

| Tipo       | Descripción                      | Ejemplo                                         |
| ---------- | -------------------------------- | ----------------------------------------------- |
| `feat`     | Feature nueva                    | `feat(products): agregar filtro por categoría`  |
| `fix`      | Bug fix                          | `fix(sales): corregir cálculo de descuento`     |
| `refactor` | Mejora sin cambiar funcionalidad | `refactor(auth): simplificar lógica de sesión`  |
| `docs`     | Documentación                    | `docs: actualizar instrucciones de instalación` |
| `chore`    | Tareas (deps, config)            | `chore: actualizar composer.json`               |
| `test`     | Tests (cuando se agreguen)       | `test(products): agregar casos de validación`   |

**Ejemplos completos:**

```bash
git commit -m "feat(users): agregar vista de perfil de usuario"
git commit -m "fix(cart): corregir cálculo de total en carrito"
git commit -m "docs(readme): agregar seccion de troubleshooting"
```

### 6️⃣ Push + Pull Request

```bash
# Push a tu fork
git push origin feature/nombre-descriptor

# Abre PR en GitHub
# - Title: usa el mismo formato que commit ("feat(scope): description")
# - Description: menciona el issue (#123), explica cambios, adjunta screenshots si aplica
# - Requiere que pase checks automáticos
```

**Plantilla de PR:**

```markdown
## 🎯 Objetivo

Resuelve #123: [descripción del issue]

## 📝 Cambios

- [ ] Agregar/Modificar funcionalidad X
- [ ] Actualizar tabla BD Y
- [ ] Agregar validación Z

## 📸 Screenshots (si aplica)

[Pega imágenes del UI]

## ✅ Checklist

- [ ] Leí AGENTS.md y docs/constitution.md
- [ ] Código sigue convenciones del proyecto
- [ ] Validación frontend + backend
- [ ] Testing manual completado
- [ ] Sin SQL injection, XSS, CSRF
- [ ] CHANGELOG.md actualizado
- [ ] Commit messages en formato convencional
```

### 7️⃣ Code Review

- El equipo revisará tu código (2-3 días máximo)
- Si hay cambios pendientes, actualiza con commits adicionales
- Una vez aprobado, se mergea a `master`

---

## Estructura de Commits por Impacto

### Bug Fix (pequeño)

```bash
git commit -m "fix(sales): corregir total negativo en descuento"
```

### Feature pequeña (una tabla, un CRUD)

```bash
git commit -m "feat(inventory): agregar vista de movimientos de stock"
git commit -m "docs(readme): agregar seccion de inventory"
```

### Feature grande (múltiples tablas/modules)

```bash
# Commit 1: Tabla + Modelo
git commit -m "feat(reports): scaffolding tabla tb_reportes y modelo Report"

# Commit 2: Controlador + Vistas
git commit -m "feat(reports): controller, vistas index/create de reportes"

# Commit 3: Rutas + Middleware
git commit -m "feat(reports): registrar rutas y middleware de acceso"

# Commit 4: Validación + tests manual
git commit -m "feat(reports): agregar validación y testing de borrado"

# Commit 5: Documentación
git commit -m "docs: actualizar CLAUDE.md y CHANGELOG.md con módulo reportes"
```

---

## Reglas Prohibidas

❌ **Nunca hacer esto:**

- Modificar `public/templates/` (fuente AdminLTE), `public/css/lib/` o `public/js/lib/` (vendors copiados) — no están
  para cambios
- Concatenar variables en SQL: `"WHERE id = '$id'"` → usar `?` con `execute()`
- `alert()` nativo o `Swal.fire()` directo — usar `AlertUtils`
- Borrado lógico con `is_active` — este proyecto usa **borrado físico** con `isReferenced()`
- Inventar métodos en controladores más allá de los 6 estándar
- Commitear `.env` (credentials) — nunca, nunca, nunca
- PRs sin issue abierto primero — siempre discute antes
- Código sin validación backend — frontend sola no es suficiente

---

## Ayuda y Preguntas

- 📧 **Documentación:** Abre una discussion en GitHub
- 🐛 **Reporte bugs:** Issue con etiqueta `bug`
- 💡 **Sugerencias:** Issue con etiqueta `enhancement`
- 💬 **Discusiones:** Usa la sección Discussions de GitHub

---

## Reconocimiento

Los colaboradores que mergeen features significativas serán agregados a `README.md` bajo sección **Contributors**.

---

_Última actualización: 2027-01-01 — 1.23.1_
_Sigue las prácticas de AGENTS.md y CLAUDE.md — son la fuente de verdad._
