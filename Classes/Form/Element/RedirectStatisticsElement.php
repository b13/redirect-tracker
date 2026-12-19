<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\RedirectTracker\Form\Element;

use B13\RedirectTracker\Security\StatisticsAccess;
use B13\RedirectTracker\Storage\AggregatingDatabaseStorage;
use B13\RedirectTracker\Tracking\TrackingPolicy;
use B13\RedirectTracker\Widgets\Provider\RedirectDimensionDataProvider;
use TYPO3\CMS\Backend\Form\Element\AbstractFormElement;
use TYPO3\CMS\Core\Localization\DateFormatter;
use TYPO3\CMS\Core\Localization\Locale;
use TYPO3\CMS\Core\Localization\Locales;
use TYPO3\CMS\Core\Page\JavaScriptModuleInstruction;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Hits per day and the breakdown by device, country, and referrer, shown in
 * the redirect form.
 */
class RedirectStatisticsElement extends AbstractFormElement
{
    public function __construct(
        private readonly AggregatingDatabaseStorage $storage,
        private readonly RedirectDimensionDataProvider $dimensionDataProvider,
        private readonly TrackingPolicy $trackingPolicy,
        private readonly StatisticsAccess $statisticsAccess,
    ) {}

    public function render(): array
    {
        $resultArray = $this->initializeResultArray();

        $row = $this->data['databaseRow'];
        $redirectUid = (int)($row['uid'] ?? 0);

        if ($redirectUid === 0 || !$this->statisticsAccess->isAllowed($this->getBackendUser())) {
            return $resultArray;
        }

        $trackingEnabled = $this->trackingPolicy->isTracked([
            'tx_redirecttracker_enable' => $row['tx_redirecttracker_enable'] ?? 0,
            'redirect_type' => $this->getRedirectType($row),
        ]);
        $languageService = $this->getLanguageService();
        $ll = 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:';

        if (!$trackingEnabled) {
            $hasData = $this->storage->hasAnyHits($redirectUid);
            if (!$hasData) {
                $resultArray['html'] = '<div class="formengine-field-item t3js-formengine-field-item">'
                    . '<div class="alert alert-info">'
                    . htmlspecialchars($languageService->sL($ll . 'formElement.statistics.disabled'))
                    . '</div></div>';
                return $resultArray;
            }
        }

        $locale = $this->getBackendUserLocale();
        $isQrCode = $this->getRedirectType($row) === 'qrcode';
        $periodDataSets = $this->preparePeriodDataSets($redirectUid, $locale, $isQrCode);

        if (empty($periodDataSets)) {
            $resultArray['html'] = '<div class="formengine-field-item t3js-formengine-field-item">'
                . '<div class="alert alert-info">'
                . htmlspecialchars($languageService->sL($ll . 'formElement.statistics.noData'))
                . '</div></div>';
            return $resultArray;
        }

        $html = [];
        $html[] = '<div class="formengine-field-item t3js-formengine-field-item">';
        $html[] = '<div data-extension="redirect_tracker">';
        $html[] = '<strong>' . htmlspecialchars($languageService->sL($ll . 'formElement.statistics.header')) . '</strong><br />';

        foreach ($periodDataSets as $set) {
            $html[] = '<button type="button" class="bJS_txRedirectTrackerDataSet btn btn-link btn-sm"'
                . ' data-title="' . htmlspecialchars($set['label']) . '"'
                . ' data-views="' . htmlspecialchars(json_encode($set['data'], JSON_THROW_ON_ERROR)) . '"'
                . ' data-type="bar"'
                . ' data-options="' . htmlspecialchars(json_encode(new \stdClass(), JSON_THROW_ON_ERROR)) . '"'
                . ' data-dimensions="' . htmlspecialchars(json_encode($set['dimensions'], JSON_THROW_ON_ERROR)) . '"'
                . '>' . htmlspecialchars($set['label']) . '</button>';
        }

        $html[] = '<div id="bJS_txRedirectTrackerChart"></div>';
        $html[] = '<div id="bJS_txRedirectTrackerDimensionCharts" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5em; margin-top: 1.5em;"></div>';
        $html[] = '</div>';
        $html[] = '</div>';

        $resultArray['html'] = implode("\n", $html);
        $resultArray['javaScriptModules'][] = JavaScriptModuleInstruction::create(
            '@b13/redirect-tracker/redirect-statistics.js'
        );

        return $resultArray;
    }

