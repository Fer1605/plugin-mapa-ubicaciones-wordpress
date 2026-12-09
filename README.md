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
- Los mapas que se pasan desde LocateAndFilter quedan **idénticos** (mismo
  HTML, mismas clases, mismo comportamiento) sin depender de LocateAndFilter:
  ver «Modo plantilla».

## Instalar

Desde el último release de GitHub, por WP-CLI:

```bash
wp plugin install https://github.com/Fer1605/plugin-mapa-ubicaciones-wordpress/releases/latest/download/mapa-ubicaciones.zip --force --activate
```

O en el admin: Plugins → Añadir nuevo → Subir plugin, con ese mismo zip.
`--force` reemplaza una versión anterior sin tocar los datos.

Para publicar una versión nueva: subir el número en `mapa-ubicaciones.php`
(cabecera y `MDU_VERSION`), commit en `main` y
`git archive --format=zip --prefix=mapa-ubicaciones/ -o mapa-ubicaciones.zip HEAD`
+ `gh release create vX.Y.Z mapa-ubicaciones.zip --target main`.

## Cómo se usa

1. **Mapa de ubicaciones → Añadir ubicación.** Nombre, latitud y longitud. El
   mapa pequeño de abajo muestra dónde cae el punto. Lo demás es opcional:
   dirección, teléfono, horario, correo, sitio web, Instagram, texto adicional,
   imagen destacada, categoría y tipo. Instagram admite varios perfiles, uno
   por renglón, y «Nombre :: enlace» para que salga ese nombre.
2. **Mapa de ubicaciones → Mapas → Añadir mapa.** Se eligen los ajustes y se
   guarda.
3. Se copia el código de la caja **«Cómo insertarlo»** (por ejemplo
   `[mapa_ubicaciones id="12"]`) y se pega en un widget **Shortcode** de Elementor.

El orden de la lista sale del campo **Orden** de cada ubicación (el número más
bajo va primero). Por defecto, la primera ubicación de la lista aparece con su
ventanita abierta (se apaga en la pestaña «Ventanita»).

## Página de cada ubicación (opcional)

Por defecto las ubicaciones solo salen en los mapas: no tienen página propia
ni aparecen en el sitemap. Si el sitio necesita una página por ubicación (una
por sucursal, por ejemplo), en **Mapa de ubicaciones → Ajustes** (solo
Administrador):

- **Cada ubicación tiene su propia página**: la ubicación gana el editor de
  texto (el contenido de su página) y una dirección
  `sitio.com/<dirección>/<nombre-de-la-ubicación>/`.
- **Dirección de las páginas**: la parte del medio (por defecto `ubicacion`).
  Se respetan las mayúsculas, para conservar direcciones viejas como
  `/locateanythingMarker/…`. Cambiarla rompe las direcciones anteriores.

Las páginas se diseñan con una plantilla «Entrada individual» de Elementor con
la condición «Ubicaciones». Para el código del sitio, los datos de la ubicación
que se está viendo están en sus metadatos: `_mdu_lat`, `_mdu_lng`,
`_mdu_direccion`, `_mdu_telefono`, etc.

Desde WP-CLI: `wp mapa-ubicaciones paginas si --slug=sucursales` (o `no`).
`importar-laf` copia el nombre en la dirección y el texto de cada punto, así
que con la misma dirección las páginas de LocateAndFilter quedan en el mismo
lugar.

## Ajustes de cada mapa

