( function ( w, d ) {
	'use strict';

	var cfg = w.fz152Boot;
	if ( ! cfg || w.fz152 ) {
		return;
	}

	var COOKIE = 'fz152_consent';
	var sources = cfg.sources.map( function ( s ) { return s.toLowerCase(); } );
	var cookieDesc = Object.getOwnPropertyDescriptor( Document.prototype, 'cookie' ) ||
		Object.getOwnPropertyDescriptor( HTMLDocument.prototype, 'cookie' );
	var rawGet = function () { return cookieDesc.get.call( d ); };
	var rawSet = function ( v ) { cookieDesc.set.call( d, v ); };

	function readChoice() {
		var m = rawGet().match( /(?:^|;\s*)fz152_consent=(accepted|rejected)/ );
		if ( m ) {
			return m[ 1 ];
		}
		try {
			var stored = JSON.parse( w.localStorage.getItem( COOKIE ) || 'null' );
			if ( stored && stored.expires > Date.now() && ( stored.value === 'accepted' || stored.value === 'rejected' ) ) {
				writeCookie( stored.value, Math.floor( ( stored.expires - Date.now() ) / 1000 ) );
				return stored.value;
			}
		} catch ( e ) {}
		return '';
	}

	function writeCookie( value, maxAge ) {
		rawSet( COOKIE + '=' + value + '; Max-Age=' + maxAge + '; Path=/; SameSite=Lax' + ( location.protocol === 'https:' ? '; Secure' : '' ) );
	}

	var choice = readChoice();
	var allowed = choice === 'accepted' || ( cfg.mode === 'opt_out' && choice !== 'rejected' );
	var ranTrackers = allowed;
	var counterIds = {};

	function isTrackerUrl( url ) {
		if ( ! url ) {
			return false;
		}
		url = String( url ).toLowerCase();
		for ( var i = 0; i < sources.length; i++ ) {
			if ( sources[ i ] && url.indexOf( sources[ i ] ) !== -1 ) {
				return true;
			}
		}
		return false;
	}

	var ymCall = /\bym\s*\(\s*["']?\d+["']?\s*,\s*["'](init|reachGoal|hit|params|userParams)["']/;

	function isTrackerCode( code ) {
		if ( ! code || code.length > 12000 ) {
			return false;
		}
		if ( isTrackerUrl( code ) || ymCall.test( code ) ) {
			return true;
		}
		for ( var i = 0; i < cfg.markers.length; i++ ) {
			if ( cfg.markers[ i ] && code.indexOf( cfg.markers[ i ] ) !== -1 ) {
				return true;
			}
		}
		return false;
	}

	function rememberCounters( text ) {
		if ( ! text ) {
			return;
		}
		var re = /(?:\bym\s*\(\s*["']?|yaCounter|tag\.js\?id=|mc\.yandex\.[a-z]+\/watch\/)(\d{4,})/g;
		var m;
		while ( ( m = re.exec( text ) ) ) {
			counterIds[ m[ 1 ] ] = true;
			if ( ! allowed ) {
				w[ 'disableYaCounter' + m[ 1 ] ] = true;
			}
		}
	}

	/* Cookies */

	function isAllowedCookie( name ) {
		for ( var i = 0; i < cfg.allowed.length; i++ ) {
			var rule = cfg.allowed[ i ];
			if ( rule.charAt( rule.length - 1 ) === '*' ) {
				if ( name.indexOf( rule.slice( 0, -1 ) ) === 0 ) {
					return true;
				}
			} else if ( rule === name ) {
				return true;
			}
		}
		return false;
	}

	function isTrackingCookie( name ) {
		for ( var i = 0; i < cfg.tracking.length; i++ ) {
			if ( name.indexOf( cfg.tracking[ i ] ) === 0 ) {
				return true;
			}
		}
		return false;
	}

	function isBlockedCookie( name ) {
		if ( allowed || isAllowedCookie( name ) ) {
			return false;
		}
		return choice === 'rejected' || isTrackingCookie( name );
	}

	try {
		Object.defineProperty( d, 'cookie', {
			configurable: true,
			get: rawGet,
			set: function ( value ) {
				var str = String( value );
				var name = str.split( '=' )[ 0 ].trim();
				if ( isBlockedCookie( name ) ) {
					return;
				}
				rawSet( str );
			}
		} );
	} catch ( e ) {}

	if ( w.cookieStore && w.cookieStore.set ) {
		var origStoreSet = w.cookieStore.set.bind( w.cookieStore );
		w.cookieStore.set = function ( nameOrOpts ) {
			var name = typeof nameOrOpts === 'string' ? nameOrOpts : nameOrOpts && nameOrOpts.name;
			if ( name && isBlockedCookie( String( name ) ) ) {
				return Promise.resolve();
			}
			return origStoreSet.apply( null, arguments );
		};
	}

	function deleteCookie( name ) {
		var host = location.hostname;
		var domains = [ '' ];
		if ( host.indexOf( '.' ) !== -1 && ! /^\d+(\.\d+){3}$/.test( host ) ) {
			var parts = host.split( '.' );
			for ( var i = 0; i < parts.length - 1; i++ ) {
				var dom = parts.slice( i ).join( '.' );
				domains.push( '; domain=' + dom, '; domain=.' + dom );
			}
		}
		var paths = [ '/' ];
		var segs = location.pathname.split( '/' ).filter( Boolean );
		var acc = '';
		for ( var j = 0; j < segs.length; j++ ) {
			acc += '/' + segs[ j ];
			paths.push( acc, acc + '/' );
		}
		for ( var a = 0; a < domains.length; a++ ) {
			for ( var b = 0; b < paths.length; b++ ) {
				rawSet( name + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=' + paths[ b ] + domains[ a ] );
			}
		}
	}

	function purge() {
		if ( allowed ) {
			return;
		}
		rawGet().split( ';' ).forEach( function ( pair ) {
			var name = pair.split( '=' )[ 0 ].trim();
			if ( name && isBlockedCookie( name ) ) {
				deleteCookie( name );
			}
		} );
		[ 'localStorage', 'sessionStorage' ].forEach( function ( store ) {
			try {
				var s = w[ store ];
				var keys = [];
				for ( var i = 0; i < s.length; i++ ) {
					keys.push( s.key( i ) );
				}
				keys.forEach( function ( k ) {
					if ( k && k.indexOf( 'fz152' ) !== 0 && isTrackingCookie( k ) ) {
						s.removeItem( k );
					}
				} );
			} catch ( e ) {}
		} );
	}

	/* Dynamic script insertion */

	function hold( el ) {
		if ( el.hasAttribute( 'data-fz152-blocked' ) || el.hasAttribute( 'data-fz152' ) ) {
			return;
		}
		var src = el.getAttribute( 'src' ) || '';
		var type = el.getAttribute( 'type' ) || '';
		rememberCounters( src + ' ' + el.textContent );
		el.setAttribute( 'data-fz152-blocked', '1' );
		el.setAttribute( 'data-fz152-type', type );
		if ( src ) {
			el.setAttribute( 'data-fz152-src', src );
			el.removeAttribute( 'src' );
		}
		el.setAttribute( 'type', 'text/plain' );
	}

	function inspect( node ) {
		if ( allowed || ! node || node.nodeType !== 1 && node.nodeType !== 11 ) {
			return;
		}
		if ( node.nodeName === 'SCRIPT' ) {
			if ( node.hasAttribute( 'data-fz152' ) || node.hasAttribute( 'data-fz152-blocked' ) ) {
				return;
			}
			var type = ( node.getAttribute( 'type' ) || '' ).toLowerCase();
			if ( type && type !== 'text/javascript' && type !== 'application/javascript' && type !== 'module' ) {
				return;
			}
			var src = node.getAttribute( 'src' );
			if ( src ? isTrackerUrl( src ) : isTrackerCode( node.textContent ) ) {
				hold( node );
			}
			return;
		}
		if ( ( node.nodeName === 'IMG' || node.nodeName === 'IFRAME' ) && isTrackerUrl( node.getAttribute( 'src' ) ) ) {
			node.setAttribute( 'data-fz152-src', node.getAttribute( 'src' ) );
			node.removeAttribute( 'src' );
			return;
		}
		if ( node.firstChild && node.querySelectorAll ) {
			var list = node.querySelectorAll( 'script, img, iframe' );
			for ( var i = 0; i < list.length; i++ ) {
				inspect( list[ i ] );
			}
		}
	}

	function wrapInsert( proto, method ) {
		var orig = proto[ method ];
		if ( typeof orig !== 'function' ) {
			return;
		}
		proto[ method ] = function () {
			if ( ! allowed ) {
				for ( var i = 0; i < arguments.length; i++ ) {
					inspect( arguments[ i ] );
				}
			}
			return orig.apply( this, arguments );
		};
	}

	[ 'appendChild', 'insertBefore', 'replaceChild' ].forEach( function ( m ) { wrapInsert( Node.prototype, m ); } );
	[ 'append', 'prepend', 'before', 'after', 'replaceWith', 'replaceChildren', 'insertAdjacentElement' ].forEach( function ( m ) {
		wrapInsert( Element.prototype, m );
	} );
	[ 'append', 'prepend' ].forEach( function ( m ) { wrapInsert( DocumentFragment.prototype, m ); } );

	function guardSrc( proto ) {
		var desc = Object.getOwnPropertyDescriptor( proto, 'src' );
		if ( ! desc || ! desc.set ) {
			return;
		}
		Object.defineProperty( proto, 'src', {
			configurable: true,
			enumerable: desc.enumerable,
			get: desc.get,
			set: function ( value ) {
				if ( ! allowed && isTrackerUrl( value ) ) {
					rememberCounters( String( value ) );
					if ( this.nodeName === 'SCRIPT' ) {
						if ( ! this.hasAttribute( 'data-fz152-blocked' ) ) {
							this.setAttribute( 'data-fz152-blocked', '1' );
							this.setAttribute( 'data-fz152-type', this.getAttribute( 'type' ) || '' );
							this.setAttribute( 'type', 'text/plain' );
						}
					}
					this.setAttribute( 'data-fz152-src', value );
					return;
				}
				desc.set.call( this, value );
			}
		} );
	}

	guardSrc( HTMLScriptElement.prototype );
	guardSrc( HTMLImageElement.prototype );
	guardSrc( HTMLIFrameElement.prototype );

	var origSetAttribute = Element.prototype.setAttribute;
	Element.prototype.setAttribute = function ( name, value ) {
		if ( ! allowed && typeof name === 'string' ) {
			var n = name.toLowerCase();
			var tag = this.nodeName;
			if ( n === 'src' && ( tag === 'SCRIPT' || tag === 'IMG' || tag === 'IFRAME' ) && isTrackerUrl( value ) ) {
				this.src = value;
				return;
			}
			if ( n === 'type' && tag === 'SCRIPT' && this.hasAttribute( 'data-fz152-blocked' ) && value !== 'text/plain' ) {
				origSetAttribute.call( this, 'data-fz152-type', value );
				return;
			}
			if ( n === 'href' && tag === 'LINK' && isTrackerUrl( value ) ) {
				origSetAttribute.call( this, 'data-fz152-href', value );
				return;
			}
		}
		return origSetAttribute.apply( this, arguments );
	};

	var typeDesc = Object.getOwnPropertyDescriptor( HTMLScriptElement.prototype, 'type' );
	if ( typeDesc && typeDesc.set ) {
		Object.defineProperty( HTMLScriptElement.prototype, 'type', {
			configurable: true,
			enumerable: typeDesc.enumerable,
			get: typeDesc.get,
			set: function ( value ) {
				if ( ! allowed && this.hasAttribute( 'data-fz152-blocked' ) ) {
					origSetAttribute.call( this, 'data-fz152-type', value );
					return;
				}
				typeDesc.set.call( this, value );
			}
		} );
	}

	[ 'write', 'writeln' ].forEach( function ( m ) {
		var orig = d[ m ];
		d[ m ] = function () {
			if ( ! allowed && isTrackerCode( Array.prototype.join.call( arguments, '' ) ) ) {
				return;
			}
			return orig.apply( this, arguments );
		};
	} );

	/* Network */

	if ( w.fetch ) {
		var origFetch = w.fetch;
		w.fetch = function ( input ) {
			var url = typeof input === 'string' ? input : ( input && input.url ) || String( input );
			if ( ! allowed && isTrackerUrl( url ) ) {
				return Promise.resolve( new Response( null, { status: 204 } ) );
			}
			return origFetch.apply( this, arguments );
		};
	}

	var origOpen = XMLHttpRequest.prototype.open;
	var origSend = XMLHttpRequest.prototype.send;
	XMLHttpRequest.prototype.open = function ( method, url ) {
		this.fz152Blocked = ! allowed && isTrackerUrl( url );
		return origOpen.apply( this, arguments );
	};
	XMLHttpRequest.prototype.send = function () {
		if ( this.fz152Blocked ) {
			return;
		}
		return origSend.apply( this, arguments );
	};

	if ( navigator.sendBeacon ) {
		var origBeacon = navigator.sendBeacon.bind( navigator );
		navigator.sendBeacon = function ( url, data ) {
			if ( ! allowed && isTrackerUrl( url ) ) {
				return true;
			}
			return origBeacon( url, data );
		};
	}

	/* Tracker globals */

	function noop() {}
	noop.fz152 = true;
	noop.a = [];

	function stubGlobals() {
		if ( ! w.ym || ! w.ym.fz152 ) {
			w.ym = noop;
		}
		Object.keys( counterIds ).forEach( function ( id ) {
			w[ 'disableYaCounter' + id ] = true;
		} );
	}

	function unstubGlobals() {
		if ( w.ym && w.ym.fz152 ) {
			delete w.ym;
		}
		Object.keys( counterIds ).forEach( function ( id ) {
			delete w[ 'disableYaCounter' + id ];
		} );
	}

	function stopRunning() {
		Object.keys( w ).forEach( function ( key ) {
			var m = /^yaCounter(\d+)$/.exec( key );
			if ( m ) {
				counterIds[ m[ 1 ] ] = true;
				try {
					if ( w[ key ] && typeof w[ key ].destruct === 'function' ) {
						w[ key ].destruct();
					}
				} catch ( e ) {}
			}
		} );
		try {
			if ( w.Ya && w.Ya._metrika && w.Ya._metrika.counters ) {
				Object.keys( w.Ya._metrika.counters ).forEach( function ( id ) {
					counterIds[ String( id ).split( ':' )[ 0 ] ] = true;
					var c = w.Ya._metrika.counters[ id ];
					if ( c && typeof c.destruct === 'function' ) {
						c.destruct();
					}
				} );
			}
		} catch ( e ) {}
		stubGlobals();
	}

	/* Releasing held scripts */

	function releaseOne( old ) {
		var s = d.createElement( 'script' );
		for ( var i = 0; i < old.attributes.length; i++ ) {
			var attr = old.attributes[ i ];
			if ( attr.name === 'type' || attr.name.indexOf( 'data-fz152' ) === 0 ) {
				continue;
			}
			s.setAttribute( attr.name, attr.value );
		}
		var type = old.getAttribute( 'data-fz152-type' ) || '';
		if ( type && type !== 'rocketlazyloadscript' && type !== 'litespeed/javascript' ) {
			s.setAttribute( 'type', type );
		}
		var src = old.getAttribute( 'data-fz152-src' );
		if ( src ) {
			if ( ! old.hasAttribute( 'async' ) ) {
				s.async = false;
			}
			s.src = src;
		}
		s.text = old.textContent;
		old.parentNode.replaceChild( s, old );
	}

	function release() {
		if ( ! allowed ) {
			return;
		}
		unstubGlobals();
		ranTrackers = true;
		var scripts = d.querySelectorAll( 'script[data-fz152-blocked]' );
		for ( var i = 0; i < scripts.length; i++ ) {
			releaseOne( scripts[ i ] );
		}
		var media = d.querySelectorAll( 'img[data-fz152-src], iframe[data-fz152-src]' );
		for ( var j = 0; j < media.length; j++ ) {
			media[ j ].setAttribute( 'src', media[ j ].getAttribute( 'data-fz152-src' ) );
			media[ j ].removeAttribute( 'data-fz152-src' );
		}
		var links = d.querySelectorAll( 'link[data-fz152-href]' );
		for ( var k = 0; k < links.length; k++ ) {
			links[ k ].setAttribute( 'href', links[ k ].getAttribute( 'data-fz152-href' ) );
			links[ k ].removeAttribute( 'data-fz152-href' );
		}
	}

	function onReady() {
		var scripts = d.querySelectorAll( 'script[data-fz152-blocked]' );
		for ( var i = 0; i < scripts.length; i++ ) {
			rememberCounters( ( scripts[ i ].getAttribute( 'data-fz152-src' ) || '' ) + ' ' + scripts[ i ].textContent );
		}
		if ( allowed ) {
			release();
		} else {
			purge();
		}
	}

	if ( ! allowed ) {
		stubGlobals();
		purge();
	}

	if ( d.readyState === 'loading' ) {
		d.addEventListener( 'DOMContentLoaded', onReady );
	} else {
		onReady();
	}
	w.addEventListener( 'load', function () {
		if ( allowed ) {
			release();
		} else {
			purge();
		}
	} );

	function setChoice( value ) {
		var maxAge = cfg.days * 86400;
		writeCookie( value, maxAge );
		try {
			w.localStorage.setItem( COOKIE, JSON.stringify( { value: value, expires: Date.now() + maxAge * 1000 } ) );
		} catch ( e ) {}

		choice = value;
		if ( value === 'accepted' ) {
			allowed = true;
			release();
		} else {
			var wasRunning = allowed || ranTrackers;
			allowed = false;
			stopRunning();
			purge();
			if ( wasRunning ) {
				// Reload so trackers that already started are fully unloaded.
				location.reload();
				return;
			}
		}
		try {
			d.dispatchEvent( new CustomEvent( 'fz152:change', { detail: { choice: value } } ) );
		} catch ( e ) {}
	}

	w.fz152 = {
		getChoice: function () { return choice; },
		isAllowed: function () { return allowed; },
		setChoice: setChoice,
		purge: purge
	};
}( window, document ) );
