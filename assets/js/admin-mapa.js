/**
 * Admin de un mapa: selectores de color, imágenes de la biblioteca y vista
 * previa del pin.
 */
( function ( $ ) {
	'use strict';

	$( function () {
		$( '.swmu-color' ).wpColorPicker( {
			change: function () {
				setTimeout( pintarPin, 0 );
			},
			clear: function () {
				setTimeout( pintarPin, 0 );
			},
		} );

		$( '.swmu-imagen' ).each( function () {
			var $caja = $( this );
			var $campo = $caja.find( 'input[type=hidden]' );
			var $vista = $caja.find( '.swmu-imagen__vista' );
			var $quitar = $caja.find( '.swmu-imagen__quitar' );
			var $nota = $caja.find( '.swmu-imagen__nota' );
			var defecto = $caja.data( 'defecto' ) || '';
			var marco = null;

			$caja.find( '.swmu-imagen__elegir' ).on( 'click', function ( e ) {
				e.preventDefault();
				if ( ! marco ) {
					marco = wp.media( {
						title: 'Elegir imagen',
						button: { text: 'Usar esta imagen' },
						library: { type: 'image' },
						multiple: false,
					} );
					marco.on( 'select', function () {
						var adjunto = marco.state().get( 'selection' ).first().toJSON();
						$campo.val( adjunto.id ).trigger( 'change' );
						$vista.empty().append( $( '<img alt="">' ).attr( 'src', adjunto.url ) );
						$quitar.prop( 'hidden', false );
						$nota.prop( 'hidden', true );
						pintarPin();
					} );
				}
				marco.open();
			} );

			$quitar.on( 'click', function ( e ) {
				e.preventDefault();
				$campo.val( '0' ).trigger( 'change' );
				$vista.empty();
				if ( defecto ) {
					// Vuelve al ícono que trae el plugin.
					$vista.append( $( '<img alt="">' ).attr( 'src', defecto ) );
					$nota.prop( 'hidden', false );
				}
				$quitar.prop( 'hidden', true );
				pintarPin();
			} );
		} );

		$( '#swmu_pin_tamano' ).on( 'input change', pintarPin );
		pintarPin();

		iniciarPestanas();
		iniciarCondiciones();
	} );

	/* Pestañas. Recuerda la última abierta mientras dure la sesión del navegador. */
	function iniciarPestanas() {
		var $botones = $( '.swmu-pestana' );
		if ( ! $botones.length ) {
			return;
		}
		var llave = 'swmu-pestana-' + ( $( '#post_ID' ).val() || 'nuevo' );

		function abrir( nombre, enfocar ) {
			var $boton = $botones.filter( '[data-pestana="' + nombre + '"]' );
			if ( ! $boton.length ) {
				return;
			}
			$botones.removeClass( 'is-activa' ).attr( { 'aria-selected': 'false', tabindex: '-1' } );
			$boton.addClass( 'is-activa' ).attr( { 'aria-selected': 'true', tabindex: '0' } );
			$( '.swmu-panel' ).prop( 'hidden', true );
			$( '#swmu-panel-' + nombre ).prop( 'hidden', false );
			if ( enfocar ) {
				$boton.trigger( 'focus' );
			}
			try {
				sessionStorage.setItem( llave, nombre );
			} catch ( e ) {}
		}

		$botones.on( 'click', function () {
			abrir( $( this ).data( 'pestana' ), false );
		} );

		// Flechas izquierda y derecha entre pestañas.
		$botones.on( 'keydown', function ( e ) {
			if ( e.key !== 'ArrowRight' && e.key !== 'ArrowLeft' ) {
				return;
			}
			var i = $botones.index( this ) + ( e.key === 'ArrowRight' ? 1 : -1 );
			i = ( i + $botones.length ) % $botones.length;
			abrir( $botones.eq( i ).data( 'pestana' ), true );
			e.preventDefault();
		} );

		var guardada = null;
		try {
			guardada = sessionStorage.getItem( llave );
		} catch ( e ) {}
		abrir( guardada || $botones.first().data( 'pestana' ), false );
	}

	/* Campos que solo aplican según otro: data-si="vista=manual" o "lista_posicion!=ninguna". */
	function iniciarCondiciones() {
		var $condicionados = $( '.swmu-campo[data-si]' );

		function evaluar() {
			$condicionados.each( function () {
				var regla = String( $( this ).data( 'si' ) );
				var distinto = regla.indexOf( '!=' ) !== -1;
				var partes = regla.split( distinto ? '!=' : '=' );
				var valor = $( '#swmu_' + partes[ 0 ] ).val();
				var cumple = distinto ? valor !== partes[ 1 ] : valor === partes[ 1 ];
				$( this ).prop( 'hidden', ! cumple );
			} );
		}

		$( '.swmu-ajustes select' ).on( 'change', evaluar );
		evaluar();
	}

	function pintarPin() {
		var $vista = $( '#swmu-pin-vista' );
		if ( ! $vista.length ) {
			return;
		}
		var color = $( '#swmu_pin_color' ).val() || '#e53935';
		var circulo = $( '#swmu_pin_circulo_color' ).val() || '#ffffff';
		var alto = parseInt( $( '#swmu_pin_tamano' ).val(), 10 ) || 40;
		alto = Math.max( 24, Math.min( 80, alto ) );
		var ancho = Math.round( ( alto * 32 ) / 44 );
		var src = $( '.swmu-imagen[data-campo=swmu_pin_icono] .swmu-imagen__vista img' ).attr( 'src' );

		var $pin = $( '<div class="swmu-pin-previa">' ).css( { width: ancho, height: alto } );
		var svg =
			'<svg viewBox="0 0 32 44" aria-hidden="true"><path d="M16 1C7.7 1 1 7.6 1 15.8 1 27 16 43 16 43s15-16 15-27.2C31 7.6 24.3 1 16 1z" fill="' +
			color.replace( /[^#0-9a-fA-F]/g, '' ) +
			'" stroke="rgba(0,0,0,.18)"/></svg>';
		$pin.append( svg );
		if ( src ) {
			$pin.append( $( '<img class="swmu-pin-previa__icono" alt="">' ).attr( 'src', src ) );
		} else {
			$pin.append( $( '<span class="swmu-pin-previa__circulo">' ).css( 'background', circulo ) );
		}
		$vista.empty().append( $pin );
	}
} )( jQuery );
