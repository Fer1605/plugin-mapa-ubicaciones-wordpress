<?php
/**
 * Plugin Name:       SW Mapa de Ubicaciones
 * Description:       Mapa de ubicaciones simple: puntos con latitud y longitud, lista al lado, filtros por categoría, botones de Waze y Google Maps y pin personalizable. Sin llaves de API y sin endpoints públicos.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Author:            Solución Web
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sw-mapa-ubicaciones
 *
 * @package SW_Mapa_Ubicaciones
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SWMU_VERSION', '1.0.0' );
define( 'SWMU_ARCHIVO', __FILE__ );
define( 'SWMU_DIR', plugin_dir_path( __FILE__ ) );
define( 'SWMU_URL', plugin_dir_url( __FILE__ ) );

require_once SWMU_DIR . 'includes/class-swmu-tipos.php';
require_once SWMU_DIR . 'includes/class-swmu-ajustes.php';
require_once SWMU_DIR . 'includes/class-swmu-admin-ubicacion.php';
require_once SWMU_DIR . 'includes/class-swmu-admin-mapa.php';
require_once SWMU_DIR . 'includes/class-swmu-datos.php';
require_once SWMU_DIR . 'includes/class-swmu-shortcode.php';

SWMU_Tipos::iniciar();
SWMU_Admin_Ubicacion::iniciar();
SWMU_Admin_Mapa::iniciar();
SWMU_Shortcode::iniciar();

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once SWMU_DIR . 'includes/class-swmu-cli.php';
	WP_CLI::add_command( 'sw-mapa', 'SWMU_CLI' );
}

register_activation_hook(
	__FILE__,
	static function () {
		SWMU_Tipos::registrar();
		flush_rewrite_rules();
	}
);

register_deactivation_hook(
	__FILE__,
	static function () {
		flush_rewrite_rules();
	}
);
