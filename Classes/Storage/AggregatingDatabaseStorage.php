<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\RedirectTracker\Storage;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\ParameterType;
use TYPO3\CMS\Core\Database\Connection;

/**
 * Reads hit counts from the raw table and the hourly, daily, and monthly
 * rollups written by the redirecttracker:aggregate command, so statistics
 * stay complete after raw rows are aggregated and deleted.
 *
 * Only the raw table knows the redirect type. For the rollups, the type is
 * taken from the redirect record.
 */
class AggregatingDatabaseStorage extends DatabaseStorage
{
    public const TABLE_HOURLY = 'tx_redirect_tracker_hourly';
    public const TABLE_DAILY = 'tx_redirect_tracker_daily';
    public const TABLE_MONTHLY = 'tx_redirect_tracker_monthly';
    public const TABLE_HOURLY_STATS = 'tx_redirect_tracker_hourly_stats';
    public const TABLE_DAILY_STATS = 'tx_redirect_tracker_daily_stats';
    public const TABLE_MONTHLY_STATS = 'tx_redirect_tracker_monthly_stats';

    /** Time column of each hit table */
    public const HIT_TABLES = [
        self::TABLE_NAME => 'timestamp',
        self::TABLE_HOURLY => 'hour',
        self::TABLE_DAILY => 'day',
        self::TABLE_MONTHLY => 'month',
    ];

    /** Time column of each dimension table */
    public const STATS_TABLES = [
        self::TABLE_HOURLY_STATS => 'hour',
        self::TABLE_DAILY_STATS => 'day',
        self::TABLE_MONTHLY_STATS => 'month',
    ];

    public function getMostHitRedirects(int $limit = 10, ?string $redirectType = null, ?\DateTimeInterface $start = null, ?\DateTimeInterface $end = null): array
    {
        $startTs = $start?->getTimestamp() ?? 0;
        $endTs = $end?->getTimestamp() ?? time();
        $connection = $this->getConnection();

        $totals = [];
        foreach (self::HIT_TABLES as $table => $timeField) {
            [$where, $params, $types] = $this->buildConditions($connection, $table, $timeField, null, $redirectType, $startTs, $endTs, true);
            $sql = 'SELECT redirect_uid, ' . $this->hitsExpression($table) . ' AS hits FROM ' . $connection->quoteIdentifier($table)
                . ' WHERE ' . $where . ' GROUP BY redirect_uid';
            foreach ($connection->executeQuery($sql, $params, $types)->fetchAllAssociative() as $row) {
                $uid = (int)$row['redirect_uid'];
                $totals[$uid] = ($totals[$uid] ?? 0) + (int)$row['hits'];
            }
        }

        arsort($totals);
        $result = [];
        foreach (array_slice($totals, 0, max(0, $limit), true) as $uid => $hits) {
            $result[] = ['redirect_uid' => $uid, 'hits' => $hits];
        }
        return $result;
    }

    public function getHitsForRedirect(int $redirectUid, ?\DateTimeInterface $start = null, ?\DateTimeInterface $end = null): int
    {
        return $this->countHits($redirectUid, null, $start?->getTimestamp() ?? 0, ($end?->getTimestamp() ?? time()) + 1);
    }

    /**
     * Hits since $startTs for each of the given redirects that has any, with
     * one query per table.
     *
     * @param list<int> $redirectUids
     * @return array<int, int> hits by redirect uid
     */
    public function getHitsForRedirects(array $redirectUids, int $startTs): array
    {
        $hits = [];
        $connection = $this->getConnection();
        foreach (array_chunk($redirectUids, 500) as $uids) {
            foreach (self::HIT_TABLES as $table => $timeField) {
                $sql = 'SELECT redirect_uid, ' . $this->hitsExpression($table) . ' AS hits FROM ' . $connection->quoteIdentifier($table)
                    . ' WHERE redirect_uid IN (?) AND ' . $connection->quoteIdentifier($timeField) . ' >= ? GROUP BY redirect_uid';
                $rows = $connection->executeQuery($sql, [$uids, $startTs], [ArrayParameterType::INTEGER, ParameterType::INTEGER])->fetchAllAssociative();
                foreach ($rows as $row) {
                    $uid = (int)$row['redirect_uid'];
                    $hits[$uid] = ($hits[$uid] ?? 0) + (int)$row['hits'];
                }
            }
        }
        return $hits;
    }

    /**
     * Hits from $startTs (inclusive) to $endTs (exclusive), for one redirect,
     * one redirect type, or all.
     */
    public function countHits(?int $redirectUid, ?string $redirectType, int $startTs, int $endTs): int
    {
        $connection = $this->getConnection();
        $total = 0;
        foreach (self::HIT_TABLES as $table => $timeField) {
            [$where, $params, $types] = $this->buildConditions($connection, $table, $timeField, $redirectUid, $redirectType, $startTs, $endTs, false);
            $sql = 'SELECT ' . $this->hitsExpression($table) . ' FROM ' . $connection->quoteIdentifier($table) . ' WHERE ' . $where;
            $total += (int)$connection->executeQuery($sql, $params, $types)->fetchOne();
        }
        return $total;
    }

    /**
     * Hits from $startTs (inclusive) to $endTs (exclusive), split into QR
     * codes ("qrcode") and all other redirects ("default").
     *
     * @return array{qrcode: int, default: int}
     */
    public function countHitsByType(int $startTs, int $endTs): array
    {
        return $this->countHitsByTypePerPeriod([$startTs, $endTs])[0];
    }

