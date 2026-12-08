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
	 * Copia los puntos de LocateAndFilter como ubicaciones de este plugin.
	 *
	 * Lee el tipo «locateanythingmarker» (latitud, longitud, campos extra,
	 * imagen, orden) y sus dos taxonomías, que pasan a «Categorías» y «Tipos».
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

		$creados = 0;
		$saltados = 0;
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
					'post_title'  => wp_slash( $titulo ),
					'menu_order'  => (int) get_post_field( 'menu_order', $viejo_id ),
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
					'url'   => esc_url_raw( $valor, [ 'http', 'https' ] ),
					'email' => sanitize_email( $valor ),
					default => sanitize_textarea_field( $valor ),
				};
				if ( '' !== $valor && '' === (string) get_post_meta( $nuevo_id, '_mdu_' . $campo, true ) ) {
					update_post_meta( $nuevo_id, '_mdu_' . $campo, wp_slash( $valor ) );
				}
			}

			// El contenido del punto (casi siempre la dirección) pasa a «Texto adicional».
			$contenido = trim( (string) get_post_field( 'post_content', $viejo_id ) );
			if ( '' !== $contenido ) {
				update_post_meta( $nuevo_id, '_mdu_texto', wp_slash( wp_kses( $contenido, MDU_Admin_Ubicacion::html_permitido() ) ) );
			}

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
		WP_CLI::success( "{$verbo}: {$creados}. Ya existían: {$saltados}. Sin coordenadas: {$sin_coordenadas}." );
		if ( ! $prueba ) {
			WP_CLI::log( 'Siguiente paso: crear el mapa en «Mapa de ubicaciones → Mapas», revisar que se vea bien y después desactivar LocateAndFilter.' );
		}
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
		$lista = get_option( 'locate-anything-option-additional-field-list' );
		// LocateAndFilter la guarda serializada dos veces: un string con JSON adentro.
		$lista = maybe_unserialize( $lista );
		if ( is_string( $lista ) ) {
			$lista = json_decode( $lista, true );
		}
		if ( ! is_array( $lista ) ) {
			return [];
		}

		// Los enlaces viejos de Waze y Maps no se copian: el plugin los arma solo
		// con la latitud y la longitud.
		$reglas = [
			'instagram'   => '/instagram/i',
			'correo'      => '/correo|e-?mail|mail/i',
			'telefono'    => '/tel[eé]fono|tel\b|phone|celular|whats/i',
			'horario'     => '/horario|hours|schedule|atenci[oó]n/i',
			'web'         => '/\bweb\b|sitio|website|p[aá]gina/i',
			'direccion'   => '/direcci[oó]n|address|addres|ubicaci[oó]n/i',
		];

		$mapa = [];
		foreach ( $lista as $campo ) {
			if ( empty( $campo['field_name'] ) || preg_match( '/waze|maps|mapa|google/i', (string) ( $campo['field_description'] ?? '' ) ) ) {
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
}
