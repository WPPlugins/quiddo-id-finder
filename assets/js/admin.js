( function () {
	'use strict';

	var strings = window.aviQuiddo || { copied: 'Copied!' };

	function copyText( text ) {
		if ( navigator.clipboard && window.isSecureContext ) {
			return navigator.clipboard.writeText( text );
		}

		return new Promise( function ( resolve, reject ) {
			var field = document.createElement( 'textarea' );
			field.value = text;
			field.setAttribute( 'readonly', '' );
			field.style.position = 'fixed';
			field.style.opacity = '0';
			document.body.appendChild( field );
			field.select();
			try {
				if ( document.execCommand( 'copy' ) ) {
					resolve();
				} else {
					reject();
				}
			} catch ( e ) {
				reject( e );
			}
			document.body.removeChild( field );
		} );
	}

	function flash( element, original, button ) {
		element.textContent = strings.copied;
		if ( button ) {
			button.classList.add( 'is-copied' );
		}
		window.setTimeout( function () {
			element.textContent = original;
			if ( button ) {
				button.classList.remove( 'is-copied' );
			}
		}, 1200 );
	}

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '.avi-quiddo__copy' );
		var barLink = event.target.closest( '#wp-admin-bar-avi-quiddo > a' );
		var label;
		var id;
		var original;

		if ( button ) {
			event.preventDefault();
			id = button.getAttribute( 'data-avi-id' );
			original = button.textContent;
			copyText( id ).then( function () {
				flash( button, original, button );
			} );
		} else if ( barLink ) {
			event.preventDefault();
			label = barLink.querySelector( '[data-avi-id]' );
			if ( label ) {
				original = label.textContent;
				copyText( label.getAttribute( 'data-avi-id' ) ).then( function () {
					flash( label, original, null );
				} );
			}
		}
	} );
}() );
