<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\Class;

use MediaWiki\Api\ApiBase;
use MediaWiki\Deferred\LinksUpdate\CategoryLinksTable;
use MediaWiki\MediaWikiServices;
use MediaWiki\Title\Title;
use Wikimedia\ParamValidator\ParamValidator;

final class ApiClassHierarchy extends ApiBase {
	public function execute(): void {
		$this->getMain()->setCacheMode( 'private' );
		$this->getMain()->setCacheMaxAge( 0 );
		$params = $this->extractRequestParams();
		$isCategory = $params['type'] === 'category';
		$enabled = $isCategory
			? $this->getConfig()->get( 'ClassShowCategoryHierarchy' )
			: ( $this->getConfig()->get( 'ClassShowAssignments' ) && $this->getConfig()->get( 'ClassShowHierarchy' ) );
		if ( !$enabled ) {
			$this->dieWithError( 'class-hierarchy-disabled', 'disabled' );
		}
		$id = $params['pageid'];
		$title = $id > 0 ? Title::newFromID( $id ) : null;
		if ( !$title || !$this->getAuthority()->authorizeRead( 'read', $title ) ) {
			$this->dieWithError( 'class-hierarchy-unavailable', 'unavailable' );
		}
		$services = MediaWikiServices::getInstance();
		$connections = $services->getConnectionProvider();
		if ( $isCategory ) {
			// Same visibility policy as Skin::getCategoryLinks().
			$showHidden = $title->inNamespace( NS_CATEGORY ) ||
				$services->getUserOptionsLookup()->getBoolOption( $this->getUser(), 'showhiddencats' );
			$provider = new CategoryHierarchyParents(
				$connections->getReplicaDatabase( CategoryLinksTable::VIRTUAL_DOMAIN ),
				$showHidden
			);
		} else {
			$provider = new ClassHierarchyParents( $connections->getReplicaDatabase(), Hooks::namespaceId() );
		}
		$hierarchy = new Hierarchy(
			$provider,
			$this->getAuthority(),
			$services->getCollationFactory()->getCategoryCollation()
		);
		$graph = $hierarchy->collect( $title, $id );
		// Avoid additional per-link existence/redirect queries in the renderer.
		if ( microtime( true ) < $graph['deadline'] ) {
			$services->getLinkBatchFactory()->newLinkBatch( array_column( $graph['nodes'], 'title' ) )->execute();
		}
		// Supplement lookup is separate from the graph budget and never happens on page view.
		$targets = [];
		foreach ( $graph['nodes'] as $node ) {
			if ( $node['id'] > 0 ) {
				$targets[$node['id']] = $node['title'];
			}
		}
		$started = microtime( true );
		$supplements = NodeSupplement::collect( $targets, $this->getAuthority() );
		$graph['deadline'] += microtime( true ) - $started;
		$graph['supplements'] = $supplements['values'];
		$graph['supplementFailed'] = $supplements['failed'];
		$renderer = new HierarchyRenderer(
			$services->getLinkRenderer(), $this->getContext(), Hierarchy::MAX_ROWS, $isCategory
		);
		$result = $renderer->render( $graph );
		if ( $params['structured'] ) {
			$nodes = [];
			foreach ( $graph['nodes'] as $key => $node ) {
				$nodes[] = [ 'key' => $key, 'pageId' => $node['id'],
					'title' => $node['title']->getPrefixedText(),
					'parents' => array_values( $graph['parents'][$key] ?? [] ),
					'supplements' => $graph['supplements'][$node['id']] ?? [] ];
			}
			$result += [ 'version' => 1, 'root' => $graph['root'], 'nodes' => $nodes,
				'graphComplete' => $graph['complete'], 'supplementFailed' => $supplements['failed'] ];
		}
		$this->getResult()->addValue( null, $this->getModuleName(), $result );
	}

	public function getAllowedParams(): array {
		return [
			'type' => [
				ParamValidator::PARAM_TYPE => [ 'class', 'category' ],
				ParamValidator::PARAM_DEFAULT => 'class',
			],
			'structured' => [ ParamValidator::PARAM_TYPE => 'boolean' ],
			'pageid' => [
				ParamValidator::PARAM_TYPE => 'integer',
				ParamValidator::PARAM_REQUIRED => true,
			],
		];
	}

	public function isInternal(): bool {
		return true;
	}
}
