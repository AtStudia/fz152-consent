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

		var $form = $( '.fz152-admin form' );
		var $last = $( '.fz152-doc__template' ).first();

		function preview( $doc ) {
			var $btn = $doc.find( '.fz152-doc__preview-btn' );
			var data = $form.find( '[name^="fz152_settings["]' ).serialize() + '&' + $.param( {
				action: 'fz152_preview_document',
				nonce: window.fz152Admin.nonce,
				doc: $doc.data( 'doc' )
			} );
			$btn.prop( 'disabled', true );
			$.post( window.ajaxurl, data ).done( function ( res ) {
				if ( res && res.success ) {
					$doc.find( '.fz152-doc__preview' ).html( res.data.html );
					$doc.find( '.fz152-doc__status' ).html( res.data.status );
				}
			} ).fail( function () {
				window.alert( 'Не удалось построить предпросмотр.' );
			} ).always( function () {
				$btn.prop( 'disabled', false );
			} );
		}

		$( '.fz152-doc__template' ).on( 'focus', function () {
			$last = $( this );
		} );

		$( '.fz152-doc__preview-btn' ).on( 'click', function () {
			preview( $( this ).closest( '.fz152-doc' ) );
		} );

		$( '.fz152-doc__reset' ).on( 'click', function () {
			var $doc = $( this ).closest( '.fz152-doc' );
			var $tpl = $doc.find( '.fz152-doc__template' );
			if ( $tpl.val() !== $tpl.attr( 'data-default' ) && ! window.confirm( 'Заменить шаблон текстом по умолчанию? Изменение сохранится после сохранения настроек.' ) ) {
				return;
			}
			$tpl.val( $tpl.attr( 'data-default' ) );
			preview( $doc );
		} );

		$( '.fz152-doc__publish' ).on( 'click', function ( e ) {
			if ( ! window.confirm( 'Заменить содержимое страницы сформированным текстом?' ) ) {
				e.preventDefault();
			}
		} );

		$( '.fz152-insert' ).on( 'click', function () {
			var el = $last[ 0 ];
			var token = $( this ).attr( 'data-token' );
			el.setRangeText( token, el.selectionStart, el.selectionEnd, 'end' );
			el.focus();
		} );

		$tabs.filter( '[data-tab="documents"]' ).on( 'click', function () {
			$( '.fz152-doc' ).each( function () {
				preview( $( this ) );
			} );
		} );
	} );
}( jQuery ) );
