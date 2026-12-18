<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\Class;

use MediaWiki\Api\ApiBase;
use MediaWiki\MediaWikiServices;
use MediaWiki\Title\Title;
use Wikimedia\ParamValidator\ParamValidator;
use Wikimedia\ParamValidator\TypeDef\IntegerDef;

/** Read only direct, indexed assignments, not the transitive hierarchy. */
final class ApiClassAssignments extends ApiBase {
	public function execute(): void {
		$this->getMain()->setCacheMode( 'private' );
		$this->getMain()->setCacheMaxAge( 0 );
		$params = $this->extractRequestParams();
		$title = $params['pageid'] > 0 ? Title::newFromID( $params['pageid'] ) : null;
		if ( !$title || !$this->getAuthority()->authorizeRead( 'read', $title ) ) {
			$this->dieWithError( 'class-hierarchy-unavailable', 'unavailable' );
		}
		$services = MediaWikiServices::getInstance();
		$members = new AssignmentMembers( $services->getConnectionProvider()->getReplicaDatabase(),
			$this->getAuthority(), $services->getCollationFactory()->getCategoryCollation(), Hooks::namespaceId() );
		// Use the same authorized and collated parent list as Class itself. Limit
		// returned rows, then batch link existence without parsing wikitext.
		$all = $members->getParents( $title->getArticleID() );
		$offset = $params['offset'];
		$limit = $params['limit'];
		$parents = array_slice( $all, $offset, $limit );
		$services->getLinkBatchFactory()->newLinkBatch( $parents )->execute();
		$rows = [];
		foreach ( $parents as $parent ) {
			$rows[] = [ 'title' => $parent->getPrefixedText(), 'pageId' => $parent->getArticleID() ];
		}
		$this->getResult()->addValue( null, $this->getModuleName(), [
			'version' => 1, 'pageId' => $title->getArticleID(), 'title' => $title->getPrefixedText(),
			'source' => 'assignment-index', 'assignments' => $rows,
			'nextOffset' => $offset + count( $rows ) < count( $all ) ? $offset + count( $rows ) : null,
		] );
	}

	public function getAllowedParams(): array {
		return [
			'pageid' => [ ParamValidator::PARAM_TYPE => 'integer', ParamValidator::PARAM_REQUIRED => true ],
			'offset' => [ ParamValidator::PARAM_TYPE => 'integer', ParamValidator::PARAM_DEFAULT => 0, IntegerDef::PARAM_MIN => 0 ],
			'limit' => [ ParamValidator::PARAM_TYPE => 'integer', ParamValidator::PARAM_DEFAULT => 100,
				IntegerDef::PARAM_MIN => 1, IntegerDef::PARAM_MAX => 100 ],
		];
	}
	public function isInternal(): bool { return true; }
}
