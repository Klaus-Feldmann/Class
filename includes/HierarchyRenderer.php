<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\Class;

use MediaWiki\Context\IContextSource;
use MediaWiki\Html\Html;
use MediaWiki\Linker\LinkRenderer;

/** Renders the graph as nested lists; every path has its own cycle check. */
final class HierarchyRenderer {
	private int $rows = 0;
	private bool $complete = true;

	public function __construct(
		private readonly LinkRenderer $links,
		private readonly IContextSource $context,
		private readonly int $maxRows = Hierarchy::MAX_ROWS,
		private readonly bool $isCategory = false
	) {
	}

	/** @return array{html:string,count:int,complete:bool,rows:int} */
	public function render( array $graph ): array {
		$this->rows = 0;
		$this->complete = $graph['complete'];
		$root = $graph['root'];
		$title = $graph['nodes'][$root]['title'];
		$content = Html::element( 'strong', [ 'class' => 'class-hierarchy-node' ], $title->getText() )
			. NodeSupplement::html( $graph['supplements'][$graph['nodes'][$root]['id']] ?? null )
			. $this->renderChildren( $graph, $root, [ $root => true ], 0 );
		$count = count( $graph['nodes'] ) - 1;
		$message = $this->isCategory ? 'class-category-hierarchy' : 'class-hierarchy';
		$caption = $this->context->msg(
			$message . ( $this->complete ? '-count' : '-partial' )
		)->numParams( $count )->escaped();
		return [
			'html' => Html::rawElement( 'div', [ 'class' => 'class-hierarchy-summary' ], $caption )
				. ( !empty( $graph['supplementFailed'] ) ? Html::element( 'div', [ 'role' => 'status' ],
					$this->context->msg( 'class-node-supplement-error' )->text() ) : '' )
				. Html::rawElement( 'ul', [ 'class' => 'class-hierarchy-list' ],
					Html::rawElement( 'li', [], $content ) ),
			'count' => $count, 'complete' => $this->complete, 'rows' => $this->rows,
		];
	}

	private function renderChildren( array &$graph, string $key, array $path, int $depth ): string {
		$children = $graph['parents'][$key] ?? [];
		if ( !$children ) {
			return '';
		}
		if ( $depth >= Hierarchy::MAX_DEPTH ) {
			$this->complete = false;
			return '';
		}
		$html = '';
		foreach ( $children as $child ) {
			if ( $this->rows >= $this->maxRows || microtime( true ) >= $graph['deadline'] ) {
				$this->complete = false;
				break;
			}
			$this->rows++;
			$node = $graph['nodes'][$child];
			$title = $node['title'];
			$link = $node['id'] > 0
				? $this->links->makeKnownLink( $title, $title->getText() )
				: $this->links->makeBrokenLink( $title, $title->getText() );
			// A node label remains separate from its nested branches; later providers
			// can append inline, escaped supplementary field values here.
			$label = Html::rawElement( 'span', [ 'class' => 'class-hierarchy-node' ], $link .
				NodeSupplement::html( $graph['supplements'][$node['id']] ?? null ) );
			if ( isset( $path[$child] ) ) {
				$label .= ' ' . Html::element( 'span', [ 'class' => 'class-hierarchy-cycle' ],
					$this->context->msg( 'class-hierarchy-cycle' )->text() );
			} else {
				$label .= $this->renderChildren( $graph, $child, $path + [ $child => true ], $depth + 1 );
			}
			$html .= Html::rawElement( 'li', [], $label );
		}
		return $html === '' ? '' : Html::rawElement( 'ul', [ 'class' => 'class-hierarchy-list' ], $html );
	}
}
