# Despliegue en producción

Guía para publicar el sistema fuera de XAMPP. Instalación local: [README](../../README.md).

> **Verificado:** `schema.sql` + `seeder_produccion.sql` en una BD vacía, y el ruteo de Apache con el docroot
> en `public/` y el sitio en la raíz del dominio. No se ha probado en un servidor real: la primera vez,
> valida cada paso y corrige esta guía.

## 1. Dónde alojarlo

| Opción                                             | Cuándo                                                               | Notas                                                        |
| -------------------------------------------------- | -------------------------------------------------------------------- | ------------------------------------------------------------ |
| **VPS Linux** (Ubuntu + Nginx + PHP-FPM + MariaDB) | Recomendada: control total, HTTPS con Let's Encrypt, backups propios | Pide más administración                                      |
| **Hosting compartido** (Hostinger, cPanel)         | El más simple y barato; Apache con `.htaccess`                       | Comprueba que puedes apuntar el docroot a `public/` (ver §3) |

Requisitos: PHP 8.4.1 o superior (CI prueba 8.4) con `curl`, `pdo_mysql`, `gd`, `mbstring`, `fileinfo`, `json`;
MariaDB 10.4 o superior (las pruebas actuales usan 10.11, en local y en CI; 10.4 ya no tiene cobertura). MySQL 8.4 es objetivo de compatibilidad
(las migraciones 012, 014 y 016 están escritas para ambos motores) pero no tiene verificación automática
ni se ha probado: pruébalo en un entorno de pruebas antes de usarlo en producción.

## 2. Qué subir

Solo el artefacto de producción, sin `docs/`, `specs/`, `tests/`, `.github/`, los `.md` de desarrollo ni la configuración de herramientas
(`.gitattributes` ya los marca con `export-ignore`):

```bash
git archive --format=tar.gz -o sistema.tar.gz 1.23.1   # tag sin prefijo v
```

En el servidor: `composer install --no-dev --optimize-autoloader`. No subas `vendor/` de desarrollo ni `.env`.

## 3. Docroot = `public/`

El servidor web debe servir **solo** `public/`. Fuera de él quedan `.env`, `app/`, `database/` y `vendor/`;
si el docroot es la raíz del proyecto, se exponen las credenciales.

- **VPS:** `root /var/www/sistema/public;` (ver §6).
- **Hosting compartido:** cambia el document root del dominio a `.../public` desde el panel. Si el panel no
  lo permite, deja el proyecto fuera de `public_html` y haz que `public_html` apunte a `public/` (enlace
  simbólico, si el proveedor lo permite). No copies el proyecto entero dentro de `public_html`.

`public/.htaccess` no fija `RewriteBase`, así que funciona igual en la raíz del dominio (producción) que en
un subdirectorio (XAMPP). En ese caso `APP_URL` debe llevar la ruta (`.../Sistema_de_Ventas_PHP/public`).

## 4. Base de datos

```bash
mysql -u root -p -e "CREATE DATABASE sistemadeventas CHARACTER SET utf8mb4;"
mysql -u root -p sistemadeventas < database/schema.sql
```

Crea un usuario de MySQL propio, con contraseña fuerte y permisos solo sobre esa BD (no uses `root`).

`schema.sql` solo crea las tablas. Carga después el catálogo que la aplicación necesita (3 roles, 27 permisos,
permisos por rol y 4 métodos de pago), **sin datos demo ni usuarios**:

```bash
mysql -u usuario_propio -p sistemadeventas < database/seeder_produccion.sql
```

No uses `database/seeder.sql` en producción: es para desarrollo y crea usuarios con contraseñas conocidas.

**Primer administrador** (la BD queda sin usuarios). Genera el hash sin dejar la contraseña en el historial
del shell y crea el usuario:

```bash
php -r 'echo password_hash(trim(fgets(STDIN)), PASSWORD_DEFAULT, ["cost" => 10]), "\n";'   # escribe la contraseña y Enter
```

```sql
INSERT INTO tb_usuarios (nombres, email, password_user, id_rol)
VALUES ('Tu nombre', 'tu@correo.com', '<hash>',
        (SELECT id_rol FROM tb_roles WHERE rol = 'Administrador'));
```

Usa un correo en minúsculas y una contraseña de al menos 8 caracteres. Luego crea desde la app los
usuarios de Vendedor y Comprador.

**Migraciones:** una instalación nueva con `schema.sql` ya las incluye; no las ejecutes. Al actualizar,
aplica en orden solo las posteriores a tu versión (lista y reglas en el README, § Actualización). La `015`
se ejecuta una sola vez y aparte.

La `016` pasa las 20 tablas a `utf8mb4` con colación `utf8mb4_spanish_ci` (acepta emojis y otros caracteres de
4 bytes):

- Ejecútala después de la `011` a la `014` (sin ellas aborta sin tocar nada) y con las tablas ya existentes.
- Haz un respaldo antes y ejecútala con la app detenida o sin ventas en curso: reescribe las tablas y las bloquea
  mientras dura la conversión. El usuario de la BD necesita privilegios sobre todas las tablas.
- Es reejecutable: una base ya convertida no cambia y una interrumpida retoma lo pendiente.
- Lee el mensaje si aborta. Antes de modificar nada comprueba que cada índice sobre texto quepa en el límite del
  servidor y que ningún valor único choque con la nueva colación; el aviso indica cuántas tablas lo impiden y la
  primera con su motivo. El motivo es una de estas palabras:
  - `indice`: un índice sobre texto no cabe en el límite del servidor (tabla con formato de fila antiguo,
    `COMPACT`/`REDUNDANT`). Conviértela a mano con `ALTER TABLE <tabla> ROW_FORMAT=DYNAMIC` y reejecuta.
  - `dup`: dos valores distintos de una columna única pasarían a ser iguales con la colación nueva (por ejemplo
    `ß` y `ss`). El aviso da `tabla.columna`; busca esos valores, corrígelos o elimina el duplicado y reejecuta.
  - Si la base no tiene aplicadas la `011` a la `014`, el aviso lo dice con todas las letras (`aplica primero 011 a 014`).
