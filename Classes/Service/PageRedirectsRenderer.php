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

use B13\RedirectTracker\Security\StatisticsAccess;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\View\BackendViewFactory;

/**
 * Renders the redirects that point to the current page for the page module.
 */
class PageRedirectsRenderer
{
    private const DAYS = 30;
    private const LIMIT = 20;

    /** @var array<int, array{content: string, total: int}> */
    private array $rendered = [];

    public function __construct(
        private readonly PageRedirectsProvider $pageRedirectsProvider,
        private readonly StatisticsAccess $statisticsAccess,
        private readonly BackendViewFactory $backendViewFactory,
    ) {}

    /**
     * Without redirects, or for users who may not see them, the content is
     * empty and the total is 0. The result is kept, as the list and the
     * number in the tab are requested separately.
     *
     * @return array{content: string, total: int}
     */
    public function render(ServerRequestInterface $request): array
    {
        $pageUid = (int)($request->getQueryParams()['id'] ?? 0);
        if ($pageUid <= 0 || !$this->statisticsAccess->isAllowed()) {
            return ['content' => '', 'total' => 0];
        }
        return $this->rendered[$pageUid] ??= $this->renderPage($pageUid, $request);
    }

    /**
     * @return array{content: string, total: int}
     */
    private function renderPage(int $pageUid, ServerRequestInterface $request): array
    {
        $redirects = $this->pageRedirectsProvider->getRedirectsToPage($pageUid, self::DAYS);
        if ($redirects === []) {
            return ['content' => '', 'total' => 0];
        }

        $total = count($redirects);
        $view = $this->backendViewFactory->create($request, ['b13/redirect-tracker']);
        $view->assignMultiple([
            'pageUid' => $pageUid,
            'redirects' => array_slice($redirects, 0, self::LIMIT),
            'total' => $total,
            'remaining' => max(0, $total - self::LIMIT),
            'hits' => array_sum(array_column($redirects, 'hits')),
            'days' => self::DAYS,
            'mayEdit' => $GLOBALS['BE_USER']->check('tables_modify', 'sys_redirect'),
        ]);
        return ['content' => $view->render('PageModule/Redirects'), 'total' => $total];
    }
}
