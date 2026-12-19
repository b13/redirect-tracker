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
use B13\RedirectTracker\Tracking\BotDetector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class BotDetectorTest extends UnitTestCase
{
    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function userAgents(): iterable
    {
        yield 'empty' => ['', true];
        yield 'whitespace' => ['  ', true];
        yield 'Googlebot' => ['Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)', true];
        yield 'curl' => ['curl/8.4.0', true];
        yield 'link preview' => ['Mozilla/5.0 (compatible; SlackPreview)', true];
        yield 'iPhone Safari' => ['Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1', false];
        yield 'desktop Chrome' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36', false];
    }

    #[Test]
    #[DataProvider('userAgents')]
    public function recognizesBotsWithTheDefaultPatterns(string $userAgent, bool $expected): void
    {
        $configuration = $this->createMock(ExtensionConfiguration::class);
        $configuration->method('getBotPatterns')->willReturn(ExtensionConfiguration::DEFAULT_BOT_PATTERNS);

        self::assertSame($expected, (new BotDetector($configuration))->isBot($userAgent));
    }

    #[Test]
    public function usesConfiguredPatterns(): void
    {
        $configuration = $this->createMock(ExtensionConfiguration::class);
        $configuration->method('getBotPatterns')->willReturn(['safari']);
        $detector = new BotDetector($configuration);

        self::assertTrue($detector->isBot('Mozilla/5.0 Safari/604.1'));
        self::assertFalse($detector->isBot('Googlebot/2.1'));
    }
}
