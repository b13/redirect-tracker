<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

use B13\RedirectTracker\Tracking\TrackingPolicy;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die;

$ll = 'LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:';

// Automatic follows the tracking mode of the extension configuration (all
// redirects by default), Always and Never override it for this redirect.
$GLOBALS['TCA']['sys_redirect']['columns']['tx_redirecttracker_enable'] = [
    'label' => $ll . 'sys_redirect.tx_redirecttracker_enable',
    'description' => $ll . 'sys_redirect.tx_redirecttracker_enable.description',
    'config' => [
        'type' => 'select',
        'renderType' => 'selectSingle',
        'items' => [
            ['label' => $ll . 'sys_redirect.tx_redirecttracker_enable.automatic', 'value' => TrackingPolicy::SETTING_AUTOMATIC],
            ['label' => $ll . 'sys_redirect.tx_redirecttracker_enable.always', 'value' => TrackingPolicy::SETTING_ALWAYS],
            ['label' => $ll . 'sys_redirect.tx_redirecttracker_enable.never', 'value' => TrackingPolicy::SETTING_NEVER],
        ],
        'default' => TrackingPolicy::SETTING_AUTOMATIC,
    ],
];

$GLOBALS['TCA']['sys_redirect']['columns']['tx_redirecttracker_statistics'] = [
    'config' => [
        'type' => 'none',
        'renderType' => 'redirectTrackerStatistics',
    ],
];

ExtensionManagementUtility::addToAllTCAtypes(
    'sys_redirect',
    'tx_redirecttracker_enable, tx_redirecttracker_statistics',
    '',
    'after:disable_hitcount'
);
