<?php

/**
 * This file is part of Galette OAuth2 plugin (https://galette-plugins.github.io/plugin-oauth2/).
 * SPDX-FileCopyrightText: Copyright © 2021-2026 The Galette Team
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GaletteOAuth2\Tools;

use Analog\Analog;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * What is still read from the configuration file, once applications have been imported in Galette
 *
 * @author Manuel Hervouet <manuelh78dev@ik.me>
 * @author Johan Cwiklinski <johan@x-tnd.be>
 */
final readonly class Config
{
    /**
     * Constructor
     *
     * @param array<mixed> $data Configuration values
     */
    public function __construct(private array $data)
    {
    }

    /**
     * Load configuration from a YAML file
     *
     * It can be removed once applications have been imported: secrets are in clear text there.
     */
    public static function fromFile(string $path): self
    {
        if (!is_file($path)) {
            return new self([]);
        }
        try {
            $data = Yaml::parseFile($path);
        } catch (ParseException $e) {
            //the message quotes the file, that holds secrets
            Analog::log(
                sprintf('OAuth2: unable to read configuration file %1$s, line %2$d', $path, $e->getParsedLine()),
                Analog::ERROR
            );
            $data = [];
        }

        return new self(is_array($data) ? $data : []);
    }

    /**
     * Does an application get its data as they were sent before version 3.0.0?
     *
     * @param string $client_id Application identifier
     */
    public function hasLegacyData(string $client_id): bool
    {
        $entry = $this->data[$client_id] ?? null;
        //not always a boolean: "yes" is a string in YAML 1.2
        return is_array($entry) && (bool)($entry['legacy_data'] ?? false);
    }
}
