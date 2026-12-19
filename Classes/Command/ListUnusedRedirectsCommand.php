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

use B13\RedirectTracker\Storage\AggregatingDatabaseStorage;
use B13\RedirectTracker\Tracking\TrackingPolicy;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Lists counted redirects without hits for a number of days, as a basis for
 * cleaning up. Only redirects whose hits are counted are considered: for all
 * others, no hit data exists. Redirects created within the period are left
 * out, they have not had the chance to be hit yet. Disabled and expired
 * redirects are listed too, marked by their status: they are typical
 * candidates for cleaning up.
 */
#[AsCommand(
    name: 'redirecttracker:unused',
    description: 'List counted redirects that had no hits for a number of days'
)]
class ListUnusedRedirectsCommand extends Command
{
    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly AggregatingDatabaseStorage $storage,
        private readonly TrackingPolicy $trackingPolicy,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('days', 'd', InputOption::VALUE_REQUIRED, 'Days without a hit', '90')
            ->addOption('format', 'f', InputOption::VALUE_REQUIRED, 'Output format: table or csv', 'table');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $days = (string)$input->getOption('days');
        $format = (string)$input->getOption('format');
        if (preg_match('/^[1-9]\d{0,4}$/', $days) !== 1) {
            $io->error('--days must be a positive number.');
            return Command::INVALID;
        }
        if (!in_array($format, ['table', 'csv'], true)) {
            $io->error('--format must be "table" or "csv".');
            return Command::INVALID;
        }

        $rows = $this->findUnused((new \DateTimeImmutable('-' . $days . ' days'))->getTimestamp());

        if ($format === 'csv') {
            $handle = fopen('php://memory', 'r+');
            if ($handle === false) {
                return Command::FAILURE;
            }
            fputcsv($handle, ['uid', 'type', 'status', 'source_host', 'source_path', 'target', 'last_hit'], ',', '"', '');
            foreach ($rows as $row) {
                fputcsv($handle, $row, ',', '"', '');
            }
            rewind($handle);
            $output->write((string)stream_get_contents($handle));
            fclose($handle);
            return Command::SUCCESS;
        }

        if ($rows === []) {
            $io->success(sprintf('Every counted redirect had a hit in the last %d days.', (int)$days));
            return Command::SUCCESS;
        }
        $io->table(['Uid', 'Type', 'Status', 'Host', 'Source path', 'Target', 'Last hit'], $rows);
        $io->text(sprintf('%d counted redirects had no hit in the last %d days.', count($rows), (int)$days));
        return Command::SUCCESS;
    }

    /**
     * @return list<array{uid: int, type: string, status: string, source_host: string, source_path: string, target: string, last_hit: string}>
     */
    public function findUnused(int $since): array
    {
        $lastHits = $this->storage->getLastHitTimes();

        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('sys_redirect');
        $queryBuilder->getRestrictions()->removeAll()->add(GeneralUtility::makeInstance(DeletedRestriction::class));
        $redirects = $queryBuilder
            ->select('uid', 'redirect_type', 'source_host', 'source_path', 'target', 'createdon', 'disabled', 'starttime', 'endtime', 'tx_redirecttracker_enable')
            ->from('sys_redirect')
            ->orderBy('uid')
            ->executeQuery()
            ->fetchAllAssociative();

        $now = time();
        $unused = [];
        foreach ($redirects as $redirect) {
            if (!$this->trackingPolicy->isTracked($redirect) || (int)$redirect['createdon'] > $since) {
                continue;
            }
            $lastHit = $lastHits[(int)$redirect['uid']] ?? 0;
            if ($lastHit >= $since) {
                continue;
            }
            $unused[] = [
                'uid' => (int)$redirect['uid'],
                'type' => (string)$redirect['redirect_type'],
                'status' => self::status($redirect, $now),
                'source_host' => (string)$redirect['source_host'],
                'source_path' => (string)$redirect['source_path'],
                'target' => (string)$redirect['target'],
                'last_hit' => $lastHit > 0 ? date('Y-m-d', $lastHit) : 'never',
            ];
        }
        return $unused;
    }

    /**
     * "active", "disabled", "expired", or "scheduled" for a start time in
     * the future.
     *
     * @param array<string, mixed> $redirect
     */
    public static function status(array $redirect, int $now): string
    {
        if ((int)($redirect['disabled'] ?? 0) === 1) {
            return 'disabled';
        }
        $endtime = (int)($redirect['endtime'] ?? 0);
        if ($endtime > 0 && $endtime <= $now) {
            return 'expired';
        }
        if ((int)($redirect['starttime'] ?? 0) > $now) {
            return 'scheduled';
        }
        return 'active';
    }
}
