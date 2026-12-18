( function () {
	'use strict';

	const itemType = 'mwClassAssignment';
	const { namespaceId: assignmentNamespace, namespaceName, label } = mw.config.get( 'wgClassAssignments' );
	const markerSelector = 'meta[property="mw:PageProp/EtymologyAssignment"]';

	function titleFromHref( href ) {
		if ( !href ) {
			return null;
		}
		return mw.Title.newFromText( mw.libs.ve.parseParsoidResourceName( href ).title );
	}

	function findInherited( doc ) {
		const titles = new Map();
		for ( const marker of doc.querySelectorAll( markerSelector ) ) {
			if ( marker.closest( '[about^="#mwt"], [typeof~="mw:Transclusion"], [typeof~="mw:Param"]' ) ) {
				const title = titleFromHref( marker.getAttribute( 'data-etymology-href' ) );
				if ( title ) {
					titles.set( title.getPrefixedDb(), title );
				}
			}
		}
		return titles;
	}

	function AssignmentEditor( config ) {
		AssignmentEditor.super.call( this );
		this.titleInput = new mw.widgets.TitleInputWidget( {
			namespace: assignmentNamespace,
			showMissing: true,
			$overlay: config.$overlay
		} );
		this.addButton = new OO.ui.ButtonWidget( { label: mw.msg( 'class-ve-add' ), flags: [ 'progressive' ] } );
		this.addLayout = new OO.ui.ActionFieldLayout( this.titleInput, this.addButton, {
			label: mw.msg( 'class-ve-add-title', namespaceName ),
			align: 'top'
		} );
		this.$rows = $( '<div>' ).addClass( 'class-ve-rows' );
		this.$inherited = $( '<div>' ).addClass( 'class-ve-inherited' );
		this.$element.append( this.addLayout.$element, this.$rows, this.$inherited );
		this.titleInput.on( 'change', () => this.addLayout.setErrors( [] ) );
		this.addButton.on( 'click', () => this.add() );
		this.rows = [];
		this.initialItems = [];
	}

	OO.inheritClass( AssignmentEditor, OO.ui.Widget );

	AssignmentEditor.prototype.setup = function ( fragment, isReadOnly ) {
		this.fragment = fragment;
		this.isReadOnly = isReadOnly;
		this.rows = [];
		const doc = fragment.getDocument();
		this.inherited = findInherited( doc.getHtmlDocument() );
		this.initialItems = doc.getMetaList().getItemsInGroup( itemType ).slice();
		this.$rows.empty();
		this.$inherited.empty();
		this.titleInput.setValue( '' ).setDisabled( isReadOnly );
		this.addButton.setDisabled( isReadOnly );
		this.addLayout.setErrors( [] );

		for ( const item of this.initialItems ) {
			const title = titleFromHref( item.getAttribute( 'href' ) );
			if ( title ) {
				this.addRow( title, item, item.getAttribute( 'sort' ) );
			}
		}
		if ( this.inherited.size ) {
			const $list = $( '<ul>' );
			for ( const title of this.inherited.values() ) {
				$list.append( $( '<li>' ).text( title.getMainText() ) );
			}
			this.$inherited.append( $( '<p>' ).text( mw.msg( 'class-ve-inherited' ) ), $list );
		}
	};

	AssignmentEditor.prototype.add = function () {
		if ( this.isReadOnly ) {
			return;
		}
		const title = mw.Title.newFromText( this.titleInput.getValue(), assignmentNamespace );
		if ( !title || title.getNamespaceId() !== assignmentNamespace || title.getFragment() !== null ) {
			this.addLayout.setErrors( [ mw.msg( 'class-ve-invalid-title', namespaceName ) ] );
			return;
		}
		const key = title.getPrefixedDb();
		if ( this.inherited.has( key ) || this.rows.some( ( row ) => row.title.getPrefixedDb() === key ) ) {
			this.addLayout.setErrors( [ mw.msg( 'class-ve-duplicate-title' ) ] );
			return;
		}
		const removed = this.initialItems.find( ( item ) =>
			titleFromHref( item.getAttribute( 'href' ) )?.getPrefixedDb() === key &&
			!this.rows.some( ( row ) => row.item === item )
		);
		const row = this.addRow( title, removed || null, removed ? removed.getAttribute( 'sort' ) : '' );
		this.titleInput.setValue( '' );
		this.emit( 'change' );
		row.sortInput.focus();
	};

	AssignmentEditor.prototype.addRow = function ( title, item, sort ) {
		const sortInput = new OO.ui.TextInputWidget( {
			value: sort,
			placeholder: mw.msg( 'class-ve-sort-key' ),
			disabled: this.isReadOnly
		} );
		sortInput.$input.attr( 'aria-label', mw.msg( 'class-ve-sort-key' ) );
		const remove = new OO.ui.ButtonWidget( {
			label: mw.msg( 'class-ve-remove' ),
			disabled: this.isReadOnly
		} );
		const layout = new OO.ui.ActionFieldLayout( sortInput, remove, {
			label: title.getMainText(),
			align: 'top'
		} );
		layout.$element.addClass( 'class-ve-row' );
		const row = { title, item, sortInput };
		this.rows.push( row );
		this.$rows.append( layout.$element );
		sortInput.on( 'change', () => {
			layout.setErrors( this.validSort( row ) ? [] : [ mw.msg( 'class-ve-invalid-sort-key' ) ] );
			this.emit( 'change' );
		} );
		remove.on( 'click', () => {
			this.rows = this.rows.filter( ( candidate ) => candidate !== row );
			layout.$element.remove();
			this.emit( 'change' );
			this.titleInput.focus();
		} );
		return row;
	};

	AssignmentEditor.prototype.validSort = function ( row ) {
		const sort = row.sortInput.getValue();
		return ( row.item && sort === row.item.getAttribute( 'sort' ) ) ||
			!( /[<>{}[\]|\r\n]|''/.test( sort ) );
	};

	AssignmentEditor.prototype.getValue = function () {
		return this.rows.map( ( row ) => [ row.title.getPrefixedDb(), row.sortInput.getValue() ] );
	};

	AssignmentEditor.prototype.apply = function () {
		const rowsByItem = new Map( this.rows.filter( ( row ) => row.item ).map( ( row ) => [ row.item, row ] ) );
		const surface = this.fragment.getSurface();
		surface.pushStaging();
		try {
			for ( const item of this.initialItems ) {
				const row = rowsByItem.get( item );
				if ( !row ) {
					if ( titleFromHref( item.getAttribute( 'href' ) ) ) {
						this.fragment.removeMeta( item );
					}
				} else if ( row.sortInput.getValue() !== item.getAttribute( 'sort' ) ) {
					const sort = row.sortInput.getValue();
					this.fragment.replaceMeta( item, ve.extendObject( {}, item.getElement(), {
						attributes: { href: item.getAttribute( 'href' ), sort, piped: sort !== '' }
					} ) );
				}
			}
			for ( const row of this.rows ) {
				if ( !row.item ) {
					const sort = row.sortInput.getValue();
					this.fragment.insertMeta( {
						type: itemType,
						attributes: {
							href: mw.libs.ve.encodeParsoidResourceName( row.title.getPrefixedDb() ),
							sort,
							piped: sort !== ''
						}
					} );
				}
			}
			surface.applyStaging();
		} catch ( error ) {
			surface.popStaging();
			throw error;
		}
	};

	function AssignmentsPage( name, config = {} ) {
		AssignmentsPage.super.apply( this, arguments );
		this.editor = new AssignmentEditor( config );
		this.fieldset = new OO.ui.FieldsetLayout( {
			items: [ new OO.ui.FieldLayout( this.editor, { align: 'top' } ) ]
		} );
		this.$element.append( this.fieldset.$element );
	}

	OO.inheritClass( AssignmentsPage, ve.ui.MWMetaPage );
	AssignmentsPage.static.name = 'classAssignments';

	AssignmentsPage.prototype.setupOutlineItem = function () {
		this.outlineItem.setIcon( 'tag' ).setLabel( label );
	};

	AssignmentsPage.prototype.setup = function ( fragment, config = {} ) {
		this.editor.setup( fragment, !!config.isReadOnly );
		return AssignmentsPage.super.prototype.setup.call( this );
	};

	AssignmentsPage.prototype.teardown = function ( data ) {
		if ( data && data.action === 'done' && !this.editor.isReadOnly ) {
			this.editor.apply();
		}
		this.editor.fragment = null;
		this.editor.initialItems = [];
	};

	AssignmentsPage.prototype.focus = function () {
		this.editor.titleInput.focus();
	};

	AssignmentsPage.prototype.getFieldsets = function () {
		return [ this.fieldset ];
	};

	AssignmentsPage.prototype.isValid = function () {
		return this.editor.rows.every( ( row ) => this.editor.validSort( row ) );
	};

	ve.ui.mwMetaDialogPageFactory.register( AssignmentsPage );

	function AssignmentsTool() {
		AssignmentsTool.super.apply( this, arguments );
	}

	OO.inheritClass( AssignmentsTool, ve.ui.MWVeOnlyDialogTool );
	AssignmentsTool.static.name = 'classAssignments';
	AssignmentsTool.static.group = 'utility';
	AssignmentsTool.static.icon = 'tag';
	AssignmentsTool.static.title = label;
	AssignmentsTool.static.commandName = 'meta/classAssignments';
	AssignmentsTool.static.autoAddToCatchall = false;

	ve.ui.commandRegistry.register( new ve.ui.Command(
		AssignmentsTool.static.commandName, 'window', 'open',
		{ args: [ 'meta', { page: AssignmentsPage.static.name } ] }
	) );
	ve.ui.toolFactory.register( AssignmentsTool );
}() );
