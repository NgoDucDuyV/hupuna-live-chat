/**
 * Hupuna Live Chat — Display tab: avatar picker (Media Library) and the visual editor.
 *
 * The editor draws a scaled screen (1440 × 900 computer or 390 × 844 phone). Drag the round button anywhere: the
 * side snaps to the nearest half and the distances go into the number fields. With "Show the open chat window"
 * the window can be resized by dragging its top corner. The dot on the button corner resizes the button, the dot inside
 * the window rounds its corners, the quick sliders mirror the number fields, and "Real size" draws the bottom corner at
 * 100 %. Colour fields: browser colour picker + hex code + suggested colours. Number fields and the drawing always stay in sync.
 * Values are only sent with the form; the server clamps them again.
 */
( function () {
	'use strict';

	var look = document.querySelector( '[data-hplc-look]' );
	if ( ! look ) {
		return;
	}

	var LIMITS = {
		offset_x: [ 0, 500 ],
		offset_y: [ 0, 800 ],
		offset_x_mobile: [ 0, 500 ],
		offset_y_mobile: [ 0, 800 ],
		panel_width: [ 320, 560 ],
		panel_height: [ 420, 900 ],
		launcher_size: [ 40, 96 ],
		launcher_size_mobile: [ 40, 96 ]
	};
	/* Corner rounding handle: screen pixels moved per pixel of rounding (whatever the zoom, so 0–28 px is an easy drag). */
	var ROUND_PX = 1.5;
	var SCREENS = {
		desktop: { w: 1440, h: 900 },
		mobile: { w: 390, h: 844 }
	};
	/** Button diameter in real pixels for the device being previewed (same field the widget gets). */
	var btnSize = function () {
		return read( device === 'mobile' ? 'launcher_size_mobile' : 'launcher_size' );
	};

	var field = function ( name ) {
		return look.querySelector( '[data-hplc-field="' + name + '"]' );
	};
	var clamp = function ( v, lo, hi ) {
		return Math.max( lo, Math.min( hi, v ) );
	};
	var read = function ( name ) {
		var el = field( name );
		var lim = LIMITS[ name ];
		var v = el ? parseInt( el.value, 10 ) : NaN;
		return clamp( isNaN( v ) ? lim[ 0 ] : v, lim[ 0 ], lim[ 1 ] );
	};
	var write = function ( name, value ) {
		var el = field( name );
		if ( el ) {
			el.value = String( clamp( Math.round( value ), LIMITS[ name ][ 0 ], LIMITS[ name ][ 1 ] ) );
		}
	};
	var radio = function ( name ) {
		var el = look.querySelector( 'input[name="' + name + '"]:checked' );
		return el ? el.value : '';
	};
	var setRadio = function ( name, value ) {
		var el = look.querySelector( 'input[name="' + name + '"][value="' + value + '"]' );
		if ( el ) {
			el.checked = true;
		}
	};

	/* ---------- Care settings (real colour, default side and avatar) ---------- */
	var stage = look.querySelector( '[data-hplc-preview]' );
	var care = { side: 'right', color: '', avatar: '' };

	/* ---------- Avatar picker ---------- */
	var box = look.querySelector( '[data-hplc-avatar]' );
	var idInput = look.querySelector( '[data-hplc-avatar-id]' );
	var pickBtn = look.querySelector( '[data-hplc-pick]' );
	var clearBtn = look.querySelector( '[data-hplc-clear]' );
	var imgBox = look.querySelector( '[data-hplc-avatar-img]' );
	var initialImg = imgBox ? imgBox.querySelector( 'img' ) : null;
	var avatarUrl = initialImg ? initialImg.getAttribute( 'src' ) : '';
	var frame = null;

	var image = function ( url ) {
		var img = document.createElement( 'img' );
		img.src = url;
		img.alt = '';
		return img;
	};
	var placeholder = function () {
		var s = document.createElement( 'span' );
		s.className = 'dashicons dashicons-format-image';
		return s;
	};
	var setAvatar = function ( id, url ) {
		idInput.value = String( id );
		avatarUrl = url;
		imgBox.replaceChildren( url ? image( url ) : placeholder() );
		clearBtn.hidden = ! url;
		pickBtn.textContent = url ? box.getAttribute( 'data-change' ) : box.getAttribute( 'data-choose' );
		render();
	};

	if ( pickBtn && window.wp && wp.media ) {
		pickBtn.addEventListener( 'click', function () {
			if ( ! frame ) {
				frame = wp.media( {
					title: box.getAttribute( 'data-title' ),
					button: { text: box.getAttribute( 'data-button' ) },
					library: { type: 'image' },
					multiple: false
				} );
				frame.on( 'select', function () {
					var a = frame.state().get( 'selection' ).first().toJSON();
					var url = a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url;
					if ( a.id && /^https?:\/\//i.test( url || '' ) ) {
						setAvatar( a.id, url );
					}
				} );
			}
			frame.open();
		} );
	}
	if ( clearBtn ) {
		clearBtn.addEventListener( 'click', function () {
			setAvatar( 0, '' );
			pickBtn.focus();
		} );
	}

	/* ---------- Visual editor ---------- */
	var screen = look.querySelector( '[data-hplc-screen]' );
	var btn = look.querySelector( '[data-hplc-btn]' );
	var panel = look.querySelector( '[data-hplc-panel]' );
	var grip = look.querySelector( '[data-hplc-grip]' );
	var tip = look.querySelector( '[data-hplc-tip]' );
	var pvAva = look.querySelector( '[data-hplc-pv-ava]' );
	var openToggle = look.querySelector( '[data-hplc-open]' );
	var sizeH = look.querySelector( '[data-hplc-size]' );
	var roundH = look.querySelector( '[data-hplc-round]' );
	var chatSvg = btn.innerHTML;
	var device = 'desktop';
	/* 'fit' = the whole screen scaled down; 'real' = the bottom corner at 100 %, as visitors see it. */
	var zoom = 'fit';
	var scale = 1;
	/* What is being dragged right now (the tip shows its value). */
	var live = '';

	/* Colours, shape, border, effect tuning and the invitation bubble: same numbers as the widget. */
	var form = look.closest( 'form' ) || look;
	var pvTeaser = look.querySelector( '[data-hplc-pv-teaser]' );
	var LOOK = {
		launcher_border: [ 0, 8, 0 ],
		glow_speed: [ 0.8, 6, 2.4 ],
		glow_size: [ 110, 250, 175 ],
		glow_opacity: [ 10, 90, 50 ],
		shake_every: [ 2, 20, 3.5 ],
		shake_angle: [ 4, 30, 14 ],
		panel_radius: [ 0, 28, 20 ]
	};
	var formVal = function ( name ) {
		var el = form.querySelector( '[name="hplc[' + name + ']"]' );
		if ( ! el ) {
			return '';
		}
		return el.type === 'checkbox' ? ( el.checked ? '1' : '' ) : el.value;
	};
	var hex = function ( v ) {
		v = String( v || '' ).trim().toLowerCase();
		return /^#[0-9a-f]{6}$/.test( v ) ? v : '';
	};
	var lookNum = function ( name ) {
		var l = LOOK[ name ];
		var v = parseFloat( formVal( name ) );
		return isNaN( v ) ? l[ 2 ] : clamp( v, l[ 0 ], l[ 1 ] );
	};
	/** Dark text on light colours, white text on dark ones (like the widget). */
	var textOn = function ( c ) {
		var n = parseInt( c.slice( 1 ), 16 );
		var lum = ( 0.299 * ( ( n >> 16 ) & 255 ) + 0.587 * ( ( n >> 8 ) & 255 ) + 0.114 * ( n & 255 ) ) / 255;
		return lum > 0.62 ? '#111827' : '#fff';
	};
	var r2 = function ( v ) {
		return Math.round( v * 100 ) / 100;
	};
	/* The shake lasts about 0.77 s whatever the pause, like the widget: keyframes are rebuilt when the timing changes. */
	var shakeStyle = document.createElement( 'style' );
	document.head.appendChild( shakeStyle );
	var shakeKey = '';
	var shakeFrames = function ( every, angle ) {
		var k = every + '/' + angle;
		if ( k === shakeKey ) {
			return;
		}
		shakeKey = k;
		var end = Math.min( 60, 77 / every );
		var css = '@keyframes hplc-shake-live{0%,' + r2( end ) + '%,100%{rotate:0deg}';
		[ -1, 0.93, -0.79, 0.64, -0.43, 0.21 ].forEach( function ( f, i ) {
			css += r2( ( end * ( i + 1 ) ) / 7.33 ) + '%{rotate:' + r2( f * angle ) + 'deg}';
		} );
		shakeStyle.textContent = css + '}';
	};

	var keys = function () {
		return device === 'mobile' ? { x: 'offset_x_mobile', y: 'offset_y_mobile' } : { x: 'offset_x', y: 'offset_y' };
	};
	var side = function () {
		var p = radio( 'hplc[position]' );
		return p === 'left' || p === 'right' ? p : care.side;
	};
	var px = function ( v ) {
		return ( v * scale ).toFixed( 1 ) + 'px';
	};

	/** Same rules as the widget CSS: the button never leaves a short screen; the open window covers it and reaches the bottom. */
	var layout = function () {
		var sc = SCREENS[ device ];
		var k = keys();
		var x = read( k.x );
		var y = Math.min( read( k.y ), sc.h - btnSize() - 16 );
		var w = Math.min( read( 'panel_width' ), sc.w - 24 );
		var pb = Math.min( y, 20 );
		var h = Math.min( read( 'panel_height' ), sc.h - pb - 12 );
		return { sc: sc, x: x, y: y, w: w, h: h, pb: pb };
	};

	/** "Right: 20 px from the side, 120 px from the bottom" (template translated in PHP). */
	var label = function ( l ) {
		var name = side() === 'left' ? look.getAttribute( 'data-left' ) : look.getAttribute( 'data-right' );
		return ( look.getAttribute( 'data-tip' ) || '%1$s: %2$s px, %3$s px' )
			.replace( '%1$s', name || side() )
			.replace( '%2$s', String( l.x ) )
			.replace( '%3$s', String( read( keys().y ) ) );
	};

	/** Colours in use, with the same fallbacks as the widget (empty field = the next one up). */
	var colours = function () {
		var primary = hex( formVal( 'primary_color' ) ) || care.color || '#2563eb';
		var launcher = hex( formVal( 'launcher_color' ) ) || primary;
		return {
			primary_color: primary,
			launcher_color: launcher,
			glow_color: hex( formVal( 'glow_color' ) ) || launcher,
			launcher_border_color: hex( formVal( 'launcher_border_color' ) ) || '#ffffff'
		};
	};
	var colourBoxes = Array.prototype.slice.call( form.querySelectorAll( '[data-hplc-color-box]' ) );
	var paintColours = function () {
		var used = colours();
		colourBoxes.forEach( function ( box ) {
			var text = box.querySelector( '[data-hplc-color]' );
			var key = text.getAttribute( 'data-hplc-color' );
			var own = hex( text.value );
			var c = own || used[ key ];
			var chip = box.querySelector( '[data-hplc-chip]' );
			var nat = box.querySelector( '[data-hplc-native]' );
			chip.style.background = c;
			chip.classList.toggle( 'is-auto', ! own );
			if ( nat && document.activeElement !== nat ) {
				nat.value = c;
			}
			box.querySelector( '[data-hplc-color-clear]' ).hidden = ! text.value;
			var auto = box.querySelector( '[data-hplc-auto]' );
			auto.textContent = own ? '' : ( look.getAttribute( 'data-auto' ) || '%s' ).replace( '%s', c );
			text.classList.toggle( 'is-bad', text.value !== '' && ! own );
			box.querySelectorAll( '[data-hplc-swatch]' ).forEach( function ( sw ) {
				sw.setAttribute( 'aria-pressed', own === sw.getAttribute( 'data-hplc-swatch' ) ? 'true' : 'false' );
			} );
		} );
	};

	/* Quick sliders: each mirrors a number field of the form ("@size" = the button size of the device shown). */
	var quick = Array.prototype.slice.call( look.querySelectorAll( '[data-hplc-quick]' ) );
	var quickTarget = function ( el ) {
		var k = el.getAttribute( 'data-hplc-quick' );
		if ( k === '@size' ) {
			k = device === 'mobile' ? 'launcher_size_mobile' : 'launcher_size';
		}
		return form.querySelector( '[name="hplc[' + k + ']"]' );
	};
	var syncQuick = function () {
		quick.forEach( function ( el ) {
			var t = quickTarget( el );
			if ( ! t ) {
				return;
			}
			el.min = t.min;
			el.max = t.max;
			el.step = t.step || '1';
			if ( document.activeElement !== el ) {
				el.value = t.value;
			}
			var out = el.parentNode.querySelector( '[data-hplc-quick-out]' );
			out.textContent = t.value + ' ' + out.getAttribute( 'data-unit' );
			// Window size and corners only matter on computers (the phone window fills the screen).
			el.parentNode.classList.toggle( 'is-muted', device === 'mobile' && /^panel_/.test( el.getAttribute( 'data-hplc-quick' ) ) );
		} );
	};

	function render() {
		var sc = SCREENS[ device ];
		var avail = Math.max( 240, ( screen.parentNode.clientWidth || 480 ) - 36 );
		var open = Boolean( openToggle && openToggle.checked );
		var real = zoom === 'real';
		var viewW = sc.w;
		var viewH = sc.h;
		if ( real ) {
			// 100 %: the bottom corner of the screen, tall enough for the open window.
			scale = 1;
			viewW = device === 'mobile' ? sc.w : Math.min( avail, 640 );
			viewH = open ? Math.min( device === 'mobile' ? sc.h : read( 'panel_height' ) + 50, 760 ) : 360;
			// While the window is being resized the drawing keeps its height, so the pointer stays on the corner.
			if ( drag && drag.kind === 'grip' && parseFloat( screen.style.height ) ) {
				viewH = parseFloat( screen.style.height );
			}
		} else if ( device === 'desktop' ) {
			scale = Math.min( avail, 560 ) / sc.w;
		} else {
			scale = Math.min( 400 / sc.h, avail / sc.w );
		}
		screen.style.width = px( viewW );
		screen.style.height = px( viewH );
		screen.classList.toggle( 'is-phone', device === 'mobile' );
		screen.classList.toggle( 'is-real', real );
		var accent = hex( formVal( 'primary_color' ) ) || care.color;
		if ( accent ) {
			screen.style.setProperty( '--hplc-accent', accent );
		} else {
			screen.style.removeProperty( '--hplc-accent' );
		}
		paintColours();
		syncQuick();

		var l = layout();
		var s = side();
		var other = s === 'left' ? 'right' : 'left';

		var size = Math.max( device === 'mobile' ? 18 : 16, btnSize() * scale );
		var fx = radio( 'hplc[launcher_effect]' );
		var glow = fx === 'glow' || fx === 'both';
		var shake = fx === 'shake' || fx === 'both';
		btn.classList.toggle( 'is-glow', glow );
		btn.classList.toggle( 'is-shake', shake );
		var anim = [];
		if ( glow ) {
			anim.push( 'hplc-glow ' + lookNum( 'glow_speed' ) + 's cubic-bezier(0.2, 0.6, 0.35, 1) infinite' );
		}
		if ( shake ) {
			shakeFrames( lookNum( 'shake_every' ), lookNum( 'shake_angle' ) );
			anim.push( 'hplc-shake-live ' + lookNum( 'shake_every' ) + 's ease-in-out 1s infinite' );
		}
		btn.style.animation = anim.join( ', ' );
		var bc = hex( formVal( 'launcher_color' ) ) || accent || '#2563eb';
		var bw = lookNum( 'launcher_border' );
		btn.style.setProperty( '--hplc-btn', bc );
		btn.style.color = textOn( bc );
		btn.style.setProperty( '--hplc-glow', hex( formVal( 'glow_color' ) ) || bc );
		btn.style.setProperty( '--hplc-glow-op', lookNum( 'glow_opacity' ) + '%' );
		btn.style.setProperty( '--hplc-glow-spread', ( ( size * ( lookNum( 'glow_size' ) / 100 - 1 ) ) / 2 ).toFixed( 1 ) + 'px' );
		btn.style.setProperty( '--hplc-bw', bw > 0 ? Math.max( 1, bw * scale ).toFixed( 1 ) + 'px' : '0px' );
		btn.style.setProperty( '--hplc-bc', hex( formVal( 'launcher_border_color' ) ) || '#ffffff' );
		btn.style.borderRadius = radio( 'hplc[launcher_shape]' ) === 'rounded' ? '30%' : '';
		btn.style.width = size + 'px';
		btn.style.height = size + 'px';
		btn.style[ s ] = px( l.x );
		btn.style[ other ] = '';
		btn.style.bottom = px( l.y );
		btn.hidden = open;
		// Hidden on the website: drawn faded here so it can still be dragged.
		var noBtn = formVal( 'hide_launcher' ) === '1';
		btn.classList.toggle( 'is-off', noBtn );
		if ( pvTeaser ) {
			var said = formVal( 'teaser' ).replace( /\s+/g, ' ' ).trim().slice( 0, 140 );
			pvTeaser.textContent = said;
			pvTeaser.hidden = open || noBtn || ! said;
			pvTeaser.style[ s ] = px( l.x );
			pvTeaser.style[ other ] = '';
			pvTeaser.style.bottom = px( l.y + btnSize() + 12 );
		}

		var useImg = radio( 'hplc[launcher_icon]' ) === 'avatar' && ( avatarUrl || care.avatar );
		btn.classList.toggle( 'is-img', Boolean( useImg ) );
		if ( useImg ) {
			btn.replaceChildren( image( avatarUrl || care.avatar ) );
		} else if ( btn.querySelector( 'img' ) || ! btn.querySelector( 'svg' ) ) {
			btn.innerHTML = chatSvg;
		}
		if ( pvAva ) {
			var a = avatarUrl || care.avatar;
			pvAva.replaceChildren( a ? image( a ) : '' );
		}

		// Resize dot on the button corner that faces the page (the other corners touch the screen edges).
		if ( sizeH ) {
			sizeH.hidden = open;
			sizeH.style[ s ] = ( l.x * scale + size - 7 ).toFixed( 1 ) + 'px';
			sizeH.style[ other ] = '';
			sizeH.style.bottom = ( l.y * scale + size - 7 ).toFixed( 1 ) + 'px';
			sizeH.classList.toggle( 'is-left', s === 'left' );
		}

		panel.hidden = ! open;
		panel.classList.toggle( 'is-full', device === 'mobile' );
		panel.classList.toggle( 'is-left', s === 'left' );
		var rad = lookNum( 'panel_radius' );
		if ( open && device === 'desktop' ) {
			panel.style[ s ] = px( l.x );
			panel.style[ other ] = '';
			panel.style.bottom = px( l.pb );
			panel.style.width = px( l.w );
			panel.style.height = px( l.h );
			panel.style.borderRadius = ( rad === 0 ? 0 : Math.max( 2, rad * scale ) ).toFixed( 1 ) + 'px';
		} else {
			panel.style.borderRadius = '';
			panel.style.left = panel.style.right = panel.style.bottom = panel.style.width = panel.style.height = '';
		}
		grip.hidden = device === 'mobile';
		if ( roundH ) {
			// Inside the top corner on the screen-edge side, sliding along the diagonal as the corner gets rounder.
			roundH.hidden = device === 'mobile';
			var inset = ( 6 + rad * ROUND_PX ).toFixed( 1 ) + 'px';
			roundH.style.top = inset;
			roundH.style[ s ] = inset;
			roundH.style[ other ] = '';
		}
		var tipText = open && device === 'desktop' ? read( 'panel_width' ) + ' × ' + read( 'panel_height' ) + ' px' : label( l );
		if ( live === 'size' ) {
			tipText = ( look.getAttribute( 'data-tip-size' ) || '%s px' ).replace( '%s', String( btnSize() ) );
		} else if ( live === 'round' ) {
			tipText = ( look.getAttribute( 'data-tip-round' ) || '%s px' ).replace( '%s', String( rad ) );
		}
		tip.textContent = tipText;
	}

	/* Redraw at most once per frame while dragging or sliding. */
	var queued = false;
	var soon = function () {
		if ( queued ) {
			return;
		}
		queued = true;
		window.requestAnimationFrame( function () {
			queued = false;
			render();
		} );
	};

	/* Drag the button: pointer position on the drawing → side + distances in real pixels. */
	var drag = null;
	var rel = function ( e ) {
		var r = screen.getBoundingClientRect();
		return { x: e.clientX - r.left, y: e.clientY - r.top, r: r };
	};
	btn.addEventListener( 'pointerdown', function ( e ) {
		var r = btn.getBoundingClientRect();
		drag = { kind: 'btn', dx: e.clientX - r.left, dy: e.clientY - r.top };
		try {
			btn.setPointerCapture( e.pointerId );
		} catch ( err ) {}
		screen.classList.add( 'is-dragging' );
		e.preventDefault();
	} );
	/* Grip (window size), size dot (button) and rounding dot (window corners) all start a drag the same way. */
	var grab = function ( el, kind, extra ) {
		if ( ! el ) {
			return;
		}
		el.addEventListener( 'pointerdown', function ( e ) {
			drag = { kind: kind, x0: e.clientX, y0: e.clientY, v0: extra ? extra() : 0 };
			live = kind === 'size' || kind === 'round' ? kind : '';
			try {
				el.setPointerCapture( e.pointerId );
			} catch ( err ) {}
			screen.classList.add( 'is-dragging' );
			e.preventDefault();
			e.stopPropagation();
		} );
	};
	grab( grip, 'grip' );
	grab( sizeH, 'size', function () {
		return btnSize();
	} );
	grab( roundH, 'round', function () {
		return lookNum( 'panel_radius' );
	} );
	var onMove = function ( e ) {
		if ( ! drag ) {
			return;
		}
		var p = rel( e );
		var k = keys();
		// Real screen size of the drawing (the whole screen, or the 100 % corner).
		var W = p.r.width / scale;
		var H = p.r.height / scale;
		var l = layout();
		var toLeft = side() === 'left';
		if ( drag.kind === 'btn' ) {
			var size = btn.offsetWidth;
			var left = clamp( p.x - drag.dx, 0, p.r.width - size );
			var top = clamp( p.y - drag.dy, 0, p.r.height - size );
			var center = left + size / 2;
			var s = center < p.r.width / 2 ? 'left' : 'right';
			setRadio( 'hplc[position]', s );
			write( k.x, ( s === 'left' ? left : p.r.width - left - size ) / scale );
			write( k.y, ( p.r.height - top - size ) / scale );
		} else if ( drag.kind === 'grip' ) {
			var edge = toLeft ? p.x / scale - l.x : W - p.x / scale - l.x;
			var height = H - p.y / scale - l.pb;
			write( 'panel_width', Math.round( edge / 10 ) * 10 );
			write( 'panel_height', Math.round( height / 10 ) * 10 );
		} else if ( drag.kind === 'size' ) {
			// Up or toward the page = bigger. 1:1 at real size; on the small drawing at least 0.75 screen px per px,
			// so the 40–96 px range is a comfortable drag instead of a 20 px flick.
			var hx = ( toLeft ? 1 : -1 ) * ( e.clientX - drag.x0 );
			var vy = drag.y0 - e.clientY;
			var moved = Math.abs( hx ) > Math.abs( vy ) ? hx : vy;
			var d = drag.v0 + moved / Math.max( scale, 0.75 );
			write( device === 'mobile' ? 'launcher_size_mobile' : 'launcher_size', Math.round( d / 2 ) * 2 );
		} else if ( drag.kind === 'round' ) {
			// Toward the inside of the window (down, and away from the screen edge) = rounder.
			var inward = ( ( toLeft ? 1 : -1 ) * ( e.clientX - drag.x0 ) + ( e.clientY - drag.y0 ) ) / 2;
			var rf = form.querySelector( '[name="hplc[panel_radius]"]' );
			if ( rf ) {
				rf.value = String( clamp( Math.round( drag.v0 + inward / ROUND_PX ), LOOK.panel_radius[ 0 ], LOOK.panel_radius[ 1 ] ) );
			}
		}
		soon();
	};
	var onUp = function () {
		if ( drag ) {
			drag = null;
			live = '';
			screen.classList.remove( 'is-dragging' );
			render();
		}
	};
	[ btn, grip, sizeH, roundH ].forEach( function ( el ) {
		if ( el ) {
			el.addEventListener( 'pointermove', onMove );
			el.addEventListener( 'pointerup', onUp );
			el.addEventListener( 'pointercancel', onUp );
		}
	} );

	/* Keyboard: arrows move the button (Shift = 10 px), or resize the window from the grip. */
	var nudge = function ( e, isGrip ) {
		var step = e.shiftKey ? 10 : 1;
		var k = keys();
		var toward = side() === 'left' ? 1 : -1;
		var map = {
			ArrowUp: isGrip ? [ 'panel_height', 10 ] : [ k.y, step ],
			ArrowDown: isGrip ? [ 'panel_height', -10 ] : [ k.y, -step ],
			ArrowLeft: isGrip ? [ 'panel_width', 10 * toward * -1 ] : [ k.x, -step * toward ],
			ArrowRight: isGrip ? [ 'panel_width', 10 * toward ] : [ k.x, step * toward ]
		};
		var m = map[ e.key ];
		if ( ! m ) {
			return;
		}
		e.preventDefault();
		if ( ! isGrip && radio( 'hplc[position]' ) === '' ) {
			setRadio( 'hplc[position]', side() );
		}
		write( m[ 0 ], read( m[ 0 ] ) + m[ 1 ] );
		render();
	};
	btn.addEventListener( 'keydown', function ( e ) {
		nudge( e, false );
	} );
	grip.addEventListener( 'keydown', function ( e ) {
		nudge( e, true );
	} );
	/* Size and rounding dots: arrow up / right = bigger, down / left = smaller (Shift = bigger steps). */
	var bump = function ( e, name, step, lim ) {
		var d = { ArrowUp: 1, ArrowRight: 1, ArrowDown: -1, ArrowLeft: -1 }[ e.key ];
		if ( ! d ) {
			return;
		}
		e.preventDefault();
		var el = form.querySelector( '[name="hplc[' + name + ']"]' );
		var v = parseFloat( el.value ) || 0;
		el.value = String( clamp( v + d * step * ( e.shiftKey ? 5 : 1 ), lim[ 0 ], lim[ 1 ] ) );
		live = name === 'panel_radius' ? 'round' : 'size';
		render();
		live = '';
	};
	if ( sizeH ) {
		sizeH.addEventListener( 'keydown', function ( e ) {
			var n = device === 'mobile' ? 'launcher_size_mobile' : 'launcher_size';
			bump( e, n, 2, LIMITS[ n ] );
		} );
	}
	if ( roundH ) {
		roundH.addEventListener( 'keydown', function ( e ) {
			bump( e, 'panel_radius', 1, LOOK.panel_radius );
		} );
	}

	// The invitation and "hide the button" fields sit in another card of the same form.
	form.addEventListener( 'input', function ( e ) {
		var q = e.target && e.target.getAttribute ? e.target.getAttribute( 'data-hplc-quick' ) : null;
		if ( q ) {
			// Quick slider: write into its number field, then redraw.
			var target = quickTarget( e.target );
			if ( target ) {
				target.value = e.target.value;
			}
			live = q === '@size' ? 'size' : q === 'panel_radius' ? 'round' : '';
		}
		if ( e.target && e.target.hasAttribute && e.target.hasAttribute( 'data-hplc-native' ) ) {
			// Browser colour picker → hex field.
			var box = e.target.closest( '[data-hplc-color-box]' );
			box.querySelector( '[data-hplc-color]' ).value = e.target.value;
		}
		soon();
	} );
	form.addEventListener( 'change', function ( e ) {
		if ( e.target && e.target.hasAttribute( 'data-hplc-device' ) ) {
			device = e.target.value;
		}
		if ( e.target && e.target.hasAttribute( 'data-hplc-zoom' ) ) {
			zoom = e.target.value;
		}
		if ( e.target && e.target.hasAttribute( 'data-hplc-quick' ) ) {
			live = '';
		}
		render();
	} );
	/* Suggested colours and "Use default". */
	form.addEventListener( 'click', function ( e ) {
		var sw = e.target.closest ? e.target.closest( '[data-hplc-swatch], [data-hplc-color-clear]' ) : null;
		if ( ! sw ) {
			return;
		}
		e.preventDefault();
		var text = sw.closest( '[data-hplc-color-box]' ).querySelector( '[data-hplc-color]' );
		text.value = sw.hasAttribute( 'data-hplc-swatch' ) ? sw.getAttribute( 'data-hplc-swatch' ) : '';
		render();
	} );
	window.addEventListener( 'resize', render );

	/* Real colour / side / avatar from Hupuna Care (public widget config; same request the website makes). */
	var api = stage ? stage.getAttribute( 'data-api-base' ) : '';
	var key = stage ? stage.getAttribute( 'data-site-key' ) : '';
	if ( api && key && window.fetch ) {
		fetch( api + '/api/public/v1/web-chat/config?siteKey=' + encodeURIComponent( key ), { credentials: 'omit' } )
			.then( function ( r ) {
				return r.ok ? r.json() : null;
			} )
			.then( function ( j ) {
				var a = j && j.data && j.data.appearance;
				if ( ! a ) {
					return;
				}
				if ( /^#[0-9a-f]{6}$/i.test( a.primaryColor || '' ) ) {
					care.color = a.primaryColor;
				}
				care.side = a.position === 'left' ? 'left' : 'right';
				if ( /^https:\/\//i.test( a.avatarUrl || '' ) ) {
					care.avatar = a.avatarUrl;
				}
				render();
			} )
			.catch( function () {} );
	}


	render();
}() );

