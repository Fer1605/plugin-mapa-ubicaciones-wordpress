<?php
/**
 * Shortcode [sw_mapa id="123"]: pinta el mapa, la lista y los filtros.
 *
 * Los datos van dentro de la página (en un <script type="application/json">).
 * No hay ninguna llamada AJAX ni ruta REST: el plugin no abre puertas al sitio.
 *
 * @package SW_Mapa_Ubicaciones
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SWMU_Shortcode {

	private static int $instancia = 0;

	public static function iniciar(): void {
		add_shortcode( 'sw_mapa', [ self::class, 'pintar' ] );
		add_action( 'wp_enqueue_scripts', [ self::class, 'registrar_recursos' ] );
	}

	public static function registrar_recursos(): void {
		wp_register_style( 'swmu-leaflet', SWMU_URL . 'assets/vendor/leaflet/leaflet.css', [], '1.9.4' );
		wp_register_script( 'swmu-leaflet', SWMU_URL . 'assets/vendor/leaflet/leaflet.js', [], '1.9.4', true );
		wp_register_style( 'swmu-mapa', SWMU_URL . 'assets/css/mapa.css', [ 'swmu-leaflet' ], SWMU_VERSION );
		wp_register_script( 'swmu-mapa', SWMU_URL . 'assets/js/mapa.js', [ 'swmu-leaflet' ], SWMU_VERSION, true );
	}

	/**
	 * @param array<string, string>|string $atts Atributos.
	 */
	public static function pintar( $atts ): string {
		$atts    = shortcode_atts( [ 'id' => 0 ], (array) $atts, 'sw_mapa' );
		$mapa_id = absint( $atts['id'] );

		if ( ! $mapa_id || SWMU_Tipos::MAPA !== get_post_type( $mapa_id ) || 'publish' !== get_post_status( $mapa_id ) ) {
			return current_user_can( 'edit_posts' )
				? '<p class="swmu-aviso">Mapa de ubicaciones: no existe un mapa publicado con el id ' . esc_html( (string) $mapa_id ) . '.</p>'
				: '';
		}

		// Por si el tema no llamó a wp_enqueue_scripts antes (constructores que pintan tarde).
		if ( ! wp_script_is( 'swmu-mapa', 'registered' ) ) {
			self::registrar_recursos();
		}
		wp_enqueue_style( 'swmu-mapa' );
		wp_enqueue_script( 'swmu-mapa' );

		$a       = SWMU_Ajustes::del_mapa( $mapa_id );
		$datos   = SWMU_Datos::para_js( SWMU_Datos::ubicaciones( $a ), $a );
		$html_id = 'swmu-' . $mapa_id . '-' . ( ++self::$instancia );

		$filtros = '';
		if ( 'no' !== $a['filtro_categoria'] ) {
			$filtros .= self::filtro( 'cats', $a['filtro_categoria'], (string) $a['filtro_categoria_titulo'], SWMU_Datos::arbol_filtro( $datos, 'cats', SWMU_Tipos::CATEGORIA ), $a, $html_id );
		}
		if ( 'no' !== $a['filtro_tipo'] ) {
			$filtros .= self::filtro( 'tipos', $a['filtro_tipo'], (string) $a['filtro_tipo_titulo'], SWMU_Datos::arbol_filtro( $datos, 'tipos', SWMU_Tipos::TIPO ), $a, $html_id );
		}
		if ( $filtros ) {
			$filtros = '<div class="swmu__filtros">' . $filtros . '</div>';
		}

		$pin_icono = $a['pin_icono'] ? wp_get_attachment_url( (int) $a['pin_icono'] ) : '';

		$config = [
			'vista'         => $a['vista'],
			'centro'        => [ (float) $a['centro_lat'], (float) $a['centro_lng'] ],
			'zoom'          => (int) $a['zoom_inicial'],
			'zoomMin'       => (int) $a['zoom_min'],
			'zoomMax'       => (int) $a['zoom_max'],
			'zoomSeleccion' => (int) $a['zoom_seleccion'],
			'rueda'         => (bool) $a['rueda_zoom'],
			'eventoLista'   => $a['evento_lista'],
			'eventoPin'     => $a['evento_pin'],
			'porPagina'     => (int) $a['por_pagina'],
			'hayLista'      => 'ninguna' !== $a['lista_posicion'],
			'textos'        => [
				'resultados'   => (string) $a['texto_resultados'],
				'unResultado'  => (string) $a['texto_un_resultado'],
				'sinResultado' => (string) $a['texto_sin_resultados'],
			],
			'pin'           => [
				'tamano' => (int) $a['pin_tamano'],
				'icono'  => $pin_icono ? esc_url_raw( $pin_icono ) : '',
			],
			'ubicaciones'   => $datos,
		];

		$estilo = sprintf(
			'--swmu-alto:%1$dpx;--swmu-alto-movil:%2$dpx;--swmu-lista-ancho:%3$d%%;--swmu-principal:%4$s;--swmu-titulos:%5$s;--swmu-texto:%6$s;--swmu-fondo:%7$s;--swmu-activo:%8$s;--swmu-borde:%9$s;--swmu-radio:%10$dpx;--swmu-letra:%11$dpx;--swmu-pin:%12$s;--swmu-pin-circulo:%13$s;',
			(int) $a['altura'],
			(int) $a['altura_movil'],
			(int) $a['lista_ancho'],
			$a['color_principal'],
			$a['color_titulos'],
			$a['color_texto'],
			$a['color_fondo_lista'],
			$a['color_activo'],
			$a['color_borde'],
			(int) $a['radio'],
			(int) $a['tamano_letra'],
			$a['pin_color'],
			$a['pin_circulo_color']
		);

		$clases = 'swmu swmu--lista-' . $a['lista_posicion'];

		$lista = '';
		if ( 'ninguna' !== $a['lista_posicion'] ) {
			$lista = '<div class="swmu__lateral">'
				. $filtros
				. '<p class="swmu__resultados" aria-live="polite"></p>'
				. '<ul class="swmu__lista"></ul>'
				. '<nav class="swmu__paginas" aria-label="Páginas de ubicaciones"></nav>'
				. '</div>';
			$filtros = '';
		}

		$json = wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE );

		return '<div id="' . esc_attr( $html_id ) . '" class="' . esc_attr( $clases ) . '" style="' . esc_attr( $estilo ) . '">'
			. $filtros
			. '<div class="swmu__cuerpo">'
			. $lista
			. '<div class="swmu__mapa" role="region" aria-label="' . esc_attr( 'Mapa: ' . get_the_title( $mapa_id ) ) . '"></div>'
			. '</div>'
			. '<script type="application/json" class="swmu__datos">' . $json . '</script>'
			. '</div>';
	}

	/**
	 * Un filtro: lista desplegable (con grupos si hay subcategorías) o botones.
	 *
	 * @param array<int, array<string, mixed>> $arbol   Términos.
	 * @param array<string, mixed>             $a       Ajustes.
	 */
	private static function filtro( string $clave, string $forma, string $titulo, array $arbol, array $a, string $html_id ): string {
		if ( ! $arbol ) {
			return '';
		}
		$todas = (string) $a['filtro_todas_texto'];
		$id    = $html_id . '-' . $clave;

		if ( 'botones' === $forma ) {
			$html = '<div class="swmu-filtro swmu-filtro--botones" role="group" aria-label="' . esc_attr( $titulo ) . '" data-filtro="' . esc_attr( $clave ) . '">';
			if ( '' !== $titulo ) {
				$html .= '<p class="swmu-filtro__titulo">' . esc_html( $titulo ) . '</p>';
			}
			$html .= '<div class="swmu-filtro__opciones">';
			$html .= '<button type="button" class="swmu-filtro__boton is-activo" data-valor="" aria-pressed="true">' . esc_html( $todas ) . '</button>';
			foreach ( $arbol as $t ) {
				$html .= '<button type="button" class="swmu-filtro__boton" data-valor="' . (int) $t['id'] . '" aria-pressed="false">' . esc_html( $t['nombre'] ) . '</button>';
			}
			return $html . '</div></div>';
		}

		$html  = '<div class="swmu-filtro swmu-filtro--lista">';
		$html .= '<label class="swmu-filtro__titulo" for="' . esc_attr( $id ) . '">' . esc_html( '' !== $titulo ? $titulo : 'Filtrar' ) . '</label>';
		$html .= '<select id="' . esc_attr( $id ) . '" class="swmu-filtro__select" data-filtro="' . esc_attr( $clave ) . '">';
		$html .= '<option value="">' . esc_html( $todas ) . '</option>';

		foreach ( $arbol as $t ) {
			if ( empty( $t['hijos'] ) ) {
				$html .= '<option value="' . (int) $t['id'] . '">' . esc_html( $t['nombre'] ) . '</option>';
				continue;
			}
			$html .= '<optgroup label="' . esc_attr( $t['nombre'] ) . '">';
			$html .= '<option value="' . (int) $t['id'] . '">' . esc_html( $t['nombre'] . ' (todo)' ) . '</option>';
			$html .= self::opciones_hijas( $t['hijos'], 0 );
			$html .= '</optgroup>';
		}

		return $html . '</select></div>';
	}

	/**
	 * @param array<int, array<string, mixed>> $hijos Términos hijos.
	 */
	private static function opciones_hijas( array $hijos, int $nivel ): string {
		$html = '';
		foreach ( $hijos as $t ) {
			$html .= '<option value="' . (int) $t['id'] . '">' . esc_html( str_repeat( '— ', $nivel ) . $t['nombre'] ) . '</option>';
			if ( ! empty( $t['hijos'] ) ) {
				$html .= self::opciones_hijas( $t['hijos'], $nivel + 1 );
			}
		}
		return $html;
	}
}
