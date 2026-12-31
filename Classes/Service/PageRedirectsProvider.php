<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\RedirectTracker\Service;

use B13\RedirectTracker\Command\ListUnusedRedirectsCommand;
use B13\RedirectTracker\Storage\AggregatingDatabaseStorage;
use B13\RedirectTracker\Tracking\TrackingPolicy;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * The redirects, QR codes, and short URLs that point to a page, with their
 * hits of the last days.
 */
class PageRedirectsProvider
{
    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly AggregatingDatabaseStorage $storage,
        private readonly TrackingPolicy $trackingPolicy,
    ) {}

    /**
     * Most hit redirects first. Redirects to a translation are part of the
     * list, as their target is the page in the default language as well.
     * Disabled and expired redirects are included, marked by their status.
     *
     * @return list<array{uid: int, type: string, status: string, source: string, statusCode: int, isTracked: bool, hits: int}>
     */
    public function getRedirectsToPage(int $pageUid, int $days): array
    {
        $rows = $this->findRedirects($this->getDefaultLanguagePageUid($pageUid));
        if ($rows === []) {
            return [];
        }
        $hits = $this->storage->getHitsForRedirects(
            array_map(static fn(array $row): int => (int)$row['uid'], $rows),
            (new \DateTimeImmutable('-' . $days . ' days 00:00:00'))->getTimestamp()
        );

        $now = time();
        $redirects = [];
        foreach ($rows as $row) {
            $uid = (int)$row['uid'];
            $host = (string)$row['source_host'];
            $redirects[] = [
                'uid' => $uid,
                'type' => (string)$row['redirect_type'],
                'status' => ListUnusedRedirectsCommand::status($row, $now),
                'source' => ($host === '*' ? '' : $host) . $row['source_path'],
                'statusCode' => (int)$row['target_statuscode'],
                'isTracked' => $this->trackingPolicy->isTracked($row),
                'hits' => $hits[$uid] ?? 0,
            ];
        }
        usort($redirects, static fn(array $a, array $b): int => [$b['hits'], $a['source']] <=> [$a['hits'], $b['source']]);
        return $redirects;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function findRedirects(int $pageUid): array
    {
        $target = 't3://page?uid=' . $pageUid;
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('sys_redirect');
        $queryBuilder->getRestrictions()->removeAll()->add(GeneralUtility::makeInstance(DeletedRestriction::class));
        $conditions = [$queryBuilder->expr()->eq('target', $queryBuilder->createNamedParameter($target))];
        // Further link parameters, an anchor, or typolink options like a link title may follow
        foreach (['&', '#', ' '] as $separator) {
            $conditions[] = $queryBuilder->expr()->like(
                'target',
                $queryBuilder->createNamedParameter($queryBuilder->escapeLikeWildcards($target . $separator) . '%')
            );
        }
        return $queryBuilder
            ->select('uid', 'redirect_type', 'source_host', 'source_path', 'target_statuscode', 'disabled', 'starttime', 'endtime', 'tx_redirecttracker_enable')
            ->from('sys_redirect')
            ->where($queryBuilder->expr()->or(...$conditions))
            ->executeQuery()
            ->fetchAllAssociative();
    }

    /**
     * After a language switch, the page module passes the translated page.
     */
    private function getDefaultLanguagePageUid(int $pageUid): int
    {
        $page = BackendUtility::getRecord('pages', $pageUid, 'l10n_parent');
        return (int)($page['l10n_parent'] ?? 0) ?: $pageUid;
    }
}
