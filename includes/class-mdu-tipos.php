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
 * Por defecto las ubicaciones no tienen página propia (public = false): solo
 * existen para pintarse en un mapa, y así no aparecen en el sitemap ni en las
 * búsquedas. En «Ubicaciones → Ajustes» se puede encender que cada una tenga su
 * página (sitio.com/<dirección>/<ubicación>/), con su texto en el editor, para
 * los sitios que ya tenían una página por sucursal.
 */
final class MDU_Tipos {

	public const UBICACION = 'mdu_ubicacion';
	public const MAPA      = 'mdu_mapa';
	public const CATEGORIA = 'mdu_categoria';
	public const TIPO      = 'mdu_tipo';

	/** Versión de los permisos: se sube si cambia la lista de abajo. */
	private const PERMISOS_VERSION = '1';

	/** Opciones de las páginas propias de las ubicaciones. */
	public const OPCION_PAGINAS = 'mdu_paginas';
	public const OPCION_SLUG    = 'mdu_paginas_slug';
	public const SLUG_DEFECTO   = 'ubicacion';
	/** Si existe, las reglas de las direcciones se rehacen en la próxima carga. */
	private const OPCION_REESCRIBIR = 'mdu_reescribir';

	/** Roles que manejan ubicaciones y mapas. Autores y colaboradores, no. */
	private const ROLES = [ 'administrator', 'editor' ];

	public static function iniciar(): void {
		add_action( 'init', [ self::class, 'registrar' ] );
		add_action( 'init', [ self::class, 'revisar_permisos' ], 20 );
		add_action( 'init', [ self::class, 'rehacer_direcciones' ], 99 );
	}

	/**
	 * ¿Cada ubicación tiene su propia página?
	 */
	public static function paginas_activas(): bool {
		return '1' === (string) get_option( self::OPCION_PAGINAS, '0' );
	}

	/**
	 * Parte de la dirección de las páginas (sitio.com/<esto>/<ubicación>/).
	 * Se respetan las mayúsculas: hay sitios con direcciones como
	 * /locateanythingMarker/… que tienen que seguir funcionando igual.
	 */
	public static function slug_paginas(): string {
		$slug = self::limpiar_slug( (string) get_option( self::OPCION_SLUG, self::SLUG_DEFECTO ) );
		return '' !== $slug ? $slug : self::SLUG_DEFECTO;
	}

	public static function limpiar_slug( string $slug ): string {
		$slug = preg_replace( '/[^A-Za-z0-9_-]+/', '-', trim( $slug ) );
		return trim( (string) $slug, '-' );
	}

	/**
	 * Guarda las dos opciones y pide rehacer las direcciones si cambiaron.
	 */
	public static function guardar_paginas( bool $activas, string $slug ): void {
		$slug = self::limpiar_slug( $slug );
		if ( '' === $slug ) {
			$slug = self::SLUG_DEFECTO;
		}
		$antes = [ self::paginas_activas(), self::slug_paginas() ];
		update_option( self::OPCION_PAGINAS, $activas ? '1' : '0' );
		update_option( self::OPCION_SLUG, $slug );
		if ( [ $activas, $slug ] !== $antes ) {
			update_option( self::OPCION_REESCRIBIR, '1' );
		}
	}

	/**
	 * Rehace las reglas de las direcciones una sola vez, después de registrar
	 * el tipo con los ajustes nuevos (nunca en cada carga: es lento).
	 */
	public static function rehacer_direcciones(): void {
		if ( get_option( self::OPCION_REESCRIBIR ) ) {
			delete_option( self::OPCION_REESCRIBIR );
			flush_rewrite_rules( false );
		}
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
		$paginas = self::paginas_activas();
		$soporta = [ 'title', 'excerpt', 'thumbnail', 'page-attributes' ];
		if ( $paginas ) {
			// El texto de la página de cada ubicación.
			array_splice( $soporta, 1, 0, [ 'editor' ] );
		}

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
					'view_item'          => 'Ver ubicación',
					'view_items'         => 'Ver ubicaciones',
				],
				'public'              => $paginas,
				'publicly_queryable'  => $paginas,
				'show_in_nav_menus'   => $paginas,
				'rewrite'             => $paginas ? [ 'slug' => self::slug_paginas(), 'with_front' => false ] : false,
				'query_var'           => $paginas,
				'has_archive'         => false,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_rest'        => false,
				'exclude_from_search' => ! $paginas,
				'menu_icon'           => 'dashicons-location-alt',
				'menu_position'       => 26,
				'supports'            => $soporta,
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
