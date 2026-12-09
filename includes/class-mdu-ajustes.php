<?php
/**
 * La lista de ajustes de un mapa y de los campos de una ubicación, con sus
 * valores por defecto y cómo se limpia cada uno.
 *
 * Es la única fuente de verdad: el formulario del admin, el guardado y la
 * salida pública leen de aquí. Para agregar un ajuste se agrega una línea.
 *
 * Los valores por defecto salen de lo que más se repetía en los mapas que ya
 * teníamos: lista a la izquierda en un tercio del ancho, mapa de 500 px,
 * esquinas de 5 px, letra de 15 px, Waze y Google Maps encendidos.
 *
 * @package Mapa_Ubicaciones
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class MDU_Ajustes {

	public const META_AJUSTES = '_mdu_ajustes';
	public const META_LAT     = '_mdu_lat';
	public const META_LNG     = '_mdu_lng';

	/** Campos que se pueden mostrar en la ventanita y en la lista. */
	public const CAMPOS_VISIBLES = [
		'direccion' => 'Dirección',
		'telefono'  => 'Teléfono',
		'horario'   => 'Horario',
		'correo'    => 'Correo',
		'web'       => 'Sitio web',
		'instagram' => 'Instagram',
		'resumen'   => 'Resumen (extracto)',
		'texto'     => 'Texto adicional',
		'imagen'    => 'Imagen destacada',
	];

	/**
	 * Campos de cada ubicación, además del título, la latitud y la longitud.
	 *
	 * @return array<string, array{etiqueta:string, tipo:string, ayuda?:string}>
	 */
	public static function campos_ubicacion(): array {
		return [
			'direccion'   => [ 'etiqueta' => 'Dirección', 'tipo' => 'textarea' ],
			'telefono'    => [ 'etiqueta' => 'Teléfono', 'tipo' => 'text' ],
			'horario'     => [ 'etiqueta' => 'Horario', 'tipo' => 'textarea' ],
			'correo'      => [ 'etiqueta' => 'Correo', 'tipo' => 'email' ],
			'web'         => [ 'etiqueta' => 'Sitio web', 'tipo' => 'url' ],
			'instagram'   => [ 'etiqueta' => 'Instagram', 'tipo' => 'perfiles', 'ayuda' => 'Enlace completo al perfil. Si son varios, uno por renglón; con «Nombre :: enlace» sale ese nombre en lugar de @usuario.' ],
			'texto'       => [ 'etiqueta' => 'Texto adicional', 'tipo' => 'html', 'ayuda' => 'Opcional. Admite negritas, enlaces, imágenes pequeñas y saltos de línea.' ],
		];
	}

	/**
	 * Ajustes de un mapa: clave => [tipo, valor por defecto, opciones].
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function esquema(): array {
		$campos = array_keys( self::CAMPOS_VISIBLES );

		return [
			// Mapa.
			'altura'                  => [ 'tipo' => 'int', 'defecto' => 500, 'min' => 200, 'max' => 1200 ],
			'altura_movil'            => [ 'tipo' => 'int', 'defecto' => 380, 'min' => 200, 'max' => 1000 ],
			'vista'                   => [ 'tipo' => 'opcion', 'defecto' => 'ajustar', 'opciones' => [ 'ajustar', 'manual' ] ],
			'centro_lat'              => [ 'tipo' => 'lat', 'defecto' => 14.6349 ],
			'centro_lng'              => [ 'tipo' => 'lng', 'defecto' => -90.5069 ],
			'zoom_inicial'            => [ 'tipo' => 'int', 'defecto' => 12, 'min' => 1, 'max' => 19 ],
			'zoom_min'                => [ 'tipo' => 'int', 'defecto' => 3, 'min' => 1, 'max' => 19 ],
			'zoom_max'                => [ 'tipo' => 'int', 'defecto' => 18, 'min' => 1, 'max' => 19 ],
			'zoom_seleccion'          => [ 'tipo' => 'int', 'defecto' => 15, 'min' => 1, 'max' => 19 ],
			'rueda_zoom'              => [ 'tipo' => 'bool', 'defecto' => false ],

			// Qué ubicaciones entran y en qué orden.
			'categorias_incluidas'    => [ 'tipo' => 'ids', 'defecto' => [] ],
			'orden'                   => [ 'tipo' => 'opcion', 'defecto' => 'manual', 'opciones' => [ 'manual', 'titulo' ] ],

			// Filtros.
			'filtro_categoria'        => [ 'tipo' => 'opcion', 'defecto' => 'no', 'opciones' => [ 'no', 'lista', 'botones' ] ],
			'filtro_categoria_titulo' => [ 'tipo' => 'texto', 'defecto' => 'Categoría' ],
			'filtro_tipo'             => [ 'tipo' => 'opcion', 'defecto' => 'no', 'opciones' => [ 'no', 'lista', 'botones' ] ],
			'filtro_tipo_titulo'      => [ 'tipo' => 'texto', 'defecto' => 'Tipo' ],
			'filtro_todas_texto'      => [ 'tipo' => 'texto', 'defecto' => 'Todas' ],

			// Lista.
			'lista_posicion'          => [ 'tipo' => 'opcion', 'defecto' => 'izquierda', 'opciones' => [ 'izquierda', 'derecha', 'ninguna' ] ],
			'lista_ancho'             => [ 'tipo' => 'int', 'defecto' => 33, 'min' => 20, 'max' => 60 ],
			'por_pagina'              => [ 'tipo' => 'int', 'defecto' => 10, 'min' => 0, 'max' => 500 ],
			'mostrar_resultados'      => [ 'tipo' => 'bool', 'defecto' => true ],
			'texto_resultados'        => [ 'tipo' => 'texto', 'defecto' => '{n} ubicaciones encontradas' ],
			'texto_un_resultado'      => [ 'tipo' => 'texto', 'defecto' => '1 ubicación encontrada' ],
			'texto_sin_resultados'    => [ 'tipo' => 'texto', 'defecto' => 'No hay ubicaciones con este filtro.' ],
			'evento_lista'            => [ 'tipo' => 'opcion', 'defecto' => 'clic', 'opciones' => [ 'clic', 'hover' ] ],
			'lista_campos'            => [ 'tipo' => 'conjunto', 'defecto' => [ 'direccion' ], 'opciones' => $campos ],
			'boton_waze_lista'        => [ 'tipo' => 'bool', 'defecto' => true ],
			'boton_maps_lista'        => [ 'tipo' => 'bool', 'defecto' => true ],

			// Ventanita del pin.
			'evento_pin'              => [ 'tipo' => 'opcion', 'defecto' => 'clic', 'opciones' => [ 'clic', 'hover' ] ],
			'abrir_primera'           => [ 'tipo' => 'bool', 'defecto' => true ],
			'popup_campos'            => [ 'tipo' => 'conjunto', 'defecto' => [ 'direccion', 'telefono', 'horario', 'correo', 'web', 'instagram', 'texto' ], 'opciones' => $campos ],
			'boton_waze_popup'        => [ 'tipo' => 'bool', 'defecto' => true ],
			'boton_maps_popup'        => [ 'tipo' => 'bool', 'defecto' => true ],
			'texto_boton_waze'        => [ 'tipo' => 'texto', 'defecto' => 'Waze' ],
			'texto_boton_maps'        => [ 'tipo' => 'texto', 'defecto' => 'Google Maps' ],
			'icono_waze'              => [ 'tipo' => 'adjunto', 'defecto' => 0 ],
			'icono_maps'              => [ 'tipo' => 'adjunto', 'defecto' => 0 ],

			// Pin.
			'pin_color'               => [ 'tipo' => 'color', 'defecto' => '#e53935' ],
			'pin_tamano'              => [ 'tipo' => 'int', 'defecto' => 40, 'min' => 24, 'max' => 80 ],
			'pin_icono'               => [ 'tipo' => 'adjunto', 'defecto' => 0 ],
			'pin_circulo_color'       => [ 'tipo' => 'color', 'defecto' => '#ffffff' ],
			'pin_borde'               => [ 'tipo' => 'bool', 'defecto' => true ],
			'agrupar'                 => [ 'tipo' => 'bool', 'defecto' => false ],

			// Estilo.
			'color_principal'         => [ 'tipo' => 'color', 'defecto' => '#2d5be3' ],
			'color_titulos'           => [ 'tipo' => 'color', 'defecto' => '#111111' ],
			'color_texto'             => [ 'tipo' => 'color', 'defecto' => '#444444' ],
			'color_fondo_lista'       => [ 'tipo' => 'color', 'defecto' => '#ffffff' ],
			'color_activo'            => [ 'tipo' => 'color', 'defecto' => '#f4f9fc' ],
			'color_borde'             => [ 'tipo' => 'color', 'defecto' => '#eaeaea' ],
			'radio'                   => [ 'tipo' => 'int', 'defecto' => 5, 'min' => 0, 'max' => 40 ],
			'tamano_letra'            => [ 'tipo' => 'int', 'defecto' => 15, 'min' => 11, 'max' => 22 ],
		];
	}

	/**
	 * Los ajustes guardados de un mapa, completados con los valores por defecto.
	 *
	 * @param int $mapa_id ID del mapa.
	 * @return array<string, mixed>
	 */
	public static function del_mapa( int $mapa_id ): array {
		$guardados = get_post_meta( $mapa_id, self::META_AJUSTES, true );
		$guardados = is_array( $guardados ) ? $guardados : [];
		$ajustes   = [];

		foreach ( self::esquema() as $clave => $def ) {
			// Lo guardado se vuelve a validar: pudo llegar por una importación o por código.
			$ajustes[ $clave ] = array_key_exists( $clave, $guardados ) ? self::valor( $def, $guardados[ $clave ] ) : $def['defecto'];
		}
		if ( $ajustes['zoom_min'] > $ajustes['zoom_max'] ) {
			$ajustes['zoom_min'] = $ajustes['zoom_max'];
		}

		return $ajustes;
	}

	/**
	 * Limpia lo que llega del formulario. Lo que no está en el esquema se ignora.
	 *
	 * Las casillas sin marcar no llegan en el POST: por eso un bool ausente es
	 * false y un conjunto ausente es vacío, no el valor por defecto.
	 *
	 * @param array<string, mixed> $entrada    Datos sin limpiar (ya sin barras).
	 * @param array<string, mixed> $anteriores Ajustes que ya tenía el mapa.
	 * @return array<string, mixed>
	 */
	public static function limpiar( array $entrada, array $anteriores = [] ): array {
		$limpio = [];

		foreach ( self::esquema() as $clave => $def ) {
			$valor = self::valor( $def, $entrada[ $clave ] ?? null );

			// Una imagen nueva solo se acepta si quien guarda puede verla: si no,
			// probando IDs podría sacar la URL de imágenes privadas de otros.
			if ( 'adjunto' === $def['tipo'] && $valor && (int) ( $anteriores[ $clave ] ?? 0 ) !== $valor && ! current_user_can( 'read_post', $valor ) ) {
				$valor = 0;
			}

			$limpio[ $clave ] = $valor;
		}

		// El zoom mínimo no puede pasar al máximo.
		if ( $limpio['zoom_min'] > $limpio['zoom_max'] ) {
			$limpio['zoom_min'] = $limpio['zoom_max'];
		}

		return $limpio;
	}

	/**
	 * Un valor limpio según su tipo del esquema.
	 *
	 * @param array<string, mixed> $def   Definición del esquema.
	 * @param mixed                $valor Valor recibido.
	 * @return mixed
	 */
	private static function valor( array $def, mixed $valor ): mixed {
		switch ( $def['tipo'] ) {
			case 'int':
				$n = is_numeric( $valor ) ? (int) $valor : (int) $def['defecto'];
				return max( (int) $def['min'], min( (int) $def['max'], $n ) );

			case 'lat':
				return self::coordenada( $valor, 90 ) ?? (float) $def['defecto'];

			case 'lng':
				return self::coordenada( $valor, 180 ) ?? (float) $def['defecto'];

			case 'bool':
				return ! empty( $valor );

			case 'opcion':
				$valor = is_string( $valor ) ? $valor : '';
				return in_array( $valor, $def['opciones'], true ) ? $valor : $def['defecto'];

			case 'conjunto':
				$valor = is_array( $valor ) ? array_map( 'strval', array_filter( $valor, 'is_scalar' ) ) : [];
				return array_values( array_intersect( $def['opciones'], $valor ) );

			case 'texto':
				return is_string( $valor ) ? sanitize_text_field( $valor ) : $def['defecto'];

			case 'color':
				$color = is_string( $valor ) ? sanitize_hex_color( $valor ) : null;
				return $color ? $color : $def['defecto'];

			case 'adjunto':
				$id = is_numeric( $valor ) ? absint( $valor ) : 0;
				return ( $id && wp_attachment_is_image( $id ) ) ? $id : 0;

			case 'ids':
				$valor = is_array( $valor ) ? array_filter( $valor, 'is_scalar' ) : [];
				return array_values( array_filter( array_map( 'absint', $valor ) ) );
		}
		return $def['defecto'];
	}

	/**
	 * Convierte texto en una coordenada válida, o null.
	 *
	 * Acepta coma decimal ("14,6349") porque así la copian a veces.
	 *
	 * @param mixed $valor  Valor recibido.
	 * @param int   $limite 90 para latitud, 180 para longitud.
	 */
	public static function coordenada( mixed $valor, int $limite ): ?float {
		if ( is_string( $valor ) ) {
			$valor = str_replace( ',', '.', trim( $valor ) );
		}
		if ( '' === $valor || null === $valor || ! is_numeric( $valor ) ) {
			return null;
		}
		$n = (float) $valor;
		if ( $n < -$limite || $n > $limite ) {
			return null;
		}
		return round( $n, 7 );
	}
}
