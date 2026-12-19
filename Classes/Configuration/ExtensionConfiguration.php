<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\RedirectTracker\Configuration;

use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationExtensionNotConfiguredException;
use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationPathDoesNotExistException;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration as CoreExtensionConfiguration;

/**
 * Typed access to the extension configuration, with the defaults of
 * ext_conf_template.txt, so a fresh installation works without any entry
 * in the system settings.
 */
class ExtensionConfiguration
{
    /** QR codes are counted automatically, other redirects only when switched on */
    public const MODE_QRCODE = 'qrcode';
    /** Every redirect is counted unless switched off */
    public const MODE_ALL = 'all';
    /** Nothing is counted unless switched on per redirect */
    public const MODE_MANUAL = 'manual';

    public const BOT_HANDLING_EXCLUDE = 'exclude';
    public const BOT_HANDLING_CLASSIFY = 'classify';

    public const DEFAULT_RAW_RETENTION_DAYS = 8;
    public const DEFAULT_HOURLY_RETENTION_DAYS = 32;
    public const DEFAULT_DAILY_RETENTION_DAYS = 400;

    /**
     * The patterns View Tracker uses for its own bot filter. An empty
     * User-Agent header always counts as a bot.
     */
    public const DEFAULT_BOT_PATTERNS = [
        'bot', 'crawl', 'spider', 'slurp', 'mediapartners', 'fetcher',
        'lighthouse', 'headless', 'curl/', 'wget/', 'python-requests',
        'go-http-client', 'okhttp', 'preview',
    ];

    public function __construct(
        private readonly CoreExtensionConfiguration $coreConfiguration,
    ) {}

    public function getTrackingMode(): string
    {
        $value = (string)$this->get('trackingMode', self::MODE_ALL);
        return in_array($value, [self::MODE_QRCODE, self::MODE_ALL, self::MODE_MANUAL], true)
            ? $value
            : self::MODE_ALL;
    }

    public function getBotHandling(): string
    {
        $value = (string)$this->get('botHandling', self::BOT_HANDLING_EXCLUDE);
        return $value === self::BOT_HANDLING_CLASSIFY ? self::BOT_HANDLING_CLASSIFY : self::BOT_HANDLING_EXCLUDE;
    }

    /**
     * @return list<string> lowercase substrings
     */
    public function getBotPatterns(): array
    {
        $raw = (string)$this->get('botPatterns', '');
        $patterns = [];
        foreach (preg_split('/[\r\n,]+/', $raw) ?: [] as $pattern) {
            $pattern = strtolower(trim($pattern));
            if ($pattern !== '') {
                $patterns[] = $pattern;
            }
        }
        return $patterns !== [] ? $patterns : self::DEFAULT_BOT_PATTERNS;
    }

    public function getRawRetentionDays(): int
    {
        return $this->getPositiveInt('rawRetentionDays', self::DEFAULT_RAW_RETENTION_DAYS);
    }

    public function getHourlyRetentionDays(): int
    {
        return $this->getPositiveInt('hourlyRetentionDays', self::DEFAULT_HOURLY_RETENTION_DAYS);
    }

    public function getDailyRetentionDays(): int
    {
        return $this->getPositiveInt('dailyRetentionDays', self::DEFAULT_DAILY_RETENTION_DAYS);
    }

    private function getPositiveInt(string $path, int $default): int
    {
        $value = (int)$this->get($path, $default);
        return $value > 0 ? $value : $default;
    }

    private function get(string $path, mixed $default): mixed
    {
        try {
            $value = $this->coreConfiguration->get('redirect_tracker', $path);
            return $value ?? $default;
        } catch (ExtensionConfigurationExtensionNotConfiguredException | ExtensionConfigurationPathDoesNotExistException) {
            return $default;
        }
    }
}
