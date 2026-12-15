<?php

/**
 * This file is part of Galette OAuth2 plugin (https://galette-plugins.github.io/plugin-oauth2/).
 * SPDX-FileCopyrightText: Copyright © 2021-2026 The Galette Team
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

/**
 * Routes
 *
 * Routes are declared with attributes on controllers; this file loads the
 * plugin dependencies, and declares the tests only callback.
 *
 * @author Manuel Hervouet <manuelh78dev@ik.me>
 * @author Johan Cwiklinski <johan@x-tnd.be>
 */

/**
 * @var \Slim\Routing\RouteCollectorProxy<\DI\Container> $app
 */

//Include specific classes (league/oauth2_server and tools)
require_once __DIR__ . '/vendor/autoload.php';

require __DIR__ . '/_dependencies.php';

// Test callback route for E2E tests (only in test environment)
if (getenv('GALETTE_TESTS') !== false || defined('GALETTE_TESTS')) {
    $app->get(
        '/test-callback',
        function ($request, $response) {
            $params = $request->getQueryParams();
            $html = '<!DOCTYPE html><html lang="en"><body><h1>OAuth2 Test Callback</h1>';
            $html .= '<pre>' . htmlspecialchars(print_r($params, return: true)) . '</pre>';
            $html .= '</body></html>';
            $response->getBody()->write($html);
            return $response->withHeader('Content-Type', 'text/html');
        }
    )->setName(OAUTH2_PREFIX . '_test_callback');
}
