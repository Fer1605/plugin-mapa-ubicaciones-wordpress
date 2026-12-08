# Mapa de Ubicaciones

Plugin de WordPress para mostrar ubicaciones en un mapa: cada punto con su
latitud y longitud, una lista al lado, filtros por categoría y botones de
**Waze** y **Google Maps** que se arman solos con las coordenadas.

Hecho para reemplazar a LocateAndFilter, que fue cerrado en WordPress.org el
4 de diciembre de 2026, con solo lo que de verdad se usaba en nuestros sitios.

- Mapa de OpenStreetMap con Leaflet: **sin llaves de API** y sin costo.
- **Sin endpoints públicos**: no abre ninguna ruta AJAX ni REST. Los datos van
  dentro de la página.
- Leaflet viene **dentro del plugin** (1.9.4), no de un CDN.

## Cómo se usa

1. **Mapa de ubicaciones → Añadir ubicación.** Nombre, latitud y longitud. El
   mapa pequeño de abajo muestra dónde cae el punto. Lo demás es opcional:
   dirección, teléfono, horario, correo, sitio web, Instagram, texto adicional,
   imagen destacada, categoría y tipo.
2. **Mapa de ubicaciones → Mapas → Añadir mapa.** Se eligen los ajustes y se
   guarda.
3. Se copia el código de la caja **«Cómo insertarlo»** (por ejemplo
   `[mapa_ubicaciones id="12"]`) y se pega en un widget **Shortcode** de Elementor.

El orden de la lista sale del campo **Orden** de cada ubicación (el número más
bajo va primero). **La primera ubicación de la lista siempre aparece con su
ventanita abierta.**

## Ajustes de cada mapa

| Sección | Qué se puede cambiar |
|---|---|
| Mapa | Alto en computadora y en teléfono · ver todas las ubicaciones o centro y zoom fijos · zoom al elegir una ubicación · zoom mínimo y máximo · zoom con la rueda del ratón |
| Ubicaciones y filtros | Qué categorías entran (por ejemplo, un mapa por marca) · orden manual o alfabético · filtro por **categoría** y filtro por **tipo**, cada uno como lista desplegable o como botones, con su título |
| Lista | A la izquierda, a la derecha o sin lista · ancho · ubicaciones por página · textos de resultados · mostrar en el mapa al hacer clic o al pasar el ratón · qué datos se ven · **botones de Waze y Google Maps, cada uno se enciende o se apaga** |
| Ventanita del pin | Abrir **al hacer clic o al pasar el ratón** · qué datos se ven · **botones de Waze y Google Maps, cada uno se enciende o se apaga** · texto de cada botón · **ícono de cada botón** (trae los de Waze y Google Maps por defecto; se pueden cambiar por otros de la biblioteca de medios) |
| Pin | **Color del pin** · tamaño · **ícono dentro del pin** (SVG o PNG de la biblioteca de medios) · si no lleva ícono, un **círculo relleno con su propio color** |
| Colores y letra | Color principal · títulos · texto · fondo de la lista · fondo de la ubicación seleccionada · bordes · redondeo de esquinas · tamaño de letra (la fuente es la del sitio) |

Los valores por defecto son los que más se repetían en los mapas que ya
teníamos: lista a la izquierda en un tercio del ancho, mapa de 500 px,
esquinas de 5 px y letra de 15 px.

Si las categorías tienen subcategorías (por ejemplo, municipios dentro de su
departamento), la lista desplegable las agrupa, y al elegir el departamento
entran todos sus municipios.

En teléfono todo va uno debajo del otro: filtros, mapa y lista.

## Pasar las ubicaciones desde LocateAndFilter

Con LocateAndFilter todavía instalado, por WP-CLI:

```bash
wp mapa-ubicaciones importar-laf --prueba
wp mapa-ubicaciones importar-laf
```

- `--prueba` solo dice cuántas ubicaciones crearía, sin crear nada.
- Copia nombre, latitud, longitud, orden, imagen destacada, categorías (con su
  jerarquía) y tipos. De los campos extra copia los que reconoce por su nombre:
  dirección, teléfono, horario, correo, sitio web e Instagram. El contenido de
  cada punto pasa a «Texto adicional».
- Los enlaces viejos de Waze y Maps **no** se copian: los botones se arman
  solos con la latitud y la longitud.
- **No borra ni cambia nada de LocateAndFilter**, y se puede correr dos veces
  sin duplicar.

Después: crear el mapa, comparar que se vea bien y, entonces, desactivar
LocateAndFilter.

## Seguridad

- Ninguna ruta pública: sin `wp_ajax_nopriv`, sin REST.
- Todo lo que se imprime pasa por `esc_html`, `esc_attr`, `esc_url` o
  `wp_kses`. El HTML de cada ubicación se arma en el servidor; el navegador
  solo lo coloca.
- Permisos propios (`edit_mdu_ubicaciones`, `edit_mdu_mapas`…): solo
  **Administrador y Editor** crean y editan ubicaciones y mapas. Autores y
  Colaboradores no ven el menú. Se dan al activar y se quitan al desactivar.
- Formularios del admin con nonce y `current_user_can( 'edit_post' )`.
- Cada ajuste se limpia según su tipo (número con mínimo y máximo, color
  hexadecimal, opción de una lista cerrada, imagen que quien guarda puede ver)
  y se vuelve a validar al leerlo.
- No salen en el mapa las ubicaciones con contraseña, borrador o privadas, ni
  las que no tienen coordenadas. Un mapa con contraseña no se muestra.
- Tope de 2000 ubicaciones por mapa.
- Los mosaicos vienen de OpenStreetMap (`tile.openstreetmap.org`). Su política
  de uso no admite sitios de mucho tráfico; para uno así conviene otro
  proveedor de mosaicos.
- Al borrar el plugin, las ubicaciones y mapas quedan en la base de datos, a
  propósito: así no se pierden si se reinstala.
- La revisión completa está en `AUDITORIA.md`.
- Las ubicaciones no tienen página propia (`public => false`): no salen en el
  sitemap ni en las búsquedas.

## Requisitos

WordPress 6.4 o superior y PHP 8.0 o superior.

## Archivos

```
mapa-ubicaciones.php            Arranque
includes/class-mdu-tipos.php      Ubicaciones, Mapas, Categorías y Tipos
includes/class-mdu-ajustes.php    Lista de ajustes, valores por defecto y limpieza
includes/class-mdu-admin-*.php    Pantallas del admin
includes/class-mdu-datos.php      Arma la ventanita, la lista y los filtros
includes/class-mdu-shortcode.php  [mapa_ubicaciones id="…"]
includes/class-mdu-cli.php        wp mapa-ubicaciones importar-laf
assets/                            JS, CSS, íconos y Leaflet
```

## Licencia

GPL-2.0-or-later. Leaflet: BSD-2-Clause (ver `assets/vendor/leaflet/LICENSE`).