    private function preparePeriodDataSets(int $redirectUid, Locale $locale, bool $isQrCode): array
    {
        $languageService = $this->getLanguageService();
        $ll = 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:';
        $dataSets = [];

        $periods = [
            7 => $languageService->sL($ll . 'formElement.statistics.last7days'),
            30 => $languageService->sL($ll . 'formElement.statistics.last30days'),
        ];

        foreach ($periods as $days => $label) {
            $barData = $this->getDailyChartData($redirectUid, $days, $locale);
            if (!$this->hasValues($barData)) {
                continue;
            }

            $dimensions = $this->getDimensionData($redirectUid, $days, $isQrCode);

            $dataSets[] = [
                'label' => $label,
                'data' => $barData,
                'dimensions' => $dimensions,
            ];
        }

        return $dataSets;
    }

    private function getDimensionData(int $redirectUid, int $days, bool $isQrCode): array
    {
        $languageService = $this->getLanguageService();
        $ll = 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:';
        $dimensions = [];

        $candidates = [
            'device_type' => $languageService->sL($ll . 'formElement.statistics.deviceTypes'),
            'country' => $languageService->sL($ll . 'formElement.statistics.countries'),
        ];

        if (!$isQrCode) {
            $candidates['referrer'] = $languageService->sL($ll . 'formElement.statistics.referrers');
        }

        foreach ($candidates as $dimension => $label) {
            $chartJsData = $this->dimensionDataProvider->getChartData($dimension, $days, $redirectUid);
            $data = [
                'labels' => $chartJsData['labels'],
                'datasets' => [
                    ['values' => $chartJsData['datasets'][0]['data'] ?? []],
                ],
            ];
            if ($this->hasValues($data)) {
                $dimensions[] = [
                    'label' => $label,
                    'data' => $data,
                ];
            }
        }

        return $dimensions;
    }

    private function getDailyChartData(int $redirectUid, int $days, Locale $locale): array
    {
        $labels = [];
        $values = [];
        $dateFormatter = new DateFormatter();

        $date = new \DateTimeImmutable('today 00:00');
        $period = new \DatePeriod(
            $date->modify('-' . $days . ' days'),
            new \DateInterval('P1D'),
            $date,
            \DatePeriod::EXCLUDE_START_DATE | \DatePeriod::INCLUDE_END_DATE
        );

        $boundaries = [];
        $lastDate = null;
        foreach ($period as $periodDate) {
            if ($days <= 7) {
                $labels[] = $dateFormatter->format($periodDate, 'E', $locale);
            } else {
                $labels[] = $dateFormatter->format($periodDate, 'd', $locale);
            }
            $boundaries[] = $periodDate->getTimestamp();
            $lastDate = $periodDate;
        }
        if ($lastDate !== null) {
            $boundaries[] = $lastDate->modify('+1 day')->getTimestamp();
        }

        // One query per table for all days of the period
        foreach ($this->storage->countHitsByTypePerPeriod($boundaries, $redirectUid) as $hitsByType) {
            $values[] = $hitsByType['qrcode'] + $hitsByType['default'];
        }

        return [
            'labels' => $labels,
            'datasets' => [
                ['values' => $values],
            ],
        ];
    }

    private function hasValues(array $chartData): bool
    {
        foreach ($chartData['datasets'] as $dataset) {
            foreach ($dataset['values'] as $value) {
                if ($value > 0) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function getRedirectType(array $row): string
    {
        $type = $row['redirect_type'] ?? 'default';
        if (is_array($type)) {
            $type = reset($type);
        }
        return (string)$type;
    }

    private function getBackendUserLocale(): Locale
    {
        $user = $this->getBackendUser();
        if ($user->user['lang'] ?? false) {
            return GeneralUtility::makeInstance(Locales::class)->createLocale($user->user['lang']);
        }
        return new Locale();
    }
}
