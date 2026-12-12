/* Navit – pieza publicitaria para redes (1080×1080) y optimización de la foto.
 * window.NavitPubli.render( canvas, datos ) dibuja la pieza; NavitPubli.comprimir( file ) reduce la foto del iPhone. */
( function () {
	'use strict';
	var AZUL = '#0E1D4F', AZUL2 = '#1B2F73', CREMA = '#FBF5E8', DORADO = '#C9962B', DORADO_CLARO = '#F5D77A';
	var S = 1080;

	function oro( ctx, x0, y0, x1, y1 ) {
		var g = ctx.createLinearGradient( x0, y0, x1, y1 );
		g.addColorStop( 0, '#8A6A1F' ); g.addColorStop( 0.25, '#F5D77A' ); g.addColorStop( 0.5, '#C9962B' );
		g.addColorStop( 0.75, '#F7E3A1' ); g.addColorStop( 1, '#A77B22' );
		return g;
	}

	/* ---------- Fondos elegantes ---------- */
	var FONDOS = {
		'satin-crema':   { nombre: 'Satín crema (oro)', base: [ '#FFFDF7', '#F7EEDB', '#FFF9EE', '#EFE2C6' ], brillo: 'rgba(255,255,255,1)', alfa: 0.45, oscuro: false },
		'satin-champan': { nombre: 'Satín champán (regalo para ella)', base: [ '#FFF7F2', '#F3DDD3', '#FCEEE7', '#E8C9BC' ], brillo: 'rgba(255,255,255,1)', alfa: 0.5, oscuro: false },
		'marmol':        { nombre: 'Mármol blanco (plata, acero)', base: [ '#FFFFFF', '#F1F2F4', '#FAFAFB', '#E4E6EA' ], marmol: true, oscuro: false },
		'satin-azul':    { nombre: 'Satín azul marino (elegante)', base: [ '#08112F', '#1B2F73', '#0B1640', '#16296A' ], brillo: 'rgba(120,150,255,.55)', alfa: 0.2, oscuro: true },
		'terciopelo':    { nombre: 'Terciopelo noche con destellos', base: [ '#050A1F', '#0E1D4F', '#070F2E', '#122260' ], bokeh: '255,215,130', oscuro: true },
		'navidad':       { nombre: 'Navidad (luces cálidas)', base: [ '#FFF6E6', '#F2DFC0', '#FBEBD2', '#E9CFA4' ], bokeh: '255,190,90', pinos: true, oscuro: false }
	};
	function azar( semilla ) { var x = semilla || 7; return function () { x = ( x * 16807 ) % 2147483647; return ( x - 1 ) / 2147483646; }; }

	function fondo( ctx, d ) {
		var f = FONDOS[ d.fondo ] || FONDOS[ 'satin-crema' ], r = azar( 11 );
		var g = ctx.createLinearGradient( 0, 0, S, S );
		f.base.forEach( function ( c, i ) { g.addColorStop( [ 0, 0.45, 0.7, 1 ][ i ], c ); } );
		ctx.fillStyle = g; ctx.fillRect( 0, 0, S, S );
		if ( f.brillo ) { // Pliegues de satín.
			ctx.save(); ctx.globalAlpha = f.alfa;
			for ( var i = 0; i < 4; i++ ) {
				var y = 120 + i * 260, gg = ctx.createLinearGradient( 0, y - 80, 0, y + 80 );
				gg.addColorStop( 0, 'rgba(255,255,255,0)' ); gg.addColorStop( 0.5, f.brillo ); gg.addColorStop( 1, 'rgba(255,255,255,0)' );
				ctx.fillStyle = gg; ctx.beginPath(); ctx.moveTo( 0, y - 60 );
				ctx.bezierCurveTo( 300, y - 160, 700, y + 60, S, y - 90 ); ctx.lineTo( S, y + 10 );
				ctx.bezierCurveTo( 700, y + 140, 300, y - 40, 0, y + 50 ); ctx.closePath(); ctx.fill();
			}
			ctx.restore();
		}
		if ( f.marmol ) { // Vetas grises suaves.
			ctx.save(); ctx.lineCap = 'round';
			for ( var v = 0; v < 14; v++ ) {
				var x0 = r() * S, y0 = r() * S * 0.3 - 100, x = x0, y = y0;
				ctx.strokeStyle = 'rgba(120,128,140,' + ( 0.06 + r() * 0.12 ) + ')'; ctx.lineWidth = 0.6 + r() * 2.2;
				ctx.beginPath(); ctx.moveTo( x, y );
				for ( var k = 0; k < 12; k++ ) { x += ( r() - 0.3 ) * 90; y += 70 + r() * 60; ctx.quadraticCurveTo( x + ( r() - 0.5 ) * 80, y - 35, x, y ); }
				ctx.stroke();
			}
			var lz = ctx.createRadialGradient( 300, 200, 20, 300, 200, 700 ); lz.addColorStop( 0, 'rgba(255,255,255,.7)' ); lz.addColorStop( 1, 'rgba(255,255,255,0)' );
			ctx.fillStyle = lz; ctx.fillRect( 0, 0, S, S ); ctx.restore();
		}
		if ( f.bokeh ) { // Luces desenfocadas.
			ctx.save();
			for ( var b = 0; b < 46; b++ ) {
				var bx = r() * S, by = r() * S * ( f.pinos ? 0.55 : 1 ), br = 8 + r() * 46, a = 0.12 + r() * 0.35;
				var bg = ctx.createRadialGradient( bx, by, 0, bx, by, br );
				bg.addColorStop( 0, 'rgba(' + f.bokeh + ',' + a + ')' ); bg.addColorStop( 0.7, 'rgba(' + f.bokeh + ',' + a * 0.6 + ')' ); bg.addColorStop( 1, 'rgba(' + f.bokeh + ',0)' );
				ctx.fillStyle = bg; ctx.beginPath(); ctx.arc( bx, by, br, 0, Math.PI * 2 ); ctx.fill();
			}
			ctx.restore();
		}
		if ( f.pinos ) { // Ramas de pino y esferas en la esquina superior izquierda.
			ctx.save(); ctx.translate( -20, -10 );
			for ( var p = 0; p < 3; p++ ) {
				ctx.save(); ctx.rotate( 0.25 + p * 0.32 ); ctx.strokeStyle = '#2F4A2A'; ctx.lineWidth = 3;
				ctx.beginPath(); ctx.moveTo( 0, 0 ); ctx.lineTo( 300, 0 ); ctx.stroke();
				for ( var q = 10; q < 300; q += 7 ) {
					ctx.strokeStyle = q % 14 ? '#3E6B37' : '#2C5228'; ctx.lineWidth = 2;
					ctx.beginPath(); ctx.moveTo( q, 0 ); ctx.lineTo( q + 18, -22 + ( 300 - q ) * 0.02 ); ctx.moveTo( q, 0 ); ctx.lineTo( q + 18, 22 - ( 300 - q ) * 0.02 ); ctx.stroke();
				}
				ctx.restore();
			}
			[ [ 120, 150, 26, '#B3202A' ], [ 190, 90, 18, '#C9962B' ], [ 70, 230, 16, '#B3202A' ] ].forEach( function ( e ) {
				var eg = ctx.createRadialGradient( e[0] - e[2] * 0.4, e[1] - e[2] * 0.4, 2, e[0], e[1], e[2] );
				eg.addColorStop( 0, '#fff' ); eg.addColorStop( 0.25, e[3] ); eg.addColorStop( 1, '#3a0a0e' );
				ctx.fillStyle = eg; ctx.beginPath(); ctx.arc( e[0], e[1], e[2], 0, Math.PI * 2 ); ctx.fill();
			} );
			ctx.restore();
		}
		// Viñeta suave en los bordes.
		var vg = ctx.createRadialGradient( 540, 540, 380, 540, 540, 820 );
		vg.addColorStop( 0, 'rgba(0,0,0,0)' ); vg.addColorStop( 1, f.oscuro ? 'rgba(0,0,0,.45)' : 'rgba(120,90,40,.16)' );
		ctx.fillStyle = vg; ctx.fillRect( 0, 0, S, S );
		return f;
	}

	/* ---------- Artículo ----------
	 * zona = { x, y, w, h }: dónde va. funde = 'der' | 'izq' | 'abajo' | '' (con foto completa, hacia dónde se funde con el fondo). */
	function foto( ctx, img, d, f, zona, funde ) {
		if ( ! img ) { return; }
		var iw = img.width, ih = img.height, z = d.zoom || 1, ox = ( d.offX || 0 ) / 100, oy = ( d.offY || 0 ) / 100;
		if ( d.recorte ) { // PNG sin fondo: el artículo intacto sobre el fondo, con sombra.
			var esc = Math.min( zona.w * 0.92 / iw, zona.h * 0.86 / ih ) * z;
			var w = iw * esc, h = ih * esc, cx = zona.x + zona.w / 2 + ox * zona.w, y = zona.y + ( zona.h - h ) / 2 + oy * zona.h, x = cx - w / 2;
			var sh = ctx.createRadialGradient( cx, y + h, 4, cx, y + h, w * 0.55 );
			sh.addColorStop( 0, f.oscuro ? 'rgba(0,0,0,.55)' : 'rgba(60,40,10,.30)' ); sh.addColorStop( 1, 'rgba(0,0,0,0)' );
			ctx.save(); ctx.translate( cx, y + h ); ctx.scale( 1, 0.16 ); ctx.translate( -cx, -( y + h ) );
			ctx.fillStyle = sh; ctx.beginPath(); ctx.arc( cx, y + h, w * 0.55, 0, Math.PI * 2 ); ctx.fill(); ctx.restore();
			ctx.save(); ctx.shadowColor = f.oscuro ? 'rgba(0,0,0,.5)' : 'rgba(60,40,10,.28)'; ctx.shadowBlur = 30; ctx.shadowOffsetY = 14;
			ctx.drawImage( img, x, y, w, h ); ctx.restore();
			return;
		}
		var e2 = Math.max( zona.w / iw, zona.h / ih ) * z, w2 = iw * e2, h2 = ih * e2;
		var x2 = zona.x + ( zona.w - w2 ) / 2 + ox * zona.w, y2 = zona.y + ( zona.h - h2 ) / 2 + oy * zona.h;
		ctx.save(); ctx.beginPath(); ctx.rect( zona.x, zona.y, zona.w, zona.h ); ctx.clip();
		ctx.drawImage( img, x2, y2, w2, h2 ); ctx.restore();
		var c0 = f.base[1], g, L = 200;
		if ( funde === 'der' ) { g = ctx.createLinearGradient( zona.x + zona.w - L, 0, zona.x + zona.w, 0 ); }
		else if ( funde === 'izq' ) { g = ctx.createLinearGradient( zona.x + L, 0, zona.x, 0 ); }
		else if ( funde === 'abajo' ) { g = ctx.createLinearGradient( 0, zona.y + zona.h - 340, 0, zona.y + zona.h ); c0 = '#0B1640'; }
		if ( g ) {
			g.addColorStop( 0, hexA( c0, 0 ) ); g.addColorStop( 0.55, hexA( c0, funde === 'abajo' ? 0.7 : 0.75 ) ); g.addColorStop( 1, hexA( c0, funde === 'abajo' ? 0.92 : 1 ) );
			ctx.fillStyle = g;
			if ( funde === 'abajo' ) { ctx.fillRect( zona.x, zona.y + zona.h - 340, zona.w, 340 ); }
			else { ctx.fillRect( funde === 'der' ? zona.x + zona.w - L : zona.x, 0, L, S ); }
		}
	}
	function hexA( h, a ) { var n = parseInt( h.slice( 1 ), 16 ); return 'rgba(' + ( n >> 16 ) + ',' + ( ( n >> 8 ) & 255 ) + ',' + ( n & 255 ) + ',' + a + ')'; }

	/* ---------- Esquina de satín azul con listón dorado (lado 'der' o 'izq') ---------- */
	function esquina( ctx, lado ) {
		ctx.save();
		if ( lado === 'izq' ) { ctx.translate( S, 0 ); ctx.scale( -1, 1 ); }
		var g = ctx.createLinearGradient( 600, 1080, 1080, 820 );
		g.addColorStop( 0, '#0A1438' ); g.addColorStop( 0.5, '#24398A' ); g.addColorStop( 1, '#0E1D4F' );
		ctx.fillStyle = g; ctx.beginPath(); ctx.moveTo( 480, S ); ctx.bezierCurveTo( 700, 1010, 880, 1000, S, 860 ); ctx.lineTo( S, S ); ctx.closePath(); ctx.fill();
		ctx.strokeStyle = oro( ctx, 450, 1080, 1080, 850 ); ctx.lineWidth = 7; ctx.lineCap = 'round';
		ctx.beginPath(); ctx.moveTo( 440, S + 4 ); ctx.bezierCurveTo( 680, 995, 870, 985, S + 4, 838 ); ctx.stroke();
		ctx.lineWidth = 2.5; ctx.globalAlpha = 0.8;
		ctx.beginPath(); ctx.moveTo( 520, S + 4 ); ctx.bezierCurveTo( 720, 1025, 900, 1015, S + 4, 885 ); ctx.stroke();
		ctx.restore();
	}

	/* ---------- Logo en medallón ---------- */
	function logo( ctx, img, cx, cy, r ) {
		ctx.save();
		ctx.shadowColor = 'rgba(14,29,79,.28)'; ctx.shadowBlur = 24; ctx.shadowOffsetY = 8;
		ctx.fillStyle = '#FFFFFF'; ctx.beginPath(); ctx.arc( cx, cy, r, 0, Math.PI * 2 ); ctx.fill();
		ctx.restore();
		if ( img ) {
			ctx.save(); ctx.beginPath(); ctx.arc( cx, cy, r - 2, 0, Math.PI * 2 ); ctx.clip();
			var k = r * 0.94; ctx.drawImage( img, cx - k, cy - k, k * 2, k * 2 ); ctx.restore();
		}
		ctx.strokeStyle = oro( ctx, cx - r, cy - r, cx + r, cy + r ); ctx.lineWidth = 5;
		ctx.beginPath(); ctx.arc( cx, cy, r + 3, 0, Math.PI * 2 ); ctx.stroke();
	}

	/* ---------- Texto ---------- */
	function envolver( ctx, txt, ancho ) {
		var pal = String( txt || '' ).split( /\s+/ ), lin = [], act = '';
		pal.forEach( function ( p ) {
			var prueba = act ? act + ' ' + p : p;
			if ( ctx.measureText( prueba ).width > ancho && act ) { lin.push( act ); act = p; } else { act = prueba; }
		} );
		if ( act ) { lin.push( act ); }
		return lin;
	}

	function titulo( ctx, d, cx, y, ancho ) {
		var oscuro = d.tema === 'oscuro', tam = 70, lin;
		do {
			ctx.font = '700 ' + tam + 'px "Playfair Display", Georgia, serif';
			lin = envolver( ctx, d.titulo, ancho );
			tam -= 2;
		} while ( ( lin.length > 3 || lin.some( function ( l ) { return ctx.measureText( l ).width > ancho; } ) ) && tam > 34 );
		tam += 2;
		ctx.textAlign = 'center'; ctx.textBaseline = 'alphabetic'; ctx.fillStyle = oscuro ? '#FFFFFF' : AZUL;
		ctx.save(); ctx.shadowColor = oscuro ? 'rgba(0,0,0,.35)' : 'rgba(255,255,255,.8)'; ctx.shadowBlur = 6;
		lin.forEach( function ( l, i ) { ctx.fillText( l, cx, y + tam + i * tam * 1.08 ); } );
		ctx.restore();
		y += tam + ( lin.length - 1 ) * tam * 1.08;
		if ( d.script ) {
			var ts = 64;
			do { ctx.font = ts + 'px "Great Vibes", cursive'; ts -= 2; } while ( ctx.measureText( d.script ).width > ancho && ts > 30 );
			ctx.fillStyle = oro( ctx, cx - ancho / 2, y, cx + ancho / 2, y + 60 );
			ctx.fillText( d.script, cx, y + ts + 6 ); y += ts + 10;
		}
		// Adorno: línea dorada con rombo.
		y += 22;
		ctx.strokeStyle = oro( ctx, cx - 120, y, cx + 120, y ); ctx.lineWidth = 2;
		ctx.beginPath(); ctx.moveTo( cx - 120, y ); ctx.lineTo( cx - 12, y ); ctx.moveTo( cx + 12, y ); ctx.lineTo( cx + 120, y ); ctx.stroke();
		ctx.fillStyle = DORADO; ctx.beginPath(); ctx.moveTo( cx, y - 7 ); ctx.lineTo( cx + 7, y ); ctx.lineTo( cx, y + 7 ); ctx.lineTo( cx - 7, y ); ctx.closePath(); ctx.fill();
		return y + 14;
	}

	function banda( ctx, txt, cx, y, ancho ) {
		if ( ! txt ) { return y; }
		var h = 54;
		ctx.font = 'italic 700 30px "Playfair Display", Georgia, serif';
		var w = Math.min( ancho, ctx.measureText( txt ).width + 70 );
		ctx.save(); ctx.shadowColor = 'rgba(120,80,10,.35)'; ctx.shadowBlur = 10; ctx.shadowOffsetY = 3;
		ctx.fillStyle = oro( ctx, cx - w / 2, y, cx + w / 2, y + h );
		redondo( ctx, cx - w / 2, y, w, h, 8 ); ctx.fill(); ctx.restore();
		ctx.fillStyle = AZUL; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
		ctx.fillText( txt, cx, y + h / 2 + 1 );
		return y + h + 28;
	}

	function redondo( ctx, x, y, w, h, r ) {
		ctx.beginPath(); ctx.moveTo( x + r, y ); ctx.arcTo( x + w, y, x + w, y + h, r ); ctx.arcTo( x + w, y + h, x, y + h, r );
		ctx.arcTo( x, y + h, x, y, r ); ctx.arcTo( x, y, x + w, y, r ); ctx.closePath();
	}

	/* ---------- Íconos dorados ---------- */
	var ICONOS = {
		diamante: function ( c ) { c.beginPath(); c.moveTo( -14, -6 ); c.lineTo( -8, -13 ); c.lineTo( 8, -13 ); c.lineTo( 14, -6 ); c.lineTo( 0, 13 ); c.closePath(); c.moveTo( -14, -6 ); c.lineTo( 14, -6 ); c.moveTo( -5, -6 ); c.lineTo( 0, 13 ); c.lineTo( 5, -6 ); c.stroke(); },
		brillo: function ( c ) { c.beginPath(); c.moveTo( 0, -15 ); c.quadraticCurveTo( 2, -2, 15, 0 ); c.quadraticCurveTo( 2, 2, 0, 15 ); c.quadraticCurveTo( -2, 2, -15, 0 ); c.quadraticCurveTo( -2, -2, 0, -15 ); c.fill(); },
		corazon: function ( c ) { c.beginPath(); c.moveTo( 0, 12 ); c.bezierCurveTo( -18, 0, -14, -15, 0, -7 ); c.bezierCurveTo( 14, -15, 18, 0, 0, 12 ); c.stroke(); },
		regalo: function ( c ) { c.strokeRect( -12, -3, 24, 15 ); c.strokeRect( -14, -8, 28, 5 ); c.beginPath(); c.moveTo( 0, -8 ); c.lineTo( 0, 12 ); c.moveTo( 0, -8 ); c.bezierCurveTo( -10, -18, -12, -8, 0, -8 ); c.moveTo( 0, -8 ); c.bezierCurveTo( 10, -18, 12, -8, 0, -8 ); c.stroke(); },
		estrella: function ( c ) { c.beginPath(); for ( var i = 0; i < 10; i++ ) { var r = i % 2 ? 6 : 15, a = -Math.PI / 2 + i * Math.PI / 5; c.lineTo( Math.cos( a ) * r, Math.sin( a ) * r ); } c.closePath(); c.fill(); },
		copo: function ( c ) { c.beginPath(); for ( var i = 0; i < 6; i++ ) { var a = i * Math.PI / 3, x = Math.cos( a ) * 14, y = Math.sin( a ) * 14; c.moveTo( 0, 0 ); c.lineTo( x, y ); c.moveTo( x * 0.6 + Math.cos( a + 0.8 ) * 5, y * 0.6 + Math.sin( a + 0.8 ) * 5 ); c.lineTo( x * 0.6, y * 0.6 ); c.lineTo( x * 0.6 + Math.cos( a - 0.8 ) * 5, y * 0.6 + Math.sin( a - 0.8 ) * 5 ); } c.stroke(); },
		casa: function ( c ) { c.beginPath(); c.moveTo( -14, -1 ); c.lineTo( 0, -13 ); c.lineTo( 14, -1 ); c.moveTo( -10, -4 ); c.lineTo( -10, 12 ); c.lineTo( 10, 12 ); c.lineTo( 10, -4 ); c.moveTo( -3, 12 ); c.lineTo( -3, 4 ); c.lineTo( 3, 4 ); c.lineTo( 3, 12 ); c.stroke(); },
		anillo: function ( c ) { c.beginPath(); c.arc( 0, 4, 10, 0, Math.PI * 2 ); c.moveTo( -5, -9 ); c.lineTo( 0, -15 ); c.lineTo( 5, -9 ); c.lineTo( 0, -5 ); c.closePath(); c.stroke(); },
		flor: function ( c ) { for ( var i = 0; i < 5; i++ ) { c.save(); c.rotate( i * Math.PI * 2 / 5 ); c.beginPath(); c.ellipse( 0, -8, 5, 8, 0, 0, Math.PI * 2 ); c.stroke(); c.restore(); } c.beginPath(); c.arc( 0, 0, 3, 0, Math.PI * 2 ); c.fill(); },
		escudo: function ( c ) { c.beginPath(); c.moveTo( 0, -14 ); c.lineTo( 12, -9 ); c.lineTo( 11, 3 ); c.quadraticCurveTo( 8, 11, 0, 15 ); c.quadraticCurveTo( -8, 11, -11, 3 ); c.lineTo( -12, -9 ); c.closePath(); c.stroke(); c.beginPath(); c.moveTo( -5, 0 ); c.lineTo( -1, 5 ); c.lineTo( 6, -4 ); c.stroke(); }
	};

	function vinetas( ctx, lista, x, y, ancho, oscuro ) {
		ctx.textAlign = 'left'; ctx.textBaseline = 'alphabetic';
		( lista || [] ).slice( 0, 4 ).forEach( function ( v ) {
			if ( ! v || ! v.texto ) { return; }
			ctx.font = '400 26px Lato, Arial, sans-serif';
			var lin = envolver( ctx, v.texto, ancho - 52 ).slice( 0, 2 );
			ctx.save(); ctx.translate( x + 16, y + 14 ); ctx.scale( 1.15, 1.15 );
			ctx.strokeStyle = oro( ctx, -15, -15, 15, 15 ); ctx.fillStyle = ctx.strokeStyle; ctx.lineWidth = 2.2; ctx.lineJoin = 'round'; ctx.lineCap = 'round';
			( ICONOS[ v.icono ] || ICONOS.brillo )( ctx ); ctx.restore();
			ctx.fillStyle = oscuro ? '#F3EEDF' : '#1B2440';
			lin.forEach( function ( l, i ) { ctx.fillText( l, x + 52, y + 24 + i * 31 ); } );
			y += 31 * lin.length + 22;
		} );
		return y;
	}

	/* ---------- Moño dorado ---------- */
	function mono( ctx, cx, cy, k ) {
		ctx.save(); ctx.translate( cx, cy ); ctx.scale( k, k );
		ctx.shadowColor = 'rgba(90,60,10,.35)'; ctx.shadowBlur = 8; ctx.shadowOffsetY = 3;
		var g = oro( ctx, -90, -40, 90, 60 ); ctx.fillStyle = g;
		// colas
		ctx.beginPath(); ctx.moveTo( -6, 4 ); ctx.lineTo( -48, 62 ); ctx.lineTo( -30, 58 ); ctx.lineTo( -22, 74 ); ctx.lineTo( 4, 10 ); ctx.closePath(); ctx.fill();
		ctx.beginPath(); ctx.moveTo( 6, 4 ); ctx.lineTo( 48, 62 ); ctx.lineTo( 30, 58 ); ctx.lineTo( 22, 74 ); ctx.lineTo( -4, 10 ); ctx.closePath(); ctx.fill();
		// lazos
		ctx.beginPath(); ctx.moveTo( 0, 0 ); ctx.bezierCurveTo( -40, -50, -95, -30, -78, 8 ); ctx.bezierCurveTo( -66, 30, -24, 18, 0, 0 ); ctx.fill();
		ctx.beginPath(); ctx.moveTo( 0, 0 ); ctx.bezierCurveTo( 40, -50, 95, -30, 78, 8 ); ctx.bezierCurveTo( 66, 30, 24, 18, 0, 0 ); ctx.fill();
		ctx.shadowColor = 'transparent';
		ctx.strokeStyle = 'rgba(120,85,20,.55)'; ctx.lineWidth = 2;
		ctx.beginPath(); ctx.moveTo( -8, -2 ); ctx.bezierCurveTo( -40, -30, -70, -20, -62, 4 ); ctx.stroke();
		ctx.beginPath(); ctx.moveTo( 8, -2 ); ctx.bezierCurveTo( 40, -30, 70, -20, 62, 4 ); ctx.stroke();
		ctx.fillStyle = oro( ctx, -14, -12, 14, 12 ); redondo( ctx, -14, -13, 28, 26, 8 ); ctx.fill();
		ctx.restore();
	}

	/* ---------- Sello de precio ---------- */
	function sello( ctx, precio, cx, cy, r ) {
		if ( ! precio ) { return; }
		function forma( rr ) {
			ctx.beginPath();
			for ( var i = 0; i <= 360; i += 2 ) {
				var a = i * Math.PI / 180, q = rr + Math.cos( a * 12 ) * rr * 0.045;
				if ( i === 0 ) { ctx.moveTo( cx + Math.cos( a ) * q, cy + Math.sin( a ) * q ); } else { ctx.lineTo( cx + Math.cos( a ) * q, cy + Math.sin( a ) * q ); }
			}
			ctx.closePath();
		}
		ctx.save(); ctx.shadowColor = 'rgba(0,0,0,.35)'; ctx.shadowBlur = 22; ctx.shadowOffsetY = 8;
		ctx.fillStyle = oro( ctx, cx - r, cy - r, cx + r, cy + r ); forma( r + 9 ); ctx.fill(); ctx.restore();
		var g = ctx.createRadialGradient( cx - r * 0.3, cy - r * 0.4, 5, cx, cy, r );
		g.addColorStop( 0, '#2B45A0' ); g.addColorStop( 0.6, AZUL2 ); g.addColorStop( 1, '#08112F' );
		ctx.fillStyle = g; forma( r ); ctx.fill();
		ctx.strokeStyle = 'rgba(245,215,122,.8)'; ctx.lineWidth = 2; ctx.beginPath(); ctx.arc( cx, cy, r * 0.82, 0, Math.PI * 2 ); ctx.stroke();
		var txt = '$' + precio, t = r * 0.78;
		do { ctx.font = '700 ' + t + 'px "Playfair Display", Georgia, serif'; t -= 2; } while ( ctx.measureText( txt ).width > r * 1.45 );
		ctx.fillStyle = '#FFFFFF'; ctx.textAlign = 'center'; ctx.textBaseline = 'alphabetic';
		ctx.fillText( txt, cx, cy + t * 0.3 );
		ctx.font = '700 ' + Math.round( r * 0.2 ) + 'px Lato, Arial, sans-serif'; ctx.fillStyle = DORADO_CLARO;
		ctx.fillText( 'MXN', cx, cy + t * 0.3 + r * 0.3 );
		mono( ctx, cx, cy + r + 4, r / 105 );
	}

	/* ---------- Precio en pastilla azul con borde dorado ---------- */
	function pastilla( ctx, precio, cx, cy, w ) {
		if ( ! precio ) { return; }
		var h = w * 0.42, x = cx - w / 2, y = cy - h / 2;
		ctx.save(); ctx.shadowColor = 'rgba(0,0,0,.35)'; ctx.shadowBlur = 20; ctx.shadowOffsetY = 8;
		ctx.fillStyle = oro( ctx, x, y, x + w, y + h ); redondo( ctx, x - 8, y - 8, w + 16, h + 16, ( h + 16 ) / 2 ); ctx.fill(); ctx.restore();
		var g = ctx.createLinearGradient( 0, y, 0, y + h ); g.addColorStop( 0, '#24398A' ); g.addColorStop( 1, '#08112F' );
		ctx.fillStyle = g; redondo( ctx, x, y, w, h, h / 2 ); ctx.fill();
		ctx.strokeStyle = 'rgba(245,215,122,.7)'; ctx.lineWidth = 2; redondo( ctx, x + 9, y + 9, w - 18, h - 18, ( h - 18 ) / 2 ); ctx.stroke();
		var txt = '$' + precio, t = h * 0.72;
		do { ctx.font = '700 ' + t + 'px "Playfair Display", Georgia, serif'; t -= 2; } while ( ctx.measureText( txt ).width > w * 0.7 );
		ctx.fillStyle = '#FFFFFF'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillText( txt, cx, cy + 3 );
		[ [ x + 4, y + 6, 1.1 ], [ x + w - 4, y + h - 6, 0.9 ], [ cx, y - 22, 0.8 ] ].forEach( function ( q ) {
			ctx.save(); ctx.translate( q[0], q[1] ); ctx.scale( q[2], q[2] ); ctx.fillStyle = oro( ctx, -15, -15, 15, 15 ); ICONOS.brillo( ctx ); ctx.restore();
		} );
	}

	/* ---------- Precio en círculo con la palabra «Precio» ---------- */
	function circulo( ctx, precio, cx, cy, r ) {
		if ( ! precio ) { return; }
		ctx.save(); ctx.shadowColor = 'rgba(0,0,0,.35)'; ctx.shadowBlur = 20; ctx.shadowOffsetY = 8;
		ctx.fillStyle = oro( ctx, cx - r, cy - r, cx + r, cy + r ); ctx.beginPath(); ctx.arc( cx, cy, r + 8, 0, Math.PI * 2 ); ctx.fill(); ctx.restore();
		var g = ctx.createRadialGradient( cx - r * 0.3, cy - r * 0.4, 5, cx, cy, r ); g.addColorStop( 0, '#2B45A0' ); g.addColorStop( 1, '#08112F' );
		ctx.fillStyle = g; ctx.beginPath(); ctx.arc( cx, cy, r, 0, Math.PI * 2 ); ctx.fill();
		ctx.textAlign = 'center'; ctx.textBaseline = 'alphabetic';
		ctx.font = 'italic 700 ' + Math.round( r * 0.26 ) + 'px "Playfair Display", Georgia, serif'; ctx.fillStyle = DORADO_CLARO;
		ctx.fillText( 'Precio', cx, cy - r * 0.34 );
		var txt = '$' + precio, t = r * 0.7;
		do { ctx.font = '700 ' + t + 'px "Playfair Display", Georgia, serif'; t -= 2; } while ( ctx.measureText( txt ).width > r * 1.5 );
		ctx.fillStyle = '#FFFFFF'; ctx.fillText( txt, cx, cy + t * 0.38 );
		ctx.font = '700 ' + Math.round( r * 0.18 ) + 'px Lato, Arial, sans-serif'; ctx.fillStyle = DORADO_CLARO; ctx.fillText( 'MXN', cx, cy + t * 0.38 + r * 0.3 );
	}

	function precio( ctx, d, cx, cy, tam ) {
		var p = formatoPrecio( d.precio );
		if ( d.precioForma === 'pastilla' ) { pastilla( ctx, p, cx, cy, tam * 2.6 ); }
		else if ( d.precioForma === 'circulo' ) { circulo( ctx, p, cx, cy, tam ); }
		else { sello( ctx, p, cx, cy, tam ); }
	}

	/* Banda dorada ancha con una frase (acomodo «centro»). */
	function franja( ctx, txt, y ) {
		if ( ! txt ) { return; }
		var x = 50, w = 640, h = 70;
		ctx.save(); ctx.shadowColor = 'rgba(90,60,10,.35)'; ctx.shadowBlur = 12; ctx.shadowOffsetY = 4;
		ctx.fillStyle = oro( ctx, x, y, x + w, y + h ); redondo( ctx, x, y, w, h, 14 ); ctx.fill(); ctx.restore();
		ctx.save(); ctx.translate( x + 44, y + h / 2 ); ctx.strokeStyle = AZUL; ctx.fillStyle = AZUL; ctx.lineWidth = 2.4; ctx.scale( 1.2, 1.2 ); ICONOS.regalo( ctx ); ctx.restore();
		var t = 32; do { ctx.font = 'italic 700 ' + t + 'px "Playfair Display", Georgia, serif'; t -= 1; } while ( ctx.measureText( txt ).width > w - 110 && t > 16 );
		ctx.fillStyle = AZUL; ctx.textAlign = 'left'; ctx.textBaseline = 'middle'; ctx.fillText( txt, x + 80, y + h / 2 + 1 );
	}

	function formatoPrecio( p ) {
		var n = parseFloat( p );
		if ( ! isFinite( n ) || n <= 0 ) { return ''; }
		return n % 1 === 0 ? n.toLocaleString( 'es-MX' ) : n.toLocaleString( 'es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 } );
	}
	function mezcla( a, b ) { var o = {}, k; for ( k in a ) { o[ k ] = a[ k ]; } for ( k in b ) { o[ k ] = b[ k ]; } return o; }

	/* ---------- Acomodos ---------- */
	var ACOMODOS = {
		clasico: { nombre: 'Clásico (artículo a la izquierda)', dibuja: function ( ctx, d, f ) {
			foto( ctx, d.foto, d, f, d.recorte ? { x: 20, y: 60, w: 660, h: 940 } : { x: 0, y: 0, w: 720, h: S }, 'der' );
			esquina( ctx, 'der' );
			logo( ctx, d.logo, 880, 150, 118 );
			var y = titulo( ctx, d, 880, 285, 340 ); y = banda( ctx, d.material, 880, y + 4, 340 );
			var fin = vinetas( ctx, d.vinetas, 712, y, 352, f.oscuro );
			if ( d.recorte ) { precio( ctx, d, 880, Math.min( Math.max( fin + 110, 850 ), 925 ), 100 ); } else { precio( ctx, d, 170, 850, 118 ); }
		} },
		espejo: { nombre: 'Espejo (artículo a la derecha)', dibuja: function ( ctx, d, f ) {
			foto( ctx, d.foto, d, f, d.recorte ? { x: 400, y: 60, w: 660, h: 940 } : { x: 360, y: 0, w: 720, h: S }, 'izq' );
			esquina( ctx, 'izq' );
			logo( ctx, d.logo, 200, 150, 118 );
			var y = titulo( ctx, d, 200, 285, 340 ); y = banda( ctx, d.material, 200, y + 4, 340 );
			vinetas( ctx, d.vinetas, 28, y, 352, f.oscuro );
			precio( ctx, d, 905, 860, 110 );
		} },
		centro: { nombre: 'Centro con banda dorada', dibuja: function ( ctx, d, f ) {
			foto( ctx, d.foto, d, f, d.recorte ? { x: 120, y: 30, w: 640, h: 720 } : { x: 0, y: 0, w: S, h: S }, d.recorte ? '' : 'abajo' );
			logo( ctx, d.logo, 935, 140, 112 );
			precio( ctx, d, 905, 600, 112 );
			var dd = mezcla( d, { tema: ( f.oscuro || ! d.recorte ) ? 'oscuro' : 'claro' } );
			var y = titulo( ctx, dd, 370, 730, 620 );
			var lema = ( d.vinetas && d.vinetas[0] && d.vinetas[0].texto ) || 'Ideal para regalar';
			franja( ctx, ( d.material ? d.material + ' · ' : '' ) + lema, Math.min( y + 4, 985 ) );
		} },
		etiqueta: { nombre: 'Etiqueta (logo con moño)', dibuja: function ( ctx, d, f ) {
			foto( ctx, d.foto, d, f, d.recorte ? { x: 20, y: 40, w: 660, h: 980 } : { x: 0, y: 0, w: 720, h: S }, 'der' );
			logo( ctx, d.logo, 880, 140, 108 ); mono( ctx, 880, 252, 0.72 );
			var y = titulo( ctx, d, 880, 300, 340 ); y = banda( ctx, d.material, 880, y + 4, 340 );
			vinetas( ctx, d.vinetas.slice( 0, 3 ), 712, y, 352, f.oscuro );
			precio( ctx, mezcla( d, { precioForma: d.precioForma === 'sello' ? 'pastilla' : d.precioForma } ), 880, 955, 92 );
		} },
		minimal: { nombre: 'Minimalista (artículo, logo y precio)', dibuja: function ( ctx, d, f ) {
			foto( ctx, d.foto, d, f, d.recorte ? { x: 90, y: 30, w: 900, h: 860 } : { x: 0, y: 0, w: S, h: S }, d.recorte ? '' : 'abajo' );
			logo( ctx, d.logo, 150, 150, 118 );
			var oscuro = f.oscuro || ! d.recorte;
			ctx.textAlign = 'left'; ctx.textBaseline = 'alphabetic';
			var t = 58; do { ctx.font = '700 ' + t + 'px "Playfair Display", Georgia, serif'; t -= 2; } while ( ctx.measureText( d.titulo ).width > 600 && t > 30 );
			ctx.fillStyle = oscuro ? '#FFFFFF' : AZUL; ctx.fillText( d.titulo, 60, 975 );
			if ( d.material ) { ctx.font = 'italic 700 30px "Playfair Display", Georgia, serif'; ctx.fillStyle = oro( ctx, 60, 990, 400, 1030 ); ctx.fillText( d.material, 60, 1025 ); }
			precio( ctx, d, 880, 930, 100 );
		} }
	};

	/* ---------- Pieza completa ---------- */
	function render( canvas, d ) {
		canvas.width = S; canvas.height = S;
		var ctx = canvas.getContext( '2d' );
		var f = fondo( ctx, d );
		d.tema = f.oscuro ? 'oscuro' : 'claro';
		d.precioForma = d.precioForma || 'sello';
		d.vinetas = d.vinetas || [];
		( ACOMODOS[ d.acomodo ] || ACOMODOS.clasico ).dibuja( ctx, d, f );
		return canvas;
	}

	/* Estilo al azar distinto del anterior. sugerido = fondo que propuso la IA (se respetan fondos de la misma familia). */
	var FAMILIA = { 'satin-crema': [ 'satin-crema', 'satin-azul', 'terciopelo', 'satin-champan' ], 'satin-champan': [ 'satin-champan', 'satin-crema', 'marmol' ], 'marmol': [ 'marmol', 'satin-azul', 'satin-crema' ], 'satin-azul': [ 'satin-azul', 'terciopelo', 'satin-crema' ], 'terciopelo': [ 'terciopelo', 'satin-azul', 'satin-crema' ], 'navidad': [ 'navidad', 'terciopelo', 'satin-crema' ] };
	function estiloAzar( anterior, sugerido ) {
		var ac = Object.keys( ACOMODOS ), pf = [ 'sello', 'pastilla', 'circulo' ], fam = FAMILIA[ sugerido ] || Object.keys( FONDOS ), e, n = 0;
		do {
			e = { acomodo: ac[ Math.floor( Math.random() * ac.length ) ], precioForma: pf[ Math.floor( Math.random() * pf.length ) ], fondo: fam[ Math.floor( Math.random() * fam.length ) ] };
			n++;
		} while ( anterior && n < 30 && ( e.acomodo === anterior.acomodo || ( e.fondo === anterior.fondo && e.precioForma === anterior.precioForma ) ) );
		return e;
	}

	/* ---------- Foto del iPhone: menos peso, misma calidad visible ---------- */
	function comprimir( file, maxLado, calidad ) {
		maxLado = maxLado || 2048; calidad = calidad || 0.88;
		var esPng = /png|webp/i.test( file.type );
		function aCanvas( img, w, h ) {
			var esc = Math.min( 1, maxLado / Math.max( w, h ) ), c = document.createElement( 'canvas' );
			c.width = Math.round( w * esc ); c.height = Math.round( h * esc );
			var x = c.getContext( '2d' ); x.imageSmoothingQuality = 'high'; x.drawImage( img, 0, 0, c.width, c.height );
			var alfa = false;
			if ( esPng ) { // ¿Trae fondo transparente (recorte del iPhone)?
				var px = x.getImageData( 0, 0, c.width, c.height ).data;
				for ( var i = 3; i < px.length; i += 16 ) { if ( px[ i ] < 250 ) { alfa = true; break; } }
			}
			var tipo = alfa ? 'image/png' : 'image/jpeg';
			return new Promise( function ( ok ) { c.toBlob( function ( b ) { ok( { blob: b, ancho: c.width, alto: c.height, alfa: alfa, tipo: tipo } ); }, tipo, calidad ); } );
		}
		var cargar = window.createImageBitmap
			? createImageBitmap( file, { imageOrientation: 'from-image' } ).then( function ( b ) { return aCanvas( b, b.width, b.height ); } )
			: Promise.reject();
		return cargar.catch( function () {
			return new Promise( function ( ok, mal ) {
				var i = new Image(); i.onload = function () { aCanvas( i, i.naturalWidth, i.naturalHeight ).then( ok ); }; i.onerror = mal; i.src = URL.createObjectURL( file );
			} );
		} ).then( function ( r ) {
			if ( r.blob && r.blob.size >= file.size && ( r.alfa ? /png/i.test( file.type ) : /jpe?g/i.test( file.type ) ) ) { r.blob = file; }
			return r;
		} );
	}

	window.NavitPubli = { render: render, comprimir: comprimir, iconos: Object.keys( ICONOS ), fondos: FONDOS, acomodos: ACOMODOS, estiloAzar: estiloAzar };
} )();