| Sección | Qué se puede cambiar |
|---|---|
| Mapa | Alto en computadora y en teléfono · ver todas las ubicaciones o centro y zoom fijos · zoom al elegir una ubicación · zoom mínimo y máximo · zoom con la rueda del ratón |
| Ubicaciones y filtros | Qué categorías entran (por ejemplo, un mapa por marca) · orden manual o alfabético · filtro por **categoría** y filtro por **tipo**, cada uno como lista desplegable o como botones, con su título |
| Lista | A la izquierda, a la derecha o sin lista · ancho · ubicaciones por página · mostrar u ocultar cuántas ubicaciones hay y sus textos · mostrar en el mapa al hacer clic o al pasar el ratón · qué datos se ven · **botones de Waze y Google Maps, cada uno se enciende o se apaga** |
| Ventanita del pin | Abrir **al hacer clic o al pasar el ratón** · que la primera ubicación empiece abierta o no · qué datos se ven · **botones de Waze y Google Maps, cada uno se enciende o se apaga** · texto de cada botón · **ícono de cada botón** (trae los de Waze y Google Maps por defecto; se pueden cambiar por otros de la biblioteca de medios) |
| Pin | **Color del pin** · tamaño · **ícono dentro del pin** (SVG o PNG de la biblioteca de medios) · si no lleva ícono, un **círculo relleno con su propio color** · orilla oscura alrededor del pin (se puede quitar) · **agrupar los pines cercanos** en una burbuja con el número (al hacer clic se acerca) |
| Colores y letra | Color principal · títulos · texto · fondo de la lista · fondo de la ubicación seleccionada · bordes · redondeo de esquinas · tamaño de letra (la fuente es la del sitio) |

Los valores por defecto son los que más se repetían en los mapas que ya
teníamos: lista a la izquierda en un tercio del ancho, mapa de 500 px,
esquinas de 5 px y letra de 15 px.

Si las categorías tienen subcategorías (por ejemplo, municipios dentro de su
departamento), la lista desplegable las agrupa, y al elegir el departamento
entran todos sus municipios.

En teléfono todo va uno debajo del otro: filtros, mapa y lista.

Al elegir una ubicación, el mapa no salta: si está cerca y al mismo zoom se
desliza; si está lejos, vuela (se aleja, viaja y se acerca en 1,2 s) y la
ventanita se abre al llegar. El código de un sitio puede usar ese mismo
movimiento con `caja.mduIrA(punto, zoom, alTerminar)`.

## Pasar las ubicaciones desde LocateAndFilter

Con LocateAndFilter todavía instalado, por WP-CLI:

```bash
wp mapa-ubicaciones importar-laf --prueba
wp mapa-ubicaciones importar-laf
```

- `--prueba` solo dice cuántas ubicaciones crearía, sin crear nada.
- Copia nombre, latitud, longitud, orden, imagen destacada, categorías (con su
  jerarquía) y tipos. De los campos extra copia los que reconoce por su nombre:
  dirección, teléfono, horario, correo, sitio web e Instagram.
- El contenido de cada punto se **reparte en los campos de siempre**: el
  enlace `mailto:` o el correo suelto va a «Correo»; el enlace `tel:` o lo que
  sigue a «Tel:» va a «Teléfono»; lo que sigue a «Horario:» va a «Horario»; un
  nombre en negrita al inicio va a «Texto adicional»; el resto del texto va a
  «Dirección». Un salto de línea suelto se vuelve espacio (LocateAndFilter lo
  pintaba así); la línea en blanco separa renglones. El contenido original
  queda guardado tal cual para el modo plantilla.
- LocateAndFilter ordenaba la lista por fecha, del más nuevo al más viejo; el
  importador pone ese puesto en el campo **Orden**, para que el diseño propio
  del plugin salga en el mismo orden.
- El **extracto** de cada punto (`|excerpt|` en las plantillas de LocateAndFilter)
  se copia al extracto de la ubicación. En el panel del mapa se muestra con el
  dato «Resumen (extracto)», en la lista o en la ventanita (desde la 1.2.3).
- Los enlaces viejos de Waze y Maps **no** se copian: los botones se arman
  solos con la latitud y la longitud.
- **No borra ni cambia nada de LocateAndFilter**, y se puede correr dos veces
  sin duplicar.

- Desde la 1.1 también pasa **los mapas** (ver «Modo plantilla»): cada mapa
  de LocateAndFilter se vuelve un mapa de este plugin con la misma plantilla,
  los mismos ajustes y los mismos números de HTML. Los puntos guardan su fecha
  original (de ahí sale el orden de la lista), su id viejo y su pin.
- Los mapas de otra fuente que no sean ubicaciones (por ejemplo, entradas o un
  tipo propio del sitio) se saltan con un aviso: hay que verlos a mano.