/**
 * Texts & AI tab: live preview of the chat window texts and the knowledge character meter.
 * Text is always written with textContent (never HTML). Empty fields show the text from Hupuna Care.
 */
( function () {
	'use strict';

	var pv = document.querySelector( '[data-hplc-textpv]' );
	if ( ! pv ) {
		return;
	}
	var care = {
		title: 'Hỗ trợ trực tuyến',
		subtitle: 'Thường trả lời trong vài phút',
		greeting: '',
		quick_replies: ''
	};
	var input = function ( key ) {
		return document.querySelector( '[data-hplc-bind="' + key + '"]' );
	};
	var value = function ( key ) {
		var el = input( key );
		var v = el ? el.value.trim() : '';
		return v || care[ key ] || '';
	};

	var render = function () {
		pv.querySelectorAll( '[data-hplc-show]' ).forEach( function ( el ) {
			var key = el.getAttribute( 'data-hplc-show' );
			if ( 'quick_replies' === key ) {
				el.textContent = '';
				value( key ).split( /\r?\n/ ).map( function ( s ) {
					return s.trim();
				} ).filter( Boolean ).slice( 0, 6 ).forEach( function ( s ) {
					var chip = document.createElement( 'span' );
					chip.textContent = s.slice( 0, 60 );
					el.appendChild( chip );
				} );
				el.hidden = ! el.childNodes.length;
				return;
			}
			el.textContent = value( key );
		} );
	};
	[ 'title', 'subtitle', 'greeting', 'quick_replies' ].forEach( function ( key ) {
		var el = input( key );
		if ( el ) {
			el.addEventListener( 'input', render );
		}
	} );

	/* Knowledge meter: context + files kept (files ticked "Remove" do not count). */
	var meter = document.querySelector( '[data-hplc-meter]' );
	var ai = document.querySelector( '[data-hplc-knowledge]' );
	var count = function () {
		if ( ! meter ) {
			return;
		}
		var max = parseInt( meter.getAttribute( 'data-max' ), 10 ) || 12000;
		var used = ai ? Array.from( ai.value.trim() ).length : 0;
		document.querySelectorAll( '[data-hplc-doc]' ).forEach( function ( li ) {
			var rm = li.querySelector( '[data-hplc-rm]' );
			if ( ! rm || ! rm.checked ) {
				used += parseInt( li.getAttribute( 'data-chars' ), 10 ) || 0;
			}
		} );
		var fmt = function ( n ) {
			return n.toLocaleString( document.documentElement.lang || undefined );
		};
		var bar = meter.querySelector( '.hplc-meter__bar i' );
		bar.style.width = Math.min( 100, Math.round( ( used * 100 ) / max ) ) + '%';
		meter.classList.toggle( 'is-over', used > max );
		meter.querySelector( '.hplc-meter__text' ).textContent = meter.getAttribute( 'data-label' ).replace( '%1$s', fmt( used ) ).replace( '%2$s', fmt( max ) );
	};
	if ( ai ) {
		ai.addEventListener( 'input', count );
	}
	document.querySelectorAll( '[data-hplc-rm]' ).forEach( function ( el ) {
		el.addEventListener( 'change', count );
	} );

	/* Texts currently set in Hupuna Care (public widget config, the same request the website makes). */
	var api = pv.getAttribute( 'data-api-base' );
	var key = pv.getAttribute( 'data-site-key' );
	if ( api && key && window.fetch ) {
		fetch( api + '/api/public/v1/web-chat/config?siteKey=' + encodeURIComponent( key ), { credentials: 'omit' } )
			.then( function ( r ) {
				return r.ok ? r.json() : null;
			} )
			.then( function ( j ) {
				var d = j && j.data;
				if ( ! d ) {
					return;
				}
				var a = d.appearance || {};
				care.title = a.title || care.title;
				care.subtitle = a.subtitle || care.subtitle;
				care.greeting = d.greeting || '';
				care.quick_replies = ( d.quickReplies || [] ).join( '\n' );
				if ( /^#[0-9a-f]{6}$/i.test( a.primaryColor || '' ) ) {
					pv.style.setProperty( '--hplc-brand', a.primaryColor );
				}
				render();
			} )
			.catch( function () {} );
	}

	render();
	count();
}() );

