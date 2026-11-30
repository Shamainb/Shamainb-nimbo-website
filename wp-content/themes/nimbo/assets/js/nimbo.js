/* Nimbo homepage effects. Everything still works and reads fine without this file. */
( function () {
	var reduce = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	if ( 'IntersectionObserver' in window ) {
		document.documentElement.classList.add( 'n-js' );
	}

	// Wordmark: letters rise in one by one; the second line is teal.
	var wm = document.querySelector( '.n-wordmark' );
	if ( wm && ! reduce && ! wm.querySelector( '.n-ch' ) ) {
		if ( ! wm.getAttribute( 'aria-label' ) ) {
			var lbl = document.createElement( 'div' );
			lbl.innerHTML = wm.innerHTML.replace( /<br\s*\/?>/gi, ' ' );
			wm.setAttribute( 'aria-label', lbl.textContent.replace( /\s+/g, ' ' ).trim() );
		}
		// The hidden description stays in the aria-label; only the visible words are split.
		Array.prototype.forEach.call( wm.querySelectorAll( '.screen-reader-text' ), function ( s ) { s.remove(); } );
		var lines = wm.innerHTML.split( /<br\s*\/?>/i );
		var n = 0;
		wm.innerHTML = lines.map( function ( line, k ) {
			var txt = document.createElement( 'div' );
			txt.innerHTML = line;
			return Array.from( txt.textContent ).map( function ( c ) {
				return '<span aria-hidden="true" class="n-ch' + ( k ? ' n-ag' : '' ) + '" style="animation-delay:' + ( n++ * 60 ) + 'ms">' + c.replace( '&', '&amp;' ).replace( '<', '&lt;' ) + '</span>';
			} ).join( '' );
		} ).join( '<br>' );
	} else if ( wm ) {
		wm.innerHTML = wm.innerHTML.replace( /<br\s*\/?>(.*)$/i, '<br><span class="n-ag">$1</span>' );
	}

	// Floating WhatsApp button: step aside while the contact section is on screen.
	var fab = document.querySelector( '.n-wa-float' );
	var contact = document.getElementById( 'contact' );
	if ( fab && contact && 'IntersectionObserver' in window ) {
		new IntersectionObserver( function ( entries ) {
			fab.classList.toggle( 'is-hidden', entries[0].isIntersecting );
		}, { threshold: 0.15 } ).observe( contact );
	}

	if ( reduce ) {
		return;
	}

	// Reveal sections as they scroll into view (only ones below the fold).
	if ( 'IntersectionObserver' in window ) {
		var els = Array.prototype.filter.call( document.querySelectorAll( '.n-rv' ), function ( el ) {
			return el.getBoundingClientRect().top > window.innerHeight * 0.9;
		} );
		var io = new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( e ) {
				if ( e.isIntersecting ) {
					e.target.classList.remove( 'n-pre' );
					io.unobserve( e.target );
				}
			} );
		}, { threshold: 0.15 } );
		els.forEach( function ( el ) {
			el.classList.add( 'n-pre' );
			io.observe( el );
		} );
		setTimeout( function () {
			els.forEach( function ( el ) { el.classList.remove( 'n-pre' ); } );
		}, 6000 );
	}

	// Timeline: the line fills in when the section comes into view.
	var tl = document.querySelector( '.n-tl' );
	if ( tl && 'IntersectionObserver' in window ) {
		tl.style.setProperty( '--fill', 0 );
		var tio = new IntersectionObserver( function ( entries ) {
			if ( entries[0].isIntersecting ) {
				tl.style.setProperty( '--fill', 1 );
				setTimeout( function () { tl.classList.add( 'is-done' ); }, 1500 );
				tio.disconnect();
			}
		}, { threshold: 0.35 } );
		tio.observe( tl );
	}

	// Living icons: play only while on screen; hover or tap replays from the start.
	var holders = document.querySelectorAll( '.n-st, .n-reason' );
	if ( 'IntersectionObserver' in window ) {
		var lio = new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( e ) { e.target.classList.toggle( 'is-live', e.isIntersecting ); } );
		}, { threshold: 0.3 } );
		holders.forEach( function ( h ) { lio.observe( h ); } );
	}
	holders.forEach( function ( h ) {
		var replay = function () {
			var svg = h.querySelector( '.n-anim' );
			if ( ! svg ) { return; }
			svg.querySelectorAll( '*' ).forEach( function ( el ) { el.style.animation = 'none'; } );
			void svg.getBoundingClientRect();
			svg.querySelectorAll( '*' ).forEach( function ( el ) { el.style.animation = ''; } );
		};
		h.addEventListener( 'mouseenter', replay );
		h.addEventListener( 'click', replay );
	} );

	// Hero: cyan light follows the pointer, phones tilt gently.
	var hero = document.querySelector( '.n-hero' );
	var tilt = document.querySelector( '.n-tilt' );
	if ( hero && window.matchMedia( '(pointer: fine)' ).matches ) {
		hero.addEventListener( 'pointermove', function ( e ) {
			var r = hero.getBoundingClientRect();
			var x = e.clientX - r.left;
			var y = e.clientY - r.top;
			hero.style.setProperty( '--sx', ( x - 120 ) + 'px' );
			hero.style.setProperty( '--sy', ( y - 100 ) + 'px' );
			if ( tilt ) {
				tilt.style.transform = 'rotateY(' + ( ( x / r.width - 0.5 ) * 10 ) + 'deg) rotateX(' + ( -( y / r.height - 0.5 ) * 8 ) + 'deg)';
			}
		} );
	}
}() );
