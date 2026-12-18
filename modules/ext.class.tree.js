( function () {
	'use strict';
	const root = document.getElementById( 'etymology-members' );
	if ( !root ) {
		return;
	}
	const maxDepth = 40;
	function initialize( container ) {
		container.querySelectorAll( '.class-tree-toggle' ).forEach( ( button ) => {
			if ( !button.hidden ) {
				return;
			}
			const node = button.closest( '.class-tree-node' );
			const id = node.dataset.classId;
			let ancestor = node.parentElement.closest( '.class-tree-node' );
			let depth = 1;
			let cycle = id === root.dataset.classRootId;
			while ( ancestor ) {
				cycle = cycle || ancestor.dataset.classId === id;
				depth++;
				ancestor = ancestor.parentElement.closest( '.class-tree-node' );
			}
			if ( cycle || depth >= maxDepth ) {
				const note = document.createElement( 'small' );
				note.className = 'class-tree-boundary';
				note.textContent = ' ' + mw.msg( cycle ? 'class-hierarchy-cycle' : 'class-tree-depth' );
				button.remove();
				node.append( note );
			} else {
				button.hidden = false;
			}
		} );
	}
	function message( panel, key ) {
		const status = document.createElement( 'div' );
		status.setAttribute( 'role', 'status' );
		status.textContent = mw.msg( key );
		panel.replaceChildren( status );
	}
	function fetchBranch( id, group, cursor ) {
		return new mw.Api().get( {
			action: 'classmembers', pageid: Number( id ), group: group, cursor: Number( cursor ), formatversion: 2
		} ).then( ( data ) => {
			if ( !data.classmembers || typeof data.classmembers.html !== 'string' ) {
				throw new Error( 'Invalid branch response' );
			}
			return { elements: $.parseHTML( data.classmembers.html ), rootSupplement: data.classmembers.rootSupplement,
				failed: data.classmembers.supplementFailed };
		} );
	}
	function load( node, panel ) {
		panel.dataset.loading = '1';
		panel.setAttribute( 'aria-busy', 'true' );
		message( panel, 'class-hierarchy-loading' );
		fetchBranch( node.dataset.classId, 'all', 0 ).then( ( result ) => {
			panel.replaceChildren( ...result.elements );
			if ( !panel.children.length ) {
				message( panel, 'class-tree-empty' );
			}
			const oldSupplement = node.querySelector( ':scope > .class-node-supplement' );
			if ( oldSupplement ) {
				oldSupplement.remove();
			}
			if ( result.rootSupplement ) {
				node.querySelector( ':scope > .class-tree-label' ).after( ...$.parseHTML( result.rootSupplement ) );
			}
			if ( result.failed ) {
				const notice = document.createElement( 'div' );
				notice.setAttribute( 'role', 'status' );
				notice.textContent = mw.msg( 'class-node-supplement-error' );
				panel.prepend( notice );
			}
			initialize( panel );
			panel.dataset.loaded = '1';
		} ).catch( () => {
			message( panel, 'class-hierarchy-error' );
			const retry = document.createElement( 'button' );
			retry.type = 'button';
			retry.textContent = mw.msg( 'class-hierarchy-retry' );
			retry.addEventListener( 'click', () => load( node, panel ) );
			panel.append( retry );
		} ).always( () => {
			delete panel.dataset.loading;
			panel.removeAttribute( 'aria-busy' );
		} );
	}
	root.addEventListener( 'click', ( event ) => {
		const toggle = event.target.closest( '.class-tree-toggle' );
		if ( toggle ) {
			const node = toggle.closest( '.class-tree-node' );
			let panel = node.querySelector( ':scope > .class-tree-branch' );
			if ( !panel ) {
				panel = document.createElement( 'div' );
				panel.className = 'class-tree-branch';
				panel.hidden = true;
				node.append( panel );
			}
			const open = panel.hidden;
			panel.hidden = !open;
			toggle.setAttribute( 'aria-expanded', String( open ) );
			toggle.setAttribute( 'aria-label', mw.msg( open ? 'class-tree-close' : 'class-tree-open',
				node.querySelector( ':scope > .class-tree-label' ).textContent ) );
			if ( open && !panel.dataset.loaded && !panel.dataset.loading ) {
				load( node, panel );
			}
			return;
		}
		const paging = event.target.closest( '.class-tree-page' );
		if ( !paging ) {
			return;
		}
		const section = paging.closest( '.class-tree-group' );
		const node = section.parentElement.closest( '.class-tree-node' );
		if ( section.dataset.loading ) {
			return;
		}
		section.dataset.loading = '1';
		section.setAttribute( 'aria-busy', 'true' );
		section.querySelectorAll( ':scope > .class-tree-page' ).forEach( ( el ) => {
			el.disabled = true;
		} );
		fetchBranch( node.dataset.classId, paging.dataset.group, paging.dataset.cursor ).then( ( result ) => {
			const replacement = result.elements.find( ( el ) => el.nodeType === 1 && el.classList.contains( 'class-tree-group' ) );
			if ( !replacement ) {
				throw new Error( 'Empty page' );
			}
			if ( result.failed ) {
				const notice = document.createElement( 'div' );
				notice.setAttribute( 'role', 'status' );
				notice.textContent = mw.msg( 'class-node-supplement-error' );
				replacement.prepend( notice );
			}
			section.replaceWith( replacement );
			initialize( replacement );
			const focus = replacement.querySelector( 'a, button:not([hidden])' );
			if ( focus ) {
				focus.focus();
			}
		} ).catch( () => {
			const old = section.querySelector( ':scope > .class-tree-page-error' );
			if ( old ) {
				old.remove();
			}
			const status = document.createElement( 'div' );
			status.className = 'class-tree-page-error';
			status.setAttribute( 'role', 'status' );
			status.textContent = mw.msg( 'class-hierarchy-error' );
			section.append( status );
		} ).always( () => {
			delete section.dataset.loading;
			section.removeAttribute( 'aria-busy' );
			section.querySelectorAll( ':scope > .class-tree-page' ).forEach( ( el ) => {
				el.disabled = false;
			} );
		} );
	} );
	initialize( root );
}() );
