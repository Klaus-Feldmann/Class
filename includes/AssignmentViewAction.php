<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\Class;

use MediaWiki\Actions\ViewAction;
use MediaWiki\MediaWikiServices;

final class AssignmentViewAction extends ViewAction {
	public function show() {
		// The article's modification time does not cover changes to its membership lists.
		MediaWikiServices::getInstance()->getHookContainer()->emitDeprecationWarnings();
		$this->getArticle()->view();
	}
}
