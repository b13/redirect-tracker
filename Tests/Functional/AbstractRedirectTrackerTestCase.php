<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\RedirectTracker\Tests\Functional;

use B13\RedirectTracker\Storage\AggregatingDatabaseStorage;
use B13\RedirectTracker\Storage\DatabaseStorage;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

abstract class AbstractRedirectTrackerTestCase extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = ['redirects', 'dashboard'];
    protected array $testExtensionsToLoad = ['b13/view-tracker', 'b13/redirect-tracker'];

    /**
     * @param array<string, mixed> $values
     */
    protected function insertRedirect(int $uid, string $type = 'default', array $values = []): void
    {
        $this->getConnectionPool()->getConnectionForTable('sys_redirect')->insert('sys_redirect', $values + [
            'uid' => $uid,
            'pid' => 0,
            'redirect_type' => $type,
            'source_host' => '*',
            'source_path' => '/redirect-' . $uid,
            'target' => 'https://www.example.com/' . $uid,
            'target_statuscode' => 307,
            'createdon' => strtotime('-2 years'),
            'tx_redirecttracker_enable' => 0,
        ]);
    }

    protected function insertRawHit(int $redirectUid, int $timestamp, string $type = 'default', array $dimensions = []): void
    {
        $this->getConnectionPool()->getConnectionForTable(DatabaseStorage::TABLE_NAME)->insert(DatabaseStorage::TABLE_NAME, $dimensions + [
            'redirect_uid' => $redirectUid,
            'redirect_type' => $type,
            'timestamp' => $timestamp,
        ]);
    }

    protected function insertCount(string $table, int $redirectUid, int $time, int $hits): void
    {
        $timeField = AggregatingDatabaseStorage::HIT_TABLES[$table];
        $this->getConnectionPool()->getConnectionForTable($table)->insert($table, [
            'redirect_uid' => $redirectUid,
            $timeField => $time,
            'hits' => $hits,
        ]);
    }

    /**
     * @return list<array<string, int|string>>
     */
    protected function rows(string $table, string $orderBy): array
    {
        $rows = $this->getConnectionPool()->getConnectionForTable($table)
            ->select(['*'], $table, [], [], [$orderBy => 'ASC', 'redirect_uid' => 'ASC'])
            ->fetchAllAssociative();
        return array_map(static fn(array $row): array => array_map(
            static fn(mixed $value): int|string => is_numeric($value) ? (int)$value : (string)$value,
            $row
        ), $rows);
    }
}
