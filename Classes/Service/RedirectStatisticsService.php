<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\RedirectTracker\Service;

use B13\RedirectTracker\DTO\RedirectTrackingData;
use B13\RedirectTracker\Storage\RedirectStorageInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class RedirectStatisticsService
{
    public function __construct(
        #[Autowire(service: 'b13redirectTracker.storage')]
        protected readonly RedirectStorageInterface $storage,
    ) {}

    public function addHit(RedirectTrackingData $data): void
    {
        $this->storage->addHit($data);
    }

    public function getMostHitRedirects(int $limit = 10, ?string $redirectType = null, ?\DateTimeInterface $start = null, ?\DateTimeInterface $end = null): array
    {
        return $this->storage->getMostHitRedirects($limit, $redirectType, $start, $end);
    }

    public function getHitsForRedirect(int $redirectUid, ?\DateTimeInterface $start = null, ?\DateTimeInterface $end = null): int
    {
        return $this->storage->getHitsForRedirect($redirectUid, $start, $end);
    }
}
