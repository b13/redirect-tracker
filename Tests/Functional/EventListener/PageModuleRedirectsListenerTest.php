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

use B13\PageInfoTabs\Event\CollectPageInfoSectionsEvent;
use B13\RedirectTracker\EventListener\PageInfoTabListener;
use B13\RedirectTracker\EventListener\PageModuleRedirectsListener;
use B13\RedirectTracker\Tests\Functional\AbstractRedirectTrackerTestCase;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Backend\Context\PageContext;
use TYPO3\CMS\Backend\Controller\Event\ModifyPageLayoutContentEvent;
use TYPO3\CMS\Backend\Routing\Route;
use TYPO3\CMS\Backend\Template\ModuleTemplate;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;

final class PageModuleRedirectsListenerTest extends AbstractRedirectTrackerTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/be_users.csv');
    }

    #[Test]
    public function administratorsGetTheListWithEditLinks(): void
    {
        $this->insertRedirect(1, 'default', ['target' => 't3://page?uid=5', 'source_path' => '/<b>old</b>']);
        $this->insertRawHit(1, time() - 3600);

        $content = $this->render(1);

        self::assertStringContainsString('Redirects to this page', $content);
        self::assertStringContainsString('Hits in the last 30 days: 1', $content);
        self::assertStringContainsString('/&lt;b&gt;old&lt;/b&gt;', $content);
        self::assertStringContainsString('record/edit', $content);
    }

    #[Test]
    public function usersWithReadAccessGetTheListWithoutEditLinks(): void
    {
        $this->insertRedirect(1, 'default', ['target' => 't3://page?uid=5']);

        $content = $this->render(2);

        self::assertStringContainsString('/redirect-1', $content);
        self::assertStringNotContainsString('record/edit', $content);
    }

    #[Test]
    public function usersWithoutAccessToRedirectsGetNothing(): void
    {
        $this->insertRedirect(1, 'default', ['target' => 't3://page?uid=5']);

        self::assertSame('', $this->render(3));
    }

    #[Test]
    public function pageWithoutRedirectsGetsNothing(): void
    {
        self::assertSame('', $this->render(1));
    }

    #[Test]
    public function longListsAreCutOff(): void
    {
        for ($uid = 1; $uid <= 23; $uid++) {
            $this->insertRedirect($uid, 'default', ['target' => 't3://page?uid=5']);
        }

        $content = $this->render(1);

        self::assertSame(20, substr_count($content, '/redirect-'));
        self::assertStringContainsString('Further redirects not shown: 3', $content);
    }

    #[Test]
    public function tabShowsTheNumberOfAllRedirects(): void
    {
        for ($uid = 1; $uid <= 23; $uid++) {
            $this->insertRedirect($uid, 'default', ['target' => 't3://page?uid=5']);
        }

        $sections = $this->collectTabs(1);

        self::assertCount(1, $sections);
        self::assertSame('Redirect Tracker (23)', $sections[0]->label);
    }

    #[Test]
    public function pageWithoutRedirectsGetsNoTab(): void
    {
        self::assertSame([], $this->collectTabs(1));
    }

    #[Test]
    public function usersWithoutAccessToRedirectsGetNoTab(): void
    {
        $this->insertRedirect(1, 'default', ['target' => 't3://page?uid=5']);

        self::assertSame([], $this->collectTabs(3));
    }

    /**
     * @return list<\B13\PageInfoTabs\Model\Section>
     */
    private function collectTabs(int $backendUserUid): array
    {
        $event = new CollectPageInfoSectionsEvent($this->createRequest($backendUserUid));
        $this->get(PageInfoTabListener::class)($event);
        return $event->getSections();
    }

    private function createRequest(int $backendUserUid): ServerRequest
    {
        $backendUser = $this->setUpBackendUser($backendUserUid);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($backendUser);
        return (new ServerRequest('https://www.example.com/typo3/module/web/layout'))
            ->withQueryParams(['id' => '5'])
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_BE)
            ->withAttribute('route', new Route('/module/web/layout', ['packageName' => 'typo3/cms-backend']));
    }

    private function render(int $backendUserUid): string
    {
        // Final core classes the listener does not use
        $event = new ModifyPageLayoutContentEvent(
            $this->createRequest($backendUserUid),
            (new \ReflectionClass(ModuleTemplate::class))->newInstanceWithoutConstructor(),
            (new \ReflectionClass(PageContext::class))->newInstanceWithoutConstructor(),
        );
        $this->get(PageModuleRedirectsListener::class)($event);
        return $event->getHeaderContent();
    }
}
