# Operta — guía de uso del logotipo

Este directorio es la fuente del logotipo y no se despliega; la app usa copias en `public/`.

El símbolo es un recibo cuya ventana es la O de Operta. Un solo color, una sola forma.

## Archivos

| Archivo                                                               | Uso                                                                                                                                       |
| --------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------- |
| `svg/operta-symbol.svg`                                               | Símbolo en índigo, fondo claro. Tamaño de 32 px o más.                                                                                    |
| `svg/operta-symbol-small.svg`                                         | Corte para 16–31 px (favicon, pestañas): una sola línea y la O más grande.                                                                |
| `svg/operta-symbol-black.svg` / `svg/operta-symbol-white.svg`         | Una tinta: impresos, sellos, fondo oscuro.                                                                                                |
| `svg/operta-horizontal.svg`                                           | Símbolo y nombre en fila, fondo claro. Uso principal.                                                                                     |
| `svg/operta-horizontal-dark.svg`                                      | Igual, para fondo oscuro (`#0F172A`).                                                                                                     |
| `svg/operta-horizontal-black.svg` / `svg/operta-horizontal-white.svg` | Una tinta.                                                                                                                                |
| `svg/operta-stacked.svg`                                              | Símbolo sobre el nombre: avatares, portadas, hoja de sellos.                                                                              |
| `web/`                                                                | Favicon SVG, iconos 192/512, icono enmascarable, `site.webmanifest` y `head-snippet.html`. El `.ico`, el `apple-touch-icon` y los PNG pequeños se generan con `export_variants.py --web-icons`; la app usa los de `public/`. |
| `png/`                                                                | Vistas previas a 512 px.                                                                                                                  |
| `public/img/`, `public/favicon.ico`                                   | Copias que usa la app (recorte ajustado del símbolo, logotipo horizontal del login, `.ico` y `apple-touch-icon`; el PNG de los PDF lleva fondo blanco). Si cambia el logotipo, hay que regenerarlas. |
| `tablero.html` / `tablero.png`                                        | Tablero de presentación con aplicaciones. Los datos de la tarjeta de visita (nombre y correo) son de relleno.                             |
| `social-preview.png`                                                  | Imagen de 1280×640 para Settings → Social preview del repositorio (se sube a mano). Logotipo y lema del README sobre `#F8FAFC`. |
| `linkedin-destacado.png`                                              | Miniatura de 1200×627 para el enlace del repositorio en Destacados de LinkedIn. Mismo diseño que el social preview. |

El nombre está trazado a partir de Inter SemiBold (licencia OFL, apta para logotipos). No hay texto vivo en los SVG.

## Color

| Rol                              | HEX       | RGB             | CMYK aprox.      |
| -------------------------------- | --------- | --------------- | ---------------- |
| Índigo (marca)                   | `#4338CA` | 67 · 56 · 202   | 67 · 72 · 0 · 21 |
| Tinta (texto del nombre)         | `#0F172A` | 15 · 23 · 42    | —                |
| Blanco                           | `#FFFFFF` | 255 · 255 · 255 | —                |
| Índigo claro (solo sobre oscuro) | `#818CF8` | 129 · 140 · 248 | —                |

Contrastes medidos: índigo sobre blanco 7,9:1; blanco sobre índigo 7,9:1; tinta sobre blanco 17,9:1; índigo claro sobre `#0F172A` 6,0:1. El CMYK es una conversión aproximada: no hay Pantone asignado.

## Espacio y tamaño

- Espacio libre alrededor: un cuarto del alto del símbolo por cada lado.
- Símbolo completo: desde 32 px. Entre 16 y 31 px, el corte pequeño.
- Horizontal: desde 120 px de ancho. Por debajo, solo el símbolo.
- El símbolo nunca se escala por separado del nombre dentro de un lockup.

## Fondos

- Claro: versión índigo.
- Oscuro: versión blanca (`-dark`, `-white`).
- Sobre el índigo de marca: versión blanca.
- Foto o patrón: versión de una tinta y comprobar el contraste a ojo.

## No hacer

- Cambiar los colores, añadir degradados, sombras o contornos.
- Girar, inclinar o estirar el símbolo.
- Rellenar la O o quitar el zigzag inferior.
- Poner el símbolo índigo sobre un fondo oscuro o sobre el índigo de marca.
- Cambiar la tipografía del nombre.

## Antes de usarlo públicamente

- Confirmar a mano el nombre en Instagram, TikTok, Play Store y SENAPI (existe `@operta.as`, un software de gestión de propiedades).
- Este kit no incluye una búsqueda de marca registrada; eso lo confirma un profesional.
