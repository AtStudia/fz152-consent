( function ( $ ) {
	'use strict';

	$( function () {
		$( '.fz152-color' ).wpColorPicker();

		var $tabs = $( '.fz152-admin .nav-tab' );
		var $panels = $( '.fz152-tab' );

		function show( id ) {
			if ( ! $( '#fz152-tab-' + id ).length ) {
				id = $tabs.first().data( 'tab' );
			}
			$tabs.removeClass( 'nav-tab-active' ).filter( '[data-tab="' + id + '"]' ).addClass( 'nav-tab-active' );
			$panels.hide();
			$( '#fz152-tab-' + id ).show();
			try {
				window.sessionStorage.setItem( 'fz152Tab', id );
			} catch ( e ) {}
		}

		$tabs.on( 'click', function ( e ) {
			e.preventDefault();
			show( $( this ).data( 'tab' ) );
		} );

		// Reveal the tab that contains an invalid field.
		$( '.fz152-admin form' )[ 0 ].addEventListener( 'invalid', function ( e ) {
			var panel = $( e.target ).closest( '.fz152-tab' );
			if ( panel.length && ! panel.is( ':visible' ) ) {
				show( panel.attr( 'id' ).replace( 'fz152-tab-', '' ) );
			}
		}, true );

		var saved = '';
		try {
			saved = window.sessionStorage.getItem( 'fz152Tab' ) || '';
		} catch ( e ) {}
		show( saved );
	} );
}( jQuery ) );