- Efecto visible: `ñ` y `n` pasan a distinguirse en las tablas que usaban una colación general (por ejemplo el
  nombre de un método de pago). Revertirla a `utf8` solo es seguro si no se guardó ningún carácter de 4 bytes.

## 5. `.env` de producción

Cópialo de `.env.example` en el servidor; nunca va al repositorio.

```dotenv
DB_HOST=localhost
DB_NAME=sistemadeventas
DB_USER=usuario_propio
DB_PASS=contraseña_fuerte
APP_URL=https://tudominio.com        # sin /public si el docroot ya es public/
APP_TIMEZONE=America/La_Paz
APP_NAME=Operta                       # nombre en el menú, el título, los PDF y los correos; sin la clave se usa «Sistema de Ventas»
BUSINESS_ADDRESS="Av. Ejemplo 123"     # dirección, teléfonos y ciudad del encabezado del comprobante de venta y de compra (entre comillas si llevan espacios)
BUSINESS_PHONES="3000000 - 70000000"
BUSINESS_CITY="SANTA CRUZ - BOLIVIA"
APP_VERSION=1.23.1                    # súbela en cada despliegue: invalida la caché de CSS/JS
APP_DEBUG=false
HSTS_MAX_AGE=86400                    # opcional; solo se envía si APP_URL es https://
```

- `database/seed_demo.php` es solo para local: se niega a correr con `APP_ENV` de producción o una `APP_URL` que no sea `localhost`; en producción carga solo `seeder_produccion.sql`.
- `APP_DEBUG=false` siempre. Con `true` el enlace de restablecimiento se escribe en el log de PHP.
- Correo (restablecer contraseña): `MAIL_*` con una **Contraseña de Aplicación** de Google.
- `chmod 640 .env` y propietario el usuario del servidor web.
- **Lista blanca de columnas:** los modelos solo escriben las columnas que declaran en `$createColumns`/`$updateColumns`. Si despliegas código propio que añade una columna a un formulario, añádela también a la lista de su modelo; si no, la escritura falla con un error 500 registrado en el log.
- **Zona horaria:** `Database` fija `time_zone` de la sesión MySQL al desplazamiento de `APP_TIMEZONE`. En una
  BD nueva no hay nada que hacer. Si migras una BD con datos guardados en otra zona, esas filas se verán
  desplazadas y habría que convertirlas (`CONVERT_TZ`) antes de abrir.

## 6. Nginx (VPS)

Nginx ignora `.htaccess`, así que hay que replicar sus reglas, sobre todo impedir PHP en `uploads/`:

```nginx
server {
    listen 443 ssl http2;
    server_name tudominio.com;
    root /var/www/sistema/public;
    index index.php;

    location / { try_files $uri $uri/ /index.php?$query_string; }

    # Subidas: solo imágenes, jamás código
    location ^~ /uploads/ {
        location ~ \.(php[0-9]?|phtml|phar|pht|phps)$ { return 403; }
        autoindex off;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
    }

    location ~ /\.(?!well-known) { deny all; }
}
server { listen 80; server_name tudominio.com; return 301 https://$host$request_uri; }
```

Con `APP_URL=https://…` la cookie de sesión sale con `Secure` y la respuesta con `Strict-Transport-Security`
(`HSTS_MAX_AGE`, 86400 s por defecto; súbelo cuando HTTPS esté estable, no lleva `includeSubDomains` ni `preload`).
El proyecto no soporta proxies inversos ni balanceadores: ignora `X-Forwarded-*` y toma la IP de `REMOTE_ADDR`; tras
un proxy todos los clientes compartirían el contador `LOGIN_MAX_PER_IP`.

## 7. Permisos de archivos

- Código de solo lectura para el usuario web; escritura únicamente en `public/uploads/products/` (`755`).
- Comprueba que `public/uploads/products/.htaccess` llegó al servidor (está versionado).

## 8. Checklist antes de abrir

- [ ] `https://tudominio.com/.env` y `/app/…` responden 404/403 (docroot correcto)
- [ ] Un `.php` subido a `uploads/products/` no se ejecuta
- [ ] Cargado `seeder_produccion.sql` (no `seeder.sql`) y primer administrador creado
- [ ] `APP_DEBUG=false`, HTTPS activo, `APP_URL` con `https://`
- [ ] Login, venta de prueba, comprobante PDF y envío de correo de restablecimiento funcionan
- [ ] Primer backup hecho y **restauración probada**

## 9. Operación

- **Backups:** `mysqldump --single-transaction sistemadeventas | gzip` a diario (cron) con copia fuera del
  servidor, y copia de `public/uploads/`. Sin backup, un borrado es permanente.
- **Actualizar:** backup → subir el nuevo artefacto → `composer install --no-dev` → migraciones pendientes →
  subir `APP_VERSION` en `.env` → comprobar login y una venta.
- **Logs:** revisa el `error_log` de PHP y el log de actividad de la app (`/activity-log`).
- **Deploy por SSH:** el runner sube los archivos por `rsync`/`scp`; el servidor no hace `git pull` ni guarda
  credenciales del repositorio.
