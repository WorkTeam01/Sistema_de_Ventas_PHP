<div align="center">

<h1>
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="brand/svg/operta-horizontal-dark.svg">
    <img src="brand/svg/operta-horizontal.svg" alt="Operta" height="72">
  </picture>
</h1>

**Sistema web de ventas e inventario para pequeñas y medianas empresas**

Cubre el ciclo completo: punto de venta con comprobantes en PDF, compras a proveedores, control de inventario, reportes por período y acceso por roles y permisos.

![Versión](https://img.shields.io/badge/Versión-1.23.1-blue)
![PHP](https://img.shields.io/badge/PHP-8.4.1%2B-777BB4?logo=php&logoColor=white)
![MariaDB](https://img.shields.io/badge/MariaDB-10.4%2B-003545?logo=mariadb&logoColor=white)
![AdminLTE](https://img.shields.io/badge/AdminLTE-3.2.0-3c8dbc)
![Bootstrap](https://img.shields.io/badge/Bootstrap-4-7952B3?logo=bootstrap&logoColor=white)
![PHPUnit](https://img.shields.io/badge/PHPUnit-11.x-6C6EAA?logo=php&logoColor=white)
![Tests](https://github.com/WorkTeam01/Sistema_de_Ventas_PHP/actions/workflows/tests.yml/badge.svg)
![Licencia](https://img.shields.io/badge/Licencia-MIT-green)

[Inicio rápido](#inicio-rápido) · [Características](#características) · [Capturas](#capturas) · [Instalación](#instalación) · [Seguridad](#seguridad) · [Documentación](#documentación-para-desarrolladores) · [Changelog](CHANGELOG.md)

</div>

> **Operta** es el nombre del producto y se configura con `APP_NAME` en `.env`; el repositorio se llama `Sistema_de_Ventas_PHP`.

---

## Inicio rápido

Con XAMPP (Apache y MariaDB) ya instalado y arrancado:

```bash
git clone https://github.com/WorkTeam01/Sistema_de_Ventas_PHP.git /opt/lampp/htdocs/Sistema_de_Ventas_PHP
cd /opt/lampp/htdocs/Sistema_de_Ventas_PHP
composer install
cp .env.example .env     # completa DB_NAME=sistemadeventas, DB_USER y DB_PASS
mysql -u root -p -e "CREATE DATABASE sistemadeventas;"
mysql -u root -p sistemadeventas < database/schema.sql
mysql -u root -p sistemadeventas < database/seeder.sql
php database/seed_demo.php   # opcional: un minimarket con 6 meses de historial
```

Abre `http://localhost/Sistema_de_Ventas_PHP/public/` e ingresa con `admin@sistema.com` / `admin123` (o `demo.admin@demo.local` / `demo1234` si cargaste la demo). Rutas de Windows y macOS, variables de entorno y correo: [Instalación](#instalación).

---

## Características

| Módulo              | Descripción                                                                                                          |
| ------------------- | -------------------------------------------------------------------------------------------------------------------- |
| **Almacén**         | Gestión de productos con stock, precios, imágenes y categorías                                                       |
| **Ventas**          | POS wizard (Cliente → Carrito → Cobro), venta sin cliente ("Consumidor final"), cobro único/mixto y comprobantes PDF |
| **Compras**         | Registro de compras a proveedores con actualización automática de stock                                              |
| **Devoluciones**    | Devoluciones parciales de ventas con reingreso de stock y registro de quién las hizo                                 |
| **Métodos de pago** | Catálogo configurable de formas de pago para el cobro único o mixto                                                  |
| **Inventario**      | Alertas de stock bajo, barras de progreso y ajustes manuales con historial                                           |
| **Reportes**        | Ventas, compras, top productos y clientes por período; export PDF / CSV / Excel                                      |
| **Auditoría**       | Registro de operaciones sensibles (creación, edición, eliminación, login, exportaciones y más) con KPIs y filtros    |
| **Clientes**        | Base de datos de clientes con historial de compras                                                                   |
| **Proveedores**     | Gestión de proveedores y datos de contacto                                                                           |
| **Usuarios**        | Administración de cuentas con roles y permisos granulares                                                            |
| **Permisos**        | Catálogo de permisos y asignación por rol (RBAC) desde la UI, sin editar el seeder                                   |
| **Perfil**          | Edición de datos y cambio de contraseña para cualquier rol                                                           |

---

## Capturas

### Dashboard

Panel principal con KPIs del mes, flujo de ventas vs. compras, top productos y últimas ventas.

![Dashboard](docs/screenshots/screenshot-dashboard.png)

---

### Ventas

Listado de ventas registradas, con acceso rápido al detalle, impresión de comprobante PDF y eliminación.

![Ventas](docs/screenshots/screenshot-pos.png)

---

### Almacén

Catálogo de productos con stock, categoría y precio de venta; alertas visuales cuando el stock está bajo el mínimo.

![Almacén](docs/screenshots/screenshot-productos.png)

---

### Compras

Historial de compras a proveedores, con actualización automática de stock al registrar cada una.

![Compras](docs/screenshots/screenshot-compras.png)

---

## Stack Tecnológico

| Capa              | Tecnología                                                                     |
| ----------------- | ------------------------------------------------------------------------------ |
| **Backend**       | PHP 8.4+ — MVC custom con PSR-4 vía Composer (sin framework)                   |
| **Base de datos** | MariaDB 10.4+ con PDO y prepared statements (MySQL 8.4 sin probar)             |
| **Frontend**      | AdminLTE 3.2.0, Bootstrap 4, jQuery, DataTables, SweetAlert2                   |
| **PDF**           | TCPDF (`tecnickcom/tcpdf`) — comprobantes y reportes                           |
| **Email**         | PHPMailer (`phpmailer/phpmailer`) — SMTP Gmail con App Password                |
| **Testing**       | PHPUnit 11.x — suites Unit e Integration (SQLite in-memory); CI GitHub Actions |

---

## Requisitos

- PHP 8.4.1 o superior con extensiones `curl`, `pdo_mysql`, `gd`, `mbstring`, `fileinfo`, `json`
- MariaDB 10.4+ (verificado en 10.4 y 10.11). MySQL 8.4 está previsto pero sin verificar
- Apache 2.4+ (incluido en XAMPP)
- Composer

---

## Instalación

### 1. Clonar el repositorio

```bash
# Linux
git clone <url> /opt/lampp/htdocs/Sistema_de_Ventas_PHP

# Windows
git clone <url> C:\xampp\htdocs\Sistema_de_Ventas_PHP

# macOS
git clone <url> /Applications/XAMPP/htdocs/Sistema_de_Ventas_PHP
```

### 2. Instalar dependencias

```bash
composer install
```

### 3. Crear e importar la base de datos

**Linux / macOS:**

```bash
mysql -u root -p -e "CREATE DATABASE sistemadeventas;"
mysql -u root -p sistemadeventas < database/schema.sql
mysql -u root -p sistemadeventas < database/seeder.sql
```

**Windows** (desde `C:\xampp\mysql\bin\`):

```bat
mysql -u root -p -e "CREATE DATABASE sistemadeventas;"
mysql -u root -p sistemadeventas < C:\xampp\htdocs\Sistema_de_Ventas_PHP\database\schema.sql
mysql -u root -p sistemadeventas < C:\xampp\htdocs\Sistema_de_Ventas_PHP\database\seeder.sql
```

El seeder crea los siguientes usuarios de prueba:

| Rol           | Email                 | Contraseña   |
| ------------- | --------------------- | ------------ |
| Administrador | admin@sistema.com     | admin123     |
| Vendedor      | vendedor@sistema.com  | vendedor123  |
| Comprador     | comprador@sistema.com | comprador123 |

> Solo para desarrollo. Para producción usa `database/seeder_produccion.sql` (sin datos demo ni usuarios) y
> sigue [docs/guides/despliegue.md](docs/guides/despliegue.md).

### 4. Configurar variables de entorno

```bash
cp .env.example .env
```

Variables mínimas:

```dotenv
DB_HOST=localhost
DB_NAME=sistemadeventas
DB_USER=root
DB_PASS=
APP_URL=http://localhost/Sistema_de_Ventas_PHP/public
APP_TIMEZONE=America/La_Paz   # también se aplica como zona horaria de la sesión de MySQL
APP_NAME=Operta               # nombre del producto en el menú, el título, los PDF y los correos
BUSINESS_ADDRESS="Av. Ejemplo 123"   # encabezado del comprobante de venta y del comprobante de compra (con espacios, entre comillas)
BUSINESS_PHONES="3000000 - 70000000"
BUSINESS_CITY="SANTA CRUZ - BOLIVIA"
APP_DEBUG=false
SESSION_LIFETIME=60
REMEMBER_LIFETIME=14
```

Para habilitar el restablecimiento de contraseña por email:

```dotenv
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=tu_email@gmail.com
MAIL_PASSWORD=xxxx_xxxx_xxxx_xxxx
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=tu_email@gmail.com
MAIL_FROM_NAME="Operta"
```

> `APP_URL` debe incluir `/public`. `MAIL_PASSWORD` debe ser una **Contraseña de Aplicación** de Google, no la contraseña de la cuenta.

### 5. Permisos de directorio (Linux / macOS)

```bash
chmod 755 public/uploads/products/
```

### 6. Iniciar el servidor

**Linux:** `sudo /opt/lampp/lampp start`

**Windows:** Abrir `xampp-control.exe` e iniciar Apache y MySQL.

**macOS:** `sudo /Applications/XAMPP/xamppfiles/xampp start`

Acceder en: `http://localhost/Sistema_de_Ventas_PHP/public/`

### 7. Datos de demostración (opcional, solo local)

Para probar el sistema con un minimarket de ejemplo (6 meses de ventas, compras, clientes y productos bajo el stock mínimo):

```bash
php database/seed_demo.php           # carga o reemplaza la demo
php database/seed_demo.php --clean   # quita solo lo que cargó
```

Crea `demo.admin@demo.local` y `demo.vendedor@demo.local` (contraseña `demo1234`) y se niega a correr en producción. Detalle en [docs/guides/desarrollo.md](docs/guides/desarrollo.md).

---

## Actualización

Desde la 1.23.0 se necesita PHP 8.4.1 o superior con la extensión `curl`: actualiza PHP antes de desplegar y ejecuta
`composer install`.

De la 1.23.0 a la 1.23.1 no hay migraciones: ejecuta `composer install --no-dev` y sube `APP_VERSION` a `1.23.1` en `.env`.

Si ya tienes una versión anterior del sistema instalada, aplica las migraciones
pendientes sobre tu base de datos existente, en orden. Los archivos 003, 005,
006, 007, 008 y 009 son repetibles sin efectos; 001, 002, 004 y 010 se ejecutan
**una sola vez** (re-ejecutar una no-repetible daría error de duplicado o de
columna inexistente).

**Linux / macOS:**

```bash
mysql -u root -p sistemadeventas < database/migrations/001_permisos.sql
mysql -u root -p sistemadeventas < database/migrations/002_ventas_id_usuario.sql
mysql -u root -p sistemadeventas < database/migrations/003_permisos_version.sql
mysql -u root -p sistemadeventas < database/migrations/004_view_purchases_all.sql
mysql -u root -p sistemadeventas < database/migrations/005_reports_admin_only.sql
mysql -u root -p sistemadeventas < database/migrations/006_carrito_precio_unitario.sql
mysql -u root -p sistemadeventas < database/migrations/007_devoluciones.sql
mysql -u root -p sistemadeventas < database/migrations/008_formas_de_pago.sql
mysql -u root -p sistemadeventas < database/migrations/009_ventas_sin_cliente.sql
mysql -u root -p sistemadeventas < database/migrations/010_quitar_referencia_detalle_pagos.sql
mysql -u root -p sistemadeventas < database/migrations/011_pos_reservas.sql
mysql -u root -p sistemadeventas < database/migrations/012_integridad_unicos.sql
mysql -u root -p sistemadeventas < database/migrations/013_tokens_y_auth.sql
mysql -u root -p sistemadeventas < database/migrations/014_portabilidad_mysql84.sql
mysql -u root -p sistemadeventas < database/migrations/015_decodificar_entidades_html.sql
mysql -u root -p sistemadeventas < database/migrations/016_utf8mb4.sql
```

**Windows** (desde `C:\xampp\mysql\bin\`):

```bat
mysql -u root -p sistemadeventas < C:\xampp\htdocs\Sistema_de_Ventas_PHP\database\migrations\001_permisos.sql
mysql -u root -p sistemadeventas < C:\xampp\htdocs\Sistema_de_Ventas_PHP\database\migrations\002_ventas_id_usuario.sql
mysql -u root -p sistemadeventas < C:\xampp\htdocs\Sistema_de_Ventas_PHP\database\migrations\003_permisos_version.sql
mysql -u root -p sistemadeventas < C:\xampp\htdocs\Sistema_de_Ventas_PHP\database\migrations\004_view_purchases_all.sql
mysql -u root -p sistemadeventas < C:\xampp\htdocs\Sistema_de_Ventas_PHP\database\migrations\005_reports_admin_only.sql
mysql -u root -p sistemadeventas < C:\xampp\htdocs\Sistema_de_Ventas_PHP\database\migrations\006_carrito_precio_unitario.sql
mysql -u root -p sistemadeventas < C:\xampp\htdocs\Sistema_de_Ventas_PHP\database\migrations\007_devoluciones.sql
mysql -u root -p sistemadeventas < C:\xampp\htdocs\Sistema_de_Ventas_PHP\database\migrations\008_formas_de_pago.sql
mysql -u root -p sistemadeventas < C:\xampp\htdocs\Sistema_de_Ventas_PHP\database\migrations\009_ventas_sin_cliente.sql
mysql -u root -p sistemadeventas < C:\xampp\htdocs\Sistema_de_Ventas_PHP\database\migrations\010_quitar_referencia_detalle_pagos.sql
mysql -u root -p sistemadeventas < C:\xampp\htdocs\Sistema_de_Ventas_PHP\database\migrations\011_pos_reservas.sql
mysql -u root -p sistemadeventas < C:\xampp\htdocs\Sistema_de_Ventas_PHP\database\migrations\012_integridad_unicos.sql
mysql -u root -p sistemadeventas < C:\xampp\htdocs\Sistema_de_Ventas_PHP\database\migrations\013_tokens_y_auth.sql
mysql -u root -p sistemadeventas < C:\xampp\htdocs\Sistema_de_Ventas_PHP\database\migrations\014_portabilidad_mysql84.sql
mysql -u root -p sistemadeventas < C:\xampp\htdocs\Sistema_de_Ventas_PHP\database\migrations\015_decodificar_entidades_html.sql
mysql -u root -p sistemadeventas < C:\xampp\htdocs\Sistema_de_Ventas_PHP\database\migrations\016_utf8mb4.sql
```

> Si instalaste desde cero con la versión actual, la BD ya incluye todos los
> cambios y no necesitas ejecutar estas migraciones.
>
> La `015` (decodifica las entidades HTML que guardaban versiones anteriores) se ejecuta
> **una sola vez** y solo en bases que vienen de 1.19.0 o anteriores; a diferencia de las
> demás no es reejecutable.
>
> La `016` convierte las 20 tablas a `utf8mb4` / `utf8mb4_spanish_ci` (acepta emojis). Se ejecuta
> después de la `011` a la `014`, con respaldo y sin ventas en curso, y es reejecutable. Si el servidor
> no admite los índices más largos, aborta sin tocar nada.

---

## Control de Acceso

El sistema usa RBAC granular: cada ruta declara el permiso que requiere y el acceso se evalúa en tiempo de ejecución, sin comparaciones de nombre de rol hardcodeadas. Los permisos se administran desde la UI (`/permissions` para el catálogo, `/roles/permisos/{id}` para asignarlos a un rol) — los cambios se aplican a los usuarios activos de ese rol en su siguiente request, sin necesidad de re-login.

| Rol             | Acceso                                                                                |
| --------------- | ------------------------------------------------------------------------------------- |
| `Administrador` | Acceso completo a todos los módulos, incluidos reportes y auditoría                   |
| `Vendedor`      | Ventas, clientes y productos (lectura) — **solo sus propias ventas**                  |
| `Comprador`     | Compras, proveedores, productos (lectura) y categorías — **solo sus propias compras** |

**Scoping por usuario (`*_all`):** además de los permisos por módulo, `view_sales_all` y `view_purchases_all`
distinguen "ver todos los registros" de "ver solo los propios". Sin ellos, dashboard, listados y detalle
(`show`/`edit`/`destroy`) de ventas/compras se filtran automáticamente por `id_usuario` — un usuario no puede ver ni
modificar registros ajenos ni siquiera por URL directa. Solo Administrador los tiene por defecto; un rol nuevo sin
esos permisos queda scopeado a sus propios registros sin tocar código.

---

## Seguridad

- **SQL Injection** — 100% PDO con prepared statements; enteros interpolados con cast `(int)` explícito
- **CSRF** — token obligatorio en todos los formularios POST y endpoints AJAX
- **XSS** — `htmlspecialchars()` en todos los outputs HTML
- **Contraseñas** — `password_hash()` / `password_verify()` (BCRYPT); mínimo 8 caracteres al crear o cambiar una contraseña
- **Acceso a registros ajenos** — ventas y compras se filtran por `id_usuario` salvo permiso `*_all`; bloqueado
  también en `show`/`edit`/`update`/`destroy` para prevenir acceso por URL directa (IDOR), no solo en el listado
- **Escalada de privilegios** — gestionar usuarios o asignar permisos no habilita a otorgarse `is_superadmin`: solo
  un superusuario puede hacerlo, y también para editar o eliminar a un usuario/rol superusuario
- **Sesiones revalidadas en cada petición** — si la cuenta fue eliminada o su rol cambió, `Auth::check()` cierra la
  sesión o recarga los permisos desde BD, sin esperar al siguiente login
- **Stock negativo** — decremento con `AND stock >= ?` dentro de transacción; rollback si `rowCount() === 0`
- **Totales** — calculados server-side desde la BD dentro de la transacción; el valor del POST se ignora
- **Rate limiting** — los intentos de login se registran en BD y, pasado el umbral por correo o por IP dentro de la ventana, se bloquean sin verificar la contraseña (por defecto 5 por correo y 20 por IP en 15 minutos; ajustable por `.env`)
- **"Recordarme"** — cookie httponly/samesite=Strict con token SHA-256 rotado en cada auto-login
- **Timeout de sesión** — expiración por inactividad configurable (default: 60 minutos)
- **Restablecimiento de contraseña** — token `bin2hex(random_bytes(32))`, expiración 1 hora, un solo uso

Para reportar una vulnerabilidad, sigue [SECURITY.md](SECURITY.md).

---

## Testing

```bash
composer test             # todas las suites
composer test:unit        # Unit — lógica pura, sin BD (rápido, ideal pre-commit)
composer test:integration # Integration — SQLite in-memory
composer test:coverage    # con reporte de cobertura (requiere PCOV)
composer analyse          # PHPStan nivel 1 sobre app/ (con baseline)
composer lint             # comprueba PSR-12 (PHP-CS-Fixer)
composer format           # corrige el estilo
```

CI con GitHub Actions en PHP 8.4 (el mínimo declarado): un job de calidad con la suite Unit y otro de integración con MariaDB. Ver [docs/guides/testing.md](docs/guides/testing.md) para convenciones de testing.

---

## Documentación para Desarrolladores

| Archivo                                                                                                                                                              | Propósito                                                              |
| -------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------- |
| [AGENTS.md](AGENTS.md)                                                                                                                                               | Arquitectura MVC, stack, convenciones de código, prohibiciones         |
| [docs/constitution.md](docs/constitution.md)                                                                                                                         | Principios no negociables del proyecto (SDD)                           |
| [docs/roadmap.md](docs/roadmap.md)                                                                                                                                   | Hecho / en curso / backlog de features (SDD)                           |
| [docs/guides/desarrollo.md](docs/guides/desarrollo.md)                                                                                                               | Puesta en marcha local: XAMPP, BD, `.env`, permisos de archivos        |
| [docs/guides/arquitectura.md](docs/guides/arquitectura.md) · [docs/schema.md](docs/schema.md)                                                                        | Árbol de archivos, enrutamiento y esquema de BD                        |
| [docs/guides/autenticacion.md](docs/guides/autenticacion.md) · [docs/guides/frontend.md](docs/guides/frontend.md) · [docs/guides/testing.md](docs/guides/testing.md) | Detalle de permisos y sesión, frontend y testing                       |
| [docs/app-flow.md](docs/app-flow.md) · [docs/ux-brief.md](docs/ux-brief.md)                                                                                          | Recorridos de usuario y criterios de UX (derivados de las specs)       |
| [CLAUDE.md](CLAUDE.md)                                                                                                                                               | Instrucciones de Claude Code (skills y flujo SDD)                      |
| [PROMPTS.md](PROMPTS.md)                                                                                                                                             | Plantillas de prompts para agentes IA                                  |
| [CONTRIBUTING.md](CONTRIBUTING.md)                                                                                                                                   | Flujo de contribución: PRs, commits, testing                           |
| [docs/guides/despliegue.md](docs/guides/despliegue.md)                                                                                                               | Guía de despliegue en producción (hosting, Nginx, `.env`, BD)          |
| [brand/](brand/)                                                                                                                                                     | Logotipo de Operta: SVG, iconos web, guía de uso e imágenes para redes |
| [CHANGELOG.md](CHANGELOG.md)                                                                                                                                         | Historial de versiones                                                 |

> Lee [AGENTS.md](AGENTS.md) antes de contribuir — es la fuente de verdad del proyecto.

---

## Contribuciones

Lee [CONTRIBUTING.md](CONTRIBUTING.md) para el flujo completo. En resumen: abre un issue → fork → rama → código siguiendo [AGENTS.md](AGENTS.md) → PR con descripción clara.

---

<div align="center">

Distribuido bajo la **[Licencia MIT](LICENSE)**.

</div>
