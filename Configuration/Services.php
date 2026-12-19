<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

use B13\RedirectTracker\Storage\AggregatingDatabaseStorage;
use B13\RedirectTracker\Widgets\Provider\RedirectDimensionDataProvider;
use B13\RedirectTracker\Widgets\Provider\RedirectHitsChartDataProvider;
use B13\RedirectTracker\Widgets\Provider\TopRedirectsDataProvider;
use B13\RedirectTracker\Widgets\RedirectDimensionWidget;
use B13\RedirectTracker\Widgets\RedirectHitsChartWidget;
use B13\RedirectTracker\Widgets\SingleRedirectTrackerWidget;
use B13\RedirectTracker\Widgets\TopRedirectsWidget;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Reference;
use TYPO3\CMS\Backend\View\BackendViewFactory;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Dashboard\WidgetRegistry;

return function (ContainerConfigurator $configurator, ContainerBuilder $containerBuilder) {
    $services = $configurator->services();

    // Only register dashboard widgets if the dashboard extension is installed
    if ($containerBuilder->hasDefinition(WidgetRegistry::class) || $containerBuilder->hasAlias(WidgetRegistry::class)) {
        // === Top Redirects Widgets ===

        // Widget: Top QR Codes - Last 7 Days
        $services->set('dashboard.widget.redirecttracker.topQrCodesLast7Days')
            ->class(TopRedirectsWidget::class)
            ->arg('$dataProvider', new Reference(TopRedirectsDataProvider::class))
            ->arg('$backendViewFactory', new Reference(BackendViewFactory::class))
            ->arg('$options', [
                'days' => 7,
                'limit' => 10,
                'redirectType' => 'qrcode',
            ])
            ->tag('dashboard.widget', [
                'identifier' => 'redirecttracker-topQrCodesLast7Days',
                'groupNames' => 'redirecttracker',
                'title' => 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:widget.topQrCodesLast7Days.title',
                'description' => 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:widget.topQrCodesLast7Days.description',
                'iconIdentifier' => 'content-widget-list',
                'height' => 'medium',
                'width' => 'small',
            ]);

        // Widget: Top QR Codes - Last 30 Days
        $services->set('dashboard.widget.redirecttracker.topQrCodesLast30Days')
            ->class(TopRedirectsWidget::class)
            ->arg('$dataProvider', new Reference(TopRedirectsDataProvider::class))
            ->arg('$backendViewFactory', new Reference(BackendViewFactory::class))
            ->arg('$options', [
                'days' => 30,
                'limit' => 10,
                'redirectType' => 'qrcode',
            ])
            ->tag('dashboard.widget', [
                'identifier' => 'redirecttracker-topQrCodesLast30Days',
                'groupNames' => 'redirecttracker',
                'title' => 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:widget.topQrCodesLast30Days.title',
                'description' => 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:widget.topQrCodesLast30Days.description',
                'iconIdentifier' => 'content-widget-list',
                'height' => 'medium',
                'width' => 'small',
            ]);

        // Widget: Top Redirects (All) - Last 7 Days
        $services->set('dashboard.widget.redirecttracker.topRedirectsLast7Days')
            ->class(TopRedirectsWidget::class)
            ->arg('$dataProvider', new Reference(TopRedirectsDataProvider::class))
            ->arg('$backendViewFactory', new Reference(BackendViewFactory::class))
            ->arg('$options', [
                'days' => 7,
                'limit' => 10,
            ])
            ->tag('dashboard.widget', [
                'identifier' => 'redirecttracker-topRedirectsLast7Days',
                'groupNames' => 'redirecttracker',
                'title' => 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:widget.topRedirectsLast7Days.title',
                'description' => 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:widget.topRedirectsLast7Days.description',
                'iconIdentifier' => 'content-widget-list',
                'height' => 'medium',
                'width' => 'small',
            ]);

        // Widget: Top Redirects (All) - Last 30 Days
        $services->set('dashboard.widget.redirecttracker.topRedirectsLast30Days')
            ->class(TopRedirectsWidget::class)
            ->arg('$dataProvider', new Reference(TopRedirectsDataProvider::class))
            ->arg('$backendViewFactory', new Reference(BackendViewFactory::class))
            ->arg('$options', [
                'days' => 30,
                'limit' => 10,
            ])
            ->tag('dashboard.widget', [
                'identifier' => 'redirecttracker-topRedirectsLast30Days',
                'groupNames' => 'redirecttracker',
                'title' => 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:widget.topRedirectsLast30Days.title',
                'description' => 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:widget.topRedirectsLast30Days.description',
                'iconIdentifier' => 'content-widget-list',
                'height' => 'medium',
                'width' => 'small',
            ]);

        // === Hits Chart Widgets ===

        // Widget: Redirect Hits Chart - Last 7 Days
        $services->set('dashboard.widget.redirecttracker.hitsChartLast7Days')
            ->class(RedirectHitsChartWidget::class)
            ->arg('$dataProvider', new Reference(RedirectHitsChartDataProvider::class))
            ->arg('$backendViewFactory', new Reference(BackendViewFactory::class))
            ->arg('$options', [
                'days' => 7,
            ])
            ->tag('dashboard.widget', [
                'identifier' => 'redirecttracker-hitsChartLast7Days',
                'groupNames' => 'redirecttracker',
                'title' => 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:widget.hitsChartLast7Days.title',
                'description' => 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:widget.hitsChartLast7Days.description',
                'iconIdentifier' => 'content-widget-chart-bar',
                'height' => 'medium',
                'width' => 'medium',
            ]);

        // Widget: Redirect Hits Chart - Last 30 Days
        $services->set('dashboard.widget.redirecttracker.hitsChartLast30Days')
            ->class(RedirectHitsChartWidget::class)
            ->arg('$dataProvider', new Reference(RedirectHitsChartDataProvider::class))
            ->arg('$backendViewFactory', new Reference(BackendViewFactory::class))
            ->arg('$options', [
                'days' => 30,
            ])
            ->tag('dashboard.widget', [
                'identifier' => 'redirecttracker-hitsChartLast30Days',
                'groupNames' => 'redirecttracker',
                'title' => 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:widget.hitsChartLast30Days.title',
                'description' => 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:widget.hitsChartLast30Days.description',
                'iconIdentifier' => 'content-widget-chart-bar',
                'height' => 'medium',
                'width' => 'medium',
            ]);

        // === Dimension Distribution Widgets ===

        // Ensure data provider is registered
        $services->set(RedirectDimensionDataProvider::class)
            ->arg('$connectionPool', new Reference(ConnectionPool::class));

        // Widget: Device Distribution - Last 7 Days
        $services->set('dashboard.widget.redirecttracker.deviceDistributionLast7Days')
            ->class(RedirectDimensionWidget::class)
            ->arg('$dataProvider', new Reference(RedirectDimensionDataProvider::class))
            ->arg('$backendViewFactory', new Reference(BackendViewFactory::class))
            ->arg('$options', [
                'days' => 7,
                'dimension' => 'device_type',
            ])
            ->tag('dashboard.widget', [
                'identifier' => 'redirecttracker-deviceDistributionLast7Days',
                'groupNames' => 'redirecttracker',
                'title' => 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:widget.deviceDistributionLast7Days.title',
                'description' => 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:widget.deviceDistributionLast7Days.description',
                'iconIdentifier' => 'content-widget-chart-pie',
                'height' => 'medium',
                'width' => 'medium',
            ]);

        // Widget: Device Distribution - Last 30 Days
        $services->set('dashboard.widget.redirecttracker.deviceDistributionLast30Days')
            ->class(RedirectDimensionWidget::class)
            ->arg('$dataProvider', new Reference(RedirectDimensionDataProvider::class))
            ->arg('$backendViewFactory', new Reference(BackendViewFactory::class))
            ->arg('$options', [
                'days' => 30,
                'dimension' => 'device_type',
            ])
            ->tag('dashboard.widget', [
                'identifier' => 'redirecttracker-deviceDistributionLast30Days',
                'groupNames' => 'redirecttracker',
                'title' => 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:widget.deviceDistributionLast30Days.title',
                'description' => 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:widget.deviceDistributionLast30Days.description',
                'iconIdentifier' => 'content-widget-chart-pie',
                'height' => 'medium',
                'width' => 'medium',
            ]);

        // Widget: Country Distribution - Last 7 Days
        $services->set('dashboard.widget.redirecttracker.countryDistributionLast7Days')
            ->class(RedirectDimensionWidget::class)
            ->arg('$dataProvider', new Reference(RedirectDimensionDataProvider::class))
            ->arg('$backendViewFactory', new Reference(BackendViewFactory::class))
            ->arg('$options', [
                'days' => 7,
                'dimension' => 'country',
            ])
            ->tag('dashboard.widget', [
                'identifier' => 'redirecttracker-countryDistributionLast7Days',
                'groupNames' => 'redirecttracker',
                'title' => 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:widget.countryDistributionLast7Days.title',
                'description' => 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:widget.countryDistributionLast7Days.description',
                'iconIdentifier' => 'content-widget-chart-pie',
                'height' => 'medium',
                'width' => 'medium',
            ]);

        // Widget: Country Distribution - Last 30 Days
        $services->set('dashboard.widget.redirecttracker.countryDistributionLast30Days')
            ->class(RedirectDimensionWidget::class)
            ->arg('$dataProvider', new Reference(RedirectDimensionDataProvider::class))
            ->arg('$backendViewFactory', new Reference(BackendViewFactory::class))
            ->arg('$options', [
                'days' => 30,
                'dimension' => 'country',
            ])
            ->tag('dashboard.widget', [
                'identifier' => 'redirecttracker-countryDistributionLast30Days',
                'groupNames' => 'redirecttracker',
                'title' => 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:widget.countryDistributionLast30Days.title',
                'description' => 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:widget.countryDistributionLast30Days.description',
                'iconIdentifier' => 'content-widget-chart-pie',
                'height' => 'medium',
                'width' => 'medium',
            ]);

        // Widget: Referrer Distribution - Last 7 Days
        $services->set('dashboard.widget.redirecttracker.referrerDistributionLast7Days')
            ->class(RedirectDimensionWidget::class)
            ->arg('$dataProvider', new Reference(RedirectDimensionDataProvider::class))
            ->arg('$backendViewFactory', new Reference(BackendViewFactory::class))
            ->arg('$options', [
                'days' => 7,
                'dimension' => 'referrer',
            ])
            ->tag('dashboard.widget', [
                'identifier' => 'redirecttracker-referrerDistributionLast7Days',
                'groupNames' => 'redirecttracker',
                'title' => 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:widget.referrerDistributionLast7Days.title',
                'description' => 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:widget.referrerDistributionLast7Days.description',
                'iconIdentifier' => 'content-widget-chart-pie',
                'height' => 'medium',
                'width' => 'medium',
            ]);

        // Widget: Referrer Distribution - Last 30 Days
        $services->set('dashboard.widget.redirecttracker.referrerDistributionLast30Days')
            ->class(RedirectDimensionWidget::class)
            ->arg('$dataProvider', new Reference(RedirectDimensionDataProvider::class))
            ->arg('$backendViewFactory', new Reference(BackendViewFactory::class))
            ->arg('$options', [
                'days' => 30,
                'dimension' => 'referrer',
            ])
            ->tag('dashboard.widget', [
                'identifier' => 'redirecttracker-referrerDistributionLast30Days',
                'groupNames' => 'redirecttracker',
                'title' => 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:widget.referrerDistributionLast30Days.title',
                'description' => 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:widget.referrerDistributionLast30Days.description',
                'iconIdentifier' => 'content-widget-chart-pie',
                'height' => 'medium',
                'width' => 'medium',
            ]);

        // === Single Redirect Tracker Widget ===

        $services->set('dashboard.widget.redirecttracker.singleRedirectTracker')
            ->class(SingleRedirectTrackerWidget::class)
            ->arg('$backendViewFactory', new Reference(BackendViewFactory::class))
            ->arg('$connectionPool', new Reference(ConnectionPool::class))
            ->arg('$storage', new Reference(AggregatingDatabaseStorage::class))
            ->arg('$options', [
                'days' => 7,
            ])
            ->tag('dashboard.widget', [
                'identifier' => 'redirecttracker-singleRedirectTracker',
                'groupNames' => 'redirecttracker',
                'title' => 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:widget.singleRedirectTracker.title',
                'description' => 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:widget.singleRedirectTracker.description',
                'iconIdentifier' => 'content-widget-chart-bar',
                'height' => 'large',
                'width' => 'medium',
            ]);
    }
};
