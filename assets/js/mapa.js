/**
 * Mapa de Ubicaciones: el mapa en la página.
 *
 * Lee los datos que el servidor dejó en <script type="application/json"> y
 * arma el mapa, la lista, los filtros y la paginación. El HTML de cada
 * ubicación ya viene escapado del servidor.
 */
( function () {
	'use strict';

	var ANCHO_PIN = 32 / 44; // Proporción del dibujo del pin.

	function iniciarTodos( raiz ) {
		( raiz || document ).querySelectorAll( '.mdu' ).forEach( iniciar );
	}

	function iniciar( caja ) {
		if ( caja.dataset.mduListo || typeof L === 'undefined' ) {
			return;
		}
		var nodoDatos = caja.querySelector( '.mdu__datos' );
		if ( ! nodoDatos ) {
			return;
		}
		caja.dataset.mduListo = '1';

		var cfg;
		try {
			cfg = JSON.parse( nodoDatos.textContent );
		} catch ( e ) {
			return;
		}

		var nodoMapa = caja.querySelector( '.mdu__mapa' );
		var nodoLista = caja.querySelector( '.mdu__lista' );
		var nodoResultados = caja.querySelector( '.mdu__resultados' );
		var nodoPaginas = caja.querySelector( '.mdu__paginas' );

		var estado = {
			filtros: { cats: '', tipos: '' },
			visibles: [],
			pagina: 1,
			activa: null,
			desdeLista: false,
		};

		var mapa = L.map( nodoMapa, {
			scrollWheelZoom: !! cfg.rueda,
			minZoom: cfg.zoomMin,
			maxZoom: cfg.zoomMax,
			attributionControl: true,
		} );
		mapa.attributionControl.setPrefix( '<a href="https://leafletjs.com" target="_blank" rel="noopener">Leaflet</a>' );

		L.tileLayer( 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
			maxZoom: 19,
			attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>',
		} ).addTo( mapa );

		var icono = crearIcono( cfg.pin );
		// Con «Agrupar los pines cercanos», los que quedan juntos van en una burbuja.
		var agrupar = !! cfg.agrupar && typeof L.markerClusterGroup === 'function';
		var capa = ( agrupar ? L.markerClusterGroup() : L.featureGroup() ).addTo( mapa );
		var marcadores = {};

		cfg.ubicaciones.forEach( function ( u ) {
			var m = L.marker( [ u.lat, u.lng ], {
				icon: icono,
				title: u.titulo,
				alt: u.titulo,
				riseOnHover: true,
			} );
			m.bindPopup( u.popup, {
				maxWidth: 320,
				minWidth: 250,
				className: 'mdu-popup',
				autoPanPadding: [ 24, 24 ],
			} );
			m.on( 'popupopen', function () {
				// Desde la lista no se desplaza la lista (ya se está viendo ese renglón).
				marcarActiva( u.id, ! estado.desdeLista );
				estado.desdeLista = false;
				// Para el código del sitio: qué ubicación se acaba de abrir.
				caja.dispatchEvent( new CustomEvent( 'mdu:seleccion', { bubbles: true, detail: { id: u.id } } ) );
			} );
			if ( cfg.eventoPin === 'hover' ) {
				m.on( 'mouseover', function () {
					if ( ! m.isPopupOpen() ) {
						m.openPopup();
					}
				} );
			}
			marcadores[ u.id ] = m;
		} );

		// Filtros.
		caja.querySelectorAll( '.mdu-filtro__select' ).forEach( function ( sel ) {
			sel.addEventListener( 'change', function () {
				estado.filtros[ sel.dataset.filtro ] = sel.value;
				aplicarFiltros( true );
			} );
		} );
		caja.querySelectorAll( '.mdu-filtro--botones' ).forEach( function ( grupo ) {
			grupo.addEventListener( 'click', function ( e ) {
				var boton = e.target.closest( '.mdu-filtro__boton' );
				if ( ! boton ) {
					return;
				}
				grupo.querySelectorAll( '.mdu-filtro__boton' ).forEach( function ( b ) {
					var activo = b === boton;
					b.classList.toggle( 'is-activo', activo );
					b.setAttribute( 'aria-pressed', activo ? 'true' : 'false' );
				} );
				estado.filtros[ grupo.dataset.filtro ] = boton.dataset.valor;
				aplicarFiltros( true );
			} );
		} );

		// Lista: clic o paso del ratón.
		if ( nodoLista ) {
			nodoLista.addEventListener( 'click', function ( e ) {
				if ( e.target.closest( 'a' ) ) {
					return; // Botones de Waze, Maps, teléfono: que hagan lo suyo.
				}
				var item = e.target.closest( '.mdu__item' );
				if ( item ) {
					mostrar( Number( item.dataset.id ), true );
				}
			} );
			nodoLista.addEventListener( 'keydown', function ( e ) {
				if ( ( e.key === 'Enter' || e.key === ' ' ) && e.target.classList.contains( 'mdu__item' ) ) {
					e.preventDefault();
					mostrar( Number( e.target.dataset.id ), true );
				}
			} );
			if ( cfg.eventoLista === 'hover' ) {
				// Pequeña espera: al pasar el ratón de largo por varios renglones
				// el mapa no salta de uno a otro.
				var esperaHover = null;
				nodoLista.addEventListener( 'mouseover', function ( e ) {
					var item = e.target.closest( '.mdu__item' );
					clearTimeout( esperaHover );
					if ( item && Number( item.dataset.id ) !== estado.activa ) {
						esperaHover = setTimeout( function () {
							mostrar( Number( item.dataset.id ), true );
						}, 150 );
					}
				} );
				nodoLista.addEventListener( 'mouseleave', function () {
					clearTimeout( esperaHover );
				} );
			}
		}

		if ( nodoPaginas ) {
			nodoPaginas.addEventListener( 'click', function ( e ) {
				var boton = e.target.closest( 'button[data-pagina]' );
				if ( ! boton || boton.disabled ) {
					return;
				}
				estado.pagina = Number( boton.dataset.pagina );
				pintarLista();
				nodoLista.scrollTop = 0;
			} );
		}

		aplicarFiltros( false );

		// Si el mapa nace oculto (pestañas, acordeones), se vuelve a encuadrar
		// la primera vez que aparece con tamaño.
		if ( 'ResizeObserver' in window ) {
			var sinTamano = nodoMapa.offsetWidth === 0 || nodoMapa.offsetHeight === 0;
			new ResizeObserver( function () {
				mapa.invalidateSize();
				if ( sinTamano && nodoMapa.offsetWidth > 0 && nodoMapa.offsetHeight > 0 ) {
					sinTamano = false;
					aplicarFiltros( false );
				}
			} ).observe( nodoMapa );
		}

		// Para el código propio de un sitio: el mapa de Leaflet queda a mano en
		// la caja y se avisa cuando está listo (también a quien llegue tarde).
		caja.mduMapa = mapa;
		caja.mduConfig = { zoomSeleccion: cfg.zoomSeleccion };
		caja.mduIrA = irA;
		// Abre una ubicación desde el código del sitio. Con mover en false no
		// cambia el zoom: solo saca el pin de su burbuja si hace falta y abre su
		// ventanita (como la lista de LocateAndFilter). Con true, como la lista.
		caja.mduMostrar = function ( id, mover ) {
			mostrar( Number( id ), !! mover );
		};
		caja.dispatchEvent( new CustomEvent( 'mdu:listo', { bubbles: true, detail: { mapa: mapa, zoomSeleccion: cfg.zoomSeleccion } } ) );

		/* ---------------------------------------------------------------- */

		var esperaPrimera; // Sin "= null": se declara antes de la primera llamada.

		function aplicarFiltros( porUsuario ) {
			estado.visibles = cfg.ubicaciones.filter( function ( u ) {
				return coincide( u.cats, estado.filtros.cats ) && coincide( u.tipos, estado.filtros.tipos );
			} );
			estado.pagina = 1;

			capa.clearLayers();
			estado.visibles.forEach( function ( u ) {
				capa.addLayer( marcadores[ u.id ] );
			} );

			encuadrar( porUsuario );
			pintarLista();

			// La primera ubicación empieza con su ventanita abierta (si así está en el mapa).
			if ( estado.visibles.length && cfg.abrirPrimera !== false ) {
				var primera = estado.visibles[ 0 ];
				// Se espera a que termine el encuadre para que la ventanita no lo mueva a medias.
				// Si se cambia el filtro antes, la espera anterior se cancela.
				clearTimeout( esperaPrimera );
				esperaPrimera = setTimeout( function () {
					abrirSinMover( marcadores[ primera.id ], cfg.vista === 'manual' && ! porUsuario );
				}, porUsuario ? 350 : 0 );
			} else if ( ! estado.visibles.length ) {
				estado.activa = null;
			}
		}

		// Con «Centro y zoom fijos» la ventanita inicial no debe correr el mapa.
		function abrirSinMover( m, quieto ) {
			var popup = m.getPopup();
			// Si el pin está dentro de una burbuja, no se abre: abrirlo obligaría a acercar el mapa.
			if ( agrupar && ! m._icon ) {
				return;
			}
			if ( quieto && popup ) {
				popup.options.autoPan = false;
				m.openPopup();
				popup.options.autoPan = true;
			} else {
				m.openPopup();
			}
		}

		function coincide( ids, filtro ) {
			return filtro === '' || ids.indexOf( Number( filtro ) ) !== -1;
		}

		function encuadrar( animar ) {
			var lista = estado.visibles;
			if ( cfg.vista === 'manual' && ! animar ) {
				mapa.setView( cfg.centro, cfg.zoom );
				return;
			}
			if ( ! lista.length ) {
				mapa.setView( cfg.centro, cfg.zoom );
				return;
			}
			if ( lista.length === 1 ) {
				mapa.setView( [ lista[ 0 ].lat, lista[ 0 ].lng ], cfg.zoomSeleccion, { animate: animar } );
				return;
			}
			mapa.fitBounds( capa.getBounds(), {
				padding: [ 48, 48 ],
				maxZoom: cfg.zoomSeleccion,
				animate: animar,
			} );
		}

		// Lleva el mapa a un punto sin saltos: si está cerca y al mismo zoom se
		// desliza; si no, vuela (se aleja, viaja y se acerca). Avisa al terminar.
		var alTerminar; // Sin "= null": irA se puede llamar antes de esta línea.
		function irA( destino, zoom, listo ) {
			if ( alTerminar ) {
				mapa.off( 'moveend', alTerminar );
				alTerminar = null;
			}
			var centro = mapa.getCenter();
			if ( mapa.getZoom() === zoom && mapa.latLngToContainerPoint( destino ).distanceTo( mapa.latLngToContainerPoint( centro ) ) < 2 ) {
				listo();
				return;
			}
			alTerminar = function () {
				alTerminar = null;
				listo();
			};
			mapa.once( 'moveend', alTerminar );
			if ( mapa.getZoom() === zoom && mapa.getBounds().pad( 0.5 ).contains( destino ) ) {
				mapa.panTo( destino, { animate: true, duration: 0.6 } );
			} else {
				mapa.flyTo( destino, zoom, { duration: 1.2 } );
			}
		}

		function mostrar( id, mover ) {
			var m = marcadores[ id ];
			if ( ! m ) {
				return;
			}
			estado.desdeLista = ! m.isPopupOpen();
			var abrir = function () {
				if ( agrupar ) {
					// Con burbujas: el pin tiene que haber salido de su burbuja.
					var sacar = function () {
						capa.zoomToShowLayer( m, function () {
							m.openPopup();
						} );
					};
					// Al terminar el vuelo las burbujas siguen animando su cambio de
					// zoom (~300 ms). Si se pide acercar en ese momento, los pines
					// se pierden y la ventanita no abre: esperar a que terminen.
					if ( capa._inZoomAnimation ) {
						capa.once( 'animationend', sacar );
					} else {
						sacar();
					}
				} else {
					m.openPopup();
				}
			};
			if ( ! mover ) {
				abrir();
				return;
			}
			// La ventanita anterior se cierra para que no empuje el mapa mientras viaja.
			mapa.closePopup();
			irA( m.getLatLng(), Math.max( mapa.getZoom(), cfg.zoomSeleccion ), abrir );
		}

		function marcarActiva( id, desdeMapa ) {
			estado.activa = id;
			Object.keys( marcadores ).forEach( function ( k ) {
				var el = marcadores[ k ].getElement();
				if ( el ) {
					el.classList.toggle( 'is-activo', Number( k ) === id );
				}
			} );
			if ( ! nodoLista ) {
				return;
			}
			// Si la ubicación está en otra página de la lista, ir a esa página.
			if ( cfg.porPagina > 0 ) {
				var indice = estado.visibles.findIndex( function ( u ) {
					return u.id === id;
				} );
				var pagina = indice === -1 ? estado.pagina : Math.floor( indice / cfg.porPagina ) + 1;
				if ( pagina !== estado.pagina ) {
					estado.pagina = pagina;
					pintarLista();
				}
			}
			nodoLista.querySelectorAll( '.mdu__item' ).forEach( function ( li ) {
				var es = Number( li.dataset.id ) === id;
				li.classList.toggle( 'is-activo', es );
				li.setAttribute( 'aria-current', es ? 'true' : 'false' );
				if ( es && desdeMapa ) {
					llevarALaVista( li );
				}
			} );
		}

		// Desplaza solo la lista, nunca la página.
		function llevarALaVista( li ) {
			var arriba = li.offsetTop - nodoLista.offsetTop;
			var abajo = arriba + li.offsetHeight;
			if ( arriba < nodoLista.scrollTop ) {
				nodoLista.scrollTop = arriba;
			} else if ( abajo > nodoLista.scrollTop + nodoLista.clientHeight ) {
				nodoLista.scrollTop = abajo - nodoLista.clientHeight;
			}
		}

		function pintarLista() {
			if ( ! nodoLista ) {
				return;
			}
			var total = estado.visibles.length;
			var porPagina = cfg.porPagina > 0 ? cfg.porPagina : total || 1;
			var paginas = Math.max( 1, Math.ceil( total / porPagina ) );
			estado.pagina = Math.min( estado.pagina, paginas );
			var desde = ( estado.pagina - 1 ) * porPagina;
			var pedazo = estado.visibles.slice( desde, desde + porPagina );

			if ( nodoResultados ) {
				nodoResultados.textContent =
					total === 0
						? cfg.textos.sinResultado
						: total === 1
						? cfg.textos.unResultado
						: cfg.textos.resultados.replace( '{n}', String( total ) );
			}

			nodoLista.innerHTML = '';
			pedazo.forEach( function ( u ) {
				var li = document.createElement( 'li' );
				li.className = 'mdu__item' + ( u.id === estado.activa ? ' is-activo' : '' );
				li.dataset.id = String( u.id );
				li.tabIndex = 0;
				li.setAttribute( 'aria-current', u.id === estado.activa ? 'true' : 'false' );
				li.innerHTML = u.lista; // Viene escapado del servidor.
				nodoLista.appendChild( li );
			} );

			pintarPaginas( paginas );
		}

		function pintarPaginas( paginas ) {
			if ( ! nodoPaginas ) {
				return;
			}
			nodoPaginas.innerHTML = '';
			if ( paginas <= 1 ) {
				nodoPaginas.hidden = true;
				return;
			}
			nodoPaginas.hidden = false;

			var actual = estado.pagina;
			nodoPaginas.appendChild( botonPagina( actual - 1, '‹', 'Página anterior', actual === 1 ) );

			numerosVisibles( actual, paginas ).forEach( function ( n ) {
				if ( n === '…' ) {
					var s = document.createElement( 'span' );
					s.className = 'mdu__puntos';
					s.textContent = '…';
					nodoPaginas.appendChild( s );
				} else {
					var b = botonPagina( n, String( n ), 'Página ' + n, false );
					if ( n === actual ) {
						b.classList.add( 'is-activo' );
						b.setAttribute( 'aria-current', 'page' );
					}
					nodoPaginas.appendChild( b );
				}
			} );

			nodoPaginas.appendChild( botonPagina( actual + 1, '›', 'Página siguiente', actual === paginas ) );
		}

		function botonPagina( n, texto, etiqueta, apagado ) {
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.className = 'mdu__pagina';
			b.dataset.pagina = String( n );
			b.textContent = texto;
			b.setAttribute( 'aria-label', etiqueta );
			b.disabled = apagado;
			return b;
		}
	}

	// 1 … 4 5 6 … 12
	function numerosVisibles( actual, total ) {
		if ( total <= 7 ) {
			return Array.from( { length: total }, function ( _, i ) {
				return i + 1;
			} );
		}
		var lista = [ 1 ];
		var desde = Math.max( 2, actual - 1 );
		var hasta = Math.min( total - 1, actual + 1 );
		if ( desde > 2 ) {
			lista.push( '…' );
		}
		for ( var i = desde; i <= hasta; i++ ) {
			lista.push( i );
		}
		if ( hasta < total - 1 ) {
			lista.push( '…' );
		}
		lista.push( total );
		return lista;
	}

	function crearIcono( pin ) {
		var alto = pin.tamano;
		var ancho = Math.round( alto * ANCHO_PIN );
		var centro = pin.icono
			? '<img class="mdu-pin__icono" src="' + pin.icono.replace( /["<>]/g, encodeURIComponent ) + '" alt="">'
			: '<span class="mdu-pin__circulo"></span>';

		return L.divIcon( {
			className: 'mdu-pin',
			html:
				'<svg class="mdu-pin__forma" viewBox="0 0 32 44" aria-hidden="true" focusable="false">' +
				'<path d="M16 1C7.7 1 1 7.6 1 15.8 1 27 16 43 16 43s15-16 15-27.2C31 7.6 24.3 1 16 1z"/></svg>' +
				centro,
			iconSize: [ ancho, alto ],
			iconAnchor: [ ancho / 2, alto ],
			popupAnchor: [ 0, -alto + 4 ],
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			iniciarTodos();
		} );
	} else {
		iniciarTodos();
	}

	// Editor de Elementor: el widget se vuelve a pintar sin recargar la página.
	function engancharElementor() {
		if ( ! window.elementorFrontend || ! window.elementorFrontend.hooks ) {
			return false;
		}
		window.elementorFrontend.hooks.addAction( 'frontend/element_ready/global', function ( $elemento ) {
			var nodo = $elemento && $elemento[ 0 ] ? $elemento[ 0 ] : null;
			if ( nodo ) {
				iniciarTodos( nodo );
			}
		} );
		return true;
	}
	if ( ! engancharElementor() ) {
		window.addEventListener( 'elementor/frontend/init', engancharElementor );
	}
} )();
