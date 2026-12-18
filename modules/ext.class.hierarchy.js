( function () {
	'use strict';

	const states = new WeakMap();
	const selector = '.class-hierarchy-toggle';
	let categoryBlock = null;

	function cancel( block ) {
		const state = states.get( block );
		if ( state && state.api ) {
			const api = state.api;
			state.api = null;
			api.abort();
		}
		states.delete( block );
	}

	function clearCategory() {
		if ( categoryBlock ) {
			cancel( categoryBlock );
			categoryBlock.classList.remove( 'class-category-hierarchy-open' );
			categoryBlock.querySelectorAll( '.class-category-hierarchy-host' ).forEach(
				( group ) => group.classList.remove( 'class-category-hierarchy-host' )
			);
			categoryBlock.querySelectorAll( '[data-class-hierarchy-type="category"], .class-category-hierarchy-panel' ).forEach(
				( element ) => element.remove()
			);
		}
		categoryBlock = null;
	}

	function initializeCategory( reset = false ) {
		const pageId = Number( mw.config.get( 'wgClassCategoryHierarchy' ) );
		const block = document.querySelector( '#catlinks[data-mw-interface]' );
		if ( reset || categoryBlock !== block ) {
			clearCategory();
		}
		if ( !pageId || !block || document.documentElement.classList.contains( 've-active' ) ||
			block.classList.contains( 'catlinks-allhidden' ) ) {
			return;
		}
		if ( categoryBlock === block && block.querySelector( '[data-class-hierarchy-type="category"]' ) ) {
			return;
		}
		// VE can clone the previous element's classes before replacing its children.
		block.classList.remove( 'class-category-hierarchy-open' );
		const normal = block.querySelector( '#mw-normal-catlinks' );
		const hidden = block.querySelector( '#mw-hidden-catlinks:not(.mw-hidden-cats-hidden)' );
		// Respect the native visible group; leave the hidden-only collapsed block alone.
		const hasCategory = ( group ) => group && Array.from( group.querySelectorAll( ':scope > ul > li a[title]' ) )
			.some( ( link ) => {
				const title = mw.Title.newFromText( link.getAttribute( 'title' ) );
				return title && title.getNamespaceId() === 14;
			} );
		const group = hasCategory( normal ) ? normal : hasCategory( hidden ) ? hidden : null;
		if ( !group ) {
			return;
		}
		const button = document.createElement( 'button' );
		button.type = 'button';
		button.className = 'aew-collapsible-toggle mw-collapsible-toggle mw-collapsible-toggle-collapsed class-hierarchy-toggle';
		button.dataset.classPageid = String( pageId );
		button.dataset.classHierarchyType = 'category';
		button.setAttribute( 'aria-expanded', 'false' );
		button.setAttribute( 'aria-controls', 'class-category-hierarchy-panel' );
		button.setAttribute( 'aria-label', mw.msg( 'class-category-hierarchy-open' ) );
		button.title = mw.msg( 'class-category-hierarchy-open' );
		button.textContent = mw.msg( 'class-hierarchy-expand-symbol' );
		const panel = document.createElement( 'div' );
		panel.id = 'class-category-hierarchy-panel';
		panel.className = 'class-hierarchy-panel class-category-hierarchy-panel';
		panel.hidden = true;
		group.classList.add( 'class-category-hierarchy-host' );
		// Keep the native horizontal list and its editing controls before the toggle.
		group.append( button, panel );
		categoryBlock = block;
	}

	function initialize() {
		document.querySelectorAll( '#etymology-catlinks ' + selector ).forEach( ( button ) => {
			button.hidden = false;
		} );
		initializeCategory();
	}

	function setStatus( panel, message ) {
		const status = document.createElement( 'div' );
		status.setAttribute( 'role', 'status' );
		status.textContent = message;
		panel.replaceChildren( status );
	}

	function load( block, button, panel, state ) {
		if ( state.loading || state.loaded ) {
			return;
		}
		state.loading = true;
		panel.setAttribute( 'aria-busy', 'true' );
		setStatus( panel, mw.msg( 'class-hierarchy-loading' ) );
		const api = new mw.Api();
		state.api = api;
		api.get( {
			action: 'classhierarchy',
			type: button.dataset.classHierarchyType || 'class',
			pageid: Number( button.dataset.classPageid ),
			formatversion: 2
		} ).then( ( result ) => {
			if ( !block.isConnected || state.api !== api ) {
				return;
			}
			const data = result.classhierarchy;
			if ( !data || typeof data.html !== 'string' ) {
				throw new Error( 'Invalid hierarchy response' );
			}
			// This is escaped server-rendered HTML from the extension's own read API.
			panel.replaceChildren( ...$.parseHTML( data.html ) );
			if ( data.count === 0 && data.complete ) {
				const note = document.createElement( 'div' );
				note.setAttribute( 'role', 'status' );
				note.textContent = mw.msg( button.dataset.classHierarchyType === 'category' ?
					'class-category-hierarchy-empty-index' : 'class-hierarchy-empty-index' );
				panel.prepend( note );
			}
			state.loaded = true;
		} ).catch( () => {
			if ( !block.isConnected || state.api !== api ) {
				return;
			}
			setStatus( panel, mw.msg( 'class-hierarchy-error' ) );
			const retry = document.createElement( 'button' );
			retry.type = 'button';
			retry.textContent = mw.msg( 'class-hierarchy-retry' );
			retry.addEventListener( 'click', () => load( block, button, panel, state ) );
			panel.append( retry );
		} ).always( () => {
			if ( state.api === api ) {
				state.loading = false;
				panel.removeAttribute( 'aria-busy' );
			}
		} );
	}

	document.addEventListener( 'click', ( event ) => {
		const button = event.target.closest( selector );
		if ( !button ) {
			return;
		}
		const isCategory = button.dataset.classHierarchyType === 'category';
		const block = button.closest( isCategory ? '#catlinks' : '#etymology-catlinks' );
		const panel = block && block.querySelector( '.class-hierarchy-panel' );
		const direct = block && block.querySelector( '.class-direct-assignments' );
		if ( !panel || ( !isCategory && !direct ) ) {
			return;
		}
		let state = states.get( block );
		if ( !state ) {
			state = { loaded: false, loading: false, api: null };
			states.set( block, state );
		}
		const open = button.getAttribute( 'aria-expanded' ) !== 'true';
		button.setAttribute( 'aria-expanded', String( open ) );
		button.classList.toggle( 'mw-collapsible-toggle-expanded', open );
		button.classList.toggle( 'mw-collapsible-toggle-collapsed', !open );
		const prefix = isCategory ? 'class-category-hierarchy' : 'class-hierarchy';
		const label = mw.msg( prefix + ( open ? '-close' : '-open' ) );
		button.setAttribute( 'aria-label', label );
		button.title = label;
		button.textContent = mw.msg( open ? 'class-hierarchy-collapse-symbol' : 'class-hierarchy-expand-symbol' );
		if ( isCategory ) {
			// Do not remove or rewrite the native lists or their editing controls.
			block.classList.toggle( 'class-category-hierarchy-open', open );
		} else {
			direct.hidden = open;
		}
		panel.hidden = !open;
		if ( open ) {
			load( block, button, panel, state );
		}
	} );

	mw.hook( 'class.assignmentBlockBeforeReplace' ).add( cancel );
	mw.hook( 'wikipage.categories' ).add( () => {
		// Native hooks can run while the replacement is still detached.
		clearCategory();
		setTimeout( initializeCategory, 0 );
	} );
	mw.hook( 've.activationComplete' ).add( clearCategory );
	mw.hook( 've.deactivationComplete' ).add( () => setTimeout( initializeCategory, 0 ) );
	mw.hook( 'class.assignmentBlock' ).add( initialize );
	mw.hook( 'wikipage.content' ).add( initialize );
	$( initialize );
}() );
