<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\Class;

use MediaWiki\Context\IContextSource;
use MediaWiki\Html\Html;
use MediaWiki\MediaWikiServices;
use MediaWiki\Title\Title;

/** Shared root/branch member presentation, grouped by the stored sort-key prefix. */
final class MemberListRenderer {
	public function __construct( private readonly IContextSource $context ) {
	}

	public static function groups( ?int $namespace = null ): array {
		return [
			'subassignments' => [ 'class-child-assignments', $namespace ?? Hooks::namespaceId() ],
			'pages' => [ 'class-member-pages', null ],
			'files' => [ 'class-member-files', NS_FILE ],
		];
	}

	public function heading( string $message, Title $title ): string {
		if ( $message === 'class-member-pages' ) {
			return $this->context->msg( $message )->params( $title->getText(), $title->getNsText() )->text();
		}
		if ( $message === 'class-child-assignments' ) {
			$label = trim( $this->context->getConfig()->get( 'ClassChildAssignmentsLabel' ) );
			if ( $label !== '' ) {
				return $label;
			}
		}
		return $this->context->msg( $message )->text();
	}

	public function list( string $group, array $page, bool $columns, bool $tree, array $supplements = [], array $counts = [], bool $branch = false ): string {
		$services = MediaWikiServices::getInstance();
		$renderer = $services->getLinkRenderer();
		$converter = $services->getLanguageConverterFactory()->getLanguageConverter();
		$groups = [];
		foreach ( $page['titles'] as $index => $title ) {
			$label = $group === 'pages' ? $title->getPrefixedText() : $title->getText();
			$link = $renderer->makeKnownLink( $title, $label );
			$supplement = NodeSupplement::html( $supplements[$title->getArticleID()] ?? null );
			$attrs = [];
			$count = $counts[$title->getArticleID()] ?? null;
			if ( $group === 'subassignments' && $tree ) {
				$attrs = [ 'class' => 'class-tree-node', 'data-class-id' => $title->getArticleID() ];
				$button = $count !== null && array_sum( $count ) === 0
					? Html::element( 'span', [ 'class' => 'class-tree-leaf', 'aria-hidden' => 'true' ] )
					: Html::element( 'button', [
					'type' => 'button', 'class' => 'class-tree-toggle', 'hidden' => true,
					'aria-expanded' => 'false',
					'aria-label' => $this->context->msg( 'class-tree-open' )->params( $label )->text(),
				] );
				$link = $button . ' ' . Html::rawElement( 'span', [ 'class' => 'class-tree-label' ], $link ) . $this->countHtml( $count ) . $supplement;
			} else {
				$link .= ( $group === 'subassignments' ? $this->countHtml( $count ) : '' ) . $supplement;
			}
			$letter = $converter->convert( $page['letters'][$index] );
			$groups[$letter][] = Html::rawElement( 'li', $attrs, $link );
		}
		if ( !$groups ) {
			return '';
		}
		// Nested branches read like CategoryTree: no repeated headings or letter groups.
		if ( $branch ) {
			return Html::rawElement( 'ul', [ 'class' => 'class-tree-list' ], implode( '', array_merge( ...array_values( $groups ) ) ) );
		}
		// A single entry needs no separate letter heading. Large root lists use core columns.
		if ( count( $page['titles'] ) === 1 ) {
			return Html::rawElement( 'ul', [], implode( '', reset( $groups ) ) );
		}
		$html = '';
		foreach ( $groups as $letter => $items ) {
			$html .= Html::rawElement( 'div', [ 'class' => 'class-member-letter-group' ],
				Html::element( 'h3', [], $letter === ' ' ? "\u{00A0}" : (string)$letter ) .
				Html::rawElement( 'ul', [], implode( '', $items ) ) );
		}
		$class = 'class-member-list' . ( $columns && count( $page['titles'] ) > 6 ? ' class-member-columns' : '' );
		return Html::rawElement( 'div', [ 'class' => $class ], $html );
	}

	/** The configured plural label supplies its first Unicode character; messages supply defaults. */
	public function countHtml( ?array $counts ): string {
		if ( $counts === null ) { return ''; }
		$configured = trim( $this->context->getConfig()->get( 'ClassAssignmentsLabel' ) );
		$label = $configured !== '' ? $configured : $this->context->msg( 'class-page-assignments' )->text();
		$abbr = $configured !== '' ? mb_strtoupper( mb_substr( $configured, 0, 1 ) ) :
			$this->context->msg( 'class-count-abbr-class' )->text();
		$parts = [];
		$lang = $this->context->getLanguage();
		foreach ( [ 'subassignments' => $abbr, 'pages' => $this->context->msg( 'class-count-abbr-page' )->text(),
			'files' => $this->context->msg( 'class-count-abbr-file' )->text() ] as $group => $letter ) {
			if ( $counts[$group] ) {
				$parts[] = $lang->formatNum( $counts[$group] ) . "\u{00A0}" . $letter;
			}
		}
		$text = $parts ? $lang->commaList( $parts ) : $this->context->msg( 'class-count-empty' )->text();
		$tooltip = $this->context->msg( 'class-count-tooltip' )->params( $label )
			->numParams( $counts['subassignments'], $counts['pages'], $counts['files'] )->text();
		return ' ' . Html::element( 'span', [ 'class' => 'class-member-counts', 'title' => $tooltip ], '(' . $text . ')' );
	}

	public function branchGroup( string $group, Title $root, array $page, array $supplements = [], array $counts = [], bool $tree = true ): string {
		if ( !$page['titles'] ) {
			return '';
		}
		$nav = '';
		foreach ( [ 'previous', 'next' ] as $direction ) {
			if ( $page[$direction] ) {
				$nav .= Html::element( 'button', [ 'type' => 'button', 'class' => 'class-tree-page',
					'data-cursor' => $page[$direction], 'data-group' => $group ],
					$this->context->msg( 'class-members-' . $direction )->text() ) . ' ';
			}
		}
		return Html::rawElement( 'div', [ 'class' => 'class-tree-group', 'data-group' => $group ],
			$this->list( $group, $page, false, $tree, $supplements, $counts, true ) . $nav );
	}
}
