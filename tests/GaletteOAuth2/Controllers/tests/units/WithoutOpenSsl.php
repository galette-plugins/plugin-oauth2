<?php

/**
 * This file is part of Galette OAuth2 plugin (https://galette-plugins.github.io/plugin-oauth2/).
 * SPDX-FileCopyrightText: Copyright © 2021-2026 The Galette Team
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GaletteOAuth2\Controllers\tests\units;

use Analog\Analog;
use Galette\Core\PhpExtensions;
use Galette\OAuth\ServerFactory;
use Galette\Tests\GaletteRoutingTestCase;

/**
 * Members cannot sign in on other sites without the PHP extension Galette needs for that
 *
 * @author Johan Cwiklinski <johan@x-tnd.be>
 */
class WithoutOpenSsl extends GaletteRoutingTestCase
{
    protected int $seed = 20261222101500;
    protected bool $load_plugins = true;

    /**
     * Set up tests: routes of Galette are declared while the application is built
     */
    public function setUp(): void
    {
        PhpExtensions::pretendMissing(ServerFactory::EXTENSION);
        parent::setUp();
        //always set by web servers, failures are counted by address
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
    }

    /**
     * Tear down tests
     */
    public function tearDown(): void
    {
        unset($_SERVER['REMOTE_ADDR']);
        PhpExtensions::pretendMissing();
        parent::tearDown();
    }

    /**
     * Members are told what is wrong
     */
    public function testPages(): void
    {
        foreach (['oauth2_authorize', 'oauth2_logout'] as $route) {
            $response = $this->app->handle($this->createRequest(route_name: $route));
            $this->assertSame(503, $response->getStatusCode(), $route);
            $this->assertStringContainsString('PHP extension must be installed', (string)$response->getBody());
            $this->expectLogEntry(Analog::WARNING, 'OAuth2: the "openssl" PHP extension is missing');
        }
    }

    /**
     * Applications do not get anything
     */
    public function testApplications(): void
    {
        $request = $this->createRequest(
            route_name: 'oauth2_token',
            method: 'POST',
            content_type: 'application/x-www-form-urlencoded'
        );
        $response = $this->app->handle($request->withParsedBody(['grant_type' => 'authorization_code']));
        $this->assertSame(403, $response->getStatusCode(), (string)$response->getBody());

        $request = $this->createRequest(route_name: 'oauth2_user');
        $response = $this->app->handle($request->withHeader('Authorization', 'Bearer any'));
        $this->assertSame(401, $response->getStatusCode());
    }
}
