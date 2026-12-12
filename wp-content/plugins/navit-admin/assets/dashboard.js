/* Navit — Dashboard de ventas y utilidades (Chart.js + ExcelJS) */
( function () {
	'use strict';
	var D = window.NAVIT_DASH;
	if ( ! D || ! window.Chart ) {
		return;
	}
	var datos = D.datos, ant = D.anterior, per = D.periodo;
	var root = document.getElementById( 'nvd' );

	/* ---------------- Formato ---------------- */
	var fMoney = new Intl.NumberFormat( 'es-MX', { style: 'currency', currency: 'MXN', minimumFractionDigits: 2 } );
	var fMoney0 = new Intl.NumberFormat( 'es-MX', { style: 'currency', currency: 'MXN', maximumFractionDigits: 0 } );
	var fInt = new Intl.NumberFormat( 'es-MX', { maximumFractionDigits: 0 } );
	var fPts = new Intl.NumberFormat( 'es-MX', { minimumFractionDigits: 1, maximumFractionDigits: 1 } );
	var fPct = new Intl.NumberFormat( 'es-MX', { style: 'percent', minimumFractionDigits: 1, maximumFractionDigits: 1 } );
	function money( v ) { return fMoney.format( v || 0 ); }
	function pct( v ) { return v === null || isNaN( v ) ? '—' : fPct.format( v ); }
	function margen( r ) { return r.ventas > 0 ? r.util / r.ventas : null; }
	function esc( s ) {
		return String( s == null ? '' : s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}
	function css( name ) { return getComputedStyle( root ).getPropertyValue( name ).trim(); }
	var C = {
		navy: css( '--navy' ) || '#0E1D4F', gold: css( '--gold' ) || '#F5C542',
		util: css( '--s-util' ) || '#2B4C9B', costo: css( '--s-costo' ) || '#C9D1E6',
		s2: css( '--s-2' ) || '#D9A21B', s3: css( '--s-3' ) || '#1E9E8A',
		ink: css( '--ink' ) || '#1A2340', ink2: css( '--ink-2' ) || '#5B6584', line: css( '--line' ) || '#E3E7F0'
	};
	// El color sigue al canal, no a su posición.
	var COLOR_CANAL = { 'Tienda en línea': C.util, 'Venta rápida': C.s2, 'Mostrador': C.s3 };
	var GRAN = { hora: 'Hora', dia: 'Día', mes: 'Mes' }[ per.gran ] || 'Periodo';

	/* ---------------- KPIs ---------------- */
	function delta( act, prev, invert ) {
		if ( ! prev ) {
			return act ? '<span>Sin ventas en ' + esc( per.cmp ) + '</span>' : '<span>&nbsp;</span>';
		}
		var d = ( act - prev ) / Math.abs( prev );
		var up = d >= 0, good = invert ? ! up : up;
		return '<span class="' + ( good ? 'up' : 'down' ) + '"><b>' + ( up ? '▲' : '▼' ) + ' ' + fPct.format( Math.abs( d ) ) + '</b></span><span>vs ' + esc( per.cmp ) + '</span>';
	}
	function deltaPts( act, prev ) {
		if ( act === null || prev === null ) {
			return '<span>&nbsp;</span>';
		}
		var d = ( act - prev ) * 100, up = d >= 0;
		return '<span class="' + ( up ? 'up' : 'down' ) + '"><b>' + ( up ? '▲' : '▼' ) + ' ' + fPts.format( Math.abs( d ) ) + ' pts</b></span><span>vs ' + esc( per.cmp ) + '</span>';
	}
	var T = datos.tot, P = ant;
	var ticket = T.pedidos ? T.ventas / T.pedidos : 0, ticketP = P.pedidos ? P.ventas / P.pedidos : 0;
	var KPIS = [
		{ l: 'Ventas', v: money( T.ventas ), d: delta( T.ventas, P.ventas ), hero: true, raw: T.ventas, prev: P.ventas, t: 'money' },
		( function () {
			var n = T.util_neta !== undefined ? T.util_neta : T.util, np = P.util_neta !== undefined ? P.util_neta : P.util;
			var d = delta( n, np );
			if ( T.merma > 0 ) { d += '<span>Ya descuenta ' + money( T.merma ) + ' de mermas</span>'; }
			return { l: T.merma > 0 ? 'Utilidad neta' : 'Utilidad', v: money( n ), d: d, hero: true, raw: n, prev: np, t: 'money' };
		}() ),
		{ l: 'Margen de utilidad', v: pct( margen( T ) ), d: deltaPts( margen( T ), margen( P ) ), raw: margen( T ), prev: margen( P ), t: 'pct' },
		{ l: 'Costo de lo vendido', v: money( T.costo ), d: delta( T.costo, P.costo, true ), raw: T.costo, prev: P.costo, t: 'money' },
		{ l: 'Pedidos', v: fInt.format( T.pedidos ), d: delta( T.pedidos, P.pedidos ), raw: T.pedidos, prev: P.pedidos, t: 'int' },
		{ l: 'Piezas vendidas', v: fInt.format( T.piezas ), d: delta( T.piezas, P.piezas ), raw: T.piezas, prev: P.piezas, t: 'int' },
		{ l: 'Ticket promedio', v: money( ticket ), d: delta( ticket, ticketP ), raw: ticket, prev: ticketP, t: 'money' },
		{ l: 'Inventario a costo (hoy)', v: money( D.inventario.costo ), d: '<span>' + fInt.format( D.inventario.piezas ) + ' piezas · ' + money( D.inventario.venta ) + ' a precio de venta</span>', raw: D.inventario.costo, prev: null, t: 'money' }
	];
	document.getElementById( 'nvd-kpis' ).innerHTML = KPIS.map( function ( k ) {
		return '<div class="nvd-kpi' + ( k.hero ? ' is-hero' : '' ) + '"><div class="k-l">' + esc( k.l ) + '</div><div class="k-v">' + k.v + '</div><div class="k-d">' + k.d + '</div></div>';
	} ).join( '' );
	var note = document.getElementById( 'nvd-note' );
	if ( datos.sin_costo > 0 ) {
		note.className = 'nvd-note warn';
		note.textContent = '⚠ ' + datos.sin_costo + ' pieza(s) vendida(s) en este periodo no tienen costo registrado; su utilidad aparece como el 100 % de la venta.';
	}
	var notas = [];
	if ( T.merma > 0 ) {
		notas.push( 'Mermas y faltantes del periodo: ' + fInt.format( T.merma_pzas ) + ' pieza(s), ' + money( T.merma ) + ' a costo. Utilidad antes de mermas: ' + money( T.util ) + '. Las gráficas y tablas muestran la utilidad de lo vendido, sin mermas.' );
	} else if ( per.canal && per.canal !== 'Todos los canales' ) {
		notas.push( 'Las mermas de inventario no son de un canal; se restan solo al ver Todos los canales.' );
	}
	if ( notas.length ) {
		note.textContent = ( note.textContent ? note.textContent + ' ' : '' ) + notas.join( ' ' );
		if ( ! note.className || note.className === 'nvd-note' ) { note.className = 'nvd-note'; }
	}

	/* ---------------- Gráficas ---------------- */
	Chart.defaults.font.family = getComputedStyle( root ).fontFamily;
	Chart.defaults.font.size = 12;
	Chart.defaults.color = C.ink2;
	Chart.defaults.devicePixelRatio = Math.max( 2, window.devicePixelRatio || 1 );
	Chart.defaults.plugins.tooltip.backgroundColor = C.navy;
	Chart.defaults.plugins.tooltip.padding = 10;
	Chart.defaults.plugins.tooltip.cornerRadius = 8;
	Chart.defaults.plugins.tooltip.titleFont = { weight: '700' };
	Chart.defaults.plugins.legend.labels.usePointStyle = true;
	Chart.defaults.plugins.legend.labels.pointStyle = 'rectRounded';

	// Fondo blanco (para PNG y Excel) y etiquetas de valor al final de barras horizontales.
	var fondo = {
		id: 'nvdFondo',
		beforeDraw: function ( ch ) {
			var c = ch.ctx;
			c.save();
			c.globalCompositeOperation = 'destination-over';
			c.fillStyle = '#ffffff';
			c.fillRect( 0, 0, ch.width, ch.height );
			c.restore();
		}
	};
	var etiquetas = {
		id: 'nvdEtiquetas',
		afterDatasetsDraw: function ( ch, args, opts ) {
			if ( ! opts || ! opts.on ) {
				return;
			}
			var c = ch.ctx;
			c.save();
			c.font = '600 11px ' + Chart.defaults.font.family;
			c.fillStyle = C.ink;
			c.textBaseline = 'middle';
			ch.getDatasetMeta( 0 ).data.forEach( function ( bar, i ) {
				var v = ch.data.datasets[ 0 ].data[ i ];
				c.fillText( fMoney0.format( v ), bar.x + 6, bar.y );
			} );
			c.restore();
		}
	};
	Chart.register( fondo, etiquetas );

	var ejeMoney = { grid: { color: C.line, drawTicks: false }, border: { display: false }, ticks: { padding: 6, callback: function ( v ) { return fMoney0.format( v ); } } };
	var charts = {};
	var sinVentas = ! T.pedidos;

	function vacio( id ) {
		var box = document.getElementById( id ).parentNode;
		var e = document.createElement( 'div' );
		e.className = 'nvd-empty';
		e.textContent = 'Sin ventas en este periodo';
		box.appendChild( e );
	}
	function corto( s, n ) { return s.length > n ? s.slice( 0, n - 1 ) + '…' : s; }

	// 1. Ventas = costo + utilidad, por hora/día/mes.
	( function () {
		var s = datos.serie;
		charts.tiempo = new Chart( document.getElementById( 'nvd-c-tiempo' ), {
			type: 'bar',
			data: {
				labels: s.map( function ( r ) { return r.etq; } ),
				datasets: [
					{ label: 'Utilidad', data: s.map( function ( r ) { return r.util; } ), backgroundColor: C.util, stack: 'v', borderRadius: 0, maxBarThickness: 36 },
					{ label: 'Costo', data: s.map( function ( r ) { return r.costo; } ), backgroundColor: C.costo, stack: 'v', borderColor: '#fff', borderWidth: { top: 0, bottom: 2, left: 0, right: 0 }, borderSkipped: false, borderRadius: { topLeft: 4, topRight: 4 }, maxBarThickness: 36 }
				]
			},
			options: {
				maintainAspectRatio: false,
				interaction: { mode: 'index', intersect: false },
				scales: {
					x: { stacked: true, grid: { display: false }, border: { color: C.line }, ticks: { maxRotation: 0, autoSkipPadding: 10 } },
					y: Object.assign( { stacked: true, beginAtZero: true }, ejeMoney )
				},
				plugins: {
					legend: { position: 'top', align: 'end' },
					tooltip: {
						callbacks: {
							label: function ( c ) { return ' ' + c.dataset.label + ': ' + money( c.raw ); },
							footer: function ( items ) {
								var r = s[ items[ 0 ].dataIndex ];
								return 'Ventas: ' + money( r.ventas ) + '\nMargen: ' + pct( margen( r ) ) + '\nPedidos: ' + r.pedidos;
							}
						}
					}
				}
			}
		} );
		if ( sinVentas ) { vacio( 'nvd-c-tiempo' ); }
	}() );

	function barrasH( id, filas, color, valor, extra ) {
		var ch = new Chart( document.getElementById( id ), {
			type: 'bar',
			data: {
				labels: filas.map( function ( r ) { return corto( r.nombre, 28 ); } ),
				datasets: [ {
					label: 'Valor',
					data: filas.map( valor ),
					backgroundColor: typeof color === 'function' ? filas.map( color ) : color,
					borderRadius: 4, borderSkipped: 'start', maxBarThickness: 22
				} ]
			},
			options: {
				indexAxis: 'y',
				maintainAspectRatio: false,
				layout: { padding: { right: 70 } },
				scales: {
					x: Object.assign( { beginAtZero: true }, ejeMoney ),
					y: { grid: { display: false }, border: { color: C.line }, ticks: { color: C.ink } }
				},
				plugins: {
					legend: { display: false },
					nvdEtiquetas: { on: true },
					tooltip: {
						callbacks: {
							title: function ( items ) { return filas[ items[ 0 ].dataIndex ].nombre; },
							label: function ( c ) { return extra( filas[ c.dataIndex ] ); }
						}
					}
				}
			}
		} );
		if ( ! filas.length ) { vacio( id ); }
		return ch;
	}

	// 2. Top 10 productos por utilidad.
	var top = datos.productos.slice( 0, 10 );
	charts.productos = barrasH( 'nvd-c-productos', top, C.util, function ( r ) { return Math.round( r.util * 100 ) / 100; }, function ( r ) {
		return [ 'Utilidad: ' + money( r.util ), 'Ventas: ' + money( r.ventas ), 'Piezas: ' + fInt.format( r.piezas ), 'Margen: ' + pct( margen( r ) ) ];
	} );

	// 3. Ventas por canal.
	charts.canales = barrasH( 'nvd-c-canales', datos.canales, function ( r ) { return COLOR_CANAL[ r.nombre ] || C.util; }, function ( r ) { return Math.round( r.ventas * 100 ) / 100; }, function ( r ) {
		return [ 'Ventas: ' + money( r.ventas ), 'Utilidad: ' + money( r.util ), 'Pedidos: ' + fInt.format( r.pedidos ), 'Participación: ' + pct( T.ventas ? r.ventas / T.ventas : null ) ];
	} );
	if ( sinVentas ) { vacio( 'nvd-c-canales' ); }

	// 4. Ventas por categoría.
	charts.cats = barrasH( 'nvd-c-cats', datos.cats.slice( 0, 8 ), C.util, function ( r ) { return Math.round( r.ventas * 100 ) / 100; }, function ( r ) {
		return [ 'Ventas: ' + money( r.ventas ), 'Utilidad: ' + money( r.util ), 'Piezas: ' + fInt.format( r.piezas ), 'Margen: ' + pct( margen( r ) ) ];
	} );

	// 5. Margen por periodo (solo donde hubo ventas).
	( function () {
		var s = datos.serie;
		charts.margen = new Chart( document.getElementById( 'nvd-c-margen' ), {
			type: 'line',
			data: {
				labels: s.map( function ( r ) { return r.etq; } ),
				datasets: [ {
					label: 'Margen',
					data: s.map( function ( r ) { var m = margen( r ); return m === null ? null : Math.round( m * 1000 ) / 10; } ),
					borderColor: C.util, backgroundColor: C.util, borderWidth: 2, pointRadius: 4, pointHoverRadius: 6,
					pointBorderColor: '#fff', pointBorderWidth: 2, spanGaps: true, tension: 0.25
				} ]
			},
			options: {
				maintainAspectRatio: false,
				interaction: { mode: 'index', intersect: false },
				scales: {
					x: { grid: { display: false }, border: { color: C.line }, ticks: { maxRotation: 0, autoSkipPadding: 10 } },
					y: { beginAtZero: true, suggestedMax: 100, grid: { color: C.line, drawTicks: false }, border: { display: false }, ticks: { padding: 6, callback: function ( v ) { return v + ' %'; } } }
				},
				plugins: {
					legend: { display: false },
					tooltip: { callbacks: { label: function ( c ) { var r = s[ c.dataIndex ]; return [ ' Margen: ' + pct( margen( r ) ), ' Utilidad: ' + money( r.util ), ' Ventas: ' + money( r.ventas ) ]; } } }
				}
			}
		} );
		if ( sinVentas ) { vacio( 'nvd-c-margen' ); }
	}() );

	/* ---------------- Tablas ---------------- */
	function lnk( r ) { return '<a href="' + esc( r.url ) + '">#' + esc( r.numero ) + '</a>'; }
	function chip( r ) { return '<span class="chip"><i style="background:' + ( COLOR_CANAL[ r.canal || r.nombre ] || C.util ) + '"></i>' + esc( r.canal || r.nombre ) + '</span>'; }
	var M = { k: 'margen', h: 'Margen', t: 'pct', get: margen };
	var TABLAS = {
		productos: {
			titulo: 'Utilidad por producto', hoja: 'Por producto', rows: datos.productos, total: true,
			cols: [
				{ k: 'nombre', h: 'Producto', t: 'text', wrap: true, w: 42 }, { k: 'sku', h: 'SKU', t: 'text', w: 18 }, { k: 'cat', h: 'Categoría', t: 'text', w: 18 },
				{ k: 'piezas', h: 'Piezas', t: 'int' }, { k: 'ventas', h: 'Ventas', t: 'money' }, { k: 'costo', h: 'Costo', t: 'money' },
				{ k: 'util', h: 'Utilidad', t: 'money', strong: true }, M
			]
		},
		serie: {
			titulo: 'Detalle por ' + GRAN.toLowerCase(), hoja: 'Por ' + GRAN.toLowerCase(), total: true,
			rows: datos.serie.filter( function ( r ) { return per.gran === 'hora' ? r.pedidos > 0 : ! r.fut; } ),
			cols: [
				{ k: 'etq', h: GRAN, t: 'text', w: 16, sortKey: 'k' }, { k: 'pedidos', h: 'Pedidos', t: 'int' }, { k: 'piezas', h: 'Piezas', t: 'int' },
				{ k: 'ventas', h: 'Ventas', t: 'money' }, { k: 'costo', h: 'Costo', t: 'money' }, { k: 'util', h: 'Utilidad', t: 'money', strong: true }, M
			]
		},
		canales: {
			titulo: 'Ventas por canal', hoja: 'Por canal', rows: datos.canales, total: true,
			cols: [
				{ k: 'nombre', h: 'Canal', t: 'text', html: chip, w: 18 }, { k: 'pedidos', h: 'Pedidos', t: 'int' }, { k: 'ventas', h: 'Ventas', t: 'money' },
				{ k: 'util', h: 'Utilidad', t: 'money', strong: true }, M,
				{ k: 'part', h: '% de ventas', t: 'pct', get: function ( r ) { return T.ventas ? r.ventas / T.ventas : null; } }
			]
		},
		cats: {
			titulo: 'Ventas por categoría', hoja: 'Por categoría', rows: datos.cats, total: true,
			cols: [
				{ k: 'nombre', h: 'Categoría', t: 'text', w: 22 }, { k: 'piezas', h: 'Piezas', t: 'int' }, { k: 'ventas', h: 'Ventas', t: 'money' },
				{ k: 'util', h: 'Utilidad', t: 'money', strong: true }, M
			]
		},
		pedidos: {
			titulo: 'Pedidos del periodo', hoja: 'Pedidos', rows: datos.pedidos, total: true,
			cols: [
				{ k: 'numero', h: 'Pedido', t: 'text', html: lnk, w: 10 }, { k: 'fecha', h: 'Fecha', t: 'text', w: 17 }, { k: 'canal', h: 'Canal', t: 'text', html: chip, w: 16 },
				{ k: 'cliente', h: 'Cliente', t: 'text', w: 26 }, { k: 'estado', h: 'Estado', t: 'text', w: 13 }, { k: 'piezas', h: 'Piezas', t: 'int' },
				{ k: 'ventas', h: 'Total', t: 'money' }, { k: 'costo', h: 'Costo', t: 'money' }, { k: 'util', h: 'Utilidad', t: 'money', strong: true }
			]
		}
	};
	function val( c, r ) { return c.get ? c.get( r ) : r[ c.k ]; }
	function sumas( tb, rows ) {
		var s = { ventas: 0, util: 0 };
		tb.cols.forEach( function ( c ) {
			if ( c.t === 'int' || c.t === 'money' ) {
				s[ c.k ] = rows.reduce( function ( a, r ) { return a + ( +r[ c.k ] || 0 ); }, 0 );
			}
		} );
		return s;
	}
	function celda( c, v ) {
		if ( c.t === 'money' ) { return money( v ); }
		if ( c.t === 'int' ) { return fInt.format( v || 0 ); }
		if ( c.t === 'pct' ) { return pct( v ); }
		return esc( v );
	}

	/* Paginación: 15 por página, búsqueda y selector de cantidad. Excel e impresión llevan todas las filas. */
	var POR_PAGINA = 15, IMPRIMIENDO = false;
	function sinAcentos( x ) { return String( x == null ? '' : x ).toLowerCase().normalize( 'NFD' ).replace( /[̀-ͯ]/g, '' ); }
	function filtradas( tb ) {
		if ( ! tb.q ) { return tb.rows; }
		var q = sinAcentos( tb.q );
		return tb.rows.filter( function ( r ) {
			return tb.cols.some( function ( c ) { return c.t === 'text' && sinAcentos( val( c, r ) ).indexOf( q ) !== -1; } );
		} );
	}
	function controles( id ) {
		var tb = TABLAS[ id ], wrap = document.getElementById( 'nvd-t-' + id ).parentNode;
		if ( tb.rows.length <= POR_PAGINA ) { return; }
		tb.size = POR_PAGINA;
		tb.page = 1;
		var bar = document.createElement( 'div' );
		bar.className = 'nvd-tools no-print';
		bar.innerHTML = '<label class="nvd-search"><span class="dashicons dashicons-search" aria-hidden="true"></span><input type="search" placeholder="Buscar…" aria-label="Buscar en la tabla"></label>' +
			'<label class="nvd-size">Mostrar <select aria-label="Filas por página"><option>15</option><option>25</option><option>50</option><option>100</option><option value="0">Todas</option></select></label>';
		wrap.parentNode.insertBefore( bar, wrap );
		var pag = document.createElement( 'nav' );
		pag.className = 'nvd-pager no-print';
		pag.setAttribute( 'aria-label', 'Páginas' );
		wrap.parentNode.insertBefore( pag, wrap.nextSibling );
		tb.pagerEl = pag;
		var t;
		bar.querySelector( 'input' ).addEventListener( 'input', function ( e ) {
			clearTimeout( t );
			t = setTimeout( function () { tb.q = e.target.value.trim(); tb.page = 1; pintar( id ); }, 200 );
		} );
		bar.querySelector( 'select' ).addEventListener( 'change', function ( e ) { tb.size = +e.target.value; tb.page = 1; pintar( id ); } );
		pag.addEventListener( 'click', function ( e ) {
			var bt = e.target.closest( 'button[data-p]' );
			if ( ! bt || bt.disabled ) { return; }
			tb.page = +bt.dataset.p;
			pintar( id );
			var top = wrap.parentNode.getBoundingClientRect().top;
			if ( top < 0 ) { wrap.parentNode.scrollIntoView( { behavior: 'smooth', block: 'start' } ); }
		} );
	}
	function paginador( tb, n, paginas ) {
		if ( ! tb.pagerEl ) { return; }
		var p = tb.page, ini = n ? ( tb.size ? ( p - 1 ) * tb.size + 1 : 1 ) : 0, fin = tb.size ? Math.min( n, p * tb.size ) : n;
		var h = '<span class="nvd-pager-info">' + fInt.format( ini ) + '–' + fInt.format( fin ) + ' de ' + fInt.format( n ) + '</span><span class="nvd-pager-btns">';
		function b( pg, label, aria, on ) {
			return '<button type="button" data-p="' + pg + '"' + ( on ? ' aria-current="page" class="is-on"' : '' ) + ( pg < 1 || pg > paginas || ( on ) ? ' disabled' : '' ) + ' aria-label="' + aria + '">' + label + '</button>';
		}
		h += b( 1, '«', 'Primera página' ) + b( p - 1, '‹', 'Página anterior' );
		var desde = Math.max( 1, Math.min( p - 2, paginas - 4 ) ), hasta = Math.min( paginas, desde + 4 );
		for ( var i = desde; i <= hasta; i++ ) { h += b( i, i, 'Página ' + i, i === p ); }
		h += b( p + 1, '›', 'Página siguiente' ) + b( paginas, '»', 'Última página' ) + '</span>';
		tb.pagerEl.innerHTML = h;
		tb.pagerEl.style.display = paginas > 1 || tb.q ? '' : 'none';
	}
	function pintar( id ) {
		var tb = TABLAS[ id ], el = document.getElementById( 'nvd-t-' + id );
		var rows = filtradas( tb ), n = rows.length;
		var paginas = tb.size ? Math.max( 1, Math.ceil( n / tb.size ) ) : 1;
		tb.page = Math.min( Math.max( 1, tb.page || 1 ), paginas );
		var vis = ( ! IMPRIMIENDO && tb.size ) ? rows.slice( ( tb.page - 1 ) * tb.size, tb.page * tb.size ) : rows;
		var h = '<thead><tr>' + tb.cols.map( function ( c, i ) {
			var s = tb.sort && tb.sort.i === i ? ( tb.sort.dir > 0 ? 'ascending' : 'descending' ) : 'none';
			return '<th scope="col" data-i="' + i + '" aria-sort="' + s + '" class="' + ( c.t !== 'text' ? 'n' : '' ) + '">' + esc( c.h ) + '</th>';
		} ).join( '' ) + '</tr></thead><tbody>';
		if ( ! n ) {
			h += '<tr><td colspan="' + tb.cols.length + '">' + ( tb.q ? 'No hay resultados para “' + esc( tb.q ) + '”.' : 'Sin ventas en este periodo.' ) + '</td></tr>';
		}
		vis.forEach( function ( r ) {
			h += '<tr>' + tb.cols.map( function ( c ) {
				var v = val( c, r ), cls = [];
				if ( c.t !== 'text' ) { cls.push( 'n' ); }
				if ( c.wrap ) { cls.push( 'wrap' ); }
				if ( c.strong ) { cls.push( 'strong' ); }
				if ( ( c.t === 'money' || c.t === 'pct' ) && v < 0 ) { cls.push( 'neg' ); }
				return '<td class="' + cls.join( ' ' ) + '">' + ( c.html ? c.html( r ) : celda( c, v ) ) + '</td>';
			} ).join( '' ) + '</tr>';
		} );
		h += '</tbody>';
		if ( tb.total && n ) {
			// El total suma todas las filas (o las que coinciden con la búsqueda), no solo la página.
			var s = sumas( tb, rows );
			h += '<tfoot><tr>' + tb.cols.map( function ( c, i ) {
				if ( i === 0 ) { return '<td>' + ( tb.q ? 'Total filtrado' : 'Total' ) + '</td>'; }
				if ( c.t === 'int' || c.t === 'money' ) { return '<td class="n">' + celda( c, s[ c.k ] ) + '</td>'; }
				if ( c.k === 'margen' ) { return '<td class="n">' + pct( margen( s ) ) + '</td>'; }
				if ( c.k === 'part' ) { return '<td class="n">' + pct( T.ventas ? s.ventas / T.ventas : null ) + '</td>'; }
				return '<td></td>';
			} ).join( '' ) + '</tr></tfoot>';
		}
		el.innerHTML = h;
		paginador( tb, n, paginas );
	}
	Object.keys( TABLAS ).forEach( controles );
	Object.keys( TABLAS ).forEach( pintar );
	document.getElementById( 'nvd-t-serie-title' ).textContent = TABLAS.serie.titulo;

	root.addEventListener( 'click', function ( e ) {
		var th = e.target.closest( '.nvd-table thead th' );
		if ( ! th ) { return; }
		var id = th.closest( 'table' ).id.replace( 'nvd-t-', '' ), tb = TABLAS[ id ], i = +th.dataset.i, c = tb.cols[ i ];
		var dir = tb.sort && tb.sort.i === i ? -tb.sort.dir : ( c.t === 'text' ? 1 : -1 );
		tb.sort = { i: i, dir: dir };
		tb.page = 1;
		tb.rows = tb.rows.slice().sort( function ( a, b ) {
			var x = c.sortKey ? a[ c.sortKey ] : val( c, a ), y = c.sortKey ? b[ c.sortKey ] : val( c, b );
			if ( x === null ) { return 1; }
			if ( y === null ) { return -1; }
			return ( typeof x === 'string' ? x.localeCompare( y, 'es' ) : x - y ) * dir;
		} );
		pintar( id );
	} );

	/* ---------------- Botones por tarjeta ---------------- */
	function boton( label, icon, fn ) {
		var b = document.createElement( 'button' );
		b.type = 'button';
		b.className = 'nvd-btn nvd-btn-sm';
		b.innerHTML = '<span class="dashicons dashicons-' + icon + '"></span> ' + label;
		b.addEventListener( 'click', fn );
		return b;
	}
	document.querySelectorAll( '[data-chart]' ).forEach( function ( card ) {
		var id = card.dataset.chart, act = card.querySelector( '.nvd-card-act' );
		var titulo = card.querySelector( 'h2' ).textContent;
		act.appendChild( boton( 'PNG', 'format-image', function () { guardar( dataABlob( charts[ id ].toBase64Image( 'image/png', 1 ) ), nombre( titulo, 'png' ), verImagen ); } ) );
		act.appendChild( boton( 'Excel', 'media-spreadsheet', function () { exportar( this, [ id ], [], titulo ); } ) );
	} );
	document.querySelectorAll( '[data-table]' ).forEach( function ( card ) {
		var id = card.dataset.table;
		card.querySelector( '.nvd-card-act' ).appendChild( boton( 'Excel', 'media-spreadsheet', function () { exportar( this, [], [ id ], TABLAS[ id ].titulo ); } ) );
	} );
	root.querySelector( '[data-act="print"]' ).addEventListener( 'click', function () { window.print(); } );
	root.querySelector( '[data-act="xlsx-all"]' ).addEventListener( 'click', function () {
		exportar( this, Object.keys( charts ), Object.keys( TABLAS ), 'Reporte de ventas y utilidades', true );
	} );
	var selCanal = document.getElementById( 'nvd-canal' );
	selCanal.addEventListener( 'change', function () {
		var u = new URL( window.location.href );
		if ( selCanal.value ) { u.searchParams.set( 'canal', selCanal.value ); } else { u.searchParams.delete( 'canal' ); }
		window.location.href = u.toString();
	} );

	// Que las gráficas se acomoden al ancho de la hoja al imprimir.
	function redim() { Object.keys( charts ).forEach( function ( k ) { charts[ k ].resize(); } ); }
	window.addEventListener( 'beforeprint', function () { IMPRIMIENDO = true; Object.keys( TABLAS ).forEach( pintar ); redim(); } );
	window.addEventListener( 'afterprint', function () { IMPRIMIENDO = false; Object.keys( TABLAS ).forEach( pintar ); redim(); } );

	/* ---------------- Excel ---------------- */
	function slug( s ) { return s.toLowerCase().normalize( 'NFD' ).replace( /[̀-ͯ]/g, '' ).replace( /[^a-z0-9]+/g, '-' ).replace( /^-|-$/g, '' ); }
	function nombre( titulo, ext ) { return 'navit-' + slug( titulo ) + '-' + per.desde + '_' + per.hasta + '.' + ext; }
	var IOS = /iPad|iPhone|iPod/.test( navigator.userAgent ) || ( navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1 );
	function dataABlob( dataUrl ) {
		var p = dataUrl.split( ',' ), bin = atob( p[ 1 ] ), arr = new Uint8Array( bin.length );
		for ( var i = 0; i < bin.length; i++ ) { arr[ i ] = bin.charCodeAt( i ); }
		return new Blob( [ arr ], { type: p[ 0 ].split( ':' )[ 1 ].split( ';' )[ 0 ] } );
	}
	/** Guarda un archivo. En iPad/iPhone usa el menú Compartir (Guardar imagen / Guardar en Archivos). */
	function guardar( blob, fn, alFallar ) {
		var file = null;
		try { file = new File( [ blob ], fn, { type: blob.type } ); } catch ( e ) {}
		if ( IOS && file && navigator.canShare && navigator.canShare( { files: [ file ] } ) ) {
			navigator.share( { files: [ file ], title: fn } ).catch( function ( e ) {
				if ( e && e.name !== 'AbortError' ) { ( alFallar || porEnlace )( blob, fn ); }
			} );
			return;
		}
		if ( IOS && alFallar ) { alFallar( blob, fn ); return; }
		porEnlace( blob, fn );
	}
	function porEnlace( blob, fn ) {
		var url = URL.createObjectURL( blob );
		descargar( url, fn );
		setTimeout( function () { URL.revokeObjectURL( url ); }, 60000 );
	}
	/** Respaldo para iPad: muestra la imagen para guardarla manteniéndola presionada. */
	function verImagen( blob, fn ) {
		var url = URL.createObjectURL( blob ), ov = document.createElement( 'div' );
		ov.className = 'nvd-modal';
		ov.innerHTML = '<div class="nvd-modal-box"><p>Mantén presionada la imagen y elige <b>Guardar en Fotos</b> o <b>Compartir</b>.</p><img alt="" src="' + url + '"><button type="button" class="nvd-btn nvd-btn-primary">Cerrar</button></div>';
		ov.addEventListener( 'click', function ( e ) {
			if ( e.target === ov || e.target.tagName === 'BUTTON' ) { ov.remove(); URL.revokeObjectURL( url ); }
		} );
		root.appendChild( ov );
	}
	function descargar( href, fn ) {
		var a = document.createElement( 'a' );
		a.href = href;
		a.download = fn;
		document.body.appendChild( a );
		a.click();
		setTimeout( function () { a.remove(); }, 0 );
	}
	var NAVY = 'FF0E1D4F', GOLD = 'FFF5C542', LINE = 'FFE3E7F0', ZEBRA = 'FFFAFBFD';
	var FMT = { money: '"$"#,##0.00;[Red]-"$"#,##0.00', int: '#,##0', pct: '0.0%' };
	var CHART_INFO = {
		tiempo: { titulo: 'Ventas, costo y utilidad', tabla: 'serie' },
		productos: { titulo: 'Los 10 productos con más utilidad', tabla: 'productos', limite: 10 },
		canales: { titulo: 'Ventas por canal', tabla: 'canales' },
		cats: { titulo: 'Ventas por categoría', tabla: 'cats', limite: 8 },
		margen: { titulo: 'Margen de utilidad', tabla: 'serie' }
	};

	function encabezado( ws, titulo, ncols ) {
		ws.properties.defaultRowHeight = 18;
		ws.views = [ { showGridLines: false } ];
		var r1 = ws.getRow( 1 );
		r1.getCell( 1 ).value = D.tienda + ' · ' + titulo;
		r1.getCell( 1 ).font = { name: 'Calibri', size: 16, bold: true, color: { argb: 'FFFFFFFF' } };
		r1.height = 30;
		var r2 = ws.getRow( 2 );
		r2.getCell( 1 ).value = 'Periodo: ' + per.etq + '  ·  Canal: ' + per.canal + '  ·  Generado: ' + D.generado + ' por ' + D.usuario;
		r2.getCell( 1 ).font = { name: 'Calibri', size: 10, color: { argb: 'FF0E1D4F' } };
		for ( var c = 1; c <= Math.max( ncols, 8 ); c++ ) {
			r1.getCell( c ).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: NAVY } };
			r2.getCell( c ).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: GOLD } };
		}
		r1.getCell( 1 ).alignment = { vertical: 'middle', indent: 1 };
		r2.getCell( 1 ).alignment = { vertical: 'middle', indent: 1 };
	}

	/** Escribe una tabla con formato desde la fila `fila`. Devuelve la siguiente fila libre. */
	function escribirTabla( ws, tb, fila, col0, limite ) {
		col0 = col0 || 1;
		var rows = limite ? tb.rows.slice( 0, limite ) : tb.rows;
		var hr = ws.getRow( fila );
		tb.cols.forEach( function ( c, i ) {
			var cell = hr.getCell( col0 + i );
			cell.value = c.h;
			cell.font = { bold: true, color: { argb: 'FFFFFFFF' } };
			cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: NAVY } };
			cell.alignment = { horizontal: c.t === 'text' ? 'left' : 'right', vertical: 'middle' };
			cell.border = { bottom: { style: 'thin', color: { argb: GOLD } } };
			var col = ws.getColumn( col0 + i );
			col.width = Math.max( col.width || 0, c.w || ( c.t === 'money' ? 15 : 11 ) );
		} );
		hr.height = 22;
		var f1 = fila + 1;
		rows.forEach( function ( r, j ) {
			var row = ws.getRow( f1 + j );
			tb.cols.forEach( function ( c, i ) {
				var cell = row.getCell( col0 + i ), v = val( c, r );
				if ( c.k === 'numero' ) {
					cell.value = { text: '#' + r.numero, hyperlink: r.url };
					cell.font = { color: { argb: 'FF2B4C9B' }, underline: true };
				} else if ( c.k === 'fecha' && r.fecha ) {
					var p = r.fecha.split( /[- :]/ );
					cell.value = new Date( Date.UTC( +p[ 0 ], p[ 1 ] - 1, +p[ 2 ], +p[ 3 ] || 0, +p[ 4 ] || 0 ) );
					cell.numFmt = 'dd/mm/yyyy hh:mm';
				} else {
					cell.value = v === null || v === undefined ? null : v;
					if ( FMT[ c.t ] ) { cell.numFmt = FMT[ c.t ]; }
				}
				if ( c.strong ) { cell.font = { bold: true, color: { argb: NAVY } }; }
				if ( c.wrap ) { cell.alignment = { wrapText: true, vertical: 'top' }; }
				cell.border = { bottom: { style: 'hair', color: { argb: LINE } } };
				if ( j % 2 ) { cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: ZEBRA } }; }
			} );
		} );
		var fin = f1 + rows.length - 1;
		var next = f1 + rows.length;
		if ( tb.total && rows.length ) {
			var tr = ws.getRow( next ), letra = function ( k ) {
				var i = tb.cols.findIndex( function ( c ) { return c.k === k; } );
				return i < 0 ? null : ws.getColumn( col0 + i ).letter;
			};
			tb.cols.forEach( function ( c, i ) {
				var cell = tr.getCell( col0 + i ), L = ws.getColumn( col0 + i ).letter;
				if ( i === 0 ) {
					cell.value = limite && tb.rows.length > limite ? 'Total (top ' + limite + ')' : 'Total';
				} else if ( c.t === 'int' || c.t === 'money' ) {
					cell.value = { formula: 'SUM(' + L + f1 + ':' + L + fin + ')' };
					cell.numFmt = FMT[ c.t ];
				} else if ( c.k === 'margen' && letra( 'util' ) && letra( 'ventas' ) ) {
					cell.value = { formula: 'IFERROR(' + letra( 'util' ) + next + '/' + letra( 'ventas' ) + next + ',0)' };
					cell.numFmt = FMT.pct;
				} else if ( c.k === 'part' && letra( 'ventas' ) ) {
					cell.value = { formula: 'IFERROR(' + letra( 'ventas' ) + next + '/' + letra( 'ventas' ) + next + ',0)' };
					cell.numFmt = FMT.pct;
				}
				cell.font = { bold: true, color: { argb: NAVY } };
				cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: GOLD } };
				cell.border = { top: { style: 'medium', color: { argb: NAVY } } };
			} );
			next++;
		}
		if ( rows.length ) {
			ws.autoFilter = ws.autoFilter || { from: { row: fila, column: col0 }, to: { row: fin, column: col0 + tb.cols.length - 1 } };
		}
		return next + 1;
	}

	function imagen( wb, ws, id, fila, col, ancho ) {
		var ch = charts[ id ], b64 = ch.toBase64Image( 'image/png', 1 );
		var img = wb.addImage( { base64: b64, extension: 'png' } );
		var w = ancho || 760, h = Math.round( w * ch.height / ch.width );
		ws.addImage( img, { tl: { col: col - 1, row: fila - 1 }, ext: { width: w, height: h } } );
		return fila + Math.ceil( h / 20 ) + 1;
	}

	function hojaResumen( wb ) {
		var ws = wb.addWorksheet( 'Resumen', { properties: { tabColor: { argb: GOLD } }, pageSetup: { orientation: 'landscape', fitToPage: true, fitToWidth: 1, fitToHeight: 0, paperSize: 1 } } );
		encabezado( ws, 'Resumen de ventas y utilidades', 8 );
		var tb = {
			rows: KPIS.map( function ( k ) {
				return { l: k.l, v: k.raw, p: k.prev, d: ( k.prev && k.t !== 'pct' && k.raw !== null ) ? ( k.raw - k.prev ) / Math.abs( k.prev ) : null, t: k.t };
			} ),
			cols: [ { k: 'l', h: 'Indicador', t: 'text', w: 30 }, { k: 'v', h: 'Este periodo', t: 'money', w: 18 }, { k: 'p', h: 'Periodo anterior', t: 'money', w: 18 }, { k: 'd', h: 'Variación', t: 'pct', w: 12 } ]
		};
		var r = ws.getRow( 4 );
		tb.cols.forEach( function ( c, i ) {
			var cell = r.getCell( i + 1 );
			cell.value = c.h;
			cell.font = { bold: true, color: { argb: 'FFFFFFFF' } };
			cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: NAVY } };
			cell.alignment = { horizontal: i ? 'right' : 'left' };
			ws.getColumn( i + 1 ).width = c.w;
		} );
		tb.rows.forEach( function ( k, j ) {
			var row = ws.getRow( 5 + j ), f = FMT[ k.t ];
			row.getCell( 1 ).value = k.l;
			row.getCell( 1 ).font = { bold: true, color: { argb: NAVY } };
			row.getCell( 2 ).value = k.v;
			row.getCell( 2 ).numFmt = f;
			row.getCell( 2 ).font = { bold: true, size: 12, color: { argb: NAVY } };
			row.getCell( 3 ).value = k.p;
			row.getCell( 3 ).numFmt = f;
			row.getCell( 4 ).value = k.d;
			row.getCell( 4 ).numFmt = '+0.0%;[Red]-0.0%;0.0%';
			for ( var c = 1; c <= 4; c++ ) {
				row.getCell( c ).border = { bottom: { style: 'hair', color: { argb: LINE } } };
				if ( j % 2 ) { row.getCell( c ).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: ZEBRA } }; }
			}
		} );
		var n = ws.getRow( 5 + tb.rows.length + 1 ).getCell( 1 );
		n.value = 'Comparado contra ' + per.cmp + '. Solo pedidos pagados, descontando reembolsos.';
		n.font = { italic: true, size: 9, color: { argb: 'FF5B6584' } };
		var g = ws.getRow( 5 + tb.rows.length + 3 ).getCell( 1 );
		g.value = 'Ventas, costo y utilidad';
		g.font = { bold: true, size: 13, color: { argb: NAVY } };
		imagen( wb, ws, 'tiempo', 5 + tb.rows.length + 4, 1, 820 );
	}

	function hojaGraficas( wb, ids, uno ) {
		var ws = wb.addWorksheet( uno ? 'Gráfica' : 'Gráficas', { properties: { tabColor: { argb: NAVY } }, pageSetup: { orientation: 'landscape', fitToPage: true, fitToWidth: 1, fitToHeight: 0, paperSize: 1 } } );
		encabezado( ws, uno ? CHART_INFO[ ids[ 0 ] ].titulo : 'Gráficas', 14 );
		var fila = 4;
		ids.forEach( function ( id ) {
			var info = CHART_INFO[ id ];
			var t = ws.getRow( fila ).getCell( 1 );
			t.value = info.titulo;
			t.font = { bold: true, size: 13, color: { argb: NAVY } };
			var finImg = imagen( wb, ws, id, fila + 1, 1, 640 );
			// Datos de la gráfica a la derecha de la imagen.
			var tb = TABLAS[ info.tabla ];
			var finTabla = escribirTabla( ws, tb, fila + 1, 12, info.limite );
			fila = Math.max( finImg, finTabla ) + 1;
		} );
		for ( var c = 1; c <= 11; c++ ) { ws.getColumn( c ).width = Math.max( ws.getColumn( c ).width || 0, 10 ); }
	}

	function hojaTabla( wb, id ) {
		var tb = TABLAS[ id ];
		var ws = wb.addWorksheet( tb.hoja, { pageSetup: { orientation: 'landscape', fitToPage: true, fitToWidth: 1, fitToHeight: 0, paperSize: 1, printTitlesRow: '4:4' } } );
		encabezado( ws, tb.titulo, tb.cols.length );
		escribirTabla( ws, tb, 4, 1 );
		ws.views = [ { state: 'frozen', ySplit: 4, showGridLines: false } ];
	}

	function exportar( btn, chartIds, tablaIds, titulo, completo ) {
		if ( ! window.ExcelJS ) {
			window.alert( 'No se pudo cargar el generador de Excel. Recarga la página.' );
			return;
		}
		btn.disabled = true;
		try {
			var wb = new ExcelJS.Workbook();
			wb.creator = D.tienda;
			wb.created = new Date();
			wb.title = titulo;
			if ( completo ) { hojaResumen( wb ); }
			if ( chartIds.length ) { hojaGraficas( wb, chartIds, chartIds.length === 1 && ! completo ); }
			tablaIds.forEach( function ( id ) { hojaTabla( wb, id ); } );
			wb.xlsx.writeBuffer().then( function ( buf ) {
				guardar( new Blob( [ buf ], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' } ), nombre( titulo, 'xlsx' ) );
			} ).catch( function ( e ) {
				window.console && console.error( e );
			} ).finally( function () { btn.disabled = false; } );
		} catch ( e ) {
			btn.disabled = false;
			window.console && console.error( e );
		}
	}
}() );