Para puntos importados con una versión anterior, que tienen todo en «Texto
adicional»:

```bash
wp mapa-ubicaciones separar-campos --prueba
wp mapa-ubicaciones separar-campos
```

Solo toca los puntos cuyo «Texto adicional» sigue igual a lo importado; si
alguien ya lo editó, no lo cambia.

Después: comparar que se vea y funcione igual y, entonces, desactivar
LocateAndFilter. Los shortcodes viejos (`[LocateAndFilter map_id="…"]`,
`[LocateAndFilter_map …]`, `[LocateAndFilter_navlist …]`,
`[LocateAndFilter_filters …]`) siguen funcionando: con LocateAndFilter
desactivado, los responde este plugin con el mapa migrado.

## Modo plantilla (mapas migrados)

Para que el cambio de plugin no se note, un mapa migrado no usa el diseño
propio del plugin sino el que tenía:

- **El mismo HTML y las mismas clases**: `#map-container-ID`,
  `.map-nav-item`, `.map-nav-lists`, `.map-nav-results-found`,
  `.tui-pagination`, `.LA_filters`, `li.filter-…`, la clase `focus` del
  renglón elegido. El CSS propio de cada sitio (Elementor, tema hijo) sigue
  pegando sin tocarlo.
- **La misma plantilla de bloque, de renglón y de ventanita**, con los mismos
  campos `|campo|`. El renglón y la ventanita pasan por la misma lista de
  etiquetas permitidas que usaba LocateAndFilter; el bloque, por la de una
  entrada más formularios, SVG y `<style>`. Si al importar la limpieza quita
  algo (por ejemplo `data-search`, que LocateAndFilter también quitaba) o la
  plantilla usa `|post_link|` (las ubicaciones no tienen página), el
  importador lo avisa.
- **El mismo comportamiento**: abrir la ventanita al pasar el ratón o al hacer
  clic en el renglón, acercar el grupo de pines, mover el mapa el 65 % del alto
  de la ventanita, rehacer la lista al mover o acercar el mapa, filtros con su
  espera de 400 ms, paginación.
- **Los mismos pines**: los 11 básicos (imagen) y los de color con icono
  (`ion-…`). Los iconos usan Ionicons 2.0.1 de `code.ionicframework.com`, el
  mismo origen que usaba LocateAndFilter, y solo se cargan en los mapas que
  tienen esos pines.
- Los datos van en un `<script>` justo antes del bloque, donde los ponía
  LocateAndFilter (cambia los márgenes si el bloque dejara de ser el primer
  hijo).

**Qué se edita y dónde:**
- Lo que muestran la lista y la ventanita de un mapa migrado se edita en cada
  ubicación, en la caja **«Ficha en los mapas migrados»**: el texto
  (`|content|`) y un campo por cada `|marcador|` que usan las plantillas
  (calle, ciudad, teléfono…). El nombre, las coordenadas, la imagen y las
  categorías salen de los campos de siempre. Una ubicación nueva se agrega
  igual y entra en el mapa.
- Los campos de «Datos que se muestran» (teléfono, horario…) son los del
  diseño propio del plugin; **no** salen en un mapa migrado.
- Las plantillas y los ajustes del mapa migrado no tienen pantalla todavía:
  se traen con el importador. Para cambiarlos, por WP-CLI (`wp post meta`
  sobre `_mdu_plantilla`), con cuidado.

**Diferencias con el resto del plugin, a propósito:**
- La atribución de OpenStreetMap se esconde si así estaba el mapa en
  LocateAndFilter. La licencia de OpenStreetMap pide mostrarla; si se quiere
  cumplir, se enciende en el ajuste `atribucion` del mapa.
- Ionicons viene de un CDN (`code.ionicframework.com`) sin SRI; si ese sitio
  cae, los pines de color salen sin símbolo. Solo afecta a mapas con esos pines.

Se comprobó en local, con el mapa de Sidasa, contra LocateAndFilter 1.7.1:
mismas posiciones y medidas de los 62 elementos del bloque a 1280 y a 606 px,
misma ventanita, mismo desplazamiento del mapa, mismo resultado del buscador
propio del sitio y mismo comportamiento al acercar, al hacer clic en un pin y
en un grupo. El 8 de diciembre se migró Sidasa en su sitio real con el mismo
resultado, incluido el HTML de la lista (las coordenadas van con todos sus
decimales y las plantillas del renglón y la ventanita se aplanan como lo hacía
LocateAndFilter).

