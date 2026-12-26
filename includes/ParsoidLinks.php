<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\Class;

use WeakMap;
use Wikimedia\Parsoid\DOM\DocumentFragment;
use Wikimedia\Parsoid\DOM\Element;
use Wikimedia\Parsoid\Ext\DOMProcessor;
use Wikimedia\Parsoid\Ext\ParsoidExtensionAPI;
use Wikimedia\Parsoid\Utils\DOMCompat;
use Wikimedia\Parsoid\Utils\DOMDataUtils;
use Wikimedia\Parsoid\Utils\WTUtils;

final class ParsoidLinks extends DOMProcessor {
	private const PROPERTY = 'mw:PageProp/ClassAssignment';

	/** @var WeakMap<Element|DocumentFragment,array<string,string>>|null */
	private static ?WeakMap $processed = null;

	public function wtPostprocess(
		ParsoidExtensionAPI $extApi, DocumentFragment|Element $root, array $options
	): void {
		$assignments = self::collectAssignments( $root, [] );
		self::$processed ??= new WeakMap();
		self::$processed[$root] = $assignments;
		$extApi->getMetadata()->setExtensionData( Hooks::DATA_KEY, $assignments );
	}

	/** Optional SWS hook: only act if our main DOM pass has already run.
	 *  Otherwise the ordinary pass will see both the stored and generated content.
	 */
	public static function onSWSGeneratedWikitext( ParsoidExtensionAPI $extApi, Element $root, Element $generated ): void {
		if ( self::$processed === null || !isset( self::$processed[$root] ) ) {
			return;
		}
		$assignments = self::collectAssignments( $generated, self::$processed[$root] );
		self::$processed[$root] = $assignments;
		$extApi->getMetadata()->setExtensionData( Hooks::DATA_KEY, $assignments );
	}

	private static function collectAssignments( DocumentFragment|Element $root, array $assignments ): array {
		$paragraphs = [];
		foreach ( DOMCompat::querySelectorAll( $root, 'a[rel="mw:WikiLink"][href]' ) as $link ) {
			$href = $link->getAttribute( 'href' );
			$title = Hooks::assignmentTitle( self::linkTarget( $href ) );
			if ( !$title ) {
				continue;
			}
			$dp = DOMDataUtils::getDataParsoid( $link );
			$source = $dp->sa['href'] ?? null;
			// A templated target can inject a colon. Only accept provenance whose
			// namespace and target are identifiable even before expansion.
			if ( !is_string( $source ) || str_starts_with( ltrim( $source ), ':' ) ||
				str_contains( $source, '{{' ) || !Hooks::assignmentTitle( rawurldecode( trim( $source ) ) )
			) {
				continue;
			}
			if ( $dp->stx === 'piped' && $link->childElementCount !== 0 ) {
				continue;
			}
			$sort = $dp->stx === 'piped' ? $link->textContent : '';
			$assignments[$title->getDBkey()] = $sort;
			$marker = self::replaceElement( $link, 'meta' );
			$marker->setAttribute( 'property', self::PROPERTY );
			$marker->setAttribute( 'data-class-href', $href );
			$marker->setAttribute( 'data-class-sort', $sort );
			$marker->setAttribute( 'data-class-piped', $dp->stx === 'piped' ? '1' : '0' );
			$paragraph = $marker->parentNode;
			if ( $paragraph instanceof Element && $paragraph->localName === 'p' ) {
				$paragraphs[] = $paragraph;
			}
		}
		foreach ( $paragraphs as $paragraph ) {
			self::unwrapAssignmentParagraph( $paragraph );
		}
		return $assignments;
	}

	public function htmlPreprocess( ParsoidExtensionAPI $extApi, Element $root ): void {
		// Ordinary links inserted by VisualEditor must have the escape colon
		// when Parsoid writes the source, independently of their visible label.
		foreach ( DOMCompat::querySelectorAll( $root, 'a[rel="mw:WikiLink"][href]' ) as $link ) {
			$href = $link->getAttribute( 'href' );
			$target = self::linkTarget( $href );
			if ( Hooks::assignmentTitle( $target ) ) {
				$dp = DOMDataUtils::getDataParsoid( $link );
				if ( ( $dp->a['href'] ?? null ) === $href &&
					str_starts_with( ltrim( $dp->sa['href'] ?? '' ), ':' )
				) {
					continue;
				}
				self::shadowTarget( $link, $href, ':' . substr( $href, 2 ) );
			}
		}
		foreach ( DOMCompat::querySelectorAll( $root, 'meta[property="' . self::PROPERTY . '"]' ) as $marker ) {
			$href = $marker->getAttribute( 'data-class-href' ) ?? '';
			$target = self::linkTarget( $href );
			if ( !Hooks::assignmentTitle( $target ) || WTUtils::findFirstEncapsulationWrapperNode( $marker ) ) {
				continue;
			}
			$link = self::replaceElement( $marker, 'a' );
			$link->setAttribute( 'rel', 'mw:WikiLink' );
			$link->setAttribute( 'href', $href );
			$dp = DOMDataUtils::getDataParsoid( $link );
			$source = $dp->sa['href'] ?? '';
			self::shadowTarget( $link, $href, ( $dp->a['href'] ?? null ) === $href && $source !== ''
				? $source
				: substr( $href, 2 )
			);
			$piped = $marker->hasAttribute( 'data-class-piped' ) &&
				$marker->getAttribute( 'data-class-piped' ) !== '0';
			$dp->stx = $piped ? 'piped' : 'simple';
			$link->appendChild( $link->ownerDocument->createTextNode(
				$piped ? ( $marker->getAttribute( 'data-class-sort' ) ?? '' ) : $target
			) );
		}
	}

	private static function linkTarget( string $href ): string {
		if ( !str_starts_with( $href, './' ) ) {
			return '';
		}
		return rawurldecode( substr( $href, 2 ) );
	}

	private static function shadowTarget( Element $link, string $href, string $target ): void {
		$dp = DOMDataUtils::getDataParsoid( $link );
		$dp->a ??= [];
		$dp->sa ??= [];
		$dp->a['href'] = $href;
		$dp->sa['href'] = $target;
	}

	private static function replaceElement( Element $element, string $name ): Element {
		$replacement = $element->ownerDocument->createElement( $name );
		foreach ( [ 'about', 'typeof', 'id' ] as $attribute ) {
			if ( $element->hasAttribute( $attribute ) ) {
				$replacement->setAttribute( $attribute, $element->getAttribute( $attribute ) );
			}
		}
		DOMDataUtils::setNodeData( $replacement, DOMDataUtils::getNodeData( $element ) );
		$element->parentNode->replaceChild( $replacement, $element );
		return $replacement;
	}

	private static function unwrapAssignmentParagraph( Element $paragraph ): void {
		if ( !$paragraph->parentNode || $paragraph->hasAttribute( 'about' ) ||
			WTUtils::isLiteralHTMLNode( $paragraph )
		) {
			return;
		}
		foreach ( $paragraph->childNodes as $child ) {
			if ( $child instanceof Element ) {
				if ( $child->localName !== 'meta' || $child->getAttribute( 'property' ) !== self::PROPERTY ) {
					return;
				}
			} elseif ( trim( $child->textContent ) !== '' ) {
				return;
			}
		}
		while ( $paragraph->firstChild ) {
			$paragraph->parentNode->insertBefore( $paragraph->firstChild, $paragraph );
		}
		$paragraph->parentNode->removeChild( $paragraph );
	}
}
