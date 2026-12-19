<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\RedirectTracker\Tests\Functional\Widgets;

use B13\RedirectTracker\Tests\Functional\AbstractRedirectTrackerTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Settings\Settings;
use TYPO3\CMS\Dashboard\Widgets\EventDataInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetConfiguration;
use TYPO3\CMS\Dashboard\Widgets\WidgetContext;
use TYPO3\CMS\Dashboard\Widgets\WidgetRendererInterface;

final class WidgetAccessTest extends AbstractRedirectTrackerTestCase
{
    private const CHART_WIDGETS = [
        'hitsChartLast7Days',
        'hitsChartLast30Days',
        'deviceDistributionLast7Days',
        'deviceDistributionLast30Days',
        'countryDistributionLast7Days',
        'countryDistributionLast30Days',
        'referrerDistributionLast7Days',
        'referrerDistributionLast30Days',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/be_users.csv');
        $this->insertRedirect(1, 'qrcode');
        $this->insertRawHit(1, time() - 3600, 'qrcode', ['device_type' => 'smartphone', 'country' => 'DE', 'referrer' => 'direct']);
    }

    private function loginAs(int $uid): void
    {
        $backendUser = $this->setUpBackendUser($uid);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($backendUser);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function chartWidgets(): iterable
    {
        foreach (self::CHART_WIDGETS as $identifier) {
            yield $identifier => [$identifier];
        }
    }

    #[Test]
    #[DataProvider('chartWidgets')]
    public function chartWidgetsShowDataToUsersWithAccessToRedirects(string $identifier): void
    {
        $this->loginAs(2);
        $widget = $this->get('dashboard.widget.redirecttracker.' . $identifier);
        self::assertInstanceOf(EventDataInterface::class, $widget);

        $data = $widget->getEventData()['graphConfig']['data'];
        self::assertNotSame([], $data['labels']);
    }

    #[Test]
    #[DataProvider('chartWidgets')]
    public function chartWidgetsShowNothingWithoutAccessToRedirects(string $identifier): void
    {
        $this->loginAs(3);
        $widget = $this->get('dashboard.widget.redirecttracker.' . $identifier);
        self::assertInstanceOf(EventDataInterface::class, $widget);

        self::assertSame(['labels' => [], 'datasets' => []], $widget->getEventData()['graphConfig']['data']);
    }

    #[Test]
    public function everyWidgetRendersANoticeWithoutAccessToRedirects(): void
    {
        $this->loginAs(3);
        $identifiers = array_merge(self::CHART_WIDGETS, ['topQrCodesLast7Days', 'topQrCodesLast30Days', 'topRedirectsLast7Days', 'topRedirectsLast30Days', 'singleRedirectTracker']);
        foreach ($identifiers as $identifier) {
            $widget = $this->get('dashboard.widget.redirecttracker.' . $identifier);
            self::assertInstanceOf(WidgetRendererInterface::class, $widget);
            $context = new WidgetContext(
                'redirecttracker-' . $identifier,
                [],
                new WidgetConfiguration('redirecttracker-' . $identifier, 'dashboard.widget.redirecttracker.' . $identifier, ['redirecttracker'], 'title', 'description', 'content-widget-list', 'small', 'small'),
                new Settings([]),
                new ServerRequest('https://www.example.com/typo3/dashboard'),
            );

            $result = $widget->renderWidget($context);

            self::assertStringContainsString('read access to redirects', $result->content, $identifier);
        }
    }
}
