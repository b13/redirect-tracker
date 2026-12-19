<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\RedirectTracker\Tests\Unit\Command;

use B13\RedirectTracker\Command\AggregateRedirectStatsCommand;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class AggregateRedirectStatsCommandTest extends UnitTestCase
{
    #[Test]
    public function monthStartFollowsTheServerTimeZone(): void
    {
        $timeZone = date_default_timezone_get();
        date_default_timezone_set('Europe/Berlin');
        try {
            $day = (new \DateTimeImmutable('2026-03-17 00:00:00', new \DateTimeZone('UTC')))->getTimestamp();
            self::assertSame(
                (new \DateTimeImmutable('2026-03-01 00:00:00', new \DateTimeZone('Europe/Berlin')))->getTimestamp(),
                AggregateRedirectStatsCommand::monthStart($day)
            );
        } finally {
            date_default_timezone_set($timeZone);
        }
    }

    #[Test]
    public function dayStartFollowsTheServerTimeZone(): void
    {
        $timeZone = date_default_timezone_get();
        date_default_timezone_set('America/New_York');
        try {
            // 2026-04-01 00:30 UTC is still 31 March in New York.
            $hour = (new \DateTimeImmutable('2026-04-01 00:00:00', new \DateTimeZone('UTC')))->getTimestamp();
            $dayStart = AggregateRedirectStatsCommand::dayStart($hour);
            self::assertSame(
                (new \DateTimeImmutable('2026-03-31 00:00:00', new \DateTimeZone('America/New_York')))->getTimestamp(),
                $dayStart
            );
            self::assertSame(AggregateRedirectStatsCommand::monthStart($dayStart), AggregateRedirectStatsCommand::monthStart($hour));
        } finally {
            date_default_timezone_set($timeZone);
        }
    }
}
