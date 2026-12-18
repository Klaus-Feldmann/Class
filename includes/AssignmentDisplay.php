<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\Class;

use MediaWiki\Actions\Action;
use MediaWiki\Api\ApiBase;
use MediaWiki\Html\Html;
use MediaWiki\MainConfigNames;
use MediaWiki\MediaWikiServices;
use MediaWiki\Output\OutputPage;
use MediaWiki\Parser\ParserOutput;
use MediaWiki\Skin\Skin;
use MediaWiki\Title\Title;

final class AssignmentDisplay {
	private const PROPERTY = 'etymology:assignment-block';
	private const ASSIGNMENTS_PROPERTY = 'class:direct-assignments';
	private const JS_CONFIG = 'wgClassAssignmentBlock';

	public static function onOutputPageParserOutput( OutputPage $output, ParserOutput $parserOutput ): void {
		$source = $parserOutput->getTitle();
		$title = $output->getTitle();
		if ( !$title || !$source || $title->getNamespace() !== $source->getNamespace() ||
			$title->getDBkey() !== $source->getDBkey()
		) {
			return;
		}

		if ( Action::getActionName( $output->getContext() ) !== 'view' ) {
			return;
		}
		$assignments = $output->getConfig()->get( 'ClassShowAssignments' )
			? ( $parserOutput->getExtensionData( Hooks::DATA_KEY ) ?? [] )
			: [];
		$output->setProperty( self::ASSIGNMENTS_PROPERTY, $assignments );
		$parsedRevision = $parserOutput->getCacheRevisionId();
		$current = $parsedRevision === null || $parsedRevision === $title->getLatestRevID();
		$output->setProperty( self::PROPERTY, self::renderBlock( $output, $assignments, $current ) );
	}

	public static function onApiParseMakeOutputPage( ApiBase $api, OutputPage $output ): void {
		if ( $api->getRequest()->getBool( 'usearticle' ) ) {
			// A VisualEditor save replaces the categories in place even when
			// no assignments remain. Send the empty value in that case as well.
			$block = $output->getProperty( self::PROPERTY ) ?? '';
			// ApiParse's synthetic OutputPage may lack the requested oldid.
			// Only the saved current revision can offer a current-index hierarchy.
			$request = $api->getRequest();
			$oldid = $request->getInt( 'oldid' );
			if ( ( $oldid && $oldid !== $output->getTitle()->getLatestRevID() ) ||
				$request->getVal( 'text' ) !== null
			) {
				$block = self::renderBlock( $output, $output->getProperty( self::ASSIGNMENTS_PROPERTY ) ?? [], false );
			}
			$output->addJsConfigVars( self::JS_CONFIG, $block );
		}
	}

	private static function renderBlock( OutputPage $output, array $assignments, bool $allowHierarchy ): string {
		if ( !$assignments ) {
			return '';
		}
		$services = MediaWikiServices::getInstance();
		$authority = $output->getContext()->getAuthority();
		$namespace = Hooks::namespaceId();
		$titles = [];
		foreach ( array_keys( $assignments ) as $key ) {
			$title = Title::makeTitle( $namespace, (string)$key );
			if ( $authority->probablyCan( 'read', $title ) ) {
				$titles[$key] = $title;
			}
		}
		if ( !$titles ) {
			return '';
		}
		if ( $output->getRequest()->getFuzzyBool(
			'sortcat', $output->getConfig()->get( MainConfigNames::SortedCategories )
		) ) {
			$labels = array_map( static fn ( Title $title ) => $title->getText(), $titles );
			$keys = $services->getCollationFactory()->getCategoryCollation()->getSortKeys( $labels );
			asort( $keys, SORT_STRING );
			$titles = array_replace( $keys, $titles );
		}

		$services->getLinkBatchFactory()->newLinkBatch( $titles )->execute();
		$renderer = $services->getLinkRenderer();
		$links = '';
		foreach ( $titles as $title ) {
			$links .= Html::rawElement( 'li', [], $renderer->makeLink( $title, $title->getText() ) );
		}
		$label = Hooks::assignmentsLabel( $output );
		$toggle = $panel = '';
		$pageId = $output->getTitle()->getArticleID();
		if ( $allowHierarchy && $pageId > 0 && $output->getConfig()->get( 'ClassShowHierarchy' ) &&
			$output->isRevisionCurrent() && $output->getRequest()->getVal( 'diff' ) === null &&
			!$output->getRequest()->getInt( 'oldid' )
		) {
			$output->addModules( 'ext.class.hierarchy' );
			$output->addModuleStyles( 'ext.class.hierarchy.styles' );
			$toggle = Html::element( 'button', [
				'type' => 'button',
				'class' => 'aew-collapsible-toggle mw-collapsible-toggle mw-collapsible-toggle-collapsed class-hierarchy-toggle',
				'data-class-pageid' => $pageId,
				'aria-expanded' => 'false',
				'aria-controls' => 'class-hierarchy-panel',
				'aria-label' => $output->msg( 'class-hierarchy-open' )->text(),
				'title' => $output->msg( 'class-hierarchy-open' )->text(),
				'hidden' => true,
			], $output->msg( 'class-hierarchy-expand-symbol' )->text() );
			$panel = Html::element( 'div', [
				'id' => 'class-hierarchy-panel',
				'class' => 'class-hierarchy-panel',
				'hidden' => true,
			] );
		}
		return Html::rawElement(
			'div',
			[
				'id' => 'etymology-catlinks',
				'class' => 'catlinks',
				'data-mw-interface' => '',
				'role' => 'navigation',
				'aria-label' => $label,
			],
			Html::element( 'span', [], $label ) . $toggle .
				$output->msg( 'colon-separator' )->escaped() .
				Html::rawElement( 'ul', [ 'class' => 'class-direct-assignments' ], $links ) . $panel
		);
	}

	public static function onSkinAfterContent( string &$html, Skin $skin ): void {
		$html .= $skin->getOutput()->getProperty( self::PROPERTY ) ?? '';
	}

	public static function onAfterFinalPageOutput( OutputPage $output ): void {
		$block = $output->getProperty( self::PROPERTY );
		if ( !$block || $output->getSkin()->getSkinName() !== 'vector-2022' ) {
			return;
		}
		$html = ob_get_contents();
		if ( $html === false ) {
			return;
		}

		// Vector emits the core category block inside bodyContent but SkinAfterContent
		// outside it. Move our own block without parsing or rewriting the page HTML.
		$categories = $output->getSkin()->getCategories();
		$categoryStart = strrpos( $html, $categories );
		$oldBlock = strpos( $html, $block );
		if ( $categoryStart === false || $oldBlock === false || $categoryStart >= $oldBlock ) {
			return;
		}
		$wrapped = "<div id='mw-data-after-content'>\n\t$block\n</div>\n";
		$wrapperStart = strpos( $html, $wrapped, $categoryStart );
		$html = $wrapperStart !== false
			? substr_replace( $html, '', $wrapperStart, strlen( $wrapped ) )
			: substr_replace( $html, '', $oldBlock, strlen( $block ) );
		if ( ob_clean() ) {
			echo substr_replace( $html, "\n" . $block, $categoryStart + strlen( $categories ), 0 );
		}
	}
}
