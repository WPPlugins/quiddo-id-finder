( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.plugins || ! wp.element || ! wp.data ) {
		return;
	}

	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var strings = window.aviQuiddoEditor || {};
	var Slot = ( wp.editor && wp.editor.PluginPostStatusInfo ) || ( wp.editPost && wp.editPost.PluginPostStatusInfo );

	if ( ! Slot ) {
		return;
	}

	function copyText( text ) {
		if ( navigator.clipboard && window.isSecureContext ) {
			return navigator.clipboard.writeText( text );
		}
		return Promise.reject();
	}

	function IdPanel() {
		var copiedState = useState( false );
		var copied = copiedState[ 0 ];
		var setCopied = copiedState[ 1 ];

		var postId = wp.data.useSelect( function ( select ) {
			return select( 'core/editor' ).getCurrentPostId();
		}, [] );

		if ( ! postId ) {
			return null;
		}

		return el(
			Slot,
			{ className: 'avi-quiddo-editor' },
			el( 'span', null, ( strings.label || 'ID' ) + ':' ),
			el(
				'button',
				{
					type: 'button',
					className: 'avi-quiddo__copy' + ( copied ? ' is-copied' : '' ),
					title: strings.copy || 'Click to copy',
					onClick: function () {
						copyText( String( postId ) ).then( function () {
							setCopied( true );
							window.setTimeout( function () {
								setCopied( false );
							}, 1200 );
						} );
					}
				},
				copied ? ( strings.copied || 'Copied!' ) : String( postId )
			)
		);
	}

	wp.plugins.registerPlugin( 'avi-quiddo', { render: IdPanel } );
}( window.wp ) );
