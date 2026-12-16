# Política de seguridad

## Versiones con soporte

Solo se corrigen vulnerabilidades en la última versión publicada (ver [CHANGELOG.md](CHANGELOG.md)).

## Cómo reportar una vulnerabilidad

**No abras un issue público.** Usa el reporte privado de GitHub: pestaña **Security** del repositorio → **Report a vulnerability**.

Incluye, si puedes:

- La versión afectada y cómo se instaló (XAMPP, Apache, Nginx).
- Los pasos para reproducirlo y qué rol de usuario hace falta.
- El impacto que ves (acceso a datos ajenos, escalada de permisos, modificación de dinero o de stock).

Se confirma la recepción en unos días y se avisa cuando haya corrección. No publiques el detalle hasta entonces.

## Alcance

Entra en el alcance el código de este repositorio: autenticación y sesiones, permisos por rol, ventas, compras, devoluciones, inventario, subida de imágenes y exportaciones. Quedan fuera la configuración del servidor de quien lo despliega (HTTPS, firewall, permisos de archivos) y los fallos de dependencias de terceros que ya tienen aviso público; para esos, actualiza la dependencia.

## Lo que ya está cubierto

Las defensas del sistema (CSRF, consultas preparadas, control por permisos, límite de intentos de login, sesiones revalidadas) están descritas en la sección [Seguridad del README](README.md#seguridad) y en [docs/guides/autenticacion.md](docs/guides/autenticacion.md).
