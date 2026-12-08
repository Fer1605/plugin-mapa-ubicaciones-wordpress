<?php
/**
 * Pantalla de edición de una ubicación: coordenadas y datos de contacto.
 *
 * @package SW_Mapa_Ubicaciones
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SWMU_Admin_Ubicacion {

	private const NONCE = 'swmu_ubicacion_nonce';

	public static function iniciar(): void {
		add_action( 'add_meta_boxes_' . SWMU_Tipos::UBICACION, [ self::class, 'cajas' ] );
		add_action( 'save_post_' . SWMU_Tipos::UBICACION, [ self::class, 'guardar' ], 10, 2 );
		add_action( 'admin_enqueue_scripts', [ self::class, 'recursos' ] );
		add_filter( 'manage_' . SWMU_Tipos::UBICACION . '_posts_columns', [ self::class, 'columnas' ] );
		add_action( 'manage_' . SWMU_Tipos::UBICACION . '_posts_custom_column', [ self::class, 'columna' ], 10, 2 );
		add_filter( 'enter_title_here', [ self::class, 'placeholder_titulo' ], 10, 2 );
		add_action( 'pre_get_posts', [ self::class, 'orden_en_admin' ] );
	}

	/**
	 * En la lista del admin, las ubicaciones salen en el mismo orden que en el
	 * mapa, salvo que se ordene por otra columna.
	 */
	public static function orden_en_admin( WP_Query $consulta ): void {
		if ( ! is_admin() || ! $consulta->is_main_query() || SWMU_Tipos::UBICACION !== $consulta->get( 'post_type' ) ) {
			return;
		}
		if ( ! $consulta->get( 'orderby' ) ) {
			$consulta->set( 'orderby', [ 'menu_order' => 'ASC', 'title' => 'ASC' ] );
		}
	}

	public static function placeholder_titulo( string $texto, WP_Post $post ): string {
		return SWMU_Tipos::UBICACION === $post->post_type ? 'Nombre de la ubicación' : $texto;
	}

	public static function cajas(): void {
		add_meta_box( 'swmu_coordenadas', 'Ubicación en el mapa', [ self::class, 'caja_coordenadas' ], null, 'normal', 'high' );
		add_meta_box( 'swmu_datos', 'Datos que se muestran', [ self::class, 'caja_datos' ], null, 'normal', 'default' );
	}

	public static function recursos( string $pantalla ): void {
		$actual = get_current_screen();
		if ( ! $actual || SWMU_Tipos::UBICACION !== $actual->post_type || ! in_array( $pantalla, [ 'post.php', 'post-new.php' ], true ) ) {
			return;
		}
		wp_enqueue_style( 'swmu-leaflet', SWMU_URL . 'assets/vendor/leaflet/leaflet.css', [], '1.9.4' );
		wp_enqueue_script( 'swmu-leaflet', SWMU_URL . 'assets/vendor/leaflet/leaflet.js', [], '1.9.4', true );
		wp_enqueue_style( 'swmu-admin', SWMU_URL . 'assets/css/admin.css', [], SWMU_VERSION );
		wp_enqueue_script( 'swmu-admin-ubicacion', SWMU_URL . 'assets/js/admin-ubicacion.js', [ 'swmu-leaflet' ], SWMU_VERSION, true );
	}

	public static function caja_coordenadas( WP_Post $post ): void {
		wp_nonce_field( 'swmu_guardar_ubicacion', self::NONCE );
		$lat = get_post_meta( $post->ID, SWMU_Ajustes::META_LAT, true );
		$lng = get_post_meta( $post->ID, SWMU_Ajustes::META_LNG, true );
		?>
		<p class="swmu-ayuda">
			Escribe la latitud y la longitud. Los botones de Waze y Google Maps se arman solos con estos dos datos.
			El mapa de abajo muestra dónde cae el punto.
		</p>
		<div class="swmu-coords">
			<p>
				<label for="swmu_lat">Latitud</label>
				<input type="text" id="swmu_lat" name="swmu_lat" value="<?php echo esc_attr( (string) $lat ); ?>" inputmode="decimal" placeholder="14.6349">
			</p>
			<p>
				<label for="swmu_lng">Longitud</label>
				<input type="text" id="swmu_lng" name="swmu_lng" value="<?php echo esc_attr( (string) $lng ); ?>" inputmode="decimal" placeholder="-90.5069">
			</p>
		</div>
		<div id="swmu-mapa-admin" class="swmu-mapa-admin" aria-label="Mapa para elegir la ubicación"></div>
		<?php
	}

	public static function caja_datos( WP_Post $post ): void {
		echo '<p class="swmu-ayuda">Solo se muestran los campos que tengan algo escrito. Qué campos salen en la ventanita y en la lista se elige en cada mapa.</p>';
		echo '<div class="swmu-ajustes"><div class="swmu-campos swmu-campos--datos">';
		foreach ( SWMU_Ajustes::campos_ubicacion() as $clave => $campo ) {
			$id       = 'swmu_' . $clave;
			$valor    = (string) get_post_meta( $post->ID, '_swmu_' . $clave, true );
			$completo = in_array( $campo['tipo'], [ 'textarea', 'html' ], true );
			echo '<div class="swmu-campo' . ( $completo ? ' swmu-campo--completo' : '' ) . '">';
			echo '<label class="swmu-campo__etiqueta" for="' . esc_attr( $id ) . '">' . esc_html( $campo['etiqueta'] ) . '</label>';
			if ( $completo ) {
				echo '<textarea class="large-text" rows="3" id="' . esc_attr( $id ) . '" name="' . esc_attr( $id ) . '">' . esc_textarea( $valor ) . '</textarea>';
			} else {
				echo '<input class="swmu-texto" type="' . esc_attr( $campo['tipo'] ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $id ) . '" value="' . esc_attr( $valor ) . '">';
			}
			if ( ! empty( $campo['ayuda'] ) ) {
				echo '<p class="swmu-campo__ayuda">' . esc_html( $campo['ayuda'] ) . '</p>';
			}
			echo '</div>';
		}
		echo '</div></div>';
		echo '<p class="swmu-ayuda">El orden en la lista se cambia en «Atributos → Orden» (el número más bajo va primero). La primera ubicación de la lista es la que aparece con su ventanita abierta.</p>';
	}

	public static function guardar( int $post_id, WP_Post $post ): void {
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ), 'swmu_guardar_ubicacion' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$lat = SWMU_Ajustes::coordenada( isset( $_POST['swmu_lat'] ) ? sanitize_text_field( wp_unslash( $_POST['swmu_lat'] ) ) : '', 90 );
		$lng = SWMU_Ajustes::coordenada( isset( $_POST['swmu_lng'] ) ? sanitize_text_field( wp_unslash( $_POST['swmu_lng'] ) ) : '', 180 );

		if ( null === $lat || null === $lng ) {
			delete_post_meta( $post_id, SWMU_Ajustes::META_LAT );
			delete_post_meta( $post_id, SWMU_Ajustes::META_LNG );
		} else {
			update_post_meta( $post_id, SWMU_Ajustes::META_LAT, $lat );
			update_post_meta( $post_id, SWMU_Ajustes::META_LNG, $lng );
		}

		foreach ( SWMU_Ajustes::campos_ubicacion() as $clave => $campo ) {
			$nombre = 'swmu_' . $clave;
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- se limpia abajo según el tipo.
			$crudo = isset( $_POST[ $nombre ] ) ? wp_unslash( $_POST[ $nombre ] ) : '';
			$crudo = is_string( $crudo ) ? $crudo : '';

			$valor = match ( $campo['tipo'] ) {
				'textarea' => sanitize_textarea_field( $crudo ),
				'html'     => wp_kses( $crudo, self::html_permitido() ),
				'email'    => sanitize_email( $crudo ),
				'url'      => esc_url_raw( trim( $crudo ), [ 'http', 'https' ] ),
				default    => sanitize_text_field( $crudo ),
			};

			if ( '' === $valor ) {
				delete_post_meta( $post_id, '_swmu_' . $clave );
			} else {
				// update_post_meta quita barras: sin wp_slash se perdería una «\» escrita a propósito.
				update_post_meta( $post_id, '_swmu_' . $clave, wp_slash( $valor ) );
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
				$nuevas['swmu_coords'] = 'Coordenadas';
				$nuevas['swmu_orden']  = 'Orden';
			}
		}
		return $nuevas;
	}

	public static function columna( string $columna, int $post_id ): void {
		if ( 'swmu_coords' === $columna ) {
			$lat = get_post_meta( $post_id, SWMU_Ajustes::META_LAT, true );
			$lng = get_post_meta( $post_id, SWMU_Ajustes::META_LNG, true );
			if ( '' === $lat || '' === $lng ) {
				echo '<span class="swmu-falta">Sin coordenadas: no sale en el mapa</span>';
			} else {
				echo esc_html( $lat . ', ' . $lng );
			}
		}
		if ( 'swmu_orden' === $columna ) {
			echo esc_html( (string) get_post_field( 'menu_order', $post_id ) );
		}
	}
}
