/* global wlPerfectum, jQuery */
(function ($) {
	'use strict';

	var $formsList = $( '#wl-forms-list' );

	// ----------------------------------------------------------------
	// Helpers: get next available index
	// ----------------------------------------------------------------
	function nextFormIndex() {
		var max = -1;
		$formsList.find( '.wl-form-block' ).each( function () {
			var idx = parseInt( $( this ).data( 'index' ), 10 );
			if (idx > max) {
				max = idx;
			}
		} );
		return max + 1;
	}

	function nextRowIndex($table) {
		var max = -1;
		$table.find( '.wl-field-row' ).each( function () {
			// extract row index from any input name attr: crm_field[formIdx][rowIdx]
			var name = $( this ).find( 'input[name^="crm_field"]' ).attr( 'name' ) || '';
			var m = name.match( /\[(\d+)\]$/ );
			if (m) {
				var idx = parseInt( m[1], 10 );
				if (idx > max) {
					max = idx;
				}
			}
		} );
		return max + 1;
	}

	// ----------------------------------------------------------------
	// Add form block
	// ----------------------------------------------------------------
	$( '#wl-add-form' ).on( 'click', function () {
		var newIndex = nextFormIndex();
		var tpl = $( '#wl-form-template' ).html();

		// Replace placeholder index with real index (as string to avoid regex issues)
		tpl = tpl.split( '__INDEX__' ).join( newIndex );

		var $block = $( tpl );
		// Newly added form should be expanded for editing.
		$block.removeClass( 'is-collapsed' );
		$block.find( '.wl-toggle-form' ).text( wlPerfectum.collapse ).attr( 'aria-expanded', 'true' );
		$formsList.append( $block );
		bindBlock( $block );
	} );

	// ----------------------------------------------------------------
	// Remove form block
	// ----------------------------------------------------------------
	$formsList.on( 'click', '.wl-remove-form', function () {
		if (!confirm( wlPerfectum.confirmDel )) {
			return;
		}
		$( this ).closest( '.wl-form-block' ).remove();
	} );

	// ----------------------------------------------------------------
	// Toggle collapse
	// ----------------------------------------------------------------
	$formsList.on( 'click', '.wl-toggle-form', function () {
		var $block = $( this ).closest( '.wl-form-block' );
		$block.toggleClass( 'is-collapsed' );
		var collapsed = $block.hasClass( 'is-collapsed' );
		$( this ).text( collapsed ? wlPerfectum.expand : wlPerfectum.collapse ).attr( 'aria-expanded', collapsed ? 'false' : 'true' );
	} );

	// ----------------------------------------------------------------
	// Update form block title on select change
	// ----------------------------------------------------------------
	$formsList.on( 'change', '.wl-select-form-id', function () {
		var $option = $( this ).find( 'option:selected' );
		var title = $option.text() || wlPerfectum.newForm;
		$( this ).closest( '.wl-form-block' ).find( '.wl-form-block__title' ).text( title );
	} );

	// ----------------------------------------------------------------
	// Add field row
	// ----------------------------------------------------------------
	$formsList.on( 'click', '.wl-add-field', function () {
		var $table = $( this ).closest( '.wl-field-map' );
		var formIndex = $table.data( 'index' );
		var rowIndex = nextRowIndex( $table );
		var tpl = $( '#wl-field-row-template' ).html();

		tpl = tpl.split( '__INDEX__' ).join( formIndex ).split( '__ROW__' ).join( rowIndex );
		$table.find( '.wl-field-rows' ).append( tpl );
	} );

	// ----------------------------------------------------------------
	// Remove field row
	// ----------------------------------------------------------------
	$formsList.on( 'click', '.wl-remove-field', function () {
		$( this ).closest( '.wl-field-row' ).remove();
	} );

	// ----------------------------------------------------------------
	// Bind events to existing blocks on page load
	// ----------------------------------------------------------------
	function bindBlock($block) {
		// nothing extra needed — delegation handles it
		void $block;
	}

	$formsList.find( '.wl-form-block' ).each( function () {
		bindBlock( $( this ) );
	} );

})( jQuery );
