# Auditoría de seguridad y código — Mapa de Ubicaciones 1.0.0

Fecha: 7 de diciembre de 2026.

Se revisaron todos los archivos del plugin: 8 PHP, 3 JS, 2 CSS, 2 SVG y Leaflet.
Hubo dos revisiones independientes, una propia y otra de un segundo revisor que
no conocía la primera. Las dos coinciden.

Las pruebas se hicieron en un WordPress local, con usuarios y datos inventados
que después se borraron.

## Resumen

| Criticidad | Hallazgos | Corregidos |
|---|---|---|
| Crítico | 0 | — |
| Alto | 0 | — |
| Medio | 2 | 2 |
| Bajo | 10 | 8, y 2 documentados |

No hay inyección SQL, XSS ni CSRF, ni ninguna ruta pública (AJAX o REST). Lo
que había era de **permisos** y de **rendimiento**.

Las líneas citadas son las del código ya corregido.

---

## Medio

### M1. Un Autor podía publicar ubicaciones que salen en los mapas del sitio

**Dónde estaba:** `includes/class-mdu-tipos.php`, que usaba `capability_type => 'post'`.

**Problema e impacto:**
- Cualquier Autor creaba y publicaba ubicaciones y mapas. Un Colaborador creaba borradores.
- Un mapa sin filtro de categoría muestra todas las ubicaciones publicadas. Así, un Autor podía poner pines con enlaces externos (posible phishing), teléfonos e imágenes en páginas que controla el administrador.
- No había XSS, porque todo sale escapado.
- Verificado con un usuario Autor de prueba.

**Solución aplicada** (`class-mdu-tipos.php`, líneas 37–98, 124 y 150):
- Los dos tipos usan permisos propios: `edit_mdu_ubicaciones`, `edit_mdu_mapas`, etc.
- Solo los tienen **Administrador y Editor**. Se dan al activar el plugin y se quitan al desactivarlo.
- Si el plugin ya estaba activo, se dan una sola vez al cargar, por versión. Ese caso no pasa por la activación.
- Las categorías y los tipos se asignan con `edit_mdu_ubicaciones` y se crean con `manage_categories`.

**Comprobado:**
- Editor y Administrador: sí tienen los permisos.
- Autor y Colaborador: no.
- El admin ve el menú y edita el mapa igual que antes.

**Cambio visible:** Autores y Colaboradores ya no ven el menú «Mapa de ubicaciones». Es el objetivo de la corrección.

### M2. El mapa hacía dos consultas a la base por cada ubicación

**Dónde estaba:** `includes/class-mdu-datos.php`, en `wp_get_object_terms`, que no usa la caché.

**Impacto:** con 2000 ubicaciones serían unas 4000 consultas por cada visita a una página con mapa. Medido: 47 ubicaciones generaban 107 consultas.

**Solución aplicada:**
- `get_the_terms()` usa la caché que ya cargó la consulta (línea 104).
- Todas las imágenes destacadas se cargan en una sola consulta con `update_post_thumbnail_cache()` (línea 59).

**Comprobado:** con la caché vaciada, el mapa de prueba pasó de unas 2 consultas por ubicación a **9 consultas en total**.

---

## Bajo

### B1. Un Colaborador podía sacar la URL de imágenes privadas

**Dónde:** `includes/class-mdu-ajustes.php`, línea 167.

**Problema:** al elegir el ícono del pin o los de Waze y Maps solo se revisaba que el ID fuera una imagen, no que quien guarda pudiera verla.

**Solución:**
- Una imagen nueva solo se acepta con `current_user_can( 'read_post', $id )`.
- La que ya tenía el mapa se respeta, para que un Editor no borre la que puso un Administrador.
- M1 también cierra el camino: un Colaborador ya no edita mapas.

### B2. Las ubicaciones con contraseña salían completas en el mapa

**Dónde:** `includes/class-mdu-datos.php`, línea 31, y `includes/class-mdu-shortcode.php`, línea 38.

**Solución:**
- La consulta lleva `has_password => false`.
- Un mapa con contraseña no se muestra.

**Comprobado** con una ubicación y un mapa con contraseña.

### B3. Una coordenada vacía ponía el pin en 0,0 (golfo de Guinea)

**Dónde:** `includes/class-mdu-datos.php`, líneas 40–41 y 75–78.

**Solución:**
- La consulta excluye las coordenadas vacías.
- Además, cada coordenada se valida antes de usarla y, si no es válida, la ubicación se salta.

**Comprobado.** El plugin nunca guarda un vacío; podía llegar de otro plugin o de una importación.

### B4. Los ajustes leídos de la base no se volvían a validar