/**
 * Texts & AI tab: "Test the chat here" — loads the real widget of this website on the settings page and opens it.
 * "New conversation" forgets the saved chat of this browser (same key the website uses) and opens a fresh one.
 */
( function () {
	'use strict';

	var box = document.querySelector( '[data-hplc-testchat]' );
	var cfg = window.hplcTestChat;
	if ( ! box || ! cfg || ! cfg.src ) {
		return;
	}
	var openBtn = box.querySelector( '[data-hplc-test-open]' );
	var newBtn = box.querySelector( '[data-hplc-test-new]' );
	var status = box.querySelector( '[data-hplc-test-status]' );
	var form = box.closest( 'form' );
	var dirty = false;
	var loaded = false;
	var FLAG = 'hplc_test_open';

	var say = function ( text ) {
		status.textContent = text || '';
		status.hidden = ! text;
	};
	if ( form ) {
		form.addEventListener( 'input', function () {
			dirty = true;
		} );
	}

	var load = function () {
		if ( loaded ) {
			return;
		}
		loaded = true;
		window.HupunaChat = window.HupunaChat || {};
		window.HupunaChat.q = window.HupunaChat.q || [];
		window.HupunaChat.q.push( [ 'setContext', cfg.context ] );
		var s = document.createElement( 'script' );
		s.async = true;
		s.src = cfg.src;
		Object.keys( cfg.attrs || {} ).forEach( function ( k ) {
			s.setAttribute( k, String( cfg.attrs[ k ] ) );
		} );
		s.onerror = function () {
			loaded = false;
			say( box.getAttribute( 'data-msg-error' ) );
		};
		document.body.appendChild( s );
	};
	var open = function () {
		say( dirty ? box.getAttribute( 'data-msg-dirty' ) : '' );
		load();
		window.HupunaChat.q.push( [ 'open' ] );
	};

	openBtn.addEventListener( 'click', open );
	newBtn.addEventListener( 'click', function () {
		try {
			window.localStorage.removeItem( cfg.storageKey );
		} catch ( e ) {}
		if ( ! loaded ) {
			open();
			return;
		}
		// The widget is already running with the old conversation: reload the page and open a fresh one.
		try {
			window.sessionStorage.setItem( FLAG, '1' );
		} catch ( e ) {}
		window.location.reload();
	} );

	try {
		if ( '1' === window.sessionStorage.getItem( FLAG ) ) {
			window.sessionStorage.removeItem( FLAG );
			open();
		}
	} catch ( e ) {}
}() );

