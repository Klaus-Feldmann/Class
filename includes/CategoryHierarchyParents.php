<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\Class;

use MediaWiki\Title\Title;
use Wikimedia\Rdbms\IReadableDatabase;

/** Reads native MediaWiki category links, without copying or changing them. */
final class CategoryHierarchyParents implements HierarchyParentProvider {
	public function __construct(
		private readonly IReadableDatabase $db,
		private readonly bool $showHidden
	) {
	}

	public function readParents( array $pageIds, int $limit ): iterable {
		if ( !$pageIds || $limit <= 0 ) {
			return;
		}
		$query = $this->db->newSelectQueryBuilder()
			->select( [ 'cl_from', 'lt_title', 'target_id' => 'target_page.page_id' ] )
			->from( 'categorylinks' )
			->join( 'linktarget', null, 'cl_target_id = lt_id' )
			->leftJoin( 'page', 'target_page', [
				'target_page.page_title = lt_title',
				'target_page.page_namespace' => NS_CATEGORY,
			] )
			->where( [ 'cl_from' => $pageIds, 'lt_namespace' => NS_CATEGORY ] )
			->orderBy( [ 'cl_from', 'cl_target_id' ] )
			->limit( $limit )
			->caller( __METHOD__ );
		if ( !$this->showHidden ) {
			$query->leftJoin( 'page_props', 'hidden_prop', [
				'hidden_prop.pp_page = target_page.page_id',
				'hidden_prop.pp_propname' => 'hiddencat',
			] )->andWhere( [ 'hidden_prop.pp_page' => null ] );
		}
		foreach ( $query->fetchResultSet() as $row ) {
			yield [
				'from' => (int)$row->cl_from,
				'title' => Title::makeTitle( NS_CATEGORY, $row->lt_title ),
				'id' => (int)$row->target_id,
			];
		}
	}
}
