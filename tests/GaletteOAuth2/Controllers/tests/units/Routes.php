<?php

/**
 * This file is part of Galette OAuth2 plugin (https://galette-plugins.github.io/plugin-oauth2/).
 * SPDX-FileCopyrightText: Copyright © 2021-2026 The Galette Team
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GaletteOAuth2\Controllers\tests\units;

use Galette\Tests\GaletteRoutingTestCase;

/**
 * Routes tests
 *
 * @author Johan Cwiklinski <johan@x-tnd.be>
 */
class Routes extends GaletteRoutingTestCase
{
    protected int $seed = 20261215224512;
    protected bool $load_plugins = true;

    /**
     * Addresses applications have been configured with must not change
     */
    public function testAddresses(): void
    {
        $routes = [];
        foreach ($this->app->getRouteCollector()->getRoutes() as $route) {
            $routes[(string)$route->getName()] = [$route->getPattern(), $route->getMethods()];
        }

        foreach (
            [
                'oauth2_authorize' => ['/plugins/oauth2/authorize', ['GET']],
                'oauth2_token' => ['/plugins/oauth2/access_token', ['POST']],
                'oauth2_user' => ['/plugins/oauth2/user', ['GET']],
                'oauth2_logout' => ['/plugins/oauth2/logout', ['GET', 'POST']]
            ] as $name => $expected
        ) {
            $this->assertSame($expected, $routes[$name] ?? null);
        }
    }
}
