<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\Class\Maintenance;

use MediaWiki\Content\Renderer\ContentParseParams;
use MediaWiki\Extension\Class\AssignmentStore;
use MediaWiki\Extension\Class\Hooks;
use MediaWiki\Maintenance\Maintenance;
use MediaWiki\Parser\ParserOptions;
use MediaWiki\Revision\SlotRecord;
use MediaWiki\Title\Title;

final class InspectAssignments extends Maintenance {
	public function __construct() {
		parent::__construct();
		$this->requireExtension( 'Class' );
		$this->addDescription( 'Read category and Class probe metadata from both parsers.' );
		$this->addArg( 'page', 'Existing test page' );
		$this->addOption( 'stored', 'Also read the stored Class assignments from the primary database.' );
	}

	public function execute(): void {
		$title = Title::newFromText( $this->getArg( 0 ) );
		$revision = $title ? $this->getServiceContainer()->getRevisionLookup()->getRevisionByTitle( $title ) : null;
		$content = $revision?->getContent( SlotRecord::MAIN );
		if ( !$content ) {
			$this->fatalError( 'Test page does not exist.' );
		}

		$results = [];
		foreach ( [ 'php' => false, 'parsoid' => true ] as $name => $useParsoid ) {
			$options = ParserOptions::newFromAnon();
			$options->setUseParsoid( $useParsoid );
			$output = $content->getContentHandler()->getParserOutput(
				$content, new ContentParseParams( $title, $revision, $options )
			);
			$categories = [];
			foreach ( $output->getCategoryNames() as $category ) {
				$categories[$category] = $output->getCategorySortKey( $category );
			}
			$results[$name] = [
				'categories' => (object)$categories,
				'assignments' => (object)( $output->getExtensionData( Hooks::DATA_KEY ) ?? [] ),
			];
		}
		if ( $this->hasOption( 'stored' ) ) {
			$db = $this->getServiceContainer()->getConnectionProvider()->getPrimaryDatabase();
			$rows = $db->newSelectQueryBuilder()
				->select( [ 'eta_to', 'eta_sortkey_prefix', 'eta_sortkey' ] )
				->from( AssignmentStore::TABLE )
				->where( [ 'eta_from' => $revision->getPageId() ] )
				->orderBy( [ 'eta_sortkey', 'eta_to' ] )
				->caller( __METHOD__ )
				->fetchResultSet();
			$stored = [];
			foreach ( $rows as $row ) {
				$stored[$row->eta_to] = [
					'sortKeyPrefix' => $row->eta_sortkey_prefix,
					'sortKeyHex' => $row->eta_sortkey,
				];
			}
			$results['stored'] = (object)$stored;
		}
		$this->output( json_encode( $results, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR ) . "\n" );
	}
}

return InspectAssignments::class;
