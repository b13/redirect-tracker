<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\RedirectTracker\Tests\Functional\Storage;

use B13\RedirectTracker\DTO\RedirectTrackingData;
use B13\RedirectTracker\Storage\AggregatingDatabaseStorage;
use B13\RedirectTracker\Storage\DatabaseStorage;
use B13\RedirectTracker\Storage\RedirectStorageInterface;
use B13\RedirectTracker\Tests\Functional\AbstractRedirectTrackerTestCase;
use PHPUnit\Framework\Attributes\Test;

final class AggregatingDatabaseStorageTest extends AbstractRedirectTrackerTestCase
{
    private AggregatingDatabaseStorage $storage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->storage = $this->get(AggregatingDatabaseStorage::class);
        $this->insertRedirect(1, 'qrcode');
        $this->insertRedirect(2, 'default');
    }

    #[Test]
    public function theConfiguredStorageReadsAggregatedCounts(): void
    {
        self::assertInstanceOf(AggregatingDatabaseStorage::class, $this->get(RedirectStorageInterface::class));
    }

    #[Test]
    public function storesAHit(): void
    {
        $data = new RedirectTrackingData(1, 'qrcode', 'qr.example.com', '/scan', 'https://www.example.com/', 301);
        $data->language = 'de-de';
        $data->referrer = 'direct';
        $data->deviceType = 'smartphone';
        $this->storage->addHit($data);

        $rows = $this->rows(DatabaseStorage::TABLE_NAME, 'timestamp');
        self::assertCount(1, $rows);
        self::assertSame(1, $rows[0]['redirect_uid']);
        self::assertSame('qr.example.com', $rows[0]['source_host']);
        self::assertSame(301, $rows[0]['status_code']);
        self::assertSame('de-de', $rows[0]['language']);
        self::assertSame('smartphone', $rows[0]['device_type']);
        self::assertEqualsWithDelta(time(), $rows[0]['timestamp'], 5);
    }

    #[Test]
    public function countsHitsAcrossRawAndAggregatedTables(): void
    {
        $now = time();
        $this->insertRawHit(1, $now - 60, 'qrcode');
        $this->insertRawHit(1, $now - 120, 'qrcode');
        $this->insertCount(AggregatingDatabaseStorage::TABLE_HOURLY, 1, $now - 10 * 86400, 3);
        $this->insertCount(AggregatingDatabaseStorage::TABLE_DAILY, 1, $now - 20 * 86400, 5);
        $this->insertCount(AggregatingDatabaseStorage::TABLE_MONTHLY, 1, $now - 200 * 86400, 7);
        $this->insertCount(AggregatingDatabaseStorage::TABLE_DAILY, 2, $now - 20 * 86400, 4);

        self::assertSame(17, $this->storage->countHits(1, null, 0, $now + 1));
        self::assertSame(10, $this->storage->countHits(1, null, $now - 30 * 86400, $now + 1));
        self::assertSame(21, $this->storage->countHits(null, null, 0, $now + 1));
        self::assertSame(17, $this->storage->getHitsForRedirect(1));
        self::assertTrue($this->storage->hasAnyHits(2));
        self::assertFalse($this->storage->hasAnyHits(3));
    }

    #[Test]
    public function countsHitsByTypeForConsecutivePeriods(): void
    {
        $day = strtotime('today 00:00') - 3 * 86400;
        $this->insertRawHit(1, $day + 86400 + 60, 'qrcode');
        $this->insertRawHit(1, $day + 86400 + 120, 'qrcode');
        $this->insertRawHit(2, $day + 2 * 86400 + 60, 'default');
        $this->insertCount(AggregatingDatabaseStorage::TABLE_HOURLY, 2, $day + 3600, 3);
        $this->insertCount(AggregatingDatabaseStorage::TABLE_DAILY, 1, $day, 5);
        // Outside the periods
        $this->insertRawHit(1, $day - 60, 'qrcode');

        self::assertSame(
            [
                ['qrcode' => 5, 'default' => 3],
                ['qrcode' => 2, 'default' => 0],
                ['qrcode' => 0, 'default' => 1],
            ],
            $this->storage->countHitsByTypePerPeriod([$day, $day + 86400, $day + 2 * 86400, $day + 3 * 86400])
        );
        self::assertSame([], $this->storage->countHitsByTypePerPeriod([$day]));
    }

    #[Test]
    public function countsRawHitsBetweenAStartOffTheQuarterHourAndTheNextFullHour(): void
    {
        $hour = strtotime('today 00:00') - 86400 + 5 * 3600;
        // Same quarter-hour bucket as the start, after it
        $this->insertRawHit(1, $hour + 42 * 60, 'qrcode');
        // Same bucket, before the start
        $this->insertRawHit(1, $hour + 35 * 60, 'qrcode');

        self::assertSame(
            ['qrcode' => 1, 'default' => 0],
            $this->storage->countHitsByType($hour + 40 * 60, $hour + 2 * 3600)
        );
    }

    #[Test]
    public function countsHitsPerPeriodForOneRedirectLikeCountHits(): void
    {
        $day = strtotime('today 00:00') - 3 * 86400;
        $this->insertRawHit(1, $day + 86400 + 60, 'qrcode');
        $this->insertRawHit(1, $day + 2 * 86400 + 60, 'qrcode');
        $this->insertRawHit(2, $day + 2 * 86400 + 120, 'default');
        $this->insertCount(AggregatingDatabaseStorage::TABLE_HOURLY, 1, $day + 3600, 3);
        $this->insertCount(AggregatingDatabaseStorage::TABLE_DAILY, 1, $day, 5);
        $this->insertCount(AggregatingDatabaseStorage::TABLE_DAILY, 2, $day, 4);

        $boundaries = [$day, $day + 86400, $day + 2 * 86400, $day + 3 * 86400];
        $perPeriod = $this->storage->countHitsByTypePerPeriod($boundaries, 1);
        $perDay = [];
        for ($i = 0; $i < 3; $i++) {
            $perDay[] = $this->storage->countHits(1, null, $boundaries[$i], $boundaries[$i + 1]);
        }

        self::assertSame([8, 1, 1], $perDay);
        self::assertSame($perDay, array_map(static fn(array $hits): int => $hits['qrcode'] + $hits['default'], $perPeriod));
    }

    #[Test]
    public function filtersAggregatedCountsByTheTypeOfTheRedirect(): void
    {
        $now = time();
        $this->insertRawHit(1, $now - 60, 'qrcode');
        $this->insertRawHit(2, $now - 60, 'default');
        $this->insertCount(AggregatingDatabaseStorage::TABLE_DAILY, 1, $now - 20 * 86400, 5);
        $this->insertCount(AggregatingDatabaseStorage::TABLE_DAILY, 2, $now - 20 * 86400, 4);

        self::assertSame(6, $this->storage->countHits(null, 'qrcode', 0, $now + 1));
        self::assertSame(['qrcode' => 6, 'default' => 5], $this->storage->countHitsByType(0, $now + 1));
        self::assertSame(
            [['redirect_uid' => 1, 'hits' => 6]],
            $this->storage->getMostHitRedirects(10, 'qrcode', null, null)
        );
    }

    #[Test]
    public function ranksRedirectsByAllTheirHits(): void
    {
        $now = time();
        $this->insertRawHit(1, $now - 60);
        $this->insertRawHit(1, $now - 60);
        $this->insertCount(AggregatingDatabaseStorage::TABLE_HOURLY, 2, $now - 10 * 86400, 3);
        $this->insertRedirect(3);
        $this->insertRawHit(3, $now - 60);

        self::assertSame(
            [['redirect_uid' => 2, 'hits' => 3], ['redirect_uid' => 1, 'hits' => 2]],
            $this->storage->getMostHitRedirects(2)
        );
        self::assertSame(
            [['redirect_uid' => 1, 'hits' => 2], ['redirect_uid' => 3, 'hits' => 1]],
            $this->storage->getMostHitRedirects(10, null, new \DateTimeImmutable('-1 day'), new \DateTimeImmutable())
        );
    }

    #[Test]
    public function returnsTheLatestHitPerRedirect(): void
    {
        $now = time();
        $this->insertRawHit(1, $now - 60);
        $this->insertCount(AggregatingDatabaseStorage::TABLE_DAILY, 1, $now - 20 * 86400, 1);
        $this->insertCount(AggregatingDatabaseStorage::TABLE_MONTHLY, 2, $now - 200 * 86400, 1);

        self::assertSame([1 => $now - 60, 2 => $now - 200 * 86400], $this->storage->getLastHitTimes());
    }
}
