<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\RedirectTracker\Tests\Unit\Service;

use B13\RedirectTracker\DTO\RedirectTrackingData;
use B13\RedirectTracker\Service\RedirectStatisticsService;
use B13\RedirectTracker\Storage\RedirectStorageInterface;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class RedirectStatisticsServiceTest extends UnitTestCase
{
    #[Test]
    public function delegatesToTheStorage(): void
    {
        $data = new RedirectTrackingData(redirectUid: 5);
        $start = new \DateTimeImmutable('-7 days');
        $end = new \DateTimeImmutable();
        $storage = $this->createMock(RedirectStorageInterface::class);
        $storage->expects(self::once())->method('addHit')->with($data);
        $storage->expects(self::once())->method('getMostHitRedirects')->with(3, 'qrcode', $start, $end)
            ->willReturn([['redirect_uid' => 5, 'hits' => 2]]);
        $storage->expects(self::once())->method('getHitsForRedirect')->with(5, $start, $end)->willReturn(2);

        $service = new RedirectStatisticsService($storage);
        $service->addHit($data);
        self::assertSame([['redirect_uid' => 5, 'hits' => 2]], $service->getMostHitRedirects(3, 'qrcode', $start, $end));
        self::assertSame(2, $service->getHitsForRedirect(5, $start, $end));
    }
}
