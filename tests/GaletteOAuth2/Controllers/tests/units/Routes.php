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
 * Plugin routes tests
 *
 * @author Johan Cwiklinski <johan@x-tnd.be>
 */
class Routes extends GaletteRoutingTestCase
{
    protected int $seed = 20261215224512;
    protected bool $load_plugins = true;

    /**
     * Routes are read from controllers attributes
     */
    public function testRoutesFromAttributes(): void
    {
        $routes = [];
        foreach ($this->app->getRouteCollector()->getRoutes() as $route) {
            if (str_starts_with($route->getPattern(), '/plugins/oauth2/')) {
                $routes[(string)$route->getName()] = $route;
            }
        }

        foreach (
            [
                'oauth2_login',
                'oauth2_doLogin',
                'oauth2_twoFactor',
                'oauth2_doTwoFactor',
                'oauth2_logout',
                'oauth2_error',
                'oauth2_authorize',
                'oauth2_doAuthorize',
                'oauth2_token',
                'oauth2_user',
            ] as $name
        ) {
            $this->assertArrayHasKey($name, $routes);
        }
        $this->assertSame(['GET', 'POST'], $routes['oauth2_logout']->getMethods());
    }
}
