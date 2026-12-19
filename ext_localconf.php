<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

defined('TYPO3') or die;

$GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeRegistry'][1740000001] = [
    'nodeName' => 'redirectTrackerStatistics',
    'priority' => 50,
    'class' => \B13\RedirectTracker\Form\Element\RedirectStatisticsElement::class,
];
