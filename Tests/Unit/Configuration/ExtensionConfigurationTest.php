<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\RedirectTracker\Tests\Unit\Configuration;

use B13\RedirectTracker\Configuration\ExtensionConfiguration;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationExtensionNotConfiguredException;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration as CoreExtensionConfiguration;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class ExtensionConfigurationTest extends UnitTestCase
{
    /**
     * @param array<string, mixed> $values
     */
    private function create(array $values): ExtensionConfiguration
    {
        $core = $this->createMock(CoreExtensionConfiguration::class);
        $core->method('get')->willReturnCallback(static fn(string $extension, string $path): mixed => $values[$path] ?? null);
        return new ExtensionConfiguration($core);
    }

    #[Test]
    public function defaultsApplyWhenTheExtensionIsNotConfigured(): void
    {
        $core = $this->createMock(CoreExtensionConfiguration::class);
        $core->method('get')->willThrowException(new ExtensionConfigurationExtensionNotConfiguredException('', 1));
        $configuration = new ExtensionConfiguration($core);

        self::assertSame(ExtensionConfiguration::MODE_ALL, $configuration->getTrackingMode());
        self::assertSame(ExtensionConfiguration::BOT_HANDLING_EXCLUDE, $configuration->getBotHandling());
        self::assertSame(ExtensionConfiguration::DEFAULT_BOT_PATTERNS, $configuration->getBotPatterns());
        self::assertSame(8, $configuration->getRawRetentionDays());
        self::assertSame(32, $configuration->getHourlyRetentionDays());
        self::assertSame(400, $configuration->getDailyRetentionDays());
    }

    #[Test]
    public function configuredValuesAreUsed(): void
    {
        $configuration = $this->create([
            'trackingMode' => 'qrcode',
            'botHandling' => 'classify',
            'botPatterns' => " Googlebot \r\n\nMyMonitor, curl/ ",
            'rawRetentionDays' => '3',
            'hourlyRetentionDays' => '10',
            'dailyRetentionDays' => '90',
        ]);

        self::assertSame(ExtensionConfiguration::MODE_QRCODE, $configuration->getTrackingMode());
        self::assertSame(ExtensionConfiguration::BOT_HANDLING_CLASSIFY, $configuration->getBotHandling());
        self::assertSame(['googlebot', 'mymonitor', 'curl/'], $configuration->getBotPatterns());
        self::assertSame(3, $configuration->getRawRetentionDays());
        self::assertSame(10, $configuration->getHourlyRetentionDays());
        self::assertSame(90, $configuration->getDailyRetentionDays());
    }

    #[Test]
    public function invalidValuesFallBackToDefaults(): void
    {
        $configuration = $this->create([
            'trackingMode' => 'everything',
            'botHandling' => 'drop',
            'botPatterns' => " \n ",
            'rawRetentionDays' => '0',
            'hourlyRetentionDays' => '-5',
            'dailyRetentionDays' => 'abc',
        ]);

        self::assertSame(ExtensionConfiguration::MODE_ALL, $configuration->getTrackingMode());
        self::assertSame(ExtensionConfiguration::BOT_HANDLING_EXCLUDE, $configuration->getBotHandling());
        self::assertSame(ExtensionConfiguration::DEFAULT_BOT_PATTERNS, $configuration->getBotPatterns());
        self::assertSame(8, $configuration->getRawRetentionDays());
        self::assertSame(32, $configuration->getHourlyRetentionDays());
        self::assertSame(400, $configuration->getDailyRetentionDays());
    }
}
