<?php

/**
 * This file is part of Galette OAuth2 plugin (https://galette-plugins.github.io/plugin-oauth2/).
 * SPDX-FileCopyrightText: Copyright © 2021-2026 The Galette Team
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

/**
 * Router file to be launched by php -S
 *
 * @author Johan Cwiklinski <johan@x-tnd.be>
 */

$db = 'mysql';
$dbenv = getenv('DB');
if (
    $dbenv === 'pgsql'
    || str_starts_with($dbenv, 'postgres')
) {
    $db = 'pgsql';
}

$basepath = __DIR__ . '/../../../../tests/';
define('GALETTE_CONFIG_PATH', $basepath . 'config/' . $db . '/');
define('OAUTH2_CONFIGPATH', __DIR__ . '/config');
return false;
