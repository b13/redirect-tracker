<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\RedirectTracker\Command;

use B13\RedirectTracker\Configuration\ExtensionConfiguration;
use B13\RedirectTracker\Storage\AggregatingDatabaseStorage;
use B13\RedirectTracker\Storage\DatabaseStorage;
use Doctrine\DBAL\ParameterType;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Locking\LockFactory;
use TYPO3\CMS\Core\Locking\LockingStrategyInterface;

/**
 * Rolls raw hits up into hourly counts, hourly into daily, and daily into
 * monthly, and deletes what it has rolled up. Monthly counts are kept.
 *
 * Schedule it with the scheduler task "Execute console commands", hourly
 * or at least daily.
 */
#[AsCommand(
    name: 'redirecttracker:aggregate',
    description: 'Roll up redirect hits into hourly, daily, and monthly counts and delete the aggregated rows'
)]
class AggregateRedirectStatsCommand extends Command
{
    /** Columns of the raw table that are kept as dimension counts */
    public const DIMENSIONS = ['device_type', 'language', 'browser', 'os', 'country', 'referrer'];

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly LockFactory $lockFactory,
        private readonly ExtensionConfiguration $configuration,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('raw-retention', 'r', InputOption::VALUE_REQUIRED, 'Days to keep single hits before rolling them up into hourly counts (default: extension configuration, 8)')
            ->addOption('hourly-retention', 'H', InputOption::VALUE_REQUIRED, 'Days to keep hourly counts before rolling them up into daily counts (default: extension configuration, 32)')
            ->addOption('daily-retention', 'd', InputOption::VALUE_REQUIRED, 'Days to keep daily counts before rolling them up into monthly counts (default: extension configuration, 400)')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Show what would be done without changing anything');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            $rawDays = $this->getDays($input, 'raw-retention', $this->configuration->getRawRetentionDays());
            $hourlyDays = $this->getDays($input, 'hourly-retention', $this->configuration->getHourlyRetentionDays());
            $dailyDays = $this->getDays($input, 'daily-retention', $this->configuration->getDailyRetentionDays());
        } catch (\InvalidArgumentException $e) {
            $io->error($e->getMessage());
            return Command::INVALID;
        }
        $dryRun = (bool)$input->getOption('dry-run');

        $locker = $this->lockFactory->createLocker('redirecttracker-aggregate', LockingStrategyInterface::LOCK_CAPABILITY_EXCLUSIVE);
        if (!$locker->acquire()) {
            $io->warning('Another aggregation is already running, skipping.');
            return Command::SUCCESS;
        }

        try {
            $io->title('Redirect Tracker aggregation');
            if ($dryRun) {
                $io->note('Dry run: nothing is changed.');
            }

            $io->section(sprintf('Single hits older than %d days → hourly counts', $rawDays));
            $this->aggregateRawToHourly($io, $this->cutoff($rawDays), $dryRun);

            $io->section(sprintf('Hourly counts older than %d days → daily counts', $hourlyDays));
            $this->aggregateHourlyToDaily($io, $this->cutoff($hourlyDays), $dryRun);

            $io->section(sprintf('Daily counts older than %d days → monthly counts', $dailyDays));
            $this->aggregateDailyToMonthly($io, $this->cutoff($dailyDays), $dryRun);

            $io->success($dryRun ? 'Dry run completed.' : 'Aggregation completed.');
        } finally {
            $locker->release();
        }

        return Command::SUCCESS;
    }

    private function getDays(InputInterface $input, string $option, int $default): int
    {
        $value = $input->getOption($option);
        if ($value === null) {
            return $default;
        }
        if (!is_string($value) || preg_match('/^[1-9]\d{0,4}$/', $value) !== 1) {
            throw new \InvalidArgumentException(sprintf('--%s must be a positive number of days.', $option), 1765440001);
        }
        return (int)$value;
    }

    private function cutoff(int $days): int
    {
        return (new \DateTimeImmutable('-' . $days . ' days 00:00:00'))->getTimestamp();
    }

    private function aggregateRawToHourly(SymfonyStyle $io, int $cutoff, bool $dryRun): void
    {
        $connection = $this->getConnection();
        $table = DatabaseStorage::TABLE_NAME;
        $count = $this->countOlderThan($connection, $table, 'timestamp', $cutoff);
        $io->text(sprintf('Found %d rows older than %s', $count, date('Y-m-d H:i', $cutoff)));
        if ($count === 0 || $dryRun) {
            return;
        }

        $time = $connection->quoteIdentifier('timestamp');
        $bucket = $time . ' - (' . $time . ' % 3600)';

        $connection->transactional(function (Connection $connection) use ($io, $table, $time, $bucket, $cutoff): void {
            $rows = $connection->executeQuery(
                'SELECT redirect_uid, ' . $bucket . ' AS bucket, COUNT(*) AS hits FROM ' . $connection->quoteIdentifier($table)
                . ' WHERE ' . $time . ' < ? GROUP BY redirect_uid, ' . $bucket,
                [$cutoff],
                [ParameterType::INTEGER]
            )->fetchAllAssociative();
            foreach ($rows as $row) {
                $this->addHits($connection, AggregatingDatabaseStorage::TABLE_HOURLY, ['redirect_uid' => (int)$row['redirect_uid'], 'hour' => (int)$row['bucket']], (int)$row['hits']);
            }
            $io->text(sprintf('Wrote %d hourly counts', count($rows)));

            $statsRows = 0;
            foreach (self::DIMENSIONS as $dimension) {
                $column = $connection->quoteIdentifier($dimension);
                $rows = $connection->executeQuery(
                    'SELECT redirect_uid, ' . $column . ' AS dim_value, ' . $bucket . ' AS bucket, COUNT(*) AS hits FROM '
                    . $connection->quoteIdentifier($table) . ' WHERE ' . $time . ' < ? AND ' . $column . ' <> ?'
                    . ' GROUP BY redirect_uid, ' . $column . ', ' . $bucket,
                    [$cutoff, ''],
                    [ParameterType::INTEGER, ParameterType::STRING]
                )->fetchAllAssociative();
                foreach ($rows as $row) {
                    $this->addHits($connection, AggregatingDatabaseStorage::TABLE_HOURLY_STATS, [
                        'dimension' => $dimension,
                        'value' => mb_substr((string)$row['dim_value'], 0, 100),
                        'redirect_uid' => (int)$row['redirect_uid'],
                        'hour' => (int)$row['bucket'],
                    ], (int)$row['hits']);
                }
                $statsRows += count($rows);
            }
            $io->text(sprintf('Wrote %d hourly dimension counts', $statsRows));

            $deleted = $this->deleteOlderThan($connection, $table, 'timestamp', $cutoff);
            $io->text(sprintf('Deleted %d rows', $deleted));
        });
    }

    private function aggregateHourlyToDaily(SymfonyStyle $io, int $cutoff, bool $dryRun): void
    {
        $connection = $this->getConnection();
        $count = $this->countOlderThan($connection, AggregatingDatabaseStorage::TABLE_HOURLY, 'hour', $cutoff)
            + $this->countOlderThan($connection, AggregatingDatabaseStorage::TABLE_HOURLY_STATS, 'hour', $cutoff);
        $io->text(sprintf('Found %d rows older than %s', $count, date('Y-m-d H:i', $cutoff)));
        if ($count === 0 || $dryRun) {
            return;
        }

        $connection->transactional(function (Connection $connection) use ($io, $cutoff): void {
            $hour = $connection->quoteIdentifier('hour');
            // Day boundaries are calculated in PHP, like month boundaries:
            // they follow the server's time zone, as the statistics do.
            $daily = [];
            $rows = $connection->executeQuery(
                'SELECT redirect_uid, ' . $hour . ' AS bucket, hits FROM ' . AggregatingDatabaseStorage::TABLE_HOURLY . ' WHERE ' . $hour . ' < ?',
                [$cutoff],
                [ParameterType::INTEGER]
            )->fetchAllAssociative();
            foreach ($rows as $row) {
                $key = ['redirect_uid' => (int)$row['redirect_uid'], 'day' => self::dayStart((int)$row['bucket'])];
                $id = implode('|', $key);
                $daily[$id] ??= ['key' => $key, 'hits' => 0];
                $daily[$id]['hits'] += (int)$row['hits'];
            }
            foreach ($daily as $entry) {
                $this->addHits($connection, AggregatingDatabaseStorage::TABLE_DAILY, $entry['key'], $entry['hits']);
            }

            $dailyStats = [];
            $value = $connection->quoteIdentifier('value');
            $statsRows = $connection->executeQuery(
                'SELECT dimension, ' . $value . ' AS dim_value, redirect_uid, ' . $hour . ' AS bucket, hits FROM '
                . AggregatingDatabaseStorage::TABLE_HOURLY_STATS . ' WHERE ' . $hour . ' < ?',
                [$cutoff],
                [ParameterType::INTEGER]
            )->fetchAllAssociative();
            foreach ($statsRows as $row) {
                $key = [
                    'dimension' => (string)$row['dimension'],
                    'value' => (string)$row['dim_value'],
                    'redirect_uid' => (int)$row['redirect_uid'],
                    'day' => self::dayStart((int)$row['bucket']),
                ];
                $id = implode('|', $key);
                $dailyStats[$id] ??= ['key' => $key, 'hits' => 0];
                $dailyStats[$id]['hits'] += (int)$row['hits'];
            }
            foreach ($dailyStats as $entry) {
                $this->addHits($connection, AggregatingDatabaseStorage::TABLE_DAILY_STATS, $entry['key'], $entry['hits']);
            }

            $deleted = $this->deleteOlderThan($connection, AggregatingDatabaseStorage::TABLE_HOURLY, 'hour', $cutoff)
                + $this->deleteOlderThan($connection, AggregatingDatabaseStorage::TABLE_HOURLY_STATS, 'hour', $cutoff);
            $io->text(sprintf('Wrote %d daily counts and %d daily dimension counts, deleted %d rows', count($daily), count($dailyStats), $deleted));
        });
    }

    private function aggregateDailyToMonthly(SymfonyStyle $io, int $cutoff, bool $dryRun): void
    {
        $connection = $this->getConnection();
        $count = $this->countOlderThan($connection, AggregatingDatabaseStorage::TABLE_DAILY, 'day', $cutoff)
            + $this->countOlderThan($connection, AggregatingDatabaseStorage::TABLE_DAILY_STATS, 'day', $cutoff);
        $io->text(sprintf('Found %d rows older than %s', $count, date('Y-m-d H:i', $cutoff)));
        if ($count === 0 || $dryRun) {
            return;
        }

        $connection->transactional(function (Connection $connection) use ($io, $cutoff): void {
            $day = $connection->quoteIdentifier('day');
            // Month boundaries are calculated in PHP: they differ in length
            // and follow the server's time zone.
            $monthly = [];
            $rows = $connection->executeQuery(
                'SELECT redirect_uid, ' . $day . ' AS bucket, hits FROM ' . AggregatingDatabaseStorage::TABLE_DAILY . ' WHERE ' . $day . ' < ?',
                [$cutoff],
                [ParameterType::INTEGER]
            )->fetchAllAssociative();
            foreach ($rows as $row) {
                $key = ['redirect_uid' => (int)$row['redirect_uid'], 'month' => self::monthStart((int)$row['bucket'])];
                $id = implode('|', $key);
                $monthly[$id] ??= ['key' => $key, 'hits' => 0];
                $monthly[$id]['hits'] += (int)$row['hits'];
            }
            foreach ($monthly as $entry) {
                $this->addHits($connection, AggregatingDatabaseStorage::TABLE_MONTHLY, $entry['key'], $entry['hits']);
            }

            $monthlyStats = [];
            $value = $connection->quoteIdentifier('value');
            $statsRows = $connection->executeQuery(
                'SELECT dimension, ' . $value . ' AS dim_value, redirect_uid, ' . $day . ' AS bucket, hits FROM '
                . AggregatingDatabaseStorage::TABLE_DAILY_STATS . ' WHERE ' . $day . ' < ?',
                [$cutoff],
                [ParameterType::INTEGER]
            )->fetchAllAssociative();
            foreach ($statsRows as $row) {
                $key = [
                    'dimension' => (string)$row['dimension'],
                    'value' => (string)$row['dim_value'],
                    'redirect_uid' => (int)$row['redirect_uid'],
                    'month' => self::monthStart((int)$row['bucket']),
                ];
                $id = implode('|', $key);
                $monthlyStats[$id] ??= ['key' => $key, 'hits' => 0];
                $monthlyStats[$id]['hits'] += (int)$row['hits'];
            }
            foreach ($monthlyStats as $entry) {
                $this->addHits($connection, AggregatingDatabaseStorage::TABLE_MONTHLY_STATS, $entry['key'], $entry['hits']);
            }

            $deleted = $this->deleteOlderThan($connection, AggregatingDatabaseStorage::TABLE_DAILY, 'day', $cutoff)
                + $this->deleteOlderThan($connection, AggregatingDatabaseStorage::TABLE_DAILY_STATS, 'day', $cutoff);
            $io->text(sprintf('Wrote %d monthly counts and %d monthly dimension counts, deleted %d rows', count($monthly), count($monthlyStats), $deleted));
        });
    }

    public static function dayStart(int $timestamp): int
    {
        return (new \DateTimeImmutable('@' . $timestamp))
            ->setTimezone(new \DateTimeZone(date_default_timezone_get()))
            ->setTime(0, 0)
            ->getTimestamp();
    }

    public static function monthStart(int $timestamp): int
    {
        return (new \DateTimeImmutable('@' . $timestamp))
            ->setTimezone(new \DateTimeZone(date_default_timezone_get()))
            ->modify('first day of this month midnight')
            ->getTimestamp();
    }

    /**
     * Adds hits to the row with the given primary key, or creates it.
     * Update-then-insert instead of a vendor-specific upsert, so it works on
     * every database TYPO3 supports. The command holds a lock, so no other
     * run writes in between.
     *
     * @param array<string, int|string> $key
     */
    private function addHits(Connection $connection, string $table, array $key, int $hits): void
    {
        $where = [];
        $params = [$hits];
        $types = [ParameterType::INTEGER];
        foreach ($key as $column => $value) {
            $where[] = $connection->quoteIdentifier($column) . ' = ?';
            $params[] = $value;
            $types[] = is_int($value) ? ParameterType::INTEGER : ParameterType::STRING;
        }
        $updated = $connection->executeStatement(
            'UPDATE ' . $connection->quoteIdentifier($table) . ' SET hits = hits + ? WHERE ' . implode(' AND ', $where),
            $params,
            $types
        );
        if ($updated === 0) {
            $connection->insert($table, $key + ['hits' => $hits]);
        }
    }

    private function countOlderThan(Connection $connection, string $table, string $timeField, int $cutoff): int
    {
        return (int)$connection->executeQuery(
            'SELECT COUNT(*) FROM ' . $connection->quoteIdentifier($table) . ' WHERE ' . $connection->quoteIdentifier($timeField) . ' < ?',
            [$cutoff],
            [ParameterType::INTEGER]
        )->fetchOne();
    }

    private function deleteOlderThan(Connection $connection, string $table, string $timeField, int $cutoff): int
    {
        return (int)$connection->executeStatement(
            'DELETE FROM ' . $connection->quoteIdentifier($table) . ' WHERE ' . $connection->quoteIdentifier($timeField) . ' < ?',
            [$cutoff],
            [ParameterType::INTEGER]
        );
    }

    private function getConnection(): Connection
    {
        return $this->connectionPool->getConnectionForTable(DatabaseStorage::TABLE_NAME);
    }
}
