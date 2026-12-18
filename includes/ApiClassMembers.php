<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\Class;

use MediaWiki\Api\ApiBase;
use MediaWiki\Deferred\LinksUpdate\CategoryLinksTable;
use MediaWiki\MediaWikiServices;
use MediaWiki\Title\Title;
use Wikimedia\ParamValidator\ParamValidator;

/** Read only one explicitly requested branch; never recursively traverse descendants. */
final class ApiClassMembers extends ApiBase {
	public function execute(): void {
		$this->getMain()->setCacheMode( 'private' );
		$this->getMain()->setCacheMaxAge( 0 );
		$params = $this->extractRequestParams();
		$isCategory = $params['type'] === 'category';
		$namespaceId = $isCategory ? NS_CATEGORY : Hooks::namespaceId();
		if ( !$isCategory && !$this->getConfig()->get( 'ClassShowMemberTree' ) ) {
			$this->dieWithError( 'class-tree-disabled', 'disabled' );
		}
		$title = $params['pageid'] > 0 ? Title::newFromID( $params['pageid'] ) : null;
		if ( !$title || !$title->inNamespace( $namespaceId ) ||
			!$this->getAuthority()->authorizeRead( 'read', $title ) ) {
			$this->dieWithError( 'class-hierarchy-unavailable', 'unavailable' );
		}
		$services = MediaWikiServices::getInstance();
		$db = $isCategory ? $services->getConnectionProvider()->getReplicaDatabase( CategoryLinksTable::VIRTUAL_DOMAIN ) :
			$services->getConnectionProvider()->getReplicaDatabase();
		$members = new AssignmentMembers( $db, $this->getAuthority(),
			$services->getCollationFactory()->getCategoryCollation(), $namespaceId, $isCategory );
		$renderer = new MemberListRenderer( $this->getContext() );
		$html = '';
		$pages = [];
		$targets = [ $title->getArticleID() => $title ];
		foreach ( MemberListRenderer::groups() as $group => [ , $namespace ] ) {
			if ( $params['group'] !== 'all' && $params['group'] !== $group ) {
				continue;
			}
			$page = $members->getMembers( $title->getDBkey(), $group === 'subassignments' ? $namespaceId : $namespace,
				$params['group'] === 'all' ? 0 : $params['cursor'] );
			$pages[$group] = $page;
			foreach ( $page['titles'] as $member ) {
				$targets[$member->getArticleID()] = $member;
			}
		}
		$counts = $members->counts( $targets );
		$supplements = NodeSupplement::collect( $targets, $this->getAuthority() );
		if ( !$isCategory ) {
			foreach ( $pages as $group => $page ) {
				$html .= $renderer->branchGroup( $group, $title, $page, $supplements['values'], $counts );
			}
		}
		$result = [
			'html' => $html,
			'rootSupplement' => NodeSupplement::html( $supplements['values'][$title->getArticleID()] ?? null ),
			'supplementFailed' => $supplements['failed'],
		];
		if ( $params['structured'] ) {
			$groups = [];
			foreach ( $pages as $group => $page ) {
				$items = [];
				foreach ( $page['titles'] as $index => $member ) {
					$id = $member->getArticleID();
					$items[] = [ 'pageId' => $id, 'title' => $member->getPrefixedText(),
						'letter' => $page['letters'][$index], 'supplements' => $supplements['values'][$id] ?? [],
						...( $group === 'subassignments' ? [ 'memberCounts' => $counts[$id] ?? null ] : [] ) ];
				}
				$groups[] = [ 'group' => $group, 'members' => $items, 'previous' => $page['previous'], 'next' => $page['next'] ];
			}
			$result += [ 'version' => 1, 'pageId' => $title->getArticleID(), 'title' => $title->getPrefixedText(),
				'supplements' => $supplements['values'][$title->getArticleID()] ?? [], 'groups' => $groups,
				'memberCounts' => $counts[$title->getArticleID()] ?? null, 'type' => $params['type'], 'countSource' => 'readable-direct-index' ];
		}
		$this->getResult()->addValue( null, $this->getModuleName(), $result );
	}

	public function getAllowedParams(): array {
		return [
			'structured' => [ ParamValidator::PARAM_TYPE => 'boolean' ],
			'type' => [ ParamValidator::PARAM_TYPE => [ 'class', 'category' ], ParamValidator::PARAM_DEFAULT => 'class' ],
			'pageid' => [ ParamValidator::PARAM_TYPE => 'integer', ParamValidator::PARAM_REQUIRED => true ],
			'group' => [ ParamValidator::PARAM_TYPE => [ 'all', 'subassignments', 'pages', 'files' ],
				ParamValidator::PARAM_DEFAULT => 'all' ],
			'cursor' => [ ParamValidator::PARAM_TYPE => 'integer', ParamValidator::PARAM_DEFAULT => 0 ],
		];
	}

	public function isInternal(): bool {
		return true;
	}
}
