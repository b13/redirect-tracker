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

use B13\RedirectTracker\Service\PageRedirectsRenderer;
use TYPO3\CMS\Backend\Controller\Event\ModifyPageLayoutContentEvent;
use TYPO3\CMS\Core\Attribute\AsEventListener;

/**
 * Lists the redirects that point to the current page in the page module.
 */
#[AsEventListener(
    identifier: 'b13-redirect-tracker/page-module-redirects',
)]
final class PageModuleRedirectsListener
{
    public function __construct(
        private readonly PageRedirectsRenderer $renderer,
    ) {}

    public function __invoke(ModifyPageLayoutContentEvent $event): void
    {
        ['content' => $content] = $this->renderer->render($event->getRequest());
        if ($content !== '') {
            $event->addHeaderContent($content);
        }
    }
}
