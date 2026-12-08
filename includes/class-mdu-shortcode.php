<?php
/**
 * Shortcode [mapa_ubicaciones id="123"]: pinta el mapa, la lista y los filtros.
 *
 * Los datos van dentro de la página (en un <script type="application/json">).
 * No hay ninguna llamada AJAX ni ruta REST: el plugin no abre puertas al sitio.
 *
 * @package Mapa_Ubicaciones
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class MDU_Shortcode {

	private static int $instancia = 0;

	public static function iniciar(): void {
		add_shortcode( 'mapa_ubicaciones', [ self::class, 'pintar' ] );
		add_action( 'wp_enqueue_scripts', [ self::class, 'registrar_recursos' ] );
	}

	public static function registrar_recursos(): void {
		wp_register_style( 'mdu-leaflet', MDU_URL . 'assets/vendor/leaflet/leaflet.css', [], '1.9.4' );
		wp_register_script( 'mdu-leaflet', MDU_URL . 'assets/vendor/leaflet/leaflet.js', [], '1.9.4', true );
		wp_register_style( 'mdu-mapa', MDU_URL . 'assets/css/mapa.css', [ 'mdu-leaflet' ], MDU_VERSION );
		wp_register_script( 'mdu-mapa', MDU_URL . 'assets/js/mapa.js', [ 'mdu-leaflet' ], MDU_VERSION, true );
	}

	/**
	 * @param array<string, string>|string $atts Atributos.
	 */
	public static function pintar( $atts ): string {
		$atts    = shortcode_atts( [ 'id' => 0 ], (array) $atts, 'mapa_ubicaciones' );
		$mapa_id = absint( $atts['id'] );

		if ( ! $mapa_id || MDU_Tipos::MAPA !== get_post_type( $mapa_id ) || 'publish' !== get_post_status( $mapa_id ) || '' !== (string) get_post_field( 'post_password', $mapa_id ) ) {
			return current_user_can( 'edit_mdu_mapas' )
				? '<p class="mdu-aviso">Mapa de ubicaciones: no existe un mapa publicado (y sin contraseña) con el id ' . esc_html( (string) $mapa_id ) . '.</p>'
				: '';
		}

		// Por si el tema no llamó a wp_enqueue_scripts antes (constructores que pintan tarde).
		if ( ! wp_script_is( 'mdu-mapa', 'registered' ) ) {
			self::registrar_recursos();
		}
		wp_enqueue_style( 'mdu-mapa' );
		wp_enqueue_script( 'mdu-mapa' );

		$a       = MDU_Ajustes::del_mapa( $mapa_id );
		$datos   = MDU_Datos::para_js( MDU_Datos::ubicaciones( $a ), $a );
		$html_id = 'mdu-' . $mapa_id . '-' . ( ++self::$instancia );

		$filtros = '';
		if ( 'no' !== $a['filtro_categoria'] ) {
			$filtros .= self::filtro( 'cats', $a['filtro_categoria'], (string) $a['filtro_categoria_titulo'], MDU_Datos::arbol_filtro( $datos, 'cats', MDU_Tipos::CATEGORIA ), $a, $html_id );
		}
		if ( 'no' !== $a['filtro_tipo'] ) {
			$filtros .= self::filtro( 'tipos', $a['filtro_tipo'], (string) $a['filtro_tipo_titulo'], MDU_Datos::arbol_filtro( $datos, 'tipos', MDU_Tipos::TIPO ), $a, $html_id );
		}
		if ( $filtros ) {
			$filtros = '<div class="mdu__filtros">' . $filtros . '</div>';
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
			'--mdu-alto:%1$dpx;--mdu-alto-movil:%2$dpx;--mdu-lista-ancho:%3$d%%;--mdu-principal:%4$s;--mdu-titulos:%5$s;--mdu-texto:%6$s;--mdu-fondo:%7$s;--mdu-activo:%8$s;--mdu-borde:%9$s;--mdu-radio:%10$dpx;--mdu-letra:%11$dpx;--mdu-pin:%12$s;--mdu-pin-circulo:%13$s;',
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

		$clases = 'mdu mdu--lista-' . $a['lista_posicion'];

		$lista = '';
		if ( 'ninguna' !== $a['lista_posicion'] ) {
			$lista = '<div class="mdu__lateral">'
				. $filtros
				. '<p class="mdu__resultados" aria-live="polite"></p>'
				. '<ul class="mdu__lista"></ul>'
				. '<nav class="mdu__paginas" aria-label="Páginas de ubicaciones"></nav>'
				. '</div>';
			$filtros = '';
		}

		$json = wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE );

		return '<div id="' . esc_attr( $html_id ) . '" class="' . esc_attr( $clases ) . '" style="' . esc_attr( $estilo ) . '">'
			. $filtros
			. '<div class="mdu__cuerpo">'
			. $lista
			. '<div class="mdu__mapa" role="region" aria-label="' . esc_attr( 'Mapa: ' . get_the_title( $mapa_id ) ) . '"></div>'
			. '</div>'
			. '<script type="application/json" class="mdu__datos">' . $json . '</script>'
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
			$html = '<div class="mdu-filtro mdu-filtro--botones" role="group" aria-label="' . esc_attr( $titulo ) . '" data-filtro="' . esc_attr( $clave ) . '">';
			if ( '' !== $titulo ) {
				$html .= '<p class="mdu-filtro__titulo">' . esc_html( $titulo ) . '</p>';
			}
			$html .= '<div class="mdu-filtro__opciones">';
			$html .= '<button type="button" class="mdu-filtro__boton is-activo" data-valor="" aria-pressed="true">' . esc_html( $todas ) . '</button>';
			foreach ( $arbol as $t ) {
				$html .= '<button type="button" class="mdu-filtro__boton" data-valor="' . (int) $t['id'] . '" aria-pressed="false">' . esc_html( $t['nombre'] ) . '</button>';
			}
			return $html . '</div></div>';
		}

		$html  = '<div class="mdu-filtro mdu-filtro--lista">';
		$html .= '<label class="mdu-filtro__titulo" for="' . esc_attr( $id ) . '">' . esc_html( '' !== $titulo ? $titulo : 'Filtrar' ) . '</label>';
		$html .= '<select id="' . esc_attr( $id ) . '" class="mdu-filtro__select" data-filtro="' . esc_attr( $clave ) . '">';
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
