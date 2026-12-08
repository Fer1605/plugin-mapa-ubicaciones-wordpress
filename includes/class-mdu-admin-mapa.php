<?php
/**
 * Pantalla de edición de un mapa: todos sus ajustes, por secciones.
 *
 * @package Mapa_Ubicaciones
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class MDU_Admin_Mapa {

	private const NONCE = 'mdu_mapa_nonce';

	public static function iniciar(): void {
		add_action( 'add_meta_boxes_' . MDU_Tipos::MAPA, [ self::class, 'cajas' ] );
		add_action( 'save_post_' . MDU_Tipos::MAPA, [ self::class, 'guardar' ], 10, 2 );
		add_action( 'admin_enqueue_scripts', [ self::class, 'recursos' ] );
		add_filter( 'manage_' . MDU_Tipos::MAPA . '_posts_columns', [ self::class, 'columnas' ] );
		add_action( 'manage_' . MDU_Tipos::MAPA . '_posts_custom_column', [ self::class, 'columna' ], 10, 2 );
	}

	/**
	 * Las pestañas y sus campos.
	 *
	 * Cada campo: clave, etiqueta, control, extra (opciones, unidad o URL del
	 * ícono predeterminado), ayuda, y opcionales:
	 * - 'ancho' => 'completo' para que ocupe las dos columnas;
	 * - 'si' => 'clave=valor' (o 'clave!=valor') para mostrarlo solo cuando aplica.
	 *
	 * @return array<string, array{titulo:string, intro?:string, campos:array<int, array<string, mixed>>}>
	 */
	private static function pestanas(): array {
		$eventos = [
			'clic'  => 'Al hacer clic',
			'hover' => 'Al pasar el ratón',
		];
		$filtro  = [
			'no'      => 'No mostrar',
			'lista'   => 'Lista desplegable',
			'botones' => 'Botones',
		];

		return [
			'mapa'        => [
				'titulo' => 'Mapa',
				'campos' => [
					[ 'clave' => 'altura', 'etiqueta' => 'Alto en computadora', 'control' => 'numero', 'extra' => 'px' ],
					[ 'clave' => 'altura_movil', 'etiqueta' => 'Alto en teléfono', 'control' => 'numero', 'extra' => 'px' ],
					[ 'clave' => 'vista', 'etiqueta' => 'Vista al cargar', 'control' => 'select', 'extra' => [ 'ajustar' => 'Que se vean todas las ubicaciones', 'manual' => 'Centro y zoom fijos' ] ],
					[ 'clave' => 'zoom_seleccion', 'etiqueta' => 'Zoom al elegir una ubicación', 'control' => 'numero', 'ayuda' => 'De 1 (todo el mundo) a 19 (la calle).' ],
					[ 'clave' => 'centro_lat', 'etiqueta' => 'Latitud del centro', 'control' => 'texto', 'si' => 'vista=manual' ],
					[ 'clave' => 'centro_lng', 'etiqueta' => 'Longitud del centro', 'control' => 'texto', 'si' => 'vista=manual' ],
					[ 'clave' => 'zoom_inicial', 'etiqueta' => 'Zoom inicial', 'control' => 'numero', 'si' => 'vista=manual' ],
					[ 'clave' => 'zoom_min', 'etiqueta' => 'Zoom mínimo', 'control' => 'numero' ],
					[ 'clave' => 'zoom_max', 'etiqueta' => 'Zoom máximo', 'control' => 'numero' ],
					[ 'clave' => 'rueda_zoom', 'etiqueta' => 'Acercar con la rueda del ratón', 'control' => 'casilla', 'ayuda' => 'Apagado, la página baja normal aunque el cursor pase por el mapa.', 'ancho' => 'completo' ],
				],
			],
			'ubicaciones' => [
				'titulo' => 'Ubicaciones',
				'campos' => [
					[ 'clave' => 'categorias_incluidas', 'etiqueta' => 'Qué ubicaciones salen en este mapa', 'control' => 'categorias', 'ayuda' => 'Sin marcar ninguna, salen todas. Marca categorías para tener, por ejemplo, un mapa por marca o por país.', 'ancho' => 'completo' ],
					[ 'clave' => 'orden', 'etiqueta' => 'Orden de la lista', 'control' => 'select', 'extra' => [ 'manual' => 'Manual (campo «Orden» de cada ubicación)', 'titulo' => 'Alfabético' ], 'ayuda' => 'La primera de la lista es la que empieza con su ventanita abierta.' ],
				],
			],
			'filtros'     => [
				'titulo' => 'Filtros',
				'campos' => [
					[ 'clave' => 'filtro_categoria', 'etiqueta' => 'Filtro por categoría', 'control' => 'select', 'extra' => $filtro, 'ayuda' => 'Con subcategorías, la lista desplegable las agrupa (municipios dentro de su departamento). Los botones muestran solo las categorías principales.' ],
					[ 'clave' => 'filtro_categoria_titulo', 'etiqueta' => 'Título del filtro de categoría', 'control' => 'texto', 'si' => 'filtro_categoria!=no' ],
					[ 'clave' => 'filtro_tipo', 'etiqueta' => 'Filtro por tipo', 'control' => 'select', 'extra' => $filtro, 'ayuda' => 'Un segundo filtro, para cuando hay que filtrar por dos cosas a la vez.' ],
					[ 'clave' => 'filtro_tipo_titulo', 'etiqueta' => 'Título del filtro de tipo', 'control' => 'texto', 'si' => 'filtro_tipo!=no' ],
					[ 'clave' => 'filtro_todas_texto', 'etiqueta' => 'Texto de la opción «todas»', 'control' => 'texto' ],
				],
			],
			'lista'       => [
				'titulo' => 'Lista',
				'campos' => [
					[ 'clave' => 'lista_posicion', 'etiqueta' => 'Dónde va la lista', 'control' => 'select', 'extra' => [ 'izquierda' => 'A la izquierda del mapa', 'derecha' => 'A la derecha del mapa', 'ninguna' => 'Sin lista' ], 'ayuda' => 'En teléfono siempre va debajo del mapa.' ],
					[ 'clave' => 'lista_ancho', 'etiqueta' => 'Ancho de la lista', 'control' => 'numero', 'extra' => '%', 'si' => 'lista_posicion!=ninguna' ],
					[ 'clave' => 'evento_lista', 'etiqueta' => 'Mostrar la ubicación en el mapa', 'control' => 'select', 'extra' => $eventos, 'si' => 'lista_posicion!=ninguna' ],
					[ 'clave' => 'por_pagina', 'etiqueta' => 'Ubicaciones por página', 'control' => 'numero', 'ayuda' => '0 = todas en una sola página.', 'si' => 'lista_posicion!=ninguna' ],
					[ 'clave' => 'lista_campos', 'etiqueta' => 'Datos que se ven en la lista', 'control' => 'campos', 'ancho' => 'completo', 'si' => 'lista_posicion!=ninguna' ],
					[ 'clave' => 'boton_waze_lista', 'etiqueta' => 'Botón de Waze', 'control' => 'casilla', 'si' => 'lista_posicion!=ninguna' ],
					[ 'clave' => 'boton_maps_lista', 'etiqueta' => 'Botón de Google Maps', 'control' => 'casilla', 'si' => 'lista_posicion!=ninguna' ],
					[ 'clave' => 'mostrar_resultados', 'etiqueta' => 'Mostrar cuántas ubicaciones hay', 'control' => 'casilla', 'si' => 'lista_posicion!=ninguna', 'ancho' => 'completo' ],
					[ 'clave' => 'texto_resultados', 'etiqueta' => 'Texto de resultados', 'control' => 'texto', 'ayuda' => '{n} se cambia por el número.', 'si' => 'lista_posicion!=ninguna' ],
					[ 'clave' => 'texto_un_resultado', 'etiqueta' => 'Texto con un solo resultado', 'control' => 'texto', 'si' => 'lista_posicion!=ninguna' ],
					[ 'clave' => 'texto_sin_resultados', 'etiqueta' => 'Texto sin resultados', 'control' => 'texto', 'ancho' => 'completo', 'si' => 'lista_posicion!=ninguna' ],
				],
			],
			'ventanita'   => [
				'titulo' => 'Ventanita',
				'intro'  => 'Lo que sale al abrir un pin.',
				'campos' => [
					[ 'clave' => 'evento_pin', 'etiqueta' => 'Abrir la ventanita', 'control' => 'select', 'extra' => $eventos ],
					[ 'clave' => 'abrir_primera', 'etiqueta' => 'La primera ubicación empieza con su ventanita abierta', 'control' => 'casilla', 'ancho' => 'completo' ],
					[ 'clave' => 'popup_campos', 'etiqueta' => 'Datos que se ven en la ventanita', 'control' => 'campos', 'ancho' => 'completo' ],
					[ 'clave' => 'boton_waze_popup', 'etiqueta' => 'Botón de Waze', 'control' => 'casilla' ],
					[ 'clave' => 'boton_maps_popup', 'etiqueta' => 'Botón de Google Maps', 'control' => 'casilla' ],
					[ 'clave' => 'texto_boton_waze', 'etiqueta' => 'Texto del botón de Waze', 'control' => 'texto' ],
					[ 'clave' => 'texto_boton_maps', 'etiqueta' => 'Texto del botón de Google Maps', 'control' => 'texto' ],
					[ 'clave' => 'icono_waze', 'etiqueta' => 'Ícono de Waze', 'control' => 'imagen', 'extra' => MDU_Datos::icono_predeterminado( 'waze' ) ],
					[ 'clave' => 'icono_maps', 'etiqueta' => 'Ícono de Google Maps', 'control' => 'imagen', 'extra' => MDU_Datos::icono_predeterminado( 'maps' ) ],
					[ 'clave' => '_nota_botones', 'etiqueta' => '', 'control' => 'nota', 'ayuda' => 'Los botones de Waze y Google Maps se arman solos con la latitud y la longitud de cada ubicación. Los mismos textos e íconos se usan en la lista.', 'ancho' => 'completo' ],
				],
			],
			'pin'         => [
				'titulo' => 'Pin',
				'campos' => [
					[ 'clave' => 'pin_color', 'etiqueta' => 'Color del pin', 'control' => 'color' ],
					[ 'clave' => 'pin_tamano', 'etiqueta' => 'Tamaño del pin', 'control' => 'numero', 'extra' => 'px' ],
					[ 'clave' => 'pin_icono', 'etiqueta' => 'Ícono dentro del pin', 'control' => 'imagen', 'ayuda' => 'SVG o PNG cuadrado. Sin ícono, el pin lleva un círculo relleno.' ],
					[ 'clave' => 'pin_circulo_color', 'etiqueta' => 'Color del círculo', 'control' => 'color', 'ayuda' => 'Se usa cuando el pin no tiene ícono.' ],
					[ 'clave' => 'pin_borde', 'etiqueta' => 'Orilla oscura alrededor del pin', 'control' => 'casilla', 'ayuda' => 'Apagada, el pin queda solo con su color.', 'ancho' => 'completo' ],
					[ 'clave' => 'agrupar', 'etiqueta' => 'Agrupar los pines cercanos', 'control' => 'casilla', 'ayuda' => 'Los pines que quedan muy juntos se muestran como una burbuja con el número; al acercar se separan.', 'ancho' => 'completo' ],
				],
			],
			'colores'     => [
				'titulo' => 'Colores',
				'campos' => [
					[ 'clave' => 'color_principal', 'etiqueta' => 'Color principal', 'control' => 'color', 'ayuda' => 'Botones, filtro elegido y paginación.' ],
					[ 'clave' => 'color_activo', 'etiqueta' => 'Fondo de la ubicación elegida', 'control' => 'color' ],
					[ 'clave' => 'color_titulos', 'etiqueta' => 'Títulos', 'control' => 'color' ],
					[ 'clave' => 'color_texto', 'etiqueta' => 'Texto', 'control' => 'color' ],
					[ 'clave' => 'color_fondo_lista', 'etiqueta' => 'Fondo de la lista', 'control' => 'color' ],
					[ 'clave' => 'color_borde', 'etiqueta' => 'Bordes y separadores', 'control' => 'color' ],
					[ 'clave' => 'radio', 'etiqueta' => 'Redondeo de esquinas', 'control' => 'numero', 'extra' => 'px' ],
					[ 'clave' => 'tamano_letra', 'etiqueta' => 'Tamaño de letra', 'control' => 'numero', 'extra' => 'px', 'ayuda' => 'La fuente es la del sitio.' ],
				],
			],
		];
	}

	public static function cajas(): void {
		add_meta_box( 'mdu_insertar', 'Cómo insertarlo', [ self::class, 'caja_insertar' ], null, 'side', 'high' );
		add_meta_box( 'mdu_ajustes', 'Ajustes del mapa', [ self::class, 'caja_ajustes' ], null, 'normal', 'high' );
	}

	public static function recursos( string $pantalla ): void {
		$actual = get_current_screen();
		if ( ! $actual || MDU_Tipos::MAPA !== $actual->post_type ) {
			return;
		}
		wp_enqueue_style( 'mdu-admin', MDU_URL . 'assets/css/admin.css', [], MDU_VERSION );
		if ( ! in_array( $pantalla, [ 'post.php', 'post-new.php' ], true ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'mdu-admin-mapa', MDU_URL . 'assets/js/admin-mapa.js', [ 'jquery', 'wp-color-picker' ], MDU_VERSION, true );
	}

	public static function caja_insertar( WP_Post $post ): void {
		if ( 'auto-draft' === $post->post_status ) {
			echo '<p>Guarda el mapa para ver el código que se pega en la página.</p>';
			return;
		}
		$codigo = '[mapa_ubicaciones id="' . $post->ID . '"]';
		echo '<p>Pega este código en un widget «Shortcode» de Elementor o en el editor:</p>';
		echo '<input type="text" readonly class="widefat mdu-codigo" value="' . esc_attr( $codigo ) . '" onclick="this.select()">';
		echo '<p class="description">Los cambios de este mapa se ven en todas las páginas donde esté pegado.</p>';
	}

	public static function caja_ajustes( WP_Post $post ): void {
		wp_nonce_field( 'mdu_guardar_mapa', self::NONCE );
		$ajustes   = MDU_Ajustes::del_mapa( $post->ID );
		$pestanas  = self::pestanas();
		$primera   = array_key_first( $pestanas );

		echo '<div class="mdu-ajustes">';
		echo '<nav class="mdu-pestanas" role="tablist" aria-label="Ajustes del mapa">';
		foreach ( $pestanas as $clave => $p ) {
			$activa = $clave === $primera;
			echo '<button type="button" role="tab" class="mdu-pestana' . ( $activa ? ' is-activa' : '' ) . '" id="mdu-tab-' . esc_attr( $clave ) . '" aria-controls="mdu-panel-' . esc_attr( $clave ) . '" aria-selected="' . ( $activa ? 'true' : 'false' ) . '" data-pestana="' . esc_attr( $clave ) . '">' . esc_html( $p['titulo'] ) . '</button>';
		}
		echo '</nav>';

		foreach ( $pestanas as $clave => $p ) {
			echo '<section class="mdu-panel mdu-panel--' . esc_attr( $clave ) . '" role="tabpanel" id="mdu-panel-' . esc_attr( $clave ) . '" aria-labelledby="mdu-tab-' . esc_attr( $clave ) . '"' . ( $clave === $primera ? '' : ' hidden' ) . '>';
			if ( ! empty( $p['intro'] ) ) {
				echo '<p class="mdu-panel__intro">' . esc_html( $p['intro'] ) . '</p>';
			}
			if ( 'pin' === $clave ) {
				echo '<div class="mdu-panel__con-vista"><div class="mdu-campos">';
			} else {
				echo '<div class="mdu-campos">';
			}
			foreach ( $p['campos'] as $campo ) {
				self::campo( $campo, $ajustes );
			}
			echo '</div>';
			if ( 'pin' === $clave ) {
				echo '<div class="mdu-pin-muestra" aria-hidden="true"><span class="mdu-pin-muestra__titulo">Vista previa</span><div id="mdu-pin-vista"></div></div></div>';
			}
			echo '</section>';
		}
		echo '</div>';
	}

	/**
	 * Un campo: etiqueta arriba, control y ayuda abajo.
	 *
	 * @param array<string, mixed> $campo   Definición.
	 * @param array<string, mixed> $ajustes Valores actuales.
	 */
	private static function campo( array $campo, array $ajustes ): void {
		$clave   = $campo['clave'];
		$control = $campo['control'];
		$extra   = $campo['extra'] ?? '';
		$ayuda   = $campo['ayuda'] ?? '';
		$id      = 'mdu_' . $clave;
		$name    = 'mdu[' . $clave . ']';
		$valor   = $ajustes[ $clave ] ?? '';

		$clases = 'mdu-campo mdu-campo--' . $control . ( ( $campo['ancho'] ?? '' ) === 'completo' ? ' mdu-campo--completo' : '' );
		$si     = isset( $campo['si'] ) ? ' data-si="' . esc_attr( $campo['si'] ) . '"' : '';
		echo '<div class="' . esc_attr( $clases ) . '"' . $si . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $si ya escapado.

		if ( 'nota' === $control ) {
			echo '<p class="mdu-nota">' . esc_html( $ayuda ) . '</p></div>';
			return;
		}

		if ( 'casilla' === $control ) {
			echo '<label class="mdu-interruptor" for="' . esc_attr( $id ) . '">';
			echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="0">';
			echo '<input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1"' . checked( (bool) $valor, true, false ) . '>';
			echo '<span class="mdu-interruptor__pista" aria-hidden="true"></span>';
			echo '<span class="mdu-campo__etiqueta">' . esc_html( $campo['etiqueta'] ) . '</span>';
			echo '</label>';
			if ( $ayuda ) {
				echo '<p class="mdu-campo__ayuda">' . esc_html( $ayuda ) . '</p>';
			}
			echo '</div>';
			return;
		}

		$es_grupo = in_array( $control, [ 'campos', 'categorias' ], true );
		if ( $es_grupo ) {
			echo '<p class="mdu-campo__etiqueta">' . esc_html( $campo['etiqueta'] ) . '</p>';
		} else {
			echo '<label class="mdu-campo__etiqueta" for="' . esc_attr( $id ) . '">' . esc_html( $campo['etiqueta'] ) . '</label>';
		}

		switch ( $control ) {
			case 'numero':
				echo '<span class="mdu-numero"><input type="number" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $valor ) . '">';
				if ( $extra ) {
					echo '<span class="mdu-unidad">' . esc_html( $extra ) . '</span>';
				}
				echo '</span>';
				break;

			case 'texto':
				echo '<input type="text" class="mdu-texto" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $valor ) . '">';
				break;

			case 'select':
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
				foreach ( $extra as $opcion => $texto ) {
					echo '<option value="' . esc_attr( $opcion ) . '"' . selected( $valor, $opcion, false ) . '>' . esc_html( $texto ) . '</option>';
				}
				echo '</select>';
				break;

			case 'color':
				echo '<input type="text" class="mdu-color" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $valor ) . '" data-default-color="' . esc_attr( (string) MDU_Ajustes::esquema()[ $clave ]['defecto'] ) . '">';
				break;

			case 'imagen':
				// $extra = URL del ícono que trae el plugin (vacío si no hay).
				$url    = $valor ? wp_get_attachment_url( (int) $valor ) : '';
				$propio = (bool) $url;
				$url    = $url ? $url : (string) $extra;
				echo '<div class="mdu-imagen" data-campo="' . esc_attr( $id ) . '" data-defecto="' . esc_url( (string) $extra ) . '">';
				echo '<input type="hidden" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $valor ) . '">';
				echo '<span class="mdu-imagen__vista">' . ( $url ? '<img src="' . esc_url( $url ) . '" alt="">' : '' ) . '</span>';
				echo '<span class="mdu-imagen__acciones">';
				echo '<button type="button" class="button mdu-imagen__elegir">' . ( $extra || $propio ? 'Cambiar' : 'Elegir imagen' ) . '</button>';
				echo '<button type="button" class="button-link mdu-imagen__quitar"' . ( $propio ? '' : ' hidden' ) . '>' . esc_html( $extra ? 'Volver al predeterminado' : 'Quitar' ) . '</button>';
				if ( $extra ) {
					echo '<span class="mdu-imagen__nota"' . ( $propio ? ' hidden' : '' ) . '>Predeterminado</span>';
				}
				echo '</span></div>';
				break;

			case 'campos':
				echo '<div class="mdu-opciones">';
				foreach ( MDU_Ajustes::CAMPOS_VISIBLES as $opcion => $texto ) {
					echo '<label class="mdu-opcion"><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $opcion ) . '"' . checked( in_array( $opcion, (array) $valor, true ), true, false ) . '> <span>' . esc_html( $texto ) . '</span></label>';
				}
				echo '</div>';
				break;

			case 'categorias':
				if ( $ayuda ) {
					echo '<p class="mdu-campo__ayuda mdu-campo__ayuda--arriba">' . esc_html( $ayuda ) . '</p>';
					$ayuda = '';
				}
				self::lista_categorias( $name, (array) $valor );
				break;
		}

		if ( $ayuda ) {
			echo '<p class="mdu-campo__ayuda">' . esc_html( $ayuda ) . '</p>';
		}
		echo '</div>';
	}

	/**
	 * Casillas con las categorías, con sangría según su nivel.
	 *
	 * @param string    $name        Nombre del campo.
	 * @param array<int> $marcadas   IDs marcados.
	 */
	private static function lista_categorias( string $name, array $marcadas ): void {
		$terminos = get_terms(
			[
				'taxonomy'   => MDU_Tipos::CATEGORIA,
				'hide_empty' => false,
			]
		);
		if ( is_wp_error( $terminos ) || ! $terminos ) {
			echo '<p class="mdu-campo__ayuda">Todavía no hay categorías. Se crean en «Mapa de ubicaciones → Categorías».</p>';
			return;
		}

		$hijos = [];
		foreach ( $terminos as $t ) {
			$hijos[ $t->parent ][] = $t;
		}

		// Categorías marcadas que ya se borraron: el mapa podría quedar vacío sin que se note.
		$borradas = array_diff( array_map( 'intval', $marcadas ), array_map( 'intval', wp_list_pluck( $terminos, 'term_id' ) ) );
		if ( $borradas ) {
			echo '<p class="mdu-campo__aviso">Este mapa tenía marcadas categorías que ya no existen. Revisa la selección y guarda el mapa.</p>';
		}

		echo '<div class="mdu-arbol">';
		$pintar = static function ( int $padre, int $nivel ) use ( &$pintar, $hijos, $name, $marcadas ): void {
			foreach ( $hijos[ $padre ] ?? [] as $t ) {
				echo '<label class="mdu-opcion mdu-arbol__nivel-' . (int) min( $nivel, 3 ) . '"><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . (int) $t->term_id . '"' . checked( in_array( (int) $t->term_id, array_map( 'intval', $marcadas ), true ), true, false ) . '> <span>' . esc_html( $t->name ) . '</span></label>';
				$pintar( (int) $t->term_id, $nivel + 1 );
			}
		};
		$pintar( 0, 0 );
		echo '</div>';
	}

	public static function guardar( int $post_id, WP_Post $post ): void {
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ), 'mdu_guardar_mapa' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- MDU_Ajustes::limpiar() limpia cada clave según su tipo.
		$entrada = isset( $_POST['mdu'] ) && is_array( $_POST['mdu'] ) ? wp_unslash( $_POST['mdu'] ) : [];
		$anteriores = get_post_meta( $post_id, MDU_Ajustes::META_AJUSTES, true );
		update_post_meta( $post_id, MDU_Ajustes::META_AJUSTES, wp_slash( MDU_Ajustes::limpiar( $entrada, is_array( $anteriores ) ? $anteriores : [] ) ) );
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
				$nuevas['mdu_codigo'] = 'Código para pegar';
			}
		}
		return $nuevas;
	}

	public static function columna( string $columna, int $post_id ): void {
		if ( 'mdu_codigo' === $columna ) {
			echo '<input type="text" readonly class="mdu-codigo" value="' . esc_attr( '[mapa_ubicaciones id="' . $post_id . '"]' ) . '" onclick="this.select()">';
		}
	}
}
