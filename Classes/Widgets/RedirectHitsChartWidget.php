<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\RedirectTracker\Widgets;

use B13\RedirectTracker\Security\StatisticsAccess;
use B13\RedirectTracker\Widgets\Provider\RedirectHitsChartDataProvider;
use TYPO3\CMS\Backend\View\BackendViewFactory;
use TYPO3\CMS\Core\Page\JavaScriptModuleInstruction;
use TYPO3\CMS\Dashboard\Widgets\AdditionalCssInterface;
use TYPO3\CMS\Dashboard\Widgets\EventDataInterface;
use TYPO3\CMS\Dashboard\Widgets\JavaScriptInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetConfigurationInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetContext;
use TYPO3\CMS\Dashboard\Widgets\WidgetRendererInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetResult;

class RedirectHitsChartWidget implements WidgetRendererInterface, EventDataInterface, AdditionalCssInterface, JavaScriptInterface
{
    public function __construct(
        private readonly WidgetConfigurationInterface $configuration,
        private readonly RedirectHitsChartDataProvider $dataProvider,
        private readonly BackendViewFactory $backendViewFactory,
        private readonly array $options = [],
        private readonly StatisticsAccess $statisticsAccess = new StatisticsAccess(),
    ) {}

    public function getSettingsDefinitions(): array
    {
        return [];
    }

    public function renderWidget(WidgetContext $context): WidgetResult
    {
        if (!$this->statisticsAccess->isAllowed()) {
            return $this->renderNoAccess();
        }
        $view = $this->backendViewFactory->create($context->request, ['typo3/cms-dashboard', 'b13/redirect-tracker']);
        $view->assignMultiple([
            'options' => $this->options,
            'configuration' => $this->configuration,
        ]);

        return new WidgetResult(
            content: $view->render('Widget/RedirectHitsChartWidget'),
            refreshable: true,
        );
    }

    public function getEventData(): array
    {
        if (!$this->statisticsAccess->isAllowed()) {
            return ['graphConfig' => ['type' => 'bar', 'options' => ['maintainAspectRatio' => false], 'data' => ['labels' => [], 'datasets' => []]]];
        }
        $days = (int)($this->options['days'] ?? 30);

        return [
            'graphConfig' => [
                'type' => 'bar',
                'options' => [
                    'maintainAspectRatio' => false,
                    'plugins' => [
                        'legend' => [
                            'display' => true,
                            'position' => 'bottom',
                        ],
                        'tooltip' => [
                            'boxPadding' => 5,
                        ],
                    ],
                    'scales' => [
                        'y' => [
                            'stacked' => true,
                            'ticks' => [
                                'beginAtZero' => true,
                            ],
                        ],
                        'x' => [
                            'stacked' => true,
                            'ticks' => [
                                'maxTicksLimit' => 15,
                            ],
                        ],
                    ],
                ],
                'data' => $this->dataProvider->getChartData($days),
            ],
        ];
    }

    public function getCssFiles(): array
    {
        return [];
    }

    public function getJavaScriptModuleInstructions(): array
    {
        return [
            JavaScriptModuleInstruction::create('@typo3/dashboard/contrib/chartjs.js'),
            JavaScriptModuleInstruction::create('@typo3/dashboard/chart-initializer.js'),
        ];
    }

    private function renderNoAccess(): WidgetResult
    {
        $message = ($GLOBALS['LANG'] ?? null)?->sL('LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:widget.noAccess')
            ?: 'You need read access to redirects to see these statistics.';
        return new WidgetResult(
            content: '<div class="widget-content-main"><div class="callout callout-info"><div class="callout-body">'
                . htmlspecialchars($message) . '</div></div></div>',
            refreshable: false,
        );
    }
}
