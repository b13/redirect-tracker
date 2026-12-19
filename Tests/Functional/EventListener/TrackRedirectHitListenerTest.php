<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\RedirectTracker\Tests\Functional\EventListener;

use B13\RedirectTracker\Storage\DatabaseStorage;
use B13\RedirectTracker\Tests\Functional\AbstractRedirectTrackerTestCase;
use PHPUnit\Framework\Attributes\Test;
use Psr\EventDispatcher\EventDispatcherInterface;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Http\Uri;
use TYPO3\CMS\Redirects\Event\RedirectWasHitEvent;

/**
 * Dispatches the core event through the real container, so the listener
 * registration and its dependencies are covered.
 */
final class TrackRedirectHitListenerTest extends AbstractRedirectTrackerTestCase
{
    private function hit(int $redirectUid, string $type, int $setting, string $userAgent = 'Mozilla/5.0 (Macintosh) Safari/605.1'): void
    {
        $request = new ServerRequest('https://www.example.com/go', 'GET', 'php://input', [
            'User-Agent' => $userAgent,
            'Referer' => 'https://search.example.net/?q=private',
        ]);
        $this->get(EventDispatcherInterface::class)->dispatch(new RedirectWasHitEvent(
            $request,
            new Response(null, 302),
            ['uid' => $redirectUid, 'redirect_type' => $type, 'source_host' => '*', 'source_path' => '/go', 'tx_redirecttracker_enable' => $setting, 'disable_hitcount' => 1],
            new Uri('https://www.example.com/target')
        ));
    }

    #[Test]
    public function storesAHitForACountedRedirect(): void
    {
        $this->hit(7, 'qrcode', 0);
        $this->hit(8, 'default', 0);
        $this->hit(9, 'default', 1);
        $this->hit(10, 'qrcode', 0, 'Googlebot/2.1');
        $this->hit(11, 'qrcode', 2);

        $rows = $this->rows(DatabaseStorage::TABLE_NAME, 'redirect_uid');
        self::assertSame([7, 8, 9], array_column($rows, 'redirect_uid'));
        self::assertSame('www.example.com', $rows[0]['source_host']);
        self::assertSame(302, $rows[0]['status_code']);
        self::assertSame('search.example.net', $rows[0]['referrer']);
    }
}
