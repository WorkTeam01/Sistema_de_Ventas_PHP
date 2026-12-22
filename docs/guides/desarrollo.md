# Desarrollo local

> Puesta en marcha, base de datos, `.env` y permisos de archivos. Reglas de código en [AGENTS.md](../../AGENTS.md); despliegue en producción en [despliegue.md](despliegue.md).

## Ejecutar la Aplicación

Proyecto basado en XAMPP — Apache sirve los archivos directamente.

**Instalación de dependencias (primera vez):**

```bash
composer install
cp .env.example .env   # editar con credenciales reales
```

**Linux** — `/opt/lampp/htdocs/Sistema_de_Ventas_PHP/`

```bash
sudo /opt/lampp/lampp start
# o servicios individuales:
sudo /opt/lampp/bin/apachectl start
sudo /opt/lampp/bin/mysql start
```

**Windows** — `C:\xampp\htdocs\Sistema_de_Ventas_PHP\` — usar `xampp-control.exe`
o `C:\xampp\xampp_start.exe` (CMD como administrador).

**macOS** — `/Applications/XAMPP/htdocs/Sistema_de_Ventas_PHP/`

```bash
sudo /Applications/XAMPP/xamppfiles/xampp start
```

**Acceder a la app:** `http://localhost/Sistema_de_Ventas_PHP/public/`

> Ajustar `APP_URL` en `.env` si el nombre del directorio difiere. Debe incluir `/public`.
> El docroot de producción debe apuntar a `public/` — `docs/` y `specs/` no se despliegan.

---

## Configuración de Base de Datos

**Linux/macOS:**

```bash
mysql -u root -p -e "CREATE DATABASE sistemadeventas;"
mysql -u root -p sistemadeventas < database/schema.sql
mysql -u root -p sistemadeventas < database/seeder.sql
```

**Windows** (desde `C:\xampp\mysql\bin\`): mismos comandos con rutas absolutas a
`database\schema.sql` y `database\seeder.sql`.

Para producción no uses `seeder.sql`: carga `database/seeder_produccion.sql` (solo catálogo, sin usuarios) y
sigue [despliegue.md](despliegue.md).

Usuarios de prueba que crea el seeder de desarrollo:

- `admin@sistema.com` / `admin123`
- `vendedor@sistema.com` / `vendedor123`
- `comprador@sistema.com` / `comprador123`

### Datos de demostración (minimarket)

`database/seed_demo.php` carga un minimarket boliviano con 6 meses de historial hasta hoy: 22 productos de
abarrotes, bebidas, snacks, limpieza y cuidado personal; unos 1400 ventas (con y sin cliente, algunas con dos
métodos de pago), compras de reposición, 14 clientes, 3 proveedores y varios productos bajo el stock mínimo. Las
fechas son relativas al día en que lo corres y cada mes vende más de lo que compra.

```bash
php database/seed_demo.php           # carga; si ya había una carga anterior, la reemplaza
php database/seed_demo.php --clean   # quita solo lo que cargó este script
```

- Necesita un esquema ya importado con roles y métodos de pago (`schema.sql` y `seeder.sql` o `seeder_produccion.sql`).
- Crea los usuarios `demo.admin@demo.local` (Administrador) y `demo.vendedor@demo.local` (Vendedor), ambos con
  contraseña `demo1234`.
- Se niega a correr si `APP_ENV` es `production`, `prod` o `staging`, o si `APP_URL` no apunta a `localhost`.
- No borra datos ajenos: reconoce lo suyo por el prefijo `DM-` en el código de producto y por el dominio
  `@demo.local` en usuarios, clientes y proveedores. Los datos de `seeder.sql` siguen ahí, así que el panel los
  mezcla con los de abarrotes; para ver solo el minimarket, importa `schema.sql` y `seeder_produccion.sql` en una
  base vacía y corre el script.
- Escribe con SQL directo y no con los modelos: los modelos fechan siempre con `NOW()` y aquí hace falta un
  historial con fechas pasadas. Reproduce sus invariantes (precio congelado por línea, total igual a la suma de
  las líneas y de los pagos, stock que cuadra con compras y ventas) y no registra auditoría.
- Las reservas del POS que usó para numerar las ventas no se borran con `--clean`: su secuencia no debe retroceder.

---

## Configuración (.env)

Ver `.env.example` para el listado completo. Claves relevantes:

- `APP_DEBUG=true` solo escribe el enlace de restablecimiento en el log de errores de PHP
  (`error_log`) además de enviarlo por email; **nunca** se muestra en pantalla. Usar `false` en producción.
- `MAIL_PASSWORD` debe ser una **Contraseña de Aplicación** de Google.
- `APP_NAME` — nombre del producto en el menú, el título, los PDF y los correos (sin la clave se usa «Sistema de Ventas», para que una instalación existente no cambie de marca al actualizar; `.env.example` trae `Operta`).
- `APP_CURRENCY_SYMBOL` — símbolo de moneda (default `Bs.`).
- `BUSINESS_ADDRESS`, `BUSINESS_PHONES`, `BUSINESS_CITY` — dirección, teléfonos y ciudad del encabezado del comprobante de venta y del comprobante de compra. Sin la clave se conserva el valor anterior (para no alterar una instalación existente); con la clave vacía se omite la línea. Los valores con espacios van entre comillas: phpdotenv responde 500 si no.
- `SESSION_LIFETIME` / `REMEMBER_LIFETIME` — minutos de inactividad (default 60) / días de "recordarme" (default 14).
- `LOGIN_MAX_PER_EMAIL`, `LOGIN_MAX_PER_IP`, `LOGIN_WINDOW_MINUTES`, `RESET_TOKEN_MINUTES`,
  `RESET_COOLDOWN_MINUTES`, `RESET_MAX_PER_IP_HOUR` — umbrales de login y restablecimiento (opcionales; un valor
  fuera de rango se ignora). Detalle y rangos en [autenticacion.md](autenticacion.md).

`public/index.php` carga `.env` vía phpdotenv y expone `BASE_PATH`, `BASE_URL`,
`$pdo`, `$Año`, `$fechaHora`.

---

## Permisos de Archivos

```bash
chmod 755 public/uploads/products/   # directorio de carga de imágenes
```

## Testing (comandos)

```bash
composer test             # todas las suites
composer test:unit        # solo Unit (rápido, ideal pre-commit)
composer test:integration # solo Integration (SQLite in-memory)
composer test:coverage    # con reporte de cobertura (requiere PCOV o Xdebug)
composer analyse          # PHPStan nivel 1 sobre app/ (con baseline)
composer lint             # comprueba PSR-12 (PHP-CS-Fixer)
composer format           # corrige el estilo
```

> Convenciones de testing (suites, `RefreshDatabase`, sincronización del schema
> SQLite, qué no se testea, tests contra MariaDB real) están en
> [testing.md](testing.md).
