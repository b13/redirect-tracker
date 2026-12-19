<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\RedirectTracker\Tests\Unit\DTO;

use B13\RedirectTracker\DTO\RedirectTrackingData;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class RedirectTrackingDataTest extends UnitTestCase
{
    #[Test]
    public function hasNeutralDefaults(): void
    {
        $data = new RedirectTrackingData(redirectUid: 3);

        self::assertSame(3, $data->redirectUid);
        self::assertSame('default', $data->redirectType);
        self::assertSame('*', $data->sourceHost);
        self::assertSame(307, $data->statusCode);
        self::assertSame('', $data->language);
        self::assertSame('', $data->deviceType);
        self::assertSame('', $data->referrer);
    }
}
