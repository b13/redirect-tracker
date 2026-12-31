<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\RedirectTracker\Tests\Functional\Service;

use B13\RedirectTracker\Service\PageRedirectsProvider;
use B13\RedirectTracker\Storage\AggregatingDatabaseStorage;
use B13\RedirectTracker\Tests\Functional\AbstractRedirectTrackerTestCase;
use PHPUnit\Framework\Attributes\Test;

final class PageRedirectsProviderTest extends AbstractRedirectTrackerTestCase
{
    #[Test]
    public function findsEveryFormOfALinkToThePageAndNoOther(): void
    {
        $targets = [
            1 => 't3://page?uid=5',
            2 => 't3://page?uid=5&_language=1',
            3 => 't3://page?uid=5#12',
            4 => 't3://page?uid=5 - - "Title"',
            5 => 't3://page?uid=55',
            6 => 't3://page?uid=6',
            7 => 'https://www.example.com/',
        ];
        foreach ($targets as $uid => $target) {
            $this->insertRedirect($uid, 'default', ['target' => $target]);
        }
        $this->insertRedirect(8, 'default', ['target' => 't3://page?uid=5', 'deleted' => 1]);

        self::assertSame([1, 2, 3, 4], $this->getUids(5));
        self::assertSame([], $this->getUids(7));
    }

    #[Test]
    public function translatedPageListsRedirectsOfTheDefaultLanguage(): void
    {
        $pages = $this->getConnectionPool()->getConnectionForTable('pages');
        $pages->insert('pages', ['uid' => 5, 'pid' => 0, 'title' => 'Page']);
        $pages->insert('pages', ['uid' => 9, 'pid' => 0, 'title' => 'Seite', 'sys_language_uid' => 1, 'l10n_parent' => 5]);
        $this->insertRedirect(1, 'default', ['target' => 't3://page?uid=5']);

        self::assertSame([1], $this->getUids(9));
    }

    #[Test]
    public function sumsUpHitsOfThePeriodAndSortsByThem(): void
    {
        $target = ['target' => 't3://page?uid=5'];
        $this->insertRedirect(1, 'default', $target);
        $this->insertRedirect(2, 'qrcode', $target);
        $this->insertRedirect(3, 'default', $target);
        $this->insertRawHit(1, time() - 3600);
        $this->insertRawHit(2, time() - 3600, 'qrcode');
        $this->insertCount(AggregatingDatabaseStorage::TABLE_HOURLY, 2, time() - 10 * 86400, 4);
        $this->insertCount(AggregatingDatabaseStorage::TABLE_DAILY, 2, time() - 40 * 86400, 100);
        $this->insertRawHit(4, time() - 3600);

        $redirects = $this->get(PageRedirectsProvider::class)->getRedirectsToPage(5, 30);

        self::assertSame([2 => 5, 1 => 1, 3 => 0], array_column($redirects, 'hits', 'uid'));
        self::assertSame('qrcode', $redirects[0]['type']);
    }

    #[Test]
    public function marksInactiveAndUncountedRedirects(): void
    {
        $target = ['target' => 't3://page?uid=5'];
        $this->insertRedirect(1, 'default', $target + ['disabled' => 1]);
        $this->insertRedirect(2, 'default', $target + ['endtime' => time() - 60]);
        $this->insertRedirect(3, 'default', $target + ['tx_redirecttracker_enable' => 2]);

        $redirects = $this->get(PageRedirectsProvider::class)->getRedirectsToPage(5, 30);

        self::assertSame([1 => 'disabled', 2 => 'expired', 3 => 'active'], array_column($redirects, 'status', 'uid'));
        self::assertSame([1 => true, 2 => true, 3 => false], array_column($redirects, 'isTracked', 'uid'));
    }

    /**
     * @return list<int>
     */
    private function getUids(int $pageUid): array
    {
        return array_column($this->get(PageRedirectsProvider::class)->getRedirectsToPage($pageUid, 30), 'uid');
    }
}
