<?php

declare(strict_types=1);

namespace App\Tests\Integration\System;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Matcher\RequestMatcherInterface;

final class SettingsRouteTest extends KernelTestCase
{
    public function testPostReachesTheSaveAction(): void
    {
        $matcher = self::getContainer()->get('router');
        self::assertInstanceOf(RequestMatcherInterface::class, $matcher);

        self::assertSame('app_admin_system_settings_save', $matcher->matchRequest(Request::create('/admin/system/settings', 'POST'))['_route']);
    }
}
