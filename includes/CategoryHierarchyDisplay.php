<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\Class;

use MediaWiki\Actions\Action;
use MediaWiki\Output\OutputPage;
use MediaWiki\Skin\Skin;

/** Adds only client resources to eligible page views; the native HTML is not replaced. */
final class CategoryHierarchyDisplay {
	public static function eligiblePageId( OutputPage $output ): int {
		$title = $output->getTitle();
		if ( !$output->getConfig()->get( 'ClassShowCategoryHierarchy' ) ||
			!$title || Action::getActionName( $output->getContext() ) !== 'view' ||
			!$output->isRevisionCurrent() ||
			$output->getRequest()->getVal( 'diff' ) !== null ||
			$output->getRequest()->getInt( 'oldid' )
		) {
			return 0;
		}
		return $title->getArticleID();
	}

	public static function onBeforePageDisplay( OutputPage $output, Skin $skin ): void {
		if ( self::eligiblePageId( $output ) > 0 ) {
			// Also available if VE adds the first category without a full reload.
			$output->addModules( 'ext.class.hierarchy' );
			$output->addModuleStyles( 'ext.class.hierarchy.styles' );
		}
	}
}
