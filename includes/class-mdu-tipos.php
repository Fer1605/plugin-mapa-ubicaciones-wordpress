<?php
/**
 * Tipos de contenido: Ubicaciones y Mapas, y las dos categorías para filtrar.
 *
 * @package Mapa_Ubicaciones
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
final class MDU_Tipos {

	public const UBICACION = 'mdu_ubicacion';
	public const MAPA      = 'mdu_mapa';
	public const CATEGORIA = 'mdu_categoria';
	public const TIPO      = 'mdu_tipo';

	/** Versión de los permisos: se sube si cambia la lista de abajo. */
	private const PERMISOS_VERSION = '1';

	/** Roles que manejan ubicaciones y mapas. Autores y colaboradores, no. */
	private const ROLES = [ 'administrator', 'editor' ];

	public static function iniciar(): void {
		add_action( 'init', [ self::class, 'registrar' ] );
		add_action( 'init', [ self::class, 'revisar_permisos' ], 20 );
	}

	/**
	 * Permisos propios de los dos tipos. Con capability_type 'post' cualquier
	 * Autor podía publicar ubicaciones que salen en los mapas del sitio.
	 *
	 * @return string[]
	 */
	public static function permisos(): array {
		$lista = [];
		foreach ( [ 'mdu_ubicaciones', 'mdu_mapas' ] as $plural ) {
			foreach ( [ 'edit', 'edit_others', 'edit_private', 'edit_published', 'publish', 'read_private', 'delete', 'delete_others', 'delete_private', 'delete_published' ] as $accion ) {
				$lista[] = $accion . '_' . $plural;
			}
		}
		return $lista;
	}

	/**
	 * Categorías y tipos: crearlas pide manage_categories (como las del blog);
	 * asignarlas, poder editar ubicaciones.
	 *
	 * @return array<string, string>
	 */
	private static function permisos_taxonomia(): array {
		return [
			'manage_terms' => 'manage_categories',
			'edit_terms'   => 'manage_categories',
			'delete_terms' => 'manage_categories',
			'assign_terms' => 'edit_mdu_ubicaciones',
		];
	}

	public static function dar_permisos(): void {
		foreach ( self::ROLES as $nombre ) {
			$rol = get_role( $nombre );
			if ( ! $rol ) {
				continue;
			}
			foreach ( self::permisos() as $permiso ) {
				$rol->add_cap( $permiso );
			}
		}
		update_option( 'mdu_permisos_version', self::PERMISOS_VERSION );
	}

	public static function quitar_permisos(): void {
		foreach ( wp_roles()->role_objects as $rol ) {
			foreach ( self::permisos() as $permiso ) {
				$rol->remove_cap( $permiso );
			}
		}
		delete_option( 'mdu_permisos_version' );
	}

	/**
	 * Para los sitios donde el plugin ya estaba activo al actualizar: el gancho
	 * de activación no corre, así que se revisa una vez (la opción se carga sola).
	 */
	public static function revisar_permisos(): void {
		if ( self::PERMISOS_VERSION !== get_option( 'mdu_permisos_version' ) ) {
			self::dar_permisos();
		}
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
				'supports'            => [ 'title', 'excerpt', 'thumbnail', 'page-attributes' ],
				'capability_type'     => [ 'mdu_ubicacion', 'mdu_ubicaciones' ],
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
				'capability_type'     => [ 'mdu_mapa', 'mdu_mapas' ],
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
				'capabilities'      => self::permisos_taxonomia(),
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
				'capabilities'      => self::permisos_taxonomia(),
			]
		);
	}
}
