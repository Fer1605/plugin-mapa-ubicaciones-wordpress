<?php
/**
 * Pantalla de edición de una ubicación: coordenadas y datos de contacto.
 *
 * @package Mapa_Ubicaciones
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class MDU_Admin_Ubicacion {

	private const NONCE = 'mdu_ubicacion_nonce';

	public static function iniciar(): void {
		add_action( 'add_meta_boxes_' . MDU_Tipos::UBICACION, [ self::class, 'cajas' ] );
		add_action( 'save_post_' . MDU_Tipos::UBICACION, [ self::class, 'guardar' ], 10, 2 );
		add_action( 'admin_enqueue_scripts', [ self::class, 'recursos' ] );
		add_filter( 'manage_' . MDU_Tipos::UBICACION . '_posts_columns', [ self::class, 'columnas' ] );
		add_action( 'manage_' . MDU_Tipos::UBICACION . '_posts_custom_column', [ self::class, 'columna' ], 10, 2 );
		add_filter( 'enter_title_here', [ self::class, 'placeholder_titulo' ], 10, 2 );
		add_action( 'pre_get_posts', [ self::class, 'orden_en_admin' ] );
	}

	/**
	 * En la lista del admin, las ubicaciones salen en el mismo orden que en el
	 * mapa, salvo que se ordene por otra columna.
	 */
	public static function orden_en_admin( WP_Query $consulta ): void {
		if ( ! is_admin() || ! $consulta->is_main_query() || MDU_Tipos::UBICACION !== $consulta->get( 'post_type' ) ) {
			return;
		}
		if ( ! $consulta->get( 'orderby' ) ) {
			$consulta->set( 'orderby', [ 'menu_order' => 'ASC', 'title' => 'ASC' ] );
		}
	}

	public static function placeholder_titulo( string $texto, $post = null ): string {
		return ( $post instanceof WP_Post && MDU_Tipos::UBICACION === $post->post_type ) ? 'Nombre de la ubicación' : $texto;
	}

	public static function cajas(): void {
		add_meta_box( 'mdu_coordenadas', 'Ubicación en el mapa', [ self::class, 'caja_coordenadas' ], null, 'normal', 'high' );
		add_meta_box( 'mdu_datos', 'Datos que se muestran', [ self::class, 'caja_datos' ], null, 'normal', 'default' );
		if ( MDU_Plantilla::hay_mapas_plantilla() ) {
			add_meta_box( 'mdu_ficha_plantilla', 'Ficha en los mapas migrados', [ MDU_Plantilla::class, 'caja_ficha' ], null, 'normal', 'default' );
		}
	}

	public static function recursos( string $pantalla ): void {
		$actual = get_current_screen();
		if ( ! $actual || MDU_Tipos::UBICACION !== $actual->post_type || ! in_array( $pantalla, [ 'post.php', 'post-new.php' ], true ) ) {
			return;
		}
		wp_enqueue_style( 'mdu-leaflet', MDU_URL . 'assets/vendor/leaflet/leaflet.css', [], '1.9.4' );
		wp_enqueue_script( 'mdu-leaflet', MDU_URL . 'assets/vendor/leaflet/leaflet.js', [], '1.9.4', true );
		wp_enqueue_style( 'mdu-admin', MDU_URL . 'assets/css/admin.css', [], MDU_VERSION );
		wp_enqueue_script( 'mdu-admin-ubicacion', MDU_URL . 'assets/js/admin-ubicacion.js', [ 'mdu-leaflet' ], MDU_VERSION, true );
	}

	public static function caja_coordenadas( WP_Post $post ): void {
		wp_nonce_field( 'mdu_guardar_ubicacion', self::NONCE );
		$lat = get_post_meta( $post->ID, MDU_Ajustes::META_LAT, true );
		$lng = get_post_meta( $post->ID, MDU_Ajustes::META_LNG, true );
		?>
		<p class="mdu-ayuda">
			Escribe la latitud y la longitud. Los botones de Waze y Google Maps se arman solos con estos dos datos.
			El mapa de abajo muestra dónde cae el punto.
		</p>
		<div class="mdu-coords">
			<p>
				<label for="mdu_lat">Latitud</label>
				<input type="text" id="mdu_lat" name="mdu_lat" value="<?php echo esc_attr( (string) $lat ); ?>" inputmode="decimal" placeholder="14.6349">
			</p>
			<p>
				<label for="mdu_lng">Longitud</label>
				<input type="text" id="mdu_lng" name="mdu_lng" value="<?php echo esc_attr( (string) $lng ); ?>" inputmode="decimal" placeholder="-90.5069">
			</p>
		</div>
		<div id="mdu-mapa-admin" class="mdu-mapa-admin" aria-label="Mapa para elegir la ubicación"></div>
		<?php
	}

	public static function caja_datos( WP_Post $post ): void {
		echo '<p class="mdu-ayuda">Solo se muestran los campos que tengan algo escrito. Qué campos salen en la ventanita y en la lista se elige en cada mapa.</p>';
		echo '<div class="mdu-ajustes"><div class="mdu-campos mdu-campos--datos">';
		foreach ( MDU_Ajustes::campos_ubicacion() as $clave => $campo ) {
			$id       = 'mdu_' . $clave;
			$valor    = (string) get_post_meta( $post->ID, '_mdu_' . $clave, true );
			$completo = in_array( $campo['tipo'], [ 'textarea', 'html', 'perfiles' ], true );
			echo '<div class="mdu-campo' . ( $completo ? ' mdu-campo--completo' : '' ) . '">';
			echo '<label class="mdu-campo__etiqueta" for="' . esc_attr( $id ) . '">' . esc_html( $campo['etiqueta'] ) . '</label>';
			if ( $completo ) {
				echo '<textarea class="large-text" rows="' . ( 'perfiles' === $campo['tipo'] ? 2 : 3 ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $id ) . '">' . esc_textarea( $valor ) . '</textarea>';
			} else {
				echo '<input class="mdu-texto" type="' . esc_attr( $campo['tipo'] ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $id ) . '" value="' . esc_attr( $valor ) . '">';
			}
			if ( ! empty( $campo['ayuda'] ) ) {
				echo '<p class="mdu-campo__ayuda">' . esc_html( $campo['ayuda'] ) . '</p>';
			}
			echo '</div>';
		}
		echo '</div></div>';
		echo '<p class="mdu-ayuda">El orden en la lista se cambia en «Atributos → Orden» (el número más bajo va primero). La primera ubicación de la lista es la que aparece con su ventanita abierta.</p>';
	}

	public static function guardar( int $post_id, WP_Post $post ): void {
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ), 'mdu_guardar_ubicacion' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$lat = MDU_Ajustes::coordenada( isset( $_POST['mdu_lat'] ) ? sanitize_text_field( wp_unslash( $_POST['mdu_lat'] ) ) : '', 90 );
		$lng = MDU_Ajustes::coordenada( isset( $_POST['mdu_lng'] ) ? sanitize_text_field( wp_unslash( $_POST['mdu_lng'] ) ) : '', 180 );

		if ( null === $lat || null === $lng ) {
			delete_post_meta( $post_id, MDU_Ajustes::META_LAT );
			delete_post_meta( $post_id, MDU_Ajustes::META_LNG );
		} else {
			update_post_meta( $post_id, MDU_Ajustes::META_LAT, $lat );
			update_post_meta( $post_id, MDU_Ajustes::META_LNG, $lng );
		}

		MDU_Plantilla::guardar_ficha( $post_id, $lat, $lng );

		foreach ( MDU_Ajustes::campos_ubicacion() as $clave => $campo ) {
			$nombre = 'mdu_' . $clave;
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- se limpia abajo según el tipo.
			$crudo = isset( $_POST[ $nombre ] ) ? wp_unslash( $_POST[ $nombre ] ) : '';
			$crudo = is_string( $crudo ) ? $crudo : '';

			$valor = match ( $campo['tipo'] ) {
				'textarea' => sanitize_textarea_field( $crudo ),
				'html'     => wp_kses( $crudo, self::html_permitido() ),
				'email'    => sanitize_email( $crudo ),
				'url'      => esc_url_raw( trim( $crudo ), [ 'http', 'https' ] ),
				'perfiles' => MDU_Datos::limpiar_perfiles( $crudo ),
				default    => sanitize_text_field( $crudo ),
			};

			if ( '' === $valor ) {
				delete_post_meta( $post_id, '_mdu_' . $clave );
			} else {
				// update_post_meta quita barras: sin wp_slash se perdería una «\» escrita a propósito.
				update_post_meta( $post_id, '_mdu_' . $clave, wp_slash( $valor ) );
			}
		}
	}

	/**
	 * Etiquetas permitidas en el «Texto adicional».
	 *
	 * @return array<string, array<string, bool>>
	 */
	public static function html_permitido(): array {
		return [
			'a'      => [ 'href' => true, 'target' => true, 'rel' => true ],
			'br'     => [],
			'strong' => [],
			'b'      => [],
			'em'     => [],
			'i'      => [],
			'p'      => [],
			'span'   => [],
			// Íconos pequeños junto a un enlace (p. ej. el de Google Maps en Forest Acres).
			'img'    => [ 'src' => true, 'alt' => true, 'width' => true, 'height' => true, 'class' => true ],
		];
	}

	/**
	 * @param array<string, string> $columnas Columnas de la lista.
	 * @return array<string, string>
	 */
	public static function columnas( array $columnas ): array {
		$nuevas = [];
		foreach ( $columnas as $clave => $nombre ) {
			$nuevas[ $clave ] = $nombre;
			if ( 'title' === $clave ) {
				$nuevas['mdu_coords'] = 'Coordenadas';
				$nuevas['mdu_orden']  = 'Orden';
			}
		}
		return $nuevas;
	}

	public static function columna( string $columna, int $post_id ): void {
		if ( 'mdu_coords' === $columna ) {
			$lat = get_post_meta( $post_id, MDU_Ajustes::META_LAT, true );
			$lng = get_post_meta( $post_id, MDU_Ajustes::META_LNG, true );
			if ( '' === $lat || '' === $lng ) {
				echo '<span class="mdu-falta">Sin coordenadas: no sale en el mapa</span>';
			} else {
				echo esc_html( $lat . ', ' . $lng );
			}
		}
		if ( 'mdu_orden' === $columna ) {
			echo esc_html( (string) get_post_field( 'menu_order', $post_id ) );
		}
	}
}
