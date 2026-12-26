( function () {
	'use strict';

	function ClassMetaItem() {
		ClassMetaItem.super.apply( this, arguments );
	}

	OO.inheritClass( ClassMetaItem, ve.dm.MetaItem );

	ClassMetaItem.static.name = 'mwClassAssignment';
	ClassMetaItem.static.group = 'mwClassAssignment';
	ClassMetaItem.static.matchTagNames = [ 'meta' ];
	ClassMetaItem.static.matchRdfaTypes = [ 'mw:PageProp/ClassAssignment' ];

	ClassMetaItem.static.toDataElement = function ( domElements ) {
		const marker = domElements[ 0 ];
		return {
			type: this.name,
			attributes: {
				href: marker.getAttribute( 'data-class-href' ),
				sort: marker.getAttribute( 'data-class-sort' ),
				piped: marker.hasAttribute( 'data-class-piped' ) &&
					marker.getAttribute( 'data-class-piped' ) !== '0'
			}
		};
	};

	ClassMetaItem.static.toDomElements = function ( dataElement, doc ) {
		const marker = doc.createElement( 'meta' );
		const attributes = dataElement.attributes;
		marker.setAttribute( 'property', 'mw:PageProp/ClassAssignment' );
		marker.setAttribute( 'data-class-href', attributes.href );
		marker.setAttribute( 'data-class-sort', attributes.sort );
		// Set both values explicitly so the converter cannot restore the old attribute.
		marker.setAttribute( 'data-class-piped', attributes.piped ? '1' : '0' );
		return [ marker ];
	};

	ve.dm.modelRegistry.register( ClassMetaItem );
}() );
