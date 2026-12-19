<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\RedirectTracker\DTO;

class RedirectTrackingData
{
    public string $language = '';
    public string $browser = '';
    public string $os = '';
    public string $deviceType = '';
    public string $country = '';
    public string $referrer = '';

    public function __construct(
        public readonly int $redirectUid,
        public readonly string $redirectType = 'default',
        public readonly string $sourceHost = '*',
        public readonly string $sourcePath = '',
        public readonly string $targetUrl = '',
        public readonly int $statusCode = 307,
    ) {}
}
