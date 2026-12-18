( function () {
	'use strict';

	mw.hook( 'wikipage.categories' ).add( function () {
		if ( mw.config.get( 'skin' ) !== 'vector-2022' ) {
			return;
		}
		const html = mw.config.get( 'wgClassAssignmentBlock' );
		const categories = document.querySelector( '#catlinks[data-mw-interface]' );
		if ( typeof html !== 'string' || !categories ) {
			return;
		}

		const previous = document.querySelector( '#etymology-catlinks[data-mw-interface]' );
		if ( previous ) {
			mw.hook( 'class.assignmentBlockBeforeReplace' ).fire( previous );
			previous.remove();
		}
		if ( html ) {
			// This is an escaped server-rendered block from the current save response.
			categories.after( ...$.parseHTML( html ) );
			mw.hook( 'class.assignmentBlock' ).fire();
		}
	} );
}() );
