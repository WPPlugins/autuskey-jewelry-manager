/* global autuskey_jlm_admin, ajaxurl, wp */
jQuery( function ( $ ) {
	'use strict';

	var settings = autuskey_jlm_admin;
	var frame;
	var tabs = $( '.jewelry-tab-link' );
	var purity = $( '#_jewelry_purity' );

	function activateTab( tab ) {
		tabs.removeClass( 'active' ).attr( { 'aria-selected': 'false', tabindex: '-1' } );
		tab.addClass( 'active' ).attr( { 'aria-selected': 'true', tabindex: '0' } );
		$( '.jewelry-tab-panel' ).removeClass( 'active' ).attr( 'aria-hidden', 'true' );
		$( tab.attr( 'href' ) ).addClass( 'active' ).attr( 'aria-hidden', 'false' );
	}

	$( '.jewelry-tabs-nav' ).attr( 'role', 'tablist' );
	$( '.jewelry-tab-panel' ).attr( 'role', 'tabpanel' );
	tabs.each( function () {
		var tab = $( this );
		var panelId = tab.attr( 'href' ).substring( 1 );
		tab.attr( { id: panelId + '-tab', role: 'tab', 'aria-controls': panelId } );
		$( '#' + panelId ).attr( 'aria-labelledby', panelId + '-tab' );
	} );
	tabs.on( 'click', function ( event ) {
		event.preventDefault();
		activateTab( $( this ) );
	} ).on( 'keydown', function ( event ) {
		var index = tabs.index( this );
		if ( 'ArrowLeft' === event.key || 'ArrowRight' === event.key ) {
			event.preventDefault();
			index = ( index + ( 'ArrowRight' === event.key ? 1 : -1 ) + tabs.length ) % tabs.length;
			tabs.eq( index ).trigger( 'focus' ).trigger( 'click' );
		} else if ( ' ' === event.key ) {
			event.preventDefault();
			$( this ).trigger( 'click' );
		}
	} );
	activateTab( tabs.first() );

	$( '#_is_jewelry_product' ).on( 'change', function () {
		$( '#jewelry-fields-container' ).toggle( this.checked );
	} ).trigger( 'change' );

	function populatePurity( selected ) {
		var metal = $( '#_jewelry_metal_type' ).val();
		purity.find( 'option:not(:first)' ).remove();
		$.each( settings.purity_options[ metal ] || [], function ( index, value ) {
			purity.append( $( '<option>' ).val( value ).text( value ) );
		} );
		purity.val( selected || '' );
		if ( null === purity.val() ) {
			purity.val( '' );
		}
	}
	populatePurity( purity.attr( 'data-saved-value' ) );
	$( '#_jewelry_metal_type' ).on( 'change', function () {
		populatePurity( '' );
	} );

	function calculateNetWeight() {
		var gross = parseFloat( $( '#_jewelry_gross_weight' ).val() ) || 0;
		var stoneInput = $( '#_jewelry_stone_weight' );
		var stone = parseFloat( stoneInput.val() ) || 0;
		stoneInput.attr( 'max', gross );
		$( '#_jewelry_net_weight' ).val( Math.max( 0, gross - stone ).toFixed( 2 ) );
	}
	$( '#_jewelry_gross_weight, #_jewelry_stone_weight' ).on( 'input', calculateNetWeight );
	calculateNetWeight();
	$( '#_jewelry_has_stone' ).on( 'change', function () {
		$( '#_jewelry_stone_type' ).closest( 'p' ).toggle( this.checked );
	} ).trigger( 'change' );

	function showCertificate( name ) {
		$( '#certificate_filename' ).empty()
			.append( $( '<strong>' ).text( name ) )
			.append( ' ' )
			.append( $( '<button>', { type: 'button', id: 'remove_certificate', class: 'button-link' } ).text( settings.remove_label ) );
	}
	$( '#upload_certificate_button' ).on( 'click', function ( event ) {
		event.preventDefault();
		if ( ! frame ) {
			frame = wp.media( {
				title: settings.upload_title,
				button: { text: settings.upload_button },
				multiple: false,
				library: { type: [ 'image', 'application/pdf' ] }
			} );
			frame.on( 'select', function () {
				var attachment = frame.state().get( 'selection' ).first().toJSON();
				$( '#_jewelry_certificate' ).val( attachment.id );
				showCertificate( attachment.filename );
			} );
		}
		frame.open();
	} );
	$( '#certificate_filename' ).on( 'click', '#remove_certificate', function () {
		$( '#_jewelry_certificate' ).val( '' );
		$( '#certificate_filename' ).empty();
	} );
	if ( $( '#_jewelry_certificate' ).val() ) {
		showCertificate( settings.certificate_label );
		$.post( ajaxurl, {
			action: 'autuskey_jlm_get_attachment_filename',
			attachment_id: $( '#_jewelry_certificate' ).val(),
			_wpnonce: settings.nonce
		} ).done( function ( response ) {
			if ( response.success ) {
				showCertificate( response.data );
			}
		} );
	}

	function updatePreview() {
		var type = $( '#_jewelry_making_charge_type' ).val();
		var valueInput = $( '#_jewelry_making_charge_value' );
		var value = parseFloat( valueInput.val() ) || 0;
		var base = parseFloat( $( '#_regular_price' ).val() ) || 0;
		var sale = parseFloat( $( '#_sale_price' ).val() );
		var now = new Date();
		var from = $( '#_sale_price_dates_from' ).val();
		var to = $( '#_sale_price_dates_to' ).val();
		valueInput.closest( 'p' ).toggle( 'default' !== type );
		if ( 'default' === type ) {
			type = settings.default_type;
			value = parseFloat( settings.default_value ) || 0;
		}
		if ( ! isNaN( sale ) && sale < base && ( ! from || now >= new Date( from + 'T00:00:00' ) ) && ( ! to || now <= new Date( to + 'T23:59:59' ) ) ) {
			base = sale;
		}
		var total = base + ( 'percentage' === type ? base * value / 100 : value );
		$( '#jewelry-charge-preview' ).text( 'variable' === $( '#product-type' ).val() ? settings.variation_preview : settings.preview_label + ' ' + total.toFixed( 2 ) );
	}
	$( '#_regular_price, #_sale_price, #_sale_price_dates_from, #_sale_price_dates_to, #_jewelry_making_charge_type, #_jewelry_making_charge_value, #product-type' ).on( 'input change', updatePreview );
	updatePreview();
} );
