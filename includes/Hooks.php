<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\Class;

use LogicException;
use MediaWiki\MainConfigNames;
use MediaWiki\Registration\ExtensionRegistry;
use MediaWiki\MediaWikiServices;
use MediaWiki\Output\OutputPage;
use MediaWiki\Page\Article;
use MediaWiki\Parser\Parser;
use MediaWiki\Title\Title;

final class Hooks {
	// Keep the persistent parser-cache key; old ParserOutput and queued jobs remain readable.
	public const DATA_KEY = 'etymology:assignments';

	public static function namespaceId(): int {
		return MediaWikiServices::getInstance()->getMainConfig()->get( 'ClassNamespace' );
	}

	public static function onCanonicalNamespaces( array &$namespaces ): void {
		if ( ExtensionRegistry::getInstance()->isLoaded( 'Etymology' ) ) {
			throw new LogicException( 'Load either Class or Etymology, not both.' );
		}
		$id = self::namespaceId();
		if ( $id < 100 || $id % 2 !== 0 || isset( $namespaces[$id] ) || isset( $namespaces[$id + 1] ) ) {
			throw new LogicException( 'Class requires two unused namespace IDs starting at an even ID.' );
		}
		// The core Cornish locale already aliases Class to NS_CATEGORY.
		// Use a neutral canonical name; Class/Klasse are localized display names.
		foreach ( $namespaces as $existingName ) {
			if ( in_array( mb_strtolower( $existingName ), [ 'page_class', 'page_class_talk' ], true ) ) {
				throw new LogicException( 'The canonical Page_class namespace name is already in use.' );
			}
		}
		$namespaces[$id] = 'Page_class';
		$namespaces[$id + 1] = 'Page_class_talk';
	}

	public static function onLanguageGetNamespaces( array &$namespaces ): void {
		$config = MediaWikiServices::getInstance()->getMainConfig();
		$name = trim( $config->get( 'ClassNamespaceName' ) );
		$language = $config->get( MainConfigNames::LanguageCode );
		$german = $language === 'de';
		$userName = $name !== '';
		$id = self::namespaceId();
		$aliases = $config->get( MainConfigNames::NamespaceAliases ) +
			(array)MediaWikiServices::getInstance()->getLocalisationCache()->getItem( $language, 'namespaceAliases' );
		$name = $userName ? $name : ( $german ? 'Klasse' : 'Class' );
		// Never take over an existing language alias (e.g. Cornish Class = Category).
		if ( !$userName ) {
			foreach ( $aliases as $alias => $existingId ) {
				if ( $existingId !== $id && mb_strtolower( str_replace( ' ', '_', $alias ) ) === mb_strtolower( $name ) ) {
					$name = 'Page_class';
					break;
				}
			}
		}
		$name = preg_replace( '/[ _]+/', '_', trim( $name, ' _' ) );
		$talk = trim( $config->get( 'ClassNamespaceTalkName' ) );
		$talk = $talk !== '' ? $talk : $name . ( $german ? '_Diskussion' : '_talk' );
		$talk = preg_replace( '/[ _]+/', '_', trim( $talk, ' _' ) );
		$id = self::namespaceId();
		if ( mb_strtolower( $name ) === mb_strtolower( $talk ) ) {
			throw new LogicException( 'Class and talk namespace names must differ.' );
		}
		$names = [ $id => $name, $id + 1 => $talk ];
		$canonical = MediaWikiServices::getInstance()->getNamespaceInfo()->getCanonicalNamespaces();
		foreach ( $names as $index => $newName ) {
			if ( !preg_match( '/^[\p{L}\p{N}][\p{L}\p{M}\p{N}_-]*$/uD', $newName ) ||
				strlen( $newName ) > 255
			) {
				throw new LogicException( 'Invalid Class namespace name.' );
			}
			$lower = mb_strtolower( $newName );
			foreach ( [ $canonical, $namespaces ] as $existingNames ) {
				foreach ( $existingNames as $existingId => $existingName ) {
					if ( $existingId !== $index && mb_strtolower( $existingName ) === $lower ) {
						throw new LogicException( 'Class namespace name already in use: ' . $newName );
					}
				}
			}
			foreach ( $aliases as $alias => $existingId ) {
				if ( $existingId !== $index && mb_strtolower( str_replace( ' ', '_', $alias ) ) === $lower ) {
					throw new LogicException( 'Class namespace name already in use: ' . $newName );
				}
			}
		}
		$namespaces = $names + $namespaces;
	}

	public static function assignmentsLabel( OutputPage $output ): string {
		$isClass = $output->getTitle() && $output->getTitle()->inNamespace( self::namespaceId() );
		$label = trim( $output->getConfig()->get( $isClass ? 'ClassParentAssignmentsLabel' : 'ClassAssignmentsLabel' ) );
		if ( $label !== '' ) {
			return $label;
		}
		return $output->msg( $isClass ? 'class-parent-assignments' : 'class-page-assignments' )->text();
	}

	private static function namespaceName(): string {
		$name = MediaWikiServices::getInstance()->getContentLanguage()->getNsText( self::namespaceId() );
		return str_replace( '_', ' ', $name );
	}

	public static function onMakeGlobalVariablesScript( array &$vars, OutputPage $output ): void {
		$vars['wgClassCategoryHierarchy'] = CategoryHierarchyDisplay::eligiblePageId( $output );
		$vars['wgClassAssignments'] = [
			'namespaceId' => self::namespaceId(),
			'namespaceName' => self::namespaceName(),
			'label' => self::assignmentsLabel( $output ),
		];
	}

	public static function assignmentTitle( string $text ): ?Title {
		$title = Title::newFromText( $text );
		if ( $title && $title->inNamespace( self::namespaceId() ) &&
			!$title->isExternal() && $title->getFragment() === ''
		) {
			return $title;
		}
		return null;
	}

	public static function onArticleFromTitle( Title $title, ?Article &$article ): void {
		if ( $title->inNamespace( self::namespaceId() ) ) {
			$article ??= new AssignmentPage( $title );
		}
	}

	public static function onInternalParseBeforeLinks( Parser $parser, string &$text ): void {
		$output = $parser->getOutput();
		$assignments = $output->getExtensionData( self::DATA_KEY ) ?? [];
		// This probe handles links with plain targets and plain sort keys.
		// Skip HTML tags so a link-like string in an attribute stays literal.
		$text = preg_replace_callback(
			'~</?[a-z][^<>]*>(*SKIP)(*F)|(?:\n[ \t\r\n]*)?\[\[([^\[\]|\r\n]+)(?:\|([^\[\]|\r\n]*))?\]\]~i',
			static function ( array $match ) use ( &$assignments ): string {
				$target = ltrim( $match[1] );
				if ( !str_contains( $target, ':' ) || str_starts_with( $target, ':' ) ) {
					return $match[0];
				}
				$title = self::assignmentTitle( rawurldecode( $target ) );
				if ( !$title ) {
					return $match[0];
				}
				$assignments[$title->getDBkey()] = $match[2] ?? '';
				return '';
			},
			$text
		) ?? $text;
		if ( $assignments ) {
			$output->setExtensionData( self::DATA_KEY, $assignments );
		}
	}
}