/* Display tab: staff photo picker (Media Library), shown next to staff replies in the chat window. */
( function () {
	'use strict';

	var box = document.querySelector( '[data-hplc-staff]' );
	if ( ! box ) {
		return;
	}
	var idInput = box.querySelector( '[data-hplc-staff-id]' );
	var pickBtn = box.querySelector( '[data-hplc-staff-pick]' );
	var clearBtn = box.querySelector( '[data-hplc-staff-clear]' );
	var imgBox = box.querySelector( '[data-hplc-staff-img]' );
	var frame = null;

	var set = function ( id, url ) {
		var child;
		idInput.value = String( id );
		if ( url ) {
			child = document.createElement( 'img' );
			child.src = url;
			child.alt = '';
		} else {
			child = document.createElement( 'span' );
			child.className = 'dashicons dashicons-businessperson';
		}
		imgBox.replaceChildren( child );
		clearBtn.hidden = ! url;
		pickBtn.textContent = url ? box.getAttribute( 'data-change' ) : box.getAttribute( 'data-choose' );
	};

	if ( pickBtn && window.wp && wp.media ) {
		pickBtn.addEventListener( 'click', function () {
			if ( ! frame ) {
				frame = wp.media( {
					title: box.getAttribute( 'data-title' ),
					button: { text: box.getAttribute( 'data-button' ) },
					library: { type: 'image' },
					multiple: false
				} );
				frame.on( 'select', function () {
					var a = frame.state().get( 'selection' ).first().toJSON();
					var url = a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url;
					if ( a.id && /^https?:\/\//i.test( url || '' ) ) {
						set( a.id, url );
					}
				} );
			}
			frame.open();
		} );
	}
	if ( clearBtn ) {
		clearBtn.addEventListener( 'click', function () {
			set( 0, '' );
			pickBtn.focus();
		} );
	}
}() );
/**
 * Connection tab: "Use https://…" fills the Hupuna Care address with the suggested live address.
 */
