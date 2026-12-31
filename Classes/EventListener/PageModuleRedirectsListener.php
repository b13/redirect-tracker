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

use B13\RedirectTracker\Security\StatisticsAccess;
use B13\RedirectTracker\Service\PageRedirectsProvider;
use TYPO3\CMS\Backend\Controller\Event\ModifyPageLayoutContentEvent;
use TYPO3\CMS\Backend\View\BackendViewFactory;
use TYPO3\CMS\Core\Attribute\AsEventListener;

/**
 * Lists the redirects that point to the current page in the page module.
 */
#[AsEventListener(
    identifier: 'b13-redirect-tracker/page-module-redirects',
)]
final class PageModuleRedirectsListener
{
    private const DAYS = 30;
    private const LIMIT = 20;

    public function __construct(
        private readonly PageRedirectsProvider $pageRedirectsProvider,
        private readonly StatisticsAccess $statisticsAccess,
        private readonly BackendViewFactory $backendViewFactory,
    ) {}

    public function __invoke(ModifyPageLayoutContentEvent $event): void
    {
        $pageUid = (int)($event->getRequest()->getQueryParams()['id'] ?? 0);
        if ($pageUid <= 0 || !$this->statisticsAccess->isAllowed()) {
            return;
        }
        $redirects = $this->pageRedirectsProvider->getRedirectsToPage($pageUid, self::DAYS);
        if ($redirects === []) {
            return;
        }

        $view = $this->backendViewFactory->create($event->getRequest(), ['b13/redirect-tracker']);
        $view->assignMultiple([
            'pageUid' => $pageUid,
            'redirects' => array_slice($redirects, 0, self::LIMIT),
            'total' => count($redirects),
            'remaining' => max(0, count($redirects) - self::LIMIT),
            'hits' => array_sum(array_column($redirects, 'hits')),
            'days' => self::DAYS,
            'mayEdit' => $GLOBALS['BE_USER']->check('tables_modify', 'sys_redirect'),
        ]);
        $event->addHeaderContent($view->render('PageModule/Redirects'));
    }
}
