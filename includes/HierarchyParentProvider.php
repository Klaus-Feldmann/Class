<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\Class;

/** Read-only, bounded source of directed parent relations. */
interface HierarchyParentProvider {
	/**
	 * @param list<int> $pageIds
	 * @param int $limit Maximum rows, including the overflow sentinel requested by caller.
	 * @return iterable<array{from:int,title:\MediaWiki\Title\Title,id:int}>
	 */
	public function readParents( array $pageIds, int $limit ): iterable;
}