( function () {
	'use strict';

	document.querySelectorAll( '[data-hplc-fill]' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			var input = document.getElementById( b.getAttribute( 'data-hplc-fill' ) );
			if ( input ) {
				input.value = b.getAttribute( 'data-value' ) || '';
				input.focus();
			}
		} );
	} );
}() );

/**
 * Display tab: "Use one shared name for every staff member" turns the name box on / off.
 */
( function () {
	'use strict';

	var toggle = document.querySelector( '[data-hplc-alias]' );
	var input = document.querySelector( '[data-hplc-alias-name]' );
	if ( ! toggle || ! input ) {
		return;
	}
	toggle.addEventListener( 'change', function () {
		input.disabled = ! toggle.checked;
		if ( toggle.checked ) {
			input.focus();
		}
	} );
}() );

/**
 * "Where the chat appears" → "Show on every page": turn the chat on, untick every hidden page type, empty the
 * hidden addresses and choose computers and phones. Nothing is saved until "Save changes".
 */
( function () {
	'use strict';

	var card = document.querySelector( '[data-hplc-where]' );
	var btn = card && card.querySelector( '[data-hplc-show-all]' );
	if ( ! btn ) {
		return;
	}
	btn.addEventListener( 'click', function () {
		var on = card.querySelector( 'input[name="hplc[enabled]"]' );
		var device = card.querySelector( 'select[name="hplc[device]"]' );
		var urls = card.querySelector( 'textarea[name="hplc[exclude_urls]"]' );
		var note = card.querySelector( '[data-hplc-show-all-note]' );
		if ( on ) {
			on.checked = true;
		}
		card.querySelectorAll( 'input[name="hplc[hide_on][]"]' ).forEach( function ( box ) {
			box.checked = false;
		} );
		if ( device ) {
			device.value = 'all';
		}
		if ( urls ) {
			urls.value = '';
		}
		if ( note ) {
			note.hidden = false;
		}
	} );
}() );
