<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\Class;

use MediaWiki\Title\Title;
use Wikimedia\Rdbms\IReadableDatabase;

final class ClassHierarchyParents implements HierarchyParentProvider {
	public function __construct(
		private readonly IReadableDatabase $db,
		private readonly int $namespace
	) {
	}

	public function readParents( array $pageIds, int $limit ): iterable {
		if ( !$pageIds || $limit <= 0 ) {
			return;
		}
		$rows = $this->db->newSelectQueryBuilder()
			->select( [ 'eta_from', 'eta_to', 'target_id' => 'target_page.page_id' ] )
			->from( AssignmentStore::TABLE )
			->leftJoin( 'page', 'target_page', [
				'target_page.page_title = eta_to',
				'target_page.page_namespace' => $this->namespace,
			] )
			->where( [ 'eta_from' => $pageIds ] )
			->orderBy( [ 'eta_from', 'eta_to' ] )
			->limit( $limit )
			->caller( __METHOD__ )
			->fetchResultSet();
		foreach ( $rows as $row ) {
			yield [
				'from' => (int)$row->eta_from,
				'title' => Title::makeTitle( $this->namespace, $row->eta_to ),
				'id' => (int)$row->target_id,
			];
		}
	}
}
