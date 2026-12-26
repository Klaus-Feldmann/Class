<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\Class;

use MediaWiki\SpecialPage\QueryPage;
use MediaWiki\Title\Title;

final class SpecialClassReport extends QueryPage {
	public function __construct( string $name ) {
		parent::__construct( $name );
	}

	public static function onWgQueryPages( array &$pages ): void {
		$pages[] = [ self::class, 'Wantedclasses' ];
		$pages[] = [ self::class, 'Unusedclasses' ];
	}

	private function isWanted(): bool {
		return $this->getName() === 'Wantedclasses';
	}

	public function getQueryInfo(): array {
		$ns = Hooks::namespaceId();
		if ( $this->isWanted() ) {
			// Only existing source pages count as members.
			return [
				'tables' => [ 'a' => AssignmentStore::TABLE, 'source' => 'page', 'target' => 'page' ],
				'fields' => [ 'namespace' => (string)$ns, 'title' => 'a.cla_to', 'value' => 'COUNT(*)' ],
				'conds' => [ 'target.page_id' => null ],
				'options' => [ 'GROUP BY' => 'a.cla_to' ],
				'join_conds' => [
					'source' => [ 'JOIN', 'source.page_id = a.cla_from' ],
					'target' => [ 'LEFT JOIN', [ 'target.page_title = a.cla_to', 'target.page_namespace' => $ns ] ],
				],
			];
		}

		// Treat classes with only orphaned index rows as unused as well.
		return [
			'tables' => [ 'target' => 'page', 'a' => AssignmentStore::TABLE, 'source' => 'page' ],
			'fields' => [ 'namespace' => 'target.page_namespace', 'title' => 'target.page_title', 'value' => 'COUNT(source.page_id)' ],
			'conds' => [ 'target.page_namespace' => $ns, 'target.page_is_redirect' => 0 ],
			'options' => [
				'GROUP BY' => [ 'target.page_namespace', 'target.page_title' ],
				'HAVING' => 'COUNT(source.page_id) = 0',
			],
			'join_conds' => [
				'a' => [ 'LEFT JOIN', 'a.cla_to = target.page_title' ],
				'source' => [ 'LEFT JOIN', 'source.page_id = a.cla_from' ],
			],
		];
	}

	protected function getOrderFields(): array {
		return $this->isWanted() ? [ 'value', 'title' ] : [ 'title' ];
	}

	protected function sortDescending(): bool {
		return $this->isWanted();
	}

	protected function getGroupName(): string {
		return 'maintenance';
	}

	protected function getPageHeader(): string {
		return $this->msg( $this->isWanted() ? 'class-wantedclasses-intro' : 'class-unusedclasses-intro' )->parseAsBlock();
	}

	public function isSyndicated(): bool {
		return false;
	}

	public function preprocessResults( $db, $res ): void {
		$this->executeLBFromResultWrapper( $res );
	}

	public function formatResult( $skin, $result ): string {
		$title = Title::makeTitle( (int)$result->namespace, $result->title );
		$link = $this->getLinkRenderer()->makeLink( $title, $title->getText() );
		return $this->isWanted()
			? $this->getLanguage()->specialList( $link, $this->msg( 'nmembers' )->numParams( (int)$result->value )->escaped() )
			: $link;
	}
}
