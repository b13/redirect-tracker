<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\RedirectTracker\Widgets;

use B13\RedirectTracker\Security\StatisticsAccess;
use B13\RedirectTracker\Widgets\Provider\TopRedirectsDataProvider;
use TYPO3\CMS\Backend\View\BackendViewFactory;
use TYPO3\CMS\Dashboard\Widgets\WidgetConfigurationInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetContext;
use TYPO3\CMS\Dashboard\Widgets\WidgetRendererInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetResult;

class TopRedirectsWidget implements WidgetRendererInterface
{
    public function __construct(
        private readonly WidgetConfigurationInterface $configuration,
        private readonly TopRedirectsDataProvider $dataProvider,
        private readonly BackendViewFactory $backendViewFactory,
        private readonly array $options = [],
        private readonly StatisticsAccess $statisticsAccess = new StatisticsAccess(),
    ) {}

    public function getSettingsDefinitions(): array
    {
        return [];
    }

    public function renderWidget(WidgetContext $context): WidgetResult
    {
        if (!$this->statisticsAccess->isAllowed()) {
            return $this->renderNoAccess();
        }
        $days = (int)($this->options['days'] ?? 30);
        $limit = (int)($this->options['limit'] ?? 10);
        $redirectType = $this->options['redirectType'] ?? null;

        $view = $this->backendViewFactory->create($context->request, ['typo3/cms-dashboard', 'b13/redirect-tracker']);
        $view->assignMultiple([
            'redirects' => $this->dataProvider->getTopRedirects($days, $limit, $redirectType),
            'options' => $this->options,
            'configuration' => $this->configuration,
            'days' => $days,
        ]);

        return new WidgetResult(
            content: $view->render('Widget/TopRedirectsWidget'),
            refreshable: true,
        );
    }

    private function renderNoAccess(): WidgetResult
    {
        $message = ($GLOBALS['LANG'] ?? null)?->sL('LLL:EXT:redirect_tracker/Resources/Private/Language/locallang_be.xlf:widget.noAccess')
            ?: 'You need read access to redirects to see these statistics.';
        return new WidgetResult(
            content: '<div class="widget-content-main"><div class="callout callout-info"><div class="callout-body">'
                . htmlspecialchars($message) . '</div></div></div>',
            refreshable: false,
        );
    }
}
