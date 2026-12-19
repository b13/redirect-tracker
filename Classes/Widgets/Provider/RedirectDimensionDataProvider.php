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

use B13\RedirectTracker\Storage\AggregatingDatabaseStorage;
use B13\RedirectTracker\Storage\DatabaseStorage;
use Doctrine\DBAL\ParameterType;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Dashboard\WidgetApi;

class RedirectDimensionDataProvider
{
    private const ALLOWED_DIMENSIONS = ['device_type', 'language', 'browser', 'os', 'country', 'referrer'];

    public function __construct(
        private readonly ConnectionPool $connectionPool,
    ) {}

    /**
     * @return array{labels: list<string>, datasets: list<array{data: list<int>, backgroundColor: list<string>}>}
     */
    public function getChartData(string $dimension, int $days, ?int $redirectUid = null): array
    {
        if (!in_array($dimension, self::ALLOWED_DIMENSIONS, true)) {
            throw new \InvalidArgumentException(
                sprintf('Invalid dimension "%s". Allowed: %s', $dimension, implode(', ', self::ALLOWED_DIMENSIONS)),
                1739290100
            );
        }

        $start = new \DateTimeImmutable('-' . $days . ' days 00:00:00');
        $startTs = $start->getTimestamp();

        $connection = $this->connectionPool->getConnectionForTable(DatabaseStorage::TABLE_NAME);

        // 1. Raw table: count by dimension column
        $quotedDimension = $connection->quoteIdentifier($dimension);
        $rawSql = 'SELECT ' . $quotedDimension . ' AS dim_value, COUNT(*) AS hits'
            . ' FROM ' . DatabaseStorage::TABLE_NAME
            . ' WHERE timestamp >= ? AND ' . $quotedDimension . ' != \'\'';
        $rawParams = [$startTs];
        $rawTypes = [ParameterType::INTEGER];

        if ($redirectUid !== null) {
            $rawSql .= ' AND redirect_uid = ?';
            $rawParams[] = $redirectUid;
            $rawTypes[] = ParameterType::INTEGER;
        }

        $rawSql .= ' GROUP BY dim_value';
        $rawResults = $connection->executeQuery($rawSql, $rawParams, $rawTypes)->fetchAllAssociative();

        // 2. Stats tables: sum hits by value
        $statsTables = [
            AggregatingDatabaseStorage::TABLE_HOURLY_STATS => 'hour',
            AggregatingDatabaseStorage::TABLE_DAILY_STATS => 'day',
            AggregatingDatabaseStorage::TABLE_MONTHLY_STATS => 'month',
        ];

        $totals = [];
        foreach ($rawResults as $row) {
            $totals[$row['dim_value']] = ($totals[$row['dim_value']] ?? 0) + (int)$row['hits'];
        }

        foreach ($statsTables as $table => $timeField) {
            $sql = 'SELECT value, SUM(hits) AS total_hits'
                . ' FROM ' . $table
                . ' WHERE dimension = ? AND ' . $timeField . ' >= ?';
            $params = [$dimension, $startTs];
            $types = [ParameterType::STRING, ParameterType::INTEGER];

            if ($redirectUid !== null) {
                $sql .= ' AND redirect_uid = ?';
                $params[] = $redirectUid;
                $types[] = ParameterType::INTEGER;
            }

            $sql .= ' GROUP BY value';
            $results = $connection->executeQuery($sql, $params, $types)->fetchAllAssociative();

            foreach ($results as $row) {
                $totals[$row['value']] = ($totals[$row['value']] ?? 0) + (int)$row['total_hits'];
            }
        }

        arsort($totals);

        // Cap at top 10
        $labels = [];
        $data = [];
        $i = 0;
        $otherHits = 0;
        foreach ($totals as $value => $hits) {
            if ($i < 10) {
                $labels[] = (string)$value;
                $data[] = $hits;
            } else {
                $otherHits += $hits;
            }
            $i++;
        }
        if ($otherHits > 0) {
            $labels[] = 'Other';
            $data[] = $otherHits;
        }

        return [
            'labels' => $labels,
            'datasets' => [
                [
                    'data' => $data,
                    'backgroundColor' => WidgetApi::getDefaultChartColors(),
                ],
            ],
        ];
    }
}
