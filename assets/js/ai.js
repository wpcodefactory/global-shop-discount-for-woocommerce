/**
 * Global Shop Discount for WooCommerce - AI: fills in the fields of the settings, nothing is saved
 *
 * @version 3.0.0
 * @since   3.0.0
 *
 * @author WPFactory
 */
jQuery( function ( $ ) {
	'use strict';

	var data    = window.alg_wc_gsd_ai;
	var $box    = $( '.alg-wc-gsd-ai' );
	var $prompt = $( '#alg-wc-gsd-ai-prompt' );
	var $create = $( '.alg-wc-gsd-ai-create' );
	var $undo   = $( '.alg-wc-gsd-ai-undo' );
	var $status = $( '.alg-wc-gsd-ai-status' );
	var before  = null;

	// Element ID => value. For a list: ID => name. Returns the old values.
	function set_fields( values ) {
		var old = {};
		$.each( values, function ( id, value ) {
			var element = document.getElementById( id );
			var $field  = $( element );
			if ( ! element ) {
				return;
			}
			if ( $field.is( ':checkbox' ) ) {
				old[ id ] = element.checked ? 'yes' : 'no';
				element.checked = 'yes' === value;
			} else if ( element.multiple ) {
				old[ id ] = {};
				$field.find( 'option:selected' ).each( function () {
					old[ id ][ this.value ] = this.text;
				} );
				$field.find( 'option' ).prop( 'selected', false );
				$.each( value, function ( key, name ) {
					var $option = $field.find( 'option' ).filter( function () {
						return this.value === String( key );
					} );
					if ( ! $option.length ) {
						$option = $( '<option>' ).val( key ).text( name ).appendTo( $field );
					}
					$option.prop( 'selected', true );
				} );
			} else {
				old[ id ] = $field.val();
				$field.val( value );
			}
			$field.trigger( 'change' );
		} );
		return old;
	}

	$create.on( 'click', function () {
		var values = $( '#mainform' ).find( '[name^="alg_wc_global_shop_discount_"]' ).serialize();
		$create.prop( 'disabled', true );
		$status.text( data.working );
		$.post( data.ajax_url, values + '&' + $.param( {
			action: $box.data( 'action' ),
			group: $box.data( 'group' ),
			nonce: data.nonce,
			prompt: $prompt.val()
		} ) )
			.done( function ( response ) {
				var result = ( response && response.data ) || {};
				$status.text( result.message || data.error );
				if ( result.pill ) {
					$box.closest( 'td' ).find( '.wpfactory-ai-pill' ).text( result.pill );
				}
				if ( response && response.success ) {
					before = set_fields( result.fields );
					$undo.prop( 'hidden', false );
				} else if ( result.link ) {
					$status.append( ' ', $( '<a>' ).attr( 'href', result.link ).text( result.link_text ) );
				}
			} )
			.fail( function () {
				$status.text( data.error );
			} )
			.always( function () {
				$create.prop( 'disabled', false );
			} );
	} );

	$undo.on( 'click', function () {
		set_fields( before );
		$undo.prop( 'hidden', true );
		$status.text( data.undone );
		$prompt.trigger( 'focus' );
	} );

	// Enter asks the AI, it does not save the settings.
	$prompt.on( 'keydown', function ( e ) {
		if ( 'Enter' === e.key ) {
			e.preventDefault();
			if ( ! $create.prop( 'disabled' ) ) {
				$create.trigger( 'click' );
			}
		}
	} );
} );
