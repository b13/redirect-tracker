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

use B13\RedirectTracker\DTO\RedirectTrackingData;
use Doctrine\DBAL\ParameterType;
use TYPO3\CMS\Core\Database\ConnectionPool;

class DatabaseStorage implements RedirectStorageInterface
{
    public const TABLE_NAME = 'tx_redirect_tracker_count';

    public function __construct(
        protected readonly ConnectionPool $connectionPool
    ) {}

    public function addHit(RedirectTrackingData $data): void
    {
        $connection = $this->connectionPool->getConnectionForTable(self::TABLE_NAME);
        $connection->insert(
            self::TABLE_NAME,
            [
                'redirect_uid' => $data->redirectUid,
                'redirect_type' => $data->redirectType,
                'source_host' => $data->sourceHost,
                'source_path' => $data->sourcePath,
                'target_url' => $data->targetUrl,
                'status_code' => $data->statusCode,
                'timestamp' => time(),
                'language' => $data->language,
                'browser' => $data->browser,
                'os' => $data->os,
                'device_type' => $data->deviceType,
                'country' => $data->country,
                'referrer' => $data->referrer,
            ],
            [
                'redirect_uid' => ParameterType::INTEGER,
                'redirect_type' => ParameterType::STRING,
                'source_host' => ParameterType::STRING,
                'source_path' => ParameterType::STRING,
                'target_url' => ParameterType::STRING,
                'status_code' => ParameterType::INTEGER,
                'timestamp' => ParameterType::INTEGER,
                'language' => ParameterType::STRING,
                'browser' => ParameterType::STRING,
                'os' => ParameterType::STRING,
                'device_type' => ParameterType::STRING,
                'country' => ParameterType::STRING,
                'referrer' => ParameterType::STRING,
            ]
        );
    }

    public function getMostHitRedirects(int $limit = 10, ?string $redirectType = null, ?\DateTimeInterface $start = null, ?\DateTimeInterface $end = null): array
    {
        $connection = $this->connectionPool->getConnectionForTable(self::TABLE_NAME);
        $startTs = $start?->getTimestamp() ?? 0;
        $endTs = $end?->getTimestamp() ?? time();

        $sql = 'SELECT redirect_uid, COUNT(*) AS hits FROM ' . self::TABLE_NAME
            . ' WHERE timestamp >= ? AND timestamp <= ?';
        $params = [$startTs, $endTs];
        $paramTypes = [ParameterType::INTEGER, ParameterType::INTEGER];

        if ($redirectType !== null) {
            $sql .= ' AND redirect_type = ?';
            $params[] = $redirectType;
            $paramTypes[] = ParameterType::STRING;
        }

        $sql .= ' GROUP BY redirect_uid ORDER BY hits DESC LIMIT ' . $limit;

        return $connection->executeQuery($sql, $params, $paramTypes)->fetchAllAssociative();
    }

    public function getHitsForRedirect(int $redirectUid, ?\DateTimeInterface $start = null, ?\DateTimeInterface $end = null): int
    {
        $connection = $this->connectionPool->getConnectionForTable(self::TABLE_NAME);
        $startTs = $start?->getTimestamp() ?? 0;
        $endTs = $end?->getTimestamp() ?? time();

        $sql = 'SELECT COUNT(*) FROM ' . self::TABLE_NAME
            . ' WHERE redirect_uid = ? AND timestamp >= ? AND timestamp <= ?';

        return (int)$connection->executeQuery($sql, [$redirectUid, $startTs, $endTs])->fetchOne();
    }
}
