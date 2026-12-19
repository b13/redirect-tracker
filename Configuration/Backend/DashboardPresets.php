<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

return [
    'redirecttracker' => [
        'title' => 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:dashboard.preset.title',
        'description' => 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:dashboard.preset.description',
        'iconIdentifier' => 'content-dashboard',
        'defaultWidgets' => [
            'redirecttracker-topQrCodesLast7Days',
            'redirecttracker-hitsChartLast7Days',
            'redirecttracker-deviceDistributionLast30Days',
            'redirecttracker-referrerDistributionLast30Days',
            'redirecttracker-countryDistributionLast30Days',
            'redirecttracker-topRedirectsLast30Days',
        ],
        'showInWizard' => true,
    ],
];
