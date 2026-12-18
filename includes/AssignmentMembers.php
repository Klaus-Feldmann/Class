<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\Class;

use MediaWiki\Collation\Collation;
use MediaWiki\Permissions\Authority;
use MediaWiki\Title\Title;
use stdClass;
use Wikimedia\Rdbms\IReadableDatabase;
use Wikimedia\Rdbms\SelectQueryBuilder;

final class AssignmentMembers {
	private const PAGE_SIZE = 50;

	public function __construct(
		private readonly IReadableDatabase $db,
		private readonly Authority $authority,
		private readonly Collation $collation,
		private readonly int $assignmentNamespace,
		private readonly bool $nativeCategory = false
	) {
	}

	/** @return list<Title> */
	public function getParents( int $pageId ): array {
		$targets = $this->db->newSelectQueryBuilder()
			->select( 'eta_to' )
			->from( AssignmentStore::TABLE )
			->where( [ 'eta_from' => $pageId ] )
			->orderBy( 'eta_to' )
			->caller( __METHOD__ )
			->fetchFieldValues();

		$parents = $labels = [];
		foreach ( $targets as $target ) {
			$title = Title::makeTitle( $this->assignmentNamespace, $target );
			if ( $this->authority->authorizeRead( 'read', $title ) ) {
				$parents[$target] = $title;
				$labels[$target] = $title->getText();
			}
		}
		$sortKeys = $this->collation->getSortKeys( $labels );
		asort( $sortKeys, SORT_STRING );
		return array_map( static fn ( $key ) => $parents[$key], array_keys( $sortKeys ) );
	}

	/**
	 * Positive cursors page forward. Negative cursors page backward. A cursor
	 * identifies a member of this group by page ID so the URL contains no sort key.
	 *
	 * @return array{titles: list<Title>, letters: list<string>, previous: int, next: int}
	 */
	public function getMembers( string $target, ?int $namespace, int $cursor ): array {
		$sort = $this->nativeCategory ? 'cl_sortkey' : 'eta_sortkey';
		$from = $this->nativeCategory ? 'cl_from' : 'eta_from';
		$prefix = $this->nativeCategory ? 'cl_sortkey_prefix' : 'eta_sortkey_prefix';
		$query = $this->memberQuery( [ $target ] )
			->select( [ 'sort_key' => $sort, 'sort_prefix' => $prefix ] );

		if ( $namespace === null ) {
			$query->andWhere( $this->db->expr( 'page_namespace', '!=', [ $this->assignmentNamespace, NS_FILE ] ) );
		} else {
			$query->andWhere( [ 'page_namespace' => $namespace ] );
		}

		$boundary = null;
		if ( $cursor && $cursor !== PHP_INT_MIN ) {
			$row = ( clone $query )->andWhere( [ $from => abs( $cursor ) ] )->fetchRow();
			if ( $row && $this->authority->authorizeRead( 'read', Title::newFromRow( $row ) ) ) {
				$boundary = $this->rowKey( $row );
			}
		}
		$backwards = $boundary !== null && $cursor < 0;
		$titles = $this->readMembers( $query, $boundary, $backwards );
		if ( !$titles && $boundary !== null ) {
			$boundary = null;
			$backwards = false;
			$titles = $this->readMembers( $query, null, false );
		}
		if ( !$titles ) {
			return [ 'titles' => [], 'letters' => [], 'previous' => 0, 'next' => 0 ];
		}
		$more = count( $titles ) > self::PAGE_SIZE;
		if ( $more ) {
			array_pop( $titles );
		}
		if ( $backwards ) {
			$titles = array_reverse( $titles );
		}
		return [
			'titles' => array_column( $titles, 'title' ),
			'letters' => array_map( fn ( $entry ) => $this->collation->getFirstLetter(
				$entry['title']->getCategorySortkey( $entry['prefix'] )
			), $titles ),
			'previous' => ( $backwards ? $more : $boundary !== null ) ? -$titles[0]['title']->getArticleID() : 0,
			'next' => ( $backwards || $more ) ? $titles[array_key_last( $titles )]['title']->getArticleID() : 0,
		];
	}

