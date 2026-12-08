<?php
/**
 * Arma los datos de un mapa: qué ubicaciones entran, el HTML de su ventanita
 * y de su renglón en la lista, y las opciones de los filtros.
 *
 * Todo el HTML se arma y se escapa aquí, en el servidor. El navegador solo lo
 * coloca: no concatena textos de la base de datos.
 *
 * @package SW_Mapa_Ubicaciones
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SWMU_Datos {

	/**
	 * Ubicaciones publicadas del mapa, con coordenadas, en el orden elegido.
	 *
	 * @param array<string, mixed> $ajustes Ajustes del mapa.
	 * @return WP_Post[]
	 */
	public static function ubicaciones( array $ajustes ): array {
		$args = [
			'post_type'              => SWMU_Tipos::UBICACION,
			'post_status'            => 'publish',
			'posts_per_page'         => 2000,
			'no_found_rows'          => true,
			'update_post_term_cache' => true,
			'meta_query'             => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				'relation' => 'AND',
				[ 'key' => SWMU_Ajustes::META_LAT, 'compare' => 'EXISTS' ],
				[ 'key' => SWMU_Ajustes::META_LNG, 'compare' => 'EXISTS' ],
			],
			'orderby'                => 'titulo' === $ajustes['orden'] ? [ 'title' => 'ASC' ] : [ 'menu_order' => 'ASC', 'title' => 'ASC' ],
		];

		if ( ! empty( $ajustes['categorias_incluidas'] ) ) {
			$args['tax_query'] = [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				[
					'taxonomy'         => SWMU_Tipos::CATEGORIA,
					'field'            => 'term_id',
					'terms'            => array_map( 'intval', $ajustes['categorias_incluidas'] ),
					'include_children' => true,
				],
			];
		}

		return get_posts( $args );
	}

	/**
	 * Todo lo que necesita el JS del mapa.
	 *
	 * @param WP_Post[]            $ubicaciones Ubicaciones del mapa.
	 * @param array<string, mixed> $ajustes     Ajustes del mapa.
	 * @return array<int, array<string, mixed>>
	 */
	public static function para_js( array $ubicaciones, array $ajustes ): array {
		$salida = [];
		foreach ( $ubicaciones as $u ) {
			$lat = (float) get_post_meta( $u->ID, SWMU_Ajustes::META_LAT, true );
			$lng = (float) get_post_meta( $u->ID, SWMU_Ajustes::META_LNG, true );

			$salida[] = [
				'id'     => $u->ID,
				'lat'    => $lat,
				'lng'    => $lng,
				// Texto plano para el «title» del pin: sin las entidades que pone wptexturize.
				'titulo' => html_entity_decode( wp_strip_all_tags( get_the_title( $u ) ), ENT_QUOTES, 'UTF-8' ),
				'cats'   => self::terminos_con_ancestros( $u->ID, SWMU_Tipos::CATEGORIA ),
				'tipos'  => self::terminos_con_ancestros( $u->ID, SWMU_Tipos::TIPO ),
				'popup'  => self::ficha( $u, $lat, $lng, $ajustes, 'popup' ),
				'lista'  => self::ficha( $u, $lat, $lng, $ajustes, 'lista' ),
			];
		}
		return $salida;
	}

	/**
	 * IDs de los términos de la ubicación y de todos sus superiores: así, al
	 * filtrar por un departamento, entran también sus municipios.
	 *
	 * @return int[]
	 */
	private static function terminos_con_ancestros( int $post_id, string $taxonomia ): array {
		$ids = wp_get_object_terms( $post_id, $taxonomia, [ 'fields' => 'ids' ] );
		if ( is_wp_error( $ids ) ) {
			return [];
		}
		$todos = [];
		foreach ( $ids as $id ) {
			$todos[] = (int) $id;
			foreach ( get_ancestors( (int) $id, $taxonomia, 'taxonomy' ) as $ancestro ) {
				$todos[] = (int) $ancestro;
			}
		}
		return array_values( array_unique( $todos ) );
	}

	/**
	 * HTML de una ubicación, para la ventanita o para la lista.
	 *
	 * @param array<string, mixed> $ajustes Ajustes del mapa.
	 * @param string               $donde   'popup' o 'lista'.
	 */
	public static function ficha( WP_Post $u, float $lat, float $lng, array $ajustes, string $donde ): string {
		$campos = (array) $ajustes[ 'popup' === $donde ? 'popup_campos' : 'lista_campos' ];
		$html   = '';

		if ( in_array( 'imagen', $campos, true ) && has_post_thumbnail( $u ) ) {
			$html .= '<div class="swmu-ficha__imagen">' . get_the_post_thumbnail( $u, 'medium', [ 'loading' => 'popup' === $donde ? 'eager' : 'lazy', 'alt' => '' ] ) . '</div>';
		}

		$html .= '<p class="swmu-ficha__titulo">' . esc_html( get_the_title( $u ) ) . '</p>';

		$datos = '';
		foreach ( $campos as $campo ) {
			if ( 'imagen' === $campo ) {
				continue;
			}
			$valor = (string) get_post_meta( $u->ID, '_swmu_' . $campo, true );
			if ( '' === trim( $valor ) ) {
				continue;
			}
			$datos .= self::dato( $campo, $valor );
		}
		if ( $datos ) {
			$html .= '<div class="swmu-ficha__datos">' . $datos . '</div>';
		}

		$con_waze = ! empty( $ajustes[ 'popup' === $donde ? 'boton_waze_popup' : 'boton_waze_lista' ] );
		$con_maps = ! empty( $ajustes[ 'popup' === $donde ? 'boton_maps_popup' : 'boton_maps_lista' ] );

		if ( $con_waze || $con_maps ) {
			$html .= '<div class="swmu-acciones">';
			if ( $con_waze ) {
				$html .= self::boton( self::url_waze( $lat, $lng ), (string) $ajustes['texto_boton_waze'], 'waze', (int) $ajustes['icono_waze'] );
			}
			if ( $con_maps ) {
				$html .= self::boton( self::url_maps( $lat, $lng ), (string) $ajustes['texto_boton_maps'], 'maps', (int) $ajustes['icono_maps'] );
			}
			$html .= '</div>';
		}

		return '<div class="swmu-ficha swmu-ficha--' . esc_attr( $donde ) . '">' . $html . '</div>';
	}

	public static function url_waze( float $lat, float $lng ): string {
		return 'https://waze.com/ul?ll=' . self::numero( $lat ) . ',' . self::numero( $lng ) . '&navigate=yes';
	}

	public static function url_maps( float $lat, float $lng ): string {
		return 'https://www.google.com/maps/search/?api=1&query=' . self::numero( $lat ) . ',' . self::numero( $lng );
	}

	/**
	 * Coordenada como texto decimal: nunca «1.0E-5», que Waze y Maps no entienden.
	 */
	private static function numero( float $n ): string {
		$texto = rtrim( rtrim( sprintf( '%.7F', $n ), '0' ), '.' );
		return '-0' === $texto ? '0' : $texto;
	}

	/**
	 * Un dato con su ícono. Teléfono, correo, web e Instagram van como enlace.
	 */
	private static function dato( string $campo, string $valor ): string {
		$clase = 'swmu-dato swmu-dato--' . $campo;
		$icono = SWMU_Iconos::get( $campo );

		switch ( $campo ) {
			case 'telefono':
				$tel       = preg_replace( '/[^0-9+]/', '', $valor );
				$contenido = '<a href="' . esc_url( 'tel:' . $tel, [ 'tel' ] ) . '">' . esc_html( $valor ) . '</a>';
				break;

			case 'correo':
				$correo    = sanitize_email( $valor );
				$contenido = '<a href="' . esc_url( 'mailto:' . $correo, [ 'mailto' ] ) . '">' . esc_html( $correo ) . '</a>';
				break;

			case 'web':
				$texto     = preg_replace( '#^https?://(www\.)?#', '', untrailingslashit( $valor ) );
				$contenido = '<a href="' . esc_url( $valor ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $texto ) . '</a>';
				break;

			case 'instagram':
				$usuario   = self::usuario_instagram( $valor );
				$contenido = '<a href="' . esc_url( $valor ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $usuario ? '@' . $usuario : 'Instagram' ) . '</a>';
				break;

			case 'texto':
				$contenido = wpautop( wp_kses( $valor, SWMU_Admin_Ubicacion::html_permitido() ) );
				return '<div class="' . esc_attr( $clase ) . '">' . $contenido . '</div>';

			default:
				$contenido = nl2br( esc_html( $valor ) );
		}

		return '<p class="' . esc_attr( $clase ) . '">' . $icono . '<span>' . $contenido . '</span></p>';
	}

	private static function usuario_instagram( string $url ): string {
		if ( preg_match( '#instagram\.com/([A-Za-z0-9._]+)#', $url, $m ) ) {
			return $m[1];
		}
		return '';
	}

	private static function boton( string $url, string $texto, string $tipo, int $icono_id ): string {
		$src = $icono_id ? wp_get_attachment_url( $icono_id ) : '';
		if ( ! $src ) {
			$src = self::icono_predeterminado( $tipo );
		}
		$icono = '<img src="' . esc_url( $src ) . '" alt="" width="18" height="18">';

		return '<a class="swmu-boton swmu-boton--' . esc_attr( $tipo ) . '" href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">'
			. $icono . '<span>' . esc_html( $texto ) . '</span></a>';
	}

	/**
	 * Íconos de Waze y Google Maps que trae el plugin. Se usan mientras el mapa
	 * no tenga otros elegidos en «Ventanita del pin».
	 */
	public static function icono_predeterminado( string $tipo ): string {
		return SWMU_URL . 'assets/img/' . ( 'waze' === $tipo ? 'waze.svg' : 'google-maps.svg' );
	}

	/**
	 * Opciones del filtro: solo los términos que tienen ubicaciones en este mapa.
	 *
	 * Devuelve el árbol: [ ['id'=>, 'nombre'=>, 'hijos'=>[...]], ... ].
	 *
	 * @param array<int, array<string, mixed>> $datos     Ubicaciones ya armadas para el JS.
	 * @param string                           $clave     'cats' o 'tipos'.
	 * @param string                           $taxonomia Taxonomía.
	 * @return array<int, array<string, mixed>>
	 */
	public static function arbol_filtro( array $datos, string $clave, string $taxonomia ): array {
		$usados = [];
		foreach ( $datos as $d ) {
			foreach ( $d[ $clave ] as $id ) {
				$usados[ $id ] = true;
			}
		}
		if ( ! $usados ) {
			return [];
		}

		$terminos = get_terms(
			[
				'taxonomy'   => $taxonomia,
				'include'    => array_keys( $usados ),
				'hide_empty' => false,
				'orderby'    => 'name',
			]
		);
		if ( is_wp_error( $terminos ) ) {
			return [];
		}

		$por_padre = [];
		foreach ( $terminos as $t ) {
			$por_padre[ (int) $t->parent ][] = $t;
		}

		$armar = static function ( int $padre ) use ( &$armar, $por_padre ): array {
			$nivel = [];
			foreach ( $por_padre[ $padre ] ?? [] as $t ) {
				$nivel[] = [
					'id'     => (int) $t->term_id,
					'nombre' => $t->name,
					'hijos'  => $armar( (int) $t->term_id ),
				];
			}
			return $nivel;
		};

		return $armar( 0 );
	}
}

