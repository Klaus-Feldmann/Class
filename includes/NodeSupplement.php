<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\Class;

use MediaWiki\Html\Html;
use MediaWiki\Logger\LoggerFactory;
use MediaWiki\MediaWikiServices;
use MediaWiki\Permissions\Authority;
use MediaWiki\Title\Title;
use Throwable;

/** Optional, read-only extension hook. Class does not depend on a particular data source. */
final class NodeSupplement {
	/**
	 * @param array<int,Title> $titles Already authorized, existing pages keyed by page ID.
	 * @return array{values:array<int,list<array{text:string,url:?string}>>,failed:bool}
	 */
	public static function collect( array $titles, Authority $authority ): array {
		$hooks = MediaWikiServices::getInstance()->getHookContainer();
		if ( !$titles || !$hooks->isRegistered( 'ClassNodeSupplements' ) ) {
			return [ 'values' => [], 'failed' => false ];
		}
		$values = [];
		try {
			// The provider must authorize its own source data and return only one field
			// per requested page ID. The deadline is cooperative, not a DB timeout.
			$ok = $hooks->run( 'ClassNodeSupplements', [ $titles, $authority, &$values, microtime( true ) + 2.0 ] );
			if ( !$ok || !is_array( $values ) ) {
				throw new \RuntimeException( 'Node supplement provider failed' );
			}
			$clean = [];
			foreach ( $values as $id => $entry ) {
				if ( !isset( $titles[$id] ) || !is_array( $entry ) ) {
					continue;
				}
				// One selected field may contain several values; keep their links separate.
				$parts = array_is_list( $entry ) ? $entry : [ $entry ];
				foreach ( $parts as $part ) {
					if ( !is_array( $part ) || !is_string( $part['text'] ?? null ) ) {
						continue;
					}
					$text = trim( $part['text'] );
					if ( $text === '' || strlen( $text ) > 4096 ) {
						continue;
					}
					$url = $part['url'] ?? null;
					if ( !is_string( $url ) || preg_match( '/[\x00-\x20\x7f\\\\]/', $url ) ||
						!( ( str_starts_with( $url, '/' ) && !str_starts_with( $url, '//' ) ) ||
							( preg_match( '~^https?://~i', $url ) && filter_var( $url, FILTER_VALIDATE_URL ) ) ) ) {
						$url = null;
					}
					$clean[$id][] = [ 'text' => $text, 'url' => $url ];
				}
			}
			return [ 'values' => $clean, 'failed' => false ];
		} catch ( Throwable $e ) {
			LoggerFactory::getInstance( 'Class' )->warning( 'Node supplement provider failed: {exception}', [ 'exception' => $e ] );
			return [ 'values' => [], 'failed' => true ];
		}
	}

	/** @param list<array{text:string,url:?string}>|null $value Validated values of one field. */
	public static function html( ?array $value ): string {
		if ( $value === null ) {
			return '';
		}
		$labels = [];
		foreach ( $value as $part ) {
			$labels[] = $part['url'] !== null
				? Html::element( 'a', [ 'href' => $part['url'] ], $part['text'] )
				: htmlspecialchars( $part['text'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
		}
		return $labels === [] ? '' : Html::rawElement( 'span', [ 'class' => 'class-node-supplement' ], ' | ' . implode( ', ', $labels ) );
	}
}