	/** The same direct membership index is used for browsing and counting. */
	private function memberQuery( array $targets ): SelectQueryBuilder {
		$query = $this->db->newSelectQueryBuilder()
			->select( [ 'page_namespace', 'page_title', 'page_id', 'page_is_redirect' ] )
			->caller( __METHOD__ );
		if ( $this->nativeCategory ) {
			return $query->select( [ 'target' => 'lt_title' ] )
				->from( 'categorylinks' )
				->join( 'linktarget', null, 'cl_target_id = lt_id' )
				->join( 'page', null, 'page_id = cl_from' )
				->where( [ 'lt_namespace' => NS_CATEGORY, 'lt_title' => $targets ] );
		}
		return $query->select( [ 'target' => 'eta_to' ] )
			->from( AssignmentStore::TABLE )
			->join( 'page', null, 'page_id = eta_from' )
			->where( [ 'eta_to' => $targets ] );
	}

	/**
	 * Batch counts of readable direct members of the supplied nodes. No implicit root
	 * or ancestor is counted. On a bounded read that cannot be completed, omit the
	 * counts rather than reporting incomplete numbers as exact.
	 *
	 * @param array<int,Title> $targets
	 * @return array<int,array{subassignments:int,pages:int,files:int}>
	 */
	public function counts( array $targets ): array {
		if ( !$targets ) { return []; }
		$keys = [];
		$counts = [];
		foreach ( $targets as $id => $title ) {
			if ( $title->inNamespace( $this->assignmentNamespace ) &&
				$this->authority->authorizeRead( 'read', $title ) ) {
				$keys[$title->getDBkey()] = $id;
				$counts[$id] = [ 'subassignments' => 0, 'pages' => 0, 'files' => 0 ];
			}
		}
		if ( !$keys ) { return []; }
		$limit = 20000;
		$rows = $this->memberQuery( array_map( 'strval', array_keys( $keys ) ) )->limit( $limit + 1 )->fetchResultSet();
		if ( $rows->numRows() > $limit ) { return []; }
		foreach ( $rows as $row ) {
			if ( !$this->authority->authorizeRead( 'read', Title::newFromRow( $row ) ) ) { continue; }
			$group = (int)$row->page_namespace === $this->assignmentNamespace ? 'subassignments' :
				( (int)$row->page_namespace === NS_FILE ? 'files' : 'pages' );
			$counts[$keys[$row->target]][$group]++;
		}
		return $counts;
	}

	/** @return list<array{title:Title,prefix:string}> */
	private function readMembers( SelectQueryBuilder $query, ?array $boundary, bool $backwards ): array {
		$limit = self::PAGE_SIZE + 1;
		$query->orderBy( [ $this->nativeCategory ? 'cl_sortkey' : 'eta_sortkey', 'page_id' ], $backwards ? 'DESC' : 'ASC' );
		$query->limit( $limit );
		$titles = [];
		do {
			$batch = clone $query;
			if ( $boundary !== null ) {
				$batch->andWhere( $this->db->buildComparison( $backwards ? '<' : '>', $boundary ) );
			}
			$rows = $batch->fetchResultSet();
			foreach ( $rows as $row ) {
				$boundary = $this->rowKey( $row );
				$title = Title::newFromRow( $row );
				if ( $this->authority->authorizeRead( 'read', $title ) ) {
					$titles[] = [ 'title' => $title, 'prefix' => $row->sort_prefix ];
					if ( count( $titles ) >= $limit ) {
						return $titles;
					}
				}
			}
		} while ( $rows->numRows() === $limit );
		return $titles;
	}

	private function rowKey( stdClass $row ): array {
		return [ ( $this->nativeCategory ? 'cl_sortkey' : 'eta_sortkey' ) => $row->sort_key, 'page_id' => (int)$row->page_id ];
	}
}
