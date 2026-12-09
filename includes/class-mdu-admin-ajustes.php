<?php
/**
 * «Ubicaciones → Ajustes»: ajustes del plugin que no son de un mapa.
 * Por ahora, si cada ubicación tiene su propia página y con qué dirección.
 *
 * @package Mapa_Ubicaciones
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class MDU_Admin_Ajustes {

	private const PAGINA = 'mdu-ajustes';
	private const ACCION = 'mdu_guardar_ajustes';

	public static function iniciar(): void {
		add_action( 'admin_menu', [ self::class, 'menu' ] );
		add_action( 'admin_post_' . self::ACCION, [ self::class, 'guardar' ] );
	}

	public static function menu(): void {
		add_submenu_page(
			'edit.php?post_type=' . MDU_Tipos::UBICACION,
			'Ajustes del mapa de ubicaciones',
			'Ajustes',
			'manage_options',
			self::PAGINA,
			[ self::class, 'pantalla' ]
		);
	}

	public static function pantalla(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$activas = MDU_Tipos::paginas_activas();
		$slug    = MDU_Tipos::slug_paginas();
		$ejemplo = home_url( '/' . $slug . '/nombre-de-la-ubicacion/' );
		?>
		<div class="wrap">
			<h1>Ajustes del mapa de ubicaciones</h1>
			<?php if ( isset( $_GET['guardado'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible"><p>Ajustes guardados.</p></div>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ACCION ); ?>">
				<?php wp_nonce_field( self::ACCION ); ?>
				<h2>Página de cada ubicación</h2>
				<p>Normalmente las ubicaciones solo salen en los mapas. Enciende esto si el sitio necesita una página por ubicación (por ejemplo, una por sucursal): cada una tendrá su dirección, su texto en el editor y se puede diseñar con una plantilla de Elementor («Ubicación» en las condiciones).</p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">Páginas propias</th>
						<td>
							<label>
								<input type="checkbox" name="mdu_paginas" value="1" <?php checked( $activas ); ?>>
								Cada ubicación tiene su propia página
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="mdu_paginas_slug">Dirección de las páginas</label></th>
						<td>
							<input type="text" class="regular-text" id="mdu_paginas_slug" name="mdu_paginas_slug" value="<?php echo esc_attr( $slug ); ?>">
							<p class="description">
								Ejemplo: <code><?php echo esc_html( $ejemplo ); ?></code><br>
								Solo letras, números, guiones y guion bajo; se respetan las mayúsculas. Si se cambia, las direcciones anteriores dejan de funcionar.
							</p>
						</td>
					</tr>
				</table>
				<?php submit_button( 'Guardar ajustes' ); ?>
			</form>
		</div>
		<?php
	}

	public static function guardar(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'No tienes permiso para cambiar estos ajustes.', 403 );
		}
		check_admin_referer( self::ACCION );

		$activas = ! empty( $_POST['mdu_paginas'] );
		$slug    = isset( $_POST['mdu_paginas_slug'] ) ? sanitize_text_field( wp_unslash( $_POST['mdu_paginas_slug'] ) ) : '';
		MDU_Tipos::guardar_paginas( $activas, $slug );

		wp_safe_redirect( add_query_arg( [ 'post_type' => MDU_Tipos::UBICACION, 'page' => self::PAGINA, 'guardado' => '1' ], admin_url( 'edit.php' ) ) );
		exit;
	}
}
