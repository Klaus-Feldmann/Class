<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\Class;

use MediaWiki\Installer\DatabaseUpdater;
use RuntimeException;

/** One-time offline conversion of the original physical membership index. */
final class ClassSchemaMigration {
	public static function migrate( DatabaseUpdater $updater ): bool {
		$db = $updater->getDB();
		$old = 'etymology_assignments';
		$new = AssignmentStore::TABLE;
		if ( !$db->tableExists( $old, __METHOD__ ) ) {
			return false;
		}
		if ( !$db->tableExists( $new, __METHOD__ ) ) {
			throw new RuntimeException( 'Class migration: target table not created; source preserved.' );
		}

		$count = static fn ( string $table ): int => (int)$db->newSelectQueryBuilder()
			->select( 'COUNT(*)' )->from( $table )->caller( __METHOD__ )->fetchField();
		$sourceCount = $count( $old );
		if ( $count( $new ) === 0 && $sourceCount > 0 ) {
			$db->insertSelect( $new, $old, [
				'cla_from' => 'eta_from', 'cla_to' => 'eta_to',
				'cla_sortkey_prefix' => 'eta_sortkey_prefix', 'cla_sortkey' => 'eta_sortkey',
			], '*', __METHOD__, [ 'NO_AUTO_COLUMNS' ] );
		}
		// On rerun after an interrupted migration, only accept a complete identical copy.
		// Both indices have a unique (source,target) primary key. Check counts AND every
		// row's two sort values before retiring the old table.
		$difference = $db->newSelectQueryBuilder()
			->select( '1' )->from( $old, 'oldrow' )
			->leftJoin( $new, 'newrow', [
				'oldrow.eta_from = newrow.cla_from', 'oldrow.eta_to = newrow.cla_to',
			] )->where( 'newrow.cla_from IS NULL OR oldrow.eta_sortkey_prefix <> newrow.cla_sortkey_prefix OR oldrow.eta_sortkey <> newrow.cla_sortkey' )
			->limit( 1 )->caller( __METHOD__ )->fetchField();
		if ( $count( $new ) !== $sourceCount || $count( $old ) !== $sourceCount || $difference !== false ) {
			throw new RuntimeException( 'Class migration: membership index differs; both tables preserved. Stop and inspect before continuing.' );
		}
		$db->dropTable( $old, __METHOD__ );
		$updater->output( "Class: migrated and verified $sourceCount assignment rows.\n" );
		return true;
	}
}
