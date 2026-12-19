<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\RedirectTracker\Tests\Unit\Tracking;

use B13\RedirectTracker\Configuration\ExtensionConfiguration;
use B13\RedirectTracker\Tracking\TrackingPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class TrackingPolicyTest extends UnitTestCase
{
    /**
     * @return iterable<string, array{string, mixed, string, bool}>
     */
    public static function decisions(): iterable
    {
        // mode, setting, redirect type, tracked
        yield 'QR mode, automatic QR code' => ['qrcode', 0, 'qrcode', true];
        yield 'QR mode, automatic redirect' => ['qrcode', 0, 'default', false];
        yield 'QR mode, automatic short URL' => ['qrcode', 0, 'short_url', false];
        yield 'QR mode, QR code switched off' => ['qrcode', 2, 'qrcode', false];
        yield 'QR mode, redirect switched on' => ['qrcode', 1, 'default', true];
        yield 'all mode, automatic redirect' => ['all', 0, 'default', true];
        yield 'all mode, redirect switched off' => ['all', 2, 'default', false];
        yield 'manual mode, automatic QR code' => ['manual', 0, 'qrcode', false];
        yield 'manual mode, QR code switched on' => ['manual', 1, 'qrcode', true];
        yield 'missing setting counts as automatic' => ['qrcode', null, 'qrcode', true];
        yield 'unknown setting counts as automatic' => ['qrcode', 7, 'default', false];
        yield 'FormEngine list value' => ['qrcode', ['1'], 'default', true];
    }

    #[Test]
    #[DataProvider('decisions')]
    public function decidesWhetherARedirectIsCounted(string $mode, mixed $setting, string $type, bool $expected): void
    {
        $configuration = $this->createMock(ExtensionConfiguration::class);
        $configuration->method('getTrackingMode')->willReturn($mode);
        $redirect = ['uid' => 1, 'redirect_type' => $type];
        if ($setting !== null) {
            $redirect['tx_redirecttracker_enable'] = $setting;
        }

        self::assertSame($expected, (new TrackingPolicy($configuration))->isTracked($redirect));
    }

    #[Test]
    public function normalizesSettings(): void
    {
        self::assertSame(TrackingPolicy::SETTING_ALWAYS, TrackingPolicy::normalizeSetting('1'));
        self::assertSame(TrackingPolicy::SETTING_NEVER, TrackingPolicy::normalizeSetting([2]));
        self::assertSame(TrackingPolicy::SETTING_AUTOMATIC, TrackingPolicy::normalizeSetting([]));
        self::assertSame(TrackingPolicy::SETTING_AUTOMATIC, TrackingPolicy::normalizeSetting('x'));
    }
}
