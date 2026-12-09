<?php
/**
 * Comando de WP-CLI para traer las ubicaciones de LocateAndFilter.
 *
 * Solo LEE los datos viejos: no los borra ni los cambia. Se puede correr dos
 * veces sin duplicar nada (cada ubicación nueva recuerda de qué punto viejo salió).
 *
 * @package Mapa_Ubicaciones
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class MDU_CLI {

	/**
	 * Copia los puntos y los mapas de LocateAndFilter a este plugin.
	 *
	 * Puntos: latitud, longitud, contenido, todos los campos extra, imagen,
	 * fecha original (de ella sale el orden de la lista) y sus dos taxonomías,
	 * que pasan a «Categorías» y «Tipos» (con todos sus términos).
	 *
	 * Mapas: cada mapa pasa a un mapa nuestro en modo «Plantilla del sitio»,
	 * con sus plantillas, ajustes, pin y filtros, y recuerda su ID viejo para
	 * que el shortcode de siempre siga funcionando.
	 *
	 * ## OPTIONS
	 *
	 * [--prueba]
	 * : Solo dice qué haría, sin crear nada.
	 *
	 * ## EXAMPLES
	 *
	 *     wp mapa-ubicaciones importar-laf --prueba
	 *     wp mapa-ubicaciones importar-laf
	 *
	 * @subcommand importar-laf
	 *
	 * @param array<int, string>    $args  Argumentos.
	 * @param array<string, string> $assoc Opciones.
	 */
	public function importar_laf( array $args, array $assoc ): void {
		global $wpdb;
		$prueba = isset( $assoc['prueba'] );

		$ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'locateanythingmarker' AND post_status = 'publish' ORDER BY menu_order, ID" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( ! $ids ) {
			WP_CLI::warning( 'No hay puntos publicados de LocateAndFilter en este sitio.' );
			return;
		}

		$puestos = array_flip( array_map( 'intval', $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'locateanythingmarker' AND post_status = 'publish' ORDER BY post_date DESC, ID DESC" ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$puestos = array_map( static fn( int $i ): int => $i + 1, $puestos );

		$mapa_campos = $this->campos_extra();
		WP_CLI::log( sprintf( 'Puntos encontrados: %d. Campos extra reconocidos: %s', count( $ids ), $mapa_campos ? implode( ', ', array_unique( array_values( $mapa_campos ) ) ) : 'ninguno' ) );

		$terminos = [
			'locateanythingmarkercategory' => MDU_Tipos::CATEGORIA,
			'locateanythingmarkertag'      => MDU_Tipos::TIPO,
		];
		$equivalencias = [];

		// Si LocateAndFilter ya está desactivado, sus taxonomías no existen y
		// WordPress no deja leerlas: se registran solo mientras corre el comando.
		foreach ( array_keys( $terminos ) as $vieja ) {
			if ( ! taxonomy_exists( $vieja ) ) {
				register_taxonomy( $vieja, 'locateanythingmarker', [ 'hierarchical' => true, 'public' => false, 'rewrite' => false ] );
			}
		}

		// Todos los términos, aunque no tengan puntos: los filtros los mostraban.
		if ( ! $prueba ) {
			foreach ( $terminos as $vieja => $nueva ) {
				$todos = get_terms( [ 'taxonomy' => $vieja, 'hide_empty' => false ] );
				foreach ( is_wp_error( $todos ) ? [] : $todos as $t ) {
					$this->termino_equivalente( $t, $nueva, $equivalencias );
				}
			}
		}

		$campos_plantilla = $this->campos_plantilla();
		$creados = 0;
		$saltados = 0;
		$completados = 0;
		$sin_coordenadas = 0;

		foreach ( $ids as $viejo_id ) {
			$viejo_id = (int) $viejo_id;
			$titulo   = (string) get_post_field( 'post_title', $viejo_id );

			$ya = get_posts(
				[
					'post_type'   => MDU_Tipos::UBICACION,
					'post_status' => [ 'any', 'trash' ], // Las de la papelera también cuentan: si no, se duplican.
					'meta_key'    => '_mdu_laf_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_value'  => $viejo_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
					'fields'      => 'ids',
					'numberposts' => 1,
				]
			);
			if ( $ya ) {
				++$saltados;
				if ( ! $prueba && ! metadata_exists( 'post', (int) $ya[0], MDU_Plantilla::META_CAMPOS ) ) {
					$this->datos_plantilla( $viejo_id, (int) $ya[0], $campos_plantilla );
					++$completados;
				}
				continue;
			}

			$lat = MDU_Ajustes::coordenada( get_post_meta( $viejo_id, 'locate-anything-lat', true ), 90 );
			$lng = MDU_Ajustes::coordenada( get_post_meta( $viejo_id, 'locate-anything-lon', true ), 180 );
			if ( null === $lat || null === $lng ) {
				++$sin_coordenadas;
				WP_CLI::log( "  Sin coordenadas (se crea igual, no saldrá en el mapa): {$titulo}" );
			}

			if ( $prueba ) {
				++$creados;
				continue;
			}

			$nuevo_id = wp_insert_post(
				[
					'post_type'   => MDU_Tipos::UBICACION,
					'post_status' => 'publish',
					'post_title'    => wp_slash( $titulo ),
					// Mismo nombre en la dirección y mismo texto: si el sitio enciende
					// las páginas propias de las ubicaciones, quedan como las de LAF.
					'post_name'     => (string) get_post_field( 'post_name', $viejo_id ),
					'post_content'  => wp_slash( (string) get_post_field( 'post_content', $viejo_id ) ),
					'post_excerpt'  => wp_slash( (string) get_post_field( 'post_excerpt', $viejo_id ) ),
					// LocateAndFilter ordenaba por fecha, del más nuevo al más viejo, sin
					// mirar el campo Orden: se pasa ese puesto para que el diseño propio
					// del plugin, que ordena por el campo Orden, salga igual.
					'menu_order'    => $puestos[ $viejo_id ] ?? 0,
					// La fecha original: de ella sale el orden de la lista.
					'post_date'     => (string) get_post_field( 'post_date', $viejo_id ),
					'post_date_gmt' => (string) get_post_field( 'post_date_gmt', $viejo_id ),
				],
				true
			);
			if ( is_wp_error( $nuevo_id ) ) {
				WP_CLI::warning( "No se pudo crear «{$titulo}»: " . $nuevo_id->get_error_message() );
				continue;
			}

			update_post_meta( $nuevo_id, '_mdu_laf_id', $viejo_id );
			if ( null !== $lat && null !== $lng ) {
				update_post_meta( $nuevo_id, MDU_Ajustes::META_LAT, $lat );
				update_post_meta( $nuevo_id, MDU_Ajustes::META_LNG, $lng );
			}

			// Campos extra con nombre reconocible.
			foreach ( $mapa_campos as $clave_vieja => $campo ) {
				$valor = trim( (string) get_post_meta( $viejo_id, $clave_vieja, true ) );
				if ( '' === $valor ) {
					continue;
				}
				$tipo  = MDU_Ajustes::campos_ubicacion()[ $campo ]['tipo'];
				$valor = match ( $tipo ) {
					'url'      => esc_url_raw( $valor, [ 'http', 'https' ] ),
					'perfiles' => MDU_Datos::limpiar_perfiles( $valor ),
					'email'    => sanitize_email( $valor ),
					default => sanitize_textarea_field( $valor ),
				};
				if ( '' !== $valor && '' === (string) get_post_meta( $nuevo_id, '_mdu_' . $campo, true ) ) {
					update_post_meta( $nuevo_id, '_mdu_' . $campo, wp_slash( $valor ) );
				}
			}

			// El contenido del punto se reparte en los campos de siempre
			// (dirección, teléfono, correo…); lo que no se reconoce va a «Texto adicional».
			$contenido = trim( (string) get_post_field( 'post_content', $viejo_id ) );
			if ( '' !== $contenido ) {
				foreach ( self::separar_contenido( $contenido ) as $campo => $valor ) {
					if ( '' === (string) get_post_meta( $nuevo_id, '_mdu_' . $campo, true ) ) {
						update_post_meta( $nuevo_id, '_mdu_' . $campo, wp_slash( $valor ) );
					}
				}
			}

			$this->datos_plantilla( $viejo_id, (int) $nuevo_id, $campos_plantilla );

			$imagen = (int) get_post_thumbnail_id( $viejo_id );
			if ( $imagen ) {
				set_post_thumbnail( $nuevo_id, $imagen );
			}

			foreach ( $terminos as $vieja => $nueva ) {
				$viejos = wp_get_object_terms( $viejo_id, $vieja );
				if ( is_wp_error( $viejos ) || ! $viejos ) {
					continue;
				}
				$nuevos = [];
				foreach ( $viejos as $t ) {
					$nuevos[] = $this->termino_equivalente( $t, $nueva, $equivalencias );
				}
				wp_set_object_terms( $nuevo_id, array_filter( $nuevos ), $nueva );
			}

			++$creados;
		}

		$verbo = $prueba ? 'Se crearían' : 'Creadas';
		WP_CLI::success( "Ubicaciones — {$verbo}: {$creados}. Ya existían: {$saltados} (completadas: {$completados}). Sin coordenadas: {$sin_coordenadas}." );

		$this->importar_mapas( $prueba, $equivalencias, $campos_plantilla );

		if ( ! $prueba ) {
			WP_CLI::log( 'Siguiente paso: desactivar LocateAndFilter y comparar cada mapa con como se veía. El shortcode de las páginas no se cambia.' );
		}
	}

	/**
	 * Lo que el modo «Plantilla del sitio» necesita de cada punto.
	 *
	 * @param array<string, string> $campos_plantilla meta_key vieja => marcador.
	 */
	private function datos_plantilla( int $viejo_id, int $nuevo_id, array $campos_plantilla ): void {
		$contenido = (string) get_post_field( 'post_content', $viejo_id );
		update_post_meta( $nuevo_id, MDU_Plantilla::META_CONTENIDO, wp_slash( wp_kses_post( $contenido ) ) );

		$campos = [];
		foreach ( [ 'street' => 'locate-anything-street', 'streetnum' => 'locate-anything-streetnumber', 'city' => 'locate-anything-city', 'country' => 'locate-anything-country', 'state' => 'locate-anything-state', 'zip' => 'locate-anything-zip', 'lat' => 'locate-anything-lat', 'lon' => 'locate-anything-lon' ] as $marcador => $clave ) {
			$campos[ $marcador ] = sanitize_textarea_field( (string) get_post_meta( $viejo_id, $clave, true ) );
		}
		foreach ( $campos_plantilla as $clave => $marcador ) {
			$campos[ $marcador ] = sanitize_textarea_field( (string) get_post_meta( $viejo_id, $clave, true ) );
		}
		update_post_meta( $nuevo_id, MDU_Plantilla::META_CAMPOS, wp_slash( $campos ) );

		// Pin propio del punto, si lo tenía.
		$tipo = (string) get_post_meta( $viejo_id, 'locate-anything-marker-type', true );
		$pin  = [];
		if ( 'standard' === $tipo ) {
			$propio = (string) get_post_meta( $viejo_id, 'locate-anything-custom-marker', true );
			if ( isset( MDU_Plantilla::PINES[ $propio ] ) ) {
				$pin = [ 'tipo' => 'basico', 'basico' => $propio ];
			}
		} elseif ( 'awesomemarker' === $tipo && '' !== (string) get_post_meta( $viejo_id, 'locate-anything-marker-symbol', true ) ) {
			$pin = [
				'tipo'          => 'icono',
				'simbolo'       => (string) get_post_meta( $viejo_id, 'locate-anything-marker-symbol', true ),
				'color'         => (string) get_post_meta( $viejo_id, 'locate-anything-marker-color', true ),
				'color_simbolo' => (string) get_post_meta( $viejo_id, 'locate-anything-marker-symbol-color', true ),
			];
		}
		if ( $pin ) {
			update_post_meta( $nuevo_id, MDU_Plantilla::META_PIN, wp_slash( $pin ) );
		} else {
			delete_post_meta( $nuevo_id, MDU_Plantilla::META_PIN );
		}
	}

	/**
	 * Campos extra de LocateAndFilter => nombre del marcador en las plantillas.
	 *
	 * @return array<string, string>
	 */
	private function campos_plantilla(): array {
		$mapa = [];
		foreach ( $this->lista_campos_extra() as $campo ) {
			if ( empty( $campo['field_name'] ) ) {
				continue;
			}
			$mapa[ (string) $campo['field_name'] ] = sanitize_key( remove_accents( (string) ( $campo['field_description'] ?? '' ) ) );
		}
		return array_filter( $mapa );
	}

	/**
	 * Crea un mapa nuestro, en modo plantilla, por cada mapa viejo publicado.
	 *
	 * @param array<string, int>    $equivalencias    Términos viejos => nuevos.
	 * @param array<string, string> $campos_plantilla Campos extra => marcador.
	 */
	private function importar_mapas( bool $prueba, array $equivalencias, array $campos_plantilla ): void {
		$mapas = get_posts( [ 'post_type' => 'locateandfiltermap', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'ID', 'order' => 'ASC' ] );
		if ( ! $mapas ) {
			WP_CLI::warning( 'No hay mapas publicados de LocateAndFilter.' );
			return;
		}

		$creados = 0;
		$ya_estaban = 0;
		foreach ( $mapas as $viejo ) {
			$m = static fn( string $k ) => get_post_meta( $viejo->ID, 'locate-anything-' . $k, true );

			$fuente = (string) $m( 'source' );
			if ( 'locateanythingmarker' !== $fuente ) {
				WP_CLI::warning( "Mapa {$viejo->ID} «{$viejo->post_title}»: sus puntos salen del tipo «{$fuente}». Este caso se migra a mano." );
				continue;
			}

			$existe = get_posts( [ 'post_type' => MDU_Tipos::MAPA, 'post_status' => 'any', 'meta_key' => '_mdu_laf_mapa_id', 'meta_value' => $viejo->ID, 'fields' => 'ids', 'numberposts' => 1 ] ); // phpcs:ignore WordPress.DB.SlowDBQuery
			if ( $existe ) {
				++$ya_estaban;
				continue;
			}
			$ajustes = $this->ajustes_mapa( (int) $viejo->ID, $m, $equivalencias, $campos_plantilla );
			$this->avisar_plantillas( (int) $viejo->ID, $ajustes );
			if ( $prueba ) {
				++$creados;
				WP_CLI::log( "  Se crearía el mapa {$viejo->ID} «{$viejo->post_title}»." );
				continue;
			}

			$nuevo   = wp_insert_post( [ 'post_type' => MDU_Tipos::MAPA, 'post_status' => 'publish', 'post_title' => wp_slash( $viejo->post_title ) ], true );
			if ( is_wp_error( $nuevo ) ) {
				WP_CLI::warning( "No se pudo crear el mapa «{$viejo->post_title}»: " . $nuevo->get_error_message() );
				continue;
			}
			update_post_meta( $nuevo, '_mdu_laf_mapa_id', (int) $viejo->ID );
			update_post_meta( $nuevo, MDU_Plantilla::META, wp_slash( MDU_Plantilla::limpiar( $ajustes ) ) );
			++$creados;
			WP_CLI::log( "  Mapa {$viejo->ID} «{$viejo->post_title}» → mapa {$nuevo} (modo plantilla)." );
		}

		$verbo = $prueba ? 'Se crearían' : 'Creados';
		WP_CLI::success( "Mapas — {$verbo}: {$creados}. Ya existían: {$ya_estaban}." );
	}

	/**
	 * Reparte en los campos de siempre el contenido de un punto del plugin
	 * anterior (que traía todo junto): teléfono y correo (con o sin enlace y
	 * su etiqueta «Tel:», «Correo:»…), horario, el nombre en negrita del
	 * principio (va a «Texto adicional») y el resto, como dirección.
	 *
	 * @return array<string, string> Campo => valor ya limpio.
	 */
	public static function separar_contenido( string $html ): array {
		$campos = [];
		$h      = str_replace( [ "\r\n", "\r", '&nbsp;' ], [ "\n", "\n", ' ' ], $html );
		// LocateAndFilter pintaba el contenido sin wpautop: un salto suelto se veía
		// como un espacio y solo la línea en blanco separaba bloques.
		$h      = preg_replace( '/(?<!\n)\n(?!\n)/', ' ', $h );
		$h      = preg_replace( '/<br\s*\/?>|<\/p>|<\/div>|<\/li>/i', "\n", $h );
		$texto  = static fn( string $x ): string => trim( preg_replace( '/[ \t]+/', ' ', html_entity_decode( wp_strip_all_tags( $x ), ENT_QUOTES, 'UTF-8' ) ) );

		// Correo.
		$correo = '';
		if ( preg_match( '/href=["\']mailto:([^"\'?]+)/i', $h, $m ) ) {
			$correo = sanitize_email( $m[1] );
		} elseif ( preg_match( '/(?<![\w.+-])[\w.+-]+@[\w-]+(?:\.[\w-]+)+/', wp_strip_all_tags( $h ), $m ) ) {
			$correo = sanitize_email( $m[0] );
		}
		if ( $correo ) {
			$campos['correo'] = $correo;
		}
		// Teléfono: el texto del enlace tel:, o lo que sigue a «Tel:».
		if ( preg_match( '/<a[^>]*href=["\']tel:[^"\']*["\'][^>]*>(.*?)<\/a>/is', $h, $m ) ) {
			$campos['telefono'] = sanitize_text_field( $texto( $m[1] ) );
		} elseif ( preg_match( '/(?:Tel(?:éfono|efono|\.)?|Teléfonos?|Phone|PBX)\s*:?\s*(?:<\/(?:strong|b)>)?\s*([+(]?\d[\d\s().\/-]{5,}\d)/iu', $h, $m ) ) {
			$campos['telefono'] = sanitize_text_field( $m[1] );
		}
		// Horario: lo que sigue a «Horario:» hasta el fin de la línea.
		if ( preg_match( '/Horarios?\s*:?\s*(?:<\/(?:strong|b)>)?\s*([^\n]+)/iu', $h, $m ) ) {
			$campos['horario'] = sanitize_textarea_field( $texto( $m[1] ) );
		}

		// Se quitan esas partes, con su etiqueta y su enlace.
		$etiqueta = '(?:<(?:strong|b)>\s*)?(?:Tel(?:éfono|efono|\.)?|Teléfonos?|Phone|PBX|Correo(?: electrónico)?|E-?mail|Horarios?)\s*:?\s*(?:<\/(?:strong|b)>)?\s*:?\s*';
		$h        = preg_replace( '/' . $etiqueta . '(?:<a\b[^>]*>.*?<\/a>|[^<\n]*)/isu', '', $h );
		$h        = preg_replace( '/<a[^>]*href=["\'](?:tel|mailto):[^>]*>.*?<\/a>/is', '', $h );
		if ( ! empty( $campos['correo'] ) ) {
			$h = str_ireplace( $campos['correo'], '', $h );
		}

		// El nombre en negrita del principio.
		if ( preg_match( '/^\s*<(strong|b)\b[^>]*>(.*?)<\/\1>/is', $h, $m ) ) {
			$nombre = $texto( $m[2] );
			if ( '' !== $nombre ) {
				$campos['texto'] = '<strong>' . esc_html( $nombre ) . '</strong>';
			}
			$h = substr( $h, strlen( $m[0] ) );
		}

		// Lo que queda es la dirección, una línea por renglón.
		$lineas = array_filter( array_map( $texto, explode( "\n", wp_strip_all_tags( $h ) ) ), static fn( $l ) => '' !== $l );
		if ( $lineas ) {
			$campos['direccion'] = sanitize_textarea_field( implode( "\n", $lineas ) );
		}
		return $campos;
	}

	/**
	 * Reparte en los campos de siempre el contenido de las ubicaciones ya
	 * importadas que lo tienen todo en «Texto adicional».
	 *
	 * ## OPTIONS
	 *
	 * [--prueba]
	 * : Solo muestra cómo quedaría, sin guardar.
	 *
	 * @subcommand separar-campos
	 */
	public function separar_campos( array $args, array $assoc ): void {
		$prueba = isset( $assoc['prueba'] );
		$ids    = get_posts( [ 'post_type' => MDU_Tipos::UBICACION, 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => '_mdu_laf_id' ] ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		$hechos = 0;
		foreach ( $ids as $id ) {
			$viejo     = (int) get_post_meta( $id, '_mdu_laf_id', true );
			$contenido = trim( (string) get_post_field( 'post_content', $viejo ) );
			if ( '' === $contenido ) {
				$contenido = (string) get_post_meta( $id, MDU_Plantilla::META_CONTENIDO, true );
			}
			$actual = (string) get_post_meta( $id, '_mdu_texto', true );
			// Solo si «Texto adicional» todavía tiene el contenido entero tal como se importó.
			if ( '' === $contenido || ( '' !== $actual && wp_kses( $contenido, MDU_Admin_Ubicacion::html_permitido() ) !== $actual ) ) {
				WP_CLI::log( "  {$id} «" . get_the_title( $id ) . '»: ya editada o sin contenido, se deja.' );
				continue;
			}
			$campos = self::separar_contenido( $contenido );
			WP_CLI::log( "  {$id} «" . get_the_title( $id ) . '»:' );
			foreach ( $campos as $campo => $valor ) {
				WP_CLI::log( "      {$campo}: " . str_replace( "\n", ' / ', $valor ) );
			}
			if ( $prueba ) {
				continue;
			}
			delete_post_meta( $id, '_mdu_texto' );
			foreach ( $campos as $campo => $valor ) {
				$existente = (string) get_post_meta( $id, '_mdu_' . $campo, true );
				if ( '' === $existente || 'texto' === $campo ) {
					update_post_meta( $id, '_mdu_' . $campo, wp_slash( $valor ) );
				}
			}
			++$hechos;
		}
		WP_CLI::success( $prueba ? 'Prueba: no se guardó nada.' : "Repartidas: {$hechos}." );
	}

	/**
	 * Avisa lo que no va a quedar igual en las plantillas: enlaces a la página
	 * del punto (las ubicaciones no tienen página) y etiquetas o atributos que
	 * la limpieza quita.
	 *
	 * @param array<string, mixed> $ajustes Ajustes ya traducidos.
	 */
	private function avisar_plantillas( int $viejo_id, array $ajustes ): void {
		$partes = [
			'bloque'    => [ (string) $ajustes['bloque'], MDU_Plantilla::limpiar_bloque( (string) $ajustes['bloque'] ) ],
			'renglón'   => [ (string) $ajustes['lista'], MDU_Plantilla::limpiar_ficha( (string) $ajustes['lista'] ) ],
			'ventanita' => [ (string) $ajustes['popup'], MDU_Plantilla::limpiar_ficha( (string) $ajustes['popup'] ) ],
		];
		$nombres = static function ( string $html ): array {
			preg_match_all( '/<([a-z][a-z0-9-]*)/i', $html, $t );
			preg_match_all( '/\s([a-z][a-z0-9:_-]*)\s*=/i', $html, $a );
			return array_unique( array_merge( array_map( static fn( $x ) => '<' . strtolower( $x ) . '>', $t[1] ), array_map( 'strtolower', $a[1] ) ) );
		};
		foreach ( $partes as $parte => [ $antes, $despues ] ) {
			if ( false !== stripos( $antes, '|post_link|' ) ) {
				WP_CLI::warning( "Mapa {$viejo_id}: la plantilla del {$parte} usa |post_link|; las ubicaciones no tienen página propia y ese enlace daría 404. Revisarlo a mano." );
			}
			$quitados = array_diff( $nombres( $antes ), $nombres( $despues ) );
			if ( $quitados ) {
				WP_CLI::warning( "Mapa {$viejo_id}: la limpieza de la plantilla del {$parte} quita " . implode( ', ', $quitados ) . '. Comparar con el sitio antes de desactivar LocateAndFilter.' );
			}
		}
	}

	/**
	 * Traduce los ajustes de un mapa viejo a los del modo plantilla.
	 *
	 * @param callable              $m                Lee un ajuste del mapa viejo.
	 * @param array<string, int>    $equivalencias    Términos viejos => nuevos.
	 * @param array<string, string> $campos_plantilla Campos extra => marcador.
	 * @return array<string, mixed>
	 */
	private function ajustes_mapa( int $viejo_id, callable $m, array $equivalencias, array $campos_plantilla ): array {
		$diseno = (string) $m( 'map-template' );
		$bloque = (string) $m( 'map-template-html-' . $diseno );
		if ( '' === trim( $bloque ) ) {
			$archivo = MDU_DIR . 'includes/bloques/' . ( preg_match( '/^basic-[0-3]$/', $diseno ) ? $diseno : 'basic-0' ) . '.html';
			$bloque  = (string) file_get_contents( $archivo ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		}

		[ $lat, $lng ] = array_map( 'trim', array_pad( explode( ',', (string) ( $m( 'start-position' ) ?: '51.505, -0.09' ) ), 2, '' ) );

		$tipo_pin = (string) $m( 'marker-type' );
		if ( 'awesomemarker' === $tipo_pin ) {
			$pin = [ 'tipo' => 'icono', 'simbolo' => (string) $m( 'marker-symbol' ), 'color' => (string) $m( 'marker-color' ), 'color_simbolo' => (string) $m( 'marker-symbol-color' ) ];
		} elseif ( 'standard' === $tipo_pin ) {
			$pin = [ 'tipo' => 'basico', 'basico' => (string) $m( 'default-marker' ) ];
		} else {
			$pin = [ 'tipo' => 'basico', 'basico' => 'basic-0' ];
		}

		$tax_nuestra = [ 'locateanythingmarkercategory' => 'cats', 'locateanythingmarkertag' => 'tipos' ];
		$a_nuestros  = static function ( $ids, string $vieja ) use ( $equivalencias ): array {
			$salida = [];
			foreach ( (array) maybe_unserialize( $ids ) as $id ) {
				if ( isset( $equivalencias[ $vieja . ':' . (int) $id ] ) ) {
					$salida[] = $equivalencias[ $vieja . ':' . (int) $id ];
				}
			}
			return $salida;
		};

		$filtros = [];
		foreach ( array_filter( (array) maybe_unserialize( $m( 'show-filters' ) ) ) as $vieja ) {
			if ( ! isset( $tax_nuestra[ $vieja ] ) ) {
				WP_CLI::warning( "Mapa {$viejo_id}: el filtro por «{$vieja}» no se puede migrar solo." );
				continue;
			}
			$forma = (string) $m( 'display-filter-' . $vieja );
			if ( 'tokenize' === $forma ) {
				$forma = 'select';
			}
			if ( 'range' === $forma ) {
				WP_CLI::warning( "Mapa {$viejo_id}: el filtro de rango por «{$vieja}» no se migra." );
				continue;
			}
			$etiqueta = (string) $m( 'filter-selector-label-' . $vieja );
			if ( '' === $etiqueta && taxonomy_exists( $vieja ) ) {
				$etiqueta = (string) get_taxonomy( $vieja )->labels->name;
			}
			$filtros[] = [
				'tax'        => $tax_nuestra[ $vieja ],
				'forma'      => $forma,
				'etiqueta'   => $etiqueta,
				'clase'      => $vieja,
				'orden'      => (int) ( $m( 'filter-selector-sort-' . $vieja ) ?: 9999 ),
				'permitidos' => $a_nuestros( $m( 'allowed-filters-value-' . $vieja ), $vieja ),
			];
		}

		$restringir = [ 'cats' => [], 'tipos' => [] ];
		foreach ( array_filter( (array) maybe_unserialize( $m( 'filters' ) ) ) as $vieja ) {
			if ( isset( $tax_nuestra[ $vieja ] ) ) {
				$restringir[ $tax_nuestra[ $vieja ] ] = $a_nuestros( $m( 'allowed-filters-value-' . $vieja ), $vieja );
			}
		}

		$preset = (string) $m( 'tooltip-preset' );

		return [
			'activo'         => true,
			'id_html'        => $viejo_id,
			'bloque'         => $bloque,
			'lista'          => $this->marcadores( (string) $m( 'default-nav-template' ), $campos_plantilla ),
			'popup'          => $this->marcadores( (string) $m( 'default-tooltip-template' ), $campos_plantilla ),
			'ancho'          => (string) $m( 'map-width' ),
			'alto'           => (string) $m( 'map-height' ),
			'centro_lat'     => $lat,
			'centro_lng'     => $lng,
			'zoom'           => (int) ( $m( 'start-zoom' ) ?: 1 ),
			'zoom_min'       => (int) ( $m( 'min-zoom' ) ?: 2 ),
			'zoom_max'       => (int) ( $m( 'max-zoom' ) ?: 18 ),
			'rueda'          => '1' === (string) $m( 'scrollWheelZoom' ),
			'por_pagina'     => (int) ( $m( 'nav-number' ) ?: 10 ),
			'evento_lista'   => 'click' === $m( 'navlist-event' ) ? 'click' : 'hover',
			'solo_visibles'  => '1' === (string) $m( 'display_only_inbound' ),
			'estilo_popup'   => 'squared' === $m( 'tooltip-style' ) ? 'squared' : 'rounded',
			'clase_popup'    => 'default' === $preset ? '' : $preset,
			'alto_imagen'    => (string) $m( 'nice-tooltips-img-height' ),
			'simbolo_tamano' => (int) $m( 'marker-size' ),
			'atribucion'     => '1' === (string) $m( 'show-attribution-label' ),
			'ocultar_carga'  => '1' === (string) $m( 'hide-splashscreen' ),
			'pin'            => $pin,
			'filtros'        => $filtros,
			'restringir'     => $restringir,
		];
	}

	/**
	 * Cambia los marcadores con nombre largo (|tipo::campo|, |taxonomía|) por
	 * los del plugin (|campo|, |categoria|, |tipo|).
	 *
	 * @param array<string, string> $campos_plantilla Campos extra => marcador.
	 */
	private function marcadores( string $plantilla, array $campos_plantilla ): string {
		$plantilla = (string) preg_replace( '/\|[a-z0-9_-]+::([^|]+)\|/i', '|$1|', $plantilla );
		return strtr(
			$plantilla,
			[
				'|locateanythingmarkercategory|' => '|categoria|',
				'|locateanythingmarkertag|'      => '|tipo|',
			]
		);
	}

	/**
	 * Busca o crea el término nuevo, respetando la jerarquía del viejo.
	 *
	 * @param array<string, int> $equivalencias Caché viejo => nuevo.
	 */
	private function termino_equivalente( WP_Term $viejo, string $taxonomia, array &$equivalencias ): int {
		$clave = $viejo->taxonomy . ':' . $viejo->term_id;
		if ( isset( $equivalencias[ $clave ] ) ) {
			return $equivalencias[ $clave ];
		}

		$padre = 0;
		if ( $viejo->parent ) {
			$viejo_padre = get_term( $viejo->parent, $viejo->taxonomy );
			if ( $viejo_padre instanceof WP_Term ) {
				$padre = $this->termino_equivalente( $viejo_padre, $taxonomia, $equivalencias );
			}
		}

		$existe = get_terms(
			[
				'taxonomy'   => $taxonomia,
				'name'       => $viejo->name,
				'parent'     => $padre,
				'hide_empty' => false,
				'fields'     => 'ids',
				'number'     => 1,
			]
		);
		if ( ! is_wp_error( $existe ) && $existe ) {
			$id = (int) $existe[0];
		} else {
			$nuevo = wp_insert_term( $viejo->name, $taxonomia, [ 'parent' => $padre ] );
			$id    = is_wp_error( $nuevo ) ? (int) ( $nuevo->get_error_data( 'term_exists' ) ?? 0 ) : (int) $nuevo['term_id'];
		}

		$equivalencias[ $clave ] = $id;
		return $id;
	}

	/**
	 * Lee la lista de campos extra de LocateAndFilter y decide a qué campo
	 * nuestro corresponde cada uno, por su descripción.
	 *
	 * @return array<string, string> meta_key vieja => campo nuevo.
	 */
	private function campos_extra(): array {
		$lista = $this->lista_campos_extra();
		if ( ! $lista ) {
			return [];
		}

		// Los enlaces viejos de Waze y Maps no se copian: el plugin los arma solo
		// con la latitud y la longitud.
		$reglas = [
			'instagram'   => '/instagram/iu',
			'correo'      => '/correo|e-?mail|mail/iu',
			'telefono'    => '/tel[eé]fono|tel\b|phone|celular|whats/iu',
			'horario'     => '/horario|hours|schedule|atenci[oó]n/iu',
			'web'         => '/\bweb\b|sitio|website|p[aá]gina/iu',
			'direccion'   => '/direcci[oó]n|address|addres|ubicaci[oó]n/iu',
		];

		$mapa = [];
		foreach ( $lista as $campo ) {
			if ( empty( $campo['field_name'] ) || preg_match( '/waze|maps|mapa|google/iu', (string) ( $campo['field_description'] ?? '' ) ) ) {
				continue;
			}
			$descripcion = (string) ( $campo['field_description'] ?? '' );
			foreach ( $reglas as $nuestro => $patron ) {
				if ( preg_match( $patron, $descripcion ) || preg_match( $patron, (string) $campo['field_name'] ) ) {
					$mapa[ (string) $campo['field_name'] ] = $nuestro;
					break;
				}
			}
		}
		return $mapa;
	}

	/**
	 * La lista de campos extra de LocateAndFilter.
	 *
	 * @return array<int, array<string, string>>
	 */
	private function lista_campos_extra(): array {
		$lista = get_option( 'locate-anything-option-additional-field-list' );
		// LocateAndFilter la guarda serializada dos veces: un string con JSON adentro.
		$lista = maybe_unserialize( $lista );
		if ( is_string( $lista ) ) {
			$texto = $lista;
			$lista = json_decode( $texto, true );
			// Algunas versiones la guardan con las comillas escapadas (\"): sin
			// esto no se reconocía ningún campo extra (Dirección, Teléfono…).
			if ( ! is_array( $lista ) ) {
				$lista = json_decode( stripslashes( $texto ), true );
			}
		}
		return is_array( $lista ) ? array_values( array_filter( $lista, 'is_array' ) ) : [];
	}

	/**
	 * Enciende o apaga la página propia de cada ubicación (lo mismo que
	 * «Ubicaciones → Ajustes»).
	 *
	 * ## OPTIONS
	 *
	 * <estado>
	 * : si o no.
	 *
	 * [--slug=<slug>]
	 * : Dirección de las páginas (sitio.com/<slug>/<ubicación>/). Respeta mayúsculas.
	 *
	 * ## EXAMPLES
	 *
	 *     wp mapa-ubicaciones paginas si --slug=sucursales
	 *     wp mapa-ubicaciones paginas no
	 *
	 * @subcommand paginas
	 *
	 * @param array<int, string>    $args  Argumentos.
	 * @param array<string, string> $assoc Opciones.
	 */
	public function paginas( array $args, array $assoc ): void {
		$estado = strtolower( (string) ( $args[0] ?? '' ) );
		if ( ! in_array( $estado, [ 'si', 'sí', 'no' ], true ) ) {
			WP_CLI::error( 'Usa «si» o «no».' );
		}
		$slug = isset( $assoc['slug'] ) ? (string) $assoc['slug'] : MDU_Tipos::slug_paginas();
		MDU_Tipos::guardar_paginas( 'no' !== $estado, $slug );
		// Rehacer ya las direcciones: en WP-CLI no hay «próxima carga» con el tipo nuevo.
		MDU_Tipos::registrar();
		MDU_Tipos::rehacer_direcciones();
		WP_CLI::success( MDU_Tipos::paginas_activas() ? 'Páginas propias encendidas: ' . home_url( '/' . MDU_Tipos::slug_paginas() . '/<ubicación>/' ) : 'Páginas propias apagadas.' );
	}
}
