<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\RedirectTracker\Tracking;

use B13\RedirectTracker\Configuration\ExtensionConfiguration;

/**
 * Decides whether hits on a redirect are counted.
 *
 * Each redirect carries a setting in tx_redirecttracker_enable: automatic
 * (0), always (1), or never (2). Automatic follows the tracking mode of the
 * extension configuration: all redirects (default), QR codes only, or none.
 */
class TrackingPolicy
{
    public const SETTING_AUTOMATIC = 0;
    public const SETTING_ALWAYS = 1;
    public const SETTING_NEVER = 2;

    public function __construct(
        private readonly ExtensionConfiguration $configuration,
    ) {}

    /**
     * @param array<string, mixed> $redirect A sys_redirect row
     */
    public function isTracked(array $redirect): bool
    {
        $setting = self::normalizeSetting($redirect['tx_redirecttracker_enable'] ?? self::SETTING_AUTOMATIC);
        if ($setting === self::SETTING_ALWAYS) {
            return true;
        }
        if ($setting === self::SETTING_NEVER) {
            return false;
        }
        return match ($this->configuration->getTrackingMode()) {
            ExtensionConfiguration::MODE_ALL => true,
            ExtensionConfiguration::MODE_MANUAL => false,
            default => ($redirect['redirect_type'] ?? '') === 'qrcode',
        };
    }

    /**
     * Accepts the database value as well as the FormEngine value, which
     * arrives as a list of selected items.
     */
    public static function normalizeSetting(mixed $value): int
    {
        if (is_array($value)) {
            $value = reset($value);
        }
        $value = (int)$value;
        return in_array($value, [self::SETTING_ALWAYS, self::SETTING_NEVER], true) ? $value : self::SETTING_AUTOMATIC;
    }
}
