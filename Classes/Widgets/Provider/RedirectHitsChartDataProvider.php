<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\RedirectTracker\Widgets\Provider;

use B13\RedirectTracker\Storage\AggregatingDatabaseStorage;
use TYPO3\CMS\Core\Localization\DateFormatter;
use TYPO3\CMS\Core\Localization\Locale;
use TYPO3\CMS\Core\Localization\Locales;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Dashboard\WidgetApi;

class RedirectHitsChartDataProvider
{
    private Locale $locale;

    public function __construct(
        protected readonly AggregatingDatabaseStorage $storage,
    ) {
        $user = $GLOBALS['BE_USER'];
        if ($user->user['lang'] ?? false) {
            $this->locale = GeneralUtility::makeInstance(Locales::class)->createLocale($user->user['lang']);
        } else {
            $this->locale = new Locale();
        }
    }

    public function getChartData(int $days = 30): array
    {
        $labels = [];
        $dateFormatter = new DateFormatter();

        $date = new \DateTimeImmutable('today 00:00');
        $period = new \DatePeriod(
            $date->modify('-' . $days . ' days'),
            new \DateInterval('P1D'),
            $date,
            \DatePeriod::EXCLUDE_START_DATE | \DatePeriod::INCLUDE_END_DATE
        );

        $languageService = $GLOBALS['LANG'] ?? null;
        $ll = 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:widget.hitsChart.dataset.';
        $dataByType = [
            'qrcode' => ['label' => $languageService?->sL($ll . 'qrcode') ?: 'QR codes', 'data' => []],
            'default' => ['label' => $languageService?->sL($ll . 'default') ?: 'Other redirects', 'data' => []],
        ];

        $boundaries = [];
        $lastDate = null;
        foreach ($period as $periodDate) {
            if ($days <= 7) {
                $labels[] = $dateFormatter->format($periodDate, 'E', $this->locale);
            } elseif ($days <= 31) {
                $labels[] = $dateFormatter->format($periodDate, 'd', $this->locale);
            } else {
                $labels[] = $dateFormatter->format($periodDate, 'd M', $this->locale);
            }
            $boundaries[] = $periodDate->getTimestamp();
            $lastDate = $periodDate;
        }
        if ($lastDate !== null) {
            $boundaries[] = $lastDate->modify('+1 day')->getTimestamp();
        }

        foreach ($this->storage->countHitsByTypePerPeriod($boundaries) as $hitsByType) {
            foreach (array_keys($dataByType) as $type) {
                $dataByType[$type]['data'][] = $hitsByType[$type];
            }
        }

        $colors = WidgetApi::getDefaultChartColors();
        $datasets = [];
        $colorIndex = 0;

        foreach ($dataByType as $type => $typeData) {
            if (array_sum($typeData['data']) > 0) {
                $datasets[] = [
                    'label' => $typeData['label'],
                    'backgroundColor' => $colors[$colorIndex % count($colors)],
                    'data' => $typeData['data'],
                ];
                $colorIndex++;
            }
        }

        if ($datasets === []) {
            $datasets[] = [
                'backgroundColor' => $colors[0],
                'data' => array_fill(0, count($labels), 0),
            ];
        }

        return [
            'labels' => $labels,
            'datasets' => $datasets,
        ];
    }

}
