<?php

/**
 * This file is part of Galette OAuth2 plugin (https://galette-plugins.github.io/plugin-oauth2/).
 * SPDX-FileCopyrightText: Copyright © 2021-2026 The Galette Team
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GaletteOAuth2\Tools\tests\units;

use Analog\Analog;
use Galette\Tests\GaletteTestCase;

use function Safe\file_put_contents;
use function Safe\tempnam;
use function Safe\unlink;

/**
 * Config tests
 *
 * @author Johan Cwiklinski <johan@x-tnd.be>
 */
class Config extends GaletteTestCase
{
    protected int $seed = 20260926204500;
    protected bool $load_plugins = true;

    /**
     * Test which applications get their data as before
     */
    public function testHasLegacyData(): void
    {
        $config = \GaletteOAuth2\Tools\Config::fromFile(OAUTH2_CONFIGPATH . '/config.yml');
        $this->assertTrue($config->hasLegacyData('galette_flarum'));
        $this->assertFalse($config->hasLegacyData('galette_nc'));
        $this->assertFalse($config->hasLegacyData('unknown'));
        $this->assertFalse((new \GaletteOAuth2\Tools\Config(['galette_empty' => null]))->hasLegacyData('galette_empty'));
    }

    /**
     * Version 3 did not require a boolean
     */
    public function testLegacyDataValues(): void
    {
        foreach ([[1, true], ['yes', true], ['true', true], [0, false], ['', false], [null, false]] as [$value, $expected]) {
            $config = new \GaletteOAuth2\Tools\Config(['galette_app' => ['legacy_data' => $value]]);
            $this->assertSame($expected, $config->hasLegacyData('galette_app'));
        }
    }

    /**
     * The file may be gone: applications are stored in Galette
     */
    public function testWithoutFile(): void
    {
        $config = \GaletteOAuth2\Tools\Config::fromFile(OAUTH2_CONFIGPATH . '/missing.yml');
        $this->assertFalse($config->hasLegacyData('galette_flarum'));
        $this->expectNoLogEntry();
    }

    /**
     * What is wrong in a file is logged without its content
     */
    public function testInvalidFile(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'oauth2');
        file_put_contents($file, "galette_app:\n    password: 'unclosed-secret\n");
        try {
            $config = \GaletteOAuth2\Tools\Config::fromFile($file);
        } finally {
            unlink($file);
        }
        $this->assertFalse($config->hasLegacyData('galette_app'));
        $this->expectLogEntry(Analog::ERROR, 'OAuth2: unable to read configuration file');
    }
}
