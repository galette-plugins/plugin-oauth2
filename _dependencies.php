<?php

/**
 * This file is part of Galette OAuth2 plugin (https://galette-plugins.github.io/plugin-oauth2/).
 * SPDX-FileCopyrightText: Copyright © 2021-2026 The Galette Team
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

/**
 * Dependencies
 *
 * @author Manuel Hervouet <manuelh78dev@ik.me>
 * @author Johan Cwiklinski <johan@x-tnd.be>
 */

use GaletteOAuth2\Tools\Config;

/** @var \Slim\Routing\RouteCollectorProxy<\DI\Container> $app */
$container = $app->getContainer();

$container->set(
    Config::class,
    static fn(): Config => Config::fromFile(OAUTH2_CONFIGPATH . '/config.yml')
);
