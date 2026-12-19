<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\RedirectTracker\Tests\Functional\Command;

use B13\RedirectTracker\Command\AggregateRedirectStatsCommand;
use B13\RedirectTracker\Storage\AggregatingDatabaseStorage;
use B13\RedirectTracker\Storage\DatabaseStorage;
use B13\RedirectTracker\Tests\Functional\AbstractRedirectTrackerTestCase;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class AggregateRedirectStatsCommandTest extends AbstractRedirectTrackerTestCase
{
    protected array $configurationToUseInTestInstance = [
        'EXTENSIONS' => [
            'redirect_tracker' => [
                'rawRetentionDays' => '8',
                'hourlyRetentionDays' => '32',
                'dailyRetentionDays' => '400',
            ],
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->insertRedirect(1, 'qrcode');
        $this->insertRedirect(2, 'default');
    }

    /**
     * @param array<string, mixed> $options
     */
    private function runCommand(array $options = []): CommandTester
    {
        $tester = new CommandTester($this->get(AggregateRedirectStatsCommand::class));
        $tester->execute($options);
        return $tester;
    }

    private function hourStart(int $timestamp): int
    {
        return $timestamp - ($timestamp % 3600);
    }

    #[Test]
    public function rollsOldSingleHitsUpIntoHourlyCountsAndDeletesThem(): void
    {
        $old = strtotime('-10 days 12:15:00');
        $recent = time() - 60;
        $this->insertRawHit(1, $old, 'qrcode', ['device_type' => 'smartphone', 'referrer' => 'direct', 'language' => 'de']);
        $this->insertRawHit(1, $old + 60, 'qrcode', ['device_type' => 'smartphone', 'referrer' => 'www.example.org']);
        $this->insertRawHit(2, $old + 7200, 'default', ['device_type' => 'desktop']);
        $this->insertRawHit(1, $recent, 'qrcode');

        $before = $this->get(AggregatingDatabaseStorage::class)->countHits(null, null, 0, time() + 1);
        self::assertSame(Command::SUCCESS, $this->runCommand()->getStatusCode());

        $hourly = $this->rows(AggregatingDatabaseStorage::TABLE_HOURLY, 'hour');
        self::assertSame([
            ['redirect_uid' => 1, 'hour' => $this->hourStart($old), 'hits' => 2],
            ['redirect_uid' => 2, 'hour' => $this->hourStart($old + 7200), 'hits' => 1],
        ], $hourly);

        $stats = array_map(
            static fn(array $row): string => sprintf('%s=%s:%d', $row['dimension'], $row['value'], $row['hits']),
            $this->getConnectionPool()->getConnectionForTable(AggregatingDatabaseStorage::TABLE_HOURLY_STATS)
                ->select(['dimension', 'value', 'hits'], AggregatingDatabaseStorage::TABLE_HOURLY_STATS, ['redirect_uid' => 1], [], ['dimension' => 'ASC', 'value' => 'ASC'])
                ->fetchAllAssociative()
        );
        self::assertSame(['device_type=smartphone:2', 'language=de:1', 'referrer=direct:1', 'referrer=www.example.org:1'], $stats);

        $raw = $this->rows(DatabaseStorage::TABLE_NAME, 'timestamp');
        self::assertCount(1, $raw, 'Only the recent hit stays');
        self::assertSame($recent, $raw[0]['timestamp']);

        $after = $this->get(AggregatingDatabaseStorage::class)->countHits(null, null, 0, time() + 1);
        self::assertSame($before, $after, 'Aggregation keeps the total');
    }

    #[Test]
    public function addsToExistingCountsWhenRunAgain(): void
    {
        $old = strtotime('-10 days 12:15:00');
        $this->insertCount(AggregatingDatabaseStorage::TABLE_HOURLY, 1, $this->hourStart($old), 5);
        $this->insertRawHit(1, $old, 'qrcode');

        $this->runCommand();

        self::assertSame([['redirect_uid' => 1, 'hour' => $this->hourStart($old), 'hits' => 6]], $this->rows(AggregatingDatabaseStorage::TABLE_HOURLY, 'hour'));
    }

    #[Test]
    public function rollsHourlyCountsUpIntoDailyAndDailyIntoMonthly(): void
    {
        $hour = $this->hourStart(strtotime('-40 days 10:00:00'));
        $this->insertCount(AggregatingDatabaseStorage::TABLE_HOURLY, 1, $hour, 2);
        $this->insertCount(AggregatingDatabaseStorage::TABLE_HOURLY, 1, $hour + 3600, 3);
        $this->getConnectionPool()->getConnectionForTable(AggregatingDatabaseStorage::TABLE_HOURLY_STATS)->insert(AggregatingDatabaseStorage::TABLE_HOURLY_STATS, [
            'dimension' => 'country', 'value' => 'DE', 'redirect_uid' => 1, 'hour' => $hour, 'hits' => 2,
        ]);
        $day = strtotime('-500 days 00:00:00') - (strtotime('-500 days 00:00:00') % 86400);
        $this->insertCount(AggregatingDatabaseStorage::TABLE_DAILY, 2, $day, 4);
        $this->insertCount(AggregatingDatabaseStorage::TABLE_DAILY, 2, $day + 86400, 1);
        $this->getConnectionPool()->getConnectionForTable(AggregatingDatabaseStorage::TABLE_DAILY_STATS)->insert(AggregatingDatabaseStorage::TABLE_DAILY_STATS, [
            'dimension' => 'referrer', 'value' => 'direct', 'redirect_uid' => 2, 'day' => $day, 'hits' => 4,
        ]);

        $this->runCommand();

        $dayStart = AggregateRedirectStatsCommand::dayStart($hour);
        self::assertSame([['redirect_uid' => 1, 'day' => $dayStart, 'hits' => 5]], $this->rows(AggregatingDatabaseStorage::TABLE_DAILY, 'day'));
        self::assertSame([], $this->rows(AggregatingDatabaseStorage::TABLE_HOURLY, 'hour'));
        self::assertSame([], $this->rows(AggregatingDatabaseStorage::TABLE_HOURLY_STATS, 'hour'));
        $dailyStats = $this->rows(AggregatingDatabaseStorage::TABLE_DAILY_STATS, 'day');
        self::assertCount(1, $dailyStats);
        self::assertSame(['country', 'DE', 1, $dayStart, 2], [$dailyStats[0]['dimension'], $dailyStats[0]['value'], $dailyStats[0]['redirect_uid'], $dailyStats[0]['day'], $dailyStats[0]['hits']]);

        $monthly = $this->rows(AggregatingDatabaseStorage::TABLE_MONTHLY, 'month');
        self::assertSame(5, array_sum(array_column($monthly, 'hits')));
        self::assertSame(AggregateRedirectStatsCommand::monthStart($day), $monthly[0]['month']);
        $monthlyStats = $this->rows(AggregatingDatabaseStorage::TABLE_MONTHLY_STATS, 'month');
        self::assertSame(4, $monthlyStats[0]['hits']);
    }

    #[Test]
    public function dryRunChangesNothing(): void
    {
        $this->insertRawHit(1, strtotime('-10 days'), 'qrcode');
        $this->insertCount(AggregatingDatabaseStorage::TABLE_HOURLY, 1, strtotime('-40 days'), 2);

        $tester = $this->runCommand(['--dry-run' => true]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertStringContainsString('Dry run', $tester->getDisplay());
        self::assertCount(1, $this->rows(DatabaseStorage::TABLE_NAME, 'timestamp'));
        self::assertCount(1, $this->rows(AggregatingDatabaseStorage::TABLE_HOURLY, 'hour'));
        self::assertSame([], $this->rows(AggregatingDatabaseStorage::TABLE_DAILY, 'day'));
    }

    #[Test]
    public function retentionCanBeOverriddenPerRun(): void
    {
        $this->insertRawHit(1, strtotime('-3 days 12:00:00'), 'qrcode');

        $this->runCommand();
        self::assertCount(1, $this->rows(DatabaseStorage::TABLE_NAME, 'timestamp'), 'Kept with the configured 8 days');

        $this->runCommand(['--raw-retention' => '2']);
        self::assertSame([], $this->rows(DatabaseStorage::TABLE_NAME, 'timestamp'));
        self::assertCount(1, $this->rows(AggregatingDatabaseStorage::TABLE_HOURLY, 'hour'));
    }

    #[Test]
    public function rejectsInvalidRetention(): void
    {
        $tester = $this->runCommand(['--hourly-retention' => '0']);

        self::assertSame(Command::INVALID, $tester->getStatusCode());
    }
}
