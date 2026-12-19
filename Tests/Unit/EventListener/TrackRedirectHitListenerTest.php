<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\RedirectTracker\Tests\Unit\EventListener;

use B13\RedirectTracker\Configuration\ExtensionConfiguration;
use B13\RedirectTracker\DTO\RedirectTrackingData;
use B13\RedirectTracker\EventListener\TrackRedirectHitListener;
use B13\RedirectTracker\Service\RedirectStatisticsService;
use B13\RedirectTracker\Tracking\BotDetector;
use B13\RedirectTracker\Tracking\TrackingPolicy;
use B13\ViewTracker\Event\EnrichTrackingDataEvent;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Http\Uri;
use TYPO3\CMS\Redirects\Event\RedirectWasHitEvent;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class TrackRedirectHitListenerTest extends UnitTestCase
{
    private const BROWSER = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Safari/604.1';

    /** @var list<RedirectTrackingData> */
    private array $stored = [];

    /**
     * @param array<string, mixed> $settings
     */
    private function createListener(array $settings = [], ?\Closure $enrich = null, ?LoggerInterface $logger = null, bool $failStorage = false): TrackRedirectHitListener
    {
        $configuration = $this->createMock(ExtensionConfiguration::class);
        $configuration->method('getTrackingMode')->willReturn($settings['trackingMode'] ?? ExtensionConfiguration::MODE_QRCODE);
        $configuration->method('getBotHandling')->willReturn($settings['botHandling'] ?? ExtensionConfiguration::BOT_HANDLING_EXCLUDE);
        $configuration->method('getBotPatterns')->willReturn(ExtensionConfiguration::DEFAULT_BOT_PATTERNS);

        $service = $this->createMock(RedirectStatisticsService::class);
        if ($failStorage) {
            $service->method('addHit')->willThrowException(new \RuntimeException('Table missing: secret value', 1765440100));
        } else {
            $service->method('addHit')->willReturnCallback(function (RedirectTrackingData $data): void {
                $this->stored[] = $data;
            });
        }

        $dispatcher = $this->createMock(EventDispatcherInterface::class);
        $dispatcher->method('dispatch')->willReturnCallback(static function (object $event) use ($enrich): object {
            if ($enrich !== null && $event instanceof EnrichTrackingDataEvent) {
                $enrich($event);
            }
            return $event;
        });

        return new TrackRedirectHitListener(
            $service,
            $dispatcher,
            new TrackingPolicy($configuration),
            new BotDetector($configuration),
            $configuration,
            $logger ?? $this->createMock(LoggerInterface::class),
        );
    }

    /**
     * @param array<string, mixed> $redirect
     * @param array<string, string> $headers
     */
    private function createEvent(array $redirect = [], array $headers = [], int $status = 301, string $url = 'https://qr.example.com/scan'): RedirectWasHitEvent
    {
        $request = new ServerRequest($url, 'GET', 'php://input', $headers + ['User-Agent' => self::BROWSER]);
        return new RedirectWasHitEvent(
            $request,
            new Response(null, $status),
            $redirect + [
                'uid' => 12,
                'redirect_type' => 'qrcode',
                'source_host' => '*',
                'source_path' => '/scan',
                'target_statuscode' => 307,
                'tx_redirecttracker_enable' => 0,
            ],
            new Uri('https://www.example.com/landing-page?utm_source=flyer&email=jane%40example.org#offer')
        );
    }

    #[Test]
    public function countsAQrCodeWithTheDefaultSetting(): void
    {
        $listener = $this->createListener();
        $listener($this->createEvent([], ['Accept-Language' => 'de-DE,de;q=0.9,en;q=0.8', 'Referer' => 'https://News.Example.org/article?id=5']));

        self::assertCount(1, $this->stored);
        $data = $this->stored[0];
        self::assertSame(12, $data->redirectUid);
        self::assertSame('qrcode', $data->redirectType);
        self::assertSame('qr.example.com', $data->sourceHost);
        self::assertSame('/scan', $data->sourcePath);
        self::assertSame('https://www.example.com/landing-page', $data->targetUrl);
        self::assertSame(301, $data->statusCode);
        self::assertSame('de-de', $data->language);
        self::assertSame('news.example.org', $data->referrer);
    }

    #[Test]
    public function skipsARedirectThatIsNotCounted(): void
    {
        $this->createListener()($this->createEvent(['redirect_type' => 'default']));
        $this->createListener()($this->createEvent(['tx_redirecttracker_enable' => 2]));

        self::assertSame([], $this->stored);
    }

    #[Test]
    public function countsEveryRedirectInModeAll(): void
    {
        $this->createListener(['trackingMode' => 'all'])($this->createEvent(['redirect_type' => 'default']));

        self::assertCount(1, $this->stored);
        self::assertSame('default', $this->stored[0]->redirectType);
    }

    #[Test]
    public function excludesBotsByDefault(): void
    {
        $this->createListener()($this->createEvent([], ['User-Agent' => 'Googlebot/2.1']));
        $this->createListener()($this->createEvent([], ['User-Agent' => '']));

        self::assertSame([], $this->stored);
    }

    #[Test]
    public function classifiesBotsOnRequest(): void
    {
        $enriched = false;
        $listener = $this->createListener(['botHandling' => 'classify'], static function () use (&$enriched): void {
            $enriched = true;
        });
        $listener($this->createEvent([], ['User-Agent' => 'Googlebot/2.1', 'Referer' => 'https://www.google.com/']));

        self::assertCount(1, $this->stored);
        self::assertSame('bot', $this->stored[0]->deviceType);
        self::assertSame('www.google.com', $this->stored[0]->referrer);
        self::assertFalse($enriched, 'Bot hits skip the enrichment pipeline');
    }

    #[Test]
    public function takesDimensionsFromTheEnrichmentPipeline(): void
    {
        $listener = $this->createListener([], static function (EnrichTrackingDataEvent $event): void {
            $event->trackingData->browser = 'Safari';
            $event->trackingData->os = 'iOS';
            $event->trackingData->deviceType = 'smartphone-with-a-very-long-name';
            $event->trackingData->country = 'DE';
        });
        $listener($this->createEvent());

        $data = $this->stored[0];
        self::assertSame('Safari', $data->browser);
        self::assertSame('iOS', $data->os);
        self::assertSame('smartphone-with-a-v', mb_substr($data->deviceType, 0, 19));
        self::assertSame(20, mb_strlen($data->deviceType));
        self::assertSame('DE', $data->country);
    }

    #[Test]
    public function respectsSkipTrackingFromTheEnrichmentPipeline(): void
    {
        $listener = $this->createListener([], static function (EnrichTrackingDataEvent $event): void {
            $event->trackingData->skipTracking = true;
        });
        $listener($this->createEvent());

        self::assertSame([], $this->stored);
    }

    #[Test]
    public function aFailingStorageNeverBreaksTheRedirectAndLogsNoRequestData(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('warning')->with(
            self::stringContains('could not be stored'),
            ['class' => \RuntimeException::class, 'code' => 1765440100]
        );

        $this->createListener([], null, $logger, true)($this->createEvent());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function languages(): iterable
    {
        yield 'empty' => ['', ''];
        yield 'region' => ['de-DE,de;q=0.9', 'de-de'];
        yield 'quality only' => ['en;q=0.8', 'en'];
        yield 'wildcard' => ['*', ''];
        yield 'garbage' => ['<script>', ''];
    }

    #[Test]
    #[DataProvider('languages')]
    public function parsesThePrimaryLanguage(string $header, string $expected): void
    {
        self::assertSame($expected, TrackRedirectHitListener::parseLanguage($header));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function referrers(): iterable
    {
        yield 'none' => ['', 'direct'];
        yield 'host only is kept' => ['https://www.Example.com/path?q=secret#x', 'www.example.com'];
        yield 'not a URL' => ['android-app', 'direct'];
    }

    #[Test]
    #[DataProvider('referrers')]
    public function keepsOnlyTheReferrerHost(string $header, string $expected): void
    {
        self::assertSame($expected, TrackRedirectHitListener::parseReferrer($header));
    }
}
