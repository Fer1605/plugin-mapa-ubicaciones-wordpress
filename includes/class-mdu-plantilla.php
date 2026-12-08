<?php
/**
 * Modo «Plantilla del sitio»: el mapa se arma con las plantillas y las clases
 * CSS que ya usaba cada sitio, para que su diseño (CSS y JS del tema, de
 * Elementor o del propio mapa) siga funcionando igual.
 *
 * Todo sale de los datos del plugin: ubicaciones, campos y ajustes guardados
 * aquí. No lee nada de otro plugin.
 *
 * Seguridad, igual que el modo propio:
 * - Ninguna ruta pública: los datos van dentro de la página.
 * - Las plantillas del renglón y de la ventanita se limpian con una lista
 *   cerrada de etiquetas; la del bloque, con wp_kses (sin <script> ni on…).
 * - Cada valor que entra en una plantilla se escapa en el servidor.
 *
 * @package Mapa_Ubicaciones
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class MDU_Plantilla {

	public const META           = '_mdu_plantilla';
	public const META_CONTENIDO = '_mdu_contenido';
	public const META_CAMPOS    = '_mdu_campos';
	public const META_PIN       = '_mdu_pin_plantilla';

	/** Pines incluidos: clave => [archivo, ancho, alto, sombra, ancho sombra, alto sombra]. */
	public const PINES = [
		'basic-0'  => [ 'marker-icon.png', 25, 41, 'marker-shadow.png', 25, 41 ],
		'basic-1'  => [ '48x48-marker-8.png', 48, 48, 'marker-shadow48.png', 48, 48 ],
		'basic-2'  => [ '48x48-marker-7.png', 48, 48, 'marker-shadow48.png', 48, 48 ],
		'basic-3'  => [ '48x48-marker-9.png', 48, 48, 'marker-shadow48.png', 48, 48 ],
		'basic-4'  => [ '48x48-marker-6.png', 48, 48, 'marker-shadow48.png', 48, 48 ],
		'basic-5'  => [ '48x48-marker-3.png', 48, 48, 'marker-shadow48.png', 48, 48 ],
		'basic-6'  => [ '48x48-marker-13.png', 48, 48, 'marker-shadow48.png', 48, 48 ],
		'basic-7'  => [ '48x48-marker-4.png', 48, 48, 'marker-shadow48.png', 48, 48 ],
		'basic-8'  => [ '48x48-marker-10.png', 48, 48, 'marker-shadow48.png', 48, 48 ],
		'basic-9'  => [ '48x48-marker-12.png', 48, 48, 'marker-shadow48.png', 48, 48 ],
		'basic-10' => [ '48x48-marker-5.png', 48, 48, 'marker-shadow48.png', 48, 48 ],
	];

	/** Colores de los pines de ícono (los que dibuja el sprite). */
	public const COLORES_ICONO = [ 'red', 'darkred', 'orange', 'green', 'darkgreen', 'blue', 'purple', 'darkpurple', 'cadetblue' ];

	/** Datos de cada ubicación que una plantilla puede pedir con |marcador|. */
	public const MARCADORES = [ 'title', 'post_link', 'street', 'streetnum', 'city', 'country', 'state', 'zip', 'content', 'content_stripped', 'excerpt', 'post_excerpt', 'small_thumbnail', 'medium_thumbnail', 'full_thumbnail', 'author_name', 'post_id', 'lat', 'lon', 'dms', 'categoria', 'tipo' ];


	public static function iniciar(): void {
		add_action( 'wp_enqueue_scripts', [ self::class, 'registrar_recursos' ] );
	}

	public static function registrar_recursos(): void {
		$v = MDU_VERSION;
		wp_register_style( 'mdu-plantilla-base', MDU_URL . 'assets/plantilla/base.css', [], $v );
		wp_register_style( 'mdu-plantilla-leaflet', MDU_URL . 'assets/vendor/leaflet/leaflet.css', [ 'mdu-plantilla-base' ], '1.9.4' );
		wp_register_style( 'mdu-plantilla-filtros', MDU_URL . 'assets/plantilla/filtros.css', [ 'mdu-plantilla-leaflet' ], $v );
		wp_register_style( 'mdu-plantilla-grupos-def', MDU_URL . 'assets/vendor/markercluster/MarkerCluster.Default.css', [ 'mdu-plantilla-filtros' ], '1.4.1' );
		wp_register_style( 'mdu-plantilla-grupos', MDU_URL . 'assets/vendor/markercluster/MarkerCluster.css', [ 'mdu-plantilla-grupos-def' ], '1.4.1' );
		wp_register_style( 'mdu-plantilla-iconos', MDU_URL . 'assets/vendor/awesome-markers/leaflet.awesome-markers.css', [ 'mdu-plantilla-grupos' ], '2.0.1' );
		wp_register_style( 'mdu-plantilla', MDU_URL . 'assets/vendor/tui-pagination/tui-pagination.min.css', [ 'mdu-plantilla-iconos' ], '3.4.0' );
		// Los símbolos de los pines con icono (ion-…). Se carga de la misma fuente
		// que usaba el plugin anterior, y solo en los mapas que tienen esos pines.
		wp_register_style( 'mdu-ionicons', 'https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css', [], '2.0.1' );

		wp_register_script( 'mdu-leaflet', MDU_URL . 'assets/vendor/leaflet/leaflet.js', [], '1.9.4', true );
		wp_register_script( 'mdu-plantilla-grupos', MDU_URL . 'assets/vendor/markercluster/leaflet.markercluster.js', [ 'mdu-leaflet' ], '1.4.1', true );
		wp_register_script( 'mdu-plantilla-iconos', MDU_URL . 'assets/vendor/awesome-markers/leaflet.awesome-markers.min.js', [ 'mdu-leaflet' ], '2.0.1', true );
		wp_register_script( 'mdu-plantilla-paginas', MDU_URL . 'assets/vendor/tui-pagination/tui-pagination.min.js', [], '3.4.0', true );
		wp_register_script( 'mdu-plantilla', MDU_URL . 'assets/js/mapa-plantilla.js', [ 'mdu-leaflet', 'mdu-plantilla-grupos', 'mdu-plantilla-iconos', 'mdu-plantilla-paginas' ], $v, true );
	}

	private static function encolar(): void {
		if ( ! wp_script_is( 'mdu-plantilla', 'registered' ) ) {
			self::registrar_recursos();
		}
		wp_enqueue_style( 'mdu-plantilla' );
		wp_enqueue_script( 'mdu-plantilla' );
	}

	/* ------------------------------------------------------------------
	 * Ajustes
	 * ------------------------------------------------------------------ */

	/**
	 * Valores por defecto: los que traía un mapa nuevo del plugin anterior.
	 *
	 * @return array<string, mixed>
	 */
	public static function por_defecto(): array {
		return [
			'activo'          => false,
			'id_html'         => 0,
			'bloque'          => "<div id=\"locate-anything-template-wrapper\">\n<div id=\"bloc1\">\n[filters]\n[navlist]\n</div>\n<div id=\"bloc2\">\n[map]\n</div>\n</div>",
			'lista'           => '<b>|title|</b>',
			'popup'           => '<b>|title|</b>',
			'ancho'           => '100%',
			'alto'            => '500px',
			'centro_lat'      => 51.505,
			'centro_lng'      => -0.09,
			'zoom'            => 1,
			'zoom_min'        => 2,
			'zoom_max'        => 18,
			'rueda'           => false,
			'por_pagina'      => 10,
			'evento_lista'    => 'hover',
			'solo_visibles'   => false,
			'estilo_popup'    => 'rounded',
			'clase_popup'     => '',
			'alto_imagen'     => '150px',
			'simbolo_tamano'  => 0,
			'atribucion'      => false,
			'ocultar_carga'   => false,
			'pin'             => [ 'tipo' => 'basico', 'basico' => 'basic-0' ],
			'filtros'         => [],
			'restringir'      => [ 'cats' => [], 'tipos' => [] ],
			'texto_resultados' => '{n} Results Found',
		];
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function ajustes( int $mapa_id ): array {
		$guardado = get_post_meta( $mapa_id, self::META, true );
		return self::limpiar( is_array( $guardado ) ? $guardado : [] );
	}

	public static function activo( int $mapa_id ): bool {
		$guardado = get_post_meta( $mapa_id, self::META, true );
		return is_array( $guardado ) && ! empty( $guardado['activo'] );
	}

	/**
	 * Limpia los ajustes del modo plantilla. Se usa al guardar y al leer.
	 *
	 * @param array<string, mixed> $e Entrada.
	 * @return array<string, mixed>
	 */
	public static function limpiar( array $e ): array {
		$d = self::por_defecto();
		$a = [];

		$a['activo']         = ! empty( $e['activo'] );
		$a['id_html']        = isset( $e['id_html'] ) ? absint( $e['id_html'] ) : 0;
		$a['bloque']         = isset( $e['bloque'] ) && is_string( $e['bloque'] ) ? self::limpiar_bloque( $e['bloque'] ) : $d['bloque'];
		$a['lista']          = isset( $e['lista'] ) && is_string( $e['lista'] ) ? self::limpiar_ficha( $e['lista'] ) : $d['lista'];
		$a['popup']          = isset( $e['popup'] ) && is_string( $e['popup'] ) ? self::limpiar_ficha( $e['popup'] ) : $d['popup'];
		$a['ancho']          = self::medida( $e['ancho'] ?? '', $d['ancho'] );
		$a['alto']           = self::medida( $e['alto'] ?? '', $d['alto'] );
		$a['centro_lat']     = MDU_Ajustes::coordenada( $e['centro_lat'] ?? null, 90 ) ?? $d['centro_lat'];
		$a['centro_lng']     = MDU_Ajustes::coordenada( $e['centro_lng'] ?? null, 180 ) ?? $d['centro_lng'];
		$a['zoom']           = self::entero( $e['zoom'] ?? null, $d['zoom'], 0, 20 );
		$a['zoom_min']       = self::entero( $e['zoom_min'] ?? null, $d['zoom_min'], 0, 20 );
		$a['zoom_max']       = self::entero( $e['zoom_max'] ?? null, $d['zoom_max'], 0, 20 );
		$a['rueda']          = ! empty( $e['rueda'] );
		$a['por_pagina']     = self::entero( $e['por_pagina'] ?? null, $d['por_pagina'], 1, 9999 );
		$a['evento_lista']   = in_array( $e['evento_lista'] ?? '', [ 'hover', 'click' ], true ) ? $e['evento_lista'] : $d['evento_lista'];
		$a['solo_visibles']  = ! empty( $e['solo_visibles'] );
		$a['estilo_popup']   = in_array( $e['estilo_popup'] ?? '', [ 'rounded', 'squared' ], true ) ? $e['estilo_popup'] : $d['estilo_popup'];
		$a['clase_popup']    = isset( $e['clase_popup'] ) && is_string( $e['clase_popup'] ) ? sanitize_html_class( $e['clase_popup'] ) : '';
		$a['alto_imagen']    = self::medida( $e['alto_imagen'] ?? '', $d['alto_imagen'] );
		$a['simbolo_tamano'] = self::entero( $e['simbolo_tamano'] ?? null, 0, 0, 200 );
		$a['atribucion']     = ! empty( $e['atribucion'] );
		$a['ocultar_carga']  = ! empty( $e['ocultar_carga'] );
		$a['pin']            = self::limpiar_pin( $e['pin'] ?? [] );
		$a['texto_resultados'] = isset( $e['texto_resultados'] ) && is_string( $e['texto_resultados'] ) ? sanitize_text_field( $e['texto_resultados'] ) : $d['texto_resultados'];

		if ( $a['zoom_min'] > $a['zoom_max'] ) {
			$a['zoom_min'] = $a['zoom_max'];
		}

		$a['filtros'] = [];
		foreach ( (array) ( $e['filtros'] ?? [] ) as $f ) {
			if ( ! is_array( $f ) || ! in_array( $f['tax'] ?? '', [ 'cats', 'tipos' ], true ) ) {
				continue;
			}
			$a['filtros'][] = [
				'tax'      => $f['tax'],
				'forma'    => in_array( $f['forma'] ?? '', [ 'select', 'selectmultiple', 'radio', 'checkbox' ], true ) ? $f['forma'] : 'select',
				'etiqueta' => isset( $f['etiqueta'] ) && is_string( $f['etiqueta'] ) ? sanitize_text_field( $f['etiqueta'] ) : '',
				// Nombre que llevan las clases e ids del filtro en el HTML.
				'clase'    => isset( $f['clase'] ) && is_string( $f['clase'] ) && '' !== sanitize_key( $f['clase'] ) ? sanitize_key( $f['clase'] ) : ( 'cats' === $f['tax'] ? 'mdu_categoria' : 'mdu_tipo' ),
				'orden'    => self::entero( $f['orden'] ?? null, 9999, 0, 99999 ),
				'permitidos' => array_values( array_filter( array_map( 'absint', (array) ( $f['permitidos'] ?? [] ) ) ) ),
			];
		}
		usort( $a['filtros'], static fn( $x, $y ) => $x['orden'] <=> $y['orden'] );

		$r               = (array) ( $e['restringir'] ?? [] );
		$a['restringir'] = [
			'cats'  => array_values( array_filter( array_map( 'absint', (array) ( $r['cats'] ?? [] ) ) ) ),
			'tipos' => array_values( array_filter( array_map( 'absint', (array) ( $r['tipos'] ?? [] ) ) ) ),
		];

		return $a;
	}

	/**
	 * @param mixed $p Pin.
	 * @return array<string, mixed>
	 */
	private static function limpiar_pin( mixed $p ): array {
		$p = is_array( $p ) ? $p : [];
		switch ( $p['tipo'] ?? '' ) {
			case 'icono':
				return [
					'tipo'          => 'icono',
					'simbolo'       => preg_replace( '/[^a-z0-9-]/', '', strtolower( self::texto( $p['simbolo'] ?? null, 'ion-ionic' ) ) ),
					'color'         => in_array( $p['color'] ?? '', self::COLORES_ICONO, true ) ? $p['color'] : 'red',
					'color_simbolo' => sanitize_hex_color( self::texto( $p['color_simbolo'] ?? null, '' ) ) ?: '#ffffff',
				];
			case 'imagen':
				$url = esc_url_raw( self::texto( $p['url'] ?? null, '' ), [ 'http', 'https' ] );
				if ( $url ) {
					return [
						'tipo'         => 'imagen',
						'url'          => $url,
						'ancho'        => self::entero( $p['ancho'] ?? null, 25, 1, 400 ),
						'alto'         => self::entero( $p['alto'] ?? null, 41, 1, 400 ),
						'sombra'       => esc_url_raw( self::texto( $p['sombra'] ?? null, '' ), [ 'http', 'https' ] ),
						'sombra_ancho' => self::entero( $p['sombra_ancho'] ?? null, 0, 0, 400 ),
						'sombra_alto'  => self::entero( $p['sombra_alto'] ?? null, 0, 0, 400 ),
					];
				}
				break;
		}
		$basico = self::texto( $p['basico'] ?? null, '' );
		return [ 'tipo' => 'basico', 'basico' => isset( self::PINES[ $basico ] ) ? $basico : 'basic-0' ];
	}

	/**
	 * El pin como lo necesita el JS (con URLs completas).
	 *
	 * @param array<string, mixed> $pin Pin limpio.
	 * @return array<string, mixed>
	 */
	public static function pin_para_js( array $pin ): array {
		if ( 'icono' === $pin['tipo'] ) {
			return $pin;
		}
		if ( 'imagen' === $pin['tipo'] ) {
			return $pin;
		}
		$p    = self::PINES[ $pin['basico'] ];
		$base = MDU_URL . 'assets/plantilla/pines/';
		return [
			'tipo'         => 'imagen',
			'url'          => $base . $p[0],
			'ancho'        => $p[1],
			'alto'         => $p[2],
			'sombra'       => $base . $p[3],
			'sombra_ancho' => $p[4],
			'sombra_alto'  => $p[5],
		];
	}

	private static function plantilla_en_linea( string $plantilla ): string {
		return str_replace( [ "\r\n", "\r", "\n" ], '', trim( str_replace( '\\', '', $plantilla ) ) );
	}

	/** Un valor guardado como texto; si no es texto ni número, el de reserva. */
	private static function texto( mixed $valor, mixed $reserva = '' ): string {
		if ( is_scalar( $valor ) ) {
			return (string) $valor;
		}
		return is_scalar( $reserva ) ? (string) $reserva : '';
	}

	private static function medida( mixed $valor, string $defecto ): string {
		$valor = is_string( $valor ) ? strtolower( trim( $valor ) ) : '';
		return preg_match( '/^\d{1,5}(\.\d{1,3})?(px|%|vh|vw|em|rem)$/', $valor ) ? $valor : $defecto;
	}

	private static function entero( mixed $valor, int $defecto, int $min, int $max ): int {
		$n = is_numeric( $valor ) ? (int) $valor : $defecto;
		return max( $min, min( $max, $n ) );
	}

	/* ------------------------------------------------------------------
	 * Limpieza de plantillas
	 * ------------------------------------------------------------------ */

	/**
	 * Etiquetas permitidas en las plantillas del renglón y de la ventanita.
	 *
	 * Es la misma lista cerrada con la que se pintaban en los sitios: lo que
	 * no está aquí tampoco se veía, así que limpiarlo no cambia nada visible.
	 *
	 * @return array<string, array<string, array>>
	 */
	public static function etiquetas_ficha(): array {
		$comun = [ 'class', 'id', 'data-anything', 'style' ];
		$tags  = [
			'a'          => [ 'class', 'href', 'rel', 'rev', 'name', 'target', 'id', 'data-anything', 'style' ],
			'address'    => $comun,
			'article'    => $comun,
			'b'          => $comun,
			'blockquote' => array_merge( [ 'cite' ], $comun ),
			'br'         => $comun,
			'dd'         => $comun,
			'div'        => [ 'id', 'class', 'data-latlng', 'data-marker-id', 'style', 'data-anything' ],
			'dl'         => $comun,
			'dt'         => $comun,
			'em'         => $comun,
			'footer'     => $comun,
			'h1'         => $comun,
			'h2'         => $comun,
			'h3'         => $comun,
			'h4'         => $comun,
			'h5'         => $comun,
			'h6'         => $comun,
			'header'     => $comun,
			'hr'         => $comun,
			'i'          => $comun,
			'img'        => [ 'src', 'width', 'height', 'class', 'alt', 'decoding', 'loading', 'srcset', 'sizes', 'id', 'data-anything' ],
			'li'         => [ 'value', 'class', 'id', 'data-anything', 'style' ],
			'ol'         => [ 'reversed', 'start', 'type' ],
			'p'          => $comun,
			'small'      => $comun,
			'span'       => $comun,
			'strong'     => $comun,
			'ul'         => $comun,
		];
		$salida = [];
		foreach ( $tags as $tag => $atributos ) {
			$salida[ $tag ] = array_fill_keys( $atributos, [] );
		}
		return $salida;
	}

	public static function limpiar_ficha( string $html ): string {
		// Los marcadores |…| dentro de atributos (href="|post_link|") sobreviven a
		// wp_kses: no son protocolos ni etiquetas.
		return trim( wp_kses( $html, self::etiquetas_ficha(), [ 'http', 'https', 'mailto', 'tel' ] ) );
	}

	/**
	 * La plantilla del bloque completo. Admite lo que admite una entrada, más
	 * los formularios, SVG y bloques <style> que usaban los sitios.
	 */
	public static function limpiar_bloque( string $html ): string {
		// Los <style> se apartan: wp_kses rompería selectores como «a > b».
		$estilos = [];
		$html    = preg_replace_callback(
			'#<style\b[^>]*>(.*?)</style>#is',
			static function ( $m ) use ( &$estilos ) {
				$css       = str_ireplace( [ '</style', '<' ], [ '', '' ], $m[1] );
				$clave     = '%%MDU_ESTILO_' . count( $estilos ) . '%%';
				$estilos[ $clave ] = '<style>' . $css . '</style>';
				return $clave;
			},
			$html
		);

		$permitidas = wp_kses_allowed_html( 'post' );
		$atributos  = [ 'class' => true, 'id' => true, 'style' => true, 'name' => true, 'type' => true, 'value' => true, 'placeholder' => true, 'for' => true, 'aria-label' => true, 'role' => true, 'data-anything' => true ];
		foreach ( [ 'form', 'input', 'button', 'select', 'option', 'label', 'textarea' ] as $tag ) {
			$permitidas[ $tag ] = array_merge( $permitidas[ $tag ] ?? [], $atributos );
		}
		$permitidas['form']['action'] = true;
		$permitidas['form']['method'] = true;
		$svg = [ 'class' => true, 'id' => true, 'viewbox' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'width' => true, 'height' => true, 'xmlns' => true, 'aria-hidden' => true, 'focusable' => true, 'd' => true, 'cx' => true, 'cy' => true, 'r' => true, 'x' => true, 'y' => true, 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true, 'points' => true, 'rx' => true, 'ry' => true, 'transform' => true, 'opacity' => true ];
		foreach ( [ 'svg', 'g', 'path', 'circle', 'line', 'polyline', 'polygon', 'rect', 'ellipse' ] as $tag ) {
			$permitidas[ $tag ] = $svg;
		}

		$html = wp_kses( (string) $html, $permitidas );

		// Un <style> solo vuelve si quedó como texto. Si quedó dentro de un
		// atributo (title="<style>…") se tira: al devolverlo abriría el atributo.
		if ( $estilos && class_exists( 'WP_HTML_Tag_Processor' ) ) {
			$p = new WP_HTML_Tag_Processor( $html );
			while ( $p->next_tag() ) {
				foreach ( (array) $p->get_attribute_names_with_prefix( '' ) as $nombre ) {
					$valor = $p->get_attribute( $nombre );
					if ( is_string( $valor ) && preg_match_all( '/%%MDU_ESTILO_\d+%%/', $valor, $m ) ) {
						foreach ( $m[0] as $clave ) {
							$estilos[ $clave ] = '';
						}
					}
				}
			}
		} elseif ( $estilos ) {
			$estilos = array_fill_keys( array_keys( $estilos ), '' );
		}
		return trim( strtr( $html, $estilos ) );
	}

	/* ------------------------------------------------------------------
	 * Salida
	 * ------------------------------------------------------------------ */

	/* ------------------------------------------------------------------
	 * Ficha de cada ubicación en los mapas migrados (admin)
	 * ------------------------------------------------------------------ */

	/** Marcadores que se calculan solos y no se escriben a mano. */
	private const CALCULADOS = [ 'title', 'post_link', 'content', 'content_stripped', 'excerpt', 'small_thumbnail', 'medium_thumbnail', 'full_thumbnail', 'author_name', 'post_id', 'lat', 'lon', 'dms', 'categoria', 'tipo' ];

	/** IDs de los mapas en modo plantilla. */
	private static function mapas_plantilla(): array {
		return get_posts(
			[
				'post_type'      => MDU_Tipos::MAPA,
				'post_status'    => 'any',
				'posts_per_page' => 200,
				'fields'         => 'ids',
				'meta_key'       => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'no_found_rows'  => true,
			]
		);
	}

	public static function hay_mapas_plantilla(): bool {
		foreach ( self::mapas_plantilla() as $id ) {
			if ( self::activo( (int) $id ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Campos que se escriben a mano: los que piden las plantillas de los mapas
	 * migrados más los que ya tiene la ubicación.
	 *
	 * @return string[]
	 */
	private static function campos_ficha( int $post_id ): array {
		$claves = [];
		foreach ( self::mapas_plantilla() as $id ) {
			if ( ! self::activo( (int) $id ) ) {
				continue;
			}
			$a = self::ajustes( (int) $id );
			preg_match_all( '/\|([a-z0-9_:-]+)\|/i', $a['lista'] . $a['popup'] . $a['bloque'], $m );
			foreach ( $m[1] as $clave ) {
				$claves[] = sanitize_key( $clave );
			}
		}
		$campos = get_post_meta( $post_id, self::META_CAMPOS, true );
		if ( is_array( $campos ) ) {
			foreach ( array_keys( $campos ) as $clave ) {
				$claves[] = sanitize_key( (string) $clave );
			}
		}
		$claves = array_diff( array_unique( array_filter( $claves ) ), self::CALCULADOS );
		return array_values( $claves );
	}

	/** La caja del editor de la ubicación. */
	public static function caja_ficha( WP_Post $post ): void {
		$contenido = self::texto( get_post_meta( $post->ID, self::META_CONTENIDO, true ) );
		$campos    = get_post_meta( $post->ID, self::META_CAMPOS, true );
		$campos    = is_array( $campos ) ? $campos : [];

		echo '<p class="mdu-ayuda">Lo que muestran la lista y la ventanita de los mapas que vienen de LocateAndFilter. El nombre, las coordenadas, la imagen y las categorías salen de los otros campos de esta pantalla.</p>';
		echo '<div class="mdu-ajustes"><div class="mdu-campos mdu-campos--datos">';
		echo '<div class="mdu-campo mdu-campo--completo"><label class="mdu-campo__etiqueta" for="mdu_ficha_contenido">Texto (|content|)</label>';
		echo '<textarea class="large-text" rows="6" id="mdu_ficha_contenido" name="mdu_ficha_contenido">' . esc_textarea( $contenido ) . '</textarea></div>';
		foreach ( self::campos_ficha( $post->ID ) as $clave ) {
			$valor = $campos[ $clave ] ?? '';
			$valor = is_scalar( $valor ) ? (string) $valor : '';
			$id    = 'mdu_ficha_' . $clave;
			echo '<div class="mdu-campo"><label class="mdu-campo__etiqueta" for="' . esc_attr( $id ) . '">|' . esc_html( $clave ) . '|</label>';
			echo '<input class="mdu-texto" type="text" id="' . esc_attr( $id ) . '" name="mdu_ficha[' . esc_attr( $clave ) . ']" value="' . esc_attr( $valor ) . '"></div>';
		}
		echo '</div></div>';
	}

	/**
	 * Guarda la ficha. Lo llama el guardado de la ubicación, que ya revisó el
	 * nonce, el autoguardado y el permiso.
	 */
	public static function guardar_ficha( int $post_id, ?float $lat, ?float $lng ): void {
		$campos = get_post_meta( $post_id, self::META_CAMPOS, true );
		$campos = is_array( $campos ) ? $campos : [];

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- revisado por quien llama.
		if ( isset( $_POST['mdu_ficha_contenido'] ) ) {
			$texto = wp_kses_post( wp_unslash( (string) $_POST['mdu_ficha_contenido'] ) );
			if ( '' === trim( $texto ) ) {
				delete_post_meta( $post_id, self::META_CONTENIDO );
			} else {
				update_post_meta( $post_id, self::META_CONTENIDO, wp_slash( $texto ) );
			}
		}
		$enviados = isset( $_POST['mdu_ficha'] ) && is_array( $_POST['mdu_ficha'] ) ? wp_unslash( $_POST['mdu_ficha'] ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- se limpia abajo.
		// phpcs:enable

		$cambio = false;
		if ( is_array( $enviados ) ) {
			foreach ( self::campos_ficha( $post_id ) as $clave ) {
				$valor = $enviados[ $clave ] ?? '';
				$valor = is_string( $valor ) ? sanitize_text_field( $valor ) : '';
				if ( '' === $valor ) {
					unset( $campos[ $clave ] );
				} else {
					$campos[ $clave ] = $valor;
				}
				$cambio = true;
			}
		}
		// |lat| y |lon| siguen a las coordenadas de la ubicación.
		if ( null !== $lat && null !== $lng && ( isset( $campos['lat'] ) || isset( $campos['lon'] ) ) ) {
			if ( round( (float) ( $campos['lat'] ?? 0 ), 7 ) !== $lat || round( (float) ( $campos['lon'] ?? 0 ), 7 ) !== $lng ) {
				$campos['lat'] = (string) $lat;
				$campos['lon'] = (string) $lng;
				$cambio        = true;
			}
		}
		if ( $cambio ) {
			update_post_meta( $post_id, self::META_CAMPOS, wp_slash( $campos ) );
		}
	}

	/** ID que llevan los elementos del mapa en el HTML. */
	public static function id_html( int $mapa_id, array $a ): int {
		return $a['id_html'] ? (int) $a['id_html'] : $mapa_id;
	}

	/** El bloque completo: la plantilla con [filters], [navlist] y [map]. */
	public static function pintar( int $mapa_id ): string {
		$a  = self::ajustes( $mapa_id );
		$id = self::id_html( $mapa_id, $a );

		$html = str_replace(
			[ '[map]', '[navlist]', '[filters]' ],
			[ '%%MDU_MAPA%%', '%%MDU_LISTA%%', '%%MDU_FILTROS%%' ],
			$a['bloque']
		);
		// Igual que se mostraba: con los filtros del contenido, sin párrafos automáticos.
		$html = self::como_contenido( $html );

		// LocateAndFilter imprimía su <script> justo antes del bloque; se respeta
		// esa posición porque cambia los márgenes (el bloque deja de ser el primer hijo).
		return self::datos( $mapa_id ) . strtr(
			$html,
			[
				'%%MDU_MAPA%%'    => self::pintar_mapa( $mapa_id, false ),
				'%%MDU_LISTA%%'   => self::pintar_lista( $mapa_id ),
				'%%MDU_FILTROS%%' => self::pintar_filtros( $mapa_id ),
			]
		);
	}

	/** El mapa y sus datos. */
	public static function pintar_mapa( int $mapa_id, bool $con_datos = true ): string {
		$a  = self::ajustes( $mapa_id );
		$id = self::id_html( $mapa_id, $a );
		self::encolar();

		$css = '';
		if ( 'squared' === $a['estilo_popup'] ) {
			$css .= ".leaflet-popup-content-wrapper {border-radius: 0 !important;}\n";
		}
		if ( $a['simbolo_tamano'] ) {
			$css .= '#map-container-' . $id . ' .awesome-marker i {font-size:' . (int) $a['simbolo_tamano'] . "px !important;}\n";
		}
		$css .= '#map-container-' . $id . '{width:' . $a['ancho'] . ';height:' . $a['alto'] . ' !important; }';

		return ( $con_datos ? self::datos( $mapa_id ) : '' ) . "<style>\n" . $css . "\n</style>"
			. '<div id="map-container-' . $id . '" ><div id="progress-wrapper"><div class="progress" style="background-color:transparent" id="progress-' . $id . '"><div class="progress-bar" id="progress-bar-' . $id . '"></div></div></div></div>';
	}

	/**
	 * Los datos del mapa en un <script> en línea, en el mismo lugar donde
	 * LocateAndFilter ponía el suyo (antes del bloque o del mapa). Salen en cada
	 * render: si un render se descarta (extractos, SEO, Elementor), el que sí se
	 * muestra los trae igual. El JS arranca cada mapa una sola vez.
	 */
	private static function datos( int $mapa_id ): string {
		self::encolar();
		$a    = self::ajustes( $mapa_id );
		$config = self::config( $mapa_id, $a, self::id_html( $mapa_id, $a ) );
		if ( self::usa_iconos( $config ) ) {
			wp_enqueue_style( 'mdu-ionicons' );
		}
		$json = wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE );
		return '<script type="text/javascript">window.mduPlantillaMapas=window.mduPlantillaMapas||[];window.mduPlantillaMapas.push(' . $json . ');</script>';
	}

	/**
	 * Si el pin del mapa o el de algún punto es de icono.
	 *
	 * @param array<string, mixed> $config Datos del mapa.
	 */
	private static function usa_iconos( array $config ): bool {
		if ( 'icono' === ( $config['pin']['tipo'] ?? '' ) ) {
			return true;
		}
		foreach ( $config['puntos'] as $p ) {
			if ( 'icono' === ( $p['pin']['tipo'] ?? '' ) ) {
				return true;
			}
		}
		return false;
	}

	/** La lista (la llena el JS con los renglones ya armados en el servidor). */
	public static function pintar_lista( int $mapa_id ): string {
		$id = self::id_html( $mapa_id, self::ajustes( $mapa_id ) );
		return '<div class="map-nav-wrapper" id="map-nav-wrapper-' . $id . '">'
			. '<div id="results-found-' . $id . '" class="map-nav-results-found"></div>'
			. '<div id="map-nav-' . $id . '" class="map-nav-lists map-nav-' . $id . '"></div>'
			. '</div>'
			. '<div class="map-nav-pagination tui-pagination" id="map-nav-pagination-' . $id . '"></div>';
	}

	/** Los filtros, con la misma forma que tenían. */
	public static function pintar_filtros( int $mapa_id ): string {
		$a  = self::ajustes( $mapa_id );
		$id = self::id_html( $mapa_id, $a );

		$html = '<div class="LA_filters"><form id="map-filters-' . $id . '" method="post" action="#"><ul id="category-filters-container1" class="category-filters-container">';
		foreach ( $a['filtros'] as $f ) {
			$taxonomia = 'cats' === $f['tax'] ? MDU_Tipos::CATEGORIA : MDU_Tipos::TIPO;
			$terminos  = get_terms(
				[
					'taxonomy'   => $taxonomia,
					'orderby'    => 'name',
					'order'      => 'ASC',
					'hide_empty' => false,
					'include'    => $f['permitidos'],
				]
			);
			if ( is_wp_error( $terminos ) || ! $terminos ) {
				continue;
			}
			$nombre   = $f['clase'] . '-' . $id;
			$etiqueta = '' !== $f['etiqueta'] ? $f['etiqueta'] : get_taxonomy( $taxonomia )->labels->name;

			if ( 'select' === $f['forma'] || 'selectmultiple' === $f['forma'] ) {
				$opciones = '<option value="" label=""></option>';
				foreach ( $terminos as $t ) {
					$opciones .= '<option value="' . (int) $t->term_id . '"  >' . esc_html( $t->name );
				}
				$html .= '<li class="filter-select" data-sort="' . (int) $f['orden'] . '"><label>' . esc_html( $etiqueta ) . '</label>'
					. '<select class="select ' . esc_attr( $nombre ) . '" ' . ( 'selectmultiple' === $f['forma'] ? 'multiple' : '' ) . ' name="' . esc_attr( $nombre ) . '" id="' . esc_attr( $nombre ) . '">' . $opciones . '</select></li>';
				continue;
			}

			$tipo     = $f['forma'];
			$opciones = '';
			foreach ( $terminos as $t ) {
				$campo     = $nombre . '-' . (int) $t->term_id;
				$opciones .= '<div id="la-filter-' . (int) $t->term_id . '" class="LA_filters_' . $tipo . '  "><label for="' . esc_attr( $campo ) . '"><input class="filter_term_' . $tipo . ' ' . esc_attr( $nombre ) . '" type="' . $tipo . '"  id="' . esc_attr( $campo ) . '" name="' . esc_attr( $nombre ) . '[]" value="' . (int) $t->term_id . '" ><span class="filter_term_name">' . esc_html( $t->name ) . '</span></label></div>';
			}
			$html .= '<li class="filter-' . $tipo . '" data-sort="' . (int) $f['orden'] . '"><label>' . esc_html( $etiqueta ) . '</label>' . $opciones . '</li>';
		}
		return $html . '</ul></form></div>';
	}

	/**
	 * Todo lo que necesita el JS.
	 *
	 * @param array<string, mixed> $a Ajustes.
	 * @return array<string, mixed>
	 */
	private static function config( int $mapa_id, array $a, int $id ): array {
		$puntos = [];
		// Como lo hacía el plugin anterior con estas dos plantillas: sin barras
		// invertidas, sin saltos de línea y sin espacios en las puntas.
		$lista = self::plantilla_en_linea( $a['lista'] );
		$popup = self::plantilla_en_linea( $a['popup'] );
		foreach ( self::ubicaciones( $a ) as $u ) {
			$lat = MDU_Ajustes::coordenada( get_post_meta( $u->ID, MDU_Ajustes::META_LAT, true ), 90 );
			$lng = MDU_Ajustes::coordenada( get_post_meta( $u->ID, MDU_Ajustes::META_LNG, true ), 180 );
			if ( null === $lat || null === $lng ) {
				continue;
			}
			// Las coordenadas con todos sus decimales, como estaban en el plugin
			// anterior (salen en data-latlng), si son las mismas de la ubicación.
			$campos_u = get_post_meta( $u->ID, self::META_CAMPOS, true );
			if ( is_array( $campos_u ) ) {
				$lat_original = MDU_Ajustes::coordenada( self::texto( $campos_u['lat'] ?? null ), 90 );
				$lng_original = MDU_Ajustes::coordenada( self::texto( $campos_u['lon'] ?? null ), 180 );
				if ( $lat_original === $lat && $lng_original === $lng ) {
					$lat = (float) str_replace( ',', '.', trim( self::texto( $campos_u['lat'] ) ) );
					$lng = (float) str_replace( ',', '.', trim( self::texto( $campos_u['lon'] ) ) );
				}
			}
			$valores = self::valores( $u, $lat, $lng, $a );
			$pin     = get_post_meta( $u->ID, self::META_PIN, true );
			$viejo    = (int) get_post_meta( $u->ID, '_mdu_laf_id', true );
			$puntos[] = [
				// Mismo número que tenía el renglón en el HTML (#NavMarker-…).
				'id'    => $viejo ? $viejo : $u->ID,
				'lat'   => $lat,
				'lng'   => $lng,
				'lista' => self::rellenar( $lista, $valores ),
				'popup' => self::rellenar( $popup, $valores ),
				'cats'  => self::terminos( $u->ID, MDU_Tipos::CATEGORIA ),
				'tipos' => self::terminos( $u->ID, MDU_Tipos::TIPO ),
				'pin'   => is_array( $pin ) && $pin ? self::pin_para_js( self::limpiar_pin( $pin ) ) : null,
			];
		}

		$filtros = [];
		foreach ( $a['filtros'] as $f ) {
			$filtros[] = [ 'tax' => $f['tax'], 'nombre' => $f['clase'] . '-' . $id ];
		}

		return [
			'id'           => $id,
			'centro'       => [ (float) $a['centro_lat'], (float) $a['centro_lng'] ],
			'zoom'         => (int) $a['zoom'],
			'zoomMin'      => (int) $a['zoom_min'],
			'zoomMax'      => (int) $a['zoom_max'],
			'rueda'        => (bool) $a['rueda'],
			'porPagina'    => (int) $a['por_pagina'],
			'eventoLista'  => $a['evento_lista'],
			'soloVisibles' => (bool) $a['solo_visibles'],
			'clasePopup'   => $a['clase_popup'],
			'atribucion'   => (bool) $a['atribucion'],
			'ocultarCarga' => (bool) $a['ocultar_carga'],
			'resultados'   => $a['texto_resultados'],
			'pin'          => self::pin_para_js( $a['pin'] ),
			'filtros'      => $filtros,
			'puntos'       => $puntos,
		];
	}

	/**
	 * Ubicaciones del mapa, en el orden en que salían (por fecha de creación).
	 *
	 * @param array<string, mixed> $a Ajustes.
	 * @return WP_Post[]
	 */
	private static function ubicaciones( array $a ): array {
		$args = [
			'post_type'              => MDU_Tipos::UBICACION,
			'post_status'            => 'publish',
			'has_password'           => false,
			'posts_per_page'         => MDU_Datos::TOPE,
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
			'suppress_filters'       => true,
			// Mismo orden que tenían: el más reciente primero. El importador
			// conserva la fecha original de cada punto para que no cambie.
			'orderby'                => [ 'date' => 'DESC', 'ID' => 'DESC' ],
		];
		$tax = [];
		if ( $a['restringir']['cats'] ) {
			$tax[] = [ 'taxonomy' => MDU_Tipos::CATEGORIA, 'field' => 'term_id', 'terms' => $a['restringir']['cats'] ];
		}
		if ( $a['restringir']['tipos'] ) {
			$tax[] = [ 'taxonomy' => MDU_Tipos::TIPO, 'field' => 'term_id', 'terms' => $a['restringir']['tipos'] ];
		}
		if ( $tax ) {
			$args['tax_query'] = array_merge( [ 'relation' => 'OR' ], $tax ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		}
		$consulta = new WP_Query( $args );
		update_post_thumbnail_cache( $consulta );
		return $consulta->posts;
	}

	/** @return int[] */
	private static function terminos( int $post_id, string $taxonomia ): array {
		$t = get_the_terms( $post_id, $taxonomia );
		return is_array( $t ) ? array_map( 'intval', wp_list_pluck( $t, 'term_id' ) ) : [];
	}

	/**
	 * Valores de una ubicación para las plantillas, ya escapados.
	 *
	 * @param array<string, mixed> $a Ajustes.
	 * @return array<string, string>
	 */
	private static function valores( WP_Post $u, float $lat, float $lng, array $a ): array {
		$campos = get_post_meta( $u->ID, self::META_CAMPOS, true );
		$campos = is_array( $campos ) ? $campos : [];

		// Solo se calcula lo que las plantillas de este mapa usan.
		$usadas = $a['lista'] . $a['popup'];
		$usa    = static fn( string $clave ): bool => false !== stripos( $usadas, '|' . $clave . '|' );

		$contenido = self::texto( get_post_meta( $u->ID, self::META_CONTENIDO, true ) );
		$crudo     = $contenido;
		if ( '' !== $contenido && $usa( 'content' ) ) {
			$contenido = self::como_contenido( $contenido );
			// Sin estilos en línea ni scripts, como se mostraba.
			$contenido = preg_replace( '/(<[^>]*) style=("[^"]+"|\'[^\']+\')([^>]*>)/i', '$1$3', $contenido );
			$contenido = wp_kses_post( $contenido );
		}

		$recortado = wp_trim_words( strip_shortcodes( wp_strip_all_tags( $crudo ) ), 20, '...' );

		$clase = $a['clase_popup'];
		$mini  = $usa( 'small_thumbnail' ) ? get_the_post_thumbnail( $u->ID, 'thumbnail' ) : '';
		$medio = $usa( 'medium_thumbnail' ) ? get_the_post_thumbnail( $u->ID, 'medium' ) : '';
		if ( 'nice-tooltips' === $clase ) {
			$alto  = esc_attr( $a['alto_imagen'] );
			$mini  = "<div id='mask' style='max-height:" . $alto . "'>" . $mini . '</div>';
			$medio = "<div id='mask' style='max-height:" . $alto . "'>" . $medio . '</div>';
		}

		$v = [
			'title'            => esc_html( $u->post_title ),
			'post_link'        => esc_url( (string) get_permalink( $u->ID ) ),
			'street'           => esc_html( self::texto( $campos['street'] ?? null, '' ) ),
			'streetnum'        => esc_html( self::texto( $campos['streetnum'] ?? null, '' ) ),
			'city'             => esc_html( self::texto( $campos['city'] ?? null, '' ) ),
			'country'          => esc_html( self::texto( $campos['country'] ?? null, '' ) ),
			'state'            => esc_html( self::texto( $campos['state'] ?? null, '' ) ),
			'zip'              => esc_html( self::texto( $campos['zip'] ?? null, '' ) ),
			'content'          => $contenido,
			'content_stripped' => esc_html( $recortado ),
			'excerpt'          => esc_html( $u->post_excerpt ),
			'post_excerpt'     => esc_html( self::texto( $campos['post_excerpt'] ?? null, '' ) ),
			'small_thumbnail'  => $mini,
			'medium_thumbnail' => $medio,
			'full_thumbnail'   => $usa( 'full_thumbnail' ) ? get_the_post_thumbnail( $u->ID, 'full' ) : '',
			'author_name'      => $usa( 'author_name' ) ? esc_html( (string) get_the_author_meta( 'display_name', (int) $u->post_author ) ) : '',
			'post_id'          => (string) $u->ID,
			'lat'              => esc_html( self::texto( $campos['lat'] ?? null, $lat ) ),
			'lon'              => esc_html( self::texto( $campos['lon'] ?? null, $lng ) ),
			'dms'              => self::dms( $lat, $lng ),
			'categoria'        => self::nombres( $u->ID, MDU_Tipos::CATEGORIA ),
			'tipo'             => self::nombres( $u->ID, MDU_Tipos::TIPO ),
		];

		// Campos extra con su propio nombre (teléfono, horario, Waze…).
		foreach ( $campos as $clave => $valor ) {
			$clave = (string) $clave;
			if ( ! isset( $v[ $clave ] ) && '' !== sanitize_key( $clave ) ) {
				$v[ sanitize_key( $clave ) ] = esc_html( self::texto( $valor ) );
			}
		}
		return $v;
	}

	/**
	 * Pasa un texto por los filtros del contenido (shortcodes, comillas…),
	 * sin convertir saltos de línea en párrafos: así se mostraba.
	 */
	private static function como_contenido( string $html ): string {
		$prioridad = has_filter( 'the_content', 'wpautop' );
		if ( false !== $prioridad ) {
			remove_filter( 'the_content', 'wpautop', $prioridad );
		}
		$html = (string) apply_filters( 'the_content', $html ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		if ( false !== $prioridad ) {
			add_filter( 'the_content', 'wpautop', $prioridad );
		}
		return $html;
	}

	/** Nombres de los términos, cada uno en un <span>, sin separador. */
	private static function nombres( int $post_id, string $taxonomia ): string {
		$t = get_the_terms( $post_id, $taxonomia );
		if ( ! is_array( $t ) ) {
			return '';
		}
		$salida = '';
		foreach ( $t as $termino ) {
			$salida .= '<span>' . esc_html( $termino->name ) . '</span>';
		}
		return $salida;
	}

	private static function dms( float $lat, float $lng ): string {
		$parte = static function ( float $n, string $pos, string $neg ): string {
			$abs = abs( $n );
			$g   = (int) floor( $abs );
			$m   = (int) floor( ( $abs - $g ) * 60 );
			$s   = round( ( $abs - $g - $m / 60 ) * 3600, 1 );
			return $g . '&deg;' . $m . "'" . $s . '"' . ( $n >= 0 ? $pos : $neg );
		};
		return $parte( $lat, 'N', 'S' ) . ' ' . $parte( $lng, 'E', 'W' );
	}

	/**
	 * Cambia cada |marcador| por su valor. Los que no existen quedan vacíos.
	 *
	 * @param array<string, string> $valores Valores ya escapados.
	 */
	public static function rellenar( string $plantilla, array $valores ): string {
		return (string) preg_replace_callback(
			'/\|([a-z0-9_:-]+)\|/i',
			static function ( $m ) use ( $valores ) {
				$clave = sanitize_key( $m[1] );
				return $valores[ $clave ] ?? '';
			},
			$plantilla
		);
	}
}
