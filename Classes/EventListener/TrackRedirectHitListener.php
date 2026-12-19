<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\RedirectTracker\EventListener;

use B13\RedirectTracker\Configuration\ExtensionConfiguration;
use B13\RedirectTracker\DTO\RedirectTrackingData;
use B13\RedirectTracker\Service\RedirectStatisticsService;
use B13\RedirectTracker\Tracking\BotDetector;
use B13\RedirectTracker\Tracking\TrackingPolicy;
use B13\ViewTracker\DTO\TrackingData;
use B13\ViewTracker\Event\EnrichTrackingDataEvent;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UriInterface;
use Psr\Log\LoggerInterface;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Redirects\Event\RedirectWasHitEvent;

/**
 * Counts a hit when TYPO3 answers a request with a redirect.
 *
 * Runs inside the frontend request, so it never lets an error escape: a
 * failing listener or storage must not turn a working redirect into an
 * error page.
 */
#[AsEventListener('redirect-tracker/track-hit')]
final class TrackRedirectHitListener
{
    public const DEVICE_TYPE_BOT = 'bot';

    public function __construct(
        private readonly RedirectStatisticsService $statisticsService,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly TrackingPolicy $trackingPolicy,
        private readonly BotDetector $botDetector,
        private readonly ExtensionConfiguration $configuration,
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(RedirectWasHitEvent $event): void
    {
        $redirect = $event->getMatchedRedirect();
        if (!$this->trackingPolicy->isTracked($redirect)) {
            return;
        }

        try {
            $data = $this->collect($event);
            if ($data !== null) {
                $this->statisticsService->addHit($data);
            }
        } catch (\Throwable $e) {
            // Class and code only: the message could quote request data,
            // which never goes to the log.
            $this->logger->warning('Redirect hit could not be stored: {class} ({code})', [
                'class' => $e::class,
                'code' => $e->getCode(),
            ]);
        }
    }

    private function collect(RedirectWasHitEvent $event): ?RedirectTrackingData
    {
        $request = $event->getRequest();
        $redirect = $event->getMatchedRedirect();

        $data = new RedirectTrackingData(
            redirectUid: (int)($redirect['uid'] ?? 0),
            redirectType: $this->cut((string)($redirect['redirect_type'] ?? 'default'), 100) ?: 'default',
            sourceHost: $this->requestedHost($request, (string)($redirect['source_host'] ?? '')),
            sourcePath: $this->cut((string)($redirect['source_path'] ?? ''), 2048),
            targetUrl: $this->cut(self::withoutQuery($event->getTargetUrl()), 2048),
            statusCode: $event->getResponse()->getStatusCode(),
        );
        $data->language = $this->cut(self::parseLanguage($request->getHeaderLine('Accept-Language')), 10);
        $data->referrer = $this->cut(self::parseReferrer($request->getHeaderLine('Referer')), 255);

        if ($this->botDetector->isBot($request->getHeaderLine('User-Agent'))) {
            if ($this->configuration->getBotHandling() !== ExtensionConfiguration::BOT_HANDLING_CLASSIFY) {
                return null;
            }
            $data->deviceType = self::DEVICE_TYPE_BOT;
            return $data;
        }

        // View Tracker's enrichment pipeline adds browser, operating system,
        // device type, and country when View Tracker Pro and a country source
        // are installed. Its listeners may skip the hit, for example bots
        // that only the device detection recognizes.
        $viewTrackerData = new TrackingData(pageId: 0);
        $viewTrackerData->language = $data->language;
        $viewTrackerData->referrer = $data->referrer;
        $this->eventDispatcher->dispatch(new EnrichTrackingDataEvent($viewTrackerData, $request));
        if ($viewTrackerData->skipTracking) {
            return null;
        }

        $data->language = $this->cut($viewTrackerData->language, 10);
        $data->browser = $this->cut($viewTrackerData->browser, 50);
        $data->os = $this->cut($viewTrackerData->os, 50);
        $data->deviceType = $this->cut($viewTrackerData->deviceType, 20);
        $data->country = $this->cut($viewTrackerData->country, 10);
        return $data;
    }

    /**
     * Primary language of an Accept-Language header, lowercase, such as "de-de".
     */
    public static function parseLanguage(string $acceptLanguage): string
    {
        $primary = trim(explode(',', $acceptLanguage, 2)[0]);
        $language = trim(explode(';', $primary, 2)[0]);
        if ($language === '*' || preg_match('/^[a-z]{1,8}(-[a-z0-9]{1,8})*$/i', $language) !== 1) {
            return '';
        }
        return strtolower($language);
    }

    /**
     * Target without query string and fragment. Redirects that keep query
     * parameters would otherwise store parameters of the visitor's request.
     */
    public static function withoutQuery(UriInterface $target): string
    {
        return (string)$target->withQuery('')->withFragment('');
    }

    /**
     * Host of the referrer only, lowercase. "direct" when there is none,
     * which for QR codes usually means a scan.
     */
    public static function parseReferrer(string $referer): string
    {
        if (trim($referer) === '') {
            return 'direct';
        }
        $host = parse_url(trim($referer), PHP_URL_HOST);
        return is_string($host) && $host !== '' ? strtolower($host) : 'direct';
    }

    /**
     * The host the hit arrived on. Redirects valid for all hosts ("*") are
     * then still counted per site.
     */
    private function requestedHost(ServerRequestInterface $request, string $configuredHost): string
    {
        $host = strtolower($request->getUri()->getHost());
        if ($host === '') {
            $host = $configuredHost !== '' ? $configuredHost : '*';
        }
        return $this->cut($host, 255);
    }

    private function cut(string $value, int $length): string
    {
        return mb_substr($value, 0, $length);
    }
}