**Dónde:** `includes/class-mdu-ajustes.php`, líneas 140 y 189.

**Problema:** un valor manipulado (por una importación WXR o por código) podía meter CSS en el atributo `style` o causar un error fatal.

**Solución:** al leer, cada ajuste pasa por la misma limpieza que al guardar.

**Comprobado:**
- Un color `red;background:url(//x)` volvió al color por defecto.
- Una opción con formato equivocado también volvió a su valor por defecto.
- Un campo inventado se descartó, y el mapa siguió funcionando.

### B5. La página pesaba el doble cuando el mapa no tenía lista

**Dónde:** `includes/class-mdu-datos.php`, línea 90.

**Solución:** sin lista no se genera el HTML de la lista. La ventanita queda igual.

**Documentado, sin cambiar:** el tope de 2000 ubicaciones por mapa. Está en el README.

### B6. Una categoría borrada podía dejar el mapa vacío sin aviso

**Dónde:** `includes/class-mdu-admin-mapa.php`, líneas 333–336.

**Solución:** la pestaña «Ubicaciones» del mapa avisa si había categorías marcadas que ya no existen.

### B7. Temporizadores del mapa

**Dónde:** `assets/js/mapa.js`, líneas 135–148 y 180–203.

**Problema:**
- Al cambiar los filtros rápido, una espera vieja podía intentar abrir la ventanita del filtro anterior.
- En modo «al pasar el ratón», el mapa saltaba con cada renglón.

**Solución:**
- La espera anterior se cancela.
- Al pasar el ratón hay una pausa de 150 ms.

**Comprobado en el navegador:** tras dos cambios rápidos de filtro, la ventanita abierta es la del filtro actual.

### B8. El selector de imágenes no le funcionaba al Colaborador

Queda resuelto con M1: el Colaborador ya no edita mapas.

### B9. Reimportar desde LocateAndFilter duplicaba las ubicaciones de la papelera

**Dónde:** `includes/class-mdu-cli.php`, línea 76.

**Solución:** la búsqueda de duplicados incluye la papelera.

### B10. Detalles menores

**Corregido:** `placeholder_titulo()` daba error fatal si otro plugin llamaba al filtro con un solo argumento (`class-mdu-admin-ubicacion.php`, línea 39). Comprobado.

**Documentados en el README, sin cambiar:**
- **Mosaicos de OpenStreetMap:** la IP del visitante va a OSM, y su política de uso no admite sitios de mucho tráfico. Para uno así conviene otro proveedor.
- **Sin `uninstall.php`:** a propósito, los datos no se borran al eliminar el plugin.

**Sin cambiar, porque no son de seguridad:**
- Los textos no pasan por `__()`, así que el plugin no se puede traducir.
- El CSS del mapa se carga en el pie cuando el tema no lo pide antes.

---

## Lo que se revisó y está bien

**Probado en el sitio local:**
- **XSS:** se guardaron cargas maliciosas como Autor (`<script>`, `onerror`, `javascript:`, comillas) en todos los campos y en el título. Todo salió escapado o eliminado.
- **JSON del mapa:** va en `<script type="application/json">` con `JSON_HEX_TAG`, así que no aparece `</` en crudo.
- **Validación al guardar:** un color inválido vuelve al de por defecto, el HTML en los textos se elimina y un ID que no es imagen queda en 0.
- **Mapas en borrador:** no se muestran a visitantes.
- **Endpoints:**
  - Sin rutas REST propias.
  - `/wp/v2/types/mdu_ubicacion` responde 401.
  - No hay `wp_ajax_`, `admin_post_`, `$_GET` ni `$_REQUEST`.
- **Mapas ajenos:** un Autor no podía editar el mapa del administrador.
- **PHP 8.3 / WP 7.1.5:** sin avisos, deprecaciones ni errores.
- **Sintaxis:** `php -l` y `node --check` pasan en todos los archivos.
- **Guardar sin cambios:** con todas las correcciones, guardar el mapa sin tocar nada deja los ajustes idénticos (mismo hash antes y después).

**Concluido leyendo el código:**
- **SQL:** la única consulta directa está en el importador y no recibe datos de entrada.
- **Nonces y permisos:** los dos guardados revisan el nonce, ignoran el autoguardado y piden `edit_post`.
- **Escape:** cada salida se escapa en su contexto (`esc_html`, `esc_attr`, `esc_url`, `esc_textarea`, `wp_kses`).
- **JS:**
  - Solo coloca HTML que el servidor ya escapó.
  - Los textos van con `textContent`.
  - Las URL de los íconos pasan por `esc_url_raw`.
