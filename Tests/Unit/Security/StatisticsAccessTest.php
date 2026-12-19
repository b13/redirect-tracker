<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "redirect_tracker" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\RedirectTracker\Tests\Unit\Security;

use B13\RedirectTracker\Security\StatisticsAccess;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class StatisticsAccessTest extends UnitTestCase
{
    /**
     * @param list<string> $permissions
     */
    private function user(bool $admin, array $permissions): BackendUserAuthentication
    {
        $user = $this->createMock(BackendUserAuthentication::class);
        $user->method('isAdmin')->willReturn($admin);
        $user->method('check')->willReturnCallback(
            static fn(string $type, string $table): bool => $table === 'sys_redirect' && in_array($type, $permissions, true)
        );
        return $user;
    }

    #[Test]
    public function adminsMaySeeStatistics(): void
    {
        self::assertTrue((new StatisticsAccess())->isAllowed($this->user(true, [])));
    }

    #[Test]
    public function readOrWriteAccessToRedirectsIsRequired(): void
    {
        $access = new StatisticsAccess();
        self::assertTrue($access->isAllowed($this->user(false, ['tables_select'])));
        self::assertTrue($access->isAllowed($this->user(false, ['tables_modify'])));
        self::assertFalse($access->isAllowed($this->user(false, [])));
    }

    #[Test]
    public function noBackendUserMeansNoAccess(): void
    {
        unset($GLOBALS['BE_USER']);
        self::assertFalse((new StatisticsAccess())->isAllowed());
    }
}
