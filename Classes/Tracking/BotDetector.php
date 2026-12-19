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
 * Recognizes bots by substrings of the User-Agent header.
 *
 * This is the first, cheap filter. With View Tracker Pro installed, its
 * device detection runs afterwards and skips the bots this list misses.
 */
class BotDetector
{
    public function __construct(
        private readonly ExtensionConfiguration $configuration,
    ) {}

    public function isBot(string $userAgent): bool
    {
        $userAgent = strtolower(trim($userAgent));
        if ($userAgent === '') {
            return true;
        }
        foreach ($this->configuration->getBotPatterns() as $pattern) {
            if (str_contains($userAgent, $pattern)) {
                return true;
            }
        }
        return false;
    }
}