## Pasar un mapa migrado al diseño propio del plugin

Es lo que se prefiere: así casi todo se cambia desde el panel y no con código.
Se hizo con Sidasa el 8 de diciembre de 2026.

1. `wp mapa-ubicaciones separar-campos` si los puntos tienen todo en «Texto
   adicional».
2. Apagar el modo plantilla del mapa: `activo` en `false` dentro de
   `_mdu_plantilla` (guardar antes una copia de ese meta). Los shortcodes
   viejos siguen funcionando y ya pintan el diseño propio.
3. Llenar en el panel del mapa todo lo que se pueda: alto, ancho de la lista,
   centro y zoom, zoom al elegir, eventos, datos que se ven, botones, color y
   tamaño del pin, agrupar, colores, redondeo y letra.
4. Dejar en el código del sitio solo lo que el panel no hace (fuente, espacios
   finos, etiquetas como «Tel:», un buscador propio…), con selectores que
   empiecen por `.mdu ` para ganarle al CSS del plugin, que se carga después.

## Para el código propio de un sitio

Cuando el mapa termina de armarse, la caja `.mdu` lanza el evento
`mdu:listo` (sube por el documento) y guarda el mapa de Leaflet en
`caja.mduMapa` (además, `caja.mduConfig.zoomSeleccion` y `caja.mduIrA`). Con eso un sitio puede engancharse sin trucos:

- `caja.mduMostrar(id, mover)` abre la ubicación `id` (el ID de la entrada).
  Con `mover` en `false` no cambia el zoom: solo saca el pin de su burbuja si
  hace falta y abre la ventanita; con `true` hace lo mismo que la lista.
- Cada vez que se abre una ubicación (desde la lista, el pin o
  `mduMostrar`), la caja lanza `mdu:seleccion` con `e.detail.id`.

```js
document.addEventListener('mdu:listo', function (e) {
    var mapa = e.detail.mapa; // o e.target.mduMapa
});
```

Clases útiles: `.mdu__lateral` (columna de la lista), `.mdu__item`
(`.is-activo` la abierta), `.mdu-ficha__titulo`, `.mdu-dato--direccion`,
`--telefono`, `--correo`, `--horario`, `--web`, `--instagram` (un `<p>` por perfil), `--resumen`, `--texto`,
`.mdu-ficha--lista` / `.mdu-ficha--popup`, `.mdu-popup` (ventanita),
`.mdu-pin` y `.marker-cluster` (burbuja de agrupar).

## Seguridad

- Ninguna ruta pública: sin `wp_ajax_nopriv`, sin REST.
- Sin avisos a terceros: TOAST UI Pagination trae por defecto un aviso a
  Google Analytics; está apagado (`usageStatistics: false`). Las únicas
  peticiones externas son los mosaicos de OpenStreetMap y, en mapas con pines
  de icono, Ionicons.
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
includes/class-mdu-cli.php        wp mapa-ubicaciones importar-laf | separar-campos | paginas
includes/class-mdu-plantilla.php  Modo plantilla (mapas migrados)
includes/bloques/basic-*.html     Plantillas de bloque por defecto
assets/js/mapa-plantilla.js       El mapa del modo plantilla
assets/plantilla/                 CSS, pines y cargador del modo plantilla
assets/                            JS, CSS, íconos y Leaflet
```

## Licencia

GPL-2.0-or-later. Leaflet: BSD-2-Clause (ver `assets/vendor/leaflet/LICENSE`).
Leaflet.markercluster 1.4.1 y Leaflet.awesome-markers 2.0.1: MIT (ver su
`LICENSE`). TOAST UI Pagination 3.4.0: MIT (en la cabecera del archivo). El
CSS de `assets/plantilla/` y las plantillas de `includes/bloques/` vienen de
LocateAndFilter, que es GPL-2.0-or-later.
