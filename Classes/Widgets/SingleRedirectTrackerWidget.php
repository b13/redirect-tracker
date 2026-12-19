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
use B13\RedirectTracker\Storage\AggregatingDatabaseStorage;
use TYPO3\CMS\Backend\View\BackendViewFactory;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Localization\DateFormatter;
use TYPO3\CMS\Core\Localization\Locale;
use TYPO3\CMS\Core\Localization\Locales;
use TYPO3\CMS\Core\Page\JavaScriptModuleInstruction;
use TYPO3\CMS\Core\Settings\SettingDefinition;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Dashboard\WidgetApi;
use TYPO3\CMS\Dashboard\Widgets\AdditionalCssInterface;
use TYPO3\CMS\Dashboard\Widgets\EventDataInterface;
use TYPO3\CMS\Dashboard\Widgets\JavaScriptInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetConfigurationInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetContext;
use TYPO3\CMS\Dashboard\Widgets\WidgetRendererInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetResult;

class SingleRedirectTrackerWidget implements WidgetRendererInterface, EventDataInterface, AdditionalCssInterface, JavaScriptInterface
{
    private ?WidgetContext $context = null;
    private Locale $locale;

    public function __construct(
        private readonly WidgetConfigurationInterface $configuration,
        private readonly BackendViewFactory $backendViewFactory,
        private readonly ConnectionPool $connectionPool,
        private readonly AggregatingDatabaseStorage $storage,
        private readonly array $options = [],
        private readonly StatisticsAccess $statisticsAccess = new StatisticsAccess(),
    ) {
        $user = $GLOBALS['BE_USER'];
        if ($user->user['lang'] ?? false) {
            $this->locale = GeneralUtility::makeInstance(Locales::class)->createLocale($user->user['lang']);
        } else {
            $this->locale = new Locale();
        }
    }

    public function getSettingsDefinitions(): array
    {
        return [
            new SettingDefinition(
                key: 'redirectUid',
                type: 'string',
                default: $this->options['redirectUid'] ?? '',
                label: 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:widget.singleRedirectTracker.setting.redirectUid.label',
                description: 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:widget.singleRedirectTracker.setting.redirectUid.description',
            ),
        ];
    }

    public function renderWidget(WidgetContext $context): WidgetResult
    {
        if (!$this->statisticsAccess->isAllowed()) {
            return $this->renderNoAccess();
        }
        $this->context = $context;
        $days = (int)($this->options['days'] ?? 7);

        $redirectUid = $this->getSelectedRedirectUid($context);
        $redirectInfo = $redirectUid > 0 ? $this->getRedirectInfo($redirectUid) : null;

        $view = $this->backendViewFactory->create($context->request, ['typo3/cms-dashboard', 'b13/redirect-tracker']);
        $view->assignMultiple([
            'redirectInfo' => $redirectInfo,
            'days' => $days,
            'options' => $this->options,
            'configuration' => $this->configuration,
        ]);

        return new WidgetResult(
            content: $view->render('Widget/SingleRedirectTrackerWidget'),
            refreshable: true,
        );
    }

    public function getEventData(): array
    {
        if (!$this->statisticsAccess->isAllowed()) {
            return ['graphConfig' => ['type' => 'bar', 'options' => ['maintainAspectRatio' => false], 'data' => ['labels' => [], 'datasets' => []]]];
        }
        $days = (int)($this->options['days'] ?? 7);
        $redirectUid = $this->getSelectedRedirectUid($this->context);

        if ($redirectUid <= 0) {
            return [
                'graphConfig' => [
                    'type' => 'bar',
                    'options' => ['maintainAspectRatio' => false],
                    'data' => ['labels' => [], 'datasets' => []],
                ],
            ];
        }

        return [
            'graphConfig' => [
                'type' => 'bar',
                'options' => [
                    'maintainAspectRatio' => false,
                    'plugins' => [
                        'legend' => ['display' => false],
                        'tooltip' => ['boxPadding' => 5],
                    ],
                    'scales' => [
                        'y' => ['ticks' => ['beginAtZero' => true]],
                        'x' => ['ticks' => ['maxTicksLimit' => 15]],
                    ],
                ],
                'data' => $this->getChartData($redirectUid, $days),
            ],
        ];
    }

    protected function getChartData(int $redirectUid, int $days): array
    {
        $labels = [];
        $data = [];
        $dateFormatter = new DateFormatter();
        $colors = WidgetApi::getDefaultChartColors();

        $date = new \DateTimeImmutable('today 00:00');
        $period = new \DatePeriod(
            $date->modify('-' . $days . ' days'),
            new \DateInterval('P1D'),
            $date,
            \DatePeriod::EXCLUDE_START_DATE | \DatePeriod::INCLUDE_END_DATE
        );

        foreach ($period as $periodDate) {
            if ($days <= 7) {
                $labels[] = $dateFormatter->format($periodDate, 'E', $this->locale);
            } elseif ($days <= 31) {
                $labels[] = $dateFormatter->format($periodDate, 'd', $this->locale);
            } else {
                $labels[] = $dateFormatter->format($periodDate, 'd M', $this->locale);
            }

            $start = $periodDate;
            $end = $periodDate->modify('+1 day');
            $data[] = $this->storage->countHits($redirectUid, null, $start->getTimestamp(), $end->getTimestamp());
        }

        return [
            'labels' => $labels,
            'datasets' => [
                [
                    'backgroundColor' => $colors[0],
                    'data' => $data,
                ],
            ],
        ];
    }

    protected function getSelectedRedirectUid(?WidgetContext $context): int
    {
        $uidString = '';
        if ($context !== null && $context->settings->has('redirectUid')) {
            $uidString = (string)$context->settings->get('redirectUid');
        }
        if (empty($uidString)) {
            $uidString = $this->options['redirectUid'] ?? '';
        }
        return (int)$uidString;
    }

    protected function getRedirectInfo(int $redirectUid): ?array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('sys_redirect');
        $queryBuilder->getRestrictions()->removeAll();

        $record = $queryBuilder
            ->select('uid', 'source_host', 'source_path', 'target', 'redirect_type')
            ->from('sys_redirect')
            ->where($queryBuilder->expr()->eq('uid', $redirectUid))
            ->executeQuery()
            ->fetchAssociative();

        return $record ?: null;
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
