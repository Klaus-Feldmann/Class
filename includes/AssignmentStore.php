<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\Class;

use MediaWiki\Deferred\LinksUpdate\LinksUpdate;
use MediaWiki\Installer\DatabaseUpdater;
use MediaWiki\MainConfigNames;
use MediaWiki\MediaWikiServices;
use MediaWiki\Page\ProperPageIdentity;
use MediaWiki\Parser\Sanitizer;
use MediaWiki\Permissions\Authority;
use MediaWiki\Revision\RenderedRevision;
use MediaWiki\Title\Title;
use WeakMap;
use Wikimedia\Rdbms\IDatabase;

final class AssignmentStore {
	public const TABLE = 'etymology_assignments';

	/** @var WeakMap<LinksUpdate,int>|null */
	private static ?WeakMap $revisionIds = null;

	public static function onLoadExtensionSchemaUpdates( DatabaseUpdater $updater ): void {
		$type = $updater->getDB()->getType();
		$updater->addExtensionTable( self::TABLE, __DIR__ . "/../sql/$type/tables-generated.sql" );
	}

	public static function onRevisionDataUpdates(
		Title $title, RenderedRevision $renderedRevision, array &$updates
	): void {
		self::$revisionIds ??= new WeakMap();
		foreach ( $updates as $update ) {
			if ( $update instanceof LinksUpdate ) {
				self::$revisionIds[$update] = $renderedRevision->getRevision()->getId();
			}
		}
	}

	public static function onLinksUpdate( LinksUpdate $update ): void {
		$services = MediaWikiServices::getInstance();
		$dbw = $services->getConnectionProvider()->getPrimaryDatabase();
		$from = $update->getPageId();
		$source = $update->getTitle();
		$output = $update->getParserOutput();
		$revisionId = self::$revisionIds[$update] ?? $output->getCacheRevisionId();
		$assignments = $output->getExtensionData( Hooks::DATA_KEY ) ?? [];
		$batchSize = $services->getMainConfig()->get( MainConfigNames::UpdateRowsPerQuery );
		$prefixes = [];
		$inputs = [];
		if ( $assignments ) {
			$converter = $services->getLanguageConverterFactory()->getLanguageConverter();
			$default = $output->getPageProperty( 'defaultsort' ) ?? '';
			foreach ( $assignments as $target => $key ) {
				$key = $converter->convertCategoryKey( $key === '' ? $default : $key );
				$prefix = mb_strcut( str_replace( "\n", '', Sanitizer::decodeCharReferences( $key ) ), 0, 255 );
				$targetTitle = Title::makeTitle( Hooks::namespaceId(), (string)$target );
				$name = (string)$target;
				$converter->findVariantLink( $name, $targetTitle, true );
				$name = $targetTitle->getDBkey();
				$prefixes[$name] = $prefix;
				$inputs[$name] = $source->getCategorySortkey( $prefix );
			}
		}

		$rows = [];
		if ( $inputs ) {
			$collation = $services->getCollationFactory()->getCategoryCollation();
			foreach ( $collation->getSortKeys( $inputs ) as $target => $sortKey ) {
				$rows[$target] = [
					'eta_from' => $from,
					'eta_to' => (string)$target,
					'eta_sortkey_prefix' => $prefixes[$target],
					// Hex preserves byte order and also works on databases that store
					// MediaWiki's binary schema type as text.
					'eta_sortkey' => bin2hex( substr( $sortKey, 0, 230 ) ),
				];
			}
		}

		$dbw->doAtomicSection( __METHOD__, static function () use (
			$dbw, $from, $source, $revisionId, $output, $rows, $batchSize
		): void {
			// Serialize changes for this page, including updates from old revisions.
			$page = $dbw->newSelectQueryBuilder()
				->select( [ 'page_latest', 'page_namespace', 'page_title', 'page_links_updated' ] )
				->from( 'page' )
				->where( [ 'page_id' => $from ] )
				->forUpdate()
				->caller( __METHOD__ )
				->fetchRow();
			if ( !$page ||
				( $revisionId !== null && (int)$page->page_latest !== $revisionId ) ||
				(int)$page->page_namespace !== $source->getNamespace() ||
				$page->page_title !== $source->getDBkey() ||
				( $page->page_links_updated !== null &&
					$page->page_links_updated > $dbw->timestamp( $output->getCacheTime() ) )
			) {
				return;
			}
			self::updateRows( $dbw, $from, $rows, $batchSize );
		}, IDatabase::ATOMIC_CANCELABLE );
	}

	private static function updateRows( IDatabase $dbw, int $from, array $rows, int $batchSize ): void {
		$remove = [];
		$current = $dbw->newSelectQueryBuilder()
			->select( [ 'eta_to', 'eta_sortkey_prefix', 'eta_sortkey' ] )
			->from( self::TABLE )
			->where( [ 'eta_from' => $from ] )
			->forUpdate()
			->caller( __METHOD__ )
			->fetchResultSet();
		foreach ( $current as $row ) {
			$target = $row->eta_to;
			if ( isset( $rows[$target] ) &&
				$rows[$target]['eta_sortkey_prefix'] === $row->eta_sortkey_prefix &&
				$rows[$target]['eta_sortkey'] === $row->eta_sortkey
			) {
				unset( $rows[$target] );
			} else {
				$remove[] = $target;
			}
		}
		foreach ( array_chunk( $remove, $batchSize ) as $targets ) {
			$dbw->newDeleteQueryBuilder()
				->deleteFrom( self::TABLE )
				->where( [ 'eta_from' => $from, 'eta_to' => $targets ] )
				->caller( __METHOD__ )
				->execute();
		}
		foreach ( array_chunk( $rows, $batchSize ) as $batch ) {
			$dbw->newInsertQueryBuilder()
				->insertInto( self::TABLE )
				->rows( $batch )
				->caller( __METHOD__ )
				->execute();
		}
	}

	public static function onPageDeleteComplete(
		ProperPageIdentity $page, Authority $deleter, string $reason, int $pageId
	): void {
		MediaWikiServices::getInstance()->getConnectionProvider()->getPrimaryDatabase()
			->newDeleteQueryBuilder()
			->deleteFrom( self::TABLE )
			->where( [ 'eta_from' => $pageId ] )
			->caller( __METHOD__ )
			->execute();
	}
}
