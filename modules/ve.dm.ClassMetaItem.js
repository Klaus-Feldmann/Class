( function () {
	'use strict';

	function ClassMetaItem() {
		ClassMetaItem.super.apply( this, arguments );
	}

	OO.inheritClass( ClassMetaItem, ve.dm.MetaItem );

	ClassMetaItem.static.name = 'mwClassAssignment';
	ClassMetaItem.static.group = 'mwClassAssignment';
	ClassMetaItem.static.matchTagNames = [ 'meta' ];
	ClassMetaItem.static.matchRdfaTypes = [ 'mw:PageProp/EtymologyAssignment' ];

	ClassMetaItem.static.toDataElement = function ( domElements ) {
		const marker = domElements[ 0 ];
		return {
			type: this.name,
			attributes: {
				href: marker.getAttribute( 'data-etymology-href' ),
				sort: marker.getAttribute( 'data-etymology-sort' ),
				piped: marker.hasAttribute( 'data-etymology-piped' ) &&
					marker.getAttribute( 'data-etymology-piped' ) !== '0'
			}
		};
	};

	ClassMetaItem.static.toDomElements = function ( dataElement, doc ) {
		const marker = doc.createElement( 'meta' );
		const attributes = dataElement.attributes;
		marker.setAttribute( 'property', 'mw:PageProp/EtymologyAssignment' );
		marker.setAttribute( 'data-etymology-href', attributes.href );
		marker.setAttribute( 'data-etymology-sort', attributes.sort );
		// Set both values explicitly so the converter cannot restore the old attribute.
		marker.setAttribute( 'data-etymology-piped', attributes.piped ? '1' : '0' );
		return [ marker ];
	};

	ve.dm.modelRegistry.register( ClassMetaItem );
}() );
