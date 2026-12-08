/**
 * Mapa de Ubicaciones — modo «Plantilla del sitio».
 *
 * Arma el mapa, la lista, la paginación y los filtros con el mismo HTML y el
 * mismo comportamiento que tenían los mapas migrados, para que el CSS y el JS
 * propios de cada sitio sigan funcionando igual. Por eso hay detalles que
 * parecen raros (la lista se vuelve a pintar en cada zoom, la clase «focus»,
 * el texto «Results Found»): son a propósito. No «arreglarlos» sin comparar
 * contra un sitio migrado.
 *
 * Los datos los deja el servidor en window.mduPlantillaMapas (JSON junto al
 * script), con el HTML de cada renglón y de cada ventanita ya escapado. No
 * hay AJAX.
 */
( function () {
	'use strict';

	function cada( lista, fn ) {
		Array.prototype.forEach.call( lista, fn );
	}

	function iniciarTodos() {
		if ( typeof L === 'undefined' ) {
			return;
		}
		( window.mduPlantillaMapas || [] ).forEach( function ( cfg ) {
			var caja = cfg && document.getElementById( 'map-container-' + cfg.id );
			// Si el mismo mapa trae sus datos más de una vez, arranca una sola.
			// (Marca en el objeto, no en el HTML, para no cambiar el HTML.)
			if ( caja && ! caja.mduListo ) {
				caja.mduListo = true;
				new MapaPlantilla( cfg );
			}
		} );
	}

	function MapaPlantilla( cfg ) {
		this.cfg = cfg;
		this.id = cfg.id;
		this.markers = [];
		this.filtrados = [];
		this.visibles = [];
		this.crearMapa();
		this.crearPines();
		this.pintarMapa( this.markers );
		this.actualizarLista( 0 );
		this.registrarFiltros();
		this.terminarCarga();
	}

	MapaPlantilla.prototype.crearMapa = function () {
		var self = this;
		var cfg = this.cfg;
		var contenedor = 'map-container-' + this.id;

		this.map = L.map( contenedor, {
			center: L.latLng( cfg.centro[ 0 ], cfg.centro[ 1 ] ),
			maxZoom: cfg.zoomMax,
			minZoom: cfg.zoomMin,
			scrollWheelZoom: !! cfg.rueda,
			worldCopyJump: true,
		} );

		// Al mover o hacer zoom, la lista se vuelve a pintar.
		this.map.on( 'dragend', function () {
			self.calcularVisibles();
			self.actualizarLista();
		} );
		this.map.on( 'zoomend', function () {
			self.calcularVisibles();
			self.actualizarLista();
		} );

		// Al abrir una ventanita, el mapa se corre para que se vea entera.
		this.map.on( 'popupopen', function ( e ) {
			var px = self.map.project( e.popup._latlng );
			px.y -= ( e.popup._container.clientHeight * 65 ) / 100;
			self.map.panTo( self.map.unproject( px ), { animate: true } );
		} );

		L.tileLayer( 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
			attribution: 'OpenStreetMap',
		} ).addTo( this.map );

		this.grupo = L.markerClusterGroup( { chunkedLoading: true } );
		this.map.setView( [ cfg.centro[ 0 ], cfg.centro[ 1 ] ], cfg.zoom );

		if ( ! cfg.atribucion ) {
			var atribucion = this.map.getContainer().querySelector( '.leaflet-control-attribution' );
			if ( atribucion ) {
				atribucion.style.display = 'none';
			}
		}
	};

	MapaPlantilla.prototype.icono = function ( pin ) {
		if ( ! pin ) {
			return null;
		}
		if ( 'icono' === pin.tipo && L.AwesomeMarkers ) {
			return L.AwesomeMarkers.icon( {
				prefix: 'ion',
				icon: pin.simbolo,
				iconColor: pin.color_simbolo,
				markerColor: pin.color,
			} );
		}
		if ( 'imagen' === pin.tipo ) {
			var opciones = {
				iconUrl: pin.url,
				iconRetinaUrl: '',
				iconSize: [ pin.ancho, pin.alto ],
				iconAnchor: [ pin.ancho / 2, pin.alto ],
				popupAnchor: [ 0, 0 - pin.alto - 5 ],
			};
			if ( pin.sombra ) {
				opciones.shadowUrl = pin.sombra;
				opciones.shadowRetinaUrl = '';
				opciones.shadowSize = [ pin.sombra_ancho, pin.sombra_alto ];
				opciones.shadowAnchor = [ pin.ancho / 2 - 10, pin.alto ];
			}
			return L.icon( opciones );
		}
		return null;
	};

	MapaPlantilla.prototype.crearPines = function () {
		var self = this;
		var porDefecto = this.icono( this.cfg.pin );

		this.cfg.puntos.forEach( function ( p ) {
			var icono = ( p.pin && self.icono( p.pin ) ) || porDefecto;
			var marker = L.marker( [ p.lat, p.lng ], icono ? { icon: icono } : {} );
			marker.id = p.id;
			marker.datos = p;

			var popup = new L.Popup( { autoPan: false, maxHeight: 0, className: self.cfg.clasePopup } );
			popup.setContent( p.popup );
			marker.bindPopup( popup );

			// Clic en el pin: marca su renglón en la lista.
			marker.on( 'click', function ( e ) {
				var renglon = document.getElementById( 'NavMarker-' + e.target.id );
				if ( ! renglon || ! renglon.innerHTML ) {
					return;
				}
				cada( document.querySelectorAll( "div[id^='NavMarker-']" ), function ( n ) {
					n.classList.remove( 'focus' );
				} );
				renglon.classList.add( 'focus' );
			} );

			self.markers.push( marker );
			self.filtrados.push( marker );
		} );
	};

	MapaPlantilla.prototype.pintarMapa = function ( lista ) {
		this.grupo.clearLayers();
		this.grupo.addLayers( lista );
		this.map.addLayer( this.grupo );
		this.calcularVisibles();
	};

	MapaPlantilla.prototype.calcularVisibles = function () {
		if ( ! this.cfg.soloVisibles ) {
			this.visibles = this.filtrados;
			return;
		}
		var limites = this.map.getBounds();
		this.visibles = this.filtrados.filter( function ( m ) {
			return limites.contains( m.getLatLng() );
		} );
	};

	MapaPlantilla.prototype.renglon = function ( m ) {
		var div = document.createElement( 'div' );
		div.setAttribute( 'name', 'NavMarker-' + m.id );
		div.id = 'NavMarker-' + m.id;
		div.className = 'map-nav-item';
		div.setAttribute( 'data-latlng', m.datos.lat + ',' + m.datos.lng );
		div.setAttribute( 'data-marker-id', m.id );
		var envoltura = document.createElement( 'div' );
		envoltura.className = 'map-nav-item-wrapper';
		// HTML armado y escapado en el servidor.
		envoltura.innerHTML = m.datos.lista;
		div.appendChild( envoltura );
		return div;
	};

	MapaPlantilla.prototype.actualizarLista = function ( pagina ) {
		var self = this;
		var lista = document.getElementById( 'map-nav-' + this.id );
		var paginas = document.getElementById( 'map-nav-pagination-' + this.id );
		var resultados = document.getElementById( 'results-found-' + this.id );
		var porPagina = this.cfg.porPagina;
		var total = this.visibles.length;

		if ( resultados ) {
			resultados.textContent = String( this.cfg.resultados ).replace( '{n}', total );
		}
		if ( paginas ) {
			paginas.innerHTML = '';
		}
		if ( ! lista ) {
			return;
		}
		lista.innerHTML = '';
		lista.style.display = 'none';

		if ( paginas && total > porPagina && window.tui && window.tui.Pagination ) {
			var idPagina = 'locate-anything-page-nav-' + this.id;
			var paginacion = new window.tui.Pagination( paginas, {
				usageStatistics: false, // sin el aviso a Google Analytics que trae por defecto
				totalItems: total,
				itemsPerPage: porPagina,
				visiblePages: 5,
				centerAlign: true,
				template: {
					page: '<a href="#" class="tui-page-btn ' + idPagina + '" data-page="{{page}}">{{page}}</a>',
					currentPage: '<strong class="tui-page-btn tui-is-selected ' + idPagina + '" data-page="{{page}}">{{page}}</strong>',
					moveButton: '<a href="#" class="tui-page-btn tui-{{type}} custom-class-{{type}}"><span class="tui-ico-{{type}}">{{type}}</span></a>',
					disabledMoveButton: '<span class="tui-page-btn tui-is-disabled tui-{{type}} custom-class-{{type}}"><span class="tui-ico-{{type}}">{{type}}</span></span>',
					moreButton: '<a href="#" class="tui-page-btn tui-{{type}}-is-ellip custom-class-{{type}}"><span class="tui-ico-ellip">...</span></a>',
				},
			} );
			window[ 'map_nav_pagination-' + this.id ] = paginacion;
			paginacion.on( 'beforeMove', function ( e ) {
				if ( e.page ) {
					self.actualizarLista( parseInt( e.page - 1, 10 ) );
				}
			} );
		}

		// Sin página indicada (zoom, arrastre, filtro) vuelve a la primera.
		var desde = ( parseInt( pagina, 10 ) || 0 ) * porPagina;
		this.visibles.slice( desde, desde + porPagina ).forEach( function ( m ) {
			lista.appendChild( self.renglon( m ) );
		} );
		lista.style.display = '';

		var evento = 'click' === this.cfg.eventoLista ? 'click' : 'mouseenter';
		cada( lista.querySelectorAll( "div[id^='NavMarker-']" ), function ( n ) {
			n.addEventListener( evento, function ( e ) {
				self.centrarYAbrir( e );
			} );
		} );
	};

	MapaPlantilla.prototype.centrarYAbrir = function ( e ) {
		var lista = document.getElementById( 'map-nav-' + this.id );
		var renglon = e.target.closest ? e.target.closest( "div[id^='NavMarker-']" ) : null;
		if ( ! renglon || ! lista || ! lista.contains( renglon ) ) {
			return;
		}
		var id = renglon.getAttribute( 'data-marker-id' );
		var marker = this.markers.filter( function ( m ) {
			return String( m.id ) === String( id );
		} )[ 0 ];
		if ( ! marker ) {
			return;
		}
		try {
			this.grupo.zoomToShowLayer( marker, function () {
				marker.openPopup();
				// La lista pudo volver a pintarse con el zoom: se busca de nuevo.
				cada( lista.querySelectorAll( "div[id^='NavMarker-']" ), function ( n ) {
					n.classList.remove( 'focus' );
				} );
				var nuevo = document.getElementById( 'NavMarker-' + marker.id );
				if ( nuevo && lista.contains( nuevo ) ) {
					nuevo.classList.add( 'focus' );
				}
			} );
		} catch ( err ) {
			// Igual que antes: si el pin no se puede mostrar, no pasa nada.
		}
	};

	/* ---------------- Filtros ---------------- */

	MapaPlantilla.prototype.registrarFiltros = function () {
		var self = this;
		var form = document.getElementById( 'map-filters-' + this.id );
		if ( ! form || ! this.cfg.filtros.length ) {
			return;
		}
		this.cfg.filtros.forEach( function ( f ) {
			var nodo = form.querySelector( '.' + CSS.escape( f.nombre ) );
			if ( ! nodo ) {
				return;
			}
			if ( 'SELECT' === nodo.tagName ) {
				nodo.addEventListener( 'change', function () {
					self.aplicarFiltros();
				} );
			} else {
				cada( form.querySelectorAll( "input[name='" + f.nombre + "[]']" ), function ( input ) {
					input.addEventListener( 'click', function () {
						self.aplicarFiltros();
					} );
				} );
			}
		} );
		var reiniciar = document.getElementById( 'reset-filters' );
		if ( reiniciar ) {
			reiniciar.addEventListener( 'click', function () {
				cada( form.querySelectorAll( 'input' ), function ( i ) {
					i.checked = false;
				} );
				cada( form.querySelectorAll( 'select' ), function ( s ) {
					s.selectedIndex = -1;
					s.value = '';
				} );
				self.aplicarFiltros();
			} );
		}
	};

	MapaPlantilla.prototype.valorFiltro = function ( form, f ) {
		var nodo = form.querySelector( '.' + CSS.escape( f.nombre ) );
		if ( ! nodo ) {
			return null;
		}
		if ( 'SELECT' === nodo.tagName ) {
			var valores = Array.prototype.filter.call( nodo.options, function ( o ) {
				return o.selected && '' !== o.value;
			} ).map( function ( o ) {
				return o.value;
			} );
			return { tipo: nodo.multiple ? 'todos' : 'uno', valores: valores };
		}
		var marcados = Array.prototype.filter.call( form.querySelectorAll( "input[name='" + f.nombre + "[]']" ), function ( i ) {
			return i.checked;
		} ).map( function ( i ) {
			return i.value;
		} );
		return { tipo: 'checkbox' === nodo.type ? 'alguno' : 'uno', valores: marcados, casilla: true };
	};

	MapaPlantilla.prototype.aplicarFiltros = function () {
		var self = this;
		var form = document.getElementById( 'map-filters-' + this.id );
		setTimeout( function () {
			var lista = self.markers.slice();
			// Primero casillas y opciones, después listas: como antes.
			var orden = self.cfg.filtros.map( function ( f ) {
				return { f: f, v: self.valorFiltro( form, f ) };
			} );
			orden.sort( function ( a, b ) {
				return ( b.v && b.v.casilla ? 1 : 0 ) - ( a.v && a.v.casilla ? 1 : 0 );
			} );
			orden.forEach( function ( o ) {
				if ( ! o.v || ! o.v.valores.length ) {
					return;
				}
				lista = lista.filter( function ( m ) {
					var propios = ( m.datos[ o.f.tax ] || [] ).map( String );
					var hallados = o.v.valores.filter( function ( v ) {
						return propios.indexOf( v ) !== -1;
					} ).length;
					if ( 'alguno' === o.v.tipo ) {
						return hallados > 0;
					}
					return hallados >= o.v.valores.length;
				} );
			} );
			self.filtrados = lista;
			self.pintarMapa( lista );
			self.actualizarLista();
		}, 400 );
	};

	MapaPlantilla.prototype.terminarCarga = function () {
		var envoltura = document.querySelector( '#map-container-' + this.id + ' #progress-wrapper' );
		if ( envoltura ) {
			envoltura.style.display = 'none';
		}
	};

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', iniciarTodos );
	} else {
		iniciarTodos();
	}
} )();
