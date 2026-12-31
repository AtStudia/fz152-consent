( function ( w, d ) {
	'use strict';

	var cfg = w.fz152Config || {};
	var api = w.fz152;

	/* Banner */

	function initBanner() {
		var banner = d.getElementById( 'fz152-banner' );
		var reopen = d.getElementById( 'fz152-reopen' );
		if ( ! banner || ! api ) {
			return;
		}

		function open() {
			banner.hidden = false;
			if ( reopen ) {
				reopen.hidden = true;
			}
		}

		function close() {
			banner.hidden = true;
			if ( reopen ) {
				reopen.hidden = false;
			}
		}

		banner.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest( '[data-fz152-action]' );
			if ( ! btn ) {
				return;
			}
			close();
			api.setChoice( btn.getAttribute( 'data-fz152-action' ) );
		} );

		d.addEventListener( 'click', function ( e ) {
			var trigger = e.target.closest && e.target.closest( '.fz152-open-settings, a[href="#fz152-cookie"]' );
			if ( trigger ) {
				e.preventDefault();
				open();
				var first = banner.querySelector( 'button' );
				if ( first ) {
					first.focus();
				}
			}
		} );

		if ( api.getChoice() && location.hash !== '#fz152-cookie' ) {
			close();
		} else {
			open();
		}
	}

	/* Forms */

	var FIELD = 'fz152_consent';
	var state = new WeakMap();
	var counter = 0;

	var exclusions = ( cfg.exclusions || [] ).filter( function ( sel ) {
		try {
			d.querySelector( sel );
			return true;
		} catch ( e ) {
			return false;
		}
	} );

	var SEARCH = [
		'[role="search"]',
		'.search-form',
		'.searchform',
		'#searchform',
		'.wp-block-search',
		'.wp-block-search__button-inside',
		'.wp-block-search__button-outside',
		'.wp-block-search__no-button',
		'.woocommerce-product-search',
		'.elementor-search-form',
		'.e-search-form',
		'.et_pb_searchform',
		'.search',
		'[class*="search-form"]',
		'[class*="searchform"]',
		'[id*="search-form"]'
	].join( ',' );

	var LOGIN = [
		'#loginform',
		'.loginform',
		'.login-form',
		'#login-form',
		'.woocommerce-form-login',
		'form.login',
		'.elementor-login',
		'.um-login',
		'#pmpro_login_form',
		'.tml-login',
		'.edd_login',
		'#edd_login_form',
		'[class*="login-form"]',
		'[class*="form-login"]',
		'[id*="loginform"]'
	].join( ',' );

	var CART = '.woocommerce-cart-form, form.cart';
	var CATALOG = '.woocommerce-ordering, .searchandfilter';

	function visibleFields( form ) {
		return Array.prototype.filter.call( form.elements, function ( el ) {
			var t = ( el.type || '' ).toLowerCase();
			return el.name !== FIELD && [ 'hidden', 'submit', 'button', 'image', 'reset', 'fieldset' ].indexOf( t ) === -1;
		} );
	}

	function isSearch( form ) {
		if ( form.matches( SEARCH ) || form.closest( '.widget_search, .wp-block-search, .elementor-widget-search-form, .elementor-widget-search, .woocommerce-product-search' ) ) {
			return true;
		}
		var fields = visibleFields( form );
		var text = fields.filter( function ( el ) {
			return [ 'text', 'search', 'email', 'tel', 'url', 'password', 'textarea' ].indexOf( ( el.type || '' ).toLowerCase() ) !== -1;
		} );
		if ( text.length === 1 ) {
			var el = text[ 0 ];
			var name = ( el.name || '' ).toLowerCase();
			if ( name === 's' || el.type === 'search' ) {
				return true;
			}
			if ( ( form.method || '' ).toLowerCase() === 'get' && /^(q|query|search|keyword|keywords|s_q|search_query|term)$/.test( name ) ) {
				return true;
			}
		}
		return false;
	}

	function isLogin( form ) {
		var action = form.getAttribute( 'action' ) || '';
		if ( /wp-login\.php/i.test( action ) && ! /action=(register|lostpassword|resetpass|rp)/i.test( action ) ) {
			return true;
		}
		if ( form.matches( LOGIN ) || form.closest( '.elementor-widget-login, .wp-block-loginout, .um-login' ) ) {
			return true;
		}
		var els = form.elements;
		if ( els.namedItem( 'log' ) && els.namedItem( 'pwd' ) ) {
			return true;
		}
		if ( els.namedItem( 'woocommerce-login-nonce' ) || els.namedItem( 'login' ) && form.querySelector( 'input[type="password"]' ) ) {
			return true;
		}
		var ident = ( ( form.id || '' ) + ' ' + ( form.getAttribute( 'class' ) || '' ) + ' ' + ( form.getAttribute( 'name' ) || '' ) ).toLowerCase();
		if ( /(^|[\s_-])(login|signin|sign-in|log-in|auth)([\s_-]|$)/.test( ident ) && ! /regist|signup|sign-up/.test( ident ) && form.querySelector( 'input[type="password"]' ) ) {
			return true;
		}
		return false;
	}

	function isCart( form ) {
		return form.matches( CART );
	}

	function isCatalogControl( form ) {
		if ( form.matches( CATALOG ) ) {
			return true;
		}
		return !! form.querySelector( 'input[name="min_price"]' );
	}

	function isCustomExcluded( form ) {
		for ( var i = 0; i < exclusions.length; i++ ) {
			if ( form.matches( exclusions[ i ] ) ) {
				return true;
			}
		}
		return false;
	}

	function isExcluded( form ) {
		if ( form.closest( '#wpadminbar, #fz152-banner' ) || form.hasAttribute( 'data-fz152-ignore' ) ) {
			return true;
		}
		return isSearch( form ) || isLogin( form ) || isCart( form ) || isCatalogControl( form ) || isCustomExcluded( form );
	}

	function isVisible( el ) {
		return !! ( el.offsetWidth || el.offsetHeight || el.getClientRects().length );
	}

	function findSubmit( form ) {
		var list = Array.prototype.filter.call( form.elements, function ( el ) {
			var t = ( el.type || '' ).toLowerCase();
			return ( el.tagName === 'BUTTON' || el.tagName === 'INPUT' ) && ( t === 'submit' || t === 'image' );
		} );
		if ( ! list.length ) {
			list = Array.prototype.filter.call( form.querySelectorAll( 'button, input[type="button"], [role="button"]' ), function ( el ) {
				var ident = ( ( el.id || '' ) + ' ' + ( el.getAttribute( 'class' ) || '' ) + ' ' + ( el.getAttribute( 'name' ) || '' ) ).toLowerCase();
				return /submit|send/.test( ident ) && ! /next|prev/.test( ident );
			} );
		}
		if ( ! list.length ) {
			return null;
		}
		var visible = list.filter( isVisible );
		var pool = visible.length ? visible : list;
		return pool[ pool.length - 1 ];
	}

	function hiddenInput( form, name ) {
		var input = d.createElement( 'input' );
		input.type = 'hidden';
		input.name = name;
		input.value = '1';
		input.setAttribute( 'data-fz152-input', '1' );
		form.appendChild( input );
		return input;
	}

	function buildNotice( form ) {
		var id = 'fz152-consent-' + ( ++counter );
		var box = d.createElement( 'div' );
		box.className = 'fz152-consent';
		box.setAttribute( 'data-fz152-consent', '1' );

		var row = d.createElement( 'div' );
		row.className = 'fz152-consent__row';

		var input = d.createElement( 'input' );
		input.type = 'checkbox';
		input.className = 'fz152-consent__checkbox';
		input.name = FIELD;
		input.value = '1';
		input.id = id;
		input.checked = false;
		input.defaultChecked = false;
		input.required = true;
		input.setAttribute( 'autocomplete', 'off' );
		input.setAttribute( 'aria-required', 'true' );

		var label = d.createElement( 'label' );
		label.className = 'fz152-consent__label';
		label.htmlFor = id;
		label.innerHTML = cfg.formText || '';

		row.appendChild( input );
		row.appendChild( label );
		box.appendChild( row );

		var error = d.createElement( 'div' );
		error.className = 'fz152-consent__error';
		error.setAttribute( 'role', 'alert' );
		error.hidden = true;
		error.textContent = cfg.formError || '';
		box.appendChild( error );

		input.addEventListener( 'change', function () {
			var st = state.get( form );
			if ( st ) {
				st.checked = input.checked;
			}
			if ( input.checked ) {
				setError( box, false );
			}
		} );
		input.addEventListener( 'invalid', function ( e ) {
			e.preventDefault();
			setError( box, true );
		} );

		return box;
	}

	function setError( box, on ) {
		var error = box.querySelector( '.fz152-consent__error' );
		box.classList.toggle( 'fz152-consent--error', on );
		error.hidden = ! on;
	}

	function onlyHolds( parent, child ) {
		for ( var n = parent.firstChild; n; n = n.nextSibling ) {
			if ( n === child ) {
				continue;
			}
			if ( n.nodeType === 3 && n.textContent.trim() ) {
				return false;
			}
			if ( n.nodeType === 1 ) {
				if ( n.tagName === 'INPUT' && n.type === 'hidden' ) {
					continue;
				}
				if ( n.tagName === 'SCRIPT' || n.tagName === 'STYLE' || n.hasAttribute( 'data-fz152-consent' ) ) {
					continue;
				}
				return false;
			}
		}
		return true;
	}

	function inset( value ) {
		var n = parseFloat( value ) || 0;
		return ( n < 0 ? -n : 0 ) + 'px';
	}

	// Elementor forms use negative margins on the fields wrapper, which would push the notice outside the form.
	function fitElementor( box ) {
		var host = box.parentElement;
		if ( ! host || ! ( host.classList.contains( 'elementor-form-fields-wrapper' ) || host.classList.contains( 'e-form__step' ) ) ) {
			return;
		}
		var wrapper = host.closest( '.elementor-form-fields-wrapper' );
		if ( ! wrapper ) {
			return;
		}
		var cs = w.getComputedStyle( wrapper );
		box.classList.add( 'fz152-consent--elementor' );
		box.style.setProperty( '--fz152-inset-left', inset( cs.marginLeft ) );
		box.style.setProperty( '--fz152-inset-right', inset( cs.marginRight ) );
		box.style.setProperty( '--fz152-inset-bottom', inset( cs.marginBottom ) );
	}

	function refitElementor() {
		Array.prototype.forEach.call( d.querySelectorAll( '.elementor-form-fields-wrapper [data-fz152-consent]' ), fitElementor );
	}

	function place( form, submit, box ) {
		var anchor = submit;
		var parent = anchor.parentElement;

		// Step out of wrappers that only contain the button and would lay the notice out beside it.
		while ( parent && parent !== form && form.contains( parent ) && onlyHolds( parent, anchor ) ) {
			var cs = w.getComputedStyle( parent );
			var display = cs.display;
			var row = ( display.indexOf( 'flex' ) !== -1 && cs.flexDirection.indexOf( 'row' ) === 0 ) ||
				display.indexOf( 'grid' ) !== -1 || display.indexOf( 'inline' ) === 0 ||
				display.indexOf( 'table' ) === 0 || parent.tagName === 'P';
			if ( ! row ) {
				break;
			}
			anchor = parent;
			parent = anchor.parentElement;
		}

		anchor.insertAdjacentElement( 'afterend', box );
		fitElementor( box );

		var host = box.parentElement;
		if ( host ) {
			var hs = w.getComputedStyle( host );
			if ( hs.display.indexOf( 'flex' ) !== -1 && hs.flexDirection.indexOf( 'row' ) === 0 && hs.flexWrap === 'nowrap' ) {
				host.classList.add( 'fz152-consent-host' );
			}
		}

		if ( ! form.contains( box ) ) {
			if ( ! form.id ) {
				form.id = 'fz152-form-' + ( ++counter );
			}
			box.querySelector( 'input' ).setAttribute( 'form', form.id );
		}
	}

	function attach( form ) {
		if ( ! form || form.tagName !== 'FORM' ) {
			return null;
		}
		var st = state.get( form );
		if ( st && st.box && st.box.isConnected && st.submit.isConnected ) {
			return st;
		}

		if ( isExcluded( form ) ) {
			if ( st && st.box ) {
				st.box.remove();
			}
			Array.prototype.forEach.call( form.querySelectorAll( '[data-fz152-consent], input[name="fz152_form"]' ), function ( n ) { n.remove(); } );
			if ( isCustomExcluded( form ) && ! form.querySelector( 'input[name="fz152_exempt"]' ) ) {
				hiddenInput( form, 'fz152_exempt' );
			}
			state.delete( form );
			return null;
		}

		var submit = findSubmit( form );
		if ( ! submit ) {
			return null;
		}

		var existing = form.querySelectorAll( '[data-fz152-consent]' );
		var box = st && st.box ? st.box : null;
		for ( var i = 0; i < existing.length; i++ ) {
			if ( existing[ i ] !== box ) {
				existing[ i ].remove();
			}
		}
		if ( ! box ) {
			box = buildNotice( form );
		}
		var input = box.querySelector( 'input' );
		if ( st && st.checked ) {
			input.checked = true;
		}

		if ( ( form.getAttribute( 'method' ) || '' ).toLowerCase() !== 'get' && ! form.querySelector( 'input[name="fz152_form"]' ) ) {
			hiddenInput( form, 'fz152_form' );
		}

		place( form, submit, box );
		form.setAttribute( 'data-fz152-ready', '1' );

		st = { box: box, input: input, submit: submit, checked: input.checked };
		state.set( form, st );
		return st;
	}

	function scan( root ) {
		if ( root.tagName === 'FORM' ) {
			attach( root );
		}
		var forms = root.querySelectorAll ? root.querySelectorAll( 'form' ) : [];
		for ( var i = 0; i < forms.length; i++ ) {
			attach( forms[ i ] );
		}
	}

	function blocked( form ) {
		if ( d.readyState === 'loading' ) {
			return false;
		}
		var st = attach( form );
		if ( ! st ) {
			return false;
		}
		if ( st.input.checked ) {
			return false;
		}
		setError( st.box, true );
		try {
			st.input.focus( { preventScroll: true } );
			st.box.scrollIntoView( { block: 'nearest', behavior: 'smooth' } );
		} catch ( e ) {}
		return true;
	}

	function stop( e ) {
		e.preventDefault();
		e.stopImmediatePropagation();
		e.stopPropagation();
	}

	function formOf( el ) {
		return el.form || el.closest( 'form' );
	}

	function guardForms() {
		w.addEventListener( 'submit', function ( e ) {
			if ( e.target && e.target.tagName === 'FORM' && blocked( e.target ) ) {
				stop( e );
			}
		}, true );

		w.addEventListener( 'click', function ( e ) {
			var target = e.target;
			if ( ! target || ! target.closest ) {
				return;
			}
			var btn = target.closest( 'button, input[type="submit"], input[type="image"], input[type="button"], [role="button"]' );
			if ( ! btn ) {
				return;
			}
			var form = formOf( btn );
			if ( ! form ) {
				return;
			}
			var st = attach( form );
			if ( ! st ) {
				return;
			}
			var t = ( btn.type || '' ).toLowerCase();
			var isSubmit = btn === st.submit || ( ( btn.tagName === 'BUTTON' || btn.tagName === 'INPUT' ) && ( t === 'submit' || t === 'image' ) );
			if ( isSubmit && blocked( form ) ) {
				stop( e );
			}
		}, true );

		w.addEventListener( 'keydown', function ( e ) {
			if ( e.key !== 'Enter' || e.isComposing ) {
				return;
			}
			var el = e.target;
			if ( ! el || el.tagName !== 'INPUT' ) {
				return;
			}
			var t = ( el.type || '' ).toLowerCase();
			if ( [ 'button', 'reset', 'checkbox', 'radio', 'file' ].indexOf( t ) !== -1 ) {
				return;
			}
			var form = el.form;
			if ( form && blocked( form ) ) {
				stop( e );
			}
		}, true );

		var nativeSubmit = HTMLFormElement.prototype.submit;
		HTMLFormElement.prototype.submit = function () {
			if ( blocked( this ) ) {
				return;
			}
			return nativeSubmit.apply( this, arguments );
		};

		if ( HTMLFormElement.prototype.requestSubmit ) {
			var nativeRequest = HTMLFormElement.prototype.requestSubmit;
			HTMLFormElement.prototype.requestSubmit = function () {
				if ( blocked( this ) ) {
					return;
				}
				return nativeRequest.apply( this, arguments );
			};
		}

		d.addEventListener( 'reset', function ( e ) {
			var st = state.get( e.target );
			if ( st ) {
				st.checked = false;
				setError( st.box, false );
			}
		}, true );

	}

	function initForms() {
		scan( d );
		w.addEventListener( 'load', refitElementor );
		w.addEventListener( 'resize', refitElementor );

		var pending = false;
		var observer = new MutationObserver( function ( records ) {
			if ( pending ) {
				return;
			}
			for ( var i = 0; i < records.length; i++ ) {
				if ( records[ i ].addedNodes.length || records[ i ].removedNodes.length ) {
					pending = true;
					w.requestAnimationFrame( function () {
						pending = false;
						scan( d );
					} );
					return;
				}
			}
		} );
		observer.observe( d.documentElement, { childList: true, subtree: true } );
	}

	guardForms();

	function init() {
		initBanner();
		initForms();
	}

	if ( d.readyState === 'loading' ) {
		d.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}( window, document ) );
