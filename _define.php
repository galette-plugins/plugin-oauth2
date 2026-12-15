<?php

/**
 * This file is part of Galette OAuth2 plugin (https://galette-plugins.github.io/plugin-oauth2/).
 * SPDX-FileCopyrightText: Copyright © 2021-2026 The Galette Team
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

use Galette\Core\Plugins\PluginDefinition;

/**
 * Definitions
 *
 * @author Manuel Hervouet <manuelh78dev@ik.me>
 * @author Johan Cwiklinski <johan@x-tnd.be>
 */

return new PluginDefinition(
    name: 'Galette OAuth2',                        //Name
    desc: 'OAuth 2.0 integration',                 //Short description
    author: 'Manuel Hervouet, , Johan Cwiklinski', //Author
    version: '3.1.1',                              //Version
    compver: '1.4.0',                              //Galette compatible version
    route: 'oauth2',                               //routing name and translation domain
    date: '2026-10-15',                            //Release date
    acls: [                                        //Permissions needed
        'oauth2_authorize' => 'member'
    ],
    csrf_exclusions: [
        '/oauth2_(token|user)/',
    ],
);
