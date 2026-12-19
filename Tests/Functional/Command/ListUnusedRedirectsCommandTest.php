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

use B13\RedirectTracker\Command\ListUnusedRedirectsCommand;
use B13\RedirectTracker\Storage\AggregatingDatabaseStorage;
use B13\RedirectTracker\Tests\Functional\AbstractRedirectTrackerTestCase;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class ListUnusedRedirectsCommandTest extends AbstractRedirectTrackerTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Counted, hit recently
        $this->insertRedirect(1, 'qrcode');
        $this->insertRawHit(1, time() - 3600, 'qrcode');
        // Counted, last hit long ago
        $this->insertRedirect(2, 'qrcode');
        $this->insertCount(AggregatingDatabaseStorage::TABLE_MONTHLY, 2, strtotime('-1 year'), 9);
        // Counted, never hit
        $this->insertRedirect(3, 'default', ['tx_redirecttracker_enable' => 1]);
        // Not counted
        $this->insertRedirect(4, 'default', ['tx_redirecttracker_enable' => 2]);
        // Counted, but created within the period
        $this->insertRedirect(5, 'qrcode', ['createdon' => time() - 86400]);
        // Counted, disabled
        $this->insertRedirect(6, 'qrcode', ['disabled' => 1]);
        // Counted, expired
        $this->insertRedirect(7, 'qrcode', ['endtime' => time() - 3600]);
        // Counted, deleted
        $this->insertRedirect(8, 'qrcode', ['deleted' => 1]);
    }

    #[Test]
    public function listsCountedRedirectsWithoutRecentHits(): void
    {
        $unused = $this->get(ListUnusedRedirectsCommand::class)->findUnused(strtotime('-90 days'));

        self::assertSame([2, 3, 6, 7], array_column($unused, 'uid'));
        self::assertSame(['active', 'active', 'disabled', 'expired'], array_column($unused, 'status'));
        self::assertSame(date('Y-m-d', strtotime('-1 year')), $unused[0]['last_hit']);
        self::assertSame('never', $unused[1]['last_hit']);
    }

    #[Test]
    public function writesCsv(): void
    {
        $tester = new CommandTester($this->get(ListUnusedRedirectsCommand::class));
        $tester->execute(['--days' => '90', '--format' => 'csv']);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        $lines = explode("\n", trim($tester->getDisplay()));
        self::assertSame('uid,type,status,source_host,source_path,target,last_hit', $lines[0]);
        self::assertCount(5, $lines);
        self::assertStringStartsWith('3,default,active,*,/redirect-3,', $lines[2]);
    }

    #[Test]
    public function rejectsInvalidOptions(): void
    {
        $tester = new CommandTester($this->get(ListUnusedRedirectsCommand::class));
        self::assertSame(Command::INVALID, $tester->execute(['--days' => 'x']));
        self::assertSame(Command::INVALID, $tester->execute(['--format' => 'xml']));
    }
}