- **Acceso directo:** todos los PHP tienen la guarda `ABSPATH`.
- **Credenciales:** no hay llaves de API, tokens ni credenciales en el código. El plugin no los necesita.
- **Leaflet 1.9.4:** `leaflet.js` coincide con el del paquete oficial (SHA-256 `db49d009…4e5641a`).
- **Íconos SVG de Waze y Maps:** no contienen scripts.

## Lo que no se pudo verificar

- El hash de `leaflet.css` y de las imágenes de Leaflet: no había uno oficial con qué compararlos.
- PHP 8.0, 8.1 y 8.4 en ejecución: se probó en 8.3, y la sintaxis en 8.5.
- WordPress 6.4: el sitio de prueba tiene 7.1.5.
- Dentro de Elementor: el mapa se probó con el shortcode en una página normal.
- La importación real desde LocateAndFilter en un sitio de cliente: solo se probó en local.

---

# Revisión de la 1.1.0 (modo plantilla) — 8 de diciembre de 2026

Revisión de código con `agentes:qc` (modo plugin) sobre todo lo nuevo de la
1.1: `class-mdu-plantilla.php`, `mapa-plantilla.js`, los alias de shortcode,
el importador ampliado y las librerías copiadas. Cada hallazgo se confirmó en
el WordPress local, sin escribir en la base.

| Criticidad | Hallazgos | Corregidos |
|---|---|---|
| Crítico | 0 | — |
| Alto | 1 | 1 |
| Medio | 7 | 5, y 2 documentados |
| Bajo | 8 | 4, y 4 documentados o fieles al original |

**Alto**
- **H-16. Lo que se editaba en el admin no llegaba al mapa migrado.** La
  lista y la ventanita leen `_mdu_contenido` y `_mdu_campos`, que solo
  escribía el importador. ✅ Nueva caja «Ficha en los mapas migrados» en cada
  ubicación (texto y un campo por marcador de las plantillas); `|lat|` y
  `|lon|` siguen a las coordenadas.

**Medio**
- **H-17. Un `<style>` dentro de un atributo saltaba la limpieza del bloque**
  (`title="<style>…" onmouseover=…`). Solo podía escribirlo un Administrador.
  ✅ Tras `wp_kses`, un `<style>` que quedó dentro de un atributo se tira
  (se revisa con `WP_HTML_Tag_Processor`).
- **H-18. TOAST UI Pagination avisaba a Google Analytics** con el dominio del
  sitio. ✅ `usageStatistics: false`.
- **H-19. Los datos salían una sola vez por petición**: si un render previo se
  descartaba, el mapa real quedaba vacío. ✅ Salen en cada render y el JS
  arranca cada mapa una sola vez.
- **H-20. Reimportar en un sitio que ya importó con la 1.0** no repone fecha
  ni extracto. 📝 Ningún sitio importó con la 1.0; queda documentado.
- **H-21. `|post_link|` daría 404** (las ubicaciones no tienen página).
  ✅ El importador lo avisa.
- **H-22. La limpieza quitaba etiquetas o atributos sin avisar.** ✅ El
  importador dice qué se quita en cada plantilla.
- **H-23. Atribución de OpenStreetMap oculta.** 📝 Es como estaba cada mapa
  en LocateAndFilter (requisito: idéntico). Documentado en el README, con el
  ajuste para encenderla.

**Bajo**
- H-24. Avisos «Array to string conversion» con datos raros. ✅ Lectura segura.
- H-25. Pin guardado sin `wp_slash`. ✅ Corregido. El resto (zoom 0 → 1,
  medidas sin unidad) es lo mismo que hacía LocateAndFilter.
- H-26. Se calculaban siempre miniaturas, autor y contenido. ✅ Solo si la
  plantilla los usa.
- H-27. Ionicons del CDN sin SRI. 📝 Documentado; mismo origen que usaba
  LocateAndFilter.
- H-28. Marcadores con HTML dentro de atributos. 📝 Fragilidad, sin XSS.
- H-29. La paginación vuelve a la página 1. 📝 Igual que LocateAndFilter.
- H-30. Los alias por partes no revisaban la contraseña del mapa. ✅ Ahora sí,
  y una consulta por mapa en vez de una por shortcode.
- H-31. README desactualizado. ✅ Corregido.

**Comprobado y bien:** `php -l` en todo; nada en ejecución depende de
LocateAndFilter; el JSON del `<script>` usa `JSON_HEX_TAG|AMP|APOS|QUOT`; las
librerías copiadas no traen `eval`, `fetch` ni PHP; los 9 colores de pin
coinciden con los originales.

**Sin verificar:** un mapa con muchos puntos (la prueba local tiene 3) y una
sesión real de Editor.
