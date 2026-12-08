/**
 * Admin de una ubicación: mapa pequeño que muestra dónde cae la latitud y
 * longitud escritas. También se puede hacer clic o arrastrar el pin.
 */
( function () {
	'use strict';

	var campoLat = document.getElementById( 'swmu_lat' );
	var campoLng = document.getElementById( 'swmu_lng' );
	var nodoMapa = document.getElementById( 'swmu-mapa-admin' );

	if ( ! campoLat || ! campoLng || ! nodoMapa || typeof L === 'undefined' ) {
		return;
	}

	var INICIO = [ 14.6349, -90.5069 ]; // Ciudad de Guatemala, solo para empezar.

	var mapa = L.map( nodoMapa, { scrollWheelZoom: false } );
	L.tileLayer( 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
		maxZoom: 19,
		attribution: '&copy; OpenStreetMap',
	} ).addTo( mapa );

	var marcador = null;
	var actual = leer();
	if ( actual ) {
		poner( actual, false );
		mapa.setView( actual, 16 );
	} else {
		mapa.setView( INICIO, 7 );
	}

	mapa.on( 'click', function ( e ) {
		var p = e.latlng.wrap(); // Si se arrastró el mapa más allá de ±180°, se vuelve a un valor válido.
		poner( [ p.lat, p.lng ], true );
	} );

	[ campoLat, campoLng ].forEach( function ( campo ) {
		campo.addEventListener( 'change', function () {
			var c = leer();
			if ( c ) {
				poner( c, false );
				mapa.setView( c, Math.max( mapa.getZoom(), 15 ) );
			}
		} );
	} );

	// En pestañas o cajas que se abren después, Leaflet necesita recalcular el tamaño.
	if ( 'ResizeObserver' in window ) {
		new ResizeObserver( function () {
			mapa.invalidateSize();
		} ).observe( nodoMapa );
	}

	function poner( c, escribir ) {
		if ( ! marcador ) {
			marcador = L.marker( c, { draggable: true } ).addTo( mapa );
			marcador.on( 'dragend', function () {
				var p = marcador.getLatLng().wrap();
				escribirCampos( [ p.lat, p.lng ] );
			} );
		} else {
			marcador.setLatLng( c );
		}
		if ( escribir ) {
			escribirCampos( c );
		}
	}

	function escribirCampos( c ) {
		campoLat.value = c[ 0 ].toFixed( 7 ).replace( /0+$/, '' ).replace( /\.$/, '' );
		campoLng.value = c[ 1 ].toFixed( 7 ).replace( /0+$/, '' ).replace( /\.$/, '' );
	}

	function leer() {
		var lat = parseFloat( String( campoLat.value ).replace( ',', '.' ) );
		var lng = parseFloat( String( campoLng.value ).replace( ',', '.' ) );
		return valida( lat, lng ) ? [ lat, lng ] : null;
	}

	function valida( lat, lng ) {
		return ! isNaN( lat ) && ! isNaN( lng ) && Math.abs( lat ) <= 90 && Math.abs( lng ) <= 180;
	}
} )();