/**
 * Íconos en SVG, dibujados aquí (sin fuentes de íconos ni CDN).
 * Usan currentColor para tomar el color del texto o del botón.
 */
final class SWMU_Iconos {

	private const TRAZOS = [
		'direccion' => '<path d="M12 21s-7-6.1-7-11.5A7 7 0 0 1 19 9.5C19 14.9 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
		'telefono'  => '<path d="M5 4h3.5l1.7 4.3-2.2 1.4a11 11 0 0 0 6.3 6.3l1.4-2.2L20 15.5V19a1 1 0 0 1-1 1A16 16 0 0 1 4 5a1 1 0 0 1 1-1z"/>',
		'horario'   => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
		'correo'    => '<rect x="3.5" y="5.5" width="17" height="13" rx="2"/><path d="m4 7 8 6 8-6"/>',
		'web'       => '<circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5c2.5 2.6 3.5 5.4 3.5 8.5s-1 5.9-3.5 8.5c-2.5-2.6-3.5-5.4-3.5-8.5s1-5.9 3.5-8.5z"/>',
		'instagram' => '<rect x="4" y="4" width="16" height="16" rx="4.5"/><circle cx="12" cy="12" r="3.6"/><circle cx="16.6" cy="7.4" r=".6" fill="currentColor"/>',
	];

	public static function get( string $nombre ): string {
		if ( ! isset( self::TRAZOS[ $nombre ] ) ) {
			return '';
		}
		return '<svg class="swmu-icono" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . self::TRAZOS[ $nombre ] . '</svg>';
	}
}
