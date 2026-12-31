<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\RedirectTracker\EventListener;

use B13\PageInfoTabs\Event\CollectPageInfoSectionsEvent;
use B13\PageInfoTabs\Model\Section;
use B13\RedirectTracker\Service\PageRedirectsRenderer;
use TYPO3\CMS\Core\Attribute\AsEventListener;

/**
 * Shows the number of redirects in the tab, if EXT:page_info_tabs is
 * installed. Without it, the event is never dispatched.
 */
#[AsEventListener(
    identifier: 'b13-redirect-tracker/page-info-tab',
    event: CollectPageInfoSectionsEvent::class,
)]
final class PageInfoTabListener
{
    public function __construct(
        private readonly PageRedirectsRenderer $renderer,
    ) {}

    public function __invoke(CollectPageInfoSectionsEvent $event): void
    {
        ['content' => $content, 'total' => $total] = $this->renderer->render($event->getRequest());
        if ($content !== '') {
            $event->addSection(new Section(
                identifier: 'redirect_tracker',
                label: 'Redirect Tracker (' . $total . ')',
                content: $content,
            ));
        }
    }
}