    /**
     * Hits split into QR codes and other redirects for consecutive periods,
     * with one query per table for all periods. Period $i runs from
     * $boundaries[$i] (inclusive) to $boundaries[$i + 1] (exclusive).
     *
     * @param list<int> $boundaries ascending timestamps
     * @param int|null $redirectUid only hits on this redirect, or all
     * @return list<array{qrcode: int, default: int}>
     */
    public function countHitsByTypePerPeriod(array $boundaries, ?int $redirectUid = null): array
    {
        $periods = count($boundaries) - 1;
        if ($periods < 1) {
            return [];
        }
        $result = array_fill(0, $periods, ['qrcode' => 0, 'default' => 0]);
        $connection = $this->getConnection();

        foreach (self::HIT_TABLES as $table => $timeField) {
            $time = $connection->quoteIdentifier($timeField);
            // Raw hits are grouped by quarter hour to keep the result small.
            // Every time zone offset is a multiple of 15 minutes, so the
            // buckets fit into periods that start at local midnight.
            $bucket = $table === self::TABLE_NAME ? $time . ' - (' . $time . ' % 900)' : $time;
            $qrCode = $connection->quote('qrcode');
            $isQrCode = $table === self::TABLE_NAME
                ? 'CASE WHEN redirect_type = ' . $qrCode . ' THEN 1 ELSE 0 END'
                : 'CASE WHEN redirect_uid IN (SELECT uid FROM sys_redirect WHERE redirect_type = ' . $qrCode . ') THEN 1 ELSE 0 END';
            $sql = 'SELECT ' . $bucket . ' AS bucket, ' . $isQrCode . ' AS is_qrcode, ' . $this->hitsExpression($table) . ' AS hits'
                . ' FROM ' . $connection->quoteIdentifier($table)
                . ' WHERE ' . $time . ' >= ? AND ' . $time . ' < ?'
                . ($redirectUid !== null ? ' AND redirect_uid = ?' : '')
                . ' GROUP BY bucket, is_qrcode';
            $params = [$boundaries[0], $boundaries[$periods]];
            $types = [ParameterType::INTEGER, ParameterType::INTEGER];
            if ($redirectUid !== null) {
                $params[] = $redirectUid;
                $types[] = ParameterType::INTEGER;
            }
            $rows = $connection->executeQuery($sql, $params, $types)->fetchAllAssociative();
            foreach ($rows as $row) {
                // The bucket of a row at the start of the range begins before it
                $period = $this->findPeriod($boundaries, max($boundaries[0], (int)$row['bucket']));
                if ($period === null) {
                    continue;
                }
                $result[$period][(int)$row['is_qrcode'] === 1 ? 'qrcode' : 'default'] += (int)$row['hits'];
            }
        }
        return $result;
    }

    public function hasAnyHits(int $redirectUid): bool
    {
        $connection = $this->getConnection();
        foreach (array_keys(self::HIT_TABLES) as $table) {
            $count = $connection->executeQuery(
                'SELECT COUNT(*) FROM ' . $connection->quoteIdentifier($table) . ' WHERE redirect_uid = ?',
                [$redirectUid],
                [ParameterType::INTEGER]
            )->fetchOne();
            if ((int)$count > 0) {
                return true;
            }
        }
        return false;
    }

    /**
     * Uid and time of the latest hit for each redirect that has one.
     *
     * @return array<int, int>
     */
    public function getLastHitTimes(): array
    {
        $connection = $this->getConnection();
        $lastHits = [];
        foreach (self::HIT_TABLES as $table => $timeField) {
            $sql = 'SELECT redirect_uid, MAX(' . $connection->quoteIdentifier($timeField) . ') AS last_hit FROM '
                . $connection->quoteIdentifier($table) . ' GROUP BY redirect_uid';
            foreach ($connection->executeQuery($sql)->fetchAllAssociative() as $row) {
                $uid = (int)$row['redirect_uid'];
                $lastHits[$uid] = max($lastHits[$uid] ?? 0, (int)$row['last_hit']);
            }
        }
        return $lastHits;
    }

    /**
     * @return array{0: string, 1: list<int|string>, 2: list<ParameterType>}
     */
    private function buildConditions(Connection $connection, string $table, string $timeField, ?int $redirectUid, ?string $redirectType, int $startTs, int $endTs, bool $inclusiveEnd): array
    {
        $quotedTime = $connection->quoteIdentifier($timeField);
        $where = [$quotedTime . ' >= ?', $quotedTime . ($inclusiveEnd ? ' <= ?' : ' < ?')];
        $params = [$startTs, $endTs];
        $types = [ParameterType::INTEGER, ParameterType::INTEGER];

        if ($redirectUid !== null) {
            $where[] = 'redirect_uid = ?';
            $params[] = $redirectUid;
            $types[] = ParameterType::INTEGER;
        }
        if ($redirectType !== null) {
            if ($table === self::TABLE_NAME) {
                $where[] = 'redirect_type = ?';
            } else {
                $where[] = 'redirect_uid IN (SELECT uid FROM sys_redirect WHERE redirect_type = ?)';
            }
            $params[] = $redirectType;
            $types[] = ParameterType::STRING;
        }
        return [implode(' AND ', $where), $params, $types];
    }

    /**
     * @param list<int> $boundaries
     */
    private function findPeriod(array $boundaries, int $timestamp): ?int
    {
        for ($i = count($boundaries) - 2; $i >= 0; $i--) {
            if ($timestamp >= $boundaries[$i]) {
                return $timestamp < $boundaries[$i + 1] ? $i : null;
            }
        }
        return null;
    }

    private function hitsExpression(string $table): string
    {
        return $table === self::TABLE_NAME ? 'COUNT(*)' : 'COALESCE(SUM(hits), 0)';
    }

    private function getConnection(): Connection
    {
        return $this->connectionPool->getConnectionForTable(self::TABLE_NAME);
    }
}
