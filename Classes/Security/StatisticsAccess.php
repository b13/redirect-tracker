<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\RedirectTracker\Security;

use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;

/**
 * Statistics reveal source paths, targets, and traffic of redirects, so
 * they are shown only to backend users who may read redirect records.
 */
class StatisticsAccess
{
    public function isAllowed(?BackendUserAuthentication $backendUser = null): bool
    {
        $backendUser ??= $GLOBALS['BE_USER'] ?? null;
        if (!$backendUser instanceof BackendUserAuthentication) {
            return false;
        }
        return $backendUser->isAdmin()
            || $backendUser->check('tables_select', 'sys_redirect')
            || $backendUser->check('tables_modify', 'sys_redirect');
    }
}
