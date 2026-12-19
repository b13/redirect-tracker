<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\RedirectTracker\Widgets\Provider;

use B13\RedirectTracker\Storage\RedirectStorageInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Database\ConnectionPool;

class TopRedirectsDataProvider
{
    public function __construct(
        #[Autowire(service: 'b13redirectTracker.storage')]
        protected readonly RedirectStorageInterface $storage,
        protected readonly ConnectionPool $connectionPool
    ) {}

    public function getTopRedirects(int $days = 30, int $limit = 10, ?string $redirectType = null): array
    {
        $currentStart = new \DateTimeImmutable('-' . $days . ' days 00:00:00');
        $currentEnd = new \DateTimeImmutable('now');

        $previousStart = new \DateTimeImmutable('-' . ($days * 2) . ' days 00:00:00');
        $previousEnd = $currentStart;

        $topRedirects = $this->storage->getMostHitRedirects($limit, $redirectType, $currentStart, $currentEnd);

        // Get previous period data for trend comparison
        $previousPeriodHits = [];
        $previousRedirects = $this->storage->getMostHitRedirects(1000, $redirectType, $previousStart, $previousEnd);
        foreach ($previousRedirects as $row) {
            $previousPeriodHits[(int)$row['redirect_uid']] = (int)$row['hits'];
        }

        // Enrich with redirect details from sys_redirect
        $result = [];
        foreach ($topRedirects as $row) {
            $redirectUid = (int)$row['redirect_uid'];
            $redirectRecord = $this->getRedirectRecord($redirectUid);
            if ($redirectRecord === null) {
                continue;
            }

            $currentHits = (int)$row['hits'];
            $previousHits = $previousPeriodHits[$redirectUid] ?? 0;

            $result[] = [
                'uid' => $redirectUid,
                'label' => $this->resolveLabel($redirectRecord),
                'source_host' => $redirectRecord['source_host'] ?: '*',
                'source_path' => $redirectRecord['source_path'],
                'target' => $redirectRecord['target'],
                'redirect_type' => $redirectRecord['redirect_type'] ?? 'default',
                'hits' => $currentHits,
                'previousHits' => $previousHits,
                'trend' => $this->calculateTrend($currentHits, $previousHits),
            ];
        }

        return $result;
    }

    protected function getRedirectRecord(int $uid): ?array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('sys_redirect');
        $queryBuilder->getRestrictions()->removeAll();

        $record = $queryBuilder
            ->select('uid', 'source_host', 'source_path', 'target', 'redirect_type', 'description')
            ->from('sys_redirect')
            ->where($queryBuilder->expr()->eq('uid', $uid))
            ->executeQuery()
            ->fetchAssociative();

        return $record ?: null;
    }

    protected function resolveLabel(array $record): string
    {
        // 1. Description if set
        $description = trim((string)($record['description'] ?? ''));
        if ($description !== '') {
            return $description;
        }

        // 2. For t3://page links, resolve to page title
        $target = (string)($record['target'] ?? '');
        if (preg_match('/^t3:\/\/page\?uid=(\d+)/', $target, $matches)) {
            $pageRecord = BackendUtility::getRecord('pages', (int)$matches[1], 'title');
            if ($pageRecord) {
                return $pageRecord['title'];
            }
        }

        // 3. Fall back to source_path
        return (string)($record['source_path'] ?? '');
    }

    protected function calculateTrend(int $current, int $previous): array
    {
        if ($previous === 0) {
            if ($current > 0) {
                return ['direction' => 'up', 'percent' => null, 'isNew' => true];
            }
            return ['direction' => 'neutral', 'percent' => 0, 'isNew' => false];
        }

        $change = (($current - $previous) / $previous) * 100;
        $direction = $change > 0 ? 'up' : ($change < 0 ? 'down' : 'neutral');

        return [
            'direction' => $direction,
            'percent' => round(abs($change), 1),
            'isNew' => false,
        ];
    }
}
