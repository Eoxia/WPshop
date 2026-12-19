/**
 * Gestion JS de WPshop.
 *
 * @since   2.0.0
 * @version 2.0.0
 */
window.eoxiaJS.wpshop = {};
window.eoxiaJS.wpshopFrontend = {};

/**
 * La méthode "init" est appelé automatiquement par la lib JS de Eo-Framework
 *
 * @since   2.0.0
 * @version 2.0.0
 */
window.eoxiaJS.wpshop.init = function() {
	window.eoxiaJS.wpshop.event();

	if ( jQuery( '.wps-sync' ).length && ( typeof wps_auto_sync_list === 'undefined' || wps_auto_sync_list === 1 ) ) {
		jQuery( '.wps-sync' ).each( function() {
			var data = {
				action: 'check_sync_status',
				wp_id: jQuery( this ).find( '.button-synchro' ).data( 'wp-id' ),
				type: jQuery( this ).find( '.button-synchro' ).data( 'type' )
			};

			window.eoxiaJS.loader.display( jQuery( this ) );

			var _this = jQuery( this );

			// @todo: Handle fatal error or no response.
			jQuery.post( ajaxurl, data, function( response ) {
				window.eoxiaJS.loader.remove(_this);
				_this.replaceWith( response.data.view );

				if ( response.data.status && response.data.status.status_code == '0x1' ) {
					jQuery( '.table-row[data-id="' + response.data.id + '"] .reference-id li:last' ).remove();
				}
			} )
				.fail( function() {
					window.eoxiaJS.loader.remove(_this);
					_this.find( ".statut" ).attr( 'aria-label', '500 (Internal Server Error)' );
					_this.find( ".statut" ).addClass( 'statut-red' );
				} );
		} );
	}

	var isErpNoticeDismissed = false;
	try {
		isErpNoticeDismissed = ( '1' === sessionStorage.getItem( 'wps_erp_notice_dismissed' ) ) && window.location.search.indexOf( 'page=wps-settings' ) === -1;
	} catch ( e ) {}

	if ( ! isErpNoticeDismissed && jQuery( 'body' ).hasClass( 'wp-admin' ) ) {
		var data = {
			action: 'check_erp_statut',
			_wpnonce: scriptParams.check_erp_statut_nonce
		};

		jQuery.post( ajaxurl, data, function( response ) {
			if ( ! response.data.statut && response.data.view ) {
				if ( jQuery( '.wrap' ).length ) {
					jQuery( '.wrap' ).first().before( response.data.view );
				} else {
					jQuery( '#wpbody-content' ).prepend( response.data.view );
				}
			}
		} );
	}
};

/**
 * Les évènements du core.
 *
 * @since   2.3.0
 * @version 2.3.0
 */
window.eoxiaJS.wpshop.event = function() {
	jQuery( document ).on( 'click', '.wpeo-notification .notification-close', window.eoxiaJS.wpshop.close );
	jQuery( document ).on( 'change', '.wps-erp-never-remind', function() {
		var $checkbox = jQuery( this );
		if ( ! $checkbox.is( ':checked' ) ) {
			return;
		}
		var $notice = $checkbox.closest( '.wps-erp-notice' );
		jQuery.post( ajaxurl, {
			action: 'wps_dismiss_erp_notice',
			_wpnonce: $checkbox.data( 'nonce' )
		}, function() {
			$notice.fadeOut( 150, function() {
				jQuery( this ).remove();
			} );
			try {
				sessionStorage.setItem( 'wps_erp_notice_dismissed', '1' );
			} catch ( e ) {}
		} );
	} );
};

/**
 * Fait disparaitre la popup notification.
 *
 * @since   2.3.0
 * @version 2.3.0
 *
 * @param {ClickEvent}  event [displayBlockStock].
 */
window.eoxiaJS.wpshop.close = function( event) {
	jQuery( this ).closest( '.wpeo-notification' ).fadeOut();
};
