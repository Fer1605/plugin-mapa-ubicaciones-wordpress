<?php
/**
 * Tipos de contenido: Ubicaciones y Mapas, y las dos categorías para filtrar.
 *
 * @package SW_Mapa_Ubicaciones
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registra los tipos y taxonomías del plugin.
 *
 * Las ubicaciones no tienen página propia (public = false): solo existen para
 * pintarse en un mapa. Así no aparecen en el sitemap ni en las búsquedas.
 */
final class SWMU_Tipos {

	public const UBICACION = 'swmu_ubicacion';
	public const MAPA      = 'swmu_mapa';
	public const CATEGORIA = 'swmu_categoria';
	public const TIPO      = 'swmu_tipo';

	public static function iniciar(): void {
		add_action( 'init', [ self::class, 'registrar' ] );
	}

	public static function registrar(): void {
		register_post_type(
			self::UBICACION,
			[
				'labels'              => [
					'name'               => 'Ubicaciones',
					'singular_name'      => 'Ubicación',
					'menu_name'          => 'Mapa de ubicaciones',
					'all_items'          => 'Ubicaciones',
					'add_new'            => 'Añadir ubicación',
					'add_new_item'       => 'Añadir ubicación',
					'edit_item'          => 'Editar ubicación',
					'new_item'           => 'Nueva ubicación',
					'search_items'       => 'Buscar ubicaciones',
					'not_found'          => 'No hay ubicaciones.',
					'not_found_in_trash' => 'No hay ubicaciones en la papelera.',
				],
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'menu_icon'           => 'dashicons-location-alt',
				'menu_position'       => 26,
				'supports'            => [ 'title', 'thumbnail', 'page-attributes' ],
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
			]
		);

		register_post_type(
			self::MAPA,
			[
				'labels'              => [
					'name'               => 'Mapas',
					'singular_name'      => 'Mapa',
					'all_items'          => 'Mapas',
					'add_new'            => 'Añadir mapa',
					'add_new_item'       => 'Añadir mapa',
					'edit_item'          => 'Editar mapa',
					'new_item'           => 'Nuevo mapa',
					'search_items'       => 'Buscar mapas',
					'not_found'          => 'No hay mapas.',
					'not_found_in_trash' => 'No hay mapas en la papelera.',
				],
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => 'edit.php?post_type=' . self::UBICACION,
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'supports'            => [ 'title' ],
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
			]
		);

		register_taxonomy(
			self::CATEGORIA,
			self::UBICACION,
			[
				'labels'            => [
					'name'          => 'Categorías',
					'singular_name' => 'Categoría',
					'menu_name'     => 'Categorías',
					'all_items'     => 'Todas las categorías',
					'edit_item'     => 'Editar categoría',
					'add_new_item'  => 'Añadir categoría',
					'parent_item'   => 'Categoría superior',
				],
				'hierarchical'      => true,
				'public'            => false,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => false,
				'rewrite'           => false,
			]
		);

		register_taxonomy(
			self::TIPO,
			self::UBICACION,
			[
				'labels'            => [
					'name'          => 'Tipos',
					'singular_name' => 'Tipo',
					'menu_name'     => 'Tipos',
					'all_items'     => 'Todos los tipos',
					'edit_item'     => 'Editar tipo',
					'add_new_item'  => 'Añadir tipo',
					'parent_item'   => 'Tipo superior',
				],
				'hierarchical'      => true,
				'public'            => false,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => false,
				'rewrite'           => false,
			]
		);
	}
}
