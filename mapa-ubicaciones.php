<?php
/**
 * Plugin Name:       Mapa de Ubicaciones
 * Description:       Mapa de ubicaciones simple: puntos con latitud y longitud, lista al lado, filtros por categoría, botones de Waze y Google Maps y pin personalizable. Sin llaves de API y sin endpoints públicos.
 * Version:           1.3.1
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Author:            Fer Santizo
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       mapa-ubicaciones
 *
 * @package Mapa_Ubicaciones
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MDU_VERSION', '1.3.1' );
define( 'MDU_ARCHIVO', __FILE__ );
define( 'MDU_DIR', plugin_dir_path( __FILE__ ) );
define( 'MDU_URL', plugin_dir_url( __FILE__ ) );

require_once MDU_DIR . 'includes/class-mdu-tipos.php';
require_once MDU_DIR . 'includes/class-mdu-ajustes.php';
require_once MDU_DIR . 'includes/class-mdu-admin-ubicacion.php';
require_once MDU_DIR . 'includes/class-mdu-admin-mapa.php';
require_once MDU_DIR . 'includes/class-mdu-admin-ajustes.php';
require_once MDU_DIR . 'includes/class-mdu-datos.php';
require_once MDU_DIR . 'includes/class-mdu-shortcode.php';
require_once MDU_DIR . 'includes/class-mdu-plantilla.php';

MDU_Tipos::iniciar();
MDU_Admin_Ubicacion::iniciar();
MDU_Admin_Mapa::iniciar();
MDU_Admin_Ajustes::iniciar();
MDU_Shortcode::iniciar();
MDU_Plantilla::iniciar();

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once MDU_DIR . 'includes/class-mdu-cli.php';
	WP_CLI::add_command( 'mapa-ubicaciones', 'MDU_CLI' );
}

register_activation_hook(
	__FILE__,
	static function () {
		MDU_Tipos::registrar();
		MDU_Tipos::dar_permisos();
		flush_rewrite_rules();
	}
);

register_deactivation_hook(
	__FILE__,
	static function () {
		MDU_Tipos::quitar_permisos();
		flush_rewrite_rules();
	}
);
