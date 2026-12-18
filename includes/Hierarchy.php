<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\Class;

use MediaWiki\Collation\Collation;
use MediaWiki\Permissions\Authority;
use MediaWiki\Title\Title;

/** Shared graph traversal for independently stored kinds of hierarchy. */
final class Hierarchy {
	public const MAX_DEPTH = 40;
	public const MAX_NODES = 500;
	public const MAX_EDGES = 5000;
	public const MAX_ROWS = 5000;
	public const TIME_BUDGET = 5.0;
	private const BATCH_SIZE = 100;

	public function __construct(
		private readonly HierarchyParentProvider $provider,
		private readonly Authority $authority,
		private readonly Collation $collation,
		private readonly int $maxDepth = self::MAX_DEPTH,
		private readonly int $maxNodes = self::MAX_NODES,
		private readonly int $maxEdges = self::MAX_EDGES
	) {
	}

	public static function key( Title $title ): string {
		return $title->getNamespace() . ':' . $title->getDBkey();
	}

	/**
	 * Root has already been authorized by the caller.
	 * @return array{root:string,nodes:array,parents:array,complete:bool,deadline:float}
	 */
	public function collect( Title $root, int $rootId ): array {
		$deadline = microtime( true ) + self::TIME_BUDGET;
		$rootKey = self::key( $root );
		$nodes = [ $rootKey => [ 'title' => $root, 'id' => $rootId ] ];
		$parents = [];
		$frontier = [ $rootId => $rootKey ];
		$seen = [ $rootId => true ];
		$denied = [];
		$edges = 0;
		$complete = true;
		for ( $depth = 0; $frontier; $depth++ ) {
			if ( $depth >= $this->maxDepth || microtime( true ) >= $deadline ) {
				$complete = false;
				break;
			}
			$next = [];
			foreach ( array_chunk( $frontier, self::BATCH_SIZE, true ) as $batch ) {
				if ( microtime( true ) >= $deadline ) {
					$complete = false;
					break 2;
				}
				foreach ( $this->provider->readParents( array_keys( $batch ), $this->maxEdges - $edges + 1 ) as $row ) {
					if ( ++$edges > $this->maxEdges || microtime( true ) >= $deadline ) {
						$complete = false;
						break 3;
					}
					$key = self::key( $row['title'] );
					if ( isset( $denied[$key] ) ) {
						continue;
					}
					if ( !isset( $nodes[$key] ) ) {
						if ( !$this->authority->authorizeRead( 'read', $row['title'] ) ) {
							$denied[$key] = true;
							continue;
						}
						// Root is excluded from the count of distinct ancestors.
						if ( count( $nodes ) - 1 >= $this->maxNodes ) {
							$complete = false;
							break 3;
						}
						$nodes[$key] = [ 'title' => $row['title'], 'id' => $row['id'] ];
					}
					$parents[$batch[$row['from']]][$key] = $key;
					$id = $row['id'];
					if ( $id > 0 && !isset( $seen[$id] ) ) {
						$next[$id] = $key;
						$seen[$id] = true;
					}
				}
			}
			$frontier = $next;
		}
		foreach ( $parents as &$children ) {
			$labels = [];
			foreach ( $children as $key ) {
				$labels[$key] = $nodes[$key]['title']->getText();
			}
			$sortKeys = $this->collation->getSortKeys( $labels );
			asort( $sortKeys, SORT_STRING );
			$children = array_keys( $sortKeys );
		}
		unset( $children );
		return [
			'root' => $rootKey, 'nodes' => $nodes, 'parents' => $parents,
			'complete' => $complete, 'deadline' => $deadline,
		];
	}
}
