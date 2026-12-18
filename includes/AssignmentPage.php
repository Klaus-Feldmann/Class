<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\Class;

use MediaWiki\Html\Html;
use MediaWiki\MediaWikiServices;
use MediaWiki\Page\Article;

final class AssignmentPage extends Article {
	public function getActionOverrides() {
		return parent::getActionOverrides() + [ 'view' => AssignmentViewAction::class ];
	}

	public function view() {
		$context = $this->getContext();
		$request = $context->getRequest();
		if ( $request->getVal( 'diff' ) !== null && $this->isDiffOnlyView() ) {
			parent::view();
			return;
		}

		$output = $context->getOutput();
		// Membership can change when a different page is edited.
		$output->disableClientCache();
		$output->setCdnMaxage( 0 );
		parent::view();

		$title = $this->getTitle();
		$authority = $context->getAuthority();
		if ( $output->getRedirect() || !$authority->authorizeRead( 'read', $title ) ) {
			return;
		}

		$services = MediaWikiServices::getInstance();
		$namespace = Hooks::namespaceId();
		$members = new AssignmentMembers(
			$services->getConnectionProvider()->getReplicaDatabase(),
			$authority,
			$services->getCollationFactory()->getCategoryCollation(),
			$namespace
		);
		$groups = MemberListRenderer::groups();
		$renderer = new MemberListRenderer( $context );
		$tree = $context->getConfig()->get( 'ClassShowMemberTree' ) &&
			!$request->getInt( 'oldid' ) && $request->getVal( 'diff' ) === null;
		$params = [];
		foreach ( array_keys( $groups ) as $group ) {
			$key = "etymology-$group";
			$cursor = $request->getInt( $key );
			if ( $cursor ) {
				$params[$key] = $cursor;
			}
		}
		if ( $request->getInt( 'oldid' ) > 0 ) {
			$params['oldid'] = $request->getInt( 'oldid' );
		}
		if ( $request->getVal( 'redirect' ) === 'no' ) {
			$params['redirect'] = 'no';
		}

		$html = '';
		foreach ( $groups as $group => [ $heading, $memberNamespace ] ) {
			$key = "etymology-$group";
			$page = $members->getMembers( $title->getDBkey(), $memberNamespace, $params[$key] ?? 0 );
			if ( $page['titles'] ) {
				$html .= $this->renderList(
					$group, $heading, $renderer->list( $group, $page, true, $tree, [],
						$group === 'subassignments' ? $members->counts( array_combine(
							array_map( static fn ( $title ) => $title->getArticleID(), $page['titles'] ), $page['titles'] ) ) : [] ),
					$this->renderNavigation( $heading, $params, $key, $page['previous'], $page['next'] )
				);
			}
		}
		if ( $html !== '' ) {
			$output->addModuleStyles( 'mediawiki.action.styles' );
			if ( $tree ) {
				$output->addModules( 'ext.class.tree' );
				$output->addModuleStyles( 'ext.class.tree.styles' );
			}
			$output->addHTML( Html::rawElement( 'div', [ 'id' => 'etymology-members',
				'data-class-root-id' => $title->getArticleID() ], $html ) );
		}
	}

	private function renderList( string $group, string $heading, string $items, string $navigation = '' ): string {
		return Html::rawElement(
			'section', [ 'id' => "etymology-$group", 'class' => 'etymology-member-group' ],
			Html::element( 'h2', [], $this->headingText( $heading ) ) . $items . $navigation
		);
	}

	private function headingText( string $heading ): string {
		return ( new MemberListRenderer( $this->getContext() ) )->heading( $heading, $this->getTitle() );
	}

	private function renderNavigation( string $heading, array $params, string $key, int $previous, int $next ): string {
		if ( !$previous && !$next ) {
			return '';
		}
		$context = $this->getContext();
		$links = [];
		foreach ( [ 'prev' => $previous, 'next' => $next ] as $direction => $cursor ) {
			if ( $cursor ) {
				$params[$key] = $cursor;
				$links[] = Html::element(
					'a',
					[
						'href' => $this->getTitle()->getLocalURL( $params ) . "#$key",
						'rel' => $direction,
					],
					$context->msg( $direction === 'prev' ? 'class-members-previous' : 'class-members-next' )->text()
				);
			}
		}
		return Html::rawElement(
			'nav',
			[ 'aria-label' => $context->msg( 'class-members-navigation' )
				->params( $this->headingText( $heading ) )->text() ],
			implode( ' ', $links )
		);
	}
}
